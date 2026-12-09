<x-app-layout>
    <div class="min-h-[calc(100vh-10rem)] bg-[var(--bg)] text-[var(--ink)] flex items-center justify-center py-6 sm:py-10 px-4 sm:px-6 lg:px-8 relative overflow-hidden">

        @php
            $authMode = $authMode ?? \App\Domains\Administration\Services\AuthenticationModeService::getActiveMode();
            $googleClientId = config('services.google.client_id');
            $facebookClientId = config('services.facebook.client_id');
            $hasSocialLogin = !empty($googleClientId) || !empty($facebookClientId);
        @endphp

        <!-- Split-Screen Architectural Showcase Frame -->
        <div class="haven-reveal w-full max-w-[1400px] mx-auto rounded-[28px] bg-[var(--surface)] border border-[var(--line)] shadow-[0_20px_60px_rgba(14,34,56,0.12)] overflow-hidden grid grid-cols-1 lg:grid-cols-12 min-h-[640px]">
            
            <!-- Left Column: Form & Interaction (45% / 5 cols on lg) -->
            <div class="lg:col-span-5 p-6 sm:p-8 lg:p-10 flex flex-col justify-between space-y-6 bg-[var(--surface)]">
                <div>
                    <!-- Header Badges -->
                    <div class="flex items-center justify-between mb-4">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-semibold bg-[var(--accent-soft)] text-[var(--accent)]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[var(--accent)] animate-pulse"></span>
                            <span>{{ $authMode === 'password' ? 'Verified Account Access' : 'Ethiopia Verified Identity' }}</span>
                        </div>
                        <span class="text-[11px] font-mono text-[var(--muted)]">{{ $authMode === 'password' ? 'Email / Password Gate' : 'Fayda / Telecom Gate' }}</span>
                    </div>

                    <!-- Title & Tagline -->
                    <div class="space-y-1.5 mb-6">
                        <h1 class="font-display text-3xl sm:text-4xl text-[var(--ink)] font-semibold tracking-tight">
                            {{ $authMode === 'password' ? __('auth.welcome_back') : (__('auth.sign') ?: 'Sign in or Create Account') }}
                        </h1>
                        <p class="text-xs sm:text-sm text-[var(--muted)] leading-relaxed">
                            {{ $authMode === 'password' ? __('auth.welcome_subtitle') : 'Use your Ethio Telecom (09...) or Safaricom Ethiopia (07...) number.' }}
                        </p>
                    </div>

                    <!-- Status or Flash Alerts -->
                    @if (session('status'))
                        <div class="p-3.5 mb-4 rounded-[14px] bg-[var(--accent-soft)] border border-[var(--accent)]/25 text-xs font-semibold text-[var(--accent)]">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if (session('info'))
                        <div class="p-3.5 mb-4 rounded-[14px] bg-[var(--surface-2)] border border-[var(--line)] text-xs font-semibold text-[var(--ink)]">
                            {{ session('info') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="p-3.5 mb-4 rounded-[14px] bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/40 text-xs font-semibold text-rose-800 dark:text-rose-200">
                            <ul class="list-disc list-inside space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Conditional Social Login: Only render if genuinely configured in services/env --}}
                    @if($hasSocialLogin)
                        <div class="space-y-3 mb-5">
                            <div class="grid grid-cols-2 gap-3">
                                @if(!empty($googleClientId))
                                    <a href="{{ url('/auth/google') }}" class="flex items-center justify-center gap-2 py-2.5 px-4 rounded-full bg-[var(--surface-2)] border border-[var(--line)] hover:bg-[var(--accent-soft)] text-xs font-medium text-[var(--ink)] transition">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24"><path fill="#EA4335" d="M12 5c1.6 0 3 .6 4.1 1.6l3.1-3.1C17.3 1.7 14.8 1 12 1 7.5 1 3.7 3.6 1.9 7.3l3.7 2.9C6.5 7.4 9 5 12 5z"/><path fill="#4285F4" d="M23.5 12.3c0-.8-.1-1.6-.2-2.3H12v4.5h6.5c-.3 1.5-1.1 2.8-2.4 3.7l3.7 2.9c2.2-2 3.7-5 3.7-8.8z"/><path fill="#FBBC05" d="M5.6 14.8c-.2-.7-.4-1.5-.4-2.3s.1-1.6.4-2.3L1.9 7.3C.7 9.7 0 12 0 14.5s.7 4.8 1.9 7.2l3.7-2.9z"/><path fill="#34A853" d="M12 24c3.2 0 6-1.1 8-3l-3.7-2.9c-1.1.7-2.5 1.2-4.3 1.2-3 0-5.5-2.4-6.4-5.2L1.9 17C3.7 20.7 7.5 24 12 24z"/></svg>
                                        <span>Google</span>
                                    </a>
                                @endif
                                @if(!empty($facebookClientId))
                                    <a href="{{ url('/auth/facebook') }}" class="flex items-center justify-center gap-2 py-2.5 px-4 rounded-full bg-[var(--surface-2)] border border-[var(--line)] hover:bg-[var(--accent-soft)] text-xs font-medium text-[var(--ink)] transition">
                                        <svg class="w-4 h-4 fill-[#1877F2]" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                                        <span>Facebook</span>
                                    </a>
                                @endif
                            </div>
                            <div class="relative flex items-center justify-center">
                                <div class="border-t border-[var(--line)] w-full"></div>
                                <span class="bg-[var(--surface)] px-3 text-[10px] font-bold uppercase tracking-wider text-[var(--muted)] shrink-0">{{ __('auth.or_continue_with') }}</span>
                            </div>
                        </div>
                    @endif

                    {{-- MODE 1: Conventional Email & Password Login --}}
                    @if($authMode === 'password')
                        <form
                            method="POST"
                            action="{{ route('login.store') }}"
                            x-data="{ showPass: false, loading: false }"
                            @submit="loading = true"
                            class="space-y-4"
                        >
                            @csrf

                            <!-- Flexible Identifier Input (Email, Phone, or Username) -->
                            <div class="space-y-1.5">
                                <label for="login_email" class="block text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">
                                    {{ __('auth.login_identifier_label') }}
                                </label>
                                <input
                                    id="login_email"
                                    name="email"
                                    type="text"
                                    inputmode="text"
                                    required
                                    autocomplete="username"
                                    autocapitalize="none"
                                    value="{{ old('email') }}"
                                    placeholder="name@example.com, 09..., or username"
                                    class="haven-input px-4 py-3 text-sm"
                                >
                                <p class="text-[11px] text-[var(--muted)] leading-tight">
                                    {{ __('auth.login_identifier_hint') }}
                                </p>
                            </div>

                            <!-- Password Input with Show/Hide Toggle -->
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <label for="login_password" class="block text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">
                                        {{ __('auth.password') }}
                                    </label>
                                    <a href="{{ route('password.request') }}" class="text-xs text-[var(--accent)] hover:underline font-medium">
                                        {{ __('auth.forgot_password') }}
                                    </a>
                                </div>
                                <div class="relative">
                                    <input
                                        id="login_password"
                                        name="password"
                                        :type="showPass ? 'text' : 'password'"
                                        required
                                        autocomplete="current-password"
                                        placeholder="••••••••"
                                        class="haven-input px-4 py-3 pr-11 text-sm font-mono"
                                    >
                                    <button
                                        type="button"
                                        @click="showPass = !showPass"
                                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-[var(--muted)] hover:text-[var(--ink)] transition cursor-pointer"
                                        tabindex="-1"
                                        aria-label="Toggle password visibility"
                                    >
                                        <svg x-show="!showPass" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <svg x-show="showPass" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Remember Me Checkbox -->
                            <div class="flex items-center justify-between pt-1">
                                <label class="inline-flex items-center gap-2 cursor-pointer">
                                    <input
                                        id="remember"
                                        name="remember"
                                        type="checkbox"
                                        class="rounded border-[var(--line)] bg-[var(--surface)] accent-[var(--accent)] text-[var(--accent)] focus:ring-[var(--accent)]"
                                    >
                                    <span class="text-xs text-[var(--muted)]">{{ __('auth.remember_me') }}</span>
                                </label>
                            </div>

                            <!-- Submit Button -->
                            <button
                                type="submit"
                                :disabled="loading"
                                class="btn btn-primary w-full justify-center py-3.5 text-sm cursor-pointer disabled:opacity-50"
                            >
                                <span x-show="loading" class="inline-block animate-spin">&#9696;</span>
                                <span x-text="loading ? 'Authenticating...' : @js(__('auth.login_submit'))">{{ __('auth.login_submit') }}</span>
                            </button>

                            <!-- Switch to Sign Up -->
                            <div class="pt-3 text-center text-xs text-[var(--muted)]">
                                <span>{{ __("auth.dont_have_account") }}</span>
                                <a href="{{ route('register') }}" class="text-[var(--accent)] font-semibold hover:underline ml-1">
                                    {{ __('auth.sign_up') }}
                                </a>
                            </div>
                        </form>
                    @else
                        {{-- MODE 2: Phone Number + 6-Digit OTP Verification --}}
                        <div
                            x-data="{
                                step: 'phone',
                                phone: '',
                                name: '',
                                selectedRole: 'buyer',
                                otpDigits: ['', '', '', '', '', ''],
                                countdown: 0,
                                loading: false,
                                errorMessage: '',
                                debugCode: null,
                                startCountdown() {
                                    this.countdown = 60;
                                    const timer = setInterval(() => {
                                        if (this.countdown > 0) this.countdown--;
                                        else clearInterval(timer);
                                    }, 1000);
                                },
                                async requestOtp() {
                                    this.errorMessage = '';
                                    this.loading = true;
                                    try {
                                        const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content');
                                        const res = await fetch('{{ url('/auth/otp/send') }}', {
                                            method: 'POST',
                                            headers: {
                                                'Content-Type': 'application/json',
                                                'Accept': 'application/json',
                                                'X-CSRF-TOKEN': token
                                            },
                                            body: JSON.stringify({ phone: this.phone, purpose: 'login' })
                                        });
                                        const data = await res.json();
                                        if (!res.ok) {
                                            this.errorMessage = data.message || (data.errors?.phone ? data.errors.phone[0] : 'Failed to send OTP code.');
                                            this.loading = false;
                                            return;
                                        }
                                        if (data.debug_code) {
                                            this.debugCode = data.debug_code;
                                        }
                                        this.step = 'otp';
                                        this.startCountdown();
                                        this.$nextTick(() => {
                                            if (this.$refs.otp_0) this.$refs.otp_0.focus();
                                        });
                                    } catch (e) {
                                        this.errorMessage = 'Network error while requesting verification code.';
                                    } finally {
                                        this.loading = false;
                                    }
                                },
                                fillDebugCode() {
                                    if (this.debugCode) {
                                        const digits = this.debugCode.split('');
                                        this.otpDigits = digits;
                                    }
                                },
                                handleOtpInput(index, event) {
                                    const val = event.target.value.replace(/\D/g, '');
                                    this.otpDigits[index] = val.slice(-1);
                                    if (val && index < 5) {
                                        this.$refs['otp_' + (index + 1)].focus();
                                    }
                                },
                                handleBackspace(index, event) {
                                    if (!this.otpDigits[index] && index > 0) {
                                        this.$refs['otp_' + (index - 1)].focus();
                                    }
                                }
                            }"
                            class="space-y-4"
                        >
                            <!-- Error banner -->
                            <div x-show="errorMessage" x-cloak class="p-3.5 rounded-[14px] bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/40 text-xs font-semibold text-rose-800 dark:text-rose-200" x-text="errorMessage"></div>

                            <!-- Step 1: Role Selection & Phone Input -->
                            <form x-show="step === 'phone'" @submit.prevent="requestOtp()" class="space-y-4">
                                <!-- Unified Account Capsule -->
                                <div class="rounded-[18px] bg-[var(--surface-2)] border border-[var(--line)] p-4 space-y-2.5">
                                    <div class="flex items-center gap-2">
                                        <span class="text-[var(--accent)] text-sm">🏛️</span>
                                        <p class="text-[11px] font-bold text-[var(--ink)] uppercase tracking-wider">Unified Real Estate Account</p>
                                    </div>
                                    <p class="text-[11px] text-[var(--muted)] leading-relaxed">
                                        One verified account gives you complete access to browse, buy, rent, host short stays, or publish property listings anytime.
                                    </p>
                                    
                                    <div>
                                        <span class="block text-[10px] font-bold uppercase tracking-wider text-[var(--muted)] mb-1.5">Primary Starting Interest (Optional)</span>
                                        <div class="grid grid-cols-3 gap-1.5">
                                            <button
                                                type="button"
                                                @click="selectedRole = 'buyer'"
                                                :class="selectedRole === 'buyer' ? 'bg-[var(--accent-soft)] text-[var(--accent)] font-bold border-[var(--accent)]/40' : 'bg-[var(--surface)] text-[var(--muted)] border-[var(--line)] hover:text-[var(--ink)] font-medium'"
                                                class="border rounded-full py-2 px-1.5 text-center text-[11px] transition duration-200 cursor-pointer"
                                            >
                                                🏠 {{ __('auth.role_buyer') ?: 'Buyer / Tenant' }}
                                            </button>
                                            <button
                                                type="button"
                                                @click="selectedRole = 'property_owner'"
                                                :class="selectedRole === 'property_owner' ? 'bg-[var(--accent-soft)] text-[var(--accent)] font-bold border-[var(--accent)]/40' : 'bg-[var(--surface)] text-[var(--muted)] border-[var(--line)] hover:text-[var(--ink)] font-medium'"
                                                class="border rounded-full py-2 px-1.5 text-center text-[11px] transition duration-200 cursor-pointer"
                                            >
                                                🔑 {{ __('auth.role_owner') ?: 'Owner / Host' }}
                                            </button>
                                            <button
                                                type="button"
                                                @click="selectedRole = 'agent'"
                                                :class="selectedRole === 'agent' ? 'bg-[var(--accent-soft)] text-[var(--accent)] font-bold border-[var(--accent)]/40' : 'bg-[var(--surface)] text-[var(--muted)] border-[var(--line)] hover:text-[var(--ink)] font-medium'"
                                                class="border rounded-full py-2 px-1.5 text-center text-[11px] transition duration-200 cursor-pointer"
                                            >
                                                💼 {{ __('auth.role_agent') ?: 'Agent / Broker' }}
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Full Name Field -->
                                <div class="space-y-1">
                                    <label for="name_input" class="block text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">{{ __('auth.full_name') }}</label>
                                    <input
                                        id="name_input"
                                        type="text"
                                        x-model="name"
                                        placeholder="e.g. Abebe Bikila"
                                        class="haven-input px-4 py-2.5 text-sm"
                                    >
                                </div>

                                <!-- Phone Field with Country Code -->
                                <div class="space-y-1">
                                    <label for="phone" class="block text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">{{ __('auth.mobile_number') }}</label>
                                    <div class="flex rounded-[14px] border border-[var(--line)] bg-[var(--surface-2)] focus-within:bg-[var(--surface)] focus-within:border-[var(--accent)] focus-within:ring-1 focus-within:ring-[var(--accent-soft)] overflow-hidden transition">
                                        <span class="inline-flex items-center px-3.5 bg-[var(--accent-soft)] text-[var(--accent)] text-xs font-bold border-r border-[var(--line)] font-mono">
                                            🇪🇹 +251
                                        </span>
                                        <input
                                            id="phone"
                                            type="tel"
                                            x-model="phone"
                                            required
                                            placeholder="911 234 567 or 711 234 567"
                                            class="w-full px-4 py-2.5 text-sm border-0 bg-transparent text-[var(--ink)] placeholder:text-[var(--muted)]/70 focus:ring-0 focus:outline-none font-mono"
                                        >
                                    </div>
                                    <p class="text-[11px] text-[var(--muted)]">Supports all Ethio Telecom (09) and Safaricom Ethiopia (07) numbers.</p>
                                </div>

                                <!-- Primary CTA Button -->
                                <button
                                    type="submit"
                                    :disabled="loading"
                                    class="btn btn-primary w-full justify-center py-3.5 text-sm cursor-pointer disabled:opacity-50"
                                >
                                    <span x-show="loading" class="inline-block animate-spin">&#9696;</span>
                                    <span x-text="loading ? @js(__('auth.sending_code')) : @js(__('auth.send_verification_code'))">{{ __('auth.send_verification_code') }}</span>
                                </button>
                            </form>

                            <!-- Step 2: 6-Digit OTP Verification -->
                            <form x-show="step === 'otp'" x-cloak method="POST" action="{{ url('/auth/otp/verify') }}" class="space-y-4">
                                @csrf
                                <input type="hidden" name="phone" :value="phone">
                                <input type="hidden" name="name" :value="name">
                                <input type="hidden" name="role" :value="selectedRole">
                                <input type="hidden" name="code" :value="otpDigits.join('')">

                                <!-- Sent Code Confirmation Bar -->
                                <div class="flex items-center justify-between text-xs text-[var(--muted)] bg-[var(--surface-2)] p-3.5 rounded-[14px] border border-[var(--line)]">
                                    <div>
                                        <span>Verification code sent to <strong class="text-[var(--ink)] font-mono"><span x-text="phone"></span></strong></span>
                                        <div x-show="debugCode" class="mt-1 text-[var(--accent)] font-mono text-[11px] font-bold">
                                            Demo Code: <span x-text="debugCode" class="text-[var(--ink)]"></span>
                                            <button type="button" @click="fillDebugCode()" class="underline ml-1 text-[var(--accent)] hover:text-[var(--ink)] cursor-pointer">(Auto-fill)</button>
                                        </div>
                                    </div>
                                    <button type="button" @click="step = 'phone'" class="px-2.5 py-1 text-xs text-[var(--accent)] hover:underline font-medium cursor-pointer">Change</button>
                                </div>

                                <!-- 6-Digit OTP Input Grid -->
                                <div class="space-y-2">
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">{{ __('auth.enter_code') }}</label>
                                    <div class="grid grid-cols-6 gap-2">
                                        <template x-for="(digit, idx) in otpDigits" :key="idx">
                                            <input
                                                type="text"
                                                inputmode="numeric"
                                                maxlength="1"
                                                :x-ref="'otp_' + idx"
                                                :value="otpDigits[idx]"
                                                @input="handleOtpInput(idx, $event)"
                                                @keydown.backspace="handleBackspace(idx, $event)"
                                                class="w-full h-12 text-center text-xl font-bold font-mono rounded-[14px] bg-[var(--surface-2)] border border-[var(--line)] text-[var(--ink)] focus:bg-[var(--surface)] focus:border-[var(--accent)] focus:ring-1 focus:ring-[var(--accent-soft)] focus:outline-none transition"
                                            >
                                        </template>
                                    </div>
                                </div>

                                <!-- Verify Button -->
                                <button
                                    type="submit"
                                    :disabled="otpDigits.join('').length !== 6"
                                    class="btn btn-primary w-full justify-center py-3.5 text-sm cursor-pointer disabled:opacity-50"
                                >
                                    {{ __('auth.verify_and_authenticate') }}
                                </button>

                                <!-- Resend Controls -->
                                <div class="text-center text-xs text-[var(--muted)] pt-2 border-t border-[var(--line)]">
                                    <span x-show="countdown > 0">{{ __('auth.resend_code_in') }} <strong class="text-[var(--ink)] font-mono" x-text="countdown"></strong>s</span>
                                    <button
                                        type="button"
                                        x-show="countdown === 0"
                                        @click="requestOtp()"
                                        class="text-[var(--accent)] font-semibold hover:underline cursor-pointer"
                                    >
                                        {{ __('auth.resend_code') }}
                                    </button>
                                </div>
                            </form>
                        </div>

                        {{-- Staff & Internal Team Dedicated Login Gateway --}}
                        <div x-data="{ openStaffLogin: false }" class="mt-4 pt-3 border-t border-[var(--line)]">
                            <button
                                type="button"
                                @click="openStaffLogin = !openStaffLogin"
                                class="w-full flex items-center justify-between text-xs text-[var(--accent)] hover:text-[var(--ink)] transition py-1 font-semibold"
                            >
                                <span class="flex items-center gap-1.5">
                                    <span>🔑</span>
                                    <span>{{ __('staff.staff_login') }}</span>
                                </span>
                                <span x-text="openStaffLogin ? '▲' : '▼'" class="text-[10px]"></span>
                            </button>

                            <div x-show="openStaffLogin" x-cloak class="mt-3 p-4 rounded-[18px] bg-[var(--surface-2)] border border-[var(--line)] space-y-3" x-transition>
                                <p class="text-[11px] text-[var(--muted)] leading-relaxed">
                                    {{ __('staff.staff_login_hint') }}
                                </p>
                                <form method="POST" action="{{ route('login.store') }}" class="space-y-3">
                                    @csrf
                                    <div>
                                        <label class="block text-[11px] font-semibold text-[var(--ink)] mb-1">Work Email or Staff Identifier</label>
                                        <input
                                            type="text"
                                            name="email"
                                            required
                                            placeholder="employee@ethioclick.et"
                                            class="haven-input text-xs px-3 py-2"
                                        >
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-[var(--ink)] mb-1">Temporary or Permanent Password</label>
                                        <input
                                            type="password"
                                            name="password"
                                            required
                                            placeholder="Enter your password"
                                            class="haven-input text-xs px-3 py-2 font-mono"
                                        >
                                    </div>
                                    <button
                                        type="submit"
                                        class="btn btn-primary haven-btn-press w-full justify-center py-2.5 text-xs cursor-pointer"
                                    >
                                        Sign In with Work Credentials
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Bottom Security Assurance Footer -->
                <div class="pt-4 border-t border-[var(--line)] flex items-center justify-between text-[11px] text-[var(--muted)]">
                    <span class="flex items-center gap-1.5">
                        <span>🔒</span>
                        <span>256-Bit Encrypted Session</span>
                    </span>
                    <span>Proclamation No. 1357/2024</span>
                </div>
            </div>

            <!-- Right Column: Architectural Navy Luxury Showcase (55% / 7 cols on lg) -->
            <div class="hidden lg:flex lg:col-span-7 relative bg-[#0e2238] overflow-hidden p-8 lg:p-12 flex-col justify-between border-l border-[var(--line)] text-white">
                <!-- Background Image & Navy Vignette -->
                <div class="absolute inset-0 z-0">
                    <img
                        src="{{ asset('images/auth/showcase-architecture.webp') }}"
                        alt="Ethiopian Luxury Architecture"
                        class="w-full h-full object-cover object-center filter brightness-[0.70] contrast-[1.05]"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-[#091829] via-[#0e2238]/65 to-transparent"></div>
                </div>

                <!-- Top Architectural Badges -->
                <div class="relative z-10 flex items-center justify-between">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-white/15 backdrop-blur-md text-white border border-white/20">
                        <span class="w-2 h-2 rounded-full bg-[#ff8e66] animate-pulse"></span>
                        <span>Addis Ababa Luxury Estates</span>
                    </span>
                    <span class="px-3 py-1 rounded-full text-[11px] font-mono text-white/85 bg-black/45 backdrop-blur-md border border-white/15">
                        Bole • Old Airport • Kazanchis
                    </span>
                </div>

                <!-- Center Editorial Statement -->
                <div class="relative z-10 my-auto py-6 max-w-lg">
                    <div class="space-y-4">
                        <div class="inline-flex items-center gap-2 text-xs font-bold text-[#ff8e66] tracking-wider uppercase">
                            <span>🏛️</span>
                            <span>The National Real Estate Exchange</span>
                        </div>
                        <h2 class="font-display text-3xl xl:text-4xl text-white font-semibold leading-tight tracking-tight drop-shadow-md">
                            Find your sanctuary in the heart of Ethiopia.
                        </h2>
                        <p class="text-sm text-white/80 leading-relaxed drop-shadow">
                            Verified luxury villas, modern penthouses, and diaspora escrow-protected developments across Addis Ababa, backed by federal legal escrow and National Bank directives.
                        </p>
                    </div>

                    <!-- Highlight Badges -->
                    <div class="mt-6 flex flex-wrap gap-2.5">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-black/50 backdrop-blur-md text-white/90 text-xs border border-white/15">
                            <span>🛡️</span>
                            <span>Diaspora Escrow Protected</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-black/50 backdrop-blur-md text-white/90 text-xs border border-white/15">
                            <span>⚖️</span>
                            <span>Fayda ID &amp; Deed Verified</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-black/50 backdrop-blur-md text-white/90 text-xs border border-white/15">
                            <span>⭐</span>
                            <span>4.9/5 from 2,400+ Investors</span>
                        </span>
                    </div>
                </div>

                <!-- Floating Bottom Glass Capsule -->
                <div class="relative z-10 rounded-[20px] bg-black/55 backdrop-blur-md border border-white/15 p-4 flex items-center justify-between text-xs text-white">
                    <div>
                        <div class="text-[11px] font-medium text-white/70">Featured Prime Residence</div>
                        <div class="font-semibold text-white text-sm">Skyline Penthouse • Bole Atlas</div>
                    </div>
                    <div class="text-right">
                        <div class="text-[11px] font-mono text-[#ff8e66]">Verified Title Deed</div>
                        <div class="font-mono font-bold text-white">ETB 45,000,000</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
