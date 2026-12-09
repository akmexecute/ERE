<x-app-layout>
    <x-slot name="title">Submit Support Ticket — Ethiopian Real Estate Marketplace</x-slot>

    <div class="ere-dashboard-theme min-h-screen bg-[var(--bg)] pb-14 text-[var(--ink)]">
        <!-- Dark Architectural Navy Hero Banner -->
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 space-y-2">
                <nav class="haven-breadcrumb mb-0">
                    <a href="{{ route('support.tickets.index') }}">Support Desk</a>
                    <span>/</span>
                    <span class="font-semibold">New Ticket</span>
                </nav>
                <h1 class="font-display text-3xl sm:text-4xl font-extrabold tracking-tight text-white">
                    Submit Support Ticket
                </h1>
                <p class="text-xs sm:text-sm text-white/80">
                    Describe your inquiry or issue. Our support and verification officers will review and respond promptly.
                </p>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 pt-8 space-y-6">

        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/40 text-rose-800 dark:text-rose-200 text-xs space-y-1">
                @foreach ($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('support.tickets.store') }}" class="haven-card haven-reveal p-6 sm:p-8 space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
                        Category <span class="text-rose-500">*</span>
                    </label>
                    <select
                        name="category"
                        required
                        class="haven-select text-xs"
                    >
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ old('category') === $cat ? 'selected' : '' }}>
                                {{ ucfirst($cat) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
                        Priority
                    </label>
                    <select
                        name="priority"
                        class="haven-select text-xs"
                    >
                        @foreach($priorities as $pri)
                            <option value="{{ $pri }}" {{ (old('priority', 'normal') === $pri) ? 'selected' : '' }}>
                                {{ ucfirst($pri) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
                    Subject <span class="text-rose-600">*</span>
                </label>
                <input
                    type="text"
                    name="subject"
                    value="{{ old('subject') }}"
                    required
                    maxlength="200"
                    placeholder="Brief summary of your inquiry..."
                    class="haven-input text-xs"
                >
            </div>

            <div>
                <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
                    Description &amp; Details <span class="text-rose-600">*</span>
                </label>
                <textarea
                    name="description"
                    rows="6"
                    required
                    maxlength="5000"
                    placeholder="Please explain the issue or question in detail, including relevant property codes or reference numbers..."
                    class="haven-textarea text-xs leading-relaxed"
                >{{ old('description') }}</textarea>
            </div>

            <div class="pt-4 flex flex-wrap items-center justify-end gap-3 border-t border-[var(--line)]">
                <a
                    href="{{ route('support.tickets.index') }}"
                    class="btn haven-btn-press text-xs"
                >
                    Cancel
                </a>
                <button
                    type="submit"
                    class="btn btn-primary haven-btn-press text-xs cursor-pointer"
                >
                    Submit Ticket
                </button>
            </div>
        </form>
        </div>
    </div>
</x-app-layout>
