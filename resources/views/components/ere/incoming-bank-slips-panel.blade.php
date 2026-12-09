@props([
    'slips',
    'canReview' => false,
    'canPreviewFile' => false,
    'statusFilter' => 'submitted',
    'search' => '',
])

@php
    use App\Domains\Payment\Enums\BankTransferVerificationStatus;
@endphp

<div class="space-y-4">
    @forelse ($slips as $slip)
        @php
            $payment = $slip->payment;
            $status = $slip->verification_status instanceof BankTransferVerificationStatus
                ? $slip->verification_status
                : BankTransferVerificationStatus::tryFrom((string) $slip->verification_status);

            $isPending = in_array($status, [
                BankTransferVerificationStatus::Submitted,
                BankTransferVerificationStatus::UnderReview,
                BankTransferVerificationStatus::RequiresInformation,
            ], true);
            $isVerified = $status === BankTransferVerificationStatus::Verified;
            $isRejected = $status === BankTransferVerificationStatus::Rejected;

            $badgeClasses = match (true) {
                $isVerified => 'bg-[var(--accent-soft)] text-[var(--accent)] border-[var(--accent)]/25',
                $isRejected => 'bg-rose-500/10 text-rose-600 dark:text-rose-300 border-rose-500/25',
                default => 'bg-amber-500/10 text-amber-700 dark:text-amber-300 border-amber-500/25',
            };

            $fileExt = strtolower(pathinfo((string) $slip->proof_file_path, PATHINFO_EXTENSION));
            $isPdf = $fileExt === 'pdf';
            $hasFile = ! empty($slip->proof_file_path);

            $expectedAmount = (float) ($payment?->total_amount_etb ?? 0);
            $depositedAmount = (float) ($slip->deposited_amount_etb ?? 0);
            $amountsMatch = abs($expectedAmount - $depositedAmount) < 0.01;
        @endphp

        <article
            x-data="{ showPreview: false, showReject: false }"
            class="haven-card haven-reveal p-5 sm:p-6 transition hover:border-[var(--line-strong)]"
        >
            <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-5">
                {{-- Left Column: Slip & Payment Context --}}
                <div class="min-w-0 flex-1 space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $badgeClasses }}">
                            {{ $status?->label() ?? ucfirst((string) $slip->verification_status) }}
                        </span>

                        @if ($payment?->reference_code)
                            <span class="font-mono text-xs font-semibold px-2.5 py-1 rounded-full bg-[var(--surface-2)] border border-[var(--line)] text-[var(--ink)]">
                                {{ $payment->reference_code }}
                            </span>
                        @endif

                        <span class="font-mono text-xs font-semibold px-2.5 py-1 rounded-full bg-[var(--surface-2)] border border-[var(--line)] text-[var(--ink)]">
                            {{ __('Slip Ref:') }} {{ $slip->transfer_reference }}
                        </span>

                        <span class="text-xs text-[var(--muted)]">
                            {{ $slip->created_at?->diffForHumans() }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 text-xs">
                        <div class="rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] p-3">
                            <div class="text-[11px] text-[var(--muted)] font-medium">{{ __('Payer & Contact') }}</div>
                            <div class="font-semibold text-[var(--ink)] mt-0.5 truncate">
                                {{ $payment?->customer?->name ?? __('Customer') }}
                            </div>
                            <div class="text-[11px] text-[var(--muted)] truncate">
                                {{ $payment?->customer?->email ?? '—' }}
                            </div>
                        </div>

                        <div class="rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] p-3">
                            <div class="text-[11px] text-[var(--muted)] font-medium">{{ __('Bank & Account Used') }}</div>
                            <div class="font-semibold text-[var(--ink)] mt-0.5 truncate">{{ $slip->bank_name }}</div>
                            <div class="text-[11px] text-[var(--muted)] font-mono truncate">
                                {{ $slip->account_number ?: ($slip->account_holder_name ?: '—') }}
                            </div>
                        </div>

                        <div class="rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] p-3">
                            <div class="text-[11px] text-[var(--muted)] font-medium">{{ __('Deposited vs Expected') }}</div>
                            <div class="font-semibold text-[var(--ink)] tabular-nums mt-0.5">
                                ETB {{ number_format($depositedAmount, 2) }}
                            </div>
                            <div class="text-[11px] {{ $amountsMatch ? 'text-[var(--accent)] font-semibold' : 'text-amber-600 dark:text-amber-300 font-semibold' }}">
                                {{ $amountsMatch
                                    ? __('Matches invoice amount')
                                    : __('Expected: ETB :amt', ['amt' => number_format($expectedAmount, 2)]) }}
                            </div>
                        </div>

                        <div class="rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] p-3">
                            <div class="text-[11px] text-[var(--muted)] font-medium">{{ __('Linked Property / Subject') }}</div>
                            <div class="font-semibold text-[var(--ink)] mt-0.5 truncate">
                                {{ $payment?->property?->title_en ?? $payment?->property?->property_code ?? class_basename((string) ($payment?->payable_type ?? 'Transaction')) }}
                            </div>
                            <div class="text-[11px] text-[var(--muted)]">
                                {{ $payment?->payment_type?->label() ?? ucfirst((string) ($payment?->payment_type ?? '')) }}
                                @if ($payment?->payable_id)
                                    #{{ $payment->payable_id }}
                                @endif
                            </div>
                        </div>
                    </div>

                    @if ($slip->notes)
                        <div class="rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] px-3.5 py-2.5 text-xs text-[var(--ink)]">
                            <span class="font-semibold">{{ __('Customer Note:') }}</span> {{ $slip->notes }}
                        </div>
                    @endif

                    @if ($isRejected && $slip->rejection_reason)
                        <div class="rounded-2xl bg-rose-500/10 border border-rose-500/25 px-3.5 py-2.5 text-xs text-rose-700 dark:text-rose-300">
                            <span class="font-semibold">{{ __('Rejection Reason:') }}</span> {{ $slip->rejection_reason }}
                        </div>
                    @endif

                    @if ($isVerified && $slip->verifiedBy)
                        <div class="text-[11px] text-[var(--muted)]">
                            {{ __('Verified by :officer on :date', [
                                'officer' => $slip->verifiedBy->name,
                                'date' => $slip->verified_at?->format('M d, Y H:i') ?? '—',
                            ]) }}
                        </div>
                    @endif
                </div>

                {{-- Right Column: Document Inspection & Finance Decision Actions --}}
                <div class="flex flex-col sm:flex-row lg:flex-col items-stretch sm:items-center lg:items-end gap-2.5 shrink-0 lg:min-w-[230px]">
                    @if ($canPreviewFile && $hasFile)
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                @click="showPreview = !showPreview"
                                class="btn ghost small"
                            >
                                <span x-text="showPreview ? '{{ __('Hide Slip Preview') }}' : '{{ __('Inspect Deposit Slip') }}'"></span>
                            </button>
                            <a
                                href="{{ route('admin.payments.slips.file', ['uuid' => $slip->uuid, 'download' => 1]) }}"
                                class="btn ghost small"
                            >
                                {{ __('Download') }}
                            </a>
                        </div>
                    @endif

                    @if ($payment && $canReview)
                        <a
                            href="{{ route('payments.show', $payment->uuid) }}"
                            class="text-[11px] font-semibold text-[var(--accent)] hover:underline"
                        >
                            {{ __('Open Payment Record') }}
                        </a>
                    @endif

                    @if ($canReview && $isPending)
                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <form action="{{ route('admin.payments.slips.review', $slip->uuid) }}" method="POST">
                                @csrf
                                <input type="hidden" name="decision" value="verify">
                                <input type="hidden" name="redirect_status" value="{{ $statusFilter }}">
                                <input type="hidden" name="redirect_q" value="{{ $search }}">
                                <button
                                    type="submit"
                                    onclick="return confirm('{{ __('Verify this deposit slip, settle the payment, and post funds to the escrow ledger?') }}')"
                                    class="btn btn-primary small"
                                >
                                    {{ __('Verify & Settle Escrow') }}
                                </button>
                            </form>

                            <button
                                type="button"
                                @click="showReject = !showReject"
                                class="rounded-full border border-rose-500/30 bg-rose-500/10 hover:bg-rose-500/20 text-rose-700 dark:text-rose-300 px-4 py-2 text-xs font-semibold transition cursor-pointer"
                            >
                                {{ __('Reject Slip') }}
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Expandable Private Slip Document Preview --}}
            @if ($canPreviewFile && $hasFile)
                <div x-show="showPreview" x-cloak class="mt-4 pt-4 border-t border-[var(--line)] space-y-3 haven-fade">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="font-semibold text-[var(--ink)]">{{ __('Uploaded Deposit Receipt Preview') }}</span>
                        <a href="{{ route('admin.payments.slips.file', $slip->uuid) }}" target="_blank" rel="noopener" class="text-[var(--accent)] font-semibold hover:underline">
                            {{ __('Open Full Size in New Tab') }}
                        </a>
                    </div>
                    <div class="rounded-2xl border border-[var(--line)] bg-[var(--surface-2)] overflow-hidden p-3">
                        @if ($isPdf)
                            <iframe
                                src="{{ route('admin.payments.slips.file', $slip->uuid) }}"
                                class="w-full h-[460px] rounded-xl bg-white border border-[var(--line)]"
                                title="{{ __('Deposit Slip PDF Preview') }}"
                            ></iframe>
                        @else
                            <img
                                src="{{ route('admin.payments.slips.file', $slip->uuid) }}"
                                alt="{{ __('Deposit slip for :ref', ['ref' => $slip->transfer_reference]) }}"
                                class="max-h-[480px] mx-auto rounded-xl border border-[var(--line)] object-contain bg-white"
                                loading="lazy"
                            >
                        @endif
                    </div>
                </div>
            @endif

            {{-- Expandable Reject Form --}}
            @if ($canReview && $isPending)
                <form
                    x-show="showReject"
                    x-cloak
                    action="{{ route('admin.payments.slips.review', $slip->uuid) }}"
                    method="POST"
                    class="mt-4 pt-4 border-t border-rose-500/25 bg-rose-500/10 rounded-2xl p-4 space-y-3 haven-fade"
                >
                    @csrf
                    <input type="hidden" name="decision" value="reject">
                    <input type="hidden" name="redirect_status" value="{{ $statusFilter }}">
                    <input type="hidden" name="redirect_q" value="{{ $search }}">
                    <div>
                        <label class="block text-xs font-semibold text-rose-700 dark:text-rose-300 mb-1">
                            {{ __('Rejection Reason (shown to customer so they can resubmit)') }}
                        </label>
                        <textarea
                            name="reason"
                            rows="2"
                            required
                            placeholder="{{ __('e.g. Deposit amount does not match invoice total, transfer reference unreadable, or wrong receiving bank account.') }}"
                            class="haven-textarea"
                        ></textarea>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="submit"
                            class="rounded-full bg-rose-700 hover:bg-rose-800 text-white px-4 py-2 text-xs font-semibold transition cursor-pointer"
                        >
                            {{ __('Confirm Rejection') }}
                        </button>
                        <button
                            type="button"
                            @click="showReject = false"
                            class="btn ghost small"
                        >
                            {{ __('Cancel') }}
                        </button>
                    </div>
                </form>
            @endif
        </article>
    @empty
        <div class="haven-card p-10 text-center space-y-2">
            <div class="text-sm font-semibold text-[var(--ink)]">
                {{ __('No bank deposit slips match this view') }}
            </div>
            <p class="text-xs text-[var(--muted)]">
                {{ $search !== ''
                    ? __('Try clearing your search query or switching to All Slips.')
                    : __('Submitted customer bank transfer slips awaiting verification will appear here automatically.') }}
            </p>
        </div>
    @endforelse
</div>
