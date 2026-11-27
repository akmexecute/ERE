<x-app-layout>
    <div class="min-h-[calc(100vh-10rem)] bg-[#f5f5f7] text-[#1d1d1f] flex items-center justify-center py-6 sm:py-10 px-4 sm:px-6 lg:px-8 relative overflow-hidden">

        <!-- Split-Screen Apple Editorial Frame -->
        <div class="w-full max-w-6xl mx-auto rounded-[28px] bg-white border border-[#e7e7ea] shadow-[0_20px_60px_rgba(29,29,31,0.08)] overflow-hidden grid grid-cols-1 lg:grid-cols-12 min-h-[580px]">
            
            <!-- Left Column: OTP Challenge & Verification (45% / 5 cols on lg) -->
            <div class="lg:col-span-5 p-6 sm:p-8 lg:p-10 flex flex-col justify-between space-y-6 bg-white">
                <div>
                    <!-- Header Badges -->
                    <div class="flex items-center justify-between mb-4">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-semibold bg-[#dce8e2] text-[#315c50]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#315c50] animate-pulse"></span>
                            <span>Ownership Verification</span>
                        </div>
                        <span class="text-[11px] font-mono text-[#6e6e73]">SMS Guard</span>
                    </div>

                    <!-- Title & Tagline -->
                    <div class="space-y-1.5 mb-6">
                        <h1 class="text-3xl sm:text-4xl text-[#1d1d1f] font-bold tracking-tight">
                            Confirm Account
                        </h1>
                        <p class="text-xs sm:text-sm text-[#6e6e73] leading-relaxed">
                            A verified account already exists for <span class="font-mono text-[#1d1d1f] font-semibold">{{ $phone }}</span>. Please enter the 6-digit code sent to your phone to establish your password.
                        </p>
                    </div>

                    @if (session('status'))
                        <div class="p-3.5 mb-5 rounded-[14px] bg-[#dce8e2] border border-[#315c50]/20 text-xs font-semibold text-[#315c50]">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="p-3.5 mb-4 rounded-[14px] bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-800">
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
                        <div class="space-y-2">
                            <label class="block text-xs font-semibold uppercase tracking-wider text-[#6e6e73] text-center">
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
                                        class="w-10 h-12 sm:w-12 sm:h-14 text-center text-lg sm:text-xl font-bold font-mono rounded-[14px] bg-[#f5f5f7] border border-[#e7e7ea] text-[#1d1d1f] focus:bg-white focus:border-[#315c50] focus:outline-none focus:ring-1 focus:ring-[#315c50] transition"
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
                            class="w-full py-3.5 px-6 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold uppercase tracking-wider flex items-center justify-center gap-2 transition duration-200 active:scale-[0.99] disabled:opacity-50 cursor-pointer"
                        >
                            <span x-show="loading" class="inline-block animate-spin">&#9696;</span>
                            <span x-text="loading ? 'Verifying...' : 'Verify &amp; Establish Password'">Verify &amp; Establish Password</span>
                        </button>
                    </form>

                    <!-- Resend Code Section -->
                    <div class="pt-4 flex items-center justify-between text-xs text-[#6e6e73] border-t border-[#e7e7ea] mt-4">
                        <span>Didn't receive the code?</span>
                        <form method="POST" action="{{ route('register.claim.resend') }}">
                            @csrf
                            <button type="submit" class="text-[#315c50] hover:underline font-semibold cursor-pointer">
                                Resend SMS Code
                            </button>
                        </form>
                    </div>

                    <!-- Cancel / Restart -->
                    <div class="pt-2 text-center text-xs text-[#6e6e73]">
                        <a href="{{ route('register') }}" class="text-[#1d1d1f] hover:text-[#315c50] hover:underline font-medium">
                            &larr; Cancel and register with a different number
                        </a>
                    </div>
                </div>

                <!-- Bottom Security Assurance Footer -->
                <div class="pt-4 border-t border-[#e7e7ea] flex items-center justify-between text-[11px] text-[#6e6e73]">
                    <span class="flex items-center gap-1.5">
                        <span>🔒</span>
                        <span>Fayda / Telecom SIM Bound</span>
                    </span>
                    <span class="text-[#315c50] font-mono font-medium">Proclamation 1357/2024</span>
                </div>
            </div>

            <!-- Right Column: Visual Brand / Architecture (55% / 7 cols on lg) -->
            <div class="lg:col-span-7 bg-[#1d1d1f] p-8 sm:p-12 relative flex flex-col justify-between overflow-hidden border-t lg:border-t-0 lg:border-l border-[#e7e7ea] min-h-[360px] lg:min-h-full">
                <!-- Atmospheric Background Elements -->
                <div class="absolute inset-0 bg-cover bg-center opacity-35 scale-105" style="background-image: url('{{ asset('images/hero/hero-bg.jpg') }}');"></div>
                <div class="absolute inset-0 bg-gradient-to-tr from-[#1d1d1f] via-[#1d1d1f]/75 to-transparent"></div>

                <div class="relative z-10 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="text-xl tracking-tight text-white font-bold">Ethio<span class="text-[#dce8e2]">Property</span></span>
                    </div>
                    <span class="text-[11px] tracking-widest uppercase text-[#dce8e2] font-mono font-semibold">Account Ownership</span>
                </div>

                <div class="relative z-10 max-w-md space-y-4 my-auto py-8">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-semibold bg-white/10 text-[#dce8e2] border border-white/15 backdrop-blur-md">
                        <span>🛡️</span>
                        <span>Zero Impersonation Guarantee</span>
                    </div>
                    <h2 class="text-2xl sm:text-3xl text-white font-bold tracking-tight leading-snug">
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
