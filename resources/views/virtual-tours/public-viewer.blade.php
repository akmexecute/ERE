<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $tour->title }} &middot; ERE 360° Virtual Tour</title>

    <!-- Tailwind / App CSS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Pannellum 360° Panorama Viewer CSS & JS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/pannellum@2.5.6/build/pannellum.css"/>
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/pannellum@2.5.6/build/pannellum.js"></script>

    <style>
        #panorama-container {
            width: 100%;
            height: 100vh;
            background-color: #1d1d1f;
        }
        .pnlm-load-button {
            background-color: #315c50 !important;
        }
        .custom-hotspot-pin {
            width: 32px;
            height: 32px;
            background: rgba(49, 92, 80, 0.92);
            border: 2px solid white;
            border-radius: 50%;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(29,29,31,0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
            transition: transform 0.2s;
        }
        .custom-hotspot-pin:hover {
            transform: scale(1.15);
            background: #1d1d1f;
        }
    </style>
</head>
<body class="h-full bg-[#f5f5f7] text-[#1d1d1f] overflow-hidden relative" x-data="{ currentScene: '{{ $payload['default_scene_id'] ?? array_key_first($payload['scenes'] ?? []) }}', scenes: {{ \Illuminate\Support\Js::from($payload['scenes'] ?? []) }} }">

    <!-- Top Overlay Bar (responsive wrapping to prevent 390px overflow) -->
    <div class="absolute top-3 left-3 right-3 z-20 flex flex-wrap items-center justify-between gap-2 pointer-events-none">
        <div class="pointer-events-auto bg-white/90 backdrop-blur-xl border border-[#e7e7ea] px-3.5 py-2 rounded-full shadow-lg flex items-center gap-2.5 max-w-full overflow-hidden">
            <a href="/" class="inline-flex items-center gap-1.5 font-bold text-xs tracking-tight text-[#1d1d1f] shrink-0">
                <span class="inline-grid place-items-center w-6 h-6 rounded-[7px] bg-[#1d1d1f] text-white text-[11px] font-bold">E</span>
                <span>ere</span>
            </a>
            <span class="text-[#d8d8dc]">|</span>
            <div class="min-w-0">
                <h1 class="text-xs font-bold text-[#1d1d1f] truncate">{{ $tour->title }}</h1>
                <div class="text-[10px] text-[#6e6e73] truncate">Public 360° Virtual Walkthrough &middot; All Visitors Welcome</div>
            </div>
        </div>

        <!-- Room Scene Selector Dropdown -->
        @if(!empty($payload['scenes']))
            <div class="pointer-events-auto flex items-center gap-2 shrink-0">
                <select
                    x-model="currentScene"
                    @change="window.pannellumViewer && window.pannellumViewer.loadScene(currentScene)"
                    class="bg-white/95 backdrop-blur-xl border border-[#e7e7ea] text-[#1d1d1f] text-xs font-medium rounded-full px-3.5 py-2 shadow-lg focus:ring-[#315c50] focus:border-[#315c50]"
                >
                    <template x-for="(sceneData, sceneKey) in scenes" :key="sceneKey">
                        <option :value="sceneKey" x-text="sceneData.title"></option>
                    </template>
                </select>

                <button
                    type="button"
                    onclick="if (document.fullscreenElement) { document.exitFullscreen(); } else { document.documentElement.requestFullscreen(); }"
                    class="bg-white/95 backdrop-blur-xl border border-[#e7e7ea] hover:bg-[#dce8e2] text-[#1d1d1f] text-xs font-semibold px-3.5 py-2 rounded-full shadow-lg transition hidden sm:inline-flex"
                >
                    ⛶ Fullscreen
                </button>
            </div>
        @endif
    </div>

    <!-- 360° Panorama Stage Container -->
    <div id="panorama-container"></div>

    <!-- Bottom Attribution / Helper -->
    <div class="absolute bottom-3 left-3 right-3 z-20 flex flex-wrap items-center justify-between gap-2 pointer-events-none">
        <div class="pointer-events-auto bg-white/90 backdrop-blur-xl border border-[#e7e7ea] text-[#1d1d1f] px-3.5 py-2 rounded-full text-[11px] font-medium shadow-lg hidden sm:block">
            Drag or swipe to rotate 360° · Select rooms to navigate
        </div>
        <div class="pointer-events-auto ml-auto">
            <a
                href="{{ route('listings.show', $tour->property?->listing?->slug ?? $tour->property_id) }}"
                class="bg-[#315c50] hover:bg-[#25463d] text-white text-xs font-semibold px-4 py-2 rounded-full shadow-lg transition inline-flex items-center gap-1.5"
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
                container.innerHTML = '<div class="flex items-center justify-center h-full text-slate-400 text-sm">No 360° scenes available yet for this tour.</div>';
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
                container.innerHTML = '<div class="flex items-center justify-center h-full text-slate-400 text-sm">360° Viewer requires WebGL. Please refresh with WebGL enabled.</div>';
            }
        });
    </script>
</body>
</html>

