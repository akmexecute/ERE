/**
 * EthioProperty (ERE) — Interactive Listings Leaflet Map Chunk
 * Custom Gold Price-Pill HTML Markers & Bidirectional Hover Sync with Listing Cards
 */
import L from 'leaflet';

export function initListingsMap(containerId = 'ere-leaflet-map') {
    const mapEl = document.getElementById(containerId);
    if (!mapEl) return;

    const parent = mapEl.closest('[data-map-panel]');
    let markersData = [];
    let centerLat = 9.010793;
    let centerLng = 38.761252;
    let zoom = 12;

    if (parent) {
        try {
            markersData = JSON.parse(parent.getAttribute('data-markers') || '[]');
        } catch (e) {
            markersData = [];
        }
        centerLat = parseFloat(parent.getAttribute('data-center-lat')) || centerLat;
        centerLng = parseFloat(parent.getAttribute('data-center-lng')) || centerLng;
        zoom = parseInt(parent.getAttribute('data-zoom'), 10) || zoom;
    }

    // Initialize Leaflet Map
    const map = L.map(containerId, {
        zoomControl: false,
        attributionControl: false,
        scrollWheelZoom: false,
    }).setView([centerLat, centerLng], zoom);

    // Zoom control in bottom right
    L.control.zoom({ position: 'bottomright' }).addTo(map);

    // Dark Architectural CartoDB Tile Layer (matching luxury dark theme)
    L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
        attribution: '&copy; OpenStreetMap &copy; CARTO',
        subdomains: 'abcd',
        maxZoom: 19,
    }).addTo(map);

    const markerMap = new Map();

    // Custom Gold Price-Pill Marker Creator
    markersData.forEach((item) => {
        if (!item.lat || !item.lng) return;

        const customIcon = L.divIcon({
            className: 'ep-price-marker-icon',
            html: `
                <div class="ep-marker-pill group" data-marker-id="${item.id}">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold tracking-tight bg-[#C5A059] text-[#121212] shadow-xl border border-[#121212]/40 transition-transform duration-200 hover:scale-110 hover:bg-[#D8B570] select-none whitespace-nowrap cursor-pointer">
                        ${item.price_formatted || 'ETB ' + item.price}
                    </span>
                </div>
            `,
            iconSize: [80, 28],
            iconAnchor: [40, 14],
        });

        const marker = L.marker([item.lat, item.lng], { icon: customIcon }).addTo(map);

        // Rich Popup Window
        const popupContent = `
            <div class="w-60 bg-[#1B1D20] text-[#F3F2EE] rounded-[10px] overflow-hidden border border-[#2C3138] shadow-2xl font-sans text-xs">
                <div class="relative w-full h-28 bg-[#121212]">
                    <img src="${item.image}" alt="${item.title}" class="w-full h-full object-cover">
                    <div class="absolute bottom-2 left-2">
                        <span class="font-serif font-bold text-sm text-[#C5A059] drop-shadow-md">
                            ${item.price_formatted}
                        </span>
                    </div>
                </div>
                <div class="p-3 space-y-2">
                    <h4 class="font-bold text-xs truncate text-[#F3F2EE] font-serif">${item.title}</h4>
                    <a href="${item.url}" class="block text-center w-full py-1.5 rounded-[4px] bg-[#C5A059] text-[#121212] font-semibold text-[11px] hover:bg-[#D8B570] transition">
                        View Property Details &rarr;
                    </a>
                </div>
            </div>
        `;

        marker.bindPopup(popupContent, {
            className: 'ere-custom-leaflet-popup',
            maxWidth: 280,
            closeButton: false,
        });

        markerMap.set(String(item.id), marker);
    });

    // Bidirectional sync with DOM property cards
    document.querySelectorAll('[data-property-card]').forEach((card) => {
        const propId = card.getAttribute('data-property-id');
        if (!propId || !markerMap.has(propId)) return;

        const marker = markerMap.get(propId);

        card.addEventListener('mouseenter', () => {
            const el = marker.getElement();
            if (el) {
                el.classList.add('scale-125', 'z-50');
                const span = el.querySelector('span');
                if (span) span.style.backgroundColor = '#FFFFFF';
            }
        });

        card.addEventListener('mouseleave', () => {
            const el = marker.getElement();
            if (el) {
                el.classList.remove('scale-125', 'z-50');
                const span = el.querySelector('span');
                if (span) span.style.backgroundColor = '';
            }
        });
    });

    // Notify Alpine that map is loaded
    if (parent && parent._x_dataStack && parent._x_dataStack[0]) {
        parent._x_dataStack[0].mapLoaded = true;
    }
}

// Auto-run if element present
if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => initListingsMap());
    } else {
        initListingsMap();
    }
}

