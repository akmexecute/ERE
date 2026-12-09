<x-app-layout>
    <x-slot name="title">Notification Preferences — Ethiopian Real Estate Marketplace</x-slot>

    <div class="ere-dashboard-theme min-h-screen bg-[var(--bg)] pb-14 text-[var(--ink)]">
        <!-- Dark Architectural Navy Hero Banner -->
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 space-y-2">
                <nav class="haven-breadcrumb mb-0">
                    <a href="{{ route('dashboard') }}">Account</a>
                    <span>/</span>
                    <span class="font-semibold">Notifications</span>
                </nav>
                <h1 class="font-display text-3xl sm:text-4xl font-extrabold tracking-tight text-white">
                    Notification Preferences
                </h1>
                <p class="text-xs sm:text-sm text-white/80">
                    Customize how and where you receive inquiry leads, price alerts, and status changes across in-app, SMS, email, and Telegram.
                </p>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 pt-8 space-y-6">

        @if (session('success'))
            <div class="p-4 rounded-[18px] bg-[var(--accent-soft)] border border-[var(--accent)]/20 text-[var(--accent)] text-sm font-medium haven-fade">
                {{ session('success') }}
            </div>
        @endif

        <form method="POST" action="{{ route('notifications.preferences.update') }}" class="haven-card haven-reveal divide-y divide-[var(--line)] overflow-hidden">
            @csrf

            <!-- Essential Service Notifications Notice -->
            <div class="p-6 bg-[var(--surface-2)] space-y-1">
                <span class="text-xs font-bold text-[var(--ink)] flex items-center gap-1.5">
                    <span class="text-[var(--accent)]">🛡️</span>
                    <span>Essential Service Notifications</span>
                </span>
                <p class="text-xs text-[var(--muted)]">
                    Mandatory account security alerts, OTP sign-in codes, moderation notices, and legal disclosures are always delivered regardless of marketing settings.
                </p>
            </div>

            <!-- Delivery Channels -->
            <div class="p-6 space-y-5">
                <h2 class="text-xs font-bold uppercase tracking-wider text-[var(--accent)]">
                    Delivery Channels (SRS Section 81)
                </h2>

                <div class="space-y-4 haven-stagger">
                    <!-- In-App -->
                    <label class="flex items-start justify-between gap-4 cursor-pointer">
                        <div class="space-y-0.5">
                            <span class="text-xs font-bold text-[var(--ink)] block">In-App Notifications</span>
                            <span class="text-xs text-[var(--muted)] block">Receive instant badge updates and notifications within the platform dashboard.</span>
                        </div>
                        <input
                            type="checkbox"
                            name="channel_in_app"
                            value="1"
                            {{ $preferences->channel_in_app ? 'checked' : '' }}
                            class="rounded border-[var(--line)] accent-[var(--accent)] text-[var(--accent)] focus:ring-[var(--accent)] mt-1"
                        >
                    </label>

                    <!-- Email -->
                    <label class="flex items-start justify-between gap-4 cursor-pointer">
                        <div class="space-y-0.5">
                            <span class="text-xs font-bold text-[var(--ink)] block">Email Alerts</span>
                            <span class="text-xs text-[var(--muted)] block">Receive inquiry updates, saved-search matches, and daily market digests to your registered email.</span>
                        </div>
                        <input
                            type="checkbox"
                            name="channel_email"
                            value="1"
                            {{ $preferences->channel_email ? 'checked' : '' }}
                            class="rounded border-[var(--line)] accent-[var(--accent)] text-[var(--accent)] focus:ring-[var(--accent)] mt-1"
                        >
                    </label>

                    <!-- SMS -->
                    <label class="flex items-start justify-between gap-4 cursor-pointer">
                        <div class="space-y-0.5">
                            <span class="text-xs font-bold text-[var(--ink)] block">SMS (Short Message Service)</span>
                            <span class="text-xs text-[var(--muted)] block">Receive urgent buyer inquiry alerts and critical price drops directly to your Ethiopian mobile number.</span>
                        </div>
                        <input
                            type="checkbox"
                            name="channel_sms"
                            value="1"
                            {{ $preferences->channel_sms ? 'checked' : '' }}
                            class="rounded border-[var(--line)] accent-[var(--accent)] text-[var(--accent)] focus:ring-[var(--accent)] mt-1"
                        >
                    </label>

                    <!-- Push -->
                    <label class="flex items-start justify-between gap-4 cursor-pointer">
                        <div class="space-y-0.5">
                            <span class="text-xs font-bold text-[var(--ink)] block">Web / Mobile Push Notifications</span>
                            <span class="text-xs text-[var(--muted)] block">Receive real-time push alerts on your desktop or mobile browser.</span>
                        </div>
                        <input
                            type="checkbox"
                            name="channel_push"
                            value="1"
                            {{ $preferences->channel_push ? 'checked' : '' }}
                            class="rounded border-[var(--line)] accent-[var(--accent)] text-[var(--accent)] focus:ring-[var(--accent)] mt-1"
                        >
                    </label>

                    <!-- Telegram -->
                    <label class="flex items-start justify-between gap-4 cursor-pointer">
                        <div class="space-y-0.5">
                            <span class="text-xs font-bold text-[var(--ink)] block">Telegram Messenger</span>
                            <span class="text-xs text-[var(--muted)] block">Receive instant listing alerts and chat messages through the official ERE Telegram Bot.</span>
                        </div>
                        <input
                            type="checkbox"
                            name="channel_telegram"
                            value="1"
                            {{ $preferences->channel_telegram ? 'checked' : '' }}
                            class="rounded border-[var(--line)] accent-[var(--accent)] text-[var(--accent)] focus:ring-[var(--accent)] mt-1"
                        >
                    </label>
                </div>
            </div>

            <!-- Marketing & Market Intelligence Opt-In -->
            <div class="p-6 space-y-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-[var(--accent)]">
                    Market Intelligence &amp; Promotional Updates
                </h2>

                <label class="flex items-start justify-between gap-4 cursor-pointer">
                    <div class="space-y-0.5">
                        <span class="text-xs font-bold text-[var(--ink)] block">Platform Asking-Price Indicator Digests</span>
                        <span class="text-xs text-[var(--muted)] block">Receive weekly national market trends, city liquidity analyses, and platform news.</span>
                    </div>
                    <input
                        type="checkbox"
                        name="marketing_opt_in"
                        value="1"
                        {{ $preferences->marketing_opt_in ? 'checked' : '' }}
                        class="rounded border-[var(--line)] accent-[var(--accent)] text-[var(--accent)] focus:ring-[var(--accent)] mt-1"
                    >
                </label>
            </div>

            <div class="p-6 bg-[var(--surface-2)] flex items-center justify-end">
                <button
                    type="submit"
                    class="btn btn-primary haven-btn-press cursor-pointer"
                >
                    Save Preferences
                </button>
            </div>
        </form>
        </div>
    </div>
</x-app-layout>
