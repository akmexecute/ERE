<x-ere.dashboard-shell
    :title="__('Verification Queue')"
    :subtitle="__('Review submitted National ID / Fayda credentials, property titles, and company verifications with cryptographic audit logging.')"
    activeWorkspace="admin"
    activeNav="admin_verifications"
    :breadcrumbs="[
        ['label' => __('Admin Control Center'), 'url' => route('admin.dashboard')],
        ['label' => __('Verification Queue')]
    ]"
>
    <x-slot:actions>
        <div class="flex flex-wrap items-center gap-2">
            <span class="haven-pill-neutral px-3.5 py-2 text-xs font-semibold">
                Pending: <span class="font-bold">{{ number_format($statusCounts['pending']) }}</span>
            </span>
            <a
                href="{{ route('admin.moderation.index') }}"
                class="btn haven-btn-press text-xs whitespace-nowrap"
            >
                Moderation Queue
            </a>
        </div>
    </x-slot:actions>

    <div class="space-y-6">
        @if(session('status'))
            <div class="haven-fade p-4 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/25 text-[var(--ink)] text-xs font-medium flex items-center gap-3">
                <span class="text-base text-[var(--accent)] font-semibold">✓</span>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <!-- Status Pipeline Summary / Quick Filters -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 haven-stagger">
            @foreach([
                'pending' => ['label' => 'Pending Review', 'tone' => 'text-amber-600 dark:text-amber-400'],
                'under_review' => ['label' => 'Under Review', 'tone' => 'text-[var(--ink)]'],
                'more_info_required' => ['label' => 'Needs More Info', 'tone' => 'text-amber-700 dark:text-amber-300'],
                'approved' => ['label' => 'Approved', 'tone' => 'text-[var(--accent)]'],
                'rejected' => ['label' => 'Rejected', 'tone' => 'text-rose-600 dark:text-rose-400'],
                'all' => ['label' => 'All Records', 'tone' => 'text-[var(--ink)]'],
            ] as $key => $meta)
                @php $isActive = $currentStatus === $key; @endphp
                <a
                    href="{{ route('admin.verifications.index', ['status' => $key, 'type' => $currentType, 'search' => $search]) }}"
                    class="haven-card-hover p-4 transition-all block {{ $isActive ? ($key === 'approved' ? 'bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173352] border-white/10! text-white' : 'bg-[var(--accent-soft)]/70 border-[var(--accent)]/40 ring-1 ring-[var(--accent)]/25') : 'hover:border-[var(--accent)]/30' }}"
                >
                    <span class="text-[11px] font-semibold uppercase tracking-wider block {{ $isActive && $key === 'approved' ? 'text-[#ff8e66]' : 'text-[var(--muted)]' }}">{{ $meta['label'] }}</span>
                    <span class="font-display text-2xl font-normal tracking-tight mt-1 block tabular-nums {{ $isActive && $key === 'approved' ? 'text-white' : $meta['tone'] }}">
                        {{ number_format($statusCounts[$key] ?? 0) }}
                    </span>
                </a>
            @endforeach
        </div>

        <!-- Type Pills & Search Toolbar -->
        <div class="haven-card p-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 haven-reveal">
            <div class="flex flex-wrap items-center gap-2">
                @foreach([
                    'all' => 'All Subjects',
                    'user' => 'Users / Fayda KYC',
                    'property' => 'Properties',
                    'company' => 'Companies',
                ] as $typeKey => $typeLabel)
                    <a
                        href="{{ route('admin.verifications.index', ['status' => $currentStatus, 'type' => $typeKey, 'search' => $search]) }}"
                        class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition {{ $currentType === $typeKey ? 'bg-[var(--ink)] text-[var(--surface)]' : 'bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)] hover:bg-[var(--surface)]' }}"
                    >
                        {{ $typeLabel }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('admin.verifications.index') }}" class="flex flex-wrap items-center gap-2 w-full lg:w-auto">
                <input type="hidden" name="status" value="{{ $currentStatus }}">
                <input type="hidden" name="type" value="{{ $currentType }}">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search applicant, phone, FAN, ref..."
                    class="haven-input text-xs py-2 px-3.5 w-full sm:w-64"
                >
                <button
                    type="submit"
                    class="btn btn-primary haven-btn-press text-xs cursor-pointer"
                >
                    Search
                </button>
                @if($search !== '')
                    <a
                        href="{{ route('admin.verifications.index', ['status' => $currentStatus, 'type' => $currentType]) }}"
                        class="btn haven-btn-press text-xs"
                    >
                        Clear
                    </a>
                @endif
            </form>
        </div>

        <!-- Queue Table -->
        <div class="haven-table-wrap haven-reveal overflow-hidden">
            <div class="p-5 border-b border-[var(--line)] bg-[var(--surface-2)] flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-display text-base font-normal text-[var(--ink)]">
                    Verification Submissions ({{ $verifications->total() }})
                </h2>
                <span class="text-xs text-[var(--muted)]">
                    Temporary document URLs expire in 5 minutes and log immutable officer audit telemetry.
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[var(--surface-2)] text-[var(--muted)] border-b border-[var(--line)] uppercase font-semibold">
                        <tr>
                            <th class="p-3.5">Subject &amp; Reference</th>
                            <th class="p-3.5">Applicant Contact</th>
                            <th class="p-3.5">Credentials &amp; Vault</th>
                            <th class="p-3.5">Status</th>
                            <th class="p-3.5">Submitted</th>
                            <th class="p-3.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--line)] bg-[var(--surface)]">
                        @forelse($verifications as $item)
                            @php
                                $subject = $item->verifiable;
                                $applicant = $item->requester;
                                $subjectKind = match($item->verifiable_type) {
                                    \App\Domains\User\Models\User::class => 'User KYC',
                                    \App\Domains\Property\Models\Property::class => 'Property',
                                    \App\Domains\Company\Models\Company::class => 'Company',
                                    default => class_basename((string) $item->verifiable_type),
                                };
                                $subjectTitle = match(true) {
                                    $subject instanceof \App\Domains\User\Models\User => $subject->name,
                                    $subject instanceof \App\Domains\Property\Models\Property => $subject->title_en,
                                    $subject instanceof \App\Domains\Company\Models\Company => $subject->name_en ?? $subject->legal_name ?? 'Company #'.$subject->id,
                                    default => $applicant?->name ?? 'Verification #'.$item->id,
                                };
                                $statusTone = match($item->status) {
                                    'approved' => 'bg-[var(--accent-soft)] text-[var(--accent)]',
                                    'pending' => 'bg-amber-100 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300',
                                    'under_review' => 'bg-[var(--surface-2)] text-[var(--ink)]',
                                    'more_info_required' => 'bg-amber-50 dark:bg-amber-950/30 text-amber-900 dark:text-amber-200 border border-amber-200 dark:border-amber-800/50',
                                    'rejected' => 'bg-rose-100 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300',
                                    default => 'bg-[var(--surface-2)] text-[var(--muted)]',
                                };
                                $docCount = $item->documents->count();
                                if ($subject instanceof \App\Domains\User\Models\User) {
                                    $profileDocs = ($subject->id_front_document_id ? 1 : 0) + ($subject->id_back_document_id ? 1 : 0);
                                    $docCount = max($docCount, $profileDocs);
                                }
                            @endphp
                            <tr class="hover:bg-[var(--surface-2)]/70 transition-colors">
                                <td class="p-3.5">
                                    <div class="flex flex-wrap items-center gap-2 mb-1">
                                        <span class="haven-pill-neutral text-[10px]">
                                            {{ $subjectKind }}
                                        </span>
                                        <span class="font-mono text-[11px] text-[var(--muted)]">
                                            {{ $item->verification_reference ?? substr($item->uuid, 0, 8) }}
                                        </span>
                                    </div>
                                    <a href="{{ route('admin.verifications.show', $item->uuid) }}" class="font-semibold text-[var(--accent)] hover:underline text-sm block">
                                        {{ $subjectTitle }}
                                    </a>
                                    @if($item->evidence_type)
                                        <span class="text-[11px] text-[var(--muted)] uppercase tracking-wide block">
                                            {{ $item->submitted_payload_json['stage_label'] ?? str_replace('_', ' ', $item->evidence_type) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="p-3.5 space-y-0.5">
                                    <div class="font-medium text-[var(--ink)]">{{ $applicant?->name ?? 'N/A' }}</div>
                                    <div class="font-mono text-[11px] text-[var(--muted)]">{{ $applicant?->phone ?? 'No phone' }}</div>
                                    @if($applicant)
                                        @if($applicant->phone_verified_at)
                                            <span class="haven-pill text-[10px]">
                                                OTP Verified
                                            </span>
                                        @else
                                            <span class="inline-block px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 text-[10px] font-semibold">
                                                Phone Unverified
                                            </span>
                                        @endif
                                    @endif
                                </td>
                                <td class="p-3.5 space-y-1">
                                    <div class="text-[var(--ink)] font-medium">
                                        Target: Level {{ $item->requested_level }}
                                        @if($item->approved_level?->value)
                                            <span class="text-[var(--accent)]">(Granted L{{ $item->approved_level->value }})</span>
                                        @endif
                                    </div>
                                    @if($subject instanceof \App\Domains\User\Models\User && $subject->masked_national_id)
                                        <div class="font-mono text-[11px] text-[var(--muted)]">
                                            ID: {{ $subject->masked_national_id }}
                                        </div>
                                    @endif
                                    <div class="text-[11px] text-[var(--muted)]">
                                        {{ $docCount }} vault {{ \Illuminate\Support\Str::plural('document', $docCount) }}
                                    </div>
                                </td>
                                <td class="p-3.5">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] uppercase font-semibold whitespace-nowrap {{ $statusTone }}">
                                        {{ str_replace('_', ' ', $item->status) }}
                                    </span>
                                    @if($item->reviewer)
                                        <div class="text-[10px] text-[var(--muted)] mt-1">
                                            By {{ $item->reviewer->name }}
                                        </div>
                                    @endif
                                </td>
                                <td class="p-3.5 text-[var(--muted)] whitespace-nowrap">
                                    <div>{{ $item->created_at?->format('M d, Y') }}</div>
                                    <div class="text-[11px]">{{ $item->created_at?->format('H:i') }}</div>
                                </td>
                                <td class="p-3.5 text-right whitespace-nowrap">
                                    <a
                                        href="{{ route('admin.verifications.show', $item->uuid) }}"
                                        class="btn btn-primary haven-btn-press px-3.5 py-1.5 text-xs inline-block"
                                    >
                                        Inspect &amp; Decide
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-10 text-center space-y-3">
                                    <p class="text-sm font-semibold text-[var(--ink)]">
                                        No verification submissions match the current filter.
                                    </p>
                                    <p class="text-xs text-[var(--muted)]">
                                        Check another review stage or clear your search filter.
                                    </p>
                                    @if($currentStatus !== 'all' || $currentType !== 'all' || $search !== '')
                                        <a
                                            href="{{ route('admin.verifications.index', ['status' => 'all']) }}"
                                            class="inline-flex px-4 py-2 rounded-full bg-[var(--accent-soft)] text-[var(--accent)] text-xs font-semibold hover:bg-[var(--accent)] hover:text-white transition"
                                        >
                                            View All Submissions
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($verifications->hasPages())
                <div class="p-4 border-t border-[var(--line)] bg-[var(--surface-2)]/50">
                    {{ $verifications->links() }}
                </div>
            @endif
        </div>
    </div>
</x-ere.dashboard-shell>
