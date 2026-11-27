@extends('layouts.app')

@section('content')
<div class="bg-[#f5f5f7] min-h-screen py-10" x-data="{
    openCreateModal: false,
    selectedTenant: null,
    domainModalTenant: null,
    customDomainInput: '',
    selectedModules: ['BUY', 'RENT', 'LEASE', 'STAY', 'NEW_PROJECTS']
}">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <!-- Top Breadcrumbs -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#6e6e73] hover:text-[#1d1d1f] transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>{{ __('Back to Administration') }}</span>
            </a>
            <span class="text-xs text-[#6e6e73] font-mono">{{ __('Module 38 White-Label Portals') }}</span>
        </div>

        <!-- Flash messages -->
        @if(session('success'))
            <div class="bg-[#dce8e2]/65 border border-[#315c50]/20 text-[#315c50] p-4 rounded-2xl text-sm flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="font-bold">✓</span>
                    <span>{{ session('success') }}</span>
                </div>
            </div>
        @endif
        @if(session('error'))
            <div class="bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-2xl text-sm flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="text-rose-600 font-bold">✕</span>
                    <span>{{ session('error') }}</span>
                </div>
            </div>
        @endif

        <!-- Header Hero -->
        <div class="bg-[#1d1d1f] rounded-[24px] p-8 sm:p-10 text-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-6">
            <div class="max-w-2xl space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3 py-0.5 rounded-full text-xs font-semibold bg-[#dce8e2] text-[#315c50]">
                        {{ __('Enterprise Multi-Tenancy') }}
                    </span>
                    <span class="px-3 py-0.5 rounded-full text-xs font-semibold bg-[#ece8df] text-[#1d1d1f]">
                        {{ __('Single Property Core') }}
                    </span>
                </div>
                <h1 class="text-3xl font-semibold font-display tracking-tight text-white">
                    {{ __('White-Label Developer Portals & Custom Domains') }}
                </h1>
                <p class="text-white/75 text-sm leading-relaxed">
                    {{ __('Deploy branded, sovereign portal instances for enterprise real estate companies and developers with custom domain verification, isolated module access, and unified inventory backing.') }}
                </p>
            </div>

            <button
                type="button"
                @click="openCreateModal = true"
                class="px-5 py-2.5 bg-[#dce8e2] hover:bg-white text-[#1d1d1f] text-xs font-semibold rounded-full transition-colors whitespace-nowrap self-start sm:self-auto shrink-0 cursor-pointer"
            >
                + {{ __('Create Branded Tenant Portal') }}
            </button>
        </div>

        <!-- Tenant Portals Table / List -->
        <div class="ere-panel ere-table-shell p-6 space-y-4">
            <h2 class="text-base font-semibold text-[#1d1d1f] flex items-center gap-2">
                <span>🏢</span>
                <span>{{ __('Active White-Label Tenants') }} ({{ $tenants->total() }})</span>
            </h2>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-[#f5f5f7] text-[#6e6e73] uppercase font-semibold text-[10px] border-b border-[#e7e7ea]">
                        <tr>
                            <th class="p-3">{{ __('Brand & Company') }}</th>
                            <th class="p-3">{{ __('Slug & Portal URL') }}</th>
                            <th class="p-3">{{ __('Branding Colors') }}</th>
                            <th class="p-3">{{ __('Custom Domain Status') }}</th>
                            <th class="p-3">{{ __('Enabled Modules') }}</th>
                            <th class="p-3">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e7e7ea]">
                        @forelse($tenants as $t)
                            <tr class="hover:bg-[#f5f5f7]/70 transition">
                                <td class="p-3">
                                    <div class="font-semibold text-[#1d1d1f]">{{ $t->brand_name_en }}</div>
                                    <div class="text-[11px] text-[#6e6e73]">{{ $t->company?->legal_name ?? 'Company ID #'.$t->company_id }}</div>
                                    @if($t->brand_name_am)
                                        <div class="text-[10px] text-[#6e6e73] font-amharic">{{ $t->brand_name_am }}</div>
                                    @endif
                                </td>
                                <td class="p-3">
                                    <span class="font-mono text-[#315c50] font-semibold">{{ $t->tenant_slug }}</span>
                                    <a href="{{ route('portal.show', $t->tenant_slug) }}" target="_blank" class="block text-[11px] text-[#315c50] hover:underline">
                                        /portal/{{ $t->tenant_slug }} ↗
                                    </a>
                                </td>
                                <td class="p-3">
                                    <div class="flex items-center gap-2">
                                        <span class="w-4 h-4 rounded-full border border-[#e7e7ea]" style="background-color: {{ $t->primary_brand_color ?? '#1d1d1f' }}" title="Primary: {{ $t->primary_brand_color }}"></span>
                                        <span class="w-4 h-4 rounded-full border border-[#e7e7ea]" style="background-color: {{ $t->accent_brand_color ?? '#315c50' }}" title="Accent: {{ $t->accent_brand_color }}"></span>
                                    </div>
                                </td>
                                <td class="p-3">
                                    @if($t->custom_domain)
                                        <div class="font-mono text-[#1d1d1f]">{{ $t->custom_domain }}</div>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase
                                            {{ $t->custom_domain_verified_at ? 'bg-[#dce8e2] text-[#315c50]' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $t->custom_domain_verified_at ? __('Verified') : __('Pending DNS') }}
                                        </span>
                                    @else
                                        <span class="text-[#6e6e73] italic">{{ __('None Assigned') }}</span>
                                    @endif
                                </td>
                                <td class="p-3">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach(($t->enabled_modules ?? []) as $mod)
                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-semibold bg-[#f5f5f7] border border-[#e7e7ea] text-[#1d1d1f] uppercase">
                                                {{ $mod }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="p-3 whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="domainModalTenant = {{ json_encode($t) }}; customDomainInput = '{{ $t->custom_domain }}'"
                                        class="px-3 py-1.5 bg-[#f5f5f7] hover:bg-[#e7e7ea] text-[#1d1d1f] font-semibold rounded-full border border-[#e7e7ea] text-[11px] transition cursor-pointer"
                                    >
                                        {{ __('Configure Domain') }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-6 text-center text-[#6e6e73]">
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
    <div x-show="openCreateModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-[#1d1d1f]/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="ere-panel p-6 sm:p-8 max-w-lg w-full space-y-4 shadow-xl" @click.away="openCreateModal = false">
            <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                <h3 class="text-sm font-semibold text-[#1d1d1f]">{{ __('Provision New White-Label Tenant Portal') }}</h3>
                <button type="button" @click="openCreateModal = false" class="text-[#6e6e73] hover:text-[#1d1d1f] text-lg font-bold">✕</button>
            </div>

            <form action="{{ route('admin.settings.white_label.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Associated Company / Developer') }}</label>
                    <select name="company_id" required class="ere-input w-full max-w-full min-w-0 truncate text-xs px-3 py-2 bg-white">
                        <option value="">{{ __('Select an active company...') }}</option>
                        @foreach($companies as $comp)
                            <option value="{{ $comp->id }}">{{ \Illuminate\Support\Str::limit($comp->legal_name, 45) }} ({{ $comp->city ?? 'Addis Ababa' }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Portal URL Slug') }}</label>
                        <input type="text" name="tenant_slug" required placeholder="e.g. sunshine-realty" class="ere-input w-full text-xs px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Brand Name (EN)') }}</label>
                        <input type="text" name="brand_name_en" required placeholder="Sunshine Real Estate" class="ere-input w-full text-xs px-3 py-2">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Primary Brand Color') }}</label>
                        <div class="flex items-center gap-2">
                            <input type="color" name="primary_brand_color" value="#1d1d1f" class="w-10 h-8 rounded-lg border border-[#e7e7ea] p-0.5 cursor-pointer">
                            <span class="text-xs font-mono text-[#6e6e73]">Hex code</span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Accent Brand Color') }}</label>
                        <div class="flex items-center gap-2">
                            <input type="color" name="accent_brand_color" value="#315c50" class="w-10 h-8 rounded-lg border border-[#e7e7ea] p-0.5 cursor-pointer">
                            <span class="text-xs font-mono text-[#6e6e73]">Hex code</span>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-2">{{ __('Allowed Discovery Modules') }}</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                        @foreach($allModules as $mod)
                            <label class="flex items-center gap-2">
                                <input type="checkbox" name="enabled_modules[]" value="{{ $mod }}" checked class="rounded text-[#315c50] focus:ring-[#315c50]">
                                <span class="font-medium text-[#1d1d1f]">{{ $mod }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-[#e7e7ea]">
                    <button type="button" @click="openCreateModal = false" class="px-4 py-2 bg-white border border-[#e7e7ea] text-[#1d1d1f] hover:bg-[#f5f5f7] text-xs font-semibold rounded-full">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="px-5 py-2 bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold rounded-full transition cursor-pointer">
                        {{ __('Create Tenant') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Domain Configuration Modal -->
    <div x-show="domainModalTenant" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-[#1d1d1f]/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="ere-panel p-6 sm:p-8 max-w-lg w-full space-y-4 shadow-xl" @click.away="domainModalTenant = null">
            <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                <h3 class="text-sm font-semibold text-[#1d1d1f]">
                    {{ __('Custom Domain Configuration:') }} <span class="font-mono text-[#315c50]" x-text="domainModalTenant?.brand_name_en"></span>
                </h3>
                <button type="button" @click="domainModalTenant = null" class="text-[#6e6e73] hover:text-[#1d1d1f] text-lg font-bold">✕</button>
            </div>

            <!-- Domain Assignment Form -->
            <form :action="'{{ url('admin/settings/white-label') }}/' + domainModalTenant?.id + '/domain'" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="action_type" value="assign">
                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Custom FQDN Domain') }}</label>
                    <input type="text" name="custom_domain" x-model="customDomainInput" required placeholder="portal.sunshineethiopia.com" class="ere-input w-full text-xs px-3 py-2 font-mono">
                    <p class="text-[11px] text-[#6e6e73] mt-1">{{ __('Assigning generates a cryptographically random verification token.') }}</p>
                </div>

                <button type="submit" class="w-full px-5 py-2.5 bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold rounded-full transition cursor-pointer">
                    {{ __('Assign Domain & Generate DNS Token') }}
                </button>
            </form>

            <!-- Verification Token Display & Confirm Form -->
            <template x-if="domainModalTenant?.custom_domain_verification_token">
                <div class="bg-[#f5f5f7] p-4 rounded-2xl border border-[#e7e7ea] space-y-3 pt-3">
                    <span class="text-xs font-semibold text-[#1d1d1f] block">{{ __('Required DNS TXT Record:') }}</span>
                    <div class="bg-[#1d1d1f] text-[#dce8e2] p-3 rounded-xl font-mono text-xs break-all" x-text="domainModalTenant?.custom_domain_verification_token"></div>
                    <p class="text-[11px] text-[#6e6e73]">{{ __('Create a TXT record for _ere-challenge with the value above at your DNS registrar.') }}</p>

                    <form :action="'{{ url('admin/settings/white-label') }}/' + domainModalTenant?.id + '/domain'" method="POST">
                        @csrf
                        <input type="hidden" name="action_type" value="verify">
                        <input type="hidden" name="custom_domain" :value="domainModalTenant?.custom_domain">
                        <button type="submit" class="w-full px-5 py-2.5 bg-[#315c50] hover:bg-[#1d1d1f] text-white text-xs font-semibold rounded-full transition cursor-pointer">
                            ✓ {{ __('Verify DNS Record & Activate SSL') }}
                        </button>
                    </form>
                </div>
            </template>
        </div>
    </div>
</div>
@endsection

