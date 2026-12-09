<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domains\Localization\Services\TranslationManager;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

final class SetLocaleMiddleware
{
    public const array SUPPORTED_LOCALES = ['en', 'am', 'om'];

    public function __construct(
        private ?TranslationManager $translationManager = null
    ) {
        $this->translationManager = $translationManager ?? app(TranslationManager::class);
    }

    public function handle(Request $request, Closure $next): Response
    {
        $supported = $this->translationManager?->getSupportedLocaleCodes(enabledOnly: true) ?? self::SUPPORTED_LOCALES;

        $queryLang = $request->query('lang');
        $normalizedQuery = is_string($queryLang) ? strtolower(trim($queryLang)) : null;

        $requestedLocale = $normalizedQuery
            ?? $request->session()->get('locale')
            ?? $request->user()?->preferred_locale
            ?? 'en';

        $normalizedRequested = strtolower(trim((string) $requestedLocale));
        $locale = in_array($normalizedRequested, $supported, true)
            ? $normalizedRequested
            : 'en';

        if ($normalizedQuery !== null && in_array($normalizedQuery, $supported, true)) {
            $request->session()->put('locale', $locale);

            if ($request->user()) {
                $request->user()->update(['preferred_locale' => $locale]);
            }
        }

        App::setLocale($locale);

        return $next($request);
    }
}
