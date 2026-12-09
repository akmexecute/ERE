<x-app-layout>
    <div class="min-h-[calc(100vh-10rem)] bg-[var(--bg)] text-[var(--ink)] flex items-center justify-center py-8 sm:py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden">

        <div class="w-full max-w-lg mx-auto haven-card haven-reveal p-6 sm:p-10 space-y-6">
            <div class="space-y-2.5 text-center">
                <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)] border border-[var(--line)] mb-2">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </div>
                <h1 class="text-2xl sm:text-3xl text-[var(--ink)] font-bold tracking-tight font-display">
                    Verify Your Email Address
                </h1>
                <p class="text-xs sm:text-sm text-[var(--muted)] leading-relaxed">
                    Thanks for registering with EthioProperty! Before accessing certain verified features, please verify your email address by clicking on the link we just sent to you.
                </p>
            </div>

            @if (session('status') == 'verification-link-sent' || session('status'))
                <div class="p-3.5 haven-card-muted bg-[var(--accent-soft)] border-[var(--accent)]/25 text-xs font-semibold text-[var(--accent)] text-center haven-fade">
                    A new verification link has been sent to the email address associated with your account.
                </div>
            @endif

            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-5 border-t border-[var(--line)]">
                <form method="POST" action="{{ route('verification.send') }}" class="w-full sm:w-auto">
                    @csrf
                    <button
                        type="submit"
                        class="btn btn-primary w-full sm:w-auto justify-center text-xs cursor-pointer haven-btn-press"
                    >
                        Resend Verification Email
                    </button>
                </form>

                <form method="POST" action="{{ route('logout') }}" class="w-full sm:w-auto text-center">
                    @csrf
                    <button type="submit" class="text-xs text-[var(--muted)] hover:text-[var(--ink)] underline cursor-pointer font-medium">
                        Sign Out
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
