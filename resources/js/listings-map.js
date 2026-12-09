/**
 * Interactive Property Listings Map (Leaflet + Shared Default/Satellite Base Layers).
 * Supports single or multiple [data-map-panel] widgets on /listings, /stays, and /projects.
 */
import L from 'leaflet';
import {
    attachBaseLayerControl,
    createMapConfig,
    escapeMapHtml,
    installTrackpadZoom,
    observeMapResize,
} from './gis/baseLayers.js';

function createPinIcon(markerData, isHighlighted = false) {
    const label = escapeMapHtml(markerData.compact_price || markerData.price_formatted || 'View');
    const bgClass = isHighlighted
        ? 'bg-[#315c50] text-white scale-110 ring-2 ring-[#dce8e2]'
        : 'bg-[#1d1d1f] text-white hover:bg-[#315c50]';

    return L.divIcon({
        className: 'ere-custom-pin',
        html: `<div class="ere-pin-center"><div class="ere-price-marker-pill px-2.5 py-1 rounded-full text-[11px] font-semibold tracking-tight whitespace-nowrap shadow-md border border-white/25 transition-colors duration-150 ${bgClass}">${label}</div></div>`,
        iconSize: [0, 0],
        iconAnchor: [0, 0],
    });
}

function buildPopupHtml(marker) {
    const title = escapeMapHtml(marker.title || 'Property');
    const subtitle = escapeMapHtml(marker.subtitle || '');
    const price = escapeMapHtml(marker.price_formatted || marker.compact_price || '');
    const url = escapeMapHtml(marker.url || '#');
    const image = escapeMapHtml(marker.image || '');

    return `
        <div style="font-family: -apple-system, BlinkMacSystemFont, 'Inter', sans-serif; width: 230px; color: #1d1d1f;">
            ${image ? `
                <div style="position: relative; height: 118px; border-radius: 12px; overflow: hidden; margin-bottom: 10px; background: #ece8df;">
                    <img src="${image}" alt="${title}" style="width: 100%; height: 100%; object-fit: cover;">
                    <span style="position: absolute; bottom: 8px; left: 8px; padding: 3px 9px; border-radius: 9999px; background: rgba(29,29,31,0.88); color: #ffffff; font-size: 11px; font-weight: 700;">${price}</span>
                </div>
            ` : ''}
            ${subtitle ? `<div style="font-size: 10px; font-weight: 600; color: #315c50; margin-bottom: 3px;">${subtitle}</div>` : ''}
            <div style="font-size: 13px; font-weight: 700; line-height: 1.3; margin-bottom: 8px;">${title}</div>
            ${!image && price ? `<div style="font-size: 13px; font-weight: 700; color: #315c50; margin-bottom: 8px;">${price}</div>` : ''}
            <a href="${url}" style="display: block; width: 100%; text-align: center; padding: 7px 12px; border-radius: 9999px; background: #1d1d1f; color: #ffffff; font-size: 11px; font-weight: 600; text-decoration: none;">
                View Details
            </a>
        </div>
    `;
}

function mountMapPanel(wrapper) {
    if (!wrapper || wrapper.dataset.mapInitialized === '1') {
        return;
    }

    const targetId = wrapper.dataset.mapTarget || 'ere-leaflet-map';
    const mapEl = document.getElementById(targetId);
    if (!mapEl) {
        return;
    }

    wrapper.dataset.mapInitialized = '1';

    let markersData = [];
    try {
        markersData = JSON.parse(wrapper.dataset.markers || '[]');
    } catch {
        markersData = [];
    }

    const centerLat = Number.parseFloat(wrapper.dataset.centerLat) || 9.010793;
    const centerLng = Number.parseFloat(wrapper.dataset.centerLng) || 38.761252;
    const defaultZoom = Number.parseInt(wrapper.dataset.zoom, 10) || 12;

    const validLatLngs = [];
    markersData.forEach((m) => {
        const lat = Number.parseFloat(m.lat);
        const lng = Number.parseFloat(m.lng);
        if (Number.isFinite(lat) && Number.isFinite(lng) && (lat !== 0 || lng !== 0)) {
            validLatLngs.push([lat, lng]);
        }
    });

    const map = L.map(mapEl, createMapConfig({
        center: [centerLat, centerLng],
        zoom: defaultZoom,
    }));

    const applyInitialViewport = () => {
        if (validLatLngs.length === 1) {
            map.setView(validLatLngs[0], Math.max(defaultZoom, 14), { animate: false });
        } else if (validLatLngs.length > 1) {
            map.fitBounds(L.latLngBounds(validLatLngs), {
                padding: [44, 44],
                maxZoom: 14,
                animate: false,
            });
        } else {
            map.setView([centerLat, centerLng], defaultZoom, { animate: false });
        }
    };

    // Fit bounds before attaching base tile layers so only settled-zoom tiles are requested.
    if (mapEl.offsetWidth > 0 && mapEl.offsetHeight > 0) {
        applyInitialViewport();
    }

    L.control.zoom({ position: 'bottomright' }).addTo(map);
    attachBaseLayerControl(L, map, {
        position: 'topright',
        initialMode: wrapper.dataset.defaultLayer || 'roadmap',
    });

    const markerLayerMap = new Map();
    const cards = document.querySelectorAll('[data-property-card]');

    const highlightCard = (id) => {
        cards.forEach((card) => {
            if (String(card.dataset.propertyId) === String(id)) {
                card.classList.add('ring-2', 'ring-[#315c50]', 'shadow-2xl');
            } else {
                card.classList.remove('ring-2', 'ring-[#315c50]', 'shadow-2xl');
            }
        });
    };

    markersData.forEach((m) => {
        const lat = Number.parseFloat(m.lat);
        const lng = Number.parseFloat(m.lng);
        if (!Number.isFinite(lat) || !Number.isFinite(lng) || (lat === 0 && lng === 0)) {
            return;
        }

        const marker = L.marker([lat, lng], {
            icon: createPinIcon(m, false),
        }).addTo(map);

        marker.bindPopup(buildPopupHtml(m), {
            maxWidth: 260,
            className: 'ere-leaflet-popup',
        });

        marker.on('mouseover', () => {
            marker.setIcon(createPinIcon(m, true));
            highlightCard(m.id);
        });

        marker.on('mouseout', () => {
            marker.setIcon(createPinIcon(m, false));
        });

        marker.on('click', () => {
            highlightCard(m.id);
        });

        markerLayerMap.set(String(m.id), { marker, data: m });
    });

    cards.forEach((card) => {
        card.addEventListener('mouseenter', () => {
            const entry = markerLayerMap.get(String(card.dataset.propertyId));
            if (entry) {
                entry.marker.setIcon(createPinIcon(entry.data, true));
                entry.marker.setZIndexOffset(500);
            }
        });

        card.addEventListener('mouseleave', () => {
            const entry = markerLayerMap.get(String(card.dataset.propertyId));
            if (entry) {
                entry.marker.setIcon(createPinIcon(entry.data, false));
                entry.marker.setZIndexOffset(0);
            }
        });
    });

    observeMapResize(mapEl, map, {
        onFirstVisible: () => applyInitialViewport(),
    });
    installTrackpadZoom(map, mapEl, { mode: 'pinch_only' });

    const loadingEl = wrapper.querySelector('[data-map-loading]');
    if (loadingEl) {
        loadingEl.style.display = 'none';
    }

    if (wrapper._x_dataStack && wrapper._x_dataStack[0]) {
        wrapper._x_dataStack[0].mapLoaded = true;
    }

    window.dispatchEvent(new CustomEvent('ere-map-loaded', { detail: { id: targetId } }));
}

export function initListingsMap(containerId = null) {
    if (containerId) {
        const mapEl = document.getElementById(containerId);
        const wrapper = mapEl?.closest('[data-map-panel]');
        if (wrapper) {
            mountMapPanel(wrapper);
        }
        return;
    }

    document.querySelectorAll('[data-map-panel]').forEach((wrapper) => {
        mountMapPanel(wrapper);
    });
}

window.initListingsMap = initListingsMap;

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initListingsMap());
} else {
    initListingsMap();
}
