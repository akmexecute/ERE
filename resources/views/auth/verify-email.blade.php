<x-app-layout>
    <div class="min-h-[calc(100vh-10rem)] bg-[#f5f5f7] text-[#1d1d1f] flex items-center justify-center py-6 sm:py-10 px-4 sm:px-6 lg:px-8 relative overflow-hidden">

        <div class="w-full max-w-lg mx-auto ere-panel p-6 sm:p-10 space-y-6">
            <div class="space-y-2 text-center">
                <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-[#dce8e2] text-[#315c50] mb-2">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </div>
                <h1 class="text-2xl sm:text-3xl text-[#1d1d1f] font-bold tracking-tight">
                    Verify Your Email Address
                </h1>
                <p class="text-xs sm:text-sm text-[#6e6e73] leading-relaxed">
                    Thanks for registering with EthioProperty! Before accessing certain verified features, please verify your email address by clicking on the link we just sent to you.
                </p>
            </div>

            @if (session('status') == 'verification-link-sent' || session('status'))
                <div class="p-3.5 rounded-[14px] bg-[#dce8e2] border border-[#315c50]/20 text-xs font-semibold text-[#315c50] text-center">
                    A new verification link has been sent to the email address associated with your account.
                </div>
            @endif

            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-4 border-t border-[#e7e7ea]">
                <form method="POST" action="{{ route('verification.send') }}" class="w-full sm:w-auto">
                    @csrf
                    <button
                        type="submit"
                        class="w-full sm:w-auto py-2.5 px-6 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold uppercase tracking-wider transition active:scale-[0.99] cursor-pointer"
                    >
                        Resend Verification Email
                    </button>
                </form>

                <form method="POST" action="{{ route('logout') }}" class="w-full sm:w-auto text-center">
                    @csrf
                    <button type="submit" class="text-xs text-[#6e6e73] hover:text-[#1d1d1f] underline cursor-pointer">
                        Sign Out
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
