<x-app-layout>
    <div class="min-h-[calc(100vh-10rem)] bg-[var(--bg)] text-[var(--ink)] flex items-center justify-center py-6 sm:py-10 px-4 sm:px-6 lg:px-8 relative overflow-hidden">

        <!-- Split-Screen Haven Editorial Frame -->
        <div class="haven-reveal w-full max-w-[1400px] mx-auto rounded-[28px] bg-[var(--surface)] border border-[var(--line)] shadow-[0_20px_60px_rgba(14,34,56,0.12)] overflow-hidden grid grid-cols-1 lg:grid-cols-12 min-h-[640px]">
            
            <!-- Left Column: Form & Interaction (48% / lg:col-span-6 xl:col-span-5) -->
            <div class="lg:col-span-6 xl:col-span-5 p-6 sm:p-8 lg:p-10 flex flex-col justify-between space-y-6 bg-[var(--surface)]">
                <div>
                    <!-- Header Badges -->
                    <div class="flex items-center justify-between mb-4">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-semibold bg-[var(--accent-soft)] text-[var(--accent)]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[var(--accent)] animate-pulse"></span>
                            <span>Direct Registration</span>
                        </div>
                        <span class="text-[11px] font-mono text-[var(--muted)]">Passcode Guard</span>
                    </div>

                    <!-- Title & Tagline -->
                    <div class="space-y-1.5 mb-5">
                        <h1 class="font-display text-3xl sm:text-4xl text-[var(--ink)] font-semibold tracking-tight">
                            {{ __('auth.create_account') }}
                        </h1>
                        <p class="text-xs sm:text-sm text-[var(--muted)] leading-relaxed">
                            {{ __('auth.create_account_subtitle') }}
                        </p>
                    </div>

                    @if ($errors->any())
                        <div class="p-3.5 mb-4 rounded-[14px] bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/40 text-xs font-semibold text-rose-800 dark:text-rose-200">
                            <ul class="list-disc list-inside space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form
                        method="POST"
                        action="{{ route('register.store') }}"
                        x-data="{ showPass: false, loading: false, selectedRole: '{{ old('role', 'buyer') }}' }"
                        @submit="loading = true"
                        class="space-y-4"
                    >
                        @csrf
                        <input type="hidden" name="role" :value="selectedRole">

                        <!-- Role Selector Pills -->
                        <div class="space-y-1.5">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-[var(--muted)]">Account Interest</span>
                            <div class="grid grid-cols-3 gap-1.5">
                                <button
                                    type="button"
                                    @click="selectedRole = 'buyer'"
                                    :class="selectedRole === 'buyer' ? 'bg-[var(--accent-soft)] text-[var(--accent)] font-bold border-[var(--accent)]/40' : 'bg-[var(--surface-2)] text-[var(--muted)] border-[var(--line)] hover:text-[var(--ink)] font-medium'"
                                    class="border rounded-full py-2 px-1.5 inline-flex items-center justify-center gap-1 text-[11px] transition duration-200 cursor-pointer"
                                >
                                    <x-ere.icon name="home" />
                                    <span>Buyer / Tenant</span>
                                </button>
                                <button
                                    type="button"
                                    @click="selectedRole = 'property_owner'"
                                    :class="selectedRole === 'property_owner' ? 'bg-[var(--accent-soft)] text-[var(--accent)] font-bold border-[var(--accent)]/40' : 'bg-[var(--surface-2)] text-[var(--muted)] border-[var(--line)] hover:text-[var(--ink)] font-medium'"
                                    class="border rounded-full py-2 px-1.5 inline-flex items-center justify-center gap-1 text-[11px] transition duration-200 cursor-pointer"
                                >
                                    <x-ere.icon name="key" />
                                    <span>Owner / Host</span>
                                </button>
                                <button
                                    type="button"
                                    @click="selectedRole = 'agent'"
                                    :class="selectedRole === 'agent' ? 'bg-[var(--accent-soft)] text-[var(--accent)] font-bold border-[var(--accent)]/40' : 'bg-[var(--surface-2)] text-[var(--muted)] border-[var(--line)] hover:text-[var(--ink)] font-medium'"
                                    class="border rounded-full py-2 px-1.5 inline-flex items-center justify-center gap-1 text-[11px] transition duration-200 cursor-pointer"
                                >
                                    <x-ere.icon name="briefcase" />
                                    <span>Broker / Agent</span>
                                </button>
                            </div>
                        </div>

                        <!-- Full Name -->
                        <div class="space-y-1">
                            <label for="reg_name" class="block text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">
                                {{ __('auth.full_name') }}
                            </label>
                            <input
                                id="reg_name"
                                name="name"
                                type="text"
                                required
                                autocomplete="name"
                                value="{{ old('name') }}"
                                placeholder="e.g. Abebe Bikila"
                                class="haven-input px-4 py-2.5 text-sm"
                            >
                        </div>

                        <!-- Email Address -->
                        <div class="space-y-1">
                            <label for="reg_email" class="block text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">
                                {{ __('auth.email_address') }}
                            </label>
                            <input
                                id="reg_email"
                                name="email"
                                type="email"
                                required
                                autocomplete="email"
                                value="{{ old('email') }}"
                                placeholder="name@example.com"
                                class="haven-input px-4 py-2.5 text-sm"
                            >
                        </div>

                        <!-- Phone Number -->
                        <div class="space-y-1">
                            <label for="reg_phone" class="block text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">
                                {{ __('auth.mobile_number') }}
                            </label>
                            <div class="flex rounded-[14px] border border-[var(--line)] bg-[var(--surface-2)] focus-within:bg-[var(--surface)] focus-within:border-[var(--accent)] focus-within:ring-1 focus-within:ring-[var(--accent-soft)] overflow-hidden transition">
                                <span class="inline-flex items-center gap-1.5 px-3.5 bg-[var(--accent-soft)] text-[var(--accent)] text-xs font-bold border-r border-[var(--line)] font-mono">
                                    <x-ere.icon name="phone" />
                                    <span>+251</span>
                                </span>
                                <input
                                    id="reg_phone"
                                    name="phone"
                                    type="tel"
                                    required
                                    value="{{ old('phone', request('phone')) }}"
                                    placeholder="911 234 567"
                                    class="w-full px-4 py-2.5 text-sm border-0 bg-transparent text-[var(--ink)] placeholder:text-[var(--muted)]/70 focus:ring-0 focus:outline-none font-mono"
                                >
                            </div>
                        </div>

                        <!-- Passwords Row -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label for="reg_password" class="block text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">
                                    {{ __('auth.password') }}
                                </label>
                                <input
                                    id="reg_password"
                                    name="password"
                                    :type="showPass ? 'text' : 'password'"
                                    required
                                    autocomplete="new-password"
                                    placeholder="Min 8 characters"
                                    class="haven-input px-3.5 py-2.5 text-sm font-mono"
                                >
                            </div>
                            <div class="space-y-1">
                                <label for="reg_confirm" class="block text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">
                                    {{ __('auth.confirm_password') }}
                                </label>
                                <input
                                    id="reg_confirm"
                                    name="password_confirmation"
                                    :type="showPass ? 'text' : 'password'"
                                    required
                                    autocomplete="new-password"
                                    placeholder="Repeat password"
                                    class="haven-input px-3.5 py-2.5 text-sm font-mono"
                                >
                            </div>
                        </div>

                        <!-- Show Password Checkbox -->
                        <div class="flex items-center justify-between text-xs text-[var(--muted)]">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input
                                    type="checkbox"
                                    @click="showPass = !showPass"
                                    class="rounded border-[var(--line)] bg-[var(--surface)] accent-[var(--accent)] text-[var(--accent)] focus:ring-[var(--accent)]"
                                >
                                <span>Show passwords</span>
                            </label>
                        </div>

                        <!-- Submit Button -->
                        <button
                            type="submit"
                            :disabled="loading"
                            class="btn btn-primary haven-btn-press w-full justify-center py-3.5 text-sm cursor-pointer disabled:opacity-50"
                        >
                            <x-ere.icon x-show="loading" x-cloak name="refresh-cw" class="animate-spin" />
                            <span x-text="loading ? 'Creating Account...' : @js(__('auth.register_submit'))">{{ __('auth.register_submit') }}</span>
                        </button>

                        <!-- Switch to Login -->
                        <div class="pt-2 text-center text-xs text-[var(--muted)]">
                            <span>{{ __('auth.have_account') }}</span>
                            <a href="{{ route('login') }}" class="text-[var(--accent)] font-semibold hover:underline ml-1">
                                {{ __('auth.sign_in') }}
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Bottom Security Assurance Footer -->
                <div class="pt-4 border-t border-[var(--line)] flex items-center justify-between text-[11px] text-[var(--muted)]">
                    <span class="flex items-center gap-1.5">
                        <x-ere.icon name="lock" />
                        <span>256-Bit Encrypted Session</span>
                    </span>
                    <span>Proclamation No. 1357/2024</span>
                </div>
            </div>

            <!-- Right Column: Architectural Navy Luxury Showcase (52% / lg:col-span-6 xl:col-span-7) -->
            <div class="hidden lg:flex lg:col-span-6 xl:col-span-7 relative bg-[#0e2238] overflow-hidden p-8 lg:p-12 flex-col justify-between border-l border-[var(--line)]">
                <div class="absolute inset-0 z-0">
                    <img
                        src="{{ asset('images/auth/showcase-architecture.webp') }}"
                        alt="Ethiopian Luxury Architecture"
                        class="w-full h-full object-cover object-center filter brightness-[0.74] contrast-[1.05]"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-[#091829] via-[#0e2238]/65 to-transparent"></div>
                </div>

                <div class="relative z-10 flex items-center justify-between">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-white/15 backdrop-blur-md text-white border border-white/20">
                        <span class="w-2 h-2 rounded-full bg-[#ff8e66] animate-pulse"></span>
                        <span>National Real Estate Exchange</span>
                    </span>
                    <span class="px-3 py-1 rounded-full text-[11px] font-mono text-white/85 bg-black/40 backdrop-blur-md border border-white/15">
                        Diaspora Gateway
                    </span>
                </div>

                <div class="relative z-10 my-auto py-6 max-w-lg">
                    <div class="space-y-4">
                        <div class="inline-flex items-center gap-2 text-xs font-bold text-[#ff8e66] tracking-wider uppercase">
                            <x-ere.icon name="landmark" />
                            <span>Join the Verified Marketplace</span>
                        </div>
                        <h2 class="font-display text-3xl xl:text-4xl text-white font-semibold leading-tight tracking-tight drop-shadow-md">
                            Transact with total confidence and institutional clarity.
                        </h2>
                        <p class="text-sm text-white/80 leading-relaxed drop-shadow">
                            Unlock verified residential developments, verified property titles, institutional lease contracts, and licensed real estate broker pipelines in one unified account.
                        </p>
                    </div>

                    <div class="mt-6 flex flex-wrap gap-2.5">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-black/50 backdrop-blur-md text-white/90 text-xs border border-white/15">
                            <x-ere.icon name="shield-check" />
                            <span>Diaspora Escrow Protected</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-black/50 backdrop-blur-md text-white/90 text-xs border border-white/15">
                            <x-ere.icon name="scale" />
                            <span>Title Deed Verified</span>
                        </span>
                    </div>
                </div>

                <div class="relative z-10 rounded-[20px] bg-black/55 backdrop-blur-md border border-white/15 p-4 flex items-center justify-between text-xs text-white">
                    <div>
                        <div class="text-[11px] font-medium text-white/70">Addis Ababa Institutional Real Estate</div>
                        <div class="font-semibold text-white text-sm">Protected by National Bank Directives</div>
                    </div>
                    <div class="text-right">
                        <div class="text-[11px] font-mono text-[#ff8e66]">Verified Status</div>
                        <div class="font-mono font-bold text-white">100% Guaranteed</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
