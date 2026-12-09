@extends('layouts.app')

@section('content')
<div class="bg-[var(--bg)] min-h-screen" x-data="{
    openCreateModal: false,
    selectedTenant: null,
    domainModalTenant: null,
    customDomainInput: '',
    selectedModules: ['BUY', 'RENT', 'LEASE', 'STAY', 'NEW_PROJECTS']
}">
    <!-- Edge-to-Edge Dark Navy Page Hero -->
    <section class="haven-page-hero">
        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 sm:py-10">
            <nav class="haven-breadcrumb mb-3 text-white/75">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-white transition-colors">{{ __('Administration') }}</a>
                <span class="text-white/40">/</span>
                <span class="text-white font-semibold">{{ __('Module 38 White-Label Portals') }}</span>
            </nav>
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-6 haven-reveal">
                <div class="max-w-3xl space-y-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-0.5 rounded-full text-xs font-semibold bg-[#f15a24]/20 text-[#ff8e66] border border-[#f15a24]/30">
                            {{ __('Enterprise Multi-Tenancy') }}
                        </span>
                        <span class="px-3 py-0.5 rounded-full text-xs font-semibold bg-white/10 text-white border border-white/15">
                            {{ __('Single Property Core') }}
                        </span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl lg:text-4xl font-semibold font-display tracking-tight text-white">
                        {{ __('White-Label Developer Portals & Custom Domains') }}
                    </h1>
                    <p class="text-white/75 text-sm leading-relaxed">
                        {{ __('Deploy branded, sovereign portal instances for enterprise real estate companies and developers with custom domain verification, isolated module access, and unified inventory backing.') }}
                    </p>
                </div>

                <button
                    type="button"
                    @click="openCreateModal = true"
                    class="btn btn-primary haven-btn-press px-5 py-2.5 text-xs whitespace-nowrap self-start sm:self-auto shrink-0 cursor-pointer"
                >
                    + {{ __('Create Branded Tenant Portal') }}
                </button>
            </div>
        </div>
    </section>

    <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 space-y-8">

        <!-- Flash messages -->
        @if(session('success'))
            <div class="bg-[var(--accent-soft)]/65 border border-[var(--accent)]/20 text-[var(--accent)] p-4 rounded-2xl text-sm flex items-center justify-between haven-fade">
                <div class="flex items-center gap-2">
                    <span class="font-bold">✓</span>
                    <span>{{ session('success') }}</span>
                </div>
            </div>
        @endif
        @if(session('error'))
            <div class="bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-800 dark:text-rose-300 p-4 rounded-2xl text-sm flex items-center justify-between haven-fade">
                <div class="flex items-center gap-2">
                    <span class="text-rose-600 dark:text-rose-400 font-bold">✕</span>
                    <span>{{ session('error') }}</span>
                </div>
            </div>
        @endif

        <!-- Tenant Portals Table / List -->
        <div class="haven-table-wrap p-6 space-y-4 haven-reveal">
            <h2 class="text-base font-semibold font-display text-[var(--ink)] flex items-center gap-2">
                <span>🏢</span>
                <span>{{ __('Active White-Label Tenants') }} ({{ $tenants->total() }})</span>
            </h2>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-[var(--surface-2)] text-[var(--muted)] uppercase font-semibold text-[10px] border-b border-[var(--line)]">
                        <tr>
                            <th class="p-3">{{ __('Brand & Company') }}</th>
                            <th class="p-3">{{ __('Slug & Portal URL') }}</th>
                            <th class="p-3">{{ __('Branding Colors') }}</th>
                            <th class="p-3">{{ __('Custom Domain Status') }}</th>
                            <th class="p-3">{{ __('Enabled Modules') }}</th>
                            <th class="p-3">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--line)]">
                        @forelse($tenants as $t)
                            <tr class="hover:bg-[var(--surface-2)]/70 transition">
                                <td class="p-3">
                                    <div class="font-semibold text-[var(--ink)]">{{ $t->brand_name_en }}</div>
                                    <div class="text-[11px] text-[var(--muted)]">{{ $t->company?->legal_name ?? 'Company ID #'.$t->company_id }}</div>
                                    @if($t->brand_name_am)
                                        <div class="text-[10px] text-[var(--muted)] font-amharic">{{ $t->brand_name_am }}</div>
                                    @endif
                                </td>
                                <td class="p-3">
                                    <span class="font-mono text-[var(--accent)] font-semibold">{{ $t->tenant_slug }}</span>
                                    <a href="{{ route('portal.show', $t->tenant_slug) }}" target="_blank" class="block text-[11px] text-[var(--accent)] hover:underline">
                                        /portal/{{ $t->tenant_slug }} ↗
                                    </a>
                                </td>
                                <td class="p-3">
                                    <div class="flex items-center gap-2">
                                        <span class="w-4 h-4 rounded-full border border-[var(--line)]" style="background-color: {{ $t->primary_brand_color ?? '#1d1d1f' }}" title="Primary: {{ $t->primary_brand_color }}"></span>
                                        <span class="w-4 h-4 rounded-full border border-[var(--line)]" style="background-color: {{ $t->accent_brand_color ?? '#315c50' }}" title="Accent: {{ $t->accent_brand_color }}"></span>
                                    </div>
                                </td>
                                <td class="p-3">
                                    @if($t->custom_domain)
                                        <div class="font-mono text-[var(--ink)]">{{ $t->custom_domain }}</div>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase
                                            {{ $t->custom_domain_verified_at ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : 'bg-amber-100 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300' }}">
                                            {{ $t->custom_domain_verified_at ? __('Verified') : __('Pending DNS') }}
                                        </span>
                                    @else
                                        <span class="text-[var(--muted)] italic">{{ __('None Assigned') }}</span>
                                    @endif
                                </td>
                                <td class="p-3">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach(($t->enabled_modules ?? []) as $mod)
                                            <span class="haven-pill-neutral text-[9px] uppercase">
                                                {{ $mod }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="p-3 whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="domainModalTenant = {{ json_encode($t) }}; customDomainInput = '{{ $t->custom_domain }}'"
                                        class="btn haven-btn-press py-1.5 px-3 text-[11px]"
                                    >
                                        {{ __('Configure Domain') }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-6 text-center text-[var(--muted)]">
                                    {{ __('No white-label developer portals created yet.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="pt-2">
                {{ $tenants->links() }}
            </div>
        </div>

    </div>

    <!-- Create Tenant Modal -->
    <div x-show="openCreateModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="haven-card p-6 sm:p-8 max-w-lg w-full space-y-4 shadow-xl haven-modal-in" @click.away="openCreateModal = false">
            <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                <h3 class="text-sm font-semibold font-display text-[var(--ink)]">{{ __('Provision New White-Label Tenant Portal') }}</h3>
                <button type="button" @click="openCreateModal = false" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg font-bold cursor-pointer">✕</button>
            </div>

            <form action="{{ route('admin.settings.white_label.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Associated Company / Developer') }}</label>
                    <select name="company_id" required class="haven-select w-full max-w-full min-w-0 truncate text-xs px-3 py-2">
                        <option value="">{{ __('Select an active company...') }}</option>
                        @foreach($companies as $comp)
                            <option value="{{ $comp->id }}">{{ \Illuminate\Support\Str::limit($comp->legal_name, 45) }} ({{ $comp->city ?? 'Addis Ababa' }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Portal URL Slug') }}</label>
                        <input type="text" name="tenant_slug" required placeholder="e.g. sunshine-realty" class="haven-input w-full text-xs px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Brand Name (EN)') }}</label>
                        <input type="text" name="brand_name_en" required placeholder="Sunshine Real Estate" class="haven-input w-full text-xs px-3 py-2">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Primary Brand Color') }}</label>
                        <div class="flex items-center gap-2">
                            <input type="color" name="primary_brand_color" value="#1d1d1f" class="w-10 h-8 rounded-lg border border-[var(--line)] p-0.5 cursor-pointer">
                            <span class="text-xs font-mono text-[var(--muted)]">Hex code</span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Accent Brand Color') }}</label>
                        <div class="flex items-center gap-2">
                            <input type="color" name="accent_brand_color" value="#315c50" class="w-10 h-8 rounded-lg border border-[var(--line)] p-0.5 cursor-pointer">
                            <span class="text-xs font-mono text-[var(--muted)]">Hex code</span>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-2">{{ __('Allowed Discovery Modules') }}</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                        @foreach($allModules as $mod)
                            <label class="flex items-center gap-2">
                                <input type="checkbox" name="enabled_modules[]" value="{{ $mod }}" checked class="rounded text-[var(--accent)] focus:ring-[var(--accent)]">
                                <span class="font-medium text-[var(--ink)]">{{ $mod }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-[var(--line)]">
                    <button type="button" @click="openCreateModal = false" class="btn haven-btn-press">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="btn btn-primary haven-btn-press">
                        {{ __('Create Tenant') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Domain Configuration Modal -->
    <div x-show="domainModalTenant" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="haven-card p-6 sm:p-8 max-w-lg w-full space-y-4 shadow-xl haven-modal-in" @click.away="domainModalTenant = null">
            <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                <h3 class="text-sm font-semibold font-display text-[var(--ink)]">
                    {{ __('Custom Domain Configuration:') }} <span class="font-mono text-[var(--accent)]" x-text="domainModalTenant?.brand_name_en"></span>
                </h3>
                <button type="button" @click="domainModalTenant = null" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg font-bold cursor-pointer">✕</button>
            </div>

            <!-- Domain Assignment Form -->
            <form :action="'{{ url('admin/settings/white-label') }}/' + domainModalTenant?.id + '/domain'" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="action_type" value="assign">
                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Custom FQDN Domain') }}</label>
                    <input type="text" name="custom_domain" x-model="customDomainInput" required placeholder="portal.sunshineethiopia.com" class="haven-input w-full text-xs px-3 py-2 font-mono">
                    <p class="text-[11px] text-[var(--muted)] mt-1">{{ __('Assigning generates a cryptographically random verification token.') }}</p>
                </div>

                <button type="submit" class="btn btn-primary haven-btn-press w-full">
                    {{ __('Assign Domain & Generate DNS Token') }}
                </button>
            </form>

            <!-- Verification Token Display & Confirm Form -->
            <template x-if="domainModalTenant?.custom_domain_verification_token">
                <div class="bg-[var(--surface-2)] p-4 rounded-2xl border border-[var(--line)] space-y-3 pt-3">
                    <span class="text-xs font-semibold text-[var(--ink)] block">{{ __('Required DNS TXT Record:') }}</span>
                    <div class="bg-[#0e2238] text-[#ff9c73] p-3 rounded-xl font-mono text-xs break-all border border-white/10" x-text="domainModalTenant?.custom_domain_verification_token"></div>
                    <p class="text-[11px] text-[var(--muted)]">{{ __('Create a TXT record for _ere-challenge with the value above at your DNS registrar.') }}</p>

                    <form :action="'{{ url('admin/settings/white-label') }}/' + domainModalTenant?.id + '/domain'" method="POST">
                        @csrf
                        <input type="hidden" name="action_type" value="verify">
                        <input type="hidden" name="custom_domain" :value="domainModalTenant?.custom_domain">
                        <button type="submit" class="btn btn-primary haven-btn-press w-full">
                            ✓ {{ __('Verify DNS Record & Activate SSL') }}
                        </button>
                    </form>
                </div>
            </template>
        </div>
    </div>
</div>
@endsection

