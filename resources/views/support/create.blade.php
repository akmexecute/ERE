<x-ere.dashboard-shell
    :title="__('Submit Support Ticket')"
    :subtitle="__('Describe your inquiry or issue. Our support and verification officers will review and respond promptly.')"
    activeWorkspace="personal"
    activeNav="overview"
    :breadcrumbs="[
        ['label' => __('Support Desk'), 'url' => route('support.tickets.index')],
        ['label' => __('New Ticket')]
    ]"
>
    <div class="space-y-6 text-[var(--ink)]">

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
</x-ere.dashboard-shell>
