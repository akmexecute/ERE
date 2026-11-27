<x-app-layout>
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
        <!-- Header & Breadcrumb -->
        <div class="border-b border-[#e7e7ea] pb-6">
            <nav class="text-xs text-[#6e6e73] mb-1 flex items-center gap-2">
                <a href="{{ route('maintenance.index') }}" class="hover:text-[#315c50] transition">Maintenance</a>
                <span>/</span>
                <span class="text-[#1d1d1f] font-medium">New Request</span>
            </nav>
            <h1 class="text-3xl font-semibold text-[#1d1d1f] tracking-tight">Report a Maintenance Issue</h1>
            <p class="text-sm text-[#6e6e73] mt-1">Submit a detailed work order for repairs, utility malfunctions, or structural maintenance.</p>
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                <div class="font-bold">Please correct the following errors:</div>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('maintenance.store') }}" class="ere-panel p-6 sm:p-8 space-y-6">
            @csrf

            <!-- Property Selection -->
            <div>
                <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">Select Property <span class="text-rose-600">*</span></label>
                <select name="property_id" required class="ere-input w-full text-sm">
                    <option value="">-- Choose Managed Property --</option>
                    @foreach($properties as $property)
                        <option value="{{ $property->id }}" {{ (old('property_id', $selectedPropertyId) == $property->id) ? 'selected' : '' }}>
                            {{ $property->title_en }} ({{ $property->property_code }}) — {{ $property->city?->name_en ?? 'Addis Ababa' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Category & Priority Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">Maintenance Category <span class="text-rose-600">*</span></label>
                    <select name="category" required class="ere-input w-full text-sm">
                        @foreach($categories as $category)
                            <option value="{{ $category->value }}" {{ old('category') === $category->value ? 'selected' : '' }}>
                                {{ $category->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">Priority Level <span class="text-rose-600">*</span></label>
                    <select name="priority" required class="ere-input w-full text-sm">
                        @foreach($priorities as $priority)
                            <option value="{{ $priority->value }}" {{ (old('priority', 'normal') === $priority->value) ? 'selected' : '' }}>
                                {{ $priority->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Title -->
            <div>
                <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">Issue Summary / Title <span class="text-rose-600">*</span></label>
                <input
                    type="text"
                    name="title"
                    value="{{ old('title') }}"
                    required
                    placeholder="e.g. Master bathroom pipe leaking under sink"
                    class="ere-input w-full text-sm"
                >
            </div>

            <!-- Description -->
            <div>
                <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">Detailed Description <span class="text-rose-600">*</span></label>
                <textarea
                    name="description"
                    rows="4"
                    required
                    placeholder="Describe the exact location, symptoms, urgency, and any attempted measures..."
                    class="ere-input w-full text-sm"
                >{{ old('description') }}</textarea>
            </div>

            <!-- Estimated Cost & Billable Party -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-4 border-t border-[#e7e7ea]">
                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">Estimated Cost (ETB)</label>
                    <div class="relative rounded-full">
                        <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-xs font-mono text-[#6e6e73]">ETB</span>
                        <input
                            type="number"
                            step="0.01"
                            name="estimated_cost_etb"
                            value="{{ old('estimated_cost_etb', '0.00') }}"
                            class="ere-input w-full pl-12 text-sm"
                        >
                    </div>
                    <span class="text-[11px] text-[#6e6e73]">Can be refined later after contractor assessment.</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">Billable Responsibility</label>
                    <select name="billable_party" class="ere-input w-full text-sm">
                        <option value="owner" {{ old('billable_party') === 'owner' ? 'selected' : '' }}>Property Owner</option>
                        <option value="tenant" {{ old('billable_party') === 'tenant' ? 'selected' : '' }}>Tenant (Damage / Misuse)</option>
                        <option value="company" {{ old('billable_party') === 'company' ? 'selected' : '' }}>Management Company</option>
                        <option value="warranty" {{ old('billable_party') === 'warranty' ? 'selected' : '' }}>Developer / Contractor Warranty</option>
                    </select>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="pt-6 border-t border-[#e7e7ea] flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('maintenance.index') }}" class="px-5 py-2.5 rounded-full border border-[#e7e7ea] bg-white text-[#1d1d1f] text-sm font-semibold hover:bg-[#f5f5f7] transition">
                    Cancel
                </a>
                <button
                    type="submit"
                    class="px-6 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-sm font-semibold transition cursor-pointer"
                >
                    Submit Maintenance Ticket
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
