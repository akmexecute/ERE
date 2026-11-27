<x-ere.dashboard-shell
    :title="__('Publishing & 4-Eyes Approval Queue')"
    :subtitle="__('Review, verify, and release draft theme and content updates live to the Ethiopian Real Estate marketplace.')"
    activeNav="admin_cma"
>
    <!-- CMA Navigation Tabs -->
    <div class="flex flex-wrap items-center gap-2 border-b border-[#e7e7ea] pb-3.5 mb-6 text-xs font-semibold">
        <a href="{{ route('admin.cma.index') }}" class="px-4 py-2 rounded-full bg-white text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7] border border-[#e7e7ea] transition whitespace-nowrap">
            📊 {{ __('CMA Overview') }}
        </a>
        <a href="{{ route('admin.cma.pages.index') }}" class="px-4 py-2 rounded-full bg-white text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7] border border-[#e7e7ea] transition whitespace-nowrap">
            📄 {{ __('Pages & Sections') }}
        </a>
        <a href="{{ route('admin.cma.theme.index') }}" class="px-4 py-2 rounded-full bg-white text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7] border border-[#e7e7ea] transition whitespace-nowrap">
            🎨 {{ __('Visual Theme & Tokens') }}
        </a>
        <a href="{{ route('admin.cma.media.index') }}" class="px-4 py-2 rounded-full bg-white text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7] border border-[#e7e7ea] transition whitespace-nowrap">
            🖼️ {{ __('Media Library') }}
        </a>
        <a href="{{ route('admin.cma.navigation.index') }}" class="px-4 py-2 rounded-full bg-white text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7] border border-[#e7e7ea] transition whitespace-nowrap">
            🧭 {{ __('Navigation & Footers') }}
        </a>
        <a href="{{ route('admin.cma.publishing.index') }}" class="px-4 py-2 rounded-full bg-[#1d1d1f] text-white transition whitespace-nowrap">
            🚀 {{ __('Publishing & Approvals') }}
            @if($pendingSubmissions->count() > 0)
                <span class="ml-1.5 px-2 py-0.5 rounded-full bg-amber-500 text-white text-[10px]">
                    {{ $pendingSubmissions->count() }}
                </span>
            @endif
        </a>
    </div>

    <!-- Status Alerts -->
    @if(session('status'))
        <div class="mb-6 p-4 rounded-2xl bg-[#dce8e2] border border-[#315c50]/20 text-[#1d1d1f] text-sm flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex h-2 w-2 rounded-full bg-[#315c50] shrink-0"></span>
                <span>{{ session('status') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-[#315c50] hover:text-[#1d1d1f] font-semibold">&times;</button>
        </div>
    @endif

    @if($errors->any())
        <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
            <div class="font-semibold mb-1 flex items-center gap-2">
                <span>⚠️</span>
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
    <div class="mb-8 p-5 rounded-2xl bg-[#ece8df] border border-[#e7e7ea] text-[#1d1d1f]">
        <div class="flex items-start gap-3">
            <div class="w-8 h-8 rounded-full bg-[#1d1d1f] text-[#dce8e2] flex items-center justify-center font-semibold text-sm shrink-0">
                ⚖️
            </div>
            <div class="flex-1 min-w-0">
                <h4 class="text-sm font-semibold text-[#1d1d1f]">{{ __('4-Eyes Principle / Maker-Checker Policy Active') }}</h4>
                <p class="text-xs text-[#6e6e73] mt-1 leading-relaxed">
                    {{ __('To prevent unintended visual degradation or unauthorized alterations to public marketplace pages, changes submitted by an administrator cannot be approved by the same administrator. A distinct authorized reviewer must verify and approve the submission before it can be deployed to live visitors.') }}
                </p>
            </div>
        </div>
    </div>

    <!-- 1. Pending Approvals Queue -->
    <div class="mb-8 ere-panel overflow-hidden">
        <div class="p-4 border-b border-[#e7e7ea] bg-[#f5f5f7] flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
                <h3 class="text-sm font-semibold text-[#1d1d1f]">{{ __('Pending Review & Approvals') }}</h3>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800">
                    {{ $pendingSubmissions->count() }}
                </span>
            </div>
            <span class="text-xs text-[#6e6e73]">{{ __('Awaiting review by an authorized peer administrator') }}</span>
        </div>

        @if($pendingSubmissions->isEmpty())
            <div class="p-8 text-center">
                <div class="w-12 h-12 mx-auto rounded-full bg-[#f5f5f7] border border-[#e7e7ea] text-[#6e6e73] flex items-center justify-center text-xl mb-3">
                    ✨
                </div>
                <h4 class="text-sm font-semibold text-[#1d1d1f]">{{ __('Queue Clear') }}</h4>
                <p class="text-xs text-[#6e6e73] mt-1">{{ __('No pending submissions require review right now.') }}</p>
            </div>
        @else
            <div class="divide-y divide-[#e7e7ea]">
                @foreach($pendingSubmissions as $submission)
                    @php
                        $isSelfSubmitted = auth()->check() && (int) auth()->id() === (int) $submission->submitted_by_user_id;
                    @endphp
                    <div x-data="{ rejectOpen: false, detailsOpen: false }" class="p-5 hover:bg-[#f5f5f7]/60 transition">
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 text-[10px] font-semibold uppercase rounded-full bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea]">
                                        {{ str_replace('_', ' ', $submission->target_type) }}
                                    </span>
                                    <span class="text-xs font-semibold text-[#1d1d1f]">
                                        {{ $submission->submission_notes ?: __('Publish submission #:id', ['id' => $submission->id]) }}
                                    </span>
                                    <span class="text-[10px] text-[#6e6e73] font-mono">
                                        UUID: {{ Str::limit($submission->uuid, 8) }}
                                    </span>
                                </div>
                                <div class="text-xs text-[#6e6e73] flex flex-wrap items-center gap-3">
                                    <span>👤 {{ __('Submitted by:') }} <strong class="text-[#1d1d1f]">{{ $submission->submitter?->name ?? __('System') }}</strong> ({{ $submission->submitter?->email }})</span>
                                    <span>🕒 {{ $submission->submitted_at?->diffForHumans() ?? __('Just now') }}</span>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <button
                                    type="button"
                                    @click="detailsOpen = !detailsOpen"
                                    class="px-3.5 py-1.5 rounded-full bg-white hover:bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea] text-xs font-semibold transition"
                                >
                                    <span x-text="detailsOpen ? '{{ __('Hide Details') }}' : '{{ __('Inspect Payload') }}'"></span>
                                </button>

                                @if($isSelfSubmitted)
                                    <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-[#ece8df] text-[#1d1d1f] border border-[#e7e7ea] text-xs font-medium" title="{{ __('4-eyes policy: You cannot approve your own submission.') }}">
                                        <span>🔒</span>
                                        <span>{{ __('Awaiting Peer Review') }}</span>
                                    </span>
                                @else
                                    <form method="POST" action="{{ route('admin.cma.publishing.approve', $submission->uuid) }}" class="inline">
                                        @csrf
                                        <button
                                            type="submit"
                                            onclick="return confirm('{{ __('Approve this submission for live publishing?') }}')"
                                            class="px-4 py-1.5 rounded-full bg-[#315c50] hover:bg-[#1d1d1f] text-white text-xs font-semibold transition"
                                        >
                                            ✓ {{ __('Approve') }}
                                        </button>
                                    </form>

                                    <button
                                        type="button"
                                        @click="rejectOpen = !rejectOpen"
                                        class="px-3.5 py-1.5 rounded-full bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold transition"
                                    >
                                        ✕ {{ __('Reject') }}
                                    </button>
                                @endif
                            </div>
                        </div>

                        <!-- Rejection Reason Form (Collapsible) -->
                        <div x-show="rejectOpen" x-cloak class="mt-4 p-4 rounded-2xl bg-rose-50/70 border border-rose-200">
                            <form method="POST" action="{{ route('admin.cma.publishing.reject', $submission->uuid) }}">
                                @csrf
                                <label class="block text-xs font-semibold text-rose-900 mb-1.5">
                                    {{ __('Reason for Rejection (Required):') }}
                                </label>
                                <textarea
                                    name="reason"
                                    rows="2"
                                    required
                                    placeholder="{{ __('Explain why this submission was rejected so the maker can adjust...') }}"
                                    class="ere-input w-full text-xs bg-white border-rose-300"
                                ></textarea>
                                <div class="mt-2.5 flex items-center justify-end gap-2">
                                    <button type="button" @click="rejectOpen = false" class="px-3 py-1.5 rounded-full bg-white text-xs text-[#6e6e73] hover:text-[#1d1d1f] border border-[#e7e7ea]">
                                        {{ __('Cancel') }}
                                    </button>
                                    <button type="submit" class="px-4 py-1.5 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">
                                        {{ __('Confirm Rejection') }}
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Payload Details (Collapsible) -->
                        <div x-show="detailsOpen" x-cloak class="mt-3 p-4 rounded-2xl bg-[#1d1d1f] text-[#dce8e2] font-mono text-[11px] overflow-x-auto max-h-60">
                            <pre>{{ json_encode($submission->payload_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- 2. Approved Submissions Ready for Live Publishing -->
    <div class="mb-8 ere-panel overflow-hidden">
        <div class="p-4 border-b border-[#e7e7ea] bg-[#dce8e2]/60 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#315c50]"></span>
                <h3 class="text-sm font-semibold text-[#1d1d1f]">{{ __('Approved & Ready for Live Release') }}</h3>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#dce8e2] text-[#315c50] border border-[#315c50]/20">
                    {{ $approvedSubmissions->count() }}
                </span>
            </div>
            <span class="text-xs text-[#6e6e73]">{{ __('Verified by peer reviewer — ready to deploy') }}</span>
        </div>

        @if($approvedSubmissions->isEmpty())
            <div class="p-6 text-center text-xs text-[#6e6e73]">
                {{ __('No approved submissions currently pending release.') }}
            </div>
        @else
            <div class="divide-y divide-[#e7e7ea]">
                @foreach($approvedSubmissions as $submission)
                    <div class="p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="space-y-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 text-[10px] font-semibold uppercase rounded-full bg-[#dce8e2] text-[#315c50] border border-[#315c50]/20">
                                    {{ __('Approved') }}
                                </span>
                                <span class="text-xs font-semibold text-[#1d1d1f]">
                                    {{ $submission->submission_notes ?: __('Publish submission #:id', ['id' => $submission->id]) }}
                                </span>
                            </div>
                            <div class="text-xs text-[#6e6e73] flex flex-wrap items-center gap-3">
                                <span>👤 {{ __('Maker:') }} <strong class="text-[#1d1d1f]">{{ $submission->submitter?->name }}</strong></span>
                                <span>⚖️ {{ __('Approver:') }} <strong class="text-[#315c50]">{{ $submission->reviewer?->name }}</strong></span>
                                <span>🕒 {{ $submission->reviewed_at?->diffForHumans() }}</span>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('admin.cma.publishing.publish', $submission->uuid) }}" class="shrink-0">
                            @csrf
                            <button
                                type="submit"
                                onclick="return confirm('{{ __('Deploy this approved configuration live to all website visitors now?') }}')"
                                class="px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition flex items-center gap-1.5"
                            >
                                <span>🚀</span>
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
        <div class="lg:col-span-2 ere-panel ere-table-shell overflow-hidden">
            <div class="p-4 border-b border-[#e7e7ea] bg-[#f5f5f7] flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-semibold text-[#1d1d1f]">{{ __('Publishing Audit Trail') }}</h3>
                <span class="text-xs text-[#6e6e73]">{{ __('Historical releases and rejections') }}</span>
            </div>

            @if($history->isEmpty())
                <div class="p-6 text-center text-xs text-[#6e6e73]">
                    {{ __('No past releases recorded yet.') }}
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-[#f5f5f7] text-[#6e6e73] border-b border-[#e7e7ea] font-semibold uppercase text-[10px]">
                            <tr>
                                <th class="p-3">#</th>
                                <th class="p-3">{{ __('Status') }}</th>
                                <th class="p-3">{{ __('Type / Target') }}</th>
                                <th class="p-3">{{ __('Maker') }}</th>
                                <th class="p-3">{{ __('Reviewer') }}</th>
                                <th class="p-3">{{ __('Timestamp') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e7e7ea] text-[#1d1d1f]">
                            @foreach($history as $item)
                                <tr class="hover:bg-[#f5f5f7]/60">
                                    <td class="p-3 font-mono text-[#6e6e73]">{{ $item->id }}</td>
                                    <td class="p-3">
                                        @if($item->status === 'published')
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#dce8e2] text-[#315c50] border border-[#315c50]/20">
                                                {{ __('Published') }}
                                            </span>
                                        @elseif($item->status === 'rejected')
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 text-rose-800" title="{{ $item->review_notes }}">
                                                {{ __('Rejected') }}
                                            </span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#f5f5f7] text-[#6e6e73] border border-[#e7e7ea]">
                                                {{ $item->status }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="p-3 font-semibold text-[#1d1d1f]">
                                        {{ str_replace('_', ' ', $item->target_type) }}
                                    </td>
                                    <td class="p-3 text-[#6e6e73]">{{ $item->submitter?->name ?? '—' }}</td>
                                    <td class="p-3 text-[#6e6e73]">{{ $item->reviewer?->name ?? '—' }}</td>
                                    <td class="p-3 text-[#6e6e73] font-mono text-[10px] whitespace-nowrap">
                                        {{ $item->updated_at?->format('Y-m-d H:i') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-3 border-t border-[#e7e7ea] bg-[#f5f5f7]">
                    {{ $history->links() }}
                </div>
            @endif
        </div>

        <!-- Rollback Console (1 col) -->
        <div class="ere-panel p-6">
            <div class="flex items-center gap-2 mb-3">
                <span class="text-xl">⏪</span>
                <h3 class="text-sm font-semibold text-[#1d1d1f]">{{ __('Theme Version Rollback') }}</h3>
            </div>
            <p class="text-xs text-[#6e6e73] mb-4 leading-relaxed">
                {{ __('If an issue arises after publishing a theme, instantly restore any previously saved theme version. The selected version will become the live active theme.') }}
            </p>

            <form method="POST" action="{{ route('admin.cma.publishing.rollback') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">
                        {{ __('Target Version Number:') }}
                    </label>
                    <input
                        type="number"
                        name="target_version"
                        min="1"
                        placeholder="e.g. 1"
                        required
                        class="ere-input w-full text-xs"
                    />
                    <p class="text-[10px] text-[#6e6e73] mt-1">
                        {{ __('Enter the integer version number you wish to revert to.') }}
                    </p>
                </div>

                <button
                    type="submit"
                    onclick="return confirm('{{ __('Revert active theme to this previous version?') }}')"
                    class="w-full py-2.5 px-4 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold transition"
                >
                    ⏪ {{ __('Execute Theme Rollback') }}
                </button>
            </form>
        </div>
    </div>
</x-ere.dashboard-shell>
