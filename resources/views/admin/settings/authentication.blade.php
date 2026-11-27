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
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white border border-[#e7e7ea] text-[#1d1d1f] hover:bg-[#f5f5f7] text-xs font-semibold transition"
        >
            <span>🛡️</span>
            <span>{{ __('Security Watchdog') }}</span>
        </a>
        <a
            href="{{ route('login') }}"
            target="_blank"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white border border-[#e7e7ea] text-[#1d1d1f] hover:bg-[#f5f5f7] text-xs font-semibold transition"
        >
            <span>🔗</span>
            <span>{{ __('Preview Sign-In Page') }}</span>
        </a>
        <a
            href="{{ route('admin.dashboard') }}"
            class="inline-flex items-center gap-1.5 px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition"
        >
            <span>🏛️</span>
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
            <div class="rounded-2xl border border-[#315c50]/20 bg-[#dce8e2]/65 p-4 text-sm text-[#315c50] flex items-start gap-3">
                <span class="text-lg">✓</span>
                <div>
                    <strong class="font-semibold">{{ __('Configuration Saved') }}:</strong>
                    <span>{{ session('status') }}</span>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900 flex items-start gap-3">
                <span class="text-lg">⚠️</span>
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
        <div class="ere-panel p-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-[#e7e7ea]">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">{{ __('Currently Enforced Mode') }}</span>
                    <div class="flex flex-wrap items-center gap-3 mt-1.5">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold {{ $activeMode === 'password' ? 'bg-[#ece8df] text-[#1d1d1f] border border-[#e7e7ea]' : 'bg-[#dce8e2] text-[#315c50]' }}">
                            <span class="w-2 h-2 rounded-full {{ $activeMode === 'password' ? 'bg-[#1d1d1f]' : 'bg-[#315c50]' }}"></span>
                            <span>{{ $activeMode === 'password' ? __('Normal Login (Email & Password)') : __('OTP Login (Phone & One-Time Code)') }}</span>
                        </span>
                        <span class="text-xs text-[#6e6e73] font-mono">{{ __('Key') }}: auth_primary_mode</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-4 text-xs text-[#6e6e73]">
                    @if ($updatedAt)
                        <div>
                            <span>{{ __('Last Modified') }}:</span>
                            <strong class="text-[#1d1d1f]">{{ \Carbon\Carbon::parse($updatedAt)->toDayDateTimeString() }}</strong>
                        </div>
                    @endif
                    @if ($updatedByName)
                        <div>
                            <span>{{ __('Updated By') }}:</span>
                            <strong class="text-[#1d1d1f]">{{ $updatedByName }}</strong>
                        </div>
                    @endif
                </div>
            </div>

            <p class="text-xs text-[#6e6e73] mt-3 leading-relaxed">
                {{ __('Changing this setting changes the primary sign-in and sign-up method presented to all users on the platform. Server-side validation strictly enforces the selected method.') }}
            </p>
        </div>

        <!-- Mode Selection Form -->
        <form id="authModeForm" x-ref="authModeForm" method="POST" action="{{ route('admin.settings.authentication.update') }}" class="space-y-6">
            @csrf
            <input type="hidden" name="mode" :value="selectedMode">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                <!-- Option A: OTP Login Card -->
                <div
                    @click="selectedMode = 'otp'"
                    :class="selectedMode === 'otp' ? 'border-[#315c50] ring-2 ring-[#315c50]/20 bg-[#dce8e2]/25' : 'border-[#e7e7ea] hover:border-[#1d1d1f]/25 bg-white'"
                    class="rounded-[24px] border p-6 transition-all duration-200 cursor-pointer relative flex flex-col justify-between"
                >
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-3">
                                <span class="w-10 h-10 rounded-2xl bg-[#dce8e2] text-[#315c50] flex items-center justify-center text-xl shrink-0">📱</span>
                                <div>
                                    <h3 class="text-base font-semibold text-[#1d1d1f]">{{ __('Option A — OTP Login') }}</h3>
                                    <span class="text-xs text-[#6e6e73]">{{ __('Phone Number & 6-Digit Verification Code') }}</span>
                                </div>
                            </div>

                            <input
                                type="radio"
                                value="otp"
                                x-model="selectedMode"
                                class="w-5 h-5 text-[#315c50] border-[#e7e7ea] focus:ring-[#315c50]"
                            >
                        </div>

                        <p class="text-xs text-[#6e6e73] leading-relaxed">
                            {{ __('Users authenticate using their registered Ethiopian mobile number (Ethio Telecom 09 or Safaricom 07). A 6-digit cryptographic verification code is sent via the configured SMS gateway.') }}
                        </p>

                        <div class="space-y-2 pt-2 border-t border-[#e7e7ea] text-xs">
                            <span class="font-semibold text-[#1d1d1f] block text-[11px] uppercase tracking-wider">{{ __('Included Capabilities') }}:</span>
                            <ul class="space-y-1.5 text-[#6e6e73]">
                                <li class="flex items-center gap-2">
                                    <span class="text-[#315c50] font-bold">✓</span>
                                    <span>{{ __('National phone prefix support (+251)') }}</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-[#315c50] font-bold">✓</span>
                                    <span>{{ __('Keyed-HMAC constant-time verification') }}</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-[#315c50] font-bold">✓</span>
                                    <span>{{ __('Single-use challenges with 10-minute expiry') }}</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-[#315c50] font-bold">✓</span>
                                    <span>{{ __('Per-phone and IP brute-force rate limiting') }}</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-[#315c50] font-bold">✓</span>
                                    <span>{{ __('Seamless zero-password phone onboarding') }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="mt-6 pt-4 border-t border-[#e7e7ea] flex items-center justify-between">
                        @if ($activeMode === 'otp')
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#315c50]">
                                <span class="w-2 h-2 rounded-full bg-[#315c50]"></span>
                                <span>{{ __('Currently Active Mode') }}</span>
                            </span>
                        @else
                            <span class="text-xs text-[#6e6e73]">{{ __('Standby Option') }}</span>
                        @endif
                        <span class="text-[11px] font-mono text-[#6e6e73]">mode: otp</span>
                    </div>
                </div>

                <!-- Option B: Normal Login Card -->
                <div
                    @click="selectedMode = 'password'"
                    :class="selectedMode === 'password' ? 'border-[#315c50] ring-2 ring-[#315c50]/20 bg-[#dce8e2]/25' : 'border-[#e7e7ea] hover:border-[#1d1d1f]/25 bg-white'"
                    class="rounded-[24px] border p-6 transition-all duration-200 cursor-pointer relative flex flex-col justify-between"
                >
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-3">
                                <span class="w-10 h-10 rounded-2xl bg-[#ece8df] text-[#1d1d1f] flex items-center justify-center text-xl shrink-0">✉️</span>
                                <div>
                                    <h3 class="text-base font-semibold text-[#1d1d1f]">{{ __('Option B — Normal Login') }}</h3>
                                    <span class="text-xs text-[#6e6e73]">{{ __('Email Address & Secure Password') }}</span>
                                </div>
                            </div>

                            <input
                                type="radio"
                                value="password"
                                x-model="selectedMode"
                                class="w-5 h-5 text-[#315c50] border-[#e7e7ea] focus:ring-[#315c50]"
                            >
                        </div>

                        <p class="text-xs text-[#6e6e73] leading-relaxed">
                            {{ __('Users authenticate using their registered email address and password. Features split-screen luxury presentation, password visibility toggle, remember-me sessions, and secure recovery.') }}
                        </p>

                        <div class="space-y-2 pt-2 border-t border-[#e7e7ea] text-xs">
                            <span class="font-semibold text-[#1d1d1f] block text-[11px] uppercase tracking-wider">{{ __('Included Capabilities') }}:</span>
                            <ul class="space-y-1.5 text-[#6e6e73]">
                                <li class="flex items-center gap-2">
                                    <span class="text-[#315c50] font-bold">✓</span>
                                    <span>{{ __('Email & password credential authentication') }}</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-[#315c50] font-bold">✓</span>
                                    <span>{{ __('Bcrypt password hashing (Laravel Default)') }}</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-[#315c50] font-bold">✓</span>
                                    <span>{{ __('Remember Me encrypted persistent token') }}</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-[#315c50] font-bold">✓</span>
                                    <span>{{ __('Expiring email password-recovery workflow') }}</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-[#315c50] font-bold">✓</span>
                                    <span>{{ __('User enumeration protection & rate limiting') }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="mt-6 pt-4 border-t border-[#e7e7ea] flex items-center justify-between">
                        @if ($activeMode === 'password')
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#315c50]">
                                <span class="w-2 h-2 rounded-full bg-[#315c50]"></span>
                                <span>{{ __('Currently Active Mode') }}</span>
                            </span>
                        @else
                            <span class="text-xs text-[#6e6e73]">{{ __('Standby Option') }}</span>
                        @endif
                        <span class="text-[11px] font-mono text-[#6e6e73]">mode: password</span>
                    </div>
                </div>

            </div>

            <!-- Action Bar -->
            @if ($canManage)
                <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-[#e7e7ea]">
                    <p class="text-xs text-[#6e6e73]">
                        {{ __('Only platform super-administrators and security officers can commit changes to authentication modes.') }}
                    </p>

                    <button
                        type="button"
                        @click="submitForm()"
                        class="px-6 py-3 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold text-xs tracking-wide transition-all duration-200 flex items-center gap-2 cursor-pointer"
                    >
                        <span>💾</span>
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
            class="fixed inset-0 z-50 overflow-y-auto bg-[#1d1d1f]/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div
                @click.away="confirmModalOpen = false"
                class="ere-panel max-w-lg w-full p-7 text-left shadow-2xl space-y-5"
            >
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-[#ece8df] text-[#1d1d1f] flex items-center justify-center text-2xl font-bold shrink-0">
                        ⚠️
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-[#1d1d1f]">
                            {{ __('Confirm Authentication Mode Switch') }}
                        </h3>
                        <p class="text-xs text-[#6e6e73]">
                            {{ __('This impacts how every visitor and tenant signs in.') }}
                        </p>
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] text-xs text-[#1d1d1f] space-y-2">
                    <p>
                        <span>{{ __('You are about to switch the platform authentication method from') }}</span>
                        <strong class="text-[#1d1d1f]" x-text="initialMode === 'otp' ? 'OTP Login' : 'Normal Password Login'"></strong>
                        <span>{{ __('to') }}</span>
                        <strong class="text-[#315c50]" x-text="selectedMode === 'otp' ? 'OTP Login (Phone)' : 'Normal Login (Email & Password)'"></strong>.
                    </p>
                    <p class="text-[#6e6e73]">
                        {{ __('Existing user accounts, roles, and administrator sessions will remain preserved and uninterrupted.') }}
                    </p>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button
                        type="button"
                        @click="confirmModalOpen = false"
                        class="px-5 py-2.5 rounded-full border border-[#e7e7ea] bg-white text-[#1d1d1f] hover:bg-[#f5f5f7] text-xs font-semibold cursor-pointer"
                    >
                        {{ __('Cancel') }}
                    </button>
                    <button
                        type="submit"
                        form="authModeForm"
                        @click="confirmModalOpen = false"
                        class="px-6 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold text-xs transition cursor-pointer"
                    >
                        {{ __('Yes, Apply Changes') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
