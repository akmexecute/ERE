<x-app-layout>
    <div class="min-h-[calc(100vh-10rem)] bg-[var(--bg)] text-[var(--ink)] flex items-center justify-center py-8 sm:py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden">

        <!-- Split-Screen Architectural Showcase Frame -->
        <div class="w-full max-w-[1400px] mx-auto haven-card haven-reveal overflow-hidden grid grid-cols-1 lg:grid-cols-12 min-h-[580px] shadow-xl">
            
            <!-- Left Column: OTP Challenge & Verification (45% / 5 cols on lg) -->
            <div class="lg:col-span-5 p-6 sm:p-8 lg:p-10 flex flex-col justify-between space-y-6 bg-[var(--surface)]">
                <div>
                    <!-- Header Badges -->
                    <div class="flex items-center justify-between mb-5">
                        <div class="haven-pill">
                            <span class="w-1.5 h-1.5 rounded-full bg-[var(--accent)] animate-pulse"></span>
                            <span>Ownership Verification</span>
                        </div>
                        <span class="text-[11px] font-mono text-[var(--muted)]">SMS Guard</span>
                    </div>

                    <!-- Title & Tagline -->
                    <div class="space-y-2 mb-6">
                        <h1 class="text-3xl sm:text-4xl text-[var(--ink)] font-bold tracking-tight font-display">
                            Confirm Account
                        </h1>
                        <p class="text-xs sm:text-sm text-[var(--muted)] leading-relaxed">
                            A verified account already exists for <span class="font-mono text-[var(--ink)] font-semibold">{{ $phone }}</span>. Please enter the 6-digit code sent to your phone to establish your password.
                        </p>
                    </div>

                    @if (session('status'))
                        <div class="p-3.5 mb-5 haven-card-muted bg-[var(--accent-soft)] border-[var(--accent)]/25 text-xs font-semibold text-[var(--accent)] haven-fade">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="p-3.5 mb-4 haven-card-muted bg-rose-500/10 border-rose-500/25 text-xs font-semibold text-rose-700 dark:text-rose-300 haven-fade">
                            <ul class="list-disc list-inside space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form
                        method="POST"
                        action="{{ route('register.claim.verify') }}"
                        x-data="{
                            otpDigits: ['', '', '', '', '', ''],
                            loading: false,
                            handleInput(index, event) {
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
                            },
                            getFullCode() {
                                return this.otpDigits.join('');
                            }
                        }"
                        @submit="loading = true"
                        class="space-y-5"
                    >
                        @csrf

                        <!-- Hidden combined code input -->
                        <input type="hidden" name="code" :value="getFullCode()">

                        <!-- 6-Digit Code Boxes -->
                        <div class="space-y-2.5">
                            <label class="block text-xs font-semibold text-[var(--muted)] text-center">
                                6-Digit SMS Verification Code
                            </label>
                            <div class="flex justify-center gap-2 sm:gap-2.5 py-2">
                                @for($i = 0; $i < 6; $i++)
                                    <input
                                        type="text"
                                        inputmode="numeric"
                                        maxlength="1"
                                        x-ref="otp_{{ $i }}"
                                        x-model="otpDigits[{{ $i }}]"
                                        @input="handleInput({{ $i }}, $event)"
                                        @keydown.backspace="handleBackspace({{ $i }}, $event)"
                                        class="haven-input w-10 h-12 sm:w-12 sm:h-14 text-center text-lg sm:text-xl font-bold font-mono px-0"
                                        autocomplete="one-time-code"
                                        {{ $i === 0 ? 'autofocus' : '' }}
                                    >
                                @endfor
                            </div>
                        </div>

                        <!-- Verify Submit Button -->
                        <button
                            type="submit"
                            :disabled="loading || getFullCode().length !== 6"
                            class="btn btn-primary w-full justify-center py-3.5 text-xs tracking-wide disabled:opacity-50 cursor-pointer haven-btn-press"
                        >
                            <x-ere.icon x-show="loading" x-cloak name="refresh-cw" class="animate-spin" />
                            <span x-text="loading ? 'Verifying...' : 'Verify &amp; Establish Password'">Verify &amp; Establish Password</span>
                        </button>
                    </form>

                    <!-- Resend Code Section -->
                    <div class="pt-4 flex items-center justify-between text-xs text-[var(--muted)] border-t border-[var(--line)] mt-5">
                        <span>Didn't receive the code?</span>
                        <form method="POST" action="{{ route('register.claim.resend') }}">
                            @csrf
                            <button type="submit" class="text-[var(--accent)] hover:underline font-semibold cursor-pointer">
                                Resend SMS Code
                            </button>
                        </form>
                    </div>

                    <!-- Cancel / Restart -->
                    <div class="pt-2.5 text-center text-xs text-[var(--muted)]">
                        <a href="{{ route('register') }}" class="text-[var(--ink)] hover:text-[var(--accent)] hover:underline font-medium">
                            &larr; Cancel and register with a different number
                        </a>
                    </div>
                </div>

                <!-- Bottom Security Assurance Footer -->
                <div class="pt-4 border-t border-[var(--line)] flex items-center justify-between text-[11px] text-[var(--muted)]">
                    <span class="flex items-center gap-1.5">
                        <x-ere.icon name="lock" />
                        <span>Fayda / Telecom SIM Bound</span>
                    </span>
                    <span class="text-[var(--accent)] font-mono font-medium">Proclamation 1357/2024</span>
                </div>
            </div>

            <!-- Right Column: Visual Brand / Architecture (55% / 7 cols on lg) -->
            <div class="lg:col-span-7 bg-[#0e2238] p-8 sm:p-12 relative flex flex-col justify-between overflow-hidden border-t lg:border-t-0 lg:border-l border-[var(--line)] min-h-[360px] lg:min-h-full">
                <!-- Atmospheric Background Elements -->
                <div class="absolute inset-0 bg-cover bg-center opacity-35 scale-105" style="background-image: url('{{ asset('images/hero/hero-bg.jpg') }}');"></div>
                <div class="absolute inset-0 bg-gradient-to-tr from-[#091829] via-[#0e2238]/75 to-transparent"></div>

                <div class="relative z-10 flex items-center justify-between">
                    <x-cma.brand-logo labelMode="title" :dark="true" class="text-xl" />
                    <span class="text-[11px] tracking-widest uppercase text-[#ff8e66] font-mono font-semibold">Account Ownership</span>
                </div>

                <div class="relative z-10 max-w-md space-y-4 my-auto py-8">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-semibold bg-white/10 text-[#ff8e66] border border-white/15 backdrop-blur-md">
                        <x-ere.icon name="shield-check" />
                        <span>Zero Impersonation Guarantee</span>
                    </div>
                    <h2 class="text-2xl sm:text-3xl text-white font-bold tracking-tight leading-snug font-display">
                        Protecting your verified listings and assets.
                    </h2>
                    <p class="text-xs sm:text-sm text-white/75 leading-relaxed">
                        To protect your properties, bookings, and financial identity from unauthorized takeovers, establishing a password requires one-time confirmation from your registered SIM.
                    </p>
                </div>

                <div class="relative z-10 grid grid-cols-2 gap-4 pt-6 border-t border-white/15 text-xs">
                    <div>
                        <p class="text-white font-bold">Single User Record</p>
                        <p class="text-white/65 text-[11px]">All property listings and balances retained.</p>
                    </div>
                    <div>
                        <p class="text-white font-bold">Dual-Access Freedom</p>
                        <p class="text-white/65 text-[11px]">Sign in with phone OTP or password anytime.</p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
