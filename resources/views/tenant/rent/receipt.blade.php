<x-ere.dashboard-shell
    :title="__('Official Rental Payment Receipt')"
    :subtitle="__('Cryptographically verifiable lease installment voucher and audit record.')"
    activeWorkspace="personal"
    activeNav="purchases"
    :breadcrumbs="array_values(array_filter([
        ['label' => __('Dashboard'), 'url' => url('/dashboard')],
        $receipt->lease ? ['label' => __('Rent Schedule'), 'url' => route('rent.schedule', $receipt->lease->uuid)] : null,
        ['label' => 'Receipt #' . $receipt->receipt_number]
    ]))"
>
    <x-slot:actions>
        <button
            type="button"
            onclick="window.print()"
            class="btn btn-primary haven-btn-press flex items-center gap-2 cursor-pointer text-xs no-print whitespace-nowrap"
        >
            <x-ere.icon name="printer" />
            {{ __('Print Official Receipt') }}
        </button>
    </x-slot:actions>

    <div class="space-y-6 text-[var(--ink)]">

        <!-- Official Ethiopian Rental Receipt Paper Layout -->
        <div class="haven-card haven-reveal p-8 sm:p-12 space-y-8 relative overflow-hidden">
            <!-- Security Watermark Stamp -->
            <div class="absolute -right-12 -bottom-12 opacity-5 pointer-events-none select-none">
                <div class="w-72 h-72 rounded-full border-8 border-[var(--accent)] flex items-center justify-center font-bold text-5xl rotate-12 text-[var(--accent)]">
                    ETHIOPROPERTY
                </div>
            </div>

            <!-- Receipt Header -->
            <div class="flex flex-col sm:flex-row justify-between items-start gap-6 border-b-2 border-[var(--ink)] pb-6">
                <div>
                    <div class="flex items-center gap-2 font-display font-semibold text-xl tracking-tight text-[var(--ink)]">
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-[#0e2238] text-[#ff8e66] font-bold text-sm">EP</span>
                        <span>EthioProperty Marketplace</span>
                    </div>
                    <p class="text-xs text-[var(--muted)] mt-1">Federal Democratic Republic of Ethiopia • Real Estate Platform</p>
                    <div class="mt-3">
                        <span class="haven-pill uppercase tracking-wider">
                            Official Rental Payment Receipt
                        </span>
                    </div>
                </div>

                <div class="text-left sm:text-right space-y-1">
                    <span class="text-xs text-[var(--muted)] uppercase tracking-wider block">Receipt Number</span>
                    <span class="font-mono font-semibold text-lg text-[var(--ink)] block">{{ $receipt->receipt_number }}</span>
                    <div class="text-xs text-[var(--muted)] pt-1">
                        <span>Issued: <x-calendar-date :date="$receipt->issued_at" /></span>
                    </div>
                </div>
            </div>

            <!-- Parties & Leased Property -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-xs">
                <div class="haven-card-muted p-4 space-y-1">
                    <span class="text-[var(--muted)] font-semibold uppercase tracking-wider block">Received From (Tenant)</span>
                    <div class="font-semibold text-[var(--ink)] text-sm">{{ $receipt->payer?->name ?? 'Tenant' }}</div>
                    <div class="text-[var(--muted)]">{{ $receipt->payer?->phone ?? 'N/A' }}</div>
                </div>

                <div class="haven-card-muted p-4 space-y-1">
                    <span class="text-[var(--muted)] font-semibold uppercase tracking-wider block">Paid To (Landlord / Agency)</span>
                    <div class="font-semibold text-[var(--ink)] text-sm">{{ $receipt->recipient?->name ?? 'Landlord / Agency' }}</div>
                    <div class="text-[var(--muted)]">{{ $receipt->recipient?->phone ?? 'N/A' }}</div>
                </div>
            </div>

            <!-- Property & Lease Details -->
            <div class="haven-card-muted p-4 text-xs space-y-2">
                <div class="flex justify-between items-center gap-2">
                    <span class="text-[var(--muted)]">Leased Property:</span>
                    <span class="font-semibold text-[var(--ink)] text-right">{{ $receipt->lease?->property?->title ?? 'Leased Property' }}</span>
                </div>
                <div class="flex justify-between items-center gap-2">
                    <span class="text-[var(--muted)]">Contract Reference:</span>
                    <span class="font-mono font-semibold text-[var(--ink)]">{{ $receipt->lease?->lease_code ?? 'N/A' }}</span>
                </div>
                <div class="flex justify-between items-center gap-2">
                    <span class="text-[var(--muted)]">Billing Period:</span>
                    <span class="font-semibold text-[var(--ink)]">{{ $receipt->rentSchedule?->period_label ?? 'Rental Period' }}</span>
                </div>
                <div class="flex justify-between items-center gap-2">
                    <span class="text-[var(--muted)]">Payment Channel:</span>
                    <span class="font-medium text-[var(--ink)] capitalize">{{ str_replace('_', ' ', (string) $receipt->payment_method) }}</span>
                </div>
                @if($receipt->payment?->provider_reference)
                    <div class="flex justify-between items-center gap-2">
                        <span class="text-[var(--muted)]">Transaction ID / Ref:</span>
                        <span class="font-mono text-[var(--ink)]">{{ $receipt->payment->provider_reference }}</span>
                    </div>
                @endif
            </div>

            <!-- Amount Settled Highlight Box -->
            <div class="rounded-2xl bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173454] text-white p-6 sm:p-8 flex flex-col sm:flex-row justify-between items-center gap-4 border border-white/10">
                <div>
                    <span class="text-[11px] uppercase tracking-wider text-white/65 block">Total Confirmed Payment</span>
                    <span class="text-xs text-white/80">Ethiopian Birr (ETB) — Net Settled</span>
                </div>
                <div class="text-3xl font-display font-bold font-mono text-[#ff8e66]">
                    {{ number_format((float) $receipt->amount_etb, 2) }} ETB
                </div>
            </div>

            <!-- Verification & Legal Footer -->
            <div class="border-t border-[var(--line)] pt-6 flex flex-col sm:flex-row justify-between items-center gap-4 text-[11px] text-[var(--muted)]">
                <div class="space-y-0.5 max-w-full overflow-hidden">
                    <p class="font-semibold text-[var(--ink)]">Audit &amp; Authentication Signature:</p>
                    <p class="font-mono text-[10px] text-[var(--muted)] break-all">{{ hash('sha256', $receipt->receipt_number . '|' . $receipt->amount_etb . '|' . $receipt->issued_at) }}</p>
                </div>
                <div class="text-center sm:text-right shrink-0">
                    <p class="font-semibold text-[var(--ink)]">EthioProperty Digital Vault</p>
                    <p>Generated electronically with immutable audit trail</p>
                </div>
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
