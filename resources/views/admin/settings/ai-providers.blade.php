<x-ere.dashboard-shell
    :title="__('app.ai_providers.title')"
    :subtitle="__('app.ai_providers.subtitle')"
    activeWorkspace="admin"
    activeNav="admin_ai_providers"
    :breadcrumbs="[
        ['label' => __('National Admin Center'), 'url' => route('admin.dashboard')],
        ['label' => __('AI Provider Engine')],
    ]"
>
    <div
        x-data="aiProviderDashboard({
            csrfToken: '{{ csrf_token() }}',
            aiEnabled: {{ $data['ai_enabled'] ? 'true' : 'false' }},
            activeProvider: '{{ $data['active_provider_id'] }}',
            routes: {
                toggle: '{{ route('admin.settings.ai_providers.toggle') }}',
                switchActive: '{{ route('admin.settings.ai_providers.switch') }}',
                testGeneration: '{{ route('admin.settings.ai_providers.test_generation') }}',
            },
            providers: {{ Js::from($data['providers']) }}
        })"
        @notify.window="showToast($event.detail.message, $event.detail.type || 'success')"
        @active-provider-changed.window="activeProvider = $event.detail.providerId"
        class="space-y-8"
    >
        <!-- Flash & Alert Messages -->
        @if(session('status'))
            <div class="rounded-2xl bg-[var(--accent-soft)]/75 border border-[var(--accent)]/20 px-4 py-3 text-[var(--ink)] text-xs flex items-center justify-between gap-3 haven-fade">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex h-2 w-2 rounded-full bg-[var(--accent)] shrink-0"></span>
                    <span class="font-medium">{{ session('status') }}</span>
                </div>
                <button type="button" @click="$el.parentElement.remove()" aria-label="{{ __('Dismiss') }}" class="text-[var(--accent)] hover:text-[var(--ink)] font-bold p-1 inline-flex items-center justify-center cursor-pointer"><x-ere.icon name="x" /></button>
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 p-4 text-rose-900 dark:text-rose-200 text-xs haven-fade">
                <div class="font-bold flex items-center gap-2 mb-1">
                    <x-ere.icon name="alert-triangle" />
                    <span>{{ __('Please correct the following errors:') }}</span>
                </div>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Dynamic Action Toast -->
        <div
            x-show="toast.visible"
            x-cloak
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2"
            :class="toast.type === 'success' ? 'bg-[#0e2238] text-[#ff8e66] border-[#f15a24]/40' : 'bg-rose-950 text-rose-100 border-rose-800'"
            class="fixed top-5 right-5 z-50 px-4 py-3 rounded-2xl shadow-xl border text-xs font-medium flex items-center gap-3 max-w-md"
        >
            <span x-show="toast.type === 'success'" class="inline-flex shrink-0"><x-ere.icon name="check-circle" /></span>
            <span x-show="toast.type !== 'success'" x-cloak class="inline-flex shrink-0"><x-ere.icon name="x-circle" /></span>
            <span x-text="toast.message" class="flex-1"></span>
            <button type="button" @click="toast.visible = false" aria-label="{{ __('Dismiss') }}" class="text-white/70 hover:text-white font-bold p-1 inline-flex items-center justify-center cursor-pointer"><x-ere.icon name="x" /></button>
        </div>

        <!-- SECTION 1: GLOBAL AI GENERATION FEATURE SWITCH -->
        <div class="haven-card p-6 sm:p-7 haven-reveal">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="space-y-1.5 max-w-2xl">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="inline-flex h-2.5 w-2.5 rounded-full" :class="aiEnabled ? 'bg-[var(--accent)] animate-pulse' : 'bg-[var(--line)]'"></span>
                        <h2 class="text-lg font-semibold font-display tracking-tight text-[var(--ink)]">
                            {{ __('app.ai_providers.global_toggle_title') }}
                        </h2>
                        <span
                            class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border"
                            :class="aiEnabled ? 'bg-[var(--accent-soft)] text-[var(--accent)] border-[var(--accent)]/20' : 'bg-[var(--surface-2)] text-[var(--muted)] border-[var(--line)]'"
                            x-text="aiEnabled ? '{{ __('app.ai_providers.status_active') }}' : '{{ __('app.ai_providers.status_inactive') }}'"
                        >
                            {{ $data['ai_enabled'] ? __('app.ai_providers.status_active') : __('app.ai_providers.status_inactive') }}
                        </span>
                    </div>
                    <p class="text-xs text-[var(--muted)] leading-relaxed">
                        {{ __('app.ai_providers.global_toggle_desc') }}
                    </p>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <button
                        type="button"
                        id="ai-toggle-btn"
                        @click="toggleGlobalAi()"
                        :disabled="togglingAi"
                        class="px-5 py-2.5 rounded-full text-xs font-semibold transition flex items-center gap-2 cursor-pointer haven-btn-press"
                        :class="aiEnabled ? 'bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/50 hover:bg-rose-100 dark:hover:bg-rose-900/50' : 'bg-[var(--ink)] text-[var(--surface)] hover:bg-[var(--accent)] hover:text-white'"
                    >
                        <template x-if="togglingAi">
                            <svg class="ere-icon animate-spin h-4 w-4" viewBox="0 0 24 24" fill="none">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.75"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                        </template>
                        <span x-text="aiEnabled ? '{{ __('app.ai_providers.turn_off') }}' : '{{ __('app.ai_providers.turn_on') }}'">
                            {{ $data['ai_enabled'] ? __('app.ai_providers.turn_off') : __('app.ai_providers.turn_on') }}
                        </span>
                    </button>
                </div>
            </div>

            <!-- Active Provider Quick Pill -->
            <div class="mt-5 pt-4 border-t border-[var(--line)] flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex flex-wrap items-center gap-2 text-[var(--muted)]">
                    <span class="font-medium text-[var(--ink)]">{{ __('app.ai_providers.active_provider_title') }}:</span>
                    <span class="font-semibold text-[var(--accent)] font-mono bg-[var(--accent-soft)] px-2.5 py-0.5 rounded-full border border-[var(--accent)]/20" x-text="providers[activeProvider]?.provider_name || activeProvider">
                        {{ $data['active_provider_name'] }}
                    </span>
                    <span class="text-[var(--muted)]/50">|</span>
                    <span class="text-[var(--muted)] font-mono break-all" x-text="providers[activeProvider]?.selected_model || 'No model'">
                        {{ $data['active_model'] }}
                    </span>
                </div>
                <div class="text-[11px] text-[var(--muted)]">
                    <span x-show="providers[activeProvider]?.has_api_key" class="text-[var(--accent)] font-medium">● {{ __('Credential Active') }}</span>
                    <span x-show="!providers[activeProvider]?.has_api_key" class="text-amber-700 dark:text-amber-400 font-medium">▲ {{ __('Needs Configuration') }}</span>
                </div>
            </div>
        </div>

        <!-- SECTION 2: THREE DEDICATED PROVIDER CARDS -->
        <div class="haven-reveal">
            <div class="mb-4">
                <h3 class="text-base font-semibold font-display tracking-tight text-[var(--ink)]">
                    {{ __('Supported LLM Provider Configurations') }}
                </h3>
                <p class="text-xs text-[var(--muted)] mt-0.5">
                    {{ __('Credentials are encrypted at rest with AES-256-CBC. API keys are never returned to the browser in plaintext.') }}
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 haven-stagger">
                @foreach(['gemini', 'groq', 'openrouter'] as $pId)
                    @php
                        $cfg = $data['providers'][$pId] ?? null;
                        $providerTitle = match($pId) {
                            'gemini' => __('app.ai_providers.provider_gemini'),
                            'groq' => __('app.ai_providers.provider_groq'),
                            'openrouter' => __('app.ai_providers.provider_openrouter'),
                        };
                        $providerLogo = match($pId) {
                            'gemini' => 'sparkles',
                            'groq' => 'zap',
                            'openrouter' => 'globe',
                        };
                    @endphp

                    <div
                        x-data="providerCard({
                            id: '{{ $pId }}',
                            name: '{{ $providerTitle }}',
                            activeProvider: '{{ $data['active_provider_id'] }}',
                            models: {{ Js::from($cfg['available_models'] ?? []) }},
                            selectedModel: '{{ $cfg['selected_model'] ?? '' }}',
                            hasKey: {{ ($cfg['has_api_key'] ?? false) ? 'true' : 'false' }},
                            status: '{{ $cfg['connection_status'] ?? 'not_configured' }}',
                            lastError: {{ Js::from($cfg['last_error_message'] ?? null) }},
                            lastTestedAt: {{ Js::from($cfg['last_tested_at'] ?? null) }},
                            catalogueRefreshedAt: {{ Js::from($cfg['catalogue_refreshed_at'] ?? null) }},
                            pricingVerifiedAt: {{ Js::from($cfg['pricing_verified_at'] ?? '2026-11-11') }},
                            pricingSource: {{ Js::from($cfg['pricing_source'] ?? null) }},
                            routes: {
                                update: '{{ route('admin.settings.ai_providers.update', $pId) }}',
                                test: '{{ route('admin.settings.ai_providers.test', $pId) }}',
                                delete: '{{ route('admin.settings.ai_providers.delete', $pId) }}',
                                switchActive: '{{ route('admin.settings.ai_providers.switch') }}',
                                refreshModels: '{{ route('admin.settings.ai_providers.refresh_models', $pId) }}',
                            }
                        })"
                        @active-provider-changed.window="activeProvider = $event.detail.providerId"
                        id="provider-card-{{ $pId }}"
                        data-provider-card="{{ $pId }}"
                        class="haven-card-hover border transition flex flex-col justify-between relative"
                        :class="activeProvider === '{{ $pId }}' ? 'border-[var(--accent)] ring-2 ring-[var(--accent)]/15' : 'border-[var(--line)] hover:border-[var(--line-strong)]'"
                    >
                        <!-- Provider Card Header -->
                        <div class="p-5 border-b border-[var(--line)]">
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <div class="flex items-center gap-2">
                                    <span class="w-8 h-8 rounded-xl bg-[var(--accent-soft)] text-[var(--accent)] inline-flex items-center justify-center shrink-0"><x-ere.icon :name="$providerLogo" /></span>
                                    <h4 class="font-semibold font-display tracking-tight text-[var(--ink)] text-sm">{{ $providerTitle }}</h4>
                                </div>

                                <div class="flex items-center gap-1.5">
                                    <!-- Active Engine Pill -->
                                    <span
                                        x-show="activeProvider === '{{ $pId }}'"
                                        class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[var(--accent-soft)] text-[var(--accent)] border border-[var(--accent)]/20"
                                    >
                                        {{ __('app.ai_providers.is_active_badge') }}
                                    </span>

                                    <!-- Status Pill -->
                                    <span
                                        class="px-2 py-0.5 rounded-full text-[10px] font-semibold"
                                        :class="{
                                            'bg-[var(--accent-soft)] text-[var(--accent)] border border-[var(--accent)]/20': status === 'connected',
                                            'bg-rose-50 dark:bg-rose-950/30 text-rose-800 dark:text-rose-300 border border-rose-200 dark:border-rose-800/50': status === 'error',
                                            'bg-[var(--surface-2)] text-[var(--muted)] border border-[var(--line)]': status === 'not_configured'
                                        }"
                                        x-text="statusLabel()"
                                    >
                                        {{ $cfg['connection_status'] ?? 'not_configured' }}
                                    </span>
                                </div>
                            </div>

                            <p class="text-[11px] text-[var(--muted)]">
                                @if($pId === 'gemini')
                                    {{ __('app.ai_providers.gemini_desc') }}
                                @elseif($pId === 'groq')
                                    {{ __('app.ai_providers.groq_desc') }}
                                @else
                                    {{ __('app.ai_providers.openrouter_desc') }}
                                @endif
                            </p>
                        </div>

                        <!-- Provider Card Body & Form -->
                        <div class="p-5 space-y-4 flex-1">
                            <!-- API Key Input -->
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <label class="font-semibold text-[var(--ink)]">
                                        {{ __('app.ai_providers.api_key_label') }}
                                    </label>
                                    <div class="flex items-center gap-2">
                                        <span
                                            x-show="hasKey && !newApiKey"
                                            class="text-[11px] text-[var(--accent)] font-medium inline-flex items-center gap-1"
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full bg-[var(--accent)]"></span>
                                            {{ __('app.ai_providers.key_saved_badge') }}
                                        </span>
                                        <span
                                            x-show="!hasKey && !newApiKey"
                                            class="text-[11px] text-[var(--muted)]"
                                        >
                                            {{ __('app.ai_providers.key_missing_badge') }}
                                        </span>
                                    </div>
                                </div>

                                <div class="relative">
                                    <input
                                        :type="showKeyText ? 'text' : 'password'"
                                        x-model="newApiKey"
                                        :placeholder="hasKey ? '•••••••••••••••••••• (Leave blank to keep current)' : '{{ __('app.ai_providers.api_key_placeholder') }}'"
                                        class="haven-input w-full text-xs font-mono pr-16 transition"
                                        autocomplete="off"
                                        data-provider="{{ $pId }}"
                                    />
                                    <button
                                        type="button"
                                        x-show="newApiKey"
                                        @click="showKeyText = !showKeyText"
                                        class="absolute right-2 top-1/2 -translate-y-1/2 text-[10px] text-[var(--ink)] hover:bg-[var(--accent-soft)] px-2.5 py-0.5 rounded-full bg-[var(--surface-2)] border border-[var(--line)] font-medium cursor-pointer transition"
                                        x-text="showKeyText ? '{{ __('app.ai_providers.hide_key') }}' : '{{ __('app.ai_providers.show_key') }}'"
                                    ></button>
                                </div>
                            </div>

                            <!-- Model Selector with Dynamic Refresh & Tier Classification -->
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <label class="font-semibold text-[var(--ink)]">
                                        {{ __('app.ai_providers.selected_model') }}
                                    </label>
                                    <button
                                        type="button"
                                        @click="refreshModels()"
                                        :disabled="refreshingModels"
                                        class="text-[11px] text-[var(--accent)] hover:text-[var(--ink)] font-medium inline-flex items-center gap-1 cursor-pointer hover:underline disabled:opacity-50"
                                        title="{{ __('app.ai_providers.refresh_models') }}"
                                    >
                                        <span class="inline-flex" :class="refreshingModels ? 'animate-spin' : ''"><x-ere.icon name="refresh-cw" /></span>
                                        <span x-text="refreshingModels ? '{{ __('app.ai_providers.refreshing_models') }}' : '{{ __('app.ai_providers.refresh_models') }}'"></span>
                                    </button>
                                </div>

                                <!-- Standard Dropdown Selector -->
                                <select
                                    x-show="!customModelMode"
                                    x-model="selectedModel"
                                    class="haven-select w-full text-xs"
                                >
                                    <template x-for="m in models" :key="m.id">
                                        <option :value="m.id" x-text="m.name + ' (' + (m.context_window || '') + ')'"></option>
                                    </template>
                                </select>

                                <!-- Custom Model Identifier Input -->
                                <div x-show="customModelMode" class="space-y-1">
                                    <input
                                        type="text"
                                        x-model="selectedModel"
                                        placeholder="e.g. meta-llama/llama-3.3-70b-instruct"
                                        class="haven-input w-full text-xs font-mono"
                                    />
                                </div>

                                <!-- Tier Pill & Custom Identifier Toggle -->
                                <div class="flex items-center justify-between text-[11px] pt-0.5">
                                    <button
                                        type="button"
                                        @click="customModelMode = !customModelMode"
                                        class="text-[var(--muted)] hover:text-[var(--ink)] underline cursor-pointer"
                                        x-text="customModelMode ? '← Standard catalogue' : '+ Custom identifier'"
                                    ></button>

                                    <span
                                        class="px-2 py-0.5 rounded text-[10px] font-semibold border"
                                        :class="currentModelIsFree() ? 'bg-[var(--accent-soft)] text-[var(--accent)] border-[var(--accent)]/20' : 'bg-[var(--surface-2)] text-[var(--ink)] border-[var(--line)]'"
                                        x-text="currentModelTierLabel()"
                                    ></span>
                                </div>

                                <!-- Cost Advisory Alert -->
                                <div
                                    x-show="currentModelCostWarning()"
                                    class="p-2 rounded bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/50 text-amber-900 dark:text-amber-300 text-[11px] leading-tight flex items-start gap-1.5"
                                >
                                    <span class="shrink-0 inline-flex"><x-ere.icon name="alert-triangle" /></span>
                                    <span x-text="currentModelCostWarning()"></span>
                                </div>

                                <!-- Quota & Pricing Transparency Notice (Accurate, Non-Universal) -->
                                <div class="pt-2 border-t border-[var(--line)] text-[11px] text-[var(--muted)] space-y-1.5">
                                    <div class="bg-[var(--surface-2)] p-2.5 rounded-xl border border-[var(--line)] space-y-0.5">
                                        <div class="flex items-center gap-1.5 font-semibold text-[var(--ink)] text-[11px]">
                                            <x-ere.icon name="bar-chart-2" class="text-[var(--accent)]" />
                                            <span x-text="currentModelQuotaAllowance()"></span>
                                        </div>
                                        <p class="text-[10px] text-[var(--muted)] leading-tight pl-4" x-text="currentModelQuotaNotice()"></p>
                                    </div>

                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="text-[var(--muted)]">{{ __('app.ai_providers.pricing_label') }}:</span>
                                        <span class="font-mono text-[var(--ink)] text-[10px] font-semibold" x-text="currentModelPricingText()"></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Diagnostics & Freshness Metadata -->
                            <div class="pt-2 border-t border-[var(--line)] text-[11px] text-[var(--muted)] space-y-1">
                                <div class="flex items-center justify-between">
                                    <span>{{ __('app.ai_providers.last_tested') }}</span>
                                    <span class="font-mono" x-text="lastTestedAtFormatted()">{{ $cfg['last_tested_at'] ?? __('app.ai_providers.never_tested') }}</span>
                                </div>
                                <div class="flex items-center justify-between" x-show="lastPingDuration">
                                    <span>{{ __('app.ai_providers.ping_latency') }}</span>
                                    <span class="font-mono text-[var(--ink)]" x-text="lastPingDuration + ' ms'"></span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span>{{ __('app.ai_providers.catalogue_refreshed_label') }}</span>
                                    <span class="font-mono text-[var(--muted)]" x-text="catalogueRefreshedFormatted()"></span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span>{{ __('app.ai_providers.pricing_verified_label') }}</span>
                                    <span class="font-mono text-[var(--muted)]" x-text="pricingVerifiedDate()"></span>
                                </div>
                            </div>

                            <!-- Error Message Display -->
                            <div
                                x-show="lastError"
                                class="p-2.5 rounded bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-800 dark:text-rose-300 text-[11px] leading-tight flex items-start gap-2"
                            >
                                <span class="shrink-0 inline-flex"><x-ere.icon name="alert-triangle" /></span>
                                <span x-text="lastError" class="break-all"></span>
                            </div>
                        </div>

                        <!-- Provider Card Footer Actions -->
                        <div class="p-4 bg-[var(--surface-2)] border-t border-[var(--line)] rounded-b-[24px] space-y-2.5">
                            <div class="grid grid-cols-2 gap-2">
                                <!-- Test Connection Button -->
                                <button
                                    type="button"
                                    @click="runTestConnection()"
                                    :disabled="testing"
                                    class="btn haven-btn-press w-full py-2 px-3 flex items-center justify-center gap-1.5"
                                >
                                    <template x-if="testing">
                                        <svg class="ere-icon animate-spin h-4 w-4 text-[var(--accent)]" viewBox="0 0 24 24" fill="none">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.75"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                        </svg>
                                    </template>
                                    <span x-text="testing ? '{{ __('app.ai_providers.testing') }}' : '{{ __('app.ai_providers.test_connection') }}'"></span>
                                </button>

                                <!-- Save Configuration Button -->
                                <button
                                    type="button"
                                    @click="saveConfiguration()"
                                    :disabled="saving"
                                    class="btn btn-primary haven-btn-press w-full py-2 px-3 flex items-center justify-center gap-1.5"
                                >
                                    <template x-if="saving">
                                        <svg class="ere-icon animate-spin h-4 w-4 text-white" viewBox="0 0 24 24" fill="none">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.75"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                        </svg>
                                    </template>
                                    <span x-text="saving ? '{{ __('Saving...') }}' : '{{ __('app.ai_providers.save_config') }}'"></span>
                                </button>
                            </div>

                            <div class="flex items-center justify-between pt-1">
                                <!-- Switch Active Provider Button -->
                                <button
                                    type="button"
                                    x-show="activeProvider !== '{{ $pId }}'"
                                    @click="setAsActive('{{ $pId }}')"
                                    :disabled="!hasKey && !newApiKey"
                                    class="text-[11px] font-semibold text-[var(--accent)] hover:text-[var(--ink)] hover:underline disabled:opacity-40 disabled:no-underline inline-flex items-center gap-1 cursor-pointer"
                                >
                                    <x-ere.icon name="arrow-right" />
                                    <span>{{ __('app.ai_providers.switch_active') }}</span>
                                </button>

                                <span x-show="activeProvider === '{{ $pId }}'" class="text-[11px] font-semibold text-[var(--accent)] inline-flex items-center gap-1">
                                    <x-ere.icon name="check" />
                                    <span>{{ __('Active Engine') }}</span>
                                </span>

                                <!-- Delete Credential Button -->
                                <button
                                    type="button"
                                    x-show="hasKey"
                                    @click="confirmDeleteKey()"
                                    class="text-[11px] font-medium text-rose-600 dark:text-rose-400 hover:text-rose-800 dark:hover:text-rose-300 hover:underline cursor-pointer"
                                >
                                    {{ __('app.ai_providers.delete_key') }}
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- SECTION 3: USAGE TELEMETRY & FALLBACK ANALYTICS -->
        <div class="haven-card p-6 space-y-5 haven-reveal">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[var(--line)] pb-4">
                <div>
                    <h3 class="text-base font-semibold font-display tracking-tight text-[var(--ink)]">
                        {{ __('app.ai_providers.telemetry_title') }}
                    </h3>
                    <p class="text-xs text-[var(--muted)] mt-0.5">
                        {{ __('app.ai_providers.telemetry_desc') }}
                    </p>
                </div>
                <div class="flex items-center gap-2 text-xs text-[var(--muted)] font-mono">
                    <span class="inline-flex items-center gap-1.5"><x-ere.icon name="shield-check" class="text-[var(--accent)]" /> <span>Auto Fallback:</span></span>
                    <span class="text-[var(--accent)] font-semibold">Enabled</span>
                </div>
            </div>

            <!-- Metric Cards Grid -->
            <div class="grid grid-cols-2 md:grid-cols-5 gap-4 haven-stagger">
                <div class="bg-[var(--surface-2)] rounded-2xl p-3.5 border border-[var(--line)]">
                    <div class="text-[11px] text-[var(--muted)] font-medium">{{ __('app.ai_providers.total_requests') }}</div>
                    <div class="text-xl font-semibold tracking-tight text-[var(--ink)] font-mono mt-1">
                        {{ number_format($data['usage_stats']['total_requests'] ?? 0) }}
                    </div>
                </div>

                <div class="bg-emerald-50 dark:bg-emerald-950/30 rounded-2xl p-3.5 border border-emerald-200 dark:border-emerald-800/50">
                    <div class="text-[11px] text-emerald-700 dark:text-emerald-300 font-medium">{{ __('app.ai_providers.successful_requests') }}</div>
                    <div class="text-xl font-bold text-emerald-900 dark:text-emerald-200 font-mono mt-1">
                        {{ number_format($data['usage_stats']['successful_requests'] ?? 0) }}
                    </div>
                </div>

                <div class="bg-amber-50 dark:bg-amber-950/30 rounded-2xl p-3.5 border border-amber-200 dark:border-amber-800/50">
                    <div class="text-[11px] text-amber-700 dark:text-amber-300 font-medium">{{ __('app.ai_providers.fallback_requests') }}</div>
                    <div class="text-xl font-bold text-amber-900 dark:text-amber-200 font-mono mt-1">
                        {{ number_format($data['usage_stats']['fallback_requests'] ?? 0) }}
                    </div>
                </div>

                <div class="bg-rose-50 dark:bg-rose-950/30 rounded-2xl p-3.5 border border-rose-200 dark:border-rose-800/50">
                    <div class="text-[11px] text-rose-700 dark:text-rose-300 font-medium">{{ __('app.ai_providers.failed_requests') }}</div>
                    <div class="text-xl font-bold text-rose-900 dark:text-rose-200 font-mono mt-1">
                        {{ number_format($data['usage_stats']['failed_requests'] ?? 0) }}
                    </div>
                </div>

                <div class="bg-[#0e2238] rounded-2xl p-3.5 border border-white/10 text-white col-span-2 md:col-span-1">
                    <div class="text-[11px] text-white/70 font-medium">{{ __('app.ai_providers.total_tokens') }}</div>
                    <div class="text-xl font-semibold tracking-tight text-[#ff8e66] font-mono mt-1">
                        {{ number_format($data['usage_stats']['total_tokens'] ?? 0) }}
                    </div>
                </div>
            </div>

            <!-- Recent Invocations Table -->
            @if($recentLogs->isNotEmpty())
                <div class="pt-3">
                    <h4 class="text-xs font-semibold text-[var(--ink)] mb-2.5">
                        {{ __('app.ai_providers.recent_logs') }}
                    </h4>
                    <div class="overflow-x-auto haven-table-wrap">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-[var(--surface-2)] text-[11px] font-semibold text-[var(--muted)] uppercase border-b border-[var(--line)]">
                                <tr>
                                    <th class="px-3 py-2">ID</th>
                                    <th class="px-3 py-2">Provider / Model</th>
                                    <th class="px-3 py-2">Feature</th>
                                    <th class="px-3 py-2">Status</th>
                                    <th class="px-3 py-2">Tokens</th>
                                    <th class="px-3 py-2">Latency</th>
                                    <th class="px-3 py-2">Timestamp</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--line)] text-[var(--ink)] font-mono text-[11px]">
                                @foreach($recentLogs as $log)
                                    <tr class="hover:bg-[var(--surface-2)]/60">
                                        <td class="px-3 py-2 text-[var(--muted)]">#{{ $log->id }}</td>
                                        <td class="px-3 py-2">
                                            <span class="font-semibold text-[var(--ink)]">{{ ucfirst($log->provider_id) }}</span>
                                            <span class="text-[var(--muted)]">({{ $log->model }})</span>
                                        </td>
                                        <td class="px-3 py-2 font-sans">{{ $log->feature }}</td>
                                        <td class="px-3 py-2 font-sans">
                                            @if($log->status === 'success')
                                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300">Success</span>
                                            @elseif($log->status === 'fallback')
                                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-100 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300">Fallback</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-100 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300">Failed</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2">{{ number_format($log->total_tokens) }}</td>
                                        <td class="px-3 py-2">{{ $log->duration_ms }} ms</td>
                                        <td class="px-3 py-2 text-[var(--muted)]">{{ $log->created_at->format('M d, H:i') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <!-- SECTION 4: INTERACTIVE AI GENERATION TEST BENCH -->
        <div
            x-data="aiTestBench({
                csrfToken: '{{ csrf_token() }}',
                testRoute: '{{ route('admin.settings.ai_providers.test_generation') }}'
            })"
            class="haven-card p-6 space-y-4 haven-reveal"
        >
            <div class="border-b border-[var(--line)] pb-3">
                <div class="flex items-center gap-2">
                    <x-ere.icon name="flask-conical" class="text-[var(--accent)]" />
                    <h3 class="text-base font-semibold font-display tracking-tight text-[var(--ink)]">
                        {{ __('app.ai_providers.test_bench_title') }}
                    </h3>
                </div>
                <p class="text-xs text-[var(--muted)] mt-0.5">
                    {{ __('app.ai_providers.test_bench_desc') }}
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1">Language / Locale</label>
                    <select x-model="form.locale" class="haven-select w-full text-xs">
                        <option value="en">English (EN)</option>
                        <option value="am">አማርኛ (Amharic)</option>
                        <option value="om">Afaan Oromo (OM)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1">Property Type</label>
                    <select x-model="form.property_type" class="haven-select w-full text-xs">
                        <option value="Villa">Villa (ቪላ)</option>
                        <option value="Apartment">Apartment (አፓርታማ)</option>
                        <option value="Condominium">Condominium (ኮንዶሚኒየም)</option>
                        <option value="Commercial">Commercial (የንግድ ሕንፃ)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1">Subcity & City</label>
                    <input type="text" x-model="form.location" class="haven-input w-full text-xs" placeholder="Bole, Addis Ababa" />
                </div>

                <div class="flex items-end">
                    <button
                        type="button"
                        id="run-generation-test-btn"
                        @click="runGenerationTest()"
                        :disabled="generating"
                        class="btn btn-primary haven-btn-press w-full flex items-center justify-center gap-2"
                    >
                        <template x-if="generating">
                            <svg class="ere-icon animate-spin h-4 w-4 text-white" viewBox="0 0 24 24" fill="none">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.75"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                        </template>
                        <span x-text="generating ? 'Generating...' : '{{ __('app.ai_providers.run_test') }}'"></span>
                    </button>
                </div>
            </div>

            <!-- Output Box -->
            <div x-show="output.text" x-cloak class="mt-4 pt-4 border-t border-[var(--line)] space-y-2 haven-fade">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="font-semibold text-[var(--ink)]">{{ __('app.ai_providers.test_output') }}:</span>
                    <div class="flex items-center gap-2">
                        <span
                            class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold"
                            :class="output.engine === 'ai_provider' ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : 'bg-[var(--surface-2)] border border-[var(--line)] text-[var(--ink)]'"
                            x-text="output.engine === 'ai_provider' ? 'AI Provider (' + (output.provider || '') + ')' : 'Fallback Template'"
                        ></span>
                        <span class="font-mono text-[var(--muted)] text-[11px]" x-show="output.duration_ms" x-text="output.duration_ms + ' ms'"></span>
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] text-xs text-[var(--ink)] leading-relaxed font-sans">
                    <p x-text="output.text" id="ai-test-output-text"></p>
                </div>

                <div class="haven-card-muted p-2.5 text-[var(--muted)] text-[11px] flex items-start gap-2">
                    <span class="shrink-0 inline-flex text-[var(--accent)]"><x-ere.icon name="info" /></span>
                    <span>{{ __('app.ai_providers.review_disclaimer') }}</span>
                </div>

                <div x-show="output.fallback_reason" class="text-[11px] text-amber-700 dark:text-amber-400 inline-flex items-center gap-1">
                    <x-ere.icon name="alert-triangle" />
                    <span>Fallback reason: </span><span x-text="output.fallback_reason"></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Alpine.js Application Logic -->
    <script>
        function getCsrfToken() {
            return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        }

        function aiProviderDashboard(config) {
            return {
                csrfToken: config.csrfToken,
                aiEnabled: config.aiEnabled,
                activeProvider: config.activeProvider,
                providers: config.providers,
                routes: config.routes,
                togglingAi: false,
                toast: {
                    visible: false,
                    type: 'success',
                    message: ''
                },
                showToast(message, type = 'success') {
                    this.toast.message = message;
                    this.toast.type = type;
                    this.toast.visible = true;
                    setTimeout(() => { this.toast.visible = false; }, 4000);
                },
                async toggleGlobalAi() {
                    const nextState = !this.aiEnabled;
                    if (this.aiEnabled && !confirm('Are you sure you want to turn AI generation OFF globally? Modules will revert to deterministic templates.')) {
                        return;
                    }
                    this.togglingAi = true;
                    try {
                        const res = await fetch(this.routes.toggle, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken()
                            },
                            body: JSON.stringify({ enabled: nextState })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.aiEnabled = data.ai_enabled;
                            this.showToast(data.message, 'success');
                        } else {
                            this.showToast(data.message || 'Failed to toggle AI state.', 'error');
                        }
                    } catch (e) {
                        this.showToast('Network error while toggling AI.', 'error');
                    } finally {
                        this.togglingAi = false;
                    }
                },
                async setAsActive(providerId) {
                    try {
                        const res = await fetch(this.routes.switchActive, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken()
                            },
                            body: JSON.stringify({ provider_id: providerId })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.activeProvider = providerId;
                            window.dispatchEvent(new CustomEvent('active-provider-changed', { detail: { providerId: providerId } }));
                            this.showToast(data.message, 'success');
                        } else {
                            this.showToast(data.message || 'Cannot activate unconfigured provider.', 'error');
                        }
                    } catch (e) {
                        this.showToast('Network error while switching provider.', 'error');
                    }
                }
            };
        }

        function providerCard(config) {
            return {
                id: config.id,
                name: config.name,
                activeProvider: config.activeProvider,
                models: config.models,
                selectedModel: config.selectedModel,
                hasKey: config.hasKey,
                status: config.status,
                lastError: config.lastError,
                lastTestedAt: config.lastTestedAt,
                catalogueRefreshedAt: config.catalogueRefreshedAt,
                pricingVerifiedAt: config.pricingVerifiedAt,
                pricingSource: config.pricingSource,
                lastPingDuration: null,
                newApiKey: '',
                showKeyText: false,
                testing: false,
                saving: false,
                refreshingModels: false,
                customModelMode: false,
                routes: config.routes,

                async setAsActive(providerId) {
                    try {
                        const res = await fetch(this.routes.switchActive, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken()
                            },
                            body: JSON.stringify({ provider_id: providerId })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.activeProvider = providerId;
                            window.dispatchEvent(new CustomEvent('active-provider-changed', { detail: { providerId: providerId } }));
                            window.dispatchEvent(new CustomEvent('notify', { detail: { message: data.message, type: 'success' } }));
                        } else {
                            window.dispatchEvent(new CustomEvent('notify', { detail: { message: data.message || 'Cannot activate unconfigured provider.', type: 'error' } }));
                        }
                    } catch (e) {
                        window.dispatchEvent(new CustomEvent('notify', { detail: { message: 'Network error while switching provider.', type: 'error' } }));
                    }
                },

                statusLabel() {
                    if (this.status === 'connected') return 'Operational';
                    if (this.status === 'mock_tested') return 'Mock Verified';
                    if (this.status === 'error' || this.status === 'failed') return 'Error';
                    if (this.status === 'auth_failed') return 'Auth Failed';
                    if (this.status === 'invalid_model') return 'Invalid Model';
                    if (this.status === 'rate_limited') return 'Rate Limited';
                    return 'Not Configured';
                },

                currentModelObj() {
                    return this.models.find(m => m.id === this.selectedModel);
                },

                currentModelIsFree() {
                    const m = this.currentModelObj();
                    if (!m) return false;
                    return m.is_free === true || m.tier === 'free_tier' || m.tier === 'free_variant';
                },

                currentModelTierLabel() {
                    const m = this.currentModelObj();
                    if (m && m.tier_label) return m.tier_label;
                    if (m && m.is_free) return 'Free Tier / Variant';
                    if (m && m.tier === 'paid') return 'Paid Model';
                    return this.customModelMode ? 'Custom / Unverified' : 'Standard Model';
                },

                currentModelCostWarning() {
                    const m = this.currentModelObj();
                    if (m && m.cost_warning) return m.cost_warning;
                    if (m && (m.tier === 'paid' || !m.is_free)) {
                        return 'Cost Advisory: This model consumes account credits/tokens. Ensure adequate account balance.';
                    }
                    return null;
                },

                currentModelQuotaAllowance() {
                    const m = this.currentModelObj();
                    if (m && m.quota && m.quota.provider_allowance) {
                        return m.quota.provider_allowance;
                    }
                    if (this.currentModelIsFree()) {
                        return 'Free usage allowance available under eligible account terms.';
                    }
                    return 'Pay-as-you-go or account credits required.';
                },

                currentModelQuotaNotice() {
                    const m = this.currentModelObj();
                    if (m && m.quota && m.quota.notice) {
                        return m.quota.notice;
                    }
                    return 'Account-specific quota is not exposed via API — verify assigned limits in your provider console.';
                },

                currentModelPricingText() {
                    const m = this.currentModelObj();
                    if (m && m.pricing && m.pricing.status === 'verified') {
                        if (m.pricing.input_price_per_million === 0 && m.pricing.output_price_per_million === 0) {
                            return '$0.00 / 1M tokens (Free variant)';
                        }
                        if (m.pricing.input_price_per_million !== null && m.pricing.output_price_per_million !== null) {
                            return '$' + m.pricing.input_price_per_million + ' in / $' + m.pricing.output_price_per_million + ' out (per 1M)';
                        }
                    }
                    if (m && m.pricing && m.pricing.status === 'unverified') {
                        return 'Pricing not verified — check provider pricing page.';
                    }
                    if (this.customModelMode) {
                        return 'Custom model identifier — verify pricing with provider.';
                    }
                    return 'Check official provider pricing.';
                },

                catalogueRefreshedFormatted() {
                    if (!this.catalogueRefreshedAt) return 'Cached default';
                    try {
                        const d = new Date(this.catalogueRefreshedAt);
                        return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) + ', ' + d.toLocaleDateString();
                    } catch (e) {
                        return this.catalogueRefreshedAt;
                    }
                },

                pricingVerifiedDate() {
                    return this.pricingVerifiedAt || '2026-11-11';
                },

                async refreshModels() {
                    this.refreshingModels = true;
                    try {
                        const res = await fetch(this.routes.refreshModels, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken()
                            }
                        });
                        const data = await res.json();
                        if (res.ok && data.success && Array.isArray(data.models)) {
                            this.models = data.models;
                            this.catalogueRefreshedAt = new Date().toISOString();
                            window.dispatchEvent(new CustomEvent('notify', {
                                detail: { message: this.name + ': ' + data.message, type: 'success' }
                            }));
                        } else {
                            window.dispatchEvent(new CustomEvent('notify', {
                                detail: { message: this.name + ': ' + (data.message || 'Failed to refresh models.'), type: 'error' }
                            }));
                        }
                    } catch (e) {
                        window.dispatchEvent(new CustomEvent('notify', {
                            detail: { message: this.name + ': Network error while refreshing model catalogue.', type: 'error' }
                        }));
                    } finally {
                        this.refreshingModels = false;
                    }
                },

                lastTestedAtFormatted() {
                    if (!this.lastTestedAt) return 'Never tested';
                    try {
                        const d = new Date(this.lastTestedAt);
                        return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) + ', ' + d.toLocaleDateString();
                    } catch (e) {
                        return this.lastTestedAt;
                    }
                },

                async runTestConnection() {
                    this.testing = true;
                    this.lastError = null;
                    try {
                        const res = await fetch(this.routes.test, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken()
                            },
                            body: JSON.stringify({
                                api_key: this.newApiKey || undefined,
                                model: this.selectedModel
                            })
                        });
                        const data = await res.json();
                        this.status = data.status;
                        this.lastPingDuration = data.duration_ms;
                        this.lastTestedAt = data.tested_at;

                        if (res.ok && data.success) {
                            this.lastError = null;
                            window.dispatchEvent(new CustomEvent('notify', { detail: { message: this.name + ': ' + data.message, type: 'success' } }));
                        } else {
                            this.lastError = data.message;
                            window.dispatchEvent(new CustomEvent('notify', { detail: { message: this.name + ': ' + data.message, type: 'error' } }));
                        }
                    } catch (e) {
                        this.status = 'error';
                        this.lastError = 'Network connection failed.';
                        window.dispatchEvent(new CustomEvent('notify', { detail: { message: this.name + ': Network error during test.', type: 'error' } }));
                    } finally {
                        this.testing = false;
                    }
                },

                async saveConfiguration() {
                    this.saving = true;
                    try {
                        const res = await fetch(this.routes.update, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken()
                            },
                            body: JSON.stringify({
                                api_key: this.newApiKey || undefined,
                                selected_model: this.selectedModel
                            })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.hasKey = data.provider.has_api_key;
                            this.newApiKey = '';
                            this.showKeyText = false;
                            window.dispatchEvent(new CustomEvent('notify', { detail: { message: data.message, type: 'success' } }));
                        } else {
                            window.dispatchEvent(new CustomEvent('notify', { detail: { message: data.message || 'Failed to save configuration.', type: 'error' } }));
                        }
                    } catch (e) {
                        window.dispatchEvent(new CustomEvent('notify', { detail: { message: 'Network error while saving settings.', type: 'error' } }));
                    } finally {
                        this.saving = false;
                    }
                },

                async confirmDeleteKey() {
                    if (!confirm('Are you sure you want to delete the stored API key for ' + this.name + '?')) {
                        return;
                    }
                    try {
                        const res = await fetch(this.routes.delete, {
                            method: 'DELETE',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken()
                            }
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.hasKey = false;
                            this.status = 'not_configured';
                            this.newApiKey = '';
                            window.dispatchEvent(new CustomEvent('notify', { detail: { message: data.message, type: 'success' } }));
                        } else {
                            window.dispatchEvent(new CustomEvent('notify', { detail: { message: data.message || 'Failed to delete credentials.', type: 'error' } }));
                        }
                    } catch (e) {
                        window.dispatchEvent(new CustomEvent('notify', { detail: { message: 'Network error while deleting credentials.', type: 'error' } }));
                    }
                }
            };
        }

        function aiTestBench(config) {
            return {
                csrfToken: config.csrfToken,
                testRoute: config.testRoute,
                generating: false,
                form: {
                    locale: 'en',
                    property_type: 'Villa',
                    location: 'Bole, Addis Ababa'
                },
                output: {
                    text: '',
                    engine: '',
                    provider: '',
                    duration_ms: null,
                    fallback_reason: null
                },
                async runGenerationTest() {
                    this.generating = true;
                    this.output.fallback_reason = null;
                    try {
                        const res = await fetch(this.testRoute, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken()
                            },
                            body: JSON.stringify({
                                locale: this.form.locale,
                                property_type: this.form.property_type,
                                city: 'Addis Ababa',
                                subcity: 'Bole',
                                bedrooms: 4,
                                bathrooms: 3,
                                area_sqm: 280,
                                price_etb: 24000000
                            })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.output.text = data.description;
                            this.output.engine = data.engine;
                            this.output.provider = data.provider;
                            this.output.duration_ms = data.duration_ms;
                            this.output.fallback_reason = data.fallback_reason;
                        } else {
                            this.output.text = 'Failed to generate copy: ' + (data.message || 'Unknown error');
                        }
                    } catch (e) {
                        this.output.text = 'Network error during generation test.';
                    } finally {
                        this.generating = false;
                    }
                }
            };
        }
    </script>
</x-ere.dashboard-shell>

