@php
    $cmaBrand = app(\App\Domains\CMA\Services\CmaThemeManager::class)->resolveBrand();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $tour->title }} &middot; {{ $cmaBrand['site_title'] }} 360° Virtual Tour</title>
    <x-cma.brand-favicon :brand="$cmaBrand" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=Noto+Sans+Ethiopic:wght@400..700&display=swap" rel="stylesheet">

    <!-- Tailwind / App CSS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Pannellum 360° Panorama Viewer CSS & JS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/pannellum@2.5.6/build/pannellum.css"/>
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/pannellum@2.5.6/build/pannellum.js"></script>

    <style>
        #panorama-container {
            width: 100%;
            height: 100vh;
            background-color: var(--bg);
        }
        .pnlm-load-button {
            background-color: var(--accent) !important;
        }
        .custom-hotspot-pin {
            width: 32px;
            height: 32px;
            background: rgba(241, 90, 36, 0.94);
            border: 2px solid white;
            border-radius: 50%;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(14, 34, 56, 0.35);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
            transition: transform 0.2s;
        }
        .custom-hotspot-pin:hover {
            transform: scale(1.15);
            background: var(--ink);
        }
    </style>
</head>
<body class="h-full bg-[var(--bg)] text-[var(--ink)] overflow-hidden relative" x-data="{ currentScene: '{{ $payload['default_scene_id'] ?? array_key_first($payload['scenes'] ?? []) }}', scenes: {{ \Illuminate\Support\Js::from($payload['scenes'] ?? []) }} }">

    <!-- Top Overlay Bar (responsive wrapping to prevent 390px overflow) -->
    <div class="absolute top-3 left-3 right-3 z-20 flex flex-wrap items-center justify-between gap-2 pointer-events-none">
        <div class="pointer-events-auto bg-[var(--surface)]/90 backdrop-blur-xl border border-[var(--line)] px-3.5 py-2 rounded-full shadow-lg flex items-center gap-2.5 max-w-full overflow-hidden">
            <a href="/" class="inline-flex items-center gap-1.5 font-bold text-xs tracking-tight text-[var(--ink)] shrink-0">
                <x-cma.brand-logo size="sm" labelMode="wordmark" />
            </a>
            <span class="text-[var(--line)]">|</span>
            <div class="min-w-0">
                <h1 class="text-xs font-bold font-display text-[var(--ink)] truncate">{{ $tour->title }}</h1>
                <div class="text-[10px] text-[var(--muted)] truncate">Public 360° Virtual Walkthrough &middot; All Visitors Welcome</div>
            </div>
        </div>

        <!-- Room Scene Selector Dropdown -->
        @if(!empty($payload['scenes']))
            <div class="pointer-events-auto flex items-center gap-2 shrink-0">
                <select
                    x-model="currentScene"
                    @change="window.pannellumViewer && window.pannellumViewer.loadScene(currentScene)"
                    class="bg-[var(--surface)]/95 backdrop-blur-xl border border-[var(--line)] text-[var(--ink)] text-xs font-medium rounded-full px-3.5 py-2 shadow-lg focus:ring-[var(--accent)] focus:border-[var(--accent)]"
                >
                    <template x-for="(sceneData, sceneKey) in scenes" :key="sceneKey">
                        <option :value="sceneKey" x-text="sceneData.title"></option>
                    </template>
                </select>

                <button
                    type="button"
                    onclick="if (document.fullscreenElement) { document.exitFullscreen(); } else { document.documentElement.requestFullscreen(); }"
                    class="bg-[var(--surface)]/95 backdrop-blur-xl border border-[var(--line)] hover:bg-[var(--accent-soft)] text-[var(--ink)] text-xs font-semibold px-3.5 py-2 rounded-full shadow-lg transition hidden sm:inline-flex items-center gap-1.5 cursor-pointer"
                >
                    <x-ere.icon name="maximize-2" />
                    <span>Fullscreen</span>
                </button>
            </div>
        @endif
    </div>

    <!-- 360° Panorama Stage Container -->
    <div id="panorama-container"></div>

    <!-- Bottom Attribution / Helper -->
    <div class="absolute bottom-3 left-3 right-3 z-20 flex flex-wrap items-center justify-between gap-2 pointer-events-none">
        <div class="pointer-events-auto bg-[var(--surface)]/90 backdrop-blur-xl border border-[var(--line)] text-[var(--ink)] px-3.5 py-2 rounded-full text-[11px] font-medium shadow-lg hidden sm:block">
            Drag or swipe to rotate 360° · Select rooms to navigate
        </div>
        <div class="pointer-events-auto ml-auto">
            <a
                href="{{ route('listings.show', $tour->property?->listing?->slug ?? $tour->property_id) }}"
                class="bg-[var(--accent)] hover:bg-[var(--ink)] text-white text-xs font-semibold px-4 py-2 rounded-full shadow-lg transition inline-flex items-center gap-1.5"
            >
                View Listing Details ↗
            </a>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const payload = @js($payload);
            const container = document.getElementById('panorama-container');

            if (!payload.scenes || Object.keys(payload.scenes).length === 0) {
                container.innerHTML = '<div class="flex items-center justify-center h-full text-[var(--muted)] text-sm">No 360° scenes available yet for this tour.</div>';
                return;
            }

            if (typeof pannellum !== 'undefined') {
                try {
                    window.pannellumViewer = pannellum.viewer('panorama-container', {
                        default: {
                            firstScene: payload.default_scene_id || Object.keys(payload.scenes)[0],
                            author: "Ethiopian Real Estate Marketplace",
                            sceneFadeDuration: 1000,
                            autoLoad: true,
                            autoRotate: -2,
                            showZoomCtrl: true,
                            showFullscreenCtrl: false
                        },
                        scenes: payload.scenes
                    });
                } catch (e) {
                    console.error("Pannellum initialization fallback:", e);
                }
            } else {
                container.innerHTML = '<div class="flex items-center justify-center h-full text-[var(--muted)] text-sm">360° Viewer requires WebGL. Please refresh with WebGL enabled.</div>';
            }
        });
    </script>
</body>
</html>

