<x-ere.dashboard-shell
    :title="__('Authentication Settings & Mode Governance')"
    :subtitle="__('Select the platform primary authentication method: Phone Number with OTP or Conventional Email & Password.')"
    activeWorkspace="admin"
    activeNav="admin_auth_settings"
    :breadcrumbs="[
        ['label' => __('Dashboard'), 'url' => route('dashboard')],
        ['label' => __('Admin Intelligence'), 'url' => route('admin.dashboard')],
        ['label' => __('Authentication Settings')]
    ]"
>
    <x-slot:actions>
        <a
            href="{{ route('admin.security') }}"
            class="btn haven-btn-press inline-flex items-center gap-1.5"
        >
            <x-ere.icon name="shield-check" />
            <span>{{ __('Security Watchdog') }}</span>
        </a>
        <a
            href="{{ route('login') }}"
            target="_blank"
            class="btn haven-btn-press inline-flex items-center gap-1.5"
        >
            <x-ere.icon name="link" />
            <span>{{ __('Preview Sign-In Page') }}</span>
        </a>
        <a
            href="{{ route('admin.dashboard') }}"
            class="btn btn-primary haven-btn-press inline-flex items-center gap-1.5"
        >
            <x-ere.icon name="landmark" />
            <span>{{ __('Admin Dashboard') }}</span>
        </a>
    </x-slot:actions>

    <div
        class="space-y-6"
        x-data="{
            selectedMode: '{{ $activeMode }}',
            initialMode: '{{ $activeMode }}',
            confirmModalOpen: false,
            submitForm() {
                if (this.selectedMode !== this.initialMode) {
                    this.confirmModalOpen = true;
                } else {
                    this.$refs.authModeForm.submit();
                }
            }
        }"
    >
        @if (session('status'))
            <div class="rounded-2xl border border-[var(--accent)]/20 bg-[var(--accent-soft)]/65 p-4 text-sm text-[var(--accent)] flex items-start gap-3 haven-fade">
                <span class="mt-0.5 shrink-0 inline-flex"><x-ere.icon name="check" /></span>
                <div>
                    <strong class="font-semibold">{{ __('Configuration Saved') }}:</strong>
                    <span>{{ session('status') }}</span>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 dark:border-rose-800/50 bg-rose-50 dark:bg-rose-950/30 p-4 text-sm text-rose-900 dark:text-rose-200 flex items-start gap-3 haven-fade">
                <span class="mt-0.5 shrink-0 inline-flex text-rose-600 dark:text-rose-400"><x-ere.icon name="alert-triangle" /></span>
                <div>
                    <strong class="font-semibold">{{ __('Action Required') }}:</strong>
                    <ul class="list-disc list-inside mt-1 text-xs space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <!-- Currently Enforced Authentication Overview Banner -->
        <div class="haven-card p-6 haven-reveal">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-[var(--line)]">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">{{ __('Currently Enforced Mode') }}</span>
                    <div class="flex flex-wrap items-center gap-3 mt-1.5">
                        <span class="{{ $activeMode === 'password' ? 'haven-pill-neutral' : 'haven-pill' }} inline-flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full {{ $activeMode === 'password' ? 'bg-[var(--ink)]' : 'bg-[var(--accent)]' }}"></span>
                            <span>{{ $activeMode === 'password' ? __('Normal Login (Email & Password)') : __('OTP Login (Phone & One-Time Code)') }}</span>
                        </span>
                        <span class="text-xs text-[var(--muted)] font-mono">{{ __('Key') }}: auth_primary_mode</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-4 text-xs text-[var(--muted)]">
                    @if ($updatedAt)
                        <div>
                            <span>{{ __('Last Modified') }}:</span>
                            <strong class="text-[var(--ink)]">{{ \Carbon\Carbon::parse($updatedAt)->toDayDateTimeString() }}</strong>
                        </div>
                    @endif
                    @if ($updatedByName)
                        <div>
                            <span>{{ __('Updated By') }}:</span>
                            <strong class="text-[var(--ink)]">{{ $updatedByName }}</strong>
                        </div>
                    @endif
                </div>
            </div>

            <p class="text-xs text-[var(--muted)] mt-3 leading-relaxed">
                {{ __('Changing this setting changes the primary sign-in and sign-up method presented to all users on the platform. Server-side validation strictly enforces the selected method.') }}
            </p>
        </div>

        <!-- Mode Selection Form -->
        <form id="authModeForm" x-ref="authModeForm" method="POST" action="{{ route('admin.settings.authentication.update') }}" class="space-y-6">
            @csrf
            <input type="hidden" name="mode" :value="selectedMode">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 haven-stagger">

                <!-- Option A: OTP Login Card -->
                <div
                    @click="selectedMode = 'otp'"
                    :class="selectedMode === 'otp' ? 'border-[var(--accent)] ring-2 ring-[var(--accent)]/20 bg-[var(--accent-soft)]/25' : 'border-[var(--line)] hover:border-[var(--line-strong)] bg-[var(--surface)]'"
                    class="rounded-[24px] border p-6 transition-all duration-200 cursor-pointer relative flex flex-col justify-between"
                >
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-3">
                                <span class="w-10 h-10 rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)] flex items-center justify-center shrink-0"><x-ere.icon name="smartphone" /></span>
                                <div>
                                    <h3 class="text-base font-semibold font-display text-[var(--ink)]">{{ __('Option A — OTP Login') }}</h3>
                                    <span class="text-xs text-[var(--muted)]">{{ __('Phone Number & 6-Digit Verification Code') }}</span>
                                </div>
                            </div>

                            <input
                                type="radio"
                                value="otp"
                                x-model="selectedMode"
                                class="w-5 h-5 text-[var(--accent)] border-[var(--line)] focus:ring-[var(--accent)]"
                            >
                        </div>

                        <p class="text-xs text-[var(--muted)] leading-relaxed">
                            {{ __('Users authenticate using their registered Ethiopian mobile number (Ethio Telecom 09 or Safaricom 07). A 6-digit cryptographic verification code is sent via the configured SMS gateway.') }}
                        </p>

                        <div class="space-y-2 pt-2 border-t border-[var(--line)] text-xs">
                            <span class="font-semibold text-[var(--ink)] block text-[11px] uppercase tracking-wider">{{ __('Included Capabilities') }}:</span>
                            <ul class="space-y-1.5 text-[var(--muted)]">
                                <li class="flex items-center gap-2">
                                    <span class="text-[var(--accent)] shrink-0 inline-flex"><x-ere.icon name="check" /></span>
                                    <span>{{ __('National phone prefix support (+251)') }}</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-[var(--accent)] shrink-0 inline-flex"><x-ere.icon name="check" /></span>
                                    <span>{{ __('Keyed-HMAC constant-time verification') }}</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-[var(--accent)] shrink-0 inline-flex"><x-ere.icon name="check" /></span>
                                    <span>{{ __('Single-use challenges with 10-minute expiry') }}</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-[var(--accent)] shrink-0 inline-flex"><x-ere.icon name="check" /></span>
                                    <span>{{ __('Per-phone and IP brute-force rate limiting') }}</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-[var(--accent)] shrink-0 inline-flex"><x-ere.icon name="check" /></span>
                                    <span>{{ __('Seamless zero-password phone onboarding') }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="mt-6 pt-4 border-t border-[var(--line)] flex items-center justify-between">
                        @if ($activeMode === 'otp')
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[var(--accent)]">
                                <span class="w-2 h-2 rounded-full bg-[var(--accent)]"></span>
                                <span>{{ __('Currently Active Mode') }}</span>
                            </span>
                        @else
                            <span class="text-xs text-[var(--muted)]">{{ __('Standby Option') }}</span>
                        @endif
                        <span class="text-[11px] font-mono text-[var(--muted)]">mode: otp</span>
                    </div>
                </div>

                <!-- Option B: Normal Login Card -->
                <div
                    @click="selectedMode = 'password'"
                    :class="selectedMode === 'password' ? 'border-[var(--accent)] ring-2 ring-[var(--accent)]/20 bg-[var(--accent-soft)]/25' : 'border-[var(--line)] hover:border-[var(--line-strong)] bg-[var(--surface)]'"
                    class="rounded-[24px] border p-6 transition-all duration-200 cursor-pointer relative flex flex-col justify-between"
                >
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-3">
                                <span class="w-10 h-10 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] text-[var(--ink)] flex items-center justify-center shrink-0"><x-ere.icon name="mail" /></span>
                                <div>
                                    <h3 class="text-base font-semibold font-display text-[var(--ink)]">{{ __('Option B — Normal Login') }}</h3>
                                    <span class="text-xs text-[var(--muted)]">{{ __('Email Address & Secure Password') }}</span>
                                </div>
                            </div>

                            <input
                                type="radio"
                                value="password"
                                x-model="selectedMode"
                                class="w-5 h-5 text-[var(--accent)] border-[var(--line)] focus:ring-[var(--accent)]"
                            >
                        </div>

                        <p class="text-xs text-[var(--muted)] leading-relaxed">
                            {{ __('Users authenticate using their registered email address and password. Features split-screen luxury presentation, password visibility toggle, remember-me sessions, and secure recovery.') }}
                        </p>

                        <div class="space-y-2 pt-2 border-t border-[var(--line)] text-xs">
                            <span class="font-semibold text-[var(--ink)] block text-[11px] uppercase tracking-wider">{{ __('Included Capabilities') }}:</span>
                            <ul class="space-y-1.5 text-[var(--muted)]">
                                <li class="flex items-center gap-2">
                                    <span class="text-[var(--accent)] shrink-0 inline-flex"><x-ere.icon name="check" /></span>
                                    <span>{{ __('Email & password credential authentication') }}</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-[var(--accent)] shrink-0 inline-flex"><x-ere.icon name="check" /></span>
                                    <span>{{ __('Bcrypt password hashing (Laravel Default)') }}</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-[var(--accent)] shrink-0 inline-flex"><x-ere.icon name="check" /></span>
                                    <span>{{ __('Remember Me encrypted persistent token') }}</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-[var(--accent)] shrink-0 inline-flex"><x-ere.icon name="check" /></span>
                                    <span>{{ __('Expiring email password-recovery workflow') }}</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-[var(--accent)] shrink-0 inline-flex"><x-ere.icon name="check" /></span>
                                    <span>{{ __('User enumeration protection & rate limiting') }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="mt-6 pt-4 border-t border-[var(--line)] flex items-center justify-between">
                        @if ($activeMode === 'password')
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[var(--accent)]">
                                <span class="w-2 h-2 rounded-full bg-[var(--accent)]"></span>
                                <span>{{ __('Currently Active Mode') }}</span>
                            </span>
                        @else
                            <span class="text-xs text-[var(--muted)]">{{ __('Standby Option') }}</span>
                        @endif
                        <span class="text-[11px] font-mono text-[var(--muted)]">mode: password</span>
                    </div>
                </div>

            </div>

            <!-- Action Bar -->
            @if ($canManage)
                <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-[var(--line)]">
                    <p class="text-xs text-[var(--muted)]">
                        {{ __('Only platform super-administrators and security officers can commit changes to authentication modes.') }}
                    </p>

                    <button
                        type="button"
                        @click="submitForm()"
                        class="btn btn-primary haven-btn-press inline-flex items-center gap-2"
                    >
                        <x-ere.icon name="save" />
                        <span>{{ __('Save Authentication Mode') }}</span>
                    </button>
                </div>
            @endif
        </form>

        <!-- Confirmation Modal -->
        <div
            x-show="confirmModalOpen"
            x-cloak
            @keydown.escape.window="confirmModalOpen = false"
            class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div
                @click.away="confirmModalOpen = false"
                class="haven-card max-w-lg w-full p-7 text-left shadow-2xl space-y-5 haven-modal-in"
            >
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                        <x-ere.icon name="alert-triangle" />
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold font-display text-[var(--ink)]">
                            {{ __('Confirm Authentication Mode Switch') }}
                        </h3>
                        <p class="text-xs text-[var(--muted)]">
                            {{ __('This impacts how every visitor and tenant signs in.') }}
                        </p>
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] text-xs text-[var(--ink)] space-y-2">
                    <p>
                        <span>{{ __('You are about to switch the platform authentication method from') }}</span>
                        <strong class="text-[var(--ink)]" x-text="initialMode === 'otp' ? 'OTP Login' : 'Normal Password Login'"></strong>
                        <span>{{ __('to') }}</span>
                        <strong class="text-[var(--accent)]" x-text="selectedMode === 'otp' ? 'OTP Login (Phone)' : 'Normal Login (Email & Password)'"></strong>.
                    </p>
                    <p class="text-[var(--muted)]">
                        {{ __('Existing user accounts, roles, and administrator sessions will remain preserved and uninterrupted.') }}
                    </p>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button
                        type="button"
                        @click="confirmModalOpen = false"
                        class="btn haven-btn-press"
                    >
                        {{ __('Cancel') }}
                    </button>
                    <button
                        type="submit"
                        form="authModeForm"
                        @click="confirmModalOpen = false"
                        class="btn btn-primary haven-btn-press"
                    >
                        {{ __('Yes, Apply Changes') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
