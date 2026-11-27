@extends('layouts.app')

@section('content')
<div class="bg-[#f5f5f7] min-h-screen py-10" x-data="{
    activeSection: 'overview',
    showPurgeConfirm: false,
    selectedCategoryToPurge: null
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
            <span class="text-xs text-[#6e6e73] font-mono">{{ __('Module 38 Operations, DR & Health') }}</span>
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

        <!-- Retention Action Flash -->
        @if(session('retention_results'))
            @php
                $results = session('retention_results');
                $isDry = session('is_dry_run', true);
            @endphp
            <div class="bg-[#ece8df] border border-[#e7e7ea] text-[#1d1d1f] p-5 rounded-2xl text-xs space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="text-lg">🧹</span>
                        <h4 class="font-semibold text-sm">
                            {{ $isDry ? __('Data Retention Policy Dry-Run Simulation Results') : __('Data Retention Sweep Executed Successfully') }}
                        </h4>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase {{ $isDry ? 'bg-amber-100 text-amber-800' : 'bg-[#dce8e2] text-[#315c50]' }}">
                        {{ $isDry ? __('DRY RUN (NO RECORDS PURGED)') : __('COMMITTED') }}
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                    @foreach($results as $cat => $res)
                        <div class="bg-white p-3.5 rounded-2xl border border-[#e7e7ea] space-y-1">
                            <span class="font-semibold text-[#1d1d1f] uppercase text-[10px]">{{ str_replace('_', ' ', $cat) }}</span>
                            <p class="text-[#6e6e73]">
                                {{ __('Candidates:') }} <strong class="text-[#315c50] font-mono">{{ $res['candidates_count'] ?? 0 }}</strong>
                            </p>
                            @if(!empty($res['never_purge']))
                                <span class="text-[10px] font-bold text-rose-700 block">🛑 {{ __('Protected (Never Purge)') }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Restore Verification Flash -->
        @if(session('restore_result'))
            @php $rst = session('restore_result'); @endphp
            <div class="bg-[#dce8e2]/65 border border-[#315c50]/20 text-[#315c50] p-4 rounded-2xl text-xs space-y-1">
                <p class="font-semibold text-sm">
                    ✓ {{ __('Disaster Recovery Isolated Restore Verification Succeeded!') }}
                </p>
                <p>{{ __('Test Container:') }} <span class="font-mono">{{ $rst['environment'] ?? 'isolated-sandbox' }}</span> · {{ __('Verified at:') }} {{ $rst['verified_at'] ?? now() }}</p>
                <p>{{ __('Integrity Check:') }} <span class="font-semibold">{{ $rst['integrity_check'] ?? 'Passed all schema and PostGIS sanity assertions.' }}</span></p>
            </div>
        @endif

        <!-- Header Hero -->
        <div class="bg-[#1d1d1f] rounded-[24px] p-8 sm:p-10 text-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-6">
            <div class="max-w-2xl space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3 py-0.5 rounded-full text-xs font-semibold bg-[#dce8e2] text-[#315c50]">
                        {{ __('Enterprise Operations') }}
                    </span>
                    <span class="px-3 py-0.5 rounded-full text-xs font-semibold bg-[#ece8df] text-[#1d1d1f]">
                        {{ __('RPO 15m / RTO 60m Target') }}
                    </span>
                </div>
                <h1 class="text-3xl font-semibold font-display tracking-tight text-white">
                    {{ __('Operations, Disaster Recovery & Observability') }}
                </h1>
                <p class="text-white/75 text-sm leading-relaxed">
                    {{ __('Monitor real-time system metrics, manage statutory data retention policies, conduct isolated disaster recovery restore tests, and review sub-system operational integrity.') }}
                </p>
            </div>

            <!-- Health Status Badge -->
            <div class="bg-white/10 backdrop-blur-md p-4 rounded-2xl border border-white/15 text-center min-w-[180px] shrink-0">
                <span class="text-[10px] uppercase font-semibold text-white/70 tracking-wider block mb-1">{{ __('System Health') }}</span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold uppercase
                    {{ $health['overall_status'] === 'healthy' ? 'bg-[#dce8e2] text-[#315c50]' : ($health['overall_status'] === 'degraded' ? 'bg-amber-500 text-white' : 'bg-rose-500 text-white') }}">
                    <span class="w-2 h-2 rounded-full {{ $health['overall_status'] === 'healthy' ? 'bg-[#315c50]' : 'bg-white animate-pulse' }}"></span>
                    <span>{{ $health['overall_status'] }}</span>
                </span>
                <span class="text-[10px] text-white/60 block mt-1.5 font-mono">
                    {{ \Carbon\Carbon::parse($health['timestamp'])->format('H:i:s') }}
                </span>
            </div>
        </div>

        <!-- Live Subsystem Health Metrics Grid -->
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-semibold text-[#1d1d1f] flex items-center gap-2">
                    <span>⚡</span>
                    <span>{{ __('Subsystem Health Checks (Live Metrics)') }}</span>
                </h2>
                <div class="flex items-center gap-2">
                    <a href="{{ route('api.health') }}" target="_blank" class="text-xs text-[#315c50] hover:underline font-mono">
                        /api/health (Public) ↗
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <!-- Database / PostGIS -->
                @php $db = $health['subsystems']['database'] ?? []; @endphp
                <div class="ere-panel p-5 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-[#1d1d1f]">🐘 PostgreSQL / PostGIS</span>
                        <span class="w-2 h-2 rounded-full {{ ($db['status'] ?? '') === 'healthy' ? 'bg-[#315c50]' : 'bg-rose-500' }}"></span>
                    </div>
                    <div class="text-sm font-semibold font-mono text-[#1d1d1f]">{{ $db['latency_ms'] ?? 0 }} ms</div>
                    <p class="text-[10px] text-[#6e6e73] truncate">{{ $db['postgis_version'] ?? 'PostGIS 3.4' }}</p>
                </div>

                <!-- Redis Cache -->
                @php $redis = $health['subsystems']['redis_cache'] ?? []; @endphp
                <div class="ere-panel p-5 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-[#1d1d1f]">⚡ Redis 7</span>
                        <span class="w-2 h-2 rounded-full {{ ($redis['status'] ?? '') === 'healthy' ? 'bg-[#315c50]' : 'bg-rose-500' }}"></span>
                    </div>
                    <div class="text-sm font-semibold font-mono text-[#1d1d1f]">{{ $redis['latency_ms'] ?? 0 }} ms</div>
                    <p class="text-[10px] text-[#6e6e73]">{{ $redis['message'] ?? 'Cache operational' }}</p>
                </div>

                <!-- Horizon Queues -->
                @php $hz = $health['subsystems']['queue_horizon'] ?? []; @endphp
                <div class="ere-panel p-5 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-[#1d1d1f]">📦 Horizon Queues</span>
                        <span class="w-2 h-2 rounded-full {{ ($hz['status'] ?? '') === 'healthy' ? 'bg-[#315c50]' : 'bg-amber-500' }}"></span>
                    </div>
                    <div class="text-sm font-semibold font-mono text-[#1d1d1f]">{{ $hz['pending_jobs'] ?? 0 }} {{ __('Jobs') }}</div>
                    <p class="text-[10px] text-[#6e6e73]">{{ $hz['message'] ?? 'Workers active' }}</p>
                </div>

                <!-- Vault Storage -->
                @php $vault = $health['subsystems']['vault_storage'] ?? []; @endphp
                <div class="ere-panel p-5 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-[#1d1d1f]">🔒 Private Vault</span>
                        <span class="w-2 h-2 rounded-full {{ ($vault['status'] ?? '') === 'healthy' ? 'bg-[#315c50]' : 'bg-rose-500' }}"></span>
                    </div>
                    <div class="text-sm font-semibold font-mono text-[#1d1d1f]">{{ strtoupper($vault['driver'] ?? 'Local Encrypted') }}</div>
                    <p class="text-[10px] text-[#6e6e73]">{{ __('Module 05 Signed URLs') }}</p>
                </div>

                <!-- Government Gateway -->
                @php $gw = $health['subsystems']['government_gateway'] ?? []; @endphp
                <div class="ere-panel p-5 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-[#1d1d1f]">🏛️ Gov Connectors</span>
                        <span class="w-2 h-2 rounded-full {{ ($gw['status'] ?? '') === 'healthy' ? 'bg-[#315c50]' : 'bg-amber-500' }}"></span>
                    </div>
                    <div class="text-sm font-semibold font-mono text-[#1d1d1f]">{{ $gw['active_connectors'] ?? 0 }} / 5 {{ __('Active') }}</div>
                    <p class="text-[10px] text-[#6e6e73]">{{ __('Manual fallback armed') }}</p>
                </div>
            </div>
        </div>

        <!-- Disaster Recovery Architecture & Restore Verification -->
        <div class="ere-panel p-6 sm:p-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[#e7e7ea] pb-4">
                <div>
                    <h2 class="text-base font-semibold text-[#1d1d1f] flex items-center gap-2">
                        <span>🛡️</span>
                        <span>{{ __('Disaster Recovery Architecture & Verification') }}</span>
                    </h2>
                    <p class="text-xs text-[#6e6e73] mt-1">
                        {{ __('Formal runbook parameters and continuous isolated restore verification procedures.') }}
                    </p>
                </div>

                <!-- Verify Restore Action Button -->
                <form action="{{ route('admin.settings.operations.dr.verify_restore') }}" method="POST">
                    @csrf
                    <button type="submit" data-testid="btn-verify-restore" class="px-5 py-2.5 bg-[#1d1d1f] hover:bg-[#315c50] text-white rounded-full text-xs font-semibold transition-colors cursor-pointer">
                        🔄 {{ __('Run Isolated Restore Verification') }}
                    </button>
                </form>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <div class="p-4 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] space-y-1">
                    <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider block">{{ __('Recovery Point Objective (RPO)') }}</span>
                    <div class="text-2xl font-semibold font-mono text-[#1d1d1f]" data-testid="stat-rpo">{{ $drStatus['proposed_rpo_minutes'] ?? 15 }} {{ __('Minutes') }}</div>
                    <span class="text-[11px] text-[#6e6e73]">{{ __('Continuous WAL stream archiving to secondary region') }}</span>
                </div>

                <div class="p-4 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] space-y-1">
                    <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider block">{{ __('Recovery Time Objective (RTO)') }}</span>
                    <div class="text-2xl font-semibold font-mono text-[#1d1d1f]" data-testid="stat-rto">{{ $drStatus['proposed_rto_minutes'] ?? 60 }} {{ __('Minutes') }}</div>
                    <span class="text-[11px] text-[#6e6e73]">{{ __('Automated containerized failover orchestration') }}</span>
                </div>

                <div class="p-4 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] space-y-1">
                    <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider block">{{ __('Snapshot Cadence') }}</span>
                    <div class="text-2xl font-semibold font-mono text-[#1d1d1f]">{{ $drStatus['backup_cadence_hours'] ?? 24 }} {{ __('Hours') }}</div>
                    <span class="text-[11px] text-[#6e6e73]">{{ __('Full cryptographic snapshot + incremental WAL') }}</span>
                </div>

                <div class="p-4 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] space-y-1">
                    <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider block">{{ __('Last Restore Test') }}</span>
                    <div class="text-sm font-semibold text-[#1d1d1f]" data-testid="stat-restore-status">
                        @if(!empty($drStatus['isolated_restore_verified']))
                            <span class="text-[#315c50]">✓ {{ __('VERIFIED') }}</span>
                        @else
                            <span class="text-amber-700">⚠️ {{ __('PENDING TEST') }}</span>
                        @endif
                    </div>
                    <span class="text-[11px] text-[#6e6e73] block truncate">{{ $drStatus['last_isolated_restore_test'] ?? __('No test recorded yet') }}</span>
                </div>
            </div>
        </div>

        <!-- Data Retention Policies Manager -->
        <div class="ere-panel ere-table-shell p-6 sm:p-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[#e7e7ea] pb-4">
                <div>
                    <h2 class="text-base font-semibold text-[#1d1d1f] flex items-center gap-2">
                        <span>📋</span>
                        <span>{{ __('Statutory Data Retention Policies (GDPR / Proclamation Compliance)') }}</span>
                    </h2>
                    <p class="text-xs text-[#6e6e73] mt-1">
                        {{ __('Manage data lifecycles with mandatory protections for immutable financial ledgers.') }}
                    </p>
                </div>

                <!-- Dry Run Sweep Button -->
                <a href="{{ route('admin.settings.operations.retention.dry_run') }}" data-testid="btn-retention-dry-run" class="px-5 py-2.5 bg-[#1d1d1f] hover:bg-[#315c50] text-white rounded-full text-xs font-semibold transition-colors shrink-0">
                    🔍 {{ __('Execute Dry-Run Simulation') }}
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left" data-testid="table-retention-policies">
                    <thead class="bg-[#f5f5f7] text-[#6e6e73] uppercase font-semibold text-[10px] border-b border-[#e7e7ea]">
                        <tr>
                            <th class="p-3">{{ __('Data Category') }}</th>
                            <th class="p-3">{{ __('Retention Limit') }}</th>
                            <th class="p-3">{{ __('Cold Storage Archive') }}</th>
                            <th class="p-3">{{ __('Immutability Status') }}</th>
                            <th class="p-3">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e7e7ea] font-mono">
                        @foreach($policies as $p)
                            <tr data-testid="retention-row-{{ $p->data_category }}" class="hover:bg-[#f5f5f7]/70 transition">
                                <td class="p-3 font-semibold font-sans text-[#1d1d1f]">
                                    {{ ucwords(str_replace('_', ' ', $p->data_category)) }}
                                </td>
                                <td class="p-3 text-[#1d1d1f]">
                                    {{ $p->retention_days }} {{ __('days') }}
                                    @if($p->data_category === 'financial_ledger')
                                        <span class="text-[10px] text-[#6e6e73] font-sans block">(7 Years Statutory)</span>
                                    @endif
                                </td>
                                <td class="p-3">
                                    @if($p->is_cold_storage_archived)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#dce8e2] text-[#315c50]">
                                            {{ __('S3 Glacier') }}
                                        </span>
                                    @else
                                        <span class="text-[#6e6e73] font-sans italic">{{ __('Standard') }}</span>
                                    @endif
                                </td>
                                <td class="p-3">
                                    @if($p->never_purge)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 text-rose-800" data-testid="badge-never-purge">
                                            <span>🛑</span>
                                            <span>{{ __('NEVER PURGE (IMMUTABLE)') }}</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#f5f5f7] border border-[#e7e7ea] text-[#6e6e73]">
                                            <span>✓</span>
                                            <span>{{ __('Purgeable on Policy') }}</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="p-3 font-sans whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('admin.settings.operations.retention.dry_run') }}?category={{ $p->data_category }}" class="px-3 py-1 bg-[#f5f5f7] hover:bg-[#e7e7ea] border border-[#e7e7ea] text-[#1d1d1f] rounded-full text-[11px] font-semibold transition">
                                            {{ __('Dry Run') }}
                                        </a>

                                        @if(!$p->never_purge)
                                            <form action="{{ route('admin.settings.operations.retention.execute') }}" method="POST" onsubmit="return confirm('{{ __('Are you sure you want to purge expired records for') }} {{ $p->data_category }}?');">
                                                @csrf
                                                <input type="hidden" name="category" value="{{ $p->data_category }}">
                                                <button type="submit" class="px-3 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-full text-[11px] font-semibold transition cursor-pointer">
                                                    {{ __('Purge Expired') }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
@endsection
