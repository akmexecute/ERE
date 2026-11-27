@props([])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-[#f5f5f7]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ __('staff.change_password') }} — ERE Platform</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Noto+Sans+Ethiopic:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full antialiased text-[#1d1d1f] bg-[#f5f5f7] font-sans flex flex-col justify-between">

    <!-- Header / Brand Bar -->
    <header class="py-5 px-6 sm:px-12 flex items-center justify-between bg-white/85 backdrop-blur-md border-b border-[#e7e7ea]">
        <div class="flex items-center gap-3">
            <div class="h-10 w-10 rounded-[14px] bg-[#1d1d1f] text-white font-bold flex items-center justify-center text-xl tracking-tight">
                E
            </div>
            <div>
                <span class="text-[#1d1d1f] font-bold tracking-tight text-lg">ere</span>
                <span class="text-xs text-[#6e6e73] block font-medium">Internal Staff Gateway</span>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="px-4 py-2 rounded-full bg-white hover:bg-[#f5f5f7] text-[#1d1d1f] text-xs font-semibold transition border border-[#e7e7ea]"
            >
                Log Out
            </button>
        </form>
    </header>

    <!-- Main Container -->
    <main class="flex-1 flex items-center justify-center p-4 sm:p-8">
        <div class="w-full max-w-xl mx-auto space-y-6">

            <!-- Security Badge & Title -->
            <div class="text-center space-y-2">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#ece8df] border border-[#e7e7ea] text-[#1d1d1f] text-xs font-semibold">
                    <span>🛡️</span>
                    <span>Mandatory First-Login Security Enforcement</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-bold text-[#1d1d1f] tracking-tight">
                    {{ __('staff.change_password') }}
                </h1>
                <p class="text-xs sm:text-sm text-[#6e6e73] max-w-md mx-auto">
                    {{ __('staff.change_password_description') }}
                </p>
            </div>

            <!-- Identity Badge Card -->
            <div class="p-4 rounded-[20px] bg-white border border-[#e7e7ea] text-xs text-[#1d1d1f] flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-full bg-[#dce8e2] text-[#315c50] font-bold flex items-center justify-center text-sm">
                        {{ strtoupper(substr($user->name, 0, 2)) }}
                    </div>
                    <div>
                        <div class="font-bold text-[#1d1d1f]">{{ $user->name }}</div>
                        <div class="text-[11px] text-[#6e6e73]">{{ $user->email }}</div>
                    </div>
                </div>
                <div class="text-right">
                    <span class="px-3 py-1 rounded-full bg-[#dce8e2] text-[#315c50] font-semibold text-[11px] inline-block">
                        {{ $staffProfile?->role?->name_en ?? 'Staff Member' }}
                    </span>
                    <div class="text-[10px] text-[#6e6e73] mt-0.5">{{ $staffProfile?->department ?? 'Operations' }}</div>
                </div>
            </div>

            @if(session('warning'))
                <div class="p-4 rounded-[18px] bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-center gap-3">
                    <span class="text-lg">⚠️</span>
                    <span>{{ session('warning') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="p-4 rounded-[18px] bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                    <div class="font-bold flex items-center gap-1.5">
                        <span>⚠️</span>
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
                class="bg-white rounded-[28px] p-6 sm:p-8 shadow-[0_20px_60px_rgba(29,29,31,0.08)] border border-[#e7e7ea] space-y-6"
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
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">
                            {{ __('staff.current_temporary_password') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input
                                :type="showCurrent ? 'text' : 'password'"
                                name="current_password"
                                x-model="currentPassword"
                                required
                                placeholder="Enter current temporary password provided to you"
                                class="w-full ere-input text-xs px-3.5 py-3 pr-10 font-mono"
                            >
                            <button
                                type="button"
                                @click="showCurrent = !showCurrent"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-[#6e6e73] hover:text-[#1d1d1f] text-xs font-bold"
                            >
                                <span x-text="showCurrent ? '🙈' : '👁️'"></span>
                            </button>
                        </div>
                    </div>

                    <!-- New Permanent Password -->
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">
                            {{ __('staff.new_permanent_password') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input
                                :type="showNew ? 'text' : 'password'"
                                name="password"
                                x-model="newPassword"
                                required
                                placeholder="Choose a strong, permanent password"
                                class="w-full ere-input text-xs px-3.5 py-3 pr-10 font-mono"
                            >
                            <button
                                type="button"
                                @click="showNew = !showNew"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-[#6e6e73] hover:text-[#1d1d1f] text-xs font-bold"
                            >
                                <span x-text="showNew ? '🙈' : '👁️'"></span>
                            </button>
                        </div>

                        <!-- Real-time Complexity Checklist -->
                        <div class="mt-3 p-3.5 rounded-[16px] bg-[#f5f5f7] border border-[#e7e7ea] grid grid-cols-2 gap-2 text-[11px]">
                            <div class="flex items-center gap-1.5" :class="hasMinLength ? 'text-[#315c50] font-bold' : 'text-[#6e6e73]'">
                                <span x-text="hasMinLength ? '✓' : '○'"></span>
                                <span>At least 8 characters</span>
                            </div>
                            <div class="flex items-center gap-1.5" :class="hasUppercase ? 'text-[#315c50] font-bold' : 'text-[#6e6e73]'">
                                <span x-text="hasUppercase ? '✓' : '○'"></span>
                                <span>Uppercase letter (A-Z)</span>
                            </div>
                            <div class="flex items-center gap-1.5" :class="hasLowercase ? 'text-[#315c50] font-bold' : 'text-[#6e6e73]'">
                                <span x-text="hasLowercase ? '✓' : '○'"></span>
                                <span>Lowercase letter (a-z)</span>
                            </div>
                            <div class="flex items-center gap-1.5" :class="hasNumber ? 'text-[#315c50] font-bold' : 'text-[#6e6e73]'">
                                <span x-text="hasNumber ? '✓' : '○'"></span>
                                <span>Number (0-9)</span>
                            </div>
                            <div class="flex items-center gap-1.5 col-span-2" :class="hasSymbol ? 'text-[#315c50] font-bold' : 'text-[#6e6e73]'">
                                <span x-text="hasSymbol ? '✓' : '○'"></span>
                                <span>Special symbol (!@#$%^&*)</span>
                            </div>
                        </div>
                    </div>

                    <!-- Confirm Password -->
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">
                            {{ __('staff.confirm_permanent_password') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input
                                :type="showConfirm ? 'text' : 'password'"
                                name="password_confirmation"
                                x-model="confirmPassword"
                                required
                                placeholder="Re-enter permanent password"
                                class="w-full ere-input text-xs px-3.5 py-3 pr-10 font-mono"
                            >
                            <button
                                type="button"
                                @click="showConfirm = !showConfirm"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-[#6e6e73] hover:text-[#1d1d1f] text-xs font-bold"
                            >
                                <span x-text="showConfirm ? '🙈' : '👁️'"></span>
                            </button>
                        </div>
                        <div x-show="confirmPassword.length > 0" class="mt-1.5 text-[11px]">
                            <span x-show="isConfirmed" class="text-[#315c50] font-bold flex items-center gap-1">
                                <span>✓</span> <span>Passwords match</span>
                            </span>
                            <span x-show="!isConfirmed" class="text-rose-600 font-bold flex items-center gap-1">
                                <span>✕</span> <span>Passwords do not match</span>
                            </span>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button
                        type="submit"
                        class="w-full py-3.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold text-xs flex items-center justify-center gap-2 transition disabled:opacity-50"
                        :disabled="!hasMinLength || !isConfirmed"
                    >
                        <span>✓</span>
                        <span>Establish Permanent Password &amp; Access Platform</span>
                    </button>
                </form>
            </div>

            <!-- Security Assurance Note -->
            <p class="text-center text-[11px] text-[#6e6e73]">
                🔐 Protected by ERE Platform Security. Permanent passwords are encrypted using salted bcrypt hashing and are inaccessible to administrators.
            </p>

        </div>
    </main>

    <!-- Footer -->
    <footer class="py-4 text-center text-xs text-[#6e6e73] border-t border-[#e7e7ea] bg-white/60">
        &copy; {{ date('Y') }} Ethiopian Real Estate Marketplace (ERE). All rights reserved.
    </footer>

</body>
</html>
