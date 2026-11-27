<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\Localization\Services\TranslationManager;
use Illuminate\Database\Seeder;

final class SystemTranslationSeeder extends Seeder
{
    public function run(TranslationManager $translationManager): void
    {
        $translationManager->syncFileDefaultsToDatabase();
    }
}
