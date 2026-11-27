<x-ere.dashboard-shell
    :title="__('Host Payout Security & Approval Governance')"
    :subtitle="__('Configure the platform payout approval model: Single-Authorized-User or Two-Person Approval (Maker-Checker).')"
    activeWorkspace="admin"
    activeNav="admin_fin_security"
    :breadcrumbs="[
        ['label' => __('Dashboard'), 'url' => route('dashboard')],
        ['label' => __('Admin Intelligence'), 'url' => route('admin.dashboard')],
        ['label' => __('Payout Security Policy')]
    ]"
>
    <x-slot:actions>
        <a
            href="{{ route('payments.payouts') }}"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white border border-[#e7e7ea] text-[#1d1d1f] hover:bg-[#f5f5f7] text-xs font-semibold transition"
        >
            <span>🏦</span>
            <span>{{ __('Payout Console') }}</span>
        </a>
        <a
            href="{{ route('admin.dashboard') }}"
            class="inline-flex items-center gap-1.5 px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition"
        >
            <span>🏛️</span>
            <span>{{ __('Admin Dashboard') }}</span>
        </a>
    </x-slot:actions>

    <div class="space-y-6">

        @if (session('status'))
            <div class="rounded-2xl border border-[#315c50]/20 bg-[#dce8e2]/65 p-4 text-sm text-[#315c50] flex items-start gap-3">
                <span class="text-lg">✓</span>
                <div>
                    <strong class="font-semibold">Security Policy Updated:</strong>
                    <span>{{ session('status') }}</span>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900 flex items-start gap-3">
                <span class="text-lg">⚠️</span>
                <div>
                    <strong class="font-semibold">Action Required:</strong>
                    <ul class="list-disc list-inside mt-1 text-xs space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <!-- Active Policy Banner & Metadata Overview -->
        <div class="ere-panel p-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-[#e7e7ea]">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">Currently Enforced Policy</span>
                    <div class="flex flex-wrap items-center gap-3 mt-1.5">
                        <h2 class="text-xl font-semibold text-[#1d1d1f]">
                            {{ $activePolicy->label() }}
                        </h2>
                        @if ($activePolicy->value === 'two_person_approval')
                            <span class="inline-flex items-center gap-1 rounded-full bg-[#dce8e2] px-3 py-0.5 text-xs font-semibold text-[#315c50]">
                                🛡️ High Security (Maker-Checker Active)
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-3 py-0.5 text-xs font-semibold text-amber-800">
                                ⚡ Agile Execution (Single-User Active)
                            </span>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-6 text-xs">
                    <div>
                        <div class="text-[#6e6e73]">Policy Version</div>
                        <div class="font-mono font-semibold text-[#1d1d1f] mt-0.5 text-sm">
                            v{{ $policyDetails['version'] }}
                        </div>
                    </div>
                    <div>
                        <div class="text-[#6e6e73]">Last Modified</div>
                        <div class="font-medium text-[#1d1d1f] mt-0.5">
                            {{ $policyDetails['updated_at'] ? $policyDetails['updated_at']->format('M d, Y H:i') : 'System Initial Seeding' }}
                        </div>
                    </div>
                    <div>
                        <div class="text-[#6e6e73]">Authorized By</div>
                        <div class="font-medium text-[#1d1d1f] mt-0.5">
                            {{ $policyDetails['updated_by_user']?->full_name ?? ($policyDetails['updated_by_user']?->email ?? 'Super Admin / Platform Default') }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-4 text-xs text-[#6e6e73]">
                <span class="font-semibold text-[#1d1d1f]">Active Policy Justification:</span>
                <span class="italic ml-1">"{{ $policyDetails['reason'] ?? 'Initial platform security default.' }}"</span>
            </div>
        </div>

        <!-- Snapshot Immutability Architectural Notice -->
        <div class="rounded-2xl border border-[#e7e7ea] bg-[#ece8df] p-5 text-xs text-[#1d1d1f]">
            <div class="flex items-start gap-3">
                <span class="text-base mt-0.5">ℹ️</span>
                <div class="space-y-1">
                    <strong class="font-semibold text-[#1d1d1f]">
                        Immutable Submission Snapshot Architecture
                    </strong>
                    <p class="leading-relaxed text-[#6e6e73]">
                        When a payout is submitted for approval, the application permanently records the active policy identifier and version snapshot directly onto the payout record (<code class="px-1.5 py-0.5 bg-white border border-[#e7e7ea] rounded font-mono text-[11px] text-[#315c50]">approval_policy</code>).
                        Switching policies here applies immediately to all <strong class="text-[#1d1d1f]">future submissions</strong> and rejected resubmissions, but will <strong class="text-[#1d1d1f]">never weaken or retroactively change</strong> existing in-flight payouts.
                    </p>
                </div>
            </div>
        </div>

        <!-- Policy Configuration Switch Form -->
        <div class="ere-panel p-6">
            <h3 class="text-base font-semibold text-[#1d1d1f] mb-1">
                Switch Payout Approval Governance Mode
            </h3>
            <p class="text-xs text-[#6e6e73] mb-6">
                Select between the single-authorized-user mode and the two-person maker-checker policy. Super Admin privileges are required.
            </p>

            <form action="{{ route('admin.settings.financial_security.update') }}" method="POST" class="space-y-6">
                @csrf

                <!-- Options Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Policy A -->
                    <label class="relative flex flex-col justify-between p-5 rounded-2xl border cursor-pointer transition {{ $activePolicy->value === 'single_authorized_user' ? 'border-[#315c50] bg-[#dce8e2]/30 ring-2 ring-[#315c50]/15' : 'border-[#e7e7ea] hover:border-[#1d1d1f]/25 bg-white' }}">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-[#1d1d1f] text-sm">
                                    Policy A — Single-Authorized-User
                                </span>
                                <input
                                    type="radio"
                                    name="policy"
                                    value="single_authorized_user"
                                    class="h-4 w-4 text-[#315c50] focus:ring-[#315c50]"
                                    {{ old('policy', $activePolicy->value) === 'single_authorized_user' ? 'checked' : '' }}
                                >
                            </div>
                            <p class="text-xs text-[#6e6e73] leading-relaxed">
                                An authorized Finance Officer or Super Admin can independently prepare, approve, hold, release, and process payouts, provided they hold the individual permissions required for each stage.
                            </p>
                            <div class="pt-2 text-[11px] text-amber-800 font-medium">
                                Ideal for lean operations where a single qualified officer manages the full disbursement lifecycle.
                            </div>
                        </div>
                    </label>

                    <!-- Policy B -->
                    <label class="relative flex flex-col justify-between p-5 rounded-2xl border cursor-pointer transition {{ $activePolicy->value === 'two_person_approval' ? 'border-[#315c50] bg-[#dce8e2]/30 ring-2 ring-[#315c50]/15' : 'border-[#e7e7ea] hover:border-[#1d1d1f]/25 bg-white' }}">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-[#1d1d1f] text-sm">
                                    Policy B — Two-Person Approval (Maker-Checker)
                                </span>
                                <input
                                    type="radio"
                                    name="policy"
                                    value="two_person_approval"
                                    class="h-4 w-4 text-[#315c50] focus:ring-[#315c50]"
                                    {{ old('policy', $activePolicy->value) === 'two_person_approval' ? 'checked' : '' }}
                                >
                            </div>
                            <p class="text-xs text-[#6e6e73] leading-relaxed">
                                Strict separation of duties enforced: The user who initiates or submits a payout cannot approve or process it. A different authorized manager must approve it, and an authorized non-initiator must process it.
                            </p>
                            <div class="pt-2 text-[11px] text-[#315c50] font-medium">
                                Recommended for enterprise control, audit compliance, and strict fraud prevention.
                            </div>
                        </div>
                    </label>
                </div>

                <!-- Justification / Reason -->
                <div class="space-y-1.5">
                    <label for="reason" class="block text-xs font-semibold text-[#1d1d1f]">
                        Reason for Policy Change <span class="text-rose-600">*</span>
                    </label>
                    <textarea
                        id="reason"
                        name="reason"
                        rows="3"
                        required
                        minlength="5"
                        maxlength="500"
                        placeholder="Document the business or compliance justification for changing the payout approval policy..."
                        class="ere-input w-full text-xs p-3"
                    >{{ old('reason') }}</textarea>
                    <p class="text-[11px] text-[#6e6e73]">
                        This reason is recorded in the permanent, tamper-resistant system audit log.
                    </p>
                </div>

                <!-- Confirmation Checkbox -->
                <div class="rounded-2xl bg-[#f5f5f7] p-4 border border-[#e7e7ea] space-y-2">
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input
                            type="checkbox"
                            name="confirm"
                            value="1"
                            required
                            class="h-4 w-4 mt-0.5 rounded text-[#315c50] focus:ring-[#315c50] border-[#e7e7ea]"
                            {{ old('confirm') ? 'checked' : '' }}
                        >
                        <span class="text-xs text-[#1d1d1f]">
                            I confirm that I am authorized to change platform financial security governance. I understand that currently pending payouts retain their captured snapshots, and this change applies immediately to all new payout submissions.
                        </span>
                    </label>
                </div>

                <!-- Action Button -->
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button
                        type="submit"
                        class="inline-flex items-center gap-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] px-6 py-2.5 text-xs font-semibold text-white transition cursor-pointer"
                    >
                        <span>Apply Policy Update</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Audit History Log -->
        <div class="ere-panel ere-table-shell overflow-hidden">
            <div class="px-6 py-4 border-b border-[#e7e7ea] flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-base font-semibold text-[#1d1d1f]">
                        Policy Change Audit History
                    </h3>
                    <p class="text-xs text-[#6e6e73]">
                        Immutable audit trail of all financial approval policy modifications.
                    </p>
                </div>
                <span class="text-xs font-semibold px-3 py-1 rounded-full bg-[#f5f5f7] border border-[#e7e7ea] text-[#1d1d1f]">
                    {{ $history->count() }} Recorded {{ \Illuminate\Support\Str::plural('Change', $history->count()) }}
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-[#1d1d1f]">
                    <thead class="bg-[#f5f5f7] text-[11px] uppercase tracking-wider text-[#6e6e73] border-b border-[#e7e7ea]">
                        <tr>
                            <th class="px-6 py-3 font-semibold">Timestamp</th>
                            <th class="px-4 py-3 font-semibold">Authorized Admin</th>
                            <th class="px-4 py-3 font-semibold">Prior Policy</th>
                            <th class="px-4 py-3 font-semibold">New Policy</th>
                            <th class="px-6 py-3 font-semibold">Documented Reason</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e7e7ea]">
                        @forelse ($history as $log)
                            <tr class="hover:bg-[#f5f5f7]/70 transition">
                                <td class="px-6 py-3.5 whitespace-nowrap font-medium text-[#1d1d1f]">
                                    {{ $log->created_at?->format('M d, Y H:i:s') }}
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    {{ $log->user?->full_name ?? ($log->user?->email ?? "User #{$log->user_id}") }}
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap font-mono text-[#6e6e73]">
                                    {{ $log->old_values['policy'] ?? 'None' }}
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap font-mono font-semibold text-[#315c50]">
                                    {{ $log->new_values['policy'] ?? 'None' }}
                                    <span class="text-[10px] text-[#6e6e73] font-normal">(v{{ $log->new_values['version'] ?? 1 }})</span>
                                </td>
                                <td class="px-6 py-3.5 max-w-md truncate text-[#6e6e73]" title="{{ $log->reason }}">
                                    {{ $log->reason ?? 'No reason documented' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-[#6e6e73]">
                                    No policy changes recorded yet. The system is operating under the initial platform default.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>

