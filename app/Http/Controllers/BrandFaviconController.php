<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\CMA\Services\CmaThemeManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

final class BrandFaviconController extends Controller
{
    /**
     * Serve the active brand favicon (uploaded image redirect or SVG monogram badge).
     */
    public function __invoke(CmaThemeManager $themeManager): Response|RedirectResponse
    {
        $brand = $themeManager->resolveBrand();

        if ($brand['has_image_logo']) {
            return redirect()->away($brand['logo_url']);
        }

        return response(
            $themeManager->buildMonogramFaviconSvg(
                $brand['monogram_text'],
                $brand['logo_bg_color'],
                $brand['logo_text_color']
            ),
            200,
            [
                'Content-Type' => 'image/svg+xml; charset=UTF-8',
                'Cache-Control' => 'public, max-age=300',
            ]
        );
    }
}
