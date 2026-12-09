<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domains\Administration\Services\SettingService;
use App\Domains\Localization\Services\TranslationManager;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class SettingController extends Controller
{
    public function index(Request $request, TranslationManager $translationManager, SettingService $settingService): View
    {
        $user = $request->user();
        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        $canViewSecurity = $user->hasRole('super_admin')
            || $user->hasRole('platform_admin')
            || $user->hasPermission('security.view')
            || $user->hasPermission('security.manage');

        $canViewLanguages = $user->hasRole('super_admin')
            || $user->hasRole('platform_admin')
            || $user->hasPermission('language.view')
            || $user->hasPermission('language.manage');

        if (! $canViewSecurity && ! $canViewLanguages) {
            abort(403, 'Unauthorized access to site settings.');
        }

        $translations = $canViewLanguages ? $translationManager->getAllTranslations() : [];
        $activeTab = (string) $request->query('tab', $canViewLanguages ? 'translations' : 'settings');

        // Extract available categories
        $categories = ! empty($translations)
            ? array_values(array_unique(array_column($translations, 'page')))
            : [];
        sort($categories);

        return view('admin.settings', [
            'translations' => $translations,
            'categories' => $categories,
            'activeTab' => $activeTab,
            'settings' => $settingService->all(allowPrivate: $canViewSecurity),
        ]);
    }

    public function updateTranslations(Request $request, TranslationManager $translationManager): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! ($user->hasRole('super_admin') || $user->hasRole('platform_admin') || $user->hasPermission('language.manage'))) {
            abort(403, 'Unauthorized to modify system translations.');
        }

        $localeCodes = $translationManager->getSupportedLocaleCodes(enabledOnly: false);
        $rules = ['translations' => ['required', 'array']];
        foreach ($localeCodes as $code) {
            $rules["translations.*.{$code}"] = ['nullable', 'string'];
        }

        $validated = $request->validate($rules);

        $translationManager->saveTranslations($validated['translations'], auth()->id());

        return redirect()->to(url('/admin/settings?tab=translations'))
            ->with('status', 'Website translations successfully saved! All pages will now reflect these words.');
    }

    public function addPhrase(Request $request, TranslationManager $translationManager): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! ($user->hasRole('super_admin') || $user->hasRole('platform_admin') || $user->hasPermission('language.manage'))) {
            abort(403, 'Unauthorized to add system translation phrases.');
        }

        $validated = $request->validate([
            'group' => ['required', 'string', 'in:app,auth,marketplace,stays,crm,projects,listings'],
            'key' => ['required', 'string', 'regex:/^[a-zA-Z0-9_\.]+$/'],
            'en' => ['required', 'string'],
            'am' => ['required', 'string'],
            'om' => ['required', 'string'],
        ]);

        $fullKey = $validated['group'].'.'.trim($validated['key']);

        $translationManager->addNewPhrase(
            fullKey: $fullKey,
            en: $validated['en'],
            am: $validated['am'],
            om: $validated['om'],
            adminId: auth()->id()
        );

        return redirect()->to(url('/admin/settings?tab=translations'))
            ->with('status', "New translation phrase [{$fullKey}] added successfully!");
    }
}
