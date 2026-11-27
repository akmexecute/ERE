<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Accept Staff Invitation — EthioProperty</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=Noto+Sans+Ethiopic:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-[#f5f5f7] text-[#1d1d1f] flex flex-col justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md text-center space-y-2">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5">
            <span class="h-9 w-9 rounded-[12px] bg-[#1d1d1f] text-white flex items-center justify-center font-bold text-base">
                E
            </span>
            <span class="font-bold text-xl text-[#1d1d1f] tracking-tight">
                ere <span class="text-[#315c50]">· EthioProperty</span>
            </span>
        </a>
        <h1 class="text-2xl font-bold text-[#1d1d1f] tracking-tight mt-2">
            Staff Account Activation
        </h1>
        <p class="text-xs text-[#6e6e73]">
            Secure self-service onboarding for Ethiopian Real Estate Marketplace
        </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-lg">
        <div class="bg-white rounded-[28px] p-6 sm:p-8 shadow-[0_20px_60px_rgba(29,29,31,0.08)] text-[#1d1d1f] border border-[#e7e7ea] space-y-6">

            <!-- Employee & Role Badge -->
            <div class="p-4 rounded-[18px] bg-[#f5f5f7] border border-[#e7e7ea] text-xs space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[#6e6e73] font-medium">Invited Employee:</span>
                    <span class="font-bold text-[#1d1d1f]">{{ $profile->full_name }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[#6e6e73] font-medium">Work Email:</span>
                    <span class="font-bold text-[#1d1d1f] font-mono break-all">{{ $workEmail }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[#6e6e73] font-medium">Department:</span>
                    <span class="font-bold text-[#1d1d1f]">{{ $profile->department }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[#6e6e73] font-medium">Assigned Role:</span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#dce8e2] text-[#315c50] font-semibold text-[11px]">
                        🛡️ {{ $profile->role?->name_en }}
                    </span>
                </div>
                <div class="flex items-center justify-between border-t border-[#e7e7ea] pt-2">
                    <span class="text-[#6e6e73] text-[11px]">Expires At:</span>
                    <span class="font-medium text-[#6e6e73] text-[11px]">{{ $invitation->expires_at->format('M d, Y H:i T') }}</span>
                </div>
            </div>

            <!-- Error Messages -->
            @if($errors->any())
                <div class="p-4 rounded-[16px] bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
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
                <div class="p-5 rounded-[20px] bg-rose-50 border border-rose-200 text-rose-900 text-xs text-center space-y-2">
                    <div class="text-2xl">⌛</div>
                    <div class="font-bold text-sm">Invitation Expired</div>
                    <p class="text-[#6e6e73]">This 48-hour invitation link expired on {{ $invitation->expires_at->format('M d, Y H:i') }}. For security, tokens cannot be reused once expired.</p>
                    <div class="pt-2">
                        <a href="{{ route('login') }}" class="inline-block px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold text-xs transition">Return to Login</a>
                    </div>
                </div>

            <!-- State 2: Revoked -->
            @elseif($invitation->isRevoked())
                <div class="p-5 rounded-[20px] bg-[#f5f5f7] border border-[#e7e7ea] text-[#1d1d1f] text-xs text-center space-y-2">
                    <div class="text-2xl">🚫</div>
                    <div class="font-bold text-sm">Invitation Revoked</div>
                    <p class="text-[#6e6e73]">This invitation has been revoked or superseded by a newer invitation. Please check your inbox for a newer email or contact your administrator.</p>
                </div>

            <!-- State 3: Already Accepted -->
            @elseif($invitation->isAccepted())
                <div class="p-5 rounded-[20px] bg-[#dce8e2] border border-[#315c50]/20 text-[#315c50] text-xs text-center space-y-2">
                    <div class="text-2xl">✓</div>
                    <div class="font-bold text-sm">Already Activated</div>
                    <p class="text-[#1d1d1f]">This staff profile has already been activated and linked to an account.</p>
                    <div class="pt-2">
                        <a href="{{ route('login') }}" class="inline-block px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold text-xs transition">Proceed to Sign In</a>
                    </div>
                </div>

            <!-- State 4: Valid Invitation -->
            @else
                <form method="POST" action="{{ route('staff.invitations.accept.store', $token) }}" class="space-y-4">
                    @csrf

                    <!-- Case A: Currently Authenticated User -->
                    @if($currentUser)
                        <div class="p-4 rounded-[16px] bg-[#ece8df] border border-[#e7e7ea] text-[#1d1d1f] text-xs space-y-2">
                            <div class="font-bold">Active User Session Detected</div>
                            <p>You are signed in as <strong>{{ $currentUser->name }}</strong> ({{ $currentUser->email }}).</p>
                            <p class="text-[#6e6e73]">Accepting will link the <strong class="text-[#315c50]">{{ $profile->department }}</strong> staff responsibilities to your account while preserving your personal marketplace activities.</p>
                        </div>

                    <!-- Case B: Existing Account Found for Work Email -->
                    @elseif($existingUser)
                        <div class="p-4 rounded-[16px] bg-[#ece8df] border border-[#e7e7ea] text-[#1d1d1f] text-xs space-y-2">
                            <div class="font-bold">Existing Account Found</div>
                            <p>An existing account exists for <strong>{{ $workEmail }}</strong>. Enter your account password to verify identity and link your staff profile.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">Account Password <span class="text-rose-500">*</span></label>
                            <input
                                type="password"
                                name="password"
                                required
                                placeholder="••••••••"
                                class="w-full text-xs ere-input px-3.5 py-2.5"
                            >
                        </div>

                    <!-- Case C: Brand New User -->
                    @else
                        <div class="space-y-3">
                            <div class="text-xs text-[#6e6e73]">
                                Please establish your personal login credentials below. Administrators never see or handle your password.
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">Your Full Name <span class="text-rose-500">*</span></label>
                                <input
                                    type="text"
                                    name="name"
                                    value="{{ old('name', $profile->full_name) }}"
                                    required
                                    class="w-full text-xs ere-input px-3.5 py-2.5"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">Mobile Phone (Ethiopian Number) <span class="text-rose-500">*</span></label>
                                <input
                                    type="text"
                                    name="phone"
                                    value="{{ old('phone', $profile->phone) }}"
                                    required
                                    placeholder="0911223344 or +251911223344"
                                    class="w-full text-xs ere-input px-3.5 py-2.5"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">Create Secure Password <span class="text-rose-500">*</span></label>
                                <input
                                    type="password"
                                    name="password"
                                    required
                                    minlength="8"
                                    placeholder="At least 8 characters..."
                                    class="w-full text-xs ere-input px-3.5 py-2.5"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">Confirm Password <span class="text-rose-500">*</span></label>
                                <input
                                    type="password"
                                    name="password_confirmation"
                                    required
                                    minlength="8"
                                    placeholder="Confirm password..."
                                    class="w-full text-xs ere-input px-3.5 py-2.5"
                                >
                            </div>
                        </div>
                    @endif

                    <div class="pt-3">
                        <button
                            type="submit"
                            class="w-full py-3 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold text-xs transition flex items-center justify-center gap-2 cursor-pointer"
                        >
                            <span>✓</span>
                            <span>{{ __('staff.accept_invitation') }}</span>
                        </button>
                    </div>
                </form>
            @endif

        </div>

        <div class="text-center text-xs text-[#6e6e73] mt-6">
            &copy; {{ date('Y') }} Ethiopian Real Estate Marketplace. All rights reserved.
        </div>
    </div>
</body>
</html>
