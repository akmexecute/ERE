<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domains\Localization\Services\ExcelTranslationService;
use App\Domains\Localization\Services\TranslationManager;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class LanguageAdminController extends Controller
{
    public function index(Request $request, TranslationManager $translationManager): View
    {
        $user = $request->user();
        if (! $user || ! $user->hasPermission('language.view')) {
            abort(403, 'Unauthorized access to language administration.');
        }

        $translations = $translationManager->getAllTranslations();
        $stats = $translationManager->getLanguageStats();
        $locales = $translationManager->getLocales(enabledOnly: false);
        $presets = $translationManager->getPresetLanguages();

        $categories = array_values(array_unique(array_column($translations, 'page')));
        sort($categories);

        return view('admin.languages.index', [
            'translations' => $translations,
            'stats' => $stats,
            'locales' => $locales,
            'presets' => $presets,
            'categories' => $categories,
            'groups' => $translationManager->discoverGroups(),
        ]);
    }

    public function storeLanguage(Request $request, TranslationManager $translationManager): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasPermission('language.manage')) {
            abort(403, 'Unauthorized to manage system languages.');
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'min:2', 'max:16', 'regex:/^[a-z]{2,8}(?:-[a-z0-9]{2,4})?$/i'],
            'name' => ['required', 'string', 'max:80'],
            'native_name' => ['nullable', 'string', 'max:80'],
            'short_code' => ['nullable', 'string', 'max:12'],
            'flag' => ['nullable', 'string', 'max:16'],
            'direction' => ['required', Rule::in(['ltr', 'rtl'])],
        ]);

        try {
            $language = $translationManager->addLanguage($validated, $user->id);
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->withErrors(['code' => $e->getMessage()])->withInput();
        }

        return redirect()->route('admin.languages')
            ->with('status', "Language '{$language->name} ({$language->code})' added cleanly. You can now export an Excel sheet or translate phrases directly below.");
    }

    public function updateLanguage(string $code, Request $request, TranslationManager $translationManager): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasPermission('language.manage')) {
            abort(403, 'Unauthorized to manage system languages.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'native_name' => ['required', 'string', 'max:80'],
            'short_code' => ['required', 'string', 'max:12'],
            'flag' => ['nullable', 'string', 'max:16'],
            'direction' => ['required', Rule::in(['ltr', 'rtl'])],
        ]);

        $language = $translationManager->updateLanguage($code, $validated, $user->id);

        return redirect()->route('admin.languages')
            ->with('status', "Updated language '{$language->name} ({$language->code})'.");
    }

    public function toggleLanguage(string $code, Request $request, TranslationManager $translationManager): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasPermission('language.manage')) {
            abort(403, 'Unauthorized to manage system languages.');
        }

        $enabled = $request->boolean('enabled');

        try {
            $language = $translationManager->toggleLanguage($code, $enabled, $user->id);
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->withErrors(['language' => $e->getMessage()]);
        }

        $stateLabel = $language->is_enabled ? 'enabled' : 'disabled';

        return redirect()->route('admin.languages')
            ->with('status', "Language '{$language->name} ({$language->code})' is now {$stateLabel}.");
    }

    public function deleteLanguage(string $code, Request $request, TranslationManager $translationManager): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasPermission('language.manage')) {
            abort(403, 'Unauthorized to remove system languages.');
        }

        try {
            $translationManager->deleteLanguage($code, $user->id);
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->withErrors(['language' => $e->getMessage()]);
        }

        return redirect()->route('admin.languages')
            ->with('status', "Language '{$code}' and its custom entries were removed.");
    }

    public function update(Request $request, TranslationManager $translationManager): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasPermission('language.manage')) {
            abort(403, 'Unauthorized to modify system translations.');
        }

        $localeCodes = $translationManager->getSupportedLocaleCodes(enabledOnly: false);
        $rules = ['translations' => ['required', 'array']];
        foreach ($localeCodes as $code) {
            $rules["translations.*.{$code}"] = ['nullable', 'string'];
        }

        $validated = $request->validate($rules);

        $translationManager->saveTranslations($validated['translations'], $user->id);

        return redirect()->back()->with('status', 'Translations saved successfully to database catalog.');
    }

    public function addPhrase(Request $request, TranslationManager $translationManager): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasPermission('language.manage')) {
            abort(403, 'Unauthorized to add system translation phrases.');
        }

        $localeCodes = $translationManager->getSupportedLocaleCodes(enabledOnly: false);
        $rules = [
            'group' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9_\-]+$/i'],
            'key' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9_\.\-]+$/i'],
            'en' => ['required', 'string', 'max:500'],
        ];
        foreach ($localeCodes as $code) {
            if ($code !== 'en') {
                $rules[$code] = ['nullable', 'string', 'max:500'];
            }
        }

        $validated = $request->validate($rules);
        $fullKey = "{$validated['group']}.{$validated['key']}";

        $extraLocales = [];
        foreach ($localeCodes as $code) {
            if (! in_array($code, ['en', 'am', 'om'], true) && isset($validated[$code])) {
                $extraLocales[$code] = (string) $validated[$code];
            }
        }

        $translationManager->addNewPhrase(
            fullKey: $fullKey,
            en: (string) $validated['en'],
            am: (string) ($validated['am'] ?? ''),
            om: (string) ($validated['om'] ?? ''),
            adminId: $user->id,
            extraLocales: $extraLocales
        );

        return redirect()->back()->with('status', "Translation phrase '{$fullKey}' successfully created.");
    }

    /**
     * Export translation catalogue (all or targeted locale) to an Excel (.xlsx) workbook.
     */
    public function exportExcel(Request $request, ExcelTranslationService $excelService): BinaryFileResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasPermission('language.export')) {
            abort(403, 'Unauthorized to export system translations.');
        }

        $category = $request->query('category');
        $search = $request->query('search');
        $missingOnly = $request->boolean('missing');
        $locale = $request->query('locale');

        $export = $excelService->exportTranslations(
            categoryFilter: $category ? (string) $category : null,
            searchQuery: $search ? (string) $search : null,
            missingOnly: $missingOnly,
            targetLocale: $locale ? (string) $locale : null
        );

        return response()->download($export['path'], $export['filename'], [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Preview an uploaded Excel workbook for bulk translation import.
     */
    public function importPreview(Request $request, ExcelTranslationService $excelService): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasPermission('language.import')) {
            abort(403, 'Unauthorized to import system translations.');
        }

        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
        ]);

        $file = $request->file('file');
        $extension = mb_strtolower((string) $file->getClientOriginalExtension());
        if ($extension !== 'xlsx') {
            return response()->json([
                'is_valid' => false,
                'errors' => [
                    ['row' => 1, 'message' => 'The uploaded file must be an Excel workbook (.xlsx).'],
                ],
            ], 422);
        }

        $preview = $excelService->parseWorkbook($file->getRealPath());

        if (! $preview['is_valid']) {
            return response()->json($preview, 422);
        }

        $previewToken = 'trans_import_'.bin2hex(random_bytes(16));
        session([
            $previewToken => [
                'rows' => $preview['rows'],
                'pending_new_languages' => $preview['pending_new_languages'] ?? [],
            ],
        ]);

        return response()->json([
            ...$preview,
            'preview_token' => $previewToken,
        ]);
    }

    /**
     * Commit the previewed import rows (and any auto-detected new languages) into the database catalog.
     */
    public function importConfirm(Request $request, ExcelTranslationService $excelService): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasPermission('language.import')) {
            abort(403, 'Unauthorized to import system translations.');
        }

        $request->validate([
            'preview_token' => ['required', 'string'],
            'clear_empty_cells' => ['nullable', 'boolean'],
        ]);

        $token = (string) $request->input('preview_token');
        $payload = session($token);
        $rows = is_array($payload) && array_key_exists('rows', $payload) ? $payload['rows'] : $payload;
        $pendingNewLanguages = is_array($payload) && array_key_exists('pending_new_languages', $payload)
            ? (array) $payload['pending_new_languages']
            : [];

        if (! is_array($rows) || (empty($rows) && empty($pendingNewLanguages))) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Import session expired. Please re-upload your Excel workbook.'], 422);
            }

            return redirect()->back()->withErrors(['error' => 'Import session expired. Please re-upload your Excel workbook.']);
        }

        $clearEmpty = $request->boolean('clear_empty_cells');
        $result = $excelService->applyImport(
            rows: $rows,
            clearEmptyCells: $clearEmpty,
            adminId: $user->id,
            pendingNewLanguages: $pendingNewLanguages
        );

        session()->forget($token);

        $msg = "Excel translation import completed: {$result['imported_count']} phrases processed across [".implode(', ', $result['affected_languages']).'].';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $msg,
                ...$result,
            ]);
        }

        return redirect()->back()->with('status', $msg);
    }
}
