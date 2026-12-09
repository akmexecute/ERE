@php
    $cmaBrand = app(\App\Domains\CMA\Services\CmaThemeManager::class)->resolveBrand();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Accept Staff Invitation — {{ $cmaBrand['site_title'] }}</title>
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
<body class="h-full bg-[var(--bg)] text-[var(--ink)] flex flex-col justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md text-center space-y-2 haven-reveal">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5" title="{{ $cmaBrand['site_title'] }}">
            <x-cma.brand-logo size="lg" labelMode="both" />
        </a>
        <h1 class="text-2xl font-bold font-display text-[var(--ink)] tracking-tight mt-2">
            Staff Account Activation
        </h1>
        <p class="text-xs text-[var(--muted)]">
            Secure self-service onboarding for Ethiopian Real Estate Marketplace
        </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-lg haven-reveal">
        <div class="haven-card p-6 sm:p-8 shadow-xl text-[var(--ink)] space-y-6">

            <!-- Employee & Role Badge -->
            <div class="haven-card-muted p-4 text-xs space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[var(--muted)] font-medium">Invited Employee:</span>
                    <span class="font-bold text-[var(--ink)]">{{ $profile->full_name }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[var(--muted)] font-medium">Work Email:</span>
                    <span class="font-bold text-[var(--ink)] font-mono break-all">{{ $workEmail }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[var(--muted)] font-medium">Department:</span>
                    <span class="font-bold text-[var(--ink)]">{{ $profile->department }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[var(--muted)] font-medium">Assigned Role:</span>
                    <span class="haven-pill inline-flex items-center gap-1">
                        <x-ere.icon name="shield-check" />
                        <span>{{ $profile->role?->name_en }}</span>
                    </span>
                </div>
                <div class="flex items-center justify-between border-t border-[var(--line)] pt-2">
                    <span class="text-[var(--muted)] text-[11px]">Expires At:</span>
                    <span class="font-medium text-[var(--muted)] text-[11px]">{{ $invitation->expires_at->format('M d, Y H:i T') }}</span>
                </div>
            </div>

            <!-- Error Messages -->
            @if($errors->any())
                <div class="p-4 rounded-[16px] bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-800 dark:text-rose-200 text-xs space-y-1 haven-fade">
                    <div class="font-bold">Please check the errors below:</div>
                    <ul class="list-disc pl-5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- State 1: Expired -->
            @if($invitation->isExpired())
                <div class="p-5 rounded-[20px] bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-900 dark:text-rose-200 text-xs text-center space-y-2">
                    <div class="w-10 h-10 rounded-full bg-rose-100 dark:bg-rose-900/40 flex items-center justify-center mx-auto"><x-ere.icon name="hourglass" /></div>
                    <div class="font-bold text-sm">Invitation Expired</div>
                    <p class="text-[var(--muted)]">This 48-hour invitation link expired on {{ $invitation->expires_at->format('M d, Y H:i') }}. For security, tokens cannot be reused once expired.</p>
                    <div class="pt-2">
                        <a href="{{ route('login') }}" class="btn btn-primary haven-btn-press inline-block">Return to Login</a>
                    </div>
                </div>

            <!-- State 2: Revoked -->
            @elseif($invitation->isRevoked())
                <div class="haven-card-muted p-5 text-[var(--ink)] text-xs text-center space-y-2">
                    <div class="w-10 h-10 rounded-full bg-[var(--surface)] border border-[var(--line)] flex items-center justify-center mx-auto"><x-ere.icon name="ban" /></div>
                    <div class="font-bold text-sm">Invitation Revoked</div>
                    <p class="text-[var(--muted)]">This invitation has been revoked or superseded by a newer invitation. Please check your inbox for a newer email or contact your administrator.</p>
                </div>

            <!-- State 3: Already Accepted -->
            @elseif($invitation->isAccepted())
                <div class="p-5 rounded-[20px] bg-[var(--accent-soft)] border border-[var(--accent)]/20 text-[var(--accent)] text-xs text-center space-y-2">
                    <div class="w-10 h-10 rounded-full bg-[var(--surface)] border border-[var(--accent)]/25 flex items-center justify-center mx-auto"><x-ere.icon name="check" /></div>
                    <div class="font-bold text-sm">Already Activated</div>
                    <p class="text-[var(--ink)]">This staff profile has already been activated and linked to an account.</p>
                    <div class="pt-2">
                        <a href="{{ route('login') }}" class="btn btn-primary haven-btn-press inline-block">Proceed to Sign In</a>
                    </div>
                </div>

            <!-- State 4: Valid Invitation -->
            @else
                <form method="POST" action="{{ route('staff.invitations.accept.store', $token) }}" class="space-y-4">
                    @csrf

                    <!-- Case A: Currently Authenticated User -->
                    @if($currentUser)
                        <div class="haven-card-muted p-4 text-[var(--ink)] text-xs space-y-2">
                            <div class="font-bold">Active User Session Detected</div>
                            <p>You are signed in as <strong>{{ $currentUser->name }}</strong> ({{ $currentUser->email }}).</p>
                            <p class="text-[var(--muted)]">Accepting will link the <strong class="text-[var(--accent)]">{{ $profile->department }}</strong> staff responsibilities to your account while preserving your personal marketplace activities.</p>
                        </div>

                    <!-- Case B: Existing Account Found for Work Email -->
                    @elseif($existingUser)
                        <div class="haven-card-muted p-4 text-[var(--ink)] text-xs space-y-2">
                            <div class="font-bold">Existing Account Found</div>
                            <p>An existing account exists for <strong>{{ $workEmail }}</strong>. Enter your account password to verify identity and link your staff profile.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Account Password <span class="text-rose-500">*</span></label>
                            <input
                                type="password"
                                name="password"
                                required
                                placeholder="••••••••"
                                class="haven-input w-full text-xs px-3.5 py-2.5"
                            >
                        </div>

                    <!-- Case C: Brand New User -->
                    @else
                        <div class="space-y-3">
                            <div class="text-xs text-[var(--muted)]">
                                Please establish your personal login credentials below. Administrators never see or handle your password.
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Your Full Name <span class="text-rose-500">*</span></label>
                                <input
                                    type="text"
                                    name="name"
                                    value="{{ old('name', $profile->full_name) }}"
                                    required
                                    class="haven-input w-full text-xs px-3.5 py-2.5"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Mobile Phone (Ethiopian Number) <span class="text-rose-500">*</span></label>
                                <input
                                    type="text"
                                    name="phone"
                                    value="{{ old('phone', $profile->phone) }}"
                                    required
                                    placeholder="0911223344 or +251911223344"
                                    class="haven-input w-full text-xs px-3.5 py-2.5"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Create Secure Password <span class="text-rose-500">*</span></label>
                                <input
                                    type="password"
                                    name="password"
                                    required
                                    minlength="8"
                                    placeholder="At least 8 characters..."
                                    class="haven-input w-full text-xs px-3.5 py-2.5"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Confirm Password <span class="text-rose-500">*</span></label>
                                <input
                                    type="password"
                                    name="password_confirmation"
                                    required
                                    minlength="8"
                                    placeholder="Confirm password..."
                                    class="haven-input w-full text-xs px-3.5 py-2.5"
                                >
                            </div>
                        </div>
                    @endif

                    <div class="pt-3">
                        <button
                            type="submit"
                            class="btn btn-primary haven-btn-press w-full py-3 flex items-center justify-center gap-2"
                        >
                            <x-ere.icon name="check" />
                            <span>{{ __('staff.accept_invitation') }}</span>
                        </button>
                    </div>
                </form>
            @endif

        </div>

        <div class="text-center text-xs text-[var(--muted)] mt-6">
            &copy; {{ date('Y') }} Ethiopian Real Estate Marketplace. All rights reserved.
        </div>
    </div>
</body>
</html>
