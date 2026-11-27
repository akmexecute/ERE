<x-app-layout>
    <x-slot name="title">Submit Support Ticket — Ethiopian Real Estate Marketplace</x-slot>

    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <!-- Header -->
        <div>
            <nav class="flex items-center gap-2 text-xs text-[#6e6e73] mb-1">
                <a href="{{ route('support.tickets.index') }}" class="text-[#315c50] hover:underline font-medium">Support Desk</a>
                <span>/</span>
                <span class="text-[#1d1d1f] font-semibold">New Ticket</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-[#1d1d1f]">
                Submit Support Ticket
            </h1>
            <p class="text-xs text-[#6e6e73] mt-1">
                Describe your inquiry or issue. Our support and verification officers will review and respond promptly.
            </p>
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                @foreach ($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('support.tickets.store') }}" class="ere-panel p-6 sm:p-8 space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">
                        Category <span class="text-rose-500">*</span>
                    </label>
                    <select
                        name="category"
                        required
                        class="ere-input w-full text-xs py-2.5"
                    >
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ old('category') === $cat ? 'selected' : '' }}>
                                {{ ucfirst($cat) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">
                        Priority
                    </label>
                    <select
                        name="priority"
                        class="ere-input w-full text-xs py-2.5"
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
                <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">
                    Subject <span class="text-rose-600">*</span>
                </label>
                <input
                    type="text"
                    name="subject"
                    value="{{ old('subject') }}"
                    required
                    maxlength="200"
                    placeholder="Brief summary of your inquiry..."
                    class="ere-input w-full text-xs py-2.5 px-3.5"
                >
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">
                    Description &amp; Details <span class="text-rose-600">*</span>
                </label>
                <textarea
                    name="description"
                    rows="6"
                    required
                    maxlength="5000"
                    placeholder="Please explain the issue or question in detail, including relevant property codes or reference numbers..."
                    class="ere-input w-full text-xs p-3.5 leading-relaxed"
                >{{ old('description') }}</textarea>
            </div>

            <div class="pt-4 flex flex-wrap items-center justify-end gap-3 border-t border-[#e7e7ea]">
                <a
                    href="{{ route('support.tickets.index') }}"
                    class="px-5 py-2.5 rounded-full bg-[#f5f5f7] hover:bg-[#e7e7ea] text-[#1d1d1f] border border-[#e7e7ea] text-xs font-semibold transition"
                >
                    Cancel
                </a>
                <button
                    type="submit"
                    class="px-6 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold shadow-xs transition"
                >
                    Submit Ticket
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
