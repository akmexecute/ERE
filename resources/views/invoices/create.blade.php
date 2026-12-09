@php
    $prefillJson = $prefillTransactions ?? [];
@endphp

<x-ere.dashboard-shell
    :title="__('Issue Official ETB Tax Invoice')"
    :subtitle="__('Generate an itemized invoice from a real platform booking, rent schedule, or offer, with live Ethiopian tax resolution.')"
    activeWorkspace="admin"
    activeNav="invoices"
    :breadcrumbs="[
        ['label' => __('Invoicing & Tax Engine'), 'url' => route('invoices.index')],
        ['label' => __('Issue Invoice')]
    ]"
>
    <div
        class="w-full space-y-6"
        x-data="{
            prefills: @js($prefillJson),
            selectedPrefill: '',
            customerId: '{{ old('customer_user_id', $customers->first()?->id) }}',
            serviceType: '{{ old('service_type', 'rent') }}',
            referenceType: '{{ old('reference_type', '') }}',
            referenceId: '{{ old('reference_id', '') }}',
            items: @js(old('items', [['description' => '', 'quantity' => 1, 'unit_price' => '']])),
            applyPrefill() {
                const match = this.prefills.find((p) => p.key === this.selectedPrefill);
                if (!match) {
                    this.referenceType = '';
                    this.referenceId = '';
                    return;
                }
                this.customerId = String(match.customer_user_id);
                this.serviceType = match.service_type;
                this.referenceType = match.reference_type;
                this.referenceId = String(match.reference_id);
                this.items = [{
                    description: match.description,
                    quantity: 1,
                    unit_price: match.unit_price_etb
                }];
            },
            addItem() {
                this.items.push({ description: '', quantity: 1, unit_price: '' });
            },
            removeItem(index) {
                if (this.items.length > 1) {
                    this.items.splice(index, 1);
                }
            },
            calculateSubtotal() {
                return this.items.reduce((sum, item) => sum + ((parseFloat(item.quantity) || 0) * (parseFloat(item.unit_price) || 0)), 0);
            }
        }"
    >
        @if ($errors->any())
            <div class="p-4 haven-card-muted bg-rose-500/10 border-rose-500/25 text-rose-700 dark:text-rose-300 text-xs space-y-1 haven-fade">
                <div class="font-bold">Please correct the following:</div>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('invoices.store') }}" class="haven-card haven-reveal p-6 sm:p-8 space-y-7">
            @csrf
            <input type="hidden" name="reference_type" x-model="referenceType">
            <input type="hidden" name="reference_id" x-model="referenceId">

            {{-- Live Platform Transaction Pre-Fill Selector --}}
            @if(!empty($prefillTransactions))
                <div class="rounded-2xl border border-[var(--accent)]/25 bg-[var(--accent-soft)]/50 p-4 space-y-2">
                    <label class="block text-xs font-semibold text-[var(--accent)]">
                        {{ __('Pre-fill From Live Platform Transaction (Optional)') }}
                    </label>
                    <select
                        x-model="selectedPrefill"
                        @change="applyPrefill()"
                        class="haven-select text-xs bg-[var(--surface)]"
                    >
                        <option value="">{{ __('-- Enter manual invoice items or pick a live Booking / Rent Schedule / Offer --') }}</option>
                        @foreach($prefillTransactions as $tx)
                            <option value="{{ $tx['key'] }}">{{ $tx['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <!-- Entity & Scope Selection -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Issuing Company <span class="text-rose-500">*</span></label>
                    <select name="company_id" required class="haven-select max-w-full min-w-0 truncate text-xs">
                        @foreach($companies as $company)
                            <option value="{{ $company->id }}">{{ $company->legal_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Billed Customer <span class="text-rose-500">*</span></label>
                    <select name="customer_user_id" x-model="customerId" required class="haven-select max-w-full min-w-0 truncate text-xs">
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->name }} ({{ $customer->phone }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Service Type <span class="text-rose-500">*</span></label>
                    <select name="service_type" x-model="serviceType" required class="haven-select max-w-full min-w-0 truncate text-xs">
                        <option value="rent">Rent / Long-term Lease</option>
                        <option value="lease">Sales / Commercial Agreement</option>
                        <option value="maintenance">Maintenance &amp; Repairs</option>
                        <option value="commission">Agency Commission</option>
                        <option value="short_stay">Short-Stay Accommodation</option>
                        <option value="other">General Professional Service</option>
                    </select>
                </div>
            </div>

            <!-- Dates & Location Scope -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 pt-4 border-t border-[var(--line)]">
                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Issue Date</label>
                    <input type="date" name="issue_date" value="{{ old('issue_date', date('Y-m-d')) }}" class="haven-input text-xs">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Payment Due Date</label>
                    <input type="date" name="due_date" value="{{ old('due_date', date('Y-m-d', strtotime('+30 days'))) }}" class="haven-input text-xs">
                </div>

                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Tax Location Scope (Optional)</label>
                    <select name="location_id" class="haven-select max-w-full min-w-0 truncate text-xs">
                        <option value="">National Fallback (Addis Ababa / Federal)</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}">{{ $loc->name_en }} ({{ ucfirst($loc->type) }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Dynamic Line Items Section -->
            <div class="space-y-4 pt-4 border-t border-[var(--line)]">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-xs font-semibold text-[var(--muted)]">Itemized Services</h3>
                    <button type="button" @click="addItem()" class="px-3.5 py-1.5 rounded-full bg-[var(--accent-soft)] text-[var(--accent)] hover:bg-[var(--accent)] hover:text-white text-xs font-semibold transition cursor-pointer haven-btn-press">
                        + Add Line Item
                    </button>
                </div>

                <div class="space-y-3">
                    <template x-for="(item, index) in items" :key="index">
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center p-4 haven-card-muted">
                            <div class="sm:col-span-6">
                                <label class="block text-[11px] font-semibold text-[var(--muted)] mb-1">Description</label>
                                <input type="text" :name="'items[' + index + '][description]'" x-model="item.description" required placeholder="e.g. Monthly lease installment or property service fee" class="haven-input text-xs bg-[var(--surface)]">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-semibold text-[var(--muted)] mb-1">Qty</label>
                                <input type="number" step="0.01" min="0.01" :name="'items[' + index + '][quantity]'" x-model="item.quantity" required class="haven-input text-xs font-mono bg-[var(--surface)]">
                            </div>
                            <div class="sm:col-span-3">
                                <label class="block text-[11px] font-semibold text-[var(--muted)] mb-1">Unit Price (ETB)</label>
                                <input type="number" step="0.01" min="0" :name="'items[' + index + '][unit_price_etb]'" x-model="item.unit_price" placeholder="0.00" required class="haven-input text-xs font-mono bg-[var(--surface)]">
                            </div>
                            <div class="sm:col-span-1 text-right sm:pt-4">
                                <button type="button" @click="removeItem(index)" class="text-rose-600 dark:text-rose-400 hover:underline font-bold text-sm cursor-pointer" title="Remove">&times;</button>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Subtotal Summary Box -->
                <div class="flex justify-end pt-2">
                    <div class="w-full sm:w-80 bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173454] text-white rounded-2xl p-4 border border-white/10 space-y-2 text-xs">
                        <div class="flex justify-between text-white/75">
                            <span>Estimated Subtotal:</span>
                            <span class="font-mono font-bold text-[#ff8e66] tabular-nums" x-text="'ETB ' + calculateSubtotal().toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span>
                        </div>
                        <p class="text-[11px] text-white/60">
                            * Statutory taxes (VAT 15%, etc.) will be computed deterministically upon submission based on active database tax rules.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Notes -->
            <div class="pt-4 border-t border-[var(--line)]">
                <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Payment Terms &amp; Notes</label>
                <textarea name="notes" rows="2" placeholder="Payment via CBE Birr, Telebirr, Chapa, or verified bank deposit..." class="haven-textarea text-xs">{{ old('notes') }}</textarea>
            </div>

            <!-- Submit Buttons -->
            <div class="pt-6 border-t border-[var(--line)] flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('invoices.index') }}" class="btn haven-btn-press text-xs">
                    Cancel
                </a>
                <button
                    type="submit"
                    class="btn btn-primary haven-btn-press text-xs cursor-pointer"
                >
                    Issue &amp; Persist Invoice
                </button>
            </div>
        </form>
    </div>
</x-ere.dashboard-shell>
