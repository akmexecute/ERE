@extends('layouts.app')

@section('content')
<div class="bg-[var(--bg)] min-h-screen" x-data="{
    activeSection: 'overview',
    showPurgeConfirm: false,
    selectedCategoryToPurge: null
}">
    <!-- Edge-to-Edge Dark Navy Page Hero -->
    <section class="haven-page-hero">
        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 sm:py-10">
            <nav class="haven-breadcrumb mb-3 text-white/75">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-white transition-colors">{{ __('Administration') }}</a>
                <span class="text-white/40">/</span>
                <span class="text-white font-semibold">{{ __('Module 38 Operations, DR & Health') }}</span>
            </nav>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-6 haven-reveal">
                <div class="max-w-3xl space-y-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-0.5 rounded-full text-xs font-semibold bg-[#f15a24]/20 text-[#ff8e66] border border-[#f15a24]/30">
                            {{ __('Enterprise Operations') }}
                        </span>
                        <span class="px-3 py-0.5 rounded-full text-xs font-semibold bg-white/10 text-white border border-white/15">
                            {{ __('RPO 15m / RTO 60m Target') }}
                        </span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl lg:text-4xl font-semibold font-display tracking-tight text-white">
                        {{ __('Operations, Disaster Recovery & Observability') }}
                    </h1>
                    <p class="text-white/75 text-sm leading-relaxed">
                        {{ __('Monitor real-time system metrics, manage statutory data retention policies, conduct isolated disaster recovery restore tests, and review sub-system operational integrity.') }}
                    </p>
                </div>

                <!-- Health Status Badge -->
                <div class="bg-white/10 backdrop-blur-md p-4 rounded-2xl border border-white/15 text-center min-w-[180px] shrink-0">
                    <span class="text-[10px] uppercase font-semibold text-white/75 tracking-wider block mb-1">{{ __('System Health') }}</span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold uppercase
                        {{ $health['overall_status'] === 'healthy' ? 'bg-[#f15a24]/25 text-[#ff9c73] border border-[#f15a24]/30' : ($health['overall_status'] === 'degraded' ? 'bg-amber-500 text-white' : 'bg-rose-500 text-white') }}">
                        <span class="w-2 h-2 rounded-full {{ $health['overall_status'] === 'healthy' ? 'bg-[#ff8e66]' : 'bg-white animate-pulse' }}"></span>
                        <span>{{ $health['overall_status'] }}</span>
                    </span>
                    <span class="text-[10px] text-white/60 block mt-1.5 font-mono">
                        {{ \Carbon\Carbon::parse($health['timestamp'])->format('H:i:s') }}
                    </span>
                </div>
            </div>
        </div>
    </section>

    <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 space-y-8">

        <!-- Flash alerts -->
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

        <!-- Retention Action Flash -->
        @if(session('retention_results'))
            @php
                $results = session('retention_results');
                $isDry = session('is_dry_run', true);
            @endphp
            <div class="haven-card-muted text-[var(--ink)] p-5 text-xs space-y-3 haven-fade">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="text-lg">🧹</span>
                        <h4 class="font-semibold text-sm font-display">
                            {{ $isDry ? __('Data Retention Policy Dry-Run Simulation Results') : __('Data Retention Sweep Executed Successfully') }}
                        </h4>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase {{ $isDry ? 'bg-amber-100 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300' : 'bg-[var(--accent-soft)] text-[var(--accent)]' }}">
                        {{ $isDry ? __('DRY RUN (NO RECORDS PURGED)') : __('COMMITTED') }}
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                    @foreach($results as $cat => $res)
                        <div class="bg-[var(--surface)] p-3.5 rounded-2xl border border-[var(--line)] space-y-1">
                            <span class="font-semibold text-[var(--ink)] uppercase text-[10px]">{{ str_replace('_', ' ', $cat) }}</span>
                            <p class="text-[var(--muted)]">
                                {{ __('Candidates:') }} <strong class="text-[var(--accent)] font-mono">{{ $res['candidates_count'] ?? 0 }}</strong>
                            </p>
                            @if(!empty($res['never_purge']))
                                <span class="text-[10px] font-bold text-rose-700 dark:text-rose-400 block">🛑 {{ __('Protected (Never Purge)') }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Restore Verification Flash -->
        @if(session('restore_result'))
            @php $rst = session('restore_result'); @endphp
            <div class="bg-[var(--accent-soft)]/65 border border-[var(--accent)]/20 text-[var(--accent)] p-4 rounded-2xl text-xs space-y-1 haven-fade">
                <p class="font-semibold text-sm">
                    ✓ {{ __('Disaster Recovery Isolated Restore Verification Succeeded!') }}
                </p>
                <p>{{ __('Test Container:') }} <span class="font-mono">{{ $rst['environment'] ?? 'isolated-sandbox' }}</span> · {{ __('Verified at:') }} {{ $rst['verified_at'] ?? now() }}</p>
                <p>{{ __('Integrity Check:') }} <span class="font-semibold">{{ $rst['integrity_check'] ?? 'Passed all schema and PostGIS sanity assertions.' }}</span></p>
            </div>
        @endif

        <!-- Live Subsystem Health Metrics Grid -->
        <div class="space-y-4 haven-reveal">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-semibold font-display text-[var(--ink)] flex items-center gap-2">
                    <span>⚡</span>
                    <span>{{ __('Subsystem Health Checks (Live Metrics)') }}</span>
                </h2>
                <div class="flex items-center gap-2">
                    <a href="{{ route('api.health') }}" target="_blank" class="text-xs text-[var(--accent)] hover:underline font-mono">
                        /api/health (Public) ↗
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 haven-stagger">
                <!-- Database / PostGIS -->
                @php $db = $health['subsystems']['database'] ?? []; @endphp
                <div class="haven-card p-5 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-[var(--ink)]">🐘 PostgreSQL / PostGIS</span>
                        <span class="w-2 h-2 rounded-full {{ ($db['status'] ?? '') === 'healthy' ? 'bg-[var(--accent)]' : 'bg-rose-500' }}"></span>
                    </div>
                    <div class="text-sm font-semibold font-mono text-[var(--ink)]">{{ $db['latency_ms'] ?? 0 }} ms</div>
                    <p class="text-[10px] text-[var(--muted)] truncate">{{ $db['postgis_version'] ?? 'PostGIS 3.4' }}</p>
                </div>

                <!-- Redis Cache -->
                @php $redis = $health['subsystems']['redis_cache'] ?? []; @endphp
                <div class="haven-card p-5 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-[var(--ink)]">⚡ Redis 7</span>
                        <span class="w-2 h-2 rounded-full {{ ($redis['status'] ?? '') === 'healthy' ? 'bg-[var(--accent)]' : 'bg-rose-500' }}"></span>
                    </div>
                    <div class="text-sm font-semibold font-mono text-[var(--ink)]">{{ $redis['latency_ms'] ?? 0 }} ms</div>
                    <p class="text-[10px] text-[var(--muted)]">{{ $redis['message'] ?? 'Cache operational' }}</p>
                </div>

                <!-- Horizon Queues -->
                @php $hz = $health['subsystems']['queue_horizon'] ?? []; @endphp
                <div class="haven-card p-5 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-[var(--ink)]">📦 Horizon Queues</span>
                        <span class="w-2 h-2 rounded-full {{ ($hz['status'] ?? '') === 'healthy' ? 'bg-[var(--accent)]' : 'bg-amber-500' }}"></span>
                    </div>
                    <div class="text-sm font-semibold font-mono text-[var(--ink)]">{{ $hz['pending_jobs'] ?? 0 }} {{ __('Jobs') }}</div>
                    <p class="text-[10px] text-[var(--muted)]">{{ $hz['message'] ?? 'Workers active' }}</p>
                </div>

                <!-- Vault Storage -->
                @php $vault = $health['subsystems']['vault_storage'] ?? []; @endphp
                <div class="haven-card p-5 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-[var(--ink)]">🔒 Private Vault</span>
                        <span class="w-2 h-2 rounded-full {{ ($vault['status'] ?? '') === 'healthy' ? 'bg-[var(--accent)]' : 'bg-rose-500' }}"></span>
                    </div>
                    <div class="text-sm font-semibold font-mono text-[var(--ink)]">{{ strtoupper($vault['driver'] ?? 'Local Encrypted') }}</div>
                    <p class="text-[10px] text-[var(--muted)]">{{ __('Module 05 Signed URLs') }}</p>
                </div>

                <!-- Government Gateway -->
                @php $gw = $health['subsystems']['government_gateway'] ?? []; @endphp
                <div class="haven-card p-5 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-[var(--ink)]">🏛️ Gov Connectors</span>
                        <span class="w-2 h-2 rounded-full {{ ($gw['status'] ?? '') === 'healthy' ? 'bg-[var(--accent)]' : 'bg-amber-500' }}"></span>
                    </div>
                    <div class="text-sm font-semibold font-mono text-[var(--ink)]">{{ $gw['active_connectors'] ?? 0 }} / 5 {{ __('Active') }}</div>
                    <p class="text-[10px] text-[var(--muted)]">{{ __('Manual fallback armed') }}</p>
                </div>
            </div>
        </div>

        <!-- Disaster Recovery Architecture & Restore Verification -->
        <div class="haven-card p-6 sm:p-8 space-y-6 haven-reveal">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[var(--line)] pb-4">
                <div>
                    <h2 class="text-base font-semibold font-display text-[var(--ink)] flex items-center gap-2">
                        <span>🛡️</span>
                        <span>{{ __('Disaster Recovery Architecture & Verification') }}</span>
                    </h2>
                    <p class="text-xs text-[var(--muted)] mt-1">
                        {{ __('Formal runbook parameters and continuous isolated restore verification procedures.') }}
                    </p>
                </div>

                <!-- Verify Restore Action Button -->
                <form action="{{ route('admin.settings.operations.dr.verify_restore') }}" method="POST">
                    @csrf
                    <button type="submit" data-testid="btn-verify-restore" class="btn btn-primary haven-btn-press">
                        🔄 {{ __('Run Isolated Restore Verification') }}
                    </button>
                </form>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 haven-stagger">
                <div class="p-4 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] space-y-1">
                    <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider block">{{ __('Recovery Point Objective (RPO)') }}</span>
                    <div class="text-2xl font-semibold font-mono text-[var(--ink)]" data-testid="stat-rpo">{{ $drStatus['proposed_rpo_minutes'] ?? 15 }} {{ __('Minutes') }}</div>
                    <span class="text-[11px] text-[var(--muted)]">{{ __('Continuous WAL stream archiving to secondary region') }}</span>
                </div>

                <div class="p-4 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] space-y-1">
                    <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider block">{{ __('Recovery Time Objective (RTO)') }}</span>
                    <div class="text-2xl font-semibold font-mono text-[var(--ink)]" data-testid="stat-rto">{{ $drStatus['proposed_rto_minutes'] ?? 60 }} {{ __('Minutes') }}</div>
                    <span class="text-[11px] text-[var(--muted)]">{{ __('Automated containerized failover orchestration') }}</span>
                </div>

                <div class="p-4 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] space-y-1">
                    <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider block">{{ __('Snapshot Cadence') }}</span>
                    <div class="text-2xl font-semibold font-mono text-[var(--ink)]">{{ $drStatus['backup_cadence_hours'] ?? 24 }} {{ __('Hours') }}</div>
                    <span class="text-[11px] text-[var(--muted)]">{{ __('Full cryptographic snapshot + incremental WAL') }}</span>
                </div>

                <div class="p-4 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] space-y-1">
                    <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider block">{{ __('Last Restore Test') }}</span>
                    <div class="text-sm font-semibold text-[var(--ink)]" data-testid="stat-restore-status">
                        @if(!empty($drStatus['isolated_restore_verified']))
                            <span class="text-[var(--accent)]">✓ {{ __('VERIFIED') }}</span>
                        @else
                            <span class="text-amber-700 dark:text-amber-400">⚠️ {{ __('PENDING TEST') }}</span>
                        @endif
                    </div>
                    <span class="text-[11px] text-[var(--muted)] block truncate">{{ $drStatus['last_isolated_restore_test'] ?? __('No test recorded yet') }}</span>
                </div>
            </div>
        </div>

        <!-- Data Retention Policies Manager -->
        <div class="haven-table-wrap p-6 sm:p-8 space-y-6 haven-reveal">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[var(--line)] pb-4">
                <div>
                    <h2 class="text-base font-semibold font-display text-[var(--ink)] flex items-center gap-2">
                        <span>📋</span>
                        <span>{{ __('Statutory Data Retention Policies (GDPR / Proclamation Compliance)') }}</span>
                    </h2>
                    <p class="text-xs text-[var(--muted)] mt-1">
                        {{ __('Manage data lifecycles with mandatory protections for immutable financial ledgers.') }}
                    </p>
                </div>

                <!-- Dry Run Sweep Button -->
                <a href="{{ route('admin.settings.operations.retention.dry_run') }}" data-testid="btn-retention-dry-run" class="btn btn-primary haven-btn-press shrink-0">
                    🔍 {{ __('Execute Dry-Run Simulation') }}
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left" data-testid="table-retention-policies">
                    <thead class="bg-[var(--surface-2)] text-[var(--muted)] uppercase font-semibold text-[10px] border-b border-[var(--line)]">
                        <tr>
                            <th class="p-3">{{ __('Data Category') }}</th>
                            <th class="p-3">{{ __('Retention Limit') }}</th>
                            <th class="p-3">{{ __('Cold Storage Archive') }}</th>
                            <th class="p-3">{{ __('Immutability Status') }}</th>
                            <th class="p-3">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--line)] font-mono">
                        @foreach($policies as $p)
                            <tr data-testid="retention-row-{{ $p->data_category }}" class="hover:bg-[var(--surface-2)]/70 transition">
                                <td class="p-3 font-semibold font-sans text-[var(--ink)]">
                                    {{ ucwords(str_replace('_', ' ', $p->data_category)) }}
                                </td>
                                <td class="p-3 text-[var(--ink)]">
                                    {{ $p->retention_days }} {{ __('days') }}
                                    @if($p->data_category === 'financial_ledger')
                                        <span class="text-[10px] text-[var(--muted)] font-sans block">(7 Years Statutory)</span>
                                    @endif
                                </td>
                                <td class="p-3">
                                    @if($p->is_cold_storage_archived)
                                        <span class="haven-pill text-[10px]">
                                            {{ __('S3 Glacier') }}
                                        </span>
                                    @else
                                        <span class="text-[var(--muted)] font-sans italic">{{ __('Standard') }}</span>
                                    @endif
                                </td>
                                <td class="p-3">
                                    @if($p->never_purge)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300" data-testid="badge-never-purge">
                                            <span>🛑</span>
                                            <span>{{ __('NEVER PURGE (IMMUTABLE)') }}</span>
                                        </span>
                                    @else
                                        <span class="haven-pill-neutral text-[10px] inline-flex items-center gap-1">
                                            <span>✓</span>
                                            <span>{{ __('Purgeable on Policy') }}</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="p-3 font-sans whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('admin.settings.operations.retention.dry_run') }}?category={{ $p->data_category }}" class="btn haven-btn-press py-1 px-3 text-[11px]">
                                            {{ __('Dry Run') }}
                                        </a>

                                        @if(!$p->never_purge)
                                            <form action="{{ route('admin.settings.operations.retention.execute') }}" method="POST" onsubmit="return confirm('{{ __('Are you sure you want to purge expired records for') }} {{ $p->data_category }}?');">
                                                @csrf
                                                <input type="hidden" name="category" value="{{ $p->data_category }}">
                                                <button type="submit" class="px-3 py-1 bg-rose-50 dark:bg-rose-950/30 hover:bg-rose-100 dark:hover:bg-rose-900/50 text-rose-700 dark:text-rose-300 rounded-full text-[11px] font-semibold transition cursor-pointer">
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
