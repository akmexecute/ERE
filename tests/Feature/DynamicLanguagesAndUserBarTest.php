<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Localization\Models\PlatformLanguage;
use App\Domains\Localization\Models\SystemTranslation;
use App\Domains\Localization\Services\ExcelTranslationService;
use App\Domains\Localization\Services\TranslationManager;
use App\Domains\User\Models\User;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

final class DynamicLanguagesAndUserBarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacRolePermissionSeeder::class);
        PlatformLanguage::ensureCoreSeeded();
    }

    private function createUserWithRole(string $roleSlug, string $phone): User
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => ucfirst($roleSlug).' User',
            'phone' => $phone,
            'status' => 'active',
        ]);
        $user->assignRoleBySlug($roleSlug);

        return $user;
    }

    public function test_admin_can_add_arabic_rtl_language_export_single_pack_and_import_translations(): void
    {
        $admin = $this->createUserWithRole('platform_admin', '+251911700001');

        // 1. Add Arabic (RTL)
        $addResponse = $this->actingAs($admin)->post(route('admin.languages.locales.store'), [
            'code' => 'ar',
            'name' => 'Arabic',
            'native_name' => 'العربية',
            'short_code' => 'AR',
            'flag' => '🇸🇦',
            'direction' => 'rtl',
        ]);

        $addResponse->assertRedirect(route('admin.languages'));
        $addResponse->assertSessionHasNoErrors();

        $arabic = PlatformLanguage::query()->where('code', 'ar')->first();
        $this->assertNotNull($arabic);
        $this->assertSame('rtl', $arabic->direction);
        $this->assertTrue($arabic->is_enabled);

        // 2. Single-language Excel export (?locale=ar) only includes English + Arabic columns
        $exportResp = $this->actingAs($admin)->get(route('admin.languages.export', ['locale' => 'ar']));
        $exportResp->assertOk();

        $content = $exportResp->streamedContent();
        $exportPath = tempnam(sys_get_temp_dir(), 'ere_ar_exp_').'.xlsx';
        file_put_contents($exportPath, $content);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($exportPath) === true);
        $sheetXml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($exportPath);

        $this->assertStringContainsString('English (en)', $sheetXml);
        $this->assertStringContainsString('Arabic (ar)', $sheetXml);
        $this->assertStringNotContainsString('Amharic (am)', $sheetXml);

        // 3. Build workbook containing Arabic translation + confirm import applies at runtime
        $importPath = $this->createWorkbook([
            ['Group', 'Key', 'English (en)', 'Arabic (ar)'],
            ['app', 'app.nav.buy', 'Buy', 'شراء'],
        ]);
        $uploadedFile = new UploadedFile($importPath, 'arabic_pack.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $previewResp = $this->actingAs($admin)->postJson(route('admin.languages.import_preview'), [
            'file' => $uploadedFile,
        ]);
        $previewResp->assertOk();
        $previewResp->assertJson([
            'is_valid' => true,
            'total_rows' => 1,
        ]);
        $previewToken = (string) $previewResp->json('preview_token');

        $confirmResp = $this->actingAs($admin)->postJson(route('admin.languages.import_confirm'), [
            'preview_token' => $previewToken,
            'clear_empty_cells' => false,
        ]);
        $confirmResp->assertOk();
        $confirmResp->assertJson([
            'status' => 'success',
            'imported_count' => 1,
        ]);
        @unlink($importPath);

        $this->assertDatabaseHas('system_translations', [
            'group' => 'app',
            'key' => 'nav.buy',
            'locale' => 'ar',
            'value' => 'شراء',
        ]);

        // 4. Switching public session to Arabic translates phrases & flips html dir="rtl"
        $homeAr = $this->get('/?lang=ar');
        $homeAr->assertOk();
        $homeAr->assertSee('dir="rtl"', false);
        $homeAr->assertSee('lang="ar"', false);
        $homeAr->assertSee('شراء');
    }

    public function test_excel_import_auto_detects_new_language_column_and_registers_it_on_confirm(): void
    {
        $admin = $this->createUserWithRole('platform_admin', '+251911700002');
        $importPath = $this->createWorkbook([
            ['Group', 'Key', 'English (en)', 'French (fr)'],
            ['app', 'app.nav.rent', 'Rent', 'Louer'],
        ]);
        $uploadedFile = new UploadedFile($importPath, 'french_pack.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $previewResp = $this->actingAs($admin)->postJson(route('admin.languages.import_preview'), [
            'file' => $uploadedFile,
        ]);
        $previewResp->assertOk();
        $previewResp->assertJsonPath('pending_new_languages.0.code', 'fr');

        $confirmResp = $this->actingAs($admin)->postJson(route('admin.languages.import_confirm'), [
            'preview_token' => (string) $previewResp->json('preview_token'),
        ]);
        $confirmResp->assertOk();
        $confirmResp->assertJsonPath('created_languages.0', 'fr');
        @unlink($importPath);

        $this->assertDatabaseHas('platform_languages', [
            'code' => 'fr',
            'name' => 'French',
            'is_enabled' => true,
        ]);
        $this->assertSame('Louer', SystemTranslation::query()->where([
            'group' => 'app',
            'key' => 'nav.rent',
            'locale' => 'fr',
        ])->value('value'));
    }

    public function test_admin_cannot_delete_default_english_and_non_admin_is_forbidden(): void
    {
        $buyer = $this->createUserWithRole('buyer', '+251911700003');
        $this->actingAs($buyer)->post(route('admin.languages.locales.store'), [
            'code' => 'ar',
            'name' => 'Arabic',
            'direction' => 'rtl',
        ])->assertForbidden();

        $admin = $this->createUserWithRole('platform_admin', '+251911700004');
        $response = $this->actingAs($admin)->delete(route('admin.languages.locales.destroy', 'en'));
        $response->assertSessionHasErrors('language');
        $this->assertDatabaseHas('platform_languages', ['code' => 'en']);
    }

    public function test_user_can_replace_expand_to_four_or_reduce_to_two_top_bar_languages(): void
    {
        /** @var TranslationManager $tm */
        $tm = app(TranslationManager::class);
        $tm->addLanguage([
            'code' => 'ar',
            'name' => 'Arabic',
            'native_name' => 'العربية',
            'short_code' => 'AR',
            'flag' => '🇸🇦',
            'direction' => 'rtl',
        ]);

        $user = $this->createUserWithRole('buyer', '+251911700005');

        // Profile page displays language picker UI
        $profileResp = $this->actingAs($user)->get('/dashboard?tab=profile');
        $profileResp->assertOk();
        $profileResp->assertSee('Top Navigation Language Bar');
        $profileResp->assertSee('العربية');

        // Reject < 2 languages
        $tooFewResp = $this->actingAs($user)->post(route('profile.languages.update'), [
            'bar_locales' => ['en'],
        ]);
        $tooFewResp->assertSessionHasErrors('bar_locales');

        // Reject > 4 languages (add French so 5 exist on system)
        $tm->addLanguage(['code' => 'fr', 'name' => 'French', 'native_name' => 'Français', 'short_code' => 'FR', 'flag' => '🇫🇷', 'direction' => 'ltr']);
        $tooManyResp = $this->actingAs($user)->post(route('profile.languages.update'), [
            'bar_locales' => ['en', 'am', 'om', 'ar', 'fr'],
        ]);
        $tooManyResp->assertSessionHasErrors('bar_locales');

        // Replace one of the default 3 (om -> ar) while keeping 3 slots (lowercase 'ar' short_code must render uppercase AR)
        PlatformLanguage::query()->where('code', 'ar')->update(['short_code' => 'ar']);
        $tm->clearAllCaches();

        $replaceResp = $this->actingAs($user)->post(route('profile.languages.update'), [
            'bar_locales' => ['en', 'am', 'ar'],
            'preferred_locale' => 'ar',
        ]);
        $replaceResp->assertRedirect('/dashboard?tab=profile');
        $user->refresh();
        $this->assertSame(['en', 'am', 'ar'], $user->preferred_bar_locales);
        $this->assertSame('ar', $user->preferred_locale);

        $switcher3 = $this->actingAs($user)->get('/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<a[^>]*\?lang=en[^>]*>\s*EN\s*<\/a>/', $switcher3);
        $this->assertMatchesRegularExpression('/<a[^>]*\?lang=am[^>]*>\s*አማ\s*<\/a>/', $switcher3);
        $this->assertMatchesRegularExpression('/<a[^>]*\?lang=ar[^>]*>\s*AR\s*<\/a>/', $switcher3);
        $this->assertStringNotContainsString('?lang=om', $switcher3);

        // Dashboard header switcher stays 100% consistent with public bar (EN, አማ, AR)
        $dashSwitcher3 = $this->actingAs($user)->get('/dashboard?tab=profile')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<a[^>]*lang=en[^>]*>\s*EN\s*<\/a>/', $dashSwitcher3);
        $this->assertMatchesRegularExpression('/<a[^>]*lang=am[^>]*>\s*አማ\s*<\/a>/', $dashSwitcher3);
        $this->assertMatchesRegularExpression('/<a[^>]*lang=ar[^>]*>\s*AR\s*<\/a>/', $dashSwitcher3);
        $this->assertStringNotContainsString('lang=om', $dashSwitcher3);

        // Expand to 4 languages
        $this->actingAs($user)->post(route('profile.languages.update'), [
            'bar_locales' => ['en', 'am', 'om', 'ar'],
            'preferred_locale' => 'en',
        ])->assertRedirect('/dashboard?tab=profile');

        $switcher4 = $this->actingAs($user)->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('?lang=en', $switcher4);
        $this->assertStringContainsString('?lang=am', $switcher4);
        $this->assertStringContainsString('?lang=om', $switcher4);
        $this->assertStringContainsString('?lang=ar', $switcher4);

        // Reduce down to 2 languages
        $this->actingAs($user)->post(route('profile.languages.update'), [
            'bar_locales' => ['en', 'ar'],
            'preferred_locale' => 'en',
        ])->assertRedirect('/dashboard?tab=profile');

        $switcher2 = $this->actingAs($user)->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('?lang=en', $switcher2);
        $this->assertStringContainsString('?lang=ar', $switcher2);
        $this->assertStringNotContainsString('?lang=am', $switcher2);
        $this->assertStringNotContainsString('?lang=om', $switcher2);
    }

    public function test_disabled_language_cannot_be_chosen_in_user_profile(): void
    {
        /** @var TranslationManager $tm */
        $tm = app(TranslationManager::class);
        $tm->addLanguage([
            'code' => 'ar',
            'name' => 'Arabic',
            'native_name' => 'العربية',
            'direction' => 'rtl',
            'is_enabled' => false,
        ]);

        $user = $this->createUserWithRole('buyer', '+251911700006');

        $resp = $this->actingAs($user)->post(route('profile.languages.update'), [
            'bar_locales' => ['en', 'ar'],
        ]);
        $resp->assertSessionHasErrors('bar_locales.1');
    }

    /**
     * Helper generating a minimal valid OOXML .xlsx file for ExcelTranslationService import tests.
     *
     * @param  array<int, array<int, string>>  $matrix
     */
    private function createWorkbook(array $matrix): string
    {
        $path = tempnam(sys_get_temp_dir(), 'ere_test_wb_').'.xlsx';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets><sheet name="Translations" sheetId="1" r:id="rId1"/></sheets>
</workbook>');

        $rowsXml = '';
        foreach ($matrix as $rIdx => $row) {
            $rNum = $rIdx + 1;
            $rowsXml .= "<row r=\"{$rNum}\">";
            foreach ($row as $cIdx => $cell) {
                $col = chr(65 + $cIdx);
                $escaped = htmlspecialchars($cell, ENT_XML1, 'UTF-8');
                $rowsXml .= "<c r=\"{$col}{$rNum}\" t=\"inlineStr\"><is><t>{$escaped}</t></is></c>";
            }
            $rowsXml .= '</row>';
        }

        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <sheetData>'.$rowsXml.'</sheetData>
</worksheet>');

        $zip->close();

        return $path;
    }
}
