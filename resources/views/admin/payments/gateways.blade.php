<x-ere.dashboard-shell
    :title="__('Payment Gateways & Live APIs')"
    :subtitle="__('Configure encrypted API keys, toggle Sandbox vs Live execution, and monitor webhook callbacks for Telebirr, Chapa, and CBE Birr.')"
    activeWorkspace="admin"
    activeNav="admin_payment_gateways"
    :breadcrumbs="[
        ['label' => __('Admin & Finance'), 'url' => route('admin.dashboard')],
        ['label' => __('Deposit Slip Verification'), 'url' => route('admin.payments.slips.index')],
        ['label' => __('Payment Gateways (API)')]
    ]"
>
    <x-slot:actions>
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('admin.payments.slips.index') }}"
                class="btn haven-btn-press text-xs whitespace-nowrap"
            >
                {{ __('Deposit Slip Verification') }}
            </a>
            <a
                href="{{ route('admin.payments.accounts.index') }}"
                class="btn btn-primary haven-btn-press text-xs whitespace-nowrap"
            >
                {{ __('Official Escrow Accounts') }}
            </a>
        </div>
    </x-slot:actions>

    <div class="space-y-6">
        @if (session('success'))
            <div class="haven-fade p-4 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/25 text-[var(--ink)] text-xs font-medium flex items-center gap-3">
                <span class="text-base text-[var(--accent)] font-semibold">✓</span>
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

        {{-- Summary KPI Strip --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 haven-stagger">
            <div class="haven-card bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173352] border-white/10! text-white p-5">
                <span class="text-[11px] font-semibold text-[#ff8e66] uppercase tracking-wider block">{{ __('Live Digital Gateways') }}</span>
                <span class="font-display text-3xl font-normal text-white tabular-nums mt-1 block">{{ $liveCount }} / {{ count($gateways) }}</span>
                <span class="text-[11px] text-white/75 mt-0.5 block">{{ __('Gateways executing live HTTP requests') }}</span>
            </div>
            <div class="haven-card p-5">
                <span class="text-[11px] font-semibold text-[var(--muted)] uppercase tracking-wider block">{{ __('Credential Security') }}</span>
                <span class="text-sm font-semibold text-[var(--ink)] mt-1.5 block">{{ __('Encrypted AES-256 Vault + .env Fallback') }}</span>
                <span class="text-[11px] text-[var(--muted)] mt-0.5 block">{{ __('Secrets are write-only and never printed in plain text') }}</span>
            </div>
            <div class="haven-card p-5">
                <span class="text-[11px] font-semibold text-[var(--muted)] uppercase tracking-wider block">{{ __('Sandbox Safety Gate') }}</span>
                <span class="text-sm font-semibold text-[var(--ink)] mt-1.5 block">
                    {{ app()->isProduction() ? __('Production Lockdown') : __('Local HMAC Sandbox Available') }}
                </span>
                <span class="text-[11px] text-[var(--muted)] mt-0.5 block">{{ __('When a gateway is Live, sandbox buttons are automatically blocked') }}</span>
            </div>
        </div>

        {{-- Gateway Configuration Cards --}}
        <div class="space-y-6 haven-stagger">
            @foreach ($gateways as $provider => $gateway)
                @php
                    $def = $gateway['definition'];
                    $rec = $gateway['record'];
                    $resolved = $gateway['resolved'];
                    $masked = $gateway['masked'];
                    $envFallbacks = $gateway['env_fallbacks'];
                    $missing = $gateway['missing_for_live'];
                    $isLive = (bool) $resolved['enabled'];
                @endphp

                <section class="haven-card overflow-hidden">
                    {{-- Header Bar --}}
                    <div class="p-6 border-b border-[var(--line)] bg-[var(--surface-2)]/60 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="font-display text-lg font-normal text-[var(--ink)]">{{ $def['display_name'] }}</h2>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $isLive ? 'bg-[var(--accent-soft)] text-[var(--accent)] border-[var(--accent)]/25' : 'bg-[var(--surface-2)] text-[var(--ink)] border-[var(--line)]' }}">
                                    {{ $isLive ? __('Live API Active') : __('Sandbox Mode') }}
                                </span>
                                @if ($rec->last_test_status && $rec->last_test_status !== 'untested')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold border {{ $rec->last_test_status === 'connected' ? 'bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800/50' : 'bg-amber-50 dark:bg-amber-950/30 text-amber-800 dark:text-amber-300 border-amber-200 dark:border-amber-800/50' }}">
                                        {{ __('Test:') }} {{ str_replace('_', ' ', $rec->last_test_status) }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-[var(--muted)]">{{ $def['tagline'] }}</p>
                            <div class="text-[11px] text-[var(--muted)] pt-0.5 flex flex-wrap items-center gap-3">
                                <span>
                                    {{ __('Webhook Callback URL:') }}
                                    <code class="font-mono text-[var(--ink)] bg-[var(--surface)] px-2 py-0.5 rounded border border-[var(--line)] select-all">{{ $gateway['webhook_url'] }}</code>
                                </span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <form action="{{ route('admin.payments.gateways.test', $provider) }}" method="POST">
                                @csrf
                                <button
                                    type="submit"
                                    class="btn haven-btn-press text-xs cursor-pointer"
                                >
                                    {{ __('Test API Connection') }}
                                </button>
                            </form>

                            <form action="{{ route('admin.payments.gateways.toggle', $provider) }}" method="POST">
                                @csrf
                                <button
                                    type="submit"
                                    class="rounded-full px-4 py-2 text-xs font-semibold transition cursor-pointer {{ $isLive ? 'border border-[var(--line)] bg-[var(--surface-2)] hover:bg-[var(--surface)] text-[var(--ink)]' : 'bg-[var(--accent)] hover:bg-[var(--ink)] text-white hover:text-[var(--surface)]' }}"
                                >
                                    {{ $isLive ? __('Switch to Sandbox') : __('Activate Live Gateway') }}
                                </button>
                            </form>
                        </div>
                    </div>

                    {{-- Diagnostic Banner if Tested --}}
                    @if ($rec->last_test_message)
                        <div class="px-6 py-2.5 text-[11px] border-b border-[var(--line)] {{ $rec->last_test_status === 'connected' ? 'bg-emerald-50/50 dark:bg-emerald-950/20 text-emerald-800 dark:text-emerald-300' : 'bg-amber-50/70 dark:bg-amber-950/20 text-amber-900 dark:text-amber-200' }} flex flex-wrap justify-between gap-2">
                            <span><strong>{{ __('Last Diagnostic:') }}</strong> {{ $rec->last_test_message }}</span>
                            @if ($rec->last_tested_at)
                                <span class="text-[var(--muted)]">{{ $rec->last_tested_at->diffForHumans() }}</span>
                            @endif
                        </div>
                    @endif

                    {{-- Credentials & Endpoint Form --}}
                    <form action="{{ route('admin.payments.gateways.update', $provider) }}" method="POST" class="p-6 space-y-5">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                            <div class="md:col-span-3">
                                <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Execution Mode') }}</label>
                                <select name="mode" class="haven-select block w-full text-xs">
                                    <option value="sandbox" @selected(! $isLive)>{{ __('Sandbox (Simulated Webhook)') }}</option>
                                    <option value="live" @selected($isLive)>{{ __('Live (Real HTTP Gateway)') }}</option>
                                </select>
                            </div>
                            <div class="md:col-span-7">
                                <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Gateway Base / API Endpoint URL') }}</label>
                                <input
                                    type="url"
                                    name="endpoint_url"
                                    value="{{ old('endpoint_url', $resolved['endpoint']) }}"
                                    placeholder="{{ $def['default_endpoint'] ?: 'https://api.example.com/v1/initiate' }}"
                                    class="haven-input block w-full text-xs font-mono"
                                >
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Timeout (sec)') }}</label>
                                <input
                                    type="number"
                                    name="timeout_seconds"
                                    min="3"
                                    max="60"
                                    value="{{ old('timeout_seconds', $resolved['timeout']) }}"
                                    class="haven-input block w-full text-xs font-mono"
                                >
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-[var(--line)]">
                            @foreach ($def['fields'] as $field)
                                @php
                                    $fKey = $field['key'];
                                    $isSecret = ! empty($field['secret']);
                                    $dbMeta = $masked[$fKey] ?? null;
                                    $hasEnv = ! empty($envFallbacks[$fKey]);
                                    $isRequiredForLive = in_array($fKey, $def['required_for_live'], true);
                                @endphp
                                <div class="{{ str_contains($field['type'], 'textarea') ? 'md:col-span-2' : '' }} space-y-1.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <label class="text-xs font-semibold text-[var(--ink)]">
                                            {{ __($field['label']) }}
                                            @if ($isRequiredForLive)
                                                <span class="text-[var(--accent)]">*</span>
                                            @endif
                                        </label>

                                        <div class="flex items-center gap-1.5">
                                            @if ($dbMeta)
                                                <span class="haven-pill text-[10px] font-mono">
                                                    {{ __('Saved:') }} {{ $dbMeta['masked'] }}
                                                </span>
                                            @elseif ($hasEnv)
                                                <span class="haven-pill-neutral text-[10px]">
                                                    {{ __('.env fallback active') }}
                                                </span>
                                            @else
                                                <span class="haven-pill-neutral text-[10px] font-medium">
                                                    {{ __('Not set') }}
                                                </span>
                                            @endif

                                            @if ($dbMeta)
                                                <label class="inline-flex items-center gap-1 text-[10px] text-rose-700 dark:text-rose-400 cursor-pointer ml-1">
                                                    <input type="checkbox" name="clear_fields[{{ $fKey }}]" value="1" class="rounded border-rose-300 text-rose-600">
                                                    <span>{{ __('Clear') }}</span>
                                                </label>
                                            @endif
                                        </div>
                                    </div>

                                    @if (str_contains($field['type'], 'textarea'))
                                        <textarea
                                            name="credentials[{{ $fKey }}]"
                                            rows="2"
                                            autocomplete="off"
                                            placeholder="{{ $dbMeta && $isSecret ? __('Leave blank to keep stored encrypted value intact') : $field['placeholder'] }}"
                                            class="haven-textarea block w-full text-xs font-mono"
                                        >{{ $isSecret ? '' : ($dbMeta['masked'] ?? '') }}</textarea>
                                    @else
                                        <input
                                            type="{{ $isSecret ? 'password' : ($field['type'] === 'url' ? 'url' : 'text') }}"
                                            name="credentials[{{ $fKey }}]"
                                            value="{{ $isSecret ? '' : ($dbMeta['masked'] ?? '') }}"
                                            autocomplete="{{ $isSecret ? 'new-password' : 'off' }}"
                                            placeholder="{{ $dbMeta && $isSecret ? __('Leave blank to keep existing encrypted secret') : $field['placeholder'] }}"
                                            class="haven-input block w-full text-xs font-mono"
                                        >
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-[var(--line)]">
                            <div class="text-[11px] text-[var(--muted)]">
                                @if ($missing !== [])
                                    <span>{{ __('Required before Live mode:') }} <strong class="text-amber-700 dark:text-amber-400 font-mono">{{ implode(', ', $missing) }}</strong></span>
                                @else
                                    <span class="text-[var(--accent)] font-semibold">{{ __('All required Live credentials satisfied.') }}</span>
                                @endif
                                @if ($rec->credentials_updated_at)
                                    <span class="ml-2">· {{ __('Updated :time', ['time' => $rec->credentials_updated_at->diffForHumans()]) }}</span>
                                @endif
                            </div>

                            <button
                                type="submit"
                                class="btn btn-primary haven-btn-press text-xs cursor-pointer"
                            >
                                {{ __('Save :name Configuration', ['name' => ucfirst(str_replace('_', ' ', $provider))]) }}
                            </button>
                        </div>
                    </form>
                </section>
            @endforeach
        </div>

        {{-- Recent Incoming Webhook Events Table --}}
        <section class="haven-table-wrap haven-reveal overflow-hidden">
            <div class="p-6 border-b border-[var(--line)] bg-[var(--surface-2)] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-normal text-[var(--ink)]">{{ __('Recent Payment Webhook Events') }}</h2>
                    <p class="text-xs text-[var(--muted)] mt-0.5">{{ __('Incoming signed provider notifications processed by /api/webhooks/payments/{provider}.') }}</p>
                </div>
                <span class="haven-pill-neutral text-xs">
                    {{ $recentWebhooks->count() }} {{ __('Recent') }}
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[var(--surface-2)] border-b border-[var(--line)] text-[11px] uppercase tracking-wider text-[var(--muted)]">
                        <tr>
                            <th class="px-5 py-3 font-semibold">{{ __('Time') }}</th>
                            <th class="px-5 py-3 font-semibold">{{ __('Provider') }}</th>
                            <th class="px-5 py-3 font-semibold">{{ __('Event') }}</th>
                            <th class="px-5 py-3 font-semibold">{{ __('Reference') }}</th>
                            <th class="px-5 py-3 font-semibold">{{ __('Status') }}</th>
                            <th class="px-5 py-3 font-semibold">{{ __('Notes') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--line)] bg-[var(--surface)]">
                        @forelse ($recentWebhooks as $evt)
                            <tr class="hover:bg-[var(--surface-2)]/60 transition-colors">
                                <td class="px-5 py-3 whitespace-nowrap text-[var(--muted)]">{{ $evt->created_at?->format('M d, H:i:s') }}</td>
                                <td class="px-5 py-3 whitespace-nowrap font-semibold text-[var(--ink)] uppercase">{{ $evt->provider }}</td>
                                <td class="px-5 py-3 whitespace-nowrap font-mono text-[var(--ink)]">{{ $evt->event_type }}</td>
                                <td class="px-5 py-3 whitespace-nowrap font-mono text-[var(--accent)]">{{ $evt->transaction_reference ?: '—' }}</td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold {{ $evt->status === 'processed' ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : ($evt->status === 'failed' ? 'bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-300' : 'bg-[var(--surface-2)] text-[var(--ink)]') }}">
                                        {{ $evt->status }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-[var(--muted)] max-w-xs truncate">{{ $evt->failure_reason ?: __('Settled idempotently') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-8 text-center text-[var(--muted)]">
                                    {{ __('No provider webhook notifications recorded yet.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-ere.dashboard-shell>
