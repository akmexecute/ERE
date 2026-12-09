<x-ere.dashboard-shell
    :title="__('Official Escrow Bank Accounts')"
    :subtitle="__('Configure and manage the platform escrow receiving accounts displayed to payers during Bank Deposit / Slip checkout.')"
    activeWorkspace="admin"
    activeNav="admin_payment_accounts"
    :breadcrumbs="[
        ['label' => __('Admin & Finance'), 'url' => route('admin.dashboard')],
        ['label' => __('Deposit Slip Verification'), 'url' => route('admin.payments.slips.index')],
        ['label' => __('Official Escrow Accounts')]
    ]"
>
    <x-slot:actions>
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('admin.payments.slips.index') }}"
                class="btn btn-primary haven-btn-press text-xs whitespace-nowrap"
            >
                {{ __('Deposit Slip Verification') }}
            </a>
            <a
                href="{{ route('admin.payments.gateways.index') }}"
                class="btn haven-btn-press text-xs whitespace-nowrap"
            >
                {{ __('Payment Gateways (API)') }}
            </a>
            <a
                href="{{ route('payments.checkout') }}"
                class="btn haven-btn-press text-xs whitespace-nowrap"
            >
                {{ __('View Customer Checkout') }}
            </a>
        </div>
    </x-slot:actions>

    <div
        x-data="{
            isEditOpen: false,
            editingAccount: {
                uuid: '',
                bank_name: '',
                account_name: '',
                account_number: '',
                branch_name: '',
                swift_code: '',
                instructions: '',
                sort_order: 0,
                is_active: true,
                is_primary: false
            },
            openEdit(account) {
                this.editingAccount = Object.assign({}, account);
                this.isEditOpen = true;
            },
            closeEdit() {
                this.isEditOpen = false;
            }
        }"
        class="space-y-6"
    >
        @if (session('success'))
            <div class="haven-fade p-4 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/25 text-[var(--ink)] text-xs font-medium flex items-center gap-3">
                <x-ere.icon name="check" class="text-[var(--accent)]" />
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="haven-fade p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-800 dark:text-rose-200 text-xs space-y-1">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        {{-- Summary Strip --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 haven-stagger">
            <div class="haven-card p-5">
                <span class="text-[11px] font-semibold text-[var(--muted)] uppercase tracking-wider block">{{ __('Active On Checkout') }}</span>
                <span class="font-display text-3xl font-normal text-[var(--accent)] tabular-nums mt-1 block">{{ number_format($activeCount) }}</span>
                <span class="text-[11px] text-[var(--muted)] mt-0.5 block">{{ __('Visible when payer selects Bank Deposit / Slip') }}</span>
            </div>
            <div class="haven-card p-5">
                <span class="text-[11px] font-semibold text-[var(--muted)] uppercase tracking-wider block">{{ __('Inactive / Archived') }}</span>
                <span class="font-display text-3xl font-normal text-[var(--ink)] tabular-nums mt-1 block">{{ number_format($inactiveCount) }}</span>
                <span class="text-[11px] text-[var(--muted)] mt-0.5 block">{{ __('Hidden from checkout until reactivated') }}</span>
            </div>
            <div class="haven-card bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173352] border-white/10! text-white p-5">
                <span class="text-[11px] font-semibold text-[#ff8e66] uppercase tracking-wider block">{{ __('Primary Escrow Account') }}</span>
                <span class="font-display text-lg font-normal text-white mt-1.5 block truncate">
                    {{ $primaryAccount?->bank_name ?? __('None designated') }}
                </span>
                <span class="font-mono text-xs text-white/80 mt-0.5 block truncate">
                    {{ $primaryAccount?->account_number ?? '—' }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Left Column: Existing Accounts CRUD Directory --}}
            <div class="lg:col-span-7 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-display text-lg font-normal text-[var(--ink)]">
                        {{ __('Configured Receiving Accounts (:count)', ['count' => $totalCount]) }}
                    </h2>
                    <span class="text-[11px] text-[var(--muted)]">{{ __('Ordered by Primary -> Sort Order') }}</span>
                </div>

                @forelse ($accounts as $account)
                    @php
                        $accountPayload = [
                            'uuid' => $account->uuid,
                            'bank_name' => $account->bank_name,
                            'account_name' => $account->account_name,
                            'account_number' => $account->account_number,
                            'branch_name' => $account->branch_name ?? '',
                            'swift_code' => $account->swift_code ?? '',
                            'instructions' => $account->instructions ?? '',
                            'sort_order' => (int) $account->sort_order,
                            'is_active' => (bool) $account->is_active,
                            'is_primary' => (bool) $account->is_primary,
                        ];
                    @endphp
                    <div class="haven-card-hover p-5 space-y-3 {{ $account->is_active ? '' : 'opacity-75 bg-[var(--surface-2)]/60' }}">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-sm font-semibold text-[var(--ink)]">{{ $account->bank_name }}</h3>
                                    @if ($account->is_primary)
                                        <span class="haven-pill text-[10px]">
                                            {{ __('Primary Escrow') }}
                                        </span>
                                    @endif
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold {{ $account->is_active ? 'bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/50' : 'bg-[var(--surface-2)] text-[var(--muted)]' }}">
                                        {{ $account->is_active ? __('Active on Checkout') : __('Inactive') }}
                                    </span>
                                    <span class="haven-pill-neutral text-[10px] font-mono">
                                        #{{ $account->sort_order }}
                                    </span>
                                </div>

                                <div class="text-xs text-[var(--ink)]">
                                    <span class="text-[var(--muted)]">{{ __('Account Number:') }}</span>
                                    <span class="font-mono font-semibold">{{ $account->account_number }}</span>
                                    <span class="text-[var(--muted)] ml-1">({{ $account->account_name }})</span>
                                </div>

                                <div class="flex flex-wrap items-center gap-3 text-[11px] text-[var(--muted)]">
                                    @if ($account->branch_name)
                                        <span>{{ __('Branch:') }} {{ $account->branch_name }}</span>
                                    @endif
                                    @if ($account->swift_code)
                                        <span class="font-mono">SWIFT: {{ $account->swift_code }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <button
                                    type="button"
                                    @click='openEdit(@json($accountPayload))'
                                    class="btn haven-btn-press px-3.5 py-1.5 text-xs cursor-pointer"
                                >
                                    {{ __('Edit') }}
                                </button>

                                <form action="{{ route('admin.payments.accounts.toggle', $account->uuid) }}" method="POST">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="rounded-full border border-[var(--line)] {{ $account->is_active ? 'bg-[var(--surface-2)] hover:bg-[var(--line)] text-[var(--ink)]' : 'bg-[var(--accent-soft)] hover:bg-[var(--accent)] text-[var(--accent)] hover:text-white' }} px-3.5 py-1.5 text-xs font-semibold transition cursor-pointer"
                                    >
                                        {{ $account->is_active ? __('Deactivate') : __('Activate') }}
                                    </button>
                                </form>

                                <form action="{{ route('admin.payments.accounts.destroy', $account->uuid) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        onclick="return confirm('{{ __('Delete this official escrow account? Payers will no longer see it at checkout.') }}')"
                                        class="rounded-full border border-rose-200 dark:border-rose-800/50 bg-rose-50 dark:bg-rose-950/30 hover:bg-rose-100 dark:hover:bg-rose-900/40 px-3.5 py-1.5 text-xs font-semibold text-rose-700 dark:text-rose-300 transition cursor-pointer"
                                    >
                                        {{ __('Delete') }}
                                    </button>
                                </form>
                            </div>
                        </div>

                        @if ($account->instructions)
                            <p class="text-xs text-[var(--muted)] bg-[var(--surface-2)] rounded-xl px-3.5 py-2.5 border border-[var(--line)]">
                                {{ $account->instructions }}
                            </p>
                        @endif

                        <div class="text-[11px] text-[var(--muted)] flex flex-wrap justify-between gap-2 pt-1 border-t border-[var(--line)]">
                            <span>
                                {{ __('Updated :time', ['time' => $account->updated_at?->diffForHumans() ?? '—']) }}
                                @if ($account->updatedBy)
                                    · {{ __('by :user', ['user' => $account->updatedBy->name]) }}
                                @endif
                            </span>
                            <span class="font-mono text-[10px]">UUID: {{ $account->uuid }}</span>
                        </div>
                    </div>
                @empty
                    <div class="haven-card-muted p-10 text-center space-y-2">
                        <div class="text-sm font-semibold text-[var(--ink)]">{{ __('No official escrow bank accounts configured yet') }}</div>
                        <p class="text-xs text-[var(--muted)]">{{ __('Use the form on the right to publish your first platform escrow bank account.') }}</p>
                    </div>
                @endforelse
            </div>

            {{-- Right Column: Add New Account + Checkout Preview --}}
            <div class="lg:col-span-5 space-y-6">
                <div class="haven-card p-6 space-y-4 haven-reveal">
                    <div>
                        <h2 class="font-display text-lg font-normal text-[var(--ink)]">{{ __('Add Official Escrow Account') }}</h2>
                        <p class="text-xs text-[var(--muted)] mt-0.5">{{ __('Active accounts immediately populate the Bank Deposit / Slip checkout card.') }}</p>
                    </div>

                    <form action="{{ route('admin.payments.accounts.store') }}" method="POST" class="space-y-3.5">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Bank Name') }} *</label>
                            <input type="text" name="bank_name" value="{{ old('bank_name') }}" placeholder="e.g. Dashen Bank S.C." required class="haven-input block w-full text-xs">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Account Holder Name') }} *</label>
                                <input type="text" name="account_name" value="{{ old('account_name', 'ERE Escrow Trust') }}" required class="haven-input block w-full text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Account Number') }} *</label>
                                <input type="text" name="account_number" value="{{ old('account_number') }}" placeholder="e.g. 5008192837465" required class="haven-input block w-full text-xs font-mono">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Branch Name') }}</label>
                                <input type="text" name="branch_name" value="{{ old('branch_name') }}" placeholder="e.g. Bole Medhaneialem Branch" class="haven-input block w-full text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Sort Order') }}</label>
                                <input type="number" name="sort_order" value="{{ old('sort_order', 10) }}" min="0" max="9999" class="haven-input block w-full text-xs">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('SWIFT / BIC Code (optional)') }}</label>
                            <input type="text" name="swift_code" value="{{ old('swift_code') }}" placeholder="e.g. DASHETAA" class="haven-input block w-full text-xs font-mono uppercase">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Transfer Narration & Slip Instructions') }}</label>
                            <textarea name="instructions" rows="2" placeholder="{{ __('e.g. Quote your ERE Payment Reference (PAY-...) in bank remarks and upload the stamped slip.') }}" class="haven-textarea block w-full text-xs">{{ old('instructions') }}</textarea>
                        </div>

                        <div class="flex flex-wrap items-center gap-5 pt-1">
                            <label class="inline-flex items-center gap-2 text-xs text-[var(--ink)] cursor-pointer">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" checked class="rounded border-[var(--line)] accent-[var(--accent)]">
                                <span>{{ __('Active on Checkout') }}</span>
                            </label>
                            <label class="inline-flex items-center gap-2 text-xs text-[var(--ink)] cursor-pointer">
                                <input type="hidden" name="is_primary" value="0">
                                <input type="checkbox" name="is_primary" value="1" class="rounded border-[var(--line)] accent-[var(--accent)]">
                                <span>{{ __('Set as Primary Account') }}</span>
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary haven-btn-press w-full text-xs cursor-pointer">
                            {{ __('Create Official Escrow Account') }}
                        </button>
                    </form>
                </div>

                {{-- Live Checkout Preview Mirror --}}
                <div class="haven-card-muted p-5 space-y-3 haven-reveal">
                    <div class="flex items-center justify-between gap-2">
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">
                            {{ __('Checkout Card Live Preview') }}
                        </h4>
                        <span class="haven-pill text-[10px]">
                            {{ __('Bank Deposit / Slip') }}
                        </span>
                    </div>

                    <div class="space-y-2 text-xs font-mono">
                        @forelse ($accounts->where('is_active', true) as $previewAcc)
                            <div class="rounded-2xl bg-[var(--surface)] p-3 border border-[var(--line)] flex flex-wrap justify-between items-center gap-2">
                                <div>
                                    <div class="font-semibold text-[var(--ink)]">{{ $previewAcc->bank_name }}</div>
                                    <div class="text-[var(--muted)]">
                                        A/C: <span class="font-semibold text-[var(--ink)]">{{ $previewAcc->account_number }}</span> ({{ $previewAcc->account_name }})
                                    </div>
                                </div>
                                @if ($previewAcc->branch_name)
                                    <span class="haven-pill-neutral font-sans text-[10px]">
                                        {{ $previewAcc->branch_name }}
                                    </span>
                                @endif
                            </div>
                        @empty
                            <div class="rounded-2xl bg-[var(--surface)] p-3 border border-dashed border-[var(--line)] font-sans text-xs text-[var(--muted)]">
                                {{ __('No active escrow accounts visible to payers yet.') }}
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Edit Modal --}}
        <div
            x-show="isEditOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-xs p-4"
            @keydown.escape.window="closeEdit()"
        >
            <div
                @click.outside="closeEdit()"
                class="haven-modal-in haven-card w-full max-w-lg p-6 shadow-2xl space-y-4"
            >
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <div>
                        <h3 class="font-display text-lg font-normal text-[var(--ink)]">{{ __('Edit Official Escrow Account') }}</h3>
                        <p class="text-[11px] text-[var(--muted)]" x-text="editingAccount.uuid"></p>
                    </div>
                    <button type="button" @click="closeEdit()" aria-label="{{ __('Close') }}" class="rounded-full p-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--ink)] inline-flex items-center justify-center cursor-pointer">
                        <x-ere.icon name="x" />
                    </button>
                </div>

                <form
                    method="POST"
                    :action="editingAccount.uuid ? '{{ url('/admin/payments/accounts') }}/' + editingAccount.uuid : '#'"
                    class="space-y-3.5"
                >
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Bank Name') }} *</label>
                        <input type="text" name="bank_name" x-model="editingAccount.bank_name" required class="haven-input block w-full text-xs">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Account Holder Name') }} *</label>
                            <input type="text" name="account_name" x-model="editingAccount.account_name" required class="haven-input block w-full text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Account Number') }} *</label>
                            <input type="text" name="account_number" x-model="editingAccount.account_number" required class="haven-input block w-full text-xs font-mono">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Branch Name') }}</label>
                            <input type="text" name="branch_name" x-model="editingAccount.branch_name" class="haven-input block w-full text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Sort Order') }}</label>
                            <input type="number" name="sort_order" x-model="editingAccount.sort_order" min="0" max="9999" class="haven-input block w-full text-xs">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('SWIFT Code') }}</label>
                        <input type="text" name="swift_code" x-model="editingAccount.swift_code" class="haven-input block w-full text-xs font-mono uppercase">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Transfer Instructions') }}</label>
                        <textarea name="instructions" rows="2" x-model="editingAccount.instructions" class="haven-textarea block w-full text-xs"></textarea>
                    </div>

                    <div class="flex flex-wrap items-center gap-5 pt-1">
                        <label class="inline-flex items-center gap-2 text-xs text-[var(--ink)] cursor-pointer">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" x-model="editingAccount.is_active" class="rounded border-[var(--line)] accent-[var(--accent)]">
                            <span>{{ __('Active on Checkout') }}</span>
                        </label>
                        <label class="inline-flex items-center gap-2 text-xs text-[var(--ink)] cursor-pointer">
                            <input type="hidden" name="is_primary" value="0">
                            <input type="checkbox" name="is_primary" value="1" x-model="editingAccount.is_primary" class="rounded border-[var(--line)] accent-[var(--accent)]">
                            <span>{{ __('Primary Account') }}</span>
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-[var(--line)]">
                        <button type="button" @click="closeEdit()" class="btn haven-btn-press text-xs cursor-pointer">
                            {{ __('Cancel') }}
                        </button>
                        <button type="submit" class="btn btn-primary haven-btn-press text-xs cursor-pointer">
                            {{ __('Save Changes') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
