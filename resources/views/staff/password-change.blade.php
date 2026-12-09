@props([])

@php
    $cmaBrand = app(\App\Domains\CMA\Services\CmaThemeManager::class)->resolveBrand();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-[var(--bg)]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ __('staff.change_password') }} — {{ $cmaBrand['site_title'] }}</title>
    <x-cma.brand-favicon :brand="$cmaBrand" />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=Noto+Sans+Ethiopic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        (function() {
            var stored = localStorage.getItem('ere_theme') || 'light';
            document.documentElement.setAttribute('data-theme', stored);
            document.documentElement.classList.add(stored);
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full antialiased text-[var(--ink)] bg-[var(--bg)] font-sans flex flex-col justify-between">

    <!-- Header / Brand Bar -->
    <header class="py-5 px-6 sm:px-12 flex items-center justify-between bg-[var(--surface)]/85 backdrop-blur-md border-b border-[var(--line)]">
        <div class="flex items-center gap-3">
            <x-cma.brand-logo size="lg" labelMode="none" />
            <div>
                <span class="text-[var(--ink)] font-bold font-display tracking-tight text-lg">{{ $cmaBrand['brand_wordmark'] }}</span>
                <span class="text-xs text-[var(--muted)] block font-medium">{{ $cmaBrand['site_title'] }} · Internal Staff Gateway</span>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="btn haven-btn-press"
            >
                Log Out
            </button>
        </form>
    </header>

    <!-- Main Container -->
    <main class="flex-1 flex items-center justify-center p-4 sm:p-8">
        <div class="w-full max-w-xl mx-auto space-y-6 haven-reveal">

            <!-- Security Badge & Title -->
            <div class="text-center space-y-2">
                <div class="haven-pill-neutral inline-flex items-center gap-2">
                    <x-ere.icon name="shield-check" />
                    <span>Mandatory First-Login Security Enforcement</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-bold font-display text-[var(--ink)] tracking-tight">
                    {{ __('staff.change_password') }}
                </h1>
                <p class="text-xs sm:text-sm text-[var(--muted)] max-w-md mx-auto">
                    {{ __('staff.change_password_description') }}
                </p>
            </div>

            <!-- Identity Badge Card -->
            <div class="haven-card p-4 text-xs text-[var(--ink)] flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-full bg-[var(--accent-soft)] text-[var(--accent)] font-bold flex items-center justify-center text-sm shrink-0">
                        {{ strtoupper(substr($user->name, 0, 2)) }}
                    </div>
                    <div>
                        <div class="font-bold text-[var(--ink)]">{{ $user->name }}</div>
                        <div class="text-[11px] text-[var(--muted)]">{{ $user->email }}</div>
                    </div>
                </div>
                <div class="text-right">
                    <span class="haven-pill inline-block">
                        {{ $staffProfile?->role?->name_en ?? 'Staff Member' }}
                    </span>
                    <div class="text-[10px] text-[var(--muted)] mt-0.5">{{ $staffProfile?->department ?? 'Operations' }}</div>
                </div>
            </div>

            @if(session('warning'))
                <div class="p-4 rounded-[18px] bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/50 text-amber-900 dark:text-amber-300 text-xs flex items-center gap-3 haven-fade">
                    <span class="shrink-0 inline-flex"><x-ere.icon name="alert-triangle" /></span>
                    <span>{{ session('warning') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="p-4 rounded-[18px] bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-800 dark:text-rose-200 text-xs space-y-1 haven-fade">
                    <div class="font-bold flex items-center gap-1.5">
                        <x-ere.icon name="alert-triangle" />
                        <span>Please address the following validation errors:</span>
                    </div>
                    <ul class="list-disc pl-5 space-y-0.5 text-[11px]">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Form Card -->
            <div
                class="haven-card p-6 sm:p-8 shadow-xl space-y-6"
                x-data="{
                    currentPassword: '',
                    newPassword: '',
                    confirmPassword: '',
                    showCurrent: false,
                    showNew: false,
                    showConfirm: false,
                    get hasMinLength() { return this.newPassword.length >= 8; },
                    get hasUppercase() { return /[A-Z]/.test(this.newPassword); },
                    get hasLowercase() { return /[a-z]/.test(this.newPassword); },
                    get hasNumber() { return /[0-9]/.test(this.newPassword); },
                    get hasSymbol() { return /[^A-Za-z0-9]/.test(this.newPassword); },
                    get isConfirmed() { return this.newPassword.length > 0 && this.newPassword === this.confirmPassword; }
                }"
            >
                <form method="POST" action="{{ route('staff.password.update') }}" class="space-y-5">
                    @csrf

                    <!-- Current Temporary Password -->
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
                            {{ __('staff.current_temporary_password') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input
                                :type="showCurrent ? 'text' : 'password'"
                                name="current_password"
                                x-model="currentPassword"
                                required
                                placeholder="Enter current temporary password provided to you"
                                class="haven-input w-full text-xs px-3.5 py-3 pr-10 font-mono"
                            >
                            <button
                                type="button"
                                @click="showCurrent = !showCurrent"
                                aria-label="Toggle current password visibility"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-[var(--muted)] hover:text-[var(--ink)] inline-flex items-center justify-center cursor-pointer"
                            >
                                <span x-show="showCurrent" x-cloak class="inline-flex"><x-ere.icon name="eye-off" /></span>
                                <span x-show="!showCurrent" class="inline-flex"><x-ere.icon name="eye" /></span>
                            </button>
                        </div>
                    </div>

                    <!-- New Permanent Password -->
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
                            {{ __('staff.new_permanent_password') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input
                                :type="showNew ? 'text' : 'password'"
                                name="password"
                                x-model="newPassword"
                                required
                                placeholder="Choose a strong, permanent password"
                                class="haven-input w-full text-xs px-3.5 py-3 pr-10 font-mono"
                            >
                            <button
                                type="button"
                                @click="showNew = !showNew"
                                aria-label="Toggle new password visibility"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-[var(--muted)] hover:text-[var(--ink)] inline-flex items-center justify-center cursor-pointer"
                            >
                                <span x-show="showNew" x-cloak class="inline-flex"><x-ere.icon name="eye-off" /></span>
                                <span x-show="!showNew" class="inline-flex"><x-ere.icon name="eye" /></span>
                            </button>
                        </div>

                        <!-- Real-time Complexity Checklist -->
                        <div class="mt-3 p-3.5 rounded-[16px] bg-[var(--surface-2)] border border-[var(--line)] grid grid-cols-2 gap-2 text-[11px]">
                            <div class="flex items-center gap-1.5" :class="hasMinLength ? 'text-[var(--accent)] font-bold' : 'text-[var(--muted)]'">
                                <span x-show="hasMinLength" x-cloak class="inline-flex"><x-ere.icon name="check-circle" /></span>
                                <span x-show="!hasMinLength" class="inline-flex"><x-ere.icon name="circle-dot" /></span>
                                <span>At least 8 characters</span>
                            </div>
                            <div class="flex items-center gap-1.5" :class="hasUppercase ? 'text-[var(--accent)] font-bold' : 'text-[var(--muted)]'">
                                <span x-show="hasUppercase" x-cloak class="inline-flex"><x-ere.icon name="check-circle" /></span>
                                <span x-show="!hasUppercase" class="inline-flex"><x-ere.icon name="circle-dot" /></span>
                                <span>Uppercase letter (A-Z)</span>
                            </div>
                            <div class="flex items-center gap-1.5" :class="hasLowercase ? 'text-[var(--accent)] font-bold' : 'text-[var(--muted)]'">
                                <span x-show="hasLowercase" x-cloak class="inline-flex"><x-ere.icon name="check-circle" /></span>
                                <span x-show="!hasLowercase" class="inline-flex"><x-ere.icon name="circle-dot" /></span>
                                <span>Lowercase letter (a-z)</span>
                            </div>
                            <div class="flex items-center gap-1.5" :class="hasNumber ? 'text-[var(--accent)] font-bold' : 'text-[var(--muted)]'">
                                <span x-show="hasNumber" x-cloak class="inline-flex"><x-ere.icon name="check-circle" /></span>
                                <span x-show="!hasNumber" class="inline-flex"><x-ere.icon name="circle-dot" /></span>
                                <span>Number (0-9)</span>
                            </div>
                            <div class="flex items-center gap-1.5 col-span-2" :class="hasSymbol ? 'text-[var(--accent)] font-bold' : 'text-[var(--muted)]'">
                                <span x-show="hasSymbol" x-cloak class="inline-flex"><x-ere.icon name="check-circle" /></span>
                                <span x-show="!hasSymbol" class="inline-flex"><x-ere.icon name="circle-dot" /></span>
                                <span>Special symbol (!@#$%^&*)</span>
                            </div>
                        </div>
                    </div>

                    <!-- Confirm Password -->
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
                            {{ __('staff.confirm_permanent_password') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input
                                :type="showConfirm ? 'text' : 'password'"
                                name="password_confirmation"
                                x-model="confirmPassword"
                                required
                                placeholder="Re-enter permanent password"
                                class="haven-input w-full text-xs px-3.5 py-3 pr-10 font-mono"
                            >
                            <button
                                type="button"
                                @click="showConfirm = !showConfirm"
                                aria-label="Toggle confirm password visibility"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-[var(--muted)] hover:text-[var(--ink)] inline-flex items-center justify-center cursor-pointer"
                            >
                                <span x-show="showConfirm" x-cloak class="inline-flex"><x-ere.icon name="eye-off" /></span>
                                <span x-show="!showConfirm" class="inline-flex"><x-ere.icon name="eye" /></span>
                            </button>
                        </div>
                        <div x-show="confirmPassword.length > 0" class="mt-1.5 text-[11px]">
                            <span x-show="isConfirmed" class="text-[var(--accent)] font-bold flex items-center gap-1">
                                <x-ere.icon name="check" /> <span>Passwords match</span>
                            </span>
                            <span x-show="!isConfirmed" class="text-rose-600 dark:text-rose-400 font-bold flex items-center gap-1">
                                <x-ere.icon name="x" /> <span>Passwords do not match</span>
                            </span>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button
                        type="submit"
                        class="btn btn-primary haven-btn-press w-full py-3.5 flex items-center justify-center gap-2 disabled:opacity-50"
                        :disabled="!hasMinLength || !isConfirmed"
                    >
                        <x-ere.icon name="check" />
                        <span>Establish Permanent Password &amp; Access Platform</span>
                    </button>
                </form>
            </div>

            <!-- Security Assurance Note -->
            <p class="text-center text-[11px] text-[var(--muted)] inline-flex items-center justify-center gap-1.5 w-full">
                <x-ere.icon name="lock-keyhole" class="shrink-0" />
                <span>Protected by ERE Platform Security. Permanent passwords are encrypted using salted bcrypt hashing and are inaccessible to administrators.</span>
            </p>

        </div>
    </main>

    <!-- Footer -->
    <footer class="py-4 text-center text-xs text-[var(--muted)] border-t border-[var(--line)] bg-[var(--surface)]/60">
        &copy; {{ date('Y') }} Ethiopian Real Estate Marketplace (ERE). All rights reserved.
    </footer>

</body>
</html>
