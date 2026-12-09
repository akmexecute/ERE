import Alpine from 'alpinejs';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { MapAdapter } from './gis/MapAdapter.js';
import * as EreMapLayers from './gis/baseLayers.js';

window.Alpine = Alpine;
window.L = L;
window.MapAdapter = MapAdapter;
window.EreMapLayers = EreMapLayers;

Alpine.store('preferences', {
    calendar: localStorage.getItem('ep_calendar') || 'ethiopian',
    toggleCalendar() {
        this.calendar = this.calendar === 'ethiopian' ? 'gregorian' : 'ethiopian';
        localStorage.setItem('ep_calendar', this.calendar);
    }
});

Alpine.store('theme', {
    mode: localStorage.getItem('ere_theme') || 'light',
    init() {
        this.apply();
    },
    toggle() {
        this.mode = this.mode === 'dark' ? 'light' : 'dark';
        localStorage.setItem('ere_theme', this.mode);
        this.apply();
    },
    apply() {
        if (this.mode === 'light') {
            document.documentElement.setAttribute('data-theme', 'light');
            document.documentElement.classList.add('light');
            document.documentElement.classList.remove('dark');
        } else {
            document.documentElement.setAttribute('data-theme', 'dark');
            document.documentElement.classList.add('dark');
            document.documentElement.classList.remove('light');
        }
    }
});

window.ereSplitPaneMixin = (mapId, storageKey = 'ere_browse_split') => ({
    showMap: (() => {
        try {
            const saved = localStorage.getItem(`${storageKey}_v2_open`);
            return saved === null ? true : saved === '1';
        } catch {
            return true;
        }
    })(),
    mapWidthPct: (() => {
        try {
            const raw = Number.parseFloat(localStorage.getItem(`${storageKey}_v2_width`) || '34');
            return Number.isFinite(raw) ? Math.min(64, Math.max(22, raw)) : 34;
        } catch {
            return 34;
        }
    })(),
    isResizing: false,
    isDesktop: typeof window !== 'undefined' ? window.innerWidth >= 1024 : true,
    initSplitPane() {
        const updateBp = () => {
            this.isDesktop = window.innerWidth >= 1024;
        };
        updateBp();
        window.addEventListener('resize', updateBp, { passive: true });
    },
    toggleMapPanel() {
        this.showMap = !this.showMap;
        try {
            localStorage.setItem(`${storageKey}_v2_open`, this.showMap ? '1' : '0');
        } catch {
            // ignore storage errors
        }
        if (this.showMap) {
            this.$nextTick(() => {
                window.dispatchEvent(new CustomEvent('ere-map-invalidate', { detail: { id: mapId } }));
            });
        }
    },
    setMapPreset(pct) {
        if (!this.showMap) {
            this.showMap = true;
            try {
                localStorage.setItem(`${storageKey}_v2_open`, '1');
            } catch {
                // ignore storage errors
            }
        }
        this.mapWidthPct = Math.min(64, Math.max(22, Number(pct) || 34));
        try {
            localStorage.setItem(`${storageKey}_v2_width`, String(this.mapWidthPct));
        } catch {
            // ignore storage errors
        }
        this.$nextTick(() => {
            window.dispatchEvent(new CustomEvent('ere-map-invalidate', { detail: { id: mapId } }));
        });
    },
    startMapResize(event) {
        if (!this.isDesktop || !this.showMap) {
            return;
        }
        const wrap = this.$refs.splitContainer;
        if (!wrap) {
            return;
        }
        event.preventDefault();
        this.isResizing = true;
        document.body.classList.add('ere-resizing');

        const onMove = (e) => {
            const clientX = e.touches ? e.touches[0].clientX : e.clientX;
            const rect = wrap.getBoundingClientRect();
            const isRtl = document.documentElement.dir === 'rtl';
            const rightDist = isRtl ? (clientX - rect.left) : (rect.right - clientX);
            const pct = (rightDist / Math.max(rect.width, 1)) * 100;
            this.mapWidthPct = Math.round(Math.min(64, Math.max(22, pct)) * 10) / 10;
            window.dispatchEvent(new CustomEvent('ere-map-invalidate', { detail: { id: mapId } }));
        };

        const onUp = () => {
            this.isResizing = false;
            document.body.classList.remove('ere-resizing');
            try {
                localStorage.setItem(`${storageKey}_v2_width`, String(this.mapWidthPct));
            } catch {
                // ignore storage errors
            }
            window.dispatchEvent(new CustomEvent('ere-map-invalidate', { detail: { id: mapId } }));
            window.removeEventListener('pointermove', onMove);
            window.removeEventListener('pointerup', onUp);
        };

        window.addEventListener('pointermove', onMove);
        window.addEventListener('pointerup', onUp);
    },
});

Alpine.start();

/**
 * Haven UI1/UI2 Motion & Scroll-Reveal Engine
 * Zero-flicker above-the-fold rendering, staggered card cadence, sticky header elevation,
 * and automatic failsafe so dynamic Alpine tabs or scrolled sections never remain hidden.
 */
(function initHavenMotion() {
    if (typeof window === 'undefined' || typeof document === 'undefined') {
        return;
    }

    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const root = document.documentElement;
    root.classList.add('haven-motion');

    function assignStaggerIndexes(scope = document) {
        scope.querySelectorAll('.haven-stagger, .ere-stagger, .viva-stagger, .city-grid').forEach((container) => {
            Array.from(container.children).forEach((child, idx) => {
                child.style.setProperty('--haven-i', String(Math.min(idx, 10)));
            });
        });
    }

    function setupScrollTopbar() {
        const update = () => {
            const scrolled = window.scrollY > 14;
            document.querySelectorAll('.topbar, [data-haven-topbar]').forEach((el) => {
                el.classList.toggle('scrolled', scrolled);
            });
        };
        update();
        window.addEventListener('scroll', update, { passive: true });
    }

    function setupReveals() {
        const targets = Array.from(document.querySelectorAll('.haven-reveal, [data-haven-reveal], .viva-reveal, .ere-panel, .haven-card:not(.ere-panel)'));
        if (!targets.length) {
            return;
        }

        if (prefersReduced || !('IntersectionObserver' in window)) {
            targets.forEach((el) => el.classList.add('in'));
            return;
        }

        const vh = window.innerHeight || 900;
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('in');
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.05, rootMargin: '40px 0px -16px 0px' }
        );

        targets.forEach((el, index) => {
            el.style.setProperty('--haven-i', String(Math.min(index, 6)));
            const rect = el.getBoundingClientRect();
            if (rect.top < vh * 0.96 || el.dataset.havenImmediate === 'true') {
                requestAnimationFrame(() => el.classList.add('in'));
            } else {
                observer.observe(el);
            }
        });

        // Re-check reveals when Alpine toggles tabs/accordions or dynamically inserts cards
        document.addEventListener('click', () => {
            setTimeout(() => {
                document.querySelectorAll('.haven-reveal:not(.in), [data-haven-reveal]:not(.in), .viva-reveal:not(.in), .ere-panel:not(.in), .haven-card:not(.ere-panel):not(.in)').forEach((el) => {
                    const rect = el.getBoundingClientRect();
                    if (rect.width > 0 && rect.height > 0 && rect.top < (window.innerHeight || 900)) {
                        el.classList.add('in');
                    }
                });
            }, 60);
        });
    }

    const boot = () => {
        assignStaggerIndexes();
        setupScrollTopbar();
        setupReveals();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
