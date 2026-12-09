<?php

declare(strict_types=1);

namespace App\Domains\Localization\Services;

use App\Domains\Administration\Services\AuditService;
use App\Domains\Localization\Models\PlatformLanguage;
use App\Domains\Localization\Models\SystemTranslation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use ZipArchive;

final class ExcelTranslationService
{
    public function __construct(
        private readonly TranslationManager $translationManager,
        private readonly AuditService $auditService
    ) {}

    /**
     * Export translation catalogue (all languages or a single target language pack) as an Excel (.xlsx) file.
     *
     * @return array{path: string, filename: string}
     */
    public function exportTranslations(
        ?string $categoryFilter = null,
        ?string $searchQuery = null,
        bool $missingOnly = false,
        ?string $targetLocale = null
    ): array {
        $all = $this->translationManager->getAllTranslations();
        $localesCatalog = $this->translationManager->getLocales(enabledOnly: false);

        $normalizedTarget = $targetLocale ? strtolower(trim($targetLocale)) : null;
        if ($normalizedTarget && $normalizedTarget !== 'all' && isset($localesCatalog[$normalizedTarget])) {
            $exportLocales = $normalizedTarget === 'en'
                ? ['en' => $localesCatalog['en']]
                : array_filter([
                    'en' => $localesCatalog['en'] ?? null,
                    $normalizedTarget => $localesCatalog[$normalizedTarget],
                ]);
        } else {
            $exportLocales = $localesCatalog;
        }

        $exportLocaleCodes = array_keys($exportLocales);

        // Apply optional filtering
        $filtered = array_filter($all, function (array $item) use ($categoryFilter, $searchQuery, $missingOnly, $normalizedTarget, $exportLocaleCodes): bool {
            if ($categoryFilter && $categoryFilter !== 'all' && ($item['page'] ?? '') !== $categoryFilter) {
                return false;
            }
            if ($missingOnly) {
                if ($normalizedTarget && $normalizedTarget !== 'all') {
                    $targetVal = trim((string) ($item['values'][$normalizedTarget] ?? $item[$normalizedTarget] ?? ''));
                    if ($targetVal !== '') {
                        return false;
                    }
                } elseif (empty($item['has_missing'])) {
                    return false;
                }
            }
            if ($searchQuery) {
                $q = mb_strtolower($searchQuery);
                $match = str_contains(mb_strtolower((string) ($item['full_key'] ?? '')), $q);
                if (! $match) {
                    foreach ($exportLocaleCodes as $code) {
                        $val = (string) ($item['values'][$code] ?? $item[$code] ?? '');
                        if (str_contains(mb_strtolower($val), $q)) {
                            $match = true;
                            break;
                        }
                    }
                }
                if (! $match) {
                    return false;
                }
            }

            return true;
        });

        $tempPath = tempnam(sys_get_temp_dir(), 'ere_trans_').'.xlsx';
        $zip = new ZipArchive;
        if ($zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new InvalidArgumentException('Could not create temporary Excel archive.');
        }

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-officedocument.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>';

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>';

        $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>';

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="Translations" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>';

        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="2">
    <font><name val="Calibri"/><sz val="11"/></font>
    <font><b/><name val="Calibri"/><sz val="11"/></font>
  </fonts>
  <fills count="2">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
  </fills>
  <borders count="1"><border/></borders>
  <cellStyleXfs count="1"><xf/></cellStyleXfs>
  <cellXfs count="2">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
    <xf numFmtId="0" fontId="1" fillId="0" borderId="0"/>
  </cellXfs>
</styleSheet>';

        // Build sheet1 XML dynamically across registered/selected languages
        $rowsXml = '';
        $rowNum = 1;

        $headerCells = ['Group', 'Key'];
        foreach ($exportLocales as $code => $meta) {
            $headerCells[] = "{$meta['name']} ({$code})";
        }

        $rowsXml .= "<row r=\"{$rowNum}\" s=\"1\">";
        foreach ($headerCells as $colIdx => $title) {
            $colRef = $this->columnIndexToLetters($colIdx).$rowNum;
            $rowsXml .= "<c r=\"{$colRef}\" t=\"inlineStr\"><is><t>{$this->escapeXml($title)}</t></is></c>";
        }
        $rowsXml .= '</row>';

        foreach ($filtered as $item) {
            $rowNum++;
            $group = $this->sanitizeForSpreadsheet((string) ($item['group'] ?? 'app'));
            $key = $this->sanitizeForSpreadsheet((string) ($item['full_key'] ?? ''));

            $rowValues = [$group, $key];
            foreach ($exportLocaleCodes as $code) {
                $val = (string) ($item['values'][$code] ?? $item[$code] ?? '');
                $rowValues[] = $this->sanitizeForSpreadsheet($val);
            }

            $rowsXml .= "<row r=\"{$rowNum}\">";
            foreach ($rowValues as $colIdx => $cellVal) {
                $colRef = $this->columnIndexToLetters($colIdx).$rowNum;
                $rowsXml .= "<c r=\"{$colRef}\" t=\"inlineStr\"><is><t>{$this->escapeXml($cellVal)}</t></is></c>";
            }
            $rowsXml .= '</row>';
        }

        $sheet1 = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <sheetData>'.$rowsXml.'</sheetData>
</worksheet>';

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rels);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);
        $zip->addFromString('xl/workbook.xml', $workbook);
        $zip->addFromString('xl/styles.xml', $styles);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet1);
        $zip->close();

        $suffix = $normalizedTarget && $normalizedTarget !== 'all' ? "_{$normalizedTarget}" : '';
        $filename = "ere_translations{$suffix}_".date('Y-m-d_His').'.xlsx';

        return [
            'path' => $tempPath,
            'filename' => $filename,
        ];
    }

    /**
     * Inspect and parse an uploaded Excel workbook, generating a dry-run preview with validation errors.
     * Supports existing platform languages AND auto-detects new languages from headers like "Arabic (ar)".
     *
     * @return array<string, mixed>
     */
    public function parseWorkbook(string $filePath): array
    {
        if (! file_exists($filePath) || filesize($filePath) === 0) {
            return $this->buildErrorResult(1, 'The uploaded file is empty or missing.');
        }

        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            return $this->buildErrorResult(1, 'Invalid Excel workbook. The uploaded file is not a valid OpenXML (.xlsx) archive.');
        }

        $sharedStrings = [];
        if ($zip->locateName('xl/sharedStrings.xml') !== false) {
            $sharedXmlStr = $zip->getFromName('xl/sharedStrings.xml');
            $sharedXml = simplexml_load_string((string) $sharedXmlStr);
            if ($sharedXml && isset($sharedXml->si)) {
                foreach ($sharedXml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $txt = '';
                        foreach ($si->r as $r) {
                            $txt .= (string) $r->t;
                        }
                        $sharedStrings[] = $txt;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        $sheetPath = 'xl/worksheets/sheet1.xml';
        if ($zip->locateName($sheetPath) === false) {
            $zip->close();

            return $this->buildErrorResult(1, 'Worksheet not found. Expected a sheet named Translations.');
        }

        $sheetXmlStr = $zip->getFromName($sheetPath);
        $zip->close();

        $sheetXml = simplexml_load_string((string) $sheetXmlStr);
        if (! $sheetXml || ! isset($sheetXml->sheetData->row)) {
            return $this->buildErrorResult(1, 'The worksheet contains no readable data rows.');
        }

        $currentTranslations = $this->translationManager->getAllTranslations();
        $registeredLocales = $this->translationManager->getLocales(enabledOnly: false);

        $errors = [];
        $rows = [];
        $seenKeys = [];
        $colHeaders = [];
        $languagesAffected = [];
        $pendingNewLanguages = [];

        $newCount = 0;
        $updateCount = 0;
        $unchangedCount = 0;
        $blankCount = 0;

        foreach ($sheetXml->sheetData->row as $rowElem) {
            $rowNum = (int) $rowElem['r'];
            $cellValues = [];

            foreach ($rowElem->c as $idx => $c) {
                $ref = (string) $c['r'];
                $colLetter = $ref !== '' ? preg_replace('/[0-9]/', '', $ref) : $this->columnIndexToLetters((int) $idx);
                $type = (string) $c['t'];

                $val = '';
                if ($type === 's') {
                    $strIdx = (int) $c->v;
                    $val = $sharedStrings[$strIdx] ?? '';
                } elseif ($type === 'inlineStr' && isset($c->is->t)) {
                    $val = (string) $c->is->t;
                } elseif (isset($c->v)) {
                    $val = (string) $c->v;
                }

                // Strip UTF-8 BOM if present
                $val = preg_replace('/^\x{FEFF}/u', '', $val) ?? $val;

                // Strip leading formula-neutralizing single quote
                if (str_starts_with($val, "'") && strlen($val) > 1) {
                    $leadChar = $val[1];
                    if (in_array($leadChar, ['=', '+', '-', '@'], true)) {
                        $val = substr($val, 1);
                    }
                }

                $cellValues[$colLetter] = trim($val);
            }

            if ($rowNum === 1) {
                foreach ($cellValues as $col => $header) {
                    $trimmedHeader = trim($header);
                    if ($trimmedHeader === '') {
                        continue;
                    }

                    $norm = mb_strtolower($trimmedHeader);
                    if (str_contains($norm, 'group')) {
                        $colHeaders[$col] = 'group';

                        continue;
                    }
                    if (str_contains($norm, 'key')) {
                        $colHeaders[$col] = 'key';

                        continue;
                    }

                    $resolvedLocale = $this->resolveHeaderToLocale($trimmedHeader, $registeredLocales);
                    if ($resolvedLocale !== null) {
                        $colHeaders[$col] = $resolvedLocale['code'];
                        $languagesAffected[$resolvedLocale['code']] = true;

                        if ($resolvedLocale['is_new']) {
                            $pendingNewLanguages[$resolvedLocale['code']] = $resolvedLocale['descriptor'];
                        }
                    } else {
                        $errors[] = [
                            'row' => 1,
                            'message' => "Unrecognized column header '{$header}' at column {$col}. Use registered languages or format new language headers as 'Name (code)', e.g. 'Arabic (ar)'.",
                        ];
                    }
                }

                if (! in_array('key', $colHeaders, true)) {
                    $errors[] = [
                        'row' => 1,
                        'message' => 'Missing required column "Key" in header row.',
                    ];
                }

                continue;
            }

            if (empty(array_filter($cellValues, static fn (string $v): bool => $v !== ''))) {
                continue;
            }

            $groupVal = '';
            $keyVal = '';
            $localeValues = [];

            foreach ($colHeaders as $col => $field) {
                $val = $cellValues[$col] ?? '';
                if ($field === 'group') {
                    $groupVal = $val;
                } elseif ($field === 'key') {
                    $keyVal = $val;
                } elseif (isset($languagesAffected[$field])) {
                    $localeValues[$field] = $val;
                    if ($val === '') {
                        $blankCount++;
                    }
                }
            }

            if ($groupVal === '' && str_contains($keyVal, '.')) {
                $parts = explode('.', $keyVal, 2);
                $groupVal = $parts[0];
            } elseif ($groupVal === '') {
                $groupVal = 'app';
            }

            if ($keyVal === '') {
                $errors[] = [
                    'row' => $rowNum,
                    'message' => "Row {$rowNum}: Missing translation key.",
                ];

                continue;
            }

            $fullKey = str_contains($keyVal, '.') ? $keyVal : "{$groupVal}.{$keyVal}";

            if (isset($seenKeys[$fullKey])) {
                $errors[] = [
                    'row' => $rowNum,
                    'message' => "Row {$rowNum}: Duplicate translation key '{$fullKey}' (already defined on row {$seenKeys[$fullKey]}).",
                ];

                continue;
            }
            $seenKeys[$fullKey] = $rowNum;

            $existing = $currentTranslations[$fullKey] ?? null;
            $isNew = ($existing === null);
            $isUpdated = false;

            if ($isNew) {
                $newCount++;
            } else {
                foreach ($localeValues as $loc => $v) {
                    $existingVal = (string) ($existing['values'][$loc] ?? $existing[$loc] ?? '');
                    if ($v !== '' && $v !== $existingVal) {
                        $isUpdated = true;
                        break;
                    }
                }

                if ($isUpdated) {
                    $updateCount++;
                } else {
                    $unchangedCount++;
                }
            }

            $rows[] = [
                'row_num' => $rowNum,
                'group' => $groupVal,
                'key' => str_contains($keyVal, '.') ? explode('.', $keyVal, 2)[1] : $keyVal,
                'full_key' => $fullKey,
                'is_new' => $isNew,
                'is_updated' => $isUpdated,
                'values' => $localeValues,
            ];
        }

        return [
            'is_valid' => empty($errors),
            'total_rows' => count($rows),
            'new_count' => $newCount,
            'update_count' => $updateCount,
            'unchanged_count' => $unchangedCount,
            'blank_count' => $blankCount,
            'languages_affected' => array_keys($languagesAffected),
            'pending_new_languages' => array_values($pendingNewLanguages),
            'errors' => $errors,
            'rows' => $rows,
        ];
    }

    /**
     * Commit validated translation rows (and any newly detected languages) into database catalog.
     *
     * @param  array<int, array{row_num: int, group: string, key: string, full_key: string, values: array<string, string>}>  $rows
     * @param  array<int, array{code: string, name: string, native_name?: string, short_code?: string, flag?: string, direction?: string}>  $pendingNewLanguages
     * @return array{imported_count: int, affected_languages: array<string>, created_languages: array<string>}
     */
    public function applyImport(
        array $rows,
        bool $clearEmptyCells = false,
        ?int $adminId = null,
        array $pendingNewLanguages = []
    ): array {
        if (empty($rows) && empty($pendingNewLanguages)) {
            return [
                'imported_count' => 0,
                'affected_languages' => [],
                'created_languages' => [],
            ];
        }

        return DB::transaction(function () use ($rows, $clearEmptyCells, $adminId, $pendingNewLanguages): array {
            $createdLanguages = [];
            $existingCatalog = $this->translationManager->getLocales(enabledOnly: false);

            foreach ($pendingNewLanguages as $langDef) {
                $code = strtolower(trim((string) ($langDef['code'] ?? '')));
                if ($code !== '' && ! isset($existingCatalog[$code])) {
                    $this->translationManager->addLanguage($langDef, $adminId);
                    $createdLanguages[] = $code;
                    $existingCatalog[$code] = true;
                }
            }

            $importedCount = 0;
            $affectedLocales = [];
            $affectedGroups = [];

            foreach ($rows as $item) {
                $group = (string) $item['group'];
                $subKey = (string) $item['key'];
                $values = (array) ($item['values'] ?? []);

                $affectedGroups[$group] = true;

                foreach ($values as $locale => $val) {
                    $locCode = strtolower(trim((string) $locale));
                    $affectedLocales[$locCode] = true;
                    $strVal = trim((string) $val);

                    if ($strVal === '' && ! $clearEmptyCells) {
                        continue;
                    }

                    if (Schema::hasTable('system_translations')) {
                        SystemTranslation::query()->updateOrCreate(
                            [
                                'group' => $group,
                                'key' => $subKey,
                                'locale' => $locCode,
                            ],
                            [
                                'value' => $strVal,
                                'is_reviewed' => true,
                                'updated_by' => $adminId,
                            ]
                        );
                    }
                }

                $importedCount++;
            }

            $this->translationManager->clearAllCaches(array_keys($affectedLocales), array_keys($affectedGroups));

            $this->auditService->log(
                action: 'translations.excel_imported',
                auditable: 'Translation',
                oldValues: null,
                newValues: [
                    'imported_rows' => $importedCount,
                    'locales' => array_keys($affectedLocales),
                    'groups' => array_keys($affectedGroups),
                    'created_languages' => $createdLanguages,
                ],
                reason: 'Admin bulk imported translations via Excel workbook',
                userId: $adminId
            );

            return [
                'imported_count' => $importedCount,
                'affected_languages' => array_keys($affectedLocales),
                'created_languages' => $createdLanguages,
            ];
        });
    }

    /**
     * Match a column header against registered languages or explicit "Name (code)" new languages.
     *
     * @param  array<string, array<string, mixed>>  $registeredLocales
     * @return array{code: string, is_new: bool, descriptor: array<string, string>}|null
     */
    private function resolveHeaderToLocale(string $header, array $registeredLocales): ?array
    {
        $norm = mb_strtolower(trim($header));

        // 1. Check explicit "(code)" format such as "Arabic (ar)" or "French (fr)"
        if (preg_match('/^(.+?)\s*\(([a-z]{2,8}(?:-[a-z0-9]{2,4})?)\)$/iu', trim($header), $m)) {
            $name = trim($m[1]);
            $code = strtolower(trim($m[2]));
            $preset = PlatformLanguage::PRESET_CATALOG[$code] ?? null;

            return [
                'code' => $code,
                'is_new' => ! isset($registeredLocales[$code]),
                'descriptor' => [
                    'code' => $code,
                    'name' => $name !== '' ? $name : ($preset['name'] ?? strtoupper($code)),
                    'native_name' => $preset['native_name'] ?? ($name !== '' ? $name : strtoupper($code)),
                    'short_code' => $preset['short_code'] ?? mb_strtoupper(mb_substr($code, 0, 3)),
                    'flag' => $preset['flag'] ?? '🌐',
                    'direction' => $preset['direction'] ?? ($code === 'ar' ? 'rtl' : 'ltr'),
                ],
            ];
        }

        // 2. Match any already-registered locale by code, English name, or native name
        foreach ($registeredLocales as $code => $meta) {
            if (
                $norm === strtolower((string) $code)
                || $norm === mb_strtolower((string) ($meta['name'] ?? ''))
                || $norm === mb_strtolower((string) ($meta['native'] ?? ''))
                || str_contains($norm, "({$code})")
            ) {
                return [
                    'code' => $code,
                    'is_new' => false,
                    'descriptor' => [],
                ];
            }
        }

        // 3. Match legacy alias "oromo" -> "om"
        if (str_contains($norm, 'oromo') && isset($registeredLocales['om'])) {
            return ['code' => 'om', 'is_new' => false, 'descriptor' => []];
        }

        // 4. Match exact preset name/code (e.g. header simply named "Arabic" or "ar")
        foreach (PlatformLanguage::PRESET_CATALOG as $presetCode => $preset) {
            if (
                $norm === $presetCode
                || $norm === mb_strtolower($preset['name'])
                || $norm === mb_strtolower($preset['native_name'])
            ) {
                return [
                    'code' => $presetCode,
                    'is_new' => ! isset($registeredLocales[$presetCode]),
                    'descriptor' => $preset,
                ];
            }
        }

        return null;
    }

    private function columnIndexToLetters(int $index): string
    {
        $letters = '';
        $num = $index + 1;
        while ($num > 0) {
            $rem = ($num - 1) % 26;
            $letters = chr(65 + $rem).$letters;
            $num = intdiv($num - 1, 26);
        }

        return $letters;
    }

    private function sanitizeForSpreadsheet(string $val): string
    {
        $val = trim($val);
        if ($val === '') {
            return '';
        }

        $firstChar = $val[0];
        if (in_array($firstChar, ['=', '+', '-', '@'], true)) {
            return "'".$val;
        }

        return $val;
    }

    private function escapeXml(string $val): string
    {
        return htmlspecialchars($val, ENT_XML1, 'UTF-8');
    }

    private function buildErrorResult(int $row, string $message): array
    {
        return [
            'is_valid' => false,
            'total_rows' => 0,
            'new_count' => 0,
            'update_count' => 0,
            'unchanged_count' => 0,
            'blank_count' => 0,
            'languages_affected' => [],
            'pending_new_languages' => [],
            'errors' => [
                ['row' => $row, 'message' => $message],
            ],
            'rows' => [],
        ];
    }
}
