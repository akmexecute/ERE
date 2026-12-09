<x-app-layout>
    <div class="min-h-[calc(100vh-10rem)] bg-[var(--bg)] text-[var(--ink)] flex items-center justify-center py-8 sm:py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden">

        <!-- Split-Screen Architectural Showcase Frame -->
        <div class="w-full max-w-[1400px] mx-auto haven-card haven-reveal overflow-hidden grid grid-cols-1 lg:grid-cols-12 min-h-[580px] shadow-xl">
            
            <!-- Left Column: Form & Interaction (45% / 5 cols on lg) -->
            <div class="lg:col-span-5 p-6 sm:p-8 lg:p-10 flex flex-col justify-between space-y-6 bg-[var(--surface)]">
                <div>
                    <!-- Header Badges -->
                    <div class="flex items-center justify-between mb-5">
                        <div class="haven-pill">
                            <span class="w-1.5 h-1.5 rounded-full bg-[var(--accent)] animate-pulse"></span>
                            <span>Account Recovery</span>
                        </div>
                        <span class="text-[11px] font-mono text-[var(--muted)]">Security Broker</span>
                    </div>

                    <!-- Title & Tagline -->
                    <div class="space-y-2 mb-6">
                        <h1 class="text-3xl sm:text-4xl text-[var(--ink)] font-bold tracking-tight font-display">
                            {{ __('auth.reset_password') }}
                        </h1>
                        <p class="text-xs sm:text-sm text-[var(--muted)] leading-relaxed">
                            {{ __('auth.reset_password_subtitle') }}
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
                        action="{{ route('password.email') }}"
                        x-data="{ loading: false }"
                        @submit="loading = true"
                        class="space-y-5"
                    >
                        @csrf

                        <!-- Email Input -->
                        <div class="space-y-1.5">
                            <label for="recovery_email" class="block text-xs font-semibold text-[var(--ink)]">
                                {{ __('auth.email_address') }}
                            </label>
                            <input
                                id="recovery_email"
                                name="email"
                                type="email"
                                required
                                autocomplete="email"
                                value="{{ old('email') }}"
                                placeholder="name@example.com"
                                class="haven-input px-4 py-3 text-sm"
                            >
                        </div>

                        <!-- Submit Button -->
                        <button
                            type="submit"
                            :disabled="loading"
                            class="btn btn-primary w-full justify-center py-3.5 text-xs tracking-wide disabled:opacity-50 cursor-pointer haven-btn-press"
                        >
                            <x-ere.icon x-show="loading" x-cloak name="refresh-cw" class="animate-spin" />
                            <span x-text="loading ? 'Sending link...' : @js(__('auth.send_reset_link'))">{{ __('auth.send_reset_link') }}</span>
                        </button>

                        <!-- Back to Login -->
                        <div class="pt-4 text-center text-xs text-[var(--muted)]">
                            <a href="{{ route('login') }}" class="text-[var(--accent)] font-semibold hover:underline inline-flex items-center gap-1.5">
                                <span>&larr;</span>
                                <span>{{ __('auth.back_to_login') }}</span>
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

            <!-- Right Column: Architectural Addis Luxury Showcase (55% / 7 cols on lg) -->
            <div class="hidden lg:flex lg:col-span-7 relative bg-[#0e2238] overflow-hidden p-8 lg:p-12 flex-col justify-between border-l border-[var(--line)]">
                <div class="absolute inset-0 z-0">
                    <img
                        src="{{ asset('images/auth/showcase-architecture.webp') }}"
                        alt="Ethiopian Luxury Architecture"
                        class="w-full h-full object-cover object-center filter brightness-[0.72] contrast-[1.06]"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-[#091829] via-[#0e2238]/65 to-transparent"></div>
                </div>

                <div class="relative z-10 flex items-center justify-between">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-white/15 backdrop-blur-md text-white border border-white/20">
                        <span class="w-2 h-2 rounded-full bg-[#ff8e66] animate-pulse"></span>
                        <span>Secure Account Recovery</span>
                    </span>
                    <span class="px-3 py-1 rounded-full text-[11px] font-mono text-white/85 bg-black/40 backdrop-blur-md border border-white/15">
                        Cryptographic Tokens
                    </span>
                </div>

                <div class="relative z-10 my-auto py-6 max-w-lg">
                    <div class="space-y-4">
                        <div class="inline-flex items-center gap-2 text-xs font-bold text-[#ff8e66] tracking-wide">
                            <x-ere.icon name="lock-keyhole" />
                            <span>Account Protection</span>
                        </div>
                        <h2 class="text-3xl xl:text-4xl text-white font-bold leading-tight tracking-tight font-display drop-shadow-md">
                            Protecting your assets and marketplace identity.
                        </h2>
                        <p class="text-sm text-white/80 leading-relaxed drop-shadow">
                            Password resets are time-bounded with 60-minute single-use cryptographic tokens. If your account was originally registered via phone, resetting your password also establishes email credentials.
                        </p>
                    </div>
                </div>

                <div class="relative z-10 rounded-[20px] bg-black/55 backdrop-blur-md border border-white/15 p-4 flex items-center justify-between text-xs text-white">
                    <div>
                        <div class="text-[11px] font-medium text-white/70">Security Hotline</div>
                        <div class="font-semibold text-white text-sm">support@ethioproperty.et</div>
                    </div>
                    <div class="text-right">
                        <div class="text-[11px] font-mono text-[#ff8e66]">Audit Logging</div>
                        <div class="font-mono font-bold text-white">Active</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
