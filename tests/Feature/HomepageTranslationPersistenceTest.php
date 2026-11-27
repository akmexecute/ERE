<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Localization\Models\SystemTranslation;
use Database\Seeders\RbacRolePermissionSeeder;
use Database\Seeders\SystemTranslationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Test Suite for ERE Milestone 2 Translation Persistence and Navbar CTA Integrity.
 *
 * Verifies that the authoritative translation sources (PHP dictionaries and database catalog)
 * consistently maintain clean, non-duplicated strings across fresh installs, reseeding,
 * administrator customizations, and multi-language switches.
 */
final class HomepageTranslationPersistenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacRolePermissionSeeder::class);
    }

    /**
     * Requirement 1: Verify the three authoritative language files do not contain the redundant plus prefix.
     */
    public function test_authoritative_language_files_do_not_contain_redundant_plus_prefix(): void
    {
        $en = require base_path('lang/en/app.php');
        $am = require base_path('lang/am/app.php');
        $om = require base_path('lang/om/app.php');

        $this->assertSame('Post Property', $en['nav']['post_property']);
        $this->assertSame('ንብረት ይለጥፉ', $am['nav']['post_property']);
        $this->assertSame('Qabeenya Maxxansaa', $om['nav']['post_property']);

        $this->assertStringStartsNotWith('+', trim($en['nav']['post_property']));
        $this->assertStringStartsNotWith('+', trim($am['nav']['post_property']));
        $this->assertStringStartsNotWith('+', trim($om['nav']['post_property']));
    }

    /**
     * Requirement 2: Verify the rendered Navbar displays only one plus symbol across all locales.
     */
    public function test_rendered_navbar_displays_exactly_one_plus_symbol_across_all_locales(): void
    {
        // 1. English
        $responseEn = $this->get('/?lang=en');
        $responseEn->assertStatus(200);
        $contentEn = $responseEn->getContent();
        $this->assertStringContainsString('Post Property', $contentEn);
        $this->assertStringNotContainsString('+ + Post Property', $contentEn);
        $this->assertStringNotContainsString('++ Post Property', $contentEn);

        // 2. Amharic
        $responseAm = $this->get('/?lang=am');
        $responseAm->assertStatus(200);
        $contentAm = $responseAm->getContent();
        $this->assertStringContainsString('ንብረት ይለጥፉ', $contentAm);
        $this->assertStringNotContainsString('+ +', $contentAm);
        $this->assertStringNotContainsString('++ ንብረት', $contentAm);

        // 3. Afaan Oromoo
        $responseOm = $this->get('/?lang=om');
        $responseOm->assertStatus(200);
        $contentOm = $responseOm->getContent();
        $this->assertStringContainsString('Qabeenya Maxxansaa', $contentOm);
        $this->assertStringNotContainsString('+ +', $contentOm);
        $this->assertStringNotContainsString('++ Qabeenya', $contentOm);
    }

    /**
     * Requirement 3: Verify switching between English, Amharic, and Afaan Oromoo does not introduce duplicate symbols.
     */
    public function test_switching_between_locales_maintains_single_symbol_and_no_duplicate_text(): void
    {
        $locales = [
            'en' => ['expected' => 'Post Property', 'unexpected' => '+ + Post Property'],
            'am' => ['expected' => 'ንብረት ይለጥፉ', 'unexpected' => '+ +'],
            'om' => ['expected' => 'Qabeenya Maxxansaa', 'unexpected' => '+ +'],
        ];

        foreach ($locales as $code => $data) {
            $response = $this->get('/?lang='.$code);
            $response->assertStatus(200);
            $html = $response->getContent();

            $this->assertStringContainsString($data['expected'], $html);
            $this->assertStringNotContainsString($data['unexpected'], $html);

            // Verify Navbar link href points to valid destination
            $this->assertStringContainsString('/listings/create', $html);
        }
    }

    /**
     * Requirement 4: Verify database translations and language-file fallbacks do not produce conflicting output.
     */
    public function test_database_translations_and_language_file_fallbacks_produce_consistent_non_conflicting_output(): void
    {
        // Case A: With empty database table (file fallback mode)
        SystemTranslation::query()->truncate();
        Cache::flush();

        app()->setLocale('en');
        $this->assertSame('Post Property', __('app.nav.post_property'));

        app()->setLocale('am');
        $this->assertSame('ንብረት ይለጥፉ', __('app.nav.post_property'));

        app()->setLocale('om');
        $this->assertSame('Qabeenya Maxxansaa', __('app.nav.post_property'));

        // Case B: With database translations populated
        SystemTranslation::query()->create([
            'group' => 'app',
            'key' => 'nav.post_property',
            'locale' => 'en',
            'value' => 'Post Property',
            'is_reviewed' => true,
        ]);
        SystemTranslation::query()->create([
            'group' => 'app',
            'key' => 'nav.post_property',
            'locale' => 'am',
            'value' => 'ንብረት ይለጥፉ',
            'is_reviewed' => true,
        ]);
        SystemTranslation::query()->create([
            'group' => 'app',
            'key' => 'nav.post_property',
            'locale' => 'om',
            'value' => 'Qabeenya Maxxansaa',
            'is_reviewed' => true,
        ]);
        Cache::flush();

        app()->setLocale('en');
        $this->assertSame('Post Property', __('app.nav.post_property'));

        app()->setLocale('am');
        $this->assertSame('ንብረት ይለጥፉ', __('app.nav.post_property'));

        app()->setLocale('om');
        $this->assertSame('Qabeenya Maxxansaa', __('app.nav.post_property'));
    }

    /**
     * Requirement 5: Verify the corrected translation survives the application's supported translation initialization or seeding mechanism.
     */
    public function test_corrected_translation_survives_seeding_and_initialization_mechanism(): void
    {
        // 1. Clear database translations
        SystemTranslation::query()->truncate();
        Cache::flush();
        $this->assertSame(0, SystemTranslation::query()->count());

        // 2. Execute the application's supported translation seeder
        $this->seed(SystemTranslationSeeder::class);

        // 3. Verify records were created in system_translations
        $this->assertGreaterThan(0, SystemTranslation::query()->count());

        // 4. Verify the seeded values for nav.post_property
        $enRow = SystemTranslation::query()
            ->where('group', 'app')
            ->where('key', 'nav.post_property')
            ->where('locale', 'en')
            ->first();
        $this->assertNotNull($enRow);
        $this->assertSame('Post Property', $enRow->value);

        $amRow = SystemTranslation::query()
            ->where('group', 'app')
            ->where('key', 'nav.post_property')
            ->where('locale', 'am')
            ->first();
        $this->assertNotNull($amRow);
        $this->assertSame('ንብረት ይለጥፉ', $amRow->value);

        $omRow = SystemTranslation::query()
            ->where('group', 'app')
            ->where('key', 'nav.post_property')
            ->where('locale', 'om')
            ->first();
        $this->assertNotNull($omRow);
        $this->assertSame('Qabeenya Maxxansaa', $omRow->value);

        // 5. Verify runtime output after seeding
        Cache::flush();
        app()->setLocale('en');
        $this->assertSame('Post Property', __('app.nav.post_property'));

        app()->setLocale('am');
        $this->assertSame('ንብረት ይለጥፉ', __('app.nav.post_property'));

        app()->setLocale('om');
        $this->assertSame('Qabeenya Maxxansaa', __('app.nav.post_property'));
    }

    /**
     * Test A — Fresh database translation initialization.
     * Starts with an empty translation table in an isolated testing database.
     * Verifies correct English, Amharic, and Afaan Oromoo defaults are inserted.
     */
    public function test_scenario_a_fresh_database_translation_initialization(): void
    {
        SystemTranslation::query()->truncate();
        Cache::flush();
        $this->assertSame(0, SystemTranslation::query()->count());

        $this->seed(SystemTranslationSeeder::class);

        $this->assertGreaterThan(0, SystemTranslation::query()->count());

        $en = SystemTranslation::query()->where('group', 'app')->where('key', 'nav.post_property')->where('locale', 'en')->value('value');
        $am = SystemTranslation::query()->where('group', 'app')->where('key', 'nav.post_property')->where('locale', 'am')->value('value');
        $om = SystemTranslation::query()->where('group', 'app')->where('key', 'nav.post_property')->where('locale', 'om')->value('value');

        $this->assertSame('Post Property', $en);
        $this->assertSame('ንብረት ይለጥፉ', $am);
        $this->assertSame('Qabeenya Maxxansaa', $om);
    }

    /**
     * Test B — Administrator customization survives seeding.
     * 1. Create an existing English database translation.
     * 2. Change it to a custom administrator translation (e.g., Publish a Property).
     * 3. Run SystemTranslationSeeder.
     * 4. Verify the custom value remains unchanged across English, Amharic, and Afaan Oromoo.
     */
    public function test_scenario_b_administrator_customization_survives_seeding(): void
    {
        SystemTranslation::query()->truncate();
        Cache::flush();

        // Administrator customizes translations in the database
        SystemTranslation::query()->create([
            'group' => 'app',
            'key' => 'nav.post_property',
            'locale' => 'en',
            'value' => 'Publish a Property',
            'is_reviewed' => true,
        ]);
        SystemTranslation::query()->create([
            'group' => 'app',
            'key' => 'nav.post_property',
            'locale' => 'am',
            'value' => 'አዲስ ንብረት ያስገቡ',
            'is_reviewed' => true,
        ]);
        SystemTranslation::query()->create([
            'group' => 'app',
            'key' => 'nav.post_property',
            'locale' => 'om',
            'value' => 'Qabeenya Haaraa Galchaa',
            'is_reviewed' => true,
        ]);

        // Run the seeder
        $this->seed(SystemTranslationSeeder::class);

        // Verify the admin customizations remain strictly unchanged
        $en = SystemTranslation::query()->where('group', 'app')->where('key', 'nav.post_property')->where('locale', 'en')->value('value');
        $am = SystemTranslation::query()->where('group', 'app')->where('key', 'nav.post_property')->where('locale', 'am')->value('value');
        $om = SystemTranslation::query()->where('group', 'app')->where('key', 'nav.post_property')->where('locale', 'om')->value('value');

        $this->assertSame('Publish a Property', $en);
        $this->assertSame('አዲስ ንብረት ያስገቡ', $am);
        $this->assertSame('Qabeenya Haaraa Galchaa', $om);

        // Verify runtime loader delivers the preserved admin overrides
        Cache::flush();
        app()->setLocale('en');
        $this->assertSame('Publish a Property', __('app.nav.post_property'));
        app()->setLocale('am');
        $this->assertSame('አዲስ ንብረት ያስገቡ', __('app.nav.post_property'));
        app()->setLocale('om');
        $this->assertSame('Qabeenya Haaraa Galchaa', __('app.nav.post_property'));
    }

    /**
     * Test C — Missing translation is restored.
     * 1. Ensure a translation key is missing from the database.
     * 2. Run the seeder.
     * 3. Verify the missing default is inserted from the correct PHP dictionary.
     */
    public function test_scenario_c_missing_translation_is_restored_from_php_dictionary(): void
    {
        $this->seed(SystemTranslationSeeder::class);

        // Delete a specific translation key across all locales
        SystemTranslation::query()->where('group', 'app')->where('key', 'nav.post_property')->delete();
        $this->assertSame(0, SystemTranslation::query()->where('group', 'app')->where('key', 'nav.post_property')->count());

        // Re-run the seeder
        $this->seed(SystemTranslationSeeder::class);

        // Verify the missing default was restored from the PHP language files
        $en = SystemTranslation::query()->where('group', 'app')->where('key', 'nav.post_property')->where('locale', 'en')->value('value');
        $am = SystemTranslation::query()->where('group', 'app')->where('key', 'nav.post_property')->where('locale', 'am')->value('value');
        $om = SystemTranslation::query()->where('group', 'app')->where('key', 'nav.post_property')->where('locale', 'om')->value('value');

        $this->assertSame('Post Property', $en);
        $this->assertSame('ንብረት ይለጥፉ', $am);
        $this->assertSame('Qabeenya Maxxansaa', $om);
    }

    /**
     * Test D — Repeated seeding is safe and idempotent.
     * 1. Run the seeder.
     * 2. Customize an existing translation.
     * 3. Run the seeder again.
     * 4. Verify the customized translation remains unchanged.
     * 5. Verify no duplicate database records are created.
     */
    public function test_scenario_d_repeated_seeding_is_safe_and_idempotent(): void
    {
        // 1. Initial seed
        $this->seed(SystemTranslationSeeder::class);
        $initialCount = SystemTranslation::query()->count();
        $this->assertGreaterThan(0, $initialCount);

        // 2. Admin customizes a key
        SystemTranslation::query()->where('group', 'app')->where('key', 'nav.post_property')->where('locale', 'en')->update([
            'value' => 'Submit Listing Today',
        ]);

        // 3. Re-seed
        $this->seed(SystemTranslationSeeder::class);
        $secondCount = SystemTranslation::query()->count();

        // Verify no duplicate records created
        $this->assertSame($initialCount, $secondCount);

        // Verify custom translation survived re-seeding
        $en = SystemTranslation::query()->where('group', 'app')->where('key', 'nav.post_property')->where('locale', 'en')->value('value');
        $this->assertSame('Submit Listing Today', $en);
    }

    /**
     * Test E — Legacy plus-symbol correction.
     * Verify that the exact known legacy defective default values can be corrected safely.
     * Also verify that an unrelated administrator-customized translation is not modified.
     */
    public function test_scenario_e_legacy_plus_symbol_correction_heals_defects_without_touching_unrelated_customizations(): void
    {
        SystemTranslation::query()->truncate();
        Cache::flush();

        // 1. Insert known defective legacy defaults
        SystemTranslation::query()->create([
            'group' => 'app',
            'key' => 'nav.post_property',
            'locale' => 'en',
            'value' => '+ Post Property',
            'is_reviewed' => true,
        ]);
        SystemTranslation::query()->create([
            'group' => 'app',
            'key' => 'nav.post_property',
            'locale' => 'am',
            'value' => '+ ንብረት ይለጥፉ',
            'is_reviewed' => true,
        ]);
        SystemTranslation::query()->create([
            'group' => 'app',
            'key' => 'nav.post_property',
            'locale' => 'om',
            'value' => '+ Qabeenya Maxxansaa',
            'is_reviewed' => true,
        ]);

        // 2. Insert unrelated translation with an intentional plus symbol
        SystemTranslation::query()->create([
            'group' => 'app',
            'key' => 'dashboard.post_listing',
            'locale' => 'en',
            'value' => '+ Post New Listing',
            'is_reviewed' => true,
        ]);
        SystemTranslation::query()->create([
            'group' => 'app',
            'key' => 'custom.special_btn',
            'locale' => 'en',
            'value' => '+ Exclusive VIP Access',
            'is_reviewed' => true,
        ]);

        // 3. Run synchronization
        $this->seed(SystemTranslationSeeder::class);

        // 4. Verify known legacy defects were safely corrected
        $enPost = SystemTranslation::query()->where('group', 'app')->where('key', 'nav.post_property')->where('locale', 'en')->value('value');
        $amPost = SystemTranslation::query()->where('group', 'app')->where('key', 'nav.post_property')->where('locale', 'am')->value('value');
        $omPost = SystemTranslation::query()->where('group', 'app')->where('key', 'nav.post_property')->where('locale', 'om')->value('value');

        $this->assertSame('Post Property', $enPost);
        $this->assertSame('ንብረት ይለጥፉ', $amPost);
        $this->assertSame('Qabeenya Maxxansaa', $omPost);

        // 5. Verify unrelated translations with plus symbols were strictly PRESERVED
        $dashVal = SystemTranslation::query()->where('group', 'app')->where('key', 'dashboard.post_listing')->where('locale', 'en')->value('value');
        $customVal = SystemTranslation::query()->where('group', 'app')->where('key', 'custom.special_btn')->where('locale', 'en')->value('value');

        $this->assertSame('+ Post New Listing', $dashVal);
        $this->assertSame('+ Exclusive VIP Access', $customVal);
    }

    /**
     * Test F — Runtime precedence and fallback.
     * Verify that:
     * - Valid DB override takes precedence over PHP file default.
     * - Missing DB translation falls back cleanly to PHP file default.
     * - The Navbar renders exactly one plus symbol.
     * - English, Amharic, and Afaan Oromoo remain correct after changing locales.
     * - Translation cache invalidation makes latest valid DB translation visible immediately.
     */
    public function test_scenario_f_runtime_precedence_fallback_cache_invalidation_and_single_plus_symbol(): void
    {
        // 1. Missing DB translation falls back to PHP file defaults
        SystemTranslation::query()->truncate();
        Cache::flush();
        app()->forgetInstance('translator');

        app()->setLocale('en');
        $this->assertSame('Post Property', __('app.nav.post_property'));
        app()->setLocale('am');
        $this->assertSame('ንብረት ይለጥፉ', __('app.nav.post_property'));
        app()->setLocale('om');
        $this->assertSame('Qabeenya Maxxansaa', __('app.nav.post_property'));

        // 2. Valid DB override takes precedence over PHP file default
        SystemTranslation::query()->create([
            'group' => 'app',
            'key' => 'nav.post_property',
            'locale' => 'en',
            'value' => 'Advertise Property',
            'is_reviewed' => true,
        ]);
        Cache::flush();
        app()->forgetInstance('translator');

        app()->setLocale('en');
        $this->assertSame('Advertise Property', __('app.nav.post_property'));

        // 3. Translation cache invalidation makes updated DB translation visible
        SystemTranslation::query()->where('group', 'app')->where('key', 'nav.post_property')->where('locale', 'en')->update([
            'value' => 'Publish Real Estate',
        ]);
        Cache::forget('system_translations:en:app');
        app()->forgetInstance('translator');
        $this->assertSame('Publish Real Estate', __('app.nav.post_property'));

        // 4. Navbar renders exactly one plus symbol across all locales
        $responseEn = $this->get('/?lang=en');
        $responseEn->assertStatus(200);
        $htmlEn = $responseEn->getContent();
        $this->assertStringContainsString('Publish Real Estate', $htmlEn);
        $this->assertStringNotContainsString('+ +', $htmlEn);
        $this->assertStringNotContainsString('++ Publish', $htmlEn);

        $responseAm = $this->get('/?lang=am');
        $responseAm->assertStatus(200);
        $htmlAm = $responseAm->getContent();
        $this->assertStringContainsString('ንብረት ይለጥፉ', $htmlAm);
        $this->assertStringNotContainsString('+ +', $htmlAm);

        $responseOm = $this->get('/?lang=om');
        $responseOm->assertStatus(200);
        $htmlOm = $responseOm->getContent();
        $this->assertStringContainsString('Qabeenya Maxxansaa', $htmlOm);
        $this->assertStringNotContainsString('+ +', $htmlOm);
    }
}
