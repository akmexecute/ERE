@extends('layouts.app')

@section('content')
<div class="bg-[#f5f5f7] min-h-screen py-10" x-data="{
    activeTab: 'connectors',
    testConnector: 'fayda_national_id',
    testReference: 'ET-FIN-2024-9988',
    isSimulation: true,
    authModalConnector: null,
    authData: {
        authorization_status: 'authorized',
        authorization_reference: 'FDRE-MINT-2026-0041',
        authorized_by: 'Ministry of Innovation and Technology (MInT)',
        api_endpoint_url: 'https://api.gateway.gov.et/v1/verify',
        credentials: ''
    }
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
            <span class="text-xs text-[#6e6e73] font-mono">{{ __('Module 38 Government Gateway') }}</span>
        </div>

        <!-- Flash alerts -->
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
        @if(session('verification_result'))
            @php $res = session('verification_result'); @endphp
            <div class="bg-[#dce8e2]/50 border border-[#315c50]/20 text-[#1d1d1f] p-4 rounded-2xl text-xs space-y-1">
                <p class="font-semibold text-sm text-[#315c50]">
                    {{ __('Verification Request Executed: Status [') }}{{ $res['status'] ?? 'unknown' }}{{ __(']') }}
                </p>
                <p>{{ __('Connector:') }} <span class="font-mono">{{ $res['connector'] ?? 'N/A' }}</span> · {{ __('Reference:') }} <span class="font-mono">{{ $res['reference'] ?? 'N/A' }}</span></p>
                <p>{{ __('Mode:') }} <span class="font-semibold">{{ !empty($res['simulated']) ? __('Simulation Mode') : __('Production Gateway') }}</span> · {{ __('Fallback Task Created:') }} {{ !empty($res['fallback_task_id']) ? '#'.$res['fallback_task_id'] : __('None (Direct Verification)') }}</p>
            </div>
        @endif

        <!-- Header Hero -->
        <div class="bg-[#1d1d1f] rounded-[24px] p-8 sm:p-10 text-white relative overflow-hidden">
            <div class="relative z-10 max-w-3xl space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3 py-0.5 rounded-full text-xs font-semibold bg-[#dce8e2] text-[#315c50]">
                        {{ __('Proclamation Compliant Sovereign Integration') }}
                    </span>
                    <span class="px-3 py-0.5 rounded-full text-xs font-semibold bg-[#ece8df] text-[#1d1d1f]">
                        {{ __('Default-Disabled Strict Policy') }}
                    </span>
                </div>
                <h1 class="text-3xl font-semibold font-display tracking-tight text-white">
                    {{ __('Government Integration Gateway') }}
                </h1>
                <p class="text-white/75 text-sm leading-relaxed">
                    {{ __('Secure sovereign integrations with official Ethiopian regulatory databases including Fayda National ID, Land Cadastre, MOR TIN, MOTRI Business Licencing, and Municipal Building Permits.') }}
                </p>
            </div>
        </div>

        <!-- Metric Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
            <div class="ere-panel p-5">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider block mb-1">{{ __('Active Connectors') }}</span>
                @php
                    $enabledCount = collect($connectors)->filter(fn($c) => $c->is_enabled)->count();
                @endphp
                <div class="text-2xl font-semibold font-mono text-[#1d1d1f]">{{ $enabledCount }} / {{ count($connectors) }}</div>
                <span class="text-[11px] text-[#6e6e73]">{{ __('Connectors strictly default to disabled') }}</span>
            </div>

            <div class="ere-panel p-5">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider block mb-1">{{ __('Manual Fallback Queue') }}</span>
                <div class="text-2xl font-semibold font-mono text-amber-700">{{ $pendingManualTasksCount }}</div>
                <span class="text-[11px] text-[#6e6e73]">{{ __('Pending Module 07 officer reviews') }}</span>
            </div>

            <div class="ere-panel p-5">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider block mb-1">{{ __('Security Isolation') }}</span>
                <div class="text-sm font-semibold text-[#315c50] flex items-center gap-1.5 mt-1">
                    <span>🛡️</span>
                    <span>{{ __('SSRF & IP Whitelist Active') }}</span>
                </div>
                <span class="text-[11px] text-[#6e6e73]">{{ __('Private RFC1918 subnets blocked') }}</span>
            </div>
        </div>

        <!-- 5 Government Connectors Grid -->
        <div class="space-y-4">
            <h2 class="text-lg font-semibold font-display text-[#1d1d1f] flex items-center gap-2">
                <span>🏛️</span>
                <span>{{ __('Sovereign Gateway Connectors (5 Regulated Services)') }}</span>
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($connectors as $identifier => $config)
                    <div class="ere-panel p-6 flex flex-col justify-between space-y-4">
                        <div>
                            <!-- Header & Status -->
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <h3 class="text-sm font-semibold text-[#1d1d1f]">
                                        {{ $config->displayName() }}
                                    </h3>
                                    <span class="text-[11px] font-mono text-[#6e6e73] block mt-0.5">
                                        {{ $identifier }}
                                    </span>
                                </div>

                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase
                                    {{ $config->authorization_status === 'authorized' ? 'bg-[#dce8e2] text-[#315c50]' : ($config->authorization_status === 'suspended' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                    {{ $config->authorization_status }}
                                </span>
                            </div>

                            <!-- Description -->
                            <p class="text-xs text-[#6e6e73] mt-2 leading-relaxed">
                                @if($identifier === 'fayda_national_id')
                                    {{ __('National ID identity match verification with biometric token verification.') }}
                                @elseif($identifier === 'municipal_land_cadastre')
                                    {{ __('Title deed registry, encumbrance verification, ownership boundaries & block/parcel checks.') }}
                                @elseif($identifier === 'mor_tin_registry')
                                    {{ __('Taxpayer identification number verification, active taxpayer status, VAT registration.') }}
                                @elseif($identifier === 'motri_business_license')
                                    {{ __('Commercial registration, real estate developer licensing & legal operational standing.') }}
                                @else
                                    {{ __('Municipal construction permits, approved floor areas, occupancy certificates.') }}
                                @endif
                            </p>

                            <!-- Meta -->
                            <div class="mt-4 pt-3 border-t border-[#e7e7ea] space-y-1 text-xs text-[#6e6e73]">
                                <div class="flex justify-between gap-2">
                                    <span>{{ __('Authorization Ref:') }}</span>
                                    <span class="font-mono text-[#1d1d1f]">{{ $config->authorization_reference ?? 'None' }}</span>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <span>{{ __('Endpoint:') }}</span>
                                    <span class="font-mono text-[#1d1d1f] truncate max-w-[150px]">{{ $config->api_endpoint_url ?? 'Manual Queue Fallback' }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Action Bar -->
                        <div class="pt-3 border-t border-[#e7e7ea] flex items-center justify-between gap-2">
                            <!-- Toggle Enabled Form -->
                            <form action="{{ route('admin.settings.government_gateway.toggle', $identifier) }}" method="POST">
                                @csrf
                                <button
                                    type="submit"
                                    class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors cursor-pointer
                                    {{ $config->is_enabled ? 'bg-rose-100 text-rose-700 hover:bg-rose-200' : 'bg-[#dce8e2] text-[#315c50] hover:bg-[#315c50] hover:text-white' }}"
                                >
                                    {{ $config->is_enabled ? __('Disable') : __('Enable') }}
                                </button>
                            </form>

                            <!-- Edit Authorization Button -->
                            <button
                                type="button"
                                @click="authModalConnector = '{{ $identifier }}'; authData.authorization_status = '{{ $config->authorization_status }}'; authData.authorization_reference = '{{ $config->authorization_reference }}'; authData.authorized_by = '{{ $config->authorized_by }}'; authData.api_endpoint_url = '{{ $config->api_endpoint_url }}'"
                                class="px-3.5 py-1.5 bg-[#f5f5f7] hover:bg-[#e7e7ea] text-[#1d1d1f] text-xs font-semibold rounded-full border border-[#e7e7ea] transition cursor-pointer"
                            >
                                {{ __('Edit Auth Evidence') }}
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Reference Tester & Manual Queue Simulation -->
        <div class="ere-panel p-6 sm:p-8 space-y-6">
            <div class="border-b border-[#e7e7ea] pb-4">
                <h2 class="text-base font-semibold text-[#1d1d1f] flex items-center gap-2">
                    <span>🔬</span>
                    <span>{{ __('Gateway Reference Testbench & Fallback Router') }}</span>
                </h2>
                <p class="text-xs text-[#6e6e73] mt-1">
                    {{ __('Test document queries against configured connectors. When disabled or unauthorized, requests automatically route to the Module 07 Manual Officer Review Queue without failing.') }}
                </p>
            </div>

            <form action="{{ route('admin.settings.government_gateway.verify') }}" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Connector') }}</label>
                    <select name="connector_identifier" x-model="testConnector" class="ere-input w-full text-xs px-3 py-2 bg-white">
                        @foreach(array_keys($connectors) as $id)
                            <option value="{{ $id }}">{{ ucwords(str_replace('_', ' ', $id)) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Reference / Document No.') }}</label>
                    <input type="text" name="reference" x-model="testReference" required class="ere-input w-full text-xs px-3 py-2 font-mono" placeholder="ET-FIN-XXXX">
                </div>

                <div class="flex items-center gap-2 pb-2">
                    <input type="checkbox" name="is_simulation" value="1" id="sim_check" checked class="rounded text-[#315c50] focus:ring-[#315c50]">
                    <label for="sim_check" class="text-xs text-[#1d1d1f] cursor-pointer">
                        {{ __('Simulate official API response') }}
                    </label>
                </div>

                <div>
                    <button type="submit" class="w-full px-5 py-2.5 bg-[#1d1d1f] hover:bg-[#315c50] text-white rounded-full text-xs font-semibold transition cursor-pointer">
                        {{ __('Execute Gateway Query') }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Sanitized Verification Audit Logs -->
        <div class="ere-panel ere-table-shell p-6 space-y-4">
            <h2 class="text-base font-semibold text-[#1d1d1f] flex items-center gap-2">
                <span>📋</span>
                <span>{{ __('Recent Gateway Audit Logs (Sanitized)') }}</span>
            </h2>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-[#f5f5f7] text-[#6e6e73] uppercase font-semibold text-[10px] border-b border-[#e7e7ea]">
                        <tr>
                            <th class="p-3">{{ __('Timestamp') }}</th>
                            <th class="p-3">{{ __('Connector') }}</th>
                            <th class="p-3">{{ __('Reference') }}</th>
                            <th class="p-3">{{ __('Result Status') }}</th>
                            <th class="p-3">{{ __('Manual Fallback') }}</th>
                            <th class="p-3">{{ __('Operator') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e7e7ea] font-mono">
                        @forelse($recentLogs as $log)
                            <tr class="hover:bg-[#f5f5f7]/70 transition">
                                <td class="p-3 text-[#6e6e73]">{{ $log->created_at->format('Y-m-d H:i') }}</td>
                                <td class="p-3 font-semibold text-[#1d1d1f]">{{ $log->connector_identifier }}</td>
                                <td class="p-3 text-[#1d1d1f]">{{ $log->reference_identifier }}</td>
                                <td class="p-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold
                                        {{ $log->status === 'verified' ? 'bg-[#dce8e2] text-[#315c50]' : ($log->status === 'manual_fallback_queued' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                                        {{ $log->status }}
                                    </span>
                                </td>
                                <td class="p-3 text-[#6e6e73]">
                                    {{ $log->manual_task_id ? '#'.$log->manual_task_id : '—' }}
                                </td>
                                <td class="p-3 text-[#6e6e73] font-sans">
                                    {{ $log->requestingUser?->name ?? 'System' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-4 text-center text-[#6e6e73] font-sans">
                                    {{ __('No verification logs recorded yet.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- Edit Authorization Modal -->
    <div x-show="authModalConnector" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-[#1d1d1f]/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="ere-panel p-6 sm:p-8 max-w-lg w-full space-y-4 shadow-xl" @click.away="authModalConnector = null">
            <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                <h3 class="text-sm font-semibold text-[#1d1d1f]">
                    {{ __('Update Authorization Evidence:') }} <span class="font-mono text-[#315c50]" x-text="authModalConnector"></span>
                </h3>
                <button type="button" @click="authModalConnector = null" class="text-[#6e6e73] hover:text-[#1d1d1f] text-lg font-bold">✕</button>
            </div>

            <form :action="'{{ url('admin/settings/government-gateway') }}/' + authModalConnector + '/authorization'" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Authorization Status') }}</label>
                    <select name="authorization_status" x-model="authData.authorization_status" class="ere-input w-full text-xs px-3 py-2">
                        <option value="authorized">{{ __('Authorized (Official Approval Recorded)') }}</option>
                        <option value="pending_authorization">{{ __('Pending Authorization') }}</option>
                        <option value="suspended">{{ __('Suspended') }}</option>
                        <option value="revoked">{{ __('Revoked') }}</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Official Authorization Reference') }}</label>
                    <input type="text" name="authorization_reference" x-model="authData.authorization_reference" class="ere-input w-full text-xs px-3 py-2 font-mono" placeholder="FDRE-MINT-XXXX">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Authorized By (Agency / Signatory)') }}</label>
                    <input type="text" name="authorized_by" x-model="authData.authorized_by" class="ere-input w-full text-xs px-3 py-2" placeholder="Ministry of Innovation and Technology">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Gateway API Endpoint URL') }}</label>
                    <input type="url" name="api_endpoint_url" x-model="authData.api_endpoint_url" class="ere-input w-full text-xs px-3 py-2 font-mono" placeholder="https://api.gateway.gov.et/v1">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('API Credentials / Bearer Key (Encrypted in Vault)') }}</label>
                    <input type="password" name="credentials" x-model="authData.credentials" class="ere-input w-full text-xs px-3 py-2 font-mono" placeholder="{{ __('Leave blank to keep existing encrypted credentials') }}">
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-[#e7e7ea]">
                    <button type="button" @click="authModalConnector = null" class="px-4 py-2 border border-[#e7e7ea] bg-white text-[#1d1d1f] hover:bg-[#f5f5f7] text-xs font-semibold rounded-full">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="px-5 py-2 bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold rounded-full transition cursor-pointer">
                        {{ __('Save Authorization') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

