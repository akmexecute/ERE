/**
 * Shared Leaflet base tile layers (Roadmap & Satellite), layer switcher control,
 * and responsive container resize observer for all ERE marketplace & listing maps.
 */

const FALLBACK_ROADMAP_URL = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
const FALLBACK_ROADMAP_ATTR = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';
const FALLBACK_SATELLITE_URL = 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}';
const FALLBACK_SATELLITE_ATTR = '&copy; Esri, Maxar, Earthstar Geographics';

export function normalizeMapMode(mode) {
    return mode === 'satellite' ? 'satellite' : 'roadmap';
}

export function escapeMapHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

export function getBaseLayerConfigs() {
    const cfg = typeof window !== 'undefined' && window.MAP_CONFIG ? window.MAP_CONFIG : {};
    const roadmapUrl = cfg.roadmapUrl || cfg.defaultUrl || FALLBACK_ROADMAP_URL;
    const roadmapAttr = cfg.roadmapAttribution || cfg.defaultAttribution || FALLBACK_ROADMAP_ATTR;

    return {
        roadmap: {
            url: roadmapUrl,
            options: {
                attribution: roadmapAttr,
                subdomains: 'abc',
                maxNativeZoom: 19,
                maxZoom: 19,
            },
        },
        satellite: {
            url: cfg.satelliteUrl || FALLBACK_SATELLITE_URL,
            options: {
                attribution: cfg.satelliteAttribution || FALLBACK_SATELLITE_ATTR,
                // Esri World Imagery native ceiling in many Ethiopian cities is zoom 18;
                // scaling beyond zoom 18 preserves visual detail instead of returning blank tiles.
                maxNativeZoom: 18,
                maxZoom: 19,
            },
        },
    };
}

export function createBaseLayers(L) {
    const configs = getBaseLayerConfigs();

    return {
        roadmap: L.tileLayer(configs.roadmap.url, configs.roadmap.options),
        satellite: L.tileLayer(configs.satellite.url, configs.satellite.options),
    };
}

export function createBaseLayerController(L, map, options = {}) {
    const layers = createBaseLayers(L);
    let currentMode = normalizeMapMode(options.initialMode);
    const listeners = new Set();

    if (typeof options.onChange === 'function') {
        listeners.add(options.onChange);
    }

    layers[currentMode].addTo(map);

    const setMode = (nextMode) => {
        const normalized = normalizeMapMode(nextMode);
        if (normalized !== currentMode) {
            if (map.hasLayer(layers[currentMode])) {
                map.removeLayer(layers[currentMode]);
            }
            layers[normalized].addTo(map);
            layers[normalized].bringToBack?.();
            currentMode = normalized;
        } else if (!map.hasLayer(layers[currentMode])) {
            layers[currentMode].addTo(map);
            layers[currentMode].bringToBack?.();
        }

        listeners.forEach((cb) => {
            try {
                cb(currentMode);
            } catch {
                // Keep switcher resilient if a listener throws.
            }
        });

        return currentMode;
    };

    const onChange = (cb) => {
        if (typeof cb === 'function') {
            listeners.add(cb);
            return () => listeners.delete(cb);
        }
        return () => {};
    };

    const destroy = () => {
        listeners.clear();
        Object.values(layers).forEach((layer) => {
            if (map.hasLayer(layer)) {
                map.removeLayer(layer);
            }
        });
    };

    return {
        layers,
        getMode: () => currentMode,
        setMode,
        onChange,
        destroy,
    };
}

export function attachBaseLayerControl(L, map, options = {}) {
    const controller = options.controller || createBaseLayerController(L, map, {
        initialMode: options.initialMode,
        onChange: options.onChange,
    });

    const buttons = {};
    let controlInstance = null;

    const syncButtons = (activeMode) => {
        Object.entries(buttons).forEach(([mode, btn]) => {
            const isActive = mode === activeMode;
            btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            btn.dataset.active = isActive ? 'true' : 'false';
        });
    };

    const unsubscribe = controller.onChange(syncButtons);

    const LayerSwitchControl = L.Control.extend({
        options: {
            position: options.position || 'topright',
        },
        onAdd() {
            const wrapper = L.DomUtil.create('div', 'ere-map-layer-switcher leaflet-bar');
            wrapper.setAttribute('role', 'group');
            wrapper.setAttribute('aria-label', 'Map style switcher');

            L.DomEvent.disableClickPropagation(wrapper);
            L.DomEvent.disableScrollPropagation(wrapper);

            [
                { mode: 'roadmap', label: 'Roadmap' },
                { mode: 'satellite', label: 'Satellite' },
            ].forEach(({ mode, label }) => {
                const btn = L.DomUtil.create('button', 'ere-map-layer-btn', wrapper);
                btn.type = 'button';
                btn.textContent = label;
                btn.dataset.mapLayerMode = mode;

                L.DomEvent.on(btn, 'click', (e) => {
                    L.DomEvent.stop(e);
                    controller.setMode(mode);
                });

                buttons[mode] = btn;
            });

            syncButtons(controller.getMode());
            return wrapper;
        },
        onRemove() {
            unsubscribe();
        },
    });

    controlInstance = new LayerSwitchControl();
    controlInstance.addTo(map);

    return {
        controller,
        control: controlInstance,
        setMode: controller.setMode,
        getMode: controller.getMode,
    };
}

export function observeMapResize(containerEl, map, options = {}) {
    if (!containerEl || !map) {
        return () => {};
    }

    let rafId = null;
    let lastWidth = containerEl.offsetWidth;
    let lastHeight = containerEl.offsetHeight;
    let hasBeenVisible = lastWidth > 0 && lastHeight > 0;

    const refresh = () => {
        if (rafId !== null) {
            cancelAnimationFrame(rafId);
        }
        rafId = requestAnimationFrame(() => {
            rafId = null;
            if (!document.body.contains(containerEl)) {
                return;
            }
            const width = containerEl.offsetWidth;
            const height = containerEl.offsetHeight;
            if (width > 0 && height > 0) {
                map.invalidateSize({ animate: false });
                if (!hasBeenVisible) {
                    hasBeenVisible = true;
                    options.onFirstVisible?.(map);
                }
                lastWidth = width;
                lastHeight = height;
            }
        });
    };

    let observer = null;
    if (typeof ResizeObserver !== 'undefined') {
        observer = new ResizeObserver((entries) => {
            for (const entry of entries) {
                const { width, height } = entry.contentRect;
                if (width > 0 && height > 0 && (!hasBeenVisible || Math.abs(width - lastWidth) > 1 || Math.abs(height - lastHeight) > 1)) {
                    refresh();
                    break;
                }
            }
        });
        observer.observe(containerEl);
    }

    const onWindowResize = () => refresh();
    const onInvalidateEvent = (e) => {
        if (!e?.detail?.id || e.detail.id === containerEl.id) {
            refresh();
        }
    };
    window.addEventListener('resize', onWindowResize);
    window.addEventListener('ere-map-invalidate', onInvalidateEvent);

    // Ensure first settled layout paint validates dimensions (e.g. inside flex/grid/Alpine toggles).
    refresh();

    return () => {
        if (rafId !== null) {
            cancelAnimationFrame(rafId);
        }
        observer?.disconnect();
        window.removeEventListener('resize', onWindowResize);
        window.removeEventListener('ere-map-invalidate', onInvalidateEvent);
    };
}

export function createMapConfig(overrides = {}) {
    return {
        zoomControl: false,
        scrollWheelZoom: false,
        bounceAtZoomLimits: false,
        worldCopyJump: true,
        minZoom: 4,
        maxZoom: 19,
        zoomSnap: 0.25,
        zoomDelta: 1,
        ...overrides,
    };
}

/**
 * Smooth trackpad & pinch zoom handler for Leaflet maps:
 * - Intercepts trackpad pinch (ctrlKey/metaKey wheel) inside any map container so Chromium
 *   never zooms the whole webpage alongside the map.
 * - Accumulates fractional wheel ticks in rAF with clamped step size so trackpad inertia
 *   cannot catapult across multiple whole integer zoom levels at once.
 */
export function installTrackpadZoom(map, containerEl, options = {}) {
    if (!map || !containerEl) {
        return () => {};
    }

    const mode = options.mode === 'wheel_and_pinch' ? 'wheel_and_pinch' : 'pinch_only';
    let targetZoom = map.getZoom();
    let lastMousePoint = null;
    let rafId = null;
    let lastWheelAt = 0;
    let isApplyingWheelZoom = false;

    const flushZoom = () => {
        rafId = null;
        if (!document.body.contains(containerEl)) {
            return;
        }
        const minZ = map.getMinZoom();
        const maxZ = map.getMaxZoom();
        const clamped = Math.max(minZ, Math.min(maxZ, targetZoom));
        const snapped = Math.round(clamped * 4) / 4;

        if (Math.abs(snapped - map.getZoom()) >= 0.01) {
            isApplyingWheelZoom = true;
            try {
                if (lastMousePoint) {
                    map.setZoomAround(lastMousePoint, snapped, { animate: false });
                } else {
                    map.setZoom(snapped, { animate: false });
                }
            } finally {
                isApplyingWheelZoom = false;
            }
        }
    };

    const onWheel = (e) => {
        const isPinch = Boolean(e.ctrlKey || e.metaKey);
        if (!isPinch && mode !== 'wheel_and_pinch') {
            return;
        }

        let rawDeltaY = e.deltaY || 0;
        if (e.deltaMode === 1) {
            rawDeltaY *= 16;
        } else if (e.deltaMode === 2) {
            rawDeltaY *= 100;
        }

        const absX = Math.abs(e.deltaX || 0);
        const absY = Math.abs(rawDeltaY);

        if (isPinch) {
            e.preventDefault();
            e.stopPropagation();
        } else {
            if (absY < 0.5 || absX > absY * 1.5) {
                return;
            }
            e.preventDefault();
            e.stopPropagation();
        }

        const now = performance.now();
        if (now - lastWheelAt > 180) {
            targetZoom = map.getZoom();
        }
        lastWheelAt = now;

        const clampedDelta = Math.max(-45, Math.min(45, rawDeltaY));
        const sensitivity = isPinch ? 110 : 220;
        targetZoom = Math.max(
            map.getMinZoom(),
            Math.min(map.getMaxZoom(), targetZoom - (clampedDelta / sensitivity))
        );

        lastMousePoint = map.mouseEventToContainerPoint(e);

        if (rafId === null) {
            rafId = requestAnimationFrame(flushZoom);
        }
    };

    containerEl.addEventListener('wheel', onWheel, { passive: false });

    const onZoomEnd = () => {
        if (!isApplyingWheelZoom && rafId === null) {
            targetZoom = map.getZoom();
        }
    };
    map.on('zoomend', onZoomEnd);

    return () => {
        if (rafId !== null) {
            cancelAnimationFrame(rafId);
        }
        containerEl.removeEventListener('wheel', onWheel);
        map.off('zoomend', onZoomEnd);
    };
}
