<x-app-layout>
    <div class="min-h-[calc(100vh-10rem)] bg-[#f5f5f7] text-[#1d1d1f] flex items-center justify-center py-6 sm:py-10 px-4 sm:px-6 lg:px-8 relative overflow-hidden">

        <!-- Split-Screen Apple Editorial Frame -->
        <div class="w-full max-w-6xl mx-auto rounded-[28px] bg-white border border-[#e7e7ea] shadow-[0_20px_60px_rgba(29,29,31,0.08)] overflow-hidden grid grid-cols-1 lg:grid-cols-12 min-h-[640px]">
            
            <!-- Left Column: Form & Interaction (48% / lg:col-span-6 xl:col-span-5) -->
            <div class="lg:col-span-6 xl:col-span-5 p-6 sm:p-8 lg:p-10 flex flex-col justify-between space-y-6 bg-white">
                <div>
                    <!-- Header Badges -->
                    <div class="flex items-center justify-between mb-4">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-semibold bg-[#dce8e2] text-[#315c50]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#315c50] animate-pulse"></span>
                            <span>Direct Registration</span>
                        </div>
                        <span class="text-[11px] font-mono text-[#6e6e73]">Passcode Guard</span>
                    </div>

                    <!-- Title & Tagline -->
                    <div class="space-y-1.5 mb-5">
                        <h1 class="text-3xl sm:text-4xl text-[#1d1d1f] font-bold tracking-tight">
                            {{ __('auth.create_account') }}
                        </h1>
                        <p class="text-xs sm:text-sm text-[#6e6e73] leading-relaxed">
                            {{ __('auth.create_account_subtitle') }}
                        </p>
                    </div>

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
                        action="{{ route('register.store') }}"
                        x-data="{ showPass: false, loading: false, selectedRole: '{{ old('role', 'buyer') }}' }"
                        @submit="loading = true"
                        class="space-y-4"
                    >
                        @csrf
                        <input type="hidden" name="role" :value="selectedRole">

                        <!-- Role Selector Pills -->
                        <div class="space-y-1.5">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-[#6e6e73]">Account Interest</span>
                            <div class="grid grid-cols-3 gap-1.5">
                                <button
                                    type="button"
                                    @click="selectedRole = 'buyer'"
                                    :class="selectedRole === 'buyer' ? 'bg-[#dce8e2] text-[#315c50] font-bold border-[#315c50]/40' : 'bg-[#f5f5f7] text-[#6e6e73] border-[#e7e7ea] hover:text-[#1d1d1f] font-medium'"
                                    class="border rounded-full py-2 px-1.5 text-center text-[11px] transition duration-200 cursor-pointer"
                                >
                                    🏠 Buyer / Tenant
                                </button>
                                <button
                                    type="button"
                                    @click="selectedRole = 'property_owner'"
                                    :class="selectedRole === 'property_owner' ? 'bg-[#dce8e2] text-[#315c50] font-bold border-[#315c50]/40' : 'bg-[#f5f5f7] text-[#6e6e73] border-[#e7e7ea] hover:text-[#1d1d1f] font-medium'"
                                    class="border rounded-full py-2 px-1.5 text-center text-[11px] transition duration-200 cursor-pointer"
                                >
                                    🔑 Owner / Host
                                </button>
                                <button
                                    type="button"
                                    @click="selectedRole = 'agent'"
                                    :class="selectedRole === 'agent' ? 'bg-[#dce8e2] text-[#315c50] font-bold border-[#315c50]/40' : 'bg-[#f5f5f7] text-[#6e6e73] border-[#e7e7ea] hover:text-[#1d1d1f] font-medium'"
                                    class="border rounded-full py-2 px-1.5 text-center text-[11px] transition duration-200 cursor-pointer"
                                >
                                    💼 Broker / Agent
                                </button>
                            </div>
                        </div>

                        <!-- Full Name -->
                        <div class="space-y-1">
                            <label for="reg_name" class="block text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">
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
                                class="w-full ere-input px-4 py-2.5 text-sm"
                            >
                        </div>

                        <!-- Email Address -->
                        <div class="space-y-1">
                            <label for="reg_email" class="block text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">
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
                                class="w-full ere-input px-4 py-2.5 text-sm"
                            >
                        </div>

                        <!-- Phone Number -->
                        <div class="space-y-1">
                            <label for="reg_phone" class="block text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">
                                {{ __('auth.mobile_number') }}
                            </label>
                            <div class="flex rounded-[14px] border border-[#e7e7ea] bg-[#f5f5f7] focus-within:bg-white focus-within:border-[#315c50] focus-within:ring-1 focus-within:ring-[#315c50] overflow-hidden transition">
                                <span class="inline-flex items-center px-3.5 bg-[#ece8df] text-[#315c50] text-xs font-bold border-r border-[#e7e7ea] font-mono">
                                    🇪🇹 +251
                                </span>
                                <input
                                    id="reg_phone"
                                    name="phone"
                                    type="tel"
                                    required
                                    value="{{ old('phone', request('phone')) }}"
                                    placeholder="911 234 567"
                                    class="w-full px-4 py-2.5 text-sm border-0 bg-transparent text-[#1d1d1f] placeholder:text-[#6e6e73]/70 focus:ring-0 focus:outline-none font-mono"
                                >
                            </div>
                        </div>

                        <!-- Passwords Row -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label for="reg_password" class="block text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">
                                    {{ __('auth.password') }}
                                </label>
                                <input
                                    id="reg_password"
                                    name="password"
                                    :type="showPass ? 'text' : 'password'"
                                    required
                                    autocomplete="new-password"
                                    placeholder="Min 8 characters"
                                    class="w-full ere-input px-3.5 py-2.5 text-sm font-mono"
                                >
                            </div>
                            <div class="space-y-1">
                                <label for="reg_confirm" class="block text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">
                                    {{ __('auth.confirm_password') }}
                                </label>
                                <input
                                    id="reg_confirm"
                                    name="password_confirmation"
                                    :type="showPass ? 'text' : 'password'"
                                    required
                                    autocomplete="new-password"
                                    placeholder="Repeat password"
                                    class="w-full ere-input px-3.5 py-2.5 text-sm font-mono"
                                >
                            </div>
                        </div>

                        <!-- Show Password Checkbox -->
                        <div class="flex items-center justify-between text-xs text-[#6e6e73]">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input
                                    type="checkbox"
                                    @click="showPass = !showPass"
                                    class="rounded border-[#e7e7ea] bg-white accent-[#315c50] text-[#315c50] focus:ring-[#315c50]"
                                >
                                <span>Show passwords</span>
                            </label>
                        </div>

                        <!-- Submit Button -->
                        <button
                            type="submit"
                            :disabled="loading"
                            class="w-full py-3.5 px-6 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold uppercase tracking-wider flex items-center justify-center gap-2 transition duration-200 active:scale-[0.99] disabled:opacity-50 cursor-pointer"
                        >
                            <span x-show="loading" class="inline-block animate-spin">&#9696;</span>
                            <span x-text="loading ? 'Creating Account...' : @js(__('auth.register_submit'))">{{ __('auth.register_submit') }}</span>
                        </button>

                        <!-- Switch to Login -->
                        <div class="pt-2 text-center text-xs text-[#6e6e73]">
                            <span>{{ __('auth.have_account') }}</span>
                            <a href="{{ route('login') }}" class="text-[#315c50] font-semibold hover:underline ml-1">
                                {{ __('auth.sign_in') }}
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Bottom Security Assurance Footer -->
                <div class="pt-4 border-t border-[#e7e7ea] flex items-center justify-between text-[11px] text-[#6e6e73]">
                    <span class="flex items-center gap-1.5">
                        <span>🔒</span>
                        <span>256-Bit Encrypted Session</span>
                    </span>
                    <span>Proclamation No. 1357/2024</span>
                </div>
            </div>

            <!-- Right Column: Architectural Addis Luxury Showcase (52% / lg:col-span-6 xl:col-span-7) -->
            <div class="hidden lg:flex lg:col-span-6 xl:col-span-7 relative bg-[#1d1d1f] overflow-hidden p-8 lg:p-12 flex-col justify-between border-l border-[#e7e7ea]">
                <div class="absolute inset-0 z-0">
                    <img
                        src="{{ asset('images/auth/showcase-architecture.webp') }}"
                        alt="Ethiopian Luxury Architecture"
                        class="w-full h-full object-cover object-center filter brightness-[0.75] contrast-[1.05]"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-[#1d1d1f] via-[#1d1d1f]/45 to-transparent"></div>
                </div>

                <div class="relative z-10 flex items-center justify-between">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-white/15 backdrop-blur-md text-white border border-white/20">
                        <span class="w-2 h-2 rounded-full bg-[#dce8e2] animate-pulse"></span>
                        <span>National Real Estate Exchange</span>
                    </span>
                    <span class="px-3 py-1 rounded-full text-[11px] font-mono text-white/85 bg-black/40 backdrop-blur-md border border-white/15">
                        Diaspora Gateway
                    </span>
                </div>

                <div class="relative z-10 my-auto py-6 max-w-lg">
                    <div class="space-y-4">
                        <div class="inline-flex items-center gap-2 text-xs font-bold text-[#dce8e2] tracking-wider uppercase">
                            <span>🏛️</span>
                            <span>Join the Verified Marketplace</span>
                        </div>
                        <h2 class="text-3xl xl:text-4xl text-white font-bold leading-tight tracking-tight drop-shadow-md">
                            Transact with total confidence and institutional clarity.
                        </h2>
                        <p class="text-sm text-white/80 leading-relaxed drop-shadow">
                            Unlock verified residential developments, verified property titles, institutional lease contracts, and licensed real estate broker pipelines in one unified account.
                        </p>
                    </div>

                    <div class="mt-6 flex flex-wrap gap-2.5">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-black/50 backdrop-blur-md text-white/90 text-xs border border-white/15">
                            <span>🛡️</span>
                            <span>Diaspora Escrow Protected</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-black/50 backdrop-blur-md text-white/90 text-xs border border-white/15">
                            <span>⚖️</span>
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
                        <div class="text-[11px] font-mono text-[#dce8e2]">Verified Status</div>
                        <div class="font-mono font-bold text-white">100% Guaranteed</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
