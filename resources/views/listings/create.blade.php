<x-app-layout>
    <div class="min-h-screen bg-[var(--bg)] pb-14 text-[var(--ink)]">
        <section class="haven-page-hero mb-8">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 haven-fade">
                <a href="{{ url('/dashboard') }}" class="haven-breadcrumb font-semibold mb-2">← {{ __('listings.back_to_dashboard') }}</a>
                <h1 class="text-2xl sm:text-4xl font-extrabold text-white tracking-tight font-display">{{ __('listings.post_title') }}</h1>
                <p class="text-sm text-white/80 mt-1">{{ __('listings.post_subtitle') }}</p>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10">
            <form
                x-data="{
                    priceEtb: 25000000,
                    areaSqm: 250,
                    lat: 9.0192,
                    lng: 38.7525,
                    calculatePricePerSqm() {
                        if (this.areaSqm > 0) {
                            return Math.round(this.priceEtb / this.areaSqm).toLocaleString();
                        }
                        return '0';
                    }
                }"
                class="space-y-6 haven-stagger"
            >
                <!-- Basic Details -->
                <div class="haven-card p-6 sm:p-8 space-y-5">
                    <h3 class="text-base font-bold text-[var(--ink)] font-display border-b border-[var(--line)] pb-3">{{ __('listings.overview') }}</h3>
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('listings.title_input') }}</label>
                        <input type="text" placeholder="{{ __('listings.title_placeholder') }}" class="haven-input text-sm">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('listings.price_input') }}</label>
                            <input type="number" x-model.number="priceEtb" class="haven-input text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('listings.area_input') }}</label>
                            <input type="number" x-model.number="areaSqm" class="haven-input text-sm">
                        </div>
                    </div>

                    <!-- Calculated Rate Display -->
                    <div class="p-4 haven-card-muted bg-[var(--accent-soft)] border-[var(--accent)]/25 flex items-center justify-between text-xs text-[var(--accent)]">
                        <span class="font-medium">{{ __('listings.calculated_rate') }}</span>
                        <strong class="font-mono text-sm tabular-nums">ETB <span x-text="calculatePricePerSqm()"></span> / m²</strong>
                    </div>
                </div>

                <!-- Cascading Location Picker (Module 02) -->
                <x-location.cascading-picker />

                <!-- Interactive Pin Drop Map -->
                <div
                    x-data="{
                        adapter: null,
                        initCreateMap() {
                            if (!window.L || !window.MapAdapter) return;
                            this.adapter = new window.MapAdapter('create-map', {
                                center: [9.0192, 38.7525],
                                zoom: 13,
                                onPinMoved: (pos) => {
                                    lat = pos.lat;
                                    lng = pos.lng;
                                }
                            });
                            this.adapter.init(window.L);
                            this.adapter.enablePinDrop(window.L, 9.0192, 38.7525);
                        }
                    }"
                    x-init="
                        $nextTick(() => {
                            const checkL = setInterval(() => {
                                if (window.L && window.MapAdapter) {
                                    clearInterval(checkL);
                                    initCreateMap();
                                }
                            }, 100);
                        });
                        window.addEventListener('location-selected', (e) => {
                            if (adapter && e.detail.lat && e.detail.lng) {
                                adapter.setCenter(e.detail.lat, e.detail.lng, 15);
                            }
                        });
                    "
                    class="haven-card overflow-hidden"
                >
                    <div class="p-4 sm:p-5 border-b border-[var(--line)] flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-[var(--ink)]">{{ __('listings.pin_drop_title') }}</h3>
                            <p class="text-xs text-[var(--muted)]">Drag marker to exact compound entrance or plot boundary</p>
                        </div>
                        <span class="haven-pill font-mono text-[11px]">EPSG:4326</span>
                    </div>
                    <div id="create-map" class="w-full h-80 z-10"></div>
                </div>

                <button
                    type="button"
                    @click="window.dispatchEvent(new CustomEvent('notify', { detail: { message: 'Property draft saved successfully!' } }))"
                    class="btn btn-primary w-full justify-center py-3.5 text-sm cursor-pointer haven-btn-press"
                >
                    {{ __('listings.publish_btn') }}
                </button>
            </form>
        </div>
    </div>
</x-app-layout>
