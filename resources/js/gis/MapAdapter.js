import {
    attachBaseLayerControl,
    createMapConfig,
    escapeMapHtml,
    installTrackpadZoom,
    normalizeMapMode,
    observeMapResize,
} from './baseLayers.js';

/**
 * Provider-Agnostic Map Adapter for Ethiopian Real Estate Platform (SRS Section 149 & Milestone 1).
 * Uses shared Roadmap & Satellite Leaflet tile layers with responsive container sizing and rich popup cards.
 */
export class MapAdapter {
    constructor(containerId, options = {}) {
        this.containerId = containerId;
        this.provider = options.provider || 'osm';
        this.center = options.center || [9.0192, 38.7525]; // Addis Ababa default
        this.zoom = options.zoom || 13;
        this.initialMode = normalizeMapMode(options.initialMode || options.layer);
        this.onPinMoved = options.onPinMoved || (() => {});
        this.onBoundsChanged = options.onBoundsChanged || (() => {});
        this.map = null;
        this.activePin = null;
        this.markers = new Map();
        this.layerController = null;
        this.currentLayerType = this.initialMode;
        this.stopResizeObserver = null;
    }

    init(L) {
        if (!L) {
            console.error('Leaflet library is required to initialize MapAdapter');
            return this;
        }

        const container = document.getElementById(this.containerId);
        if (!container) {
            return this;
        }

        // Initialize Leaflet Map
        this.map = L.map(this.containerId, createMapConfig({
            center: this.center,
            zoom: this.zoom,
        }));

        // Add standard zoom control at top-right
        L.control.zoom({ position: 'topright' }).addTo(this.map);

        // Attach shared Roadmap / Satellite layer switcher control
        const attached = attachBaseLayerControl(L, this.map, {
            position: 'topleft',
            initialMode: this.initialMode,
            onChange: (mode) => {
                this.currentLayerType = mode;
            },
        });
        this.layerController = attached.controller;
        this.baseLayers = attached.controller.layers;
        this.stopResizeObserver = observeMapResize(container, this.map);
        this.stopTrackpadZoom = installTrackpadZoom(this.map, container, { mode: 'wheel_and_pinch' });

        // Debounced viewport boundary change listener for map-based property search
        let debounceTimer = null;
        this.map.on('moveend', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                const bounds = this.map.getBounds();
                this.onBoundsChanged({
                    ne_lat: bounds.getNorthEast().lat,
                    ne_lng: bounds.getNorthEast().lng,
                    sw_lat: bounds.getSouthWest().lat,
                    sw_lng: bounds.getSouthWest().lng,
                });
            }, 350);
        });

        return this;
    }

    switchLayer(layerType) {
        if (!this.map || !this.layerController) return;
        this.currentLayerType = this.layerController.setMode(normalizeMapMode(layerType));
    }

    enablePinDrop(L, initialLat = 9.0192, initialLng = 38.7525) {
        if (!this.map || !L) return;

        this.activePin = L.marker([initialLat, initialLng], { draggable: true }).addTo(this.map);

        this.activePin.on('dragend', (event) => {
            const pos = event.target.getLatLng();
            this.onPinMoved({ lat: pos.lat, lng: pos.lng });
        });

        this.map.on('click', (event) => {
            this.activePin.setLatLng(event.latlng);
            this.onPinMoved({ lat: event.latlng.lat, lng: event.latlng.lng });
        });
    }

    setCenter(lat, lng, zoom = null) {
        if (this.map) {
            this.map.setView([lat, lng], zoom || this.map.getZoom());
            if (this.activePin) {
                this.activePin.setLatLng([lat, lng]);
            }
        }
    }

    renderPriceMarkers(L, listings = []) {
        if (!this.map || !L) return;

        this.markers.forEach((marker) => this.map.removeLayer(marker));
        this.markers.clear();

        listings.forEach((item) => {
            const safePrice = escapeMapHtml(item.compact_price || '');
            const safeSubcity = escapeMapHtml(item.subcity || 'Addis Ababa');
            const safeTitle = escapeMapHtml(item.title || 'Property Listing');
            const safeFormattedPrice = escapeMapHtml(item.price_formatted || item.compact_price || '');
            const safeUrl = escapeMapHtml(item.url || '#');
            const safeImage = item.image_url ? escapeMapHtml(item.image_url) : '';

            const icon = L.divIcon({
                className: 'ep-price-pin-wrapper',
                html: `<div class="px-2.5 py-1 rounded-full bg-slate-900 text-white text-xs font-bold shadow-md border border-slate-700 whitespace-nowrap hover:bg-teal-700 hover:scale-105 transition cursor-pointer">${safePrice}</div>`
            });

            const marker = L.marker([item.lat, item.lng], { icon }).addTo(this.map);

            // Rich Urbano Discovery Card Popup
            const imageHtml = safeImage
                ? `<div style="height: 110px; width: 100%; border-radius: 12px; overflow: hidden; margin-bottom: 8px;"><img src="${safeImage}" style="width: 100%; height: 100%; object-fit: cover;" alt="${safeTitle}"></div>`
                : '';

            const popupContent = `
                <div style="font-family: 'Inter', system-ui, sans-serif; font-size: 12px; line-height: 1.4; max-width: 240px; padding: 2px;">
                    ${imageHtml}
                    <div style="font-size: 10px; text-transform: uppercase; font-weight: 700; color: #0d9488; letter-spacing: 0.5px;">${safeSubcity}</div>
                    <div style="font-size: 13px; font-weight: 800; color: #0f172a; margin-top: 2px; margin-bottom: 4px;">${safeTitle}</div>
                    <div style="font-size: 14px; font-weight: 800; color: #0f766e;">${safeFormattedPrice}</div>
                    <div style="font-size: 11px; color: #64748b; margin-top: 2px;">${Number(item.bedrooms) || 0} Beds • ${Number(item.bathrooms) || 0} Baths • ${Number(item.area_sqm) || 0} m²</div>
                    <div style="margin-top: 8px; padding-top: 6px; border-top: 1px solid #f1f5f9;">
                        <a href="${safeUrl}" style="display: inline-block; width: 100%; text-align: center; background: #0f172a; color: white; padding: 6px 12px; border-radius: 8px; font-size: 11px; font-weight: 700; text-decoration: none;">View Details &rarr;</a>
                    </div>
                </div>
            `;

            marker.bindPopup(popupContent, { maxWidth: 280, minWidth: 220, className: 'ep-urbano-map-popup' });
            this.markers.set(item.id, marker);
        });
    }
}
