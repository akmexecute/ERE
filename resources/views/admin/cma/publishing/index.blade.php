<x-ere.dashboard-shell
    :title="__('Publishing & 4-Eyes Approval Queue')"
    :subtitle="__('Review, verify, and release draft theme and content updates live to the Ethiopian Real Estate marketplace.')"
    activeNav="admin_cma"
>
    <!-- CMA Navigation Tabs -->
    <div class="flex flex-wrap items-center gap-2 border-b border-[var(--line)] pb-3.5 mb-6 text-xs font-semibold">
        <a href="{{ route('admin.cma.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="bar-chart-2" />
            <span>{{ __('CMA Overview') }}</span>
        </a>
        <a href="{{ route('admin.cma.pages.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="file-text" />
            <span>{{ __('Pages & Sections') }}</span>
        </a>
        <a href="{{ route('admin.cma.theme.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="palette" />
            <span>{{ __('Visual Theme & Tokens') }}</span>
        </a>
        <a href="{{ route('admin.cma.media.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="image" />
            <span>{{ __('Media Library') }}</span>
        </a>
        <a href="{{ route('admin.cma.navigation.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="compass" />
            <span>{{ __('Navigation & Footers') }}</span>
        </a>
        <a href="{{ route('admin.cma.publishing.index') }}" class="px-4 py-2 rounded-full bg-[var(--ink)] text-[var(--surface)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="send" />
            <span>{{ __('Publishing & Approvals') }}</span>
            @if($pendingSubmissions->count() > 0)
                <span class="ml-1 px-2 py-0.5 rounded-full bg-amber-500 text-white text-[10px]">
                    {{ $pendingSubmissions->count() }}
                </span>
            @endif
        </a>
    </div>

    <!-- Status Alerts -->
    @if(session('status'))
        <div class="haven-fade mb-6 p-4 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/25 text-[var(--ink)] text-sm flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex h-2 w-2 rounded-full bg-[var(--accent)] shrink-0"></span>
                <span>{{ session('status') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" aria-label="{{ __('Dismiss') }}" class="text-[var(--accent)] hover:text-[var(--ink)] font-semibold inline-flex items-center justify-center p-1 cursor-pointer">
                <x-ere.icon name="x" />
            </button>
        </div>
    @endif

    @if($errors->any())
        <div class="haven-fade mb-6 p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-800 dark:text-rose-200 text-sm">
            <div class="font-semibold mb-1 flex items-center gap-2">
                <x-ere.icon name="alert-triangle" />
                <span>{{ __('Publishing Workflow Validation Error') }}</span>
            </div>
            <ul class="list-disc pl-5 space-y-1 text-xs">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- 4-Eyes Maker-Checker Policy Banner -->
    <div class="haven-card-muted mb-8 p-5 text-[var(--ink)]">
        <div class="flex items-start gap-3">
            <div class="w-8 h-8 rounded-full bg-[#0e2238] text-[#ff8e66] flex items-center justify-center font-semibold text-sm shrink-0">
                <x-ere.icon name="scale" />
            </div>
            <div class="flex-1 min-w-0">
                <h4 class="text-sm font-semibold text-[var(--ink)]">{{ __('4-Eyes Principle / Maker-Checker Policy Active') }}</h4>
                <p class="text-xs text-[var(--muted)] mt-1 leading-relaxed">
                    {{ __('To prevent unintended visual degradation or unauthorized alterations to public marketplace pages, changes submitted by an administrator cannot be approved by the same administrator. A distinct authorized reviewer must verify and approve the submission before it can be deployed to live visitors.') }}
                </p>
            </div>
        </div>
    </div>

    <!-- 1. Pending Approvals Queue -->
    <div class="mb-8 haven-card haven-reveal overflow-hidden">
        <div class="p-4 border-b border-[var(--line)] bg-[var(--surface-2)] flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
                <h3 class="font-display text-base font-normal text-[var(--ink)]">{{ __('Pending Review & Approvals') }}</h3>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300">
                    {{ $pendingSubmissions->count() }}
                </span>
            </div>
            <span class="text-xs text-[var(--muted)]">{{ __('Awaiting review by an authorized peer administrator') }}</span>
        </div>

        @if($pendingSubmissions->isEmpty())
            <div class="p-8 text-center">
                <div class="w-12 h-12 mx-auto rounded-full bg-[var(--surface-2)] border border-[var(--line)] text-[var(--muted)] flex items-center justify-center mb-3">
                    <x-ere.icon name="sparkles" />
                </div>
                <h4 class="text-sm font-semibold text-[var(--ink)]">{{ __('Queue Clear') }}</h4>
                <p class="text-xs text-[var(--muted)] mt-1">{{ __('No pending submissions require review right now.') }}</p>
            </div>
        @else
            <div class="divide-y divide-[var(--line)] haven-stagger">
                @foreach($pendingSubmissions as $submission)
                    @php
                        $isSelfSubmitted = auth()->check() && (int) auth()->id() === (int) $submission->submitted_by_user_id;
                    @endphp
                    <div x-data="{ rejectOpen: false, detailsOpen: false }" class="p-5 hover:bg-[var(--surface-2)]/60 transition-colors">
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="haven-pill-neutral text-[10px] font-semibold uppercase">
                                        {{ str_replace('_', ' ', $submission->target_type) }}
                                    </span>
                                    <span class="text-xs font-semibold text-[var(--ink)]">
                                        {{ $submission->submission_notes ?: __('Publish submission #:id', ['id' => $submission->id]) }}
                                    </span>
                                    <span class="text-[10px] text-[var(--muted)] font-mono">
                                        UUID: {{ Str::limit($submission->uuid, 8) }}
                                    </span>
                                </div>
                                <div class="text-xs text-[var(--muted)] flex flex-wrap items-center gap-3">
                                    <span class="inline-flex items-center gap-1"><x-ere.icon name="user" /> <span>{{ __('Submitted by:') }} <strong class="text-[var(--ink)]">{{ $submission->submitter?->name ?? __('System') }}</strong> ({{ $submission->submitter?->email }})</span></span>
                                    <span class="inline-flex items-center gap-1"><x-ere.icon name="clock" /> <span>{{ $submission->submitted_at?->diffForHumans() ?? __('Just now') }}</span></span>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <button
                                    type="button"
                                    @click="detailsOpen = !detailsOpen"
                                    class="btn haven-btn-press px-3.5 py-1.5 text-xs cursor-pointer"
                                >
                                    <span x-text="detailsOpen ? '{{ __('Hide Details') }}' : '{{ __('Inspect Payload') }}'"></span>
                                </button>

                                @if($isSelfSubmitted)
                                    <span class="haven-pill-neutral inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-medium" title="{{ __('4-eyes policy: You cannot approve your own submission.') }}">
                                        <x-ere.icon name="lock" />
                                        <span>{{ __('Awaiting Peer Review') }}</span>
                                    </span>
                                @else
                                    <form method="POST" action="{{ route('admin.cma.publishing.approve', $submission->uuid) }}" class="inline">
                                        @csrf
                                        <button
                                            type="submit"
                                            onclick="return confirm('{{ __('Approve this submission for live publishing?') }}')"
                                            class="btn btn-primary haven-btn-press px-4 py-1.5 text-xs inline-flex items-center gap-1 cursor-pointer"
                                        >
                                            <x-ere.icon name="check" />
                                            <span>{{ __('Approve') }}</span>
                                        </button>
                                    </form>

                                    <button
                                        type="button"
                                        @click="rejectOpen = !rejectOpen"
                                        class="px-3.5 py-1.5 rounded-full bg-rose-50 dark:bg-rose-950/30 hover:bg-rose-100 dark:hover:bg-rose-900/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/50 text-xs font-semibold inline-flex items-center gap-1 transition cursor-pointer"
                                    >
                                        <x-ere.icon name="x" />
                                        <span>{{ __('Reject') }}</span>
                                    </button>
                                @endif
                            </div>
                        </div>

                        <!-- Rejection Reason Form (Collapsible) -->
                        <div x-show="rejectOpen" x-cloak class="haven-fade mt-4 p-4 rounded-2xl bg-rose-50/70 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50">
                            <form method="POST" action="{{ route('admin.cma.publishing.reject', $submission->uuid) }}">
                                @csrf
                                <label class="block text-xs font-semibold text-rose-900 dark:text-rose-200 mb-1.5">
                                    {{ __('Reason for Rejection (Required):') }}
                                </label>
                                <textarea
                                    name="reason"
                                    rows="2"
                                    required
                                    placeholder="{{ __('Explain why this submission was rejected so the maker can adjust...') }}"
                                    class="haven-textarea w-full text-xs border-rose-300 dark:border-rose-700"
                                ></textarea>
                                <div class="mt-2.5 flex items-center justify-end gap-2">
                                    <button type="button" @click="rejectOpen = false" class="btn haven-btn-press px-3 py-1.5 text-xs cursor-pointer">
                                        {{ __('Cancel') }}
                                    </button>
                                    <button type="submit" class="px-4 py-1.5 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold cursor-pointer">
                                        {{ __('Confirm Rejection') }}
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Payload Details (Collapsible) -->
                        <div x-show="detailsOpen" x-cloak class="haven-fade mt-3 p-4 rounded-2xl bg-[#0e2238] text-[#ff9c73] border border-white/10 font-mono text-[11px] overflow-x-auto max-h-60">
                            <pre>{{ json_encode($submission->payload_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- 2. Approved Submissions Ready for Live Publishing -->
    <div class="mb-8 haven-card haven-reveal overflow-hidden">
        <div class="p-4 border-b border-[var(--line)] bg-[var(--accent-soft)]/50 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[var(--accent)]"></span>
                <h3 class="font-display text-base font-normal text-[var(--ink)]">{{ __('Approved & Ready for Live Release') }}</h3>
                <span class="haven-pill text-[11px]">
                    {{ $approvedSubmissions->count() }}
                </span>
            </div>
            <span class="text-xs text-[var(--muted)]">{{ __('Verified by peer reviewer — ready to deploy') }}</span>
        </div>

        @if($approvedSubmissions->isEmpty())
            <div class="p-6 text-center text-xs text-[var(--muted)]">
                {{ __('No approved submissions currently pending release.') }}
            </div>
        @else
            <div class="divide-y divide-[var(--line)]">
                @foreach($approvedSubmissions as $submission)
                    <div class="p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 hover:bg-[var(--surface-2)]/50 transition-colors">
                        <div class="space-y-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="haven-pill text-[10px] uppercase">
                                    {{ __('Approved') }}
                                </span>
                                <span class="text-xs font-semibold text-[var(--ink)]">
                                    {{ $submission->submission_notes ?: __('Publish submission #:id', ['id' => $submission->id]) }}
                                </span>
                            </div>
                            <div class="text-xs text-[var(--muted)] flex flex-wrap items-center gap-3">
                                <span class="inline-flex items-center gap-1"><x-ere.icon name="user" /> <span>{{ __('Maker:') }} <strong class="text-[var(--ink)]">{{ $submission->submitter?->name }}</strong></span></span>
                                <span class="inline-flex items-center gap-1"><x-ere.icon name="scale" /> <span>{{ __('Approver:') }} <strong class="text-[var(--accent)]">{{ $submission->reviewer?->name }}</strong></span></span>
                                <span class="inline-flex items-center gap-1"><x-ere.icon name="clock" /> <span>{{ $submission->reviewed_at?->diffForHumans() }}</span></span>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('admin.cma.publishing.publish', $submission->uuid) }}" class="shrink-0">
                            @csrf
                            <button
                                type="submit"
                                onclick="return confirm('{{ __('Deploy this approved configuration live to all website visitors now?') }}')"
                                class="btn btn-primary haven-btn-press text-xs flex items-center gap-1.5 cursor-pointer"
                            >
                                <x-ere.icon name="send" />
                                <span>{{ __('Publish Live to Website') }}</span>
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- 3. Publishing History & Rollback Console -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- History Table (2 cols) -->
        <div class="lg:col-span-2 haven-table-wrap haven-reveal overflow-hidden">
            <div class="p-4 border-b border-[var(--line)] bg-[var(--surface-2)] flex flex-wrap items-center justify-between gap-2">
                <h3 class="font-display text-base font-normal text-[var(--ink)]">{{ __('Publishing Audit Trail') }}</h3>
                <span class="text-xs text-[var(--muted)]">{{ __('Historical releases and rejections') }}</span>
            </div>

            @if($history->isEmpty())
                <div class="p-6 text-center text-xs text-[var(--muted)]">
                    {{ __('No past releases recorded yet.') }}
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-[var(--surface-2)] text-[var(--muted)] border-b border-[var(--line)] font-semibold uppercase text-[10px]">
                            <tr>
                                <th class="p-3">#</th>
                                <th class="p-3">{{ __('Status') }}</th>
                                <th class="p-3">{{ __('Type / Target') }}</th>
                                <th class="p-3">{{ __('Maker') }}</th>
                                <th class="p-3">{{ __('Reviewer') }}</th>
                                <th class="p-3">{{ __('Timestamp') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--line)] text-[var(--ink)] bg-[var(--surface)]">
                            @foreach($history as $item)
                                <tr class="hover:bg-[var(--surface-2)]/60 transition-colors">
                                    <td class="p-3 font-mono text-[var(--muted)]">{{ $item->id }}</td>
                                    <td class="p-3">
                                        @if($item->status === 'published')
                                            <span class="haven-pill text-[10px]">
                                                {{ __('Published') }}
                                            </span>
                                        @elseif($item->status === 'rejected')
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300" title="{{ $item->review_notes }}">
                                                {{ __('Rejected') }}
                                            </span>
                                        @else
                                            <span class="haven-pill-neutral text-[10px]">
                                                {{ $item->status }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="p-3 font-semibold text-[var(--ink)]">
                                        {{ str_replace('_', ' ', $item->target_type) }}
                                    </td>
                                    <td class="p-3 text-[var(--muted)]">{{ $item->submitter?->name ?? '—' }}</td>
                                    <td class="p-3 text-[var(--muted)]">{{ $item->reviewer?->name ?? '—' }}</td>
                                    <td class="p-3 text-[var(--muted)] font-mono text-[10px] whitespace-nowrap">
                                        {{ $item->updated_at?->format('Y-m-d H:i') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-3 border-t border-[var(--line)] bg-[var(--surface-2)]">
                    {{ $history->links() }}
                </div>
            @endif
        </div>

        <!-- Rollback Console (1 col) -->
        <div class="haven-card p-6 haven-reveal">
            <div class="flex items-center gap-2 mb-3">
                <x-ere.icon name="rotate-ccw" class="text-[var(--accent)]" />
                <h3 class="font-display text-base font-normal text-[var(--ink)]">{{ __('Theme Version Rollback') }}</h3>
            </div>
            <p class="text-xs text-[var(--muted)] mb-4 leading-relaxed">
                {{ __('If an issue arises after publishing a theme, instantly restore any previously saved theme version. The selected version will become the live active theme.') }}
            </p>

            <form method="POST" action="{{ route('admin.cma.publishing.rollback') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
                        {{ __('Target Version Number:') }}
                    </label>
                    <input
                        type="number"
                        name="target_version"
                        min="1"
                        placeholder="e.g. 1"
                        required
                        class="haven-input w-full text-xs"
                    />
                    <p class="text-[10px] text-[var(--muted)] mt-1">
                        {{ __('Enter the integer version number you wish to revert to.') }}
                    </p>
                </div>

                <button
                    type="submit"
                    onclick="return confirm('{{ __('Revert active theme to this previous version?') }}')"
                    class="w-full py-2.5 px-4 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition cursor-pointer"
                >
                    <x-ere.icon name="rotate-ccw" />
                    <span>{{ __('Execute Theme Rollback') }}</span>
                </button>
            </form>
        </div>
    </div>
</x-ere.dashboard-shell>
