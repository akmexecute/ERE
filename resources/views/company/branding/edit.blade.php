<x-ere.dashboard-shell
    :title="$company->legal_name . ' — ' . __('Branding & Public Profile')"
    :subtitle="__('Manage company logos, cover banners, brand accent colors, and multilingual descriptions for the public marketplace.')"
    activeWorkspace="company"
    activeNav="company_branding"
    :company="$company"
    :breadcrumbs="[
        ['label' => __('Dashboard'), 'url' => route('dashboard')],
        ['label' => $company->legal_name],
        ['label' => __('Branding & Identity')]
    ]"
>
    <x-slot:actions>
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('companies.show', $company->slug) }}"
                target="_blank"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full border border-[#e7e7ea] bg-white text-xs font-semibold text-[#1d1d1f] hover:bg-[#f5f5f7] transition shadow-xs"
            >
                <span>🌐</span>
                <span>{{ __('View Public Profile') }}</span>
            </a>
            <a
                href="{{ route('company.members.index', $company->id) }}"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full border border-[#e7e7ea] bg-white text-xs font-semibold text-[#1d1d1f] hover:bg-[#f5f5f7] transition shadow-xs"
            >
                <span>👥</span>
                <span>{{ __('Team Members') }}</span>
            </a>
        </div>
    </x-slot:actions>

    <!-- Session Feedback -->
    @if(session('status'))
        <div class="mb-6 p-4 rounded-2xl bg-[#dce8e2] border border-[#315c50]/20 text-[#315c50] text-sm font-medium flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span>✅</span>
                <span>{{ session('status') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-[#315c50] hover:text-[#1d1d1f] font-bold">&times;</button>
        </div>
    @endif

    @if($errors->any())
        <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
            <div class="font-semibold mb-1 flex items-center gap-2">
                <span>⚠️</span>
                <span>{{ __('Please correct the following errors:') }}</span>
            </div>
            <ul class="list-disc pl-5 space-y-1 text-xs">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Scoped Isolation Notice -->
    <div class="mb-6 p-4 rounded-2xl bg-[#ece8df] border border-[#e7e7ea] text-[#1d1d1f] text-xs flex items-start gap-3">
        <span class="text-[#315c50] text-base">ℹ️</span>
        <div>
            <strong class="text-[#1d1d1f] font-semibold">{{ __('Company-Scoped Branding Isolation') }}</strong>
            <p class="mt-0.5 text-[#6e6e73] leading-relaxed">
                {{ __('Brand colors, logos, and banners customized here apply strictly to this company\'s public profile, developer directory cards, and managed property listings. Platform-wide themes, navigation menus, and other companies remain unaffected.') }}
            </p>
        </div>
    </div>

    <form method="POST" action="{{ route('company.branding.update', $company) }}" enctype="multipart/form-data" class="space-y-8">
        @csrf
        @method('PUT')

        <!-- Card 1: Visual Identity & Media -->
        <div class="ere-panel overflow-hidden">
            <div class="p-5 border-b border-[#e7e7ea] bg-[#f5f5f7] flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-[#1d1d1f]">{{ __('1. Visual Identity & Brand Styling') }}</h3>
                    <p class="text-xs text-[#6e6e73] mt-0.5">{{ __('Logos, hero cover banners, and primary brand accent color.') }}</p>
                </div>
                <span class="text-xs font-mono text-[#6e6e73]">ID: {{ $company->id }}</span>
            </div>

            <div class="p-6 space-y-6">
                <!-- Cover Banner -->
                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-2">
                        {{ __('Cover Banner Image') }}
                        <span class="text-[#6e6e73] font-normal">({{ __('Recommended: 1920x480px, max 8MB') }})</span>
                    </label>

                    @if($company->cover_image_path)
                        <div class="mb-3 h-36 w-full rounded-2xl overflow-hidden bg-[#f5f5f7] border border-[#e7e7ea] relative group">
                            <img src="{{ asset('storage/' . $company->cover_image_path) }}" alt="Current Cover" class="w-full h-full object-cover">
                            <div class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition">
                                <span class="text-white text-xs font-semibold">{{ __('Current active banner') }}</span>
                            </div>
                        </div>
                    @endif

                    <input
                        type="file"
                        name="cover_file"
                        accept="image/jpeg,image/png,image/webp"
                        class="block w-full text-xs text-[#6e6e73] file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-[#dce8e2] file:text-[#315c50] hover:file:bg-[#315c50] hover:file:text-white cursor-pointer transition"
                    />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-4 border-t border-[#e7e7ea]">
                    <!-- Logo Upload -->
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-2">
                            {{ __('Company Logo') }}
                            <span class="text-[#6e6e73] font-normal">({{ __('Square format, max 5MB') }})</span>
                        </label>
                        <div class="flex items-center gap-4">
                            <div class="w-16 h-16 rounded-full border border-[#e7e7ea] bg-[#f5f5f7] overflow-hidden flex items-center justify-center shrink-0">
                                @if($company->logo_path)
                                    <img src="{{ asset('storage/' . $company->logo_path) }}" alt="Logo" class="w-full h-full object-cover">
                                @else
                                    <span class="text-xl font-semibold text-[#6e6e73]">{{ substr($company->legal_name, 0, 2) }}</span>
                                @endif
                            </div>
                            <input
                                type="file"
                                name="logo_file"
                                accept="image/jpeg,image/png,image/webp,image/svg+xml"
                                class="block w-full text-xs text-[#6e6e73] file:mr-3 file:py-1.5 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-[#dce8e2] file:text-[#315c50] hover:file:bg-[#315c50] hover:file:text-white cursor-pointer transition"
                            />
                        </div>
                    </div>

                    <!-- Brand Accent Color -->
                    <div x-data="{ color: '{{ old('brand_accent_color', $company->brand_accent_color ?? '#315c50') }}' }">
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-2">
                            {{ __('Brand Accent Color') }}
                        </label>
                        <div class="flex flex-wrap items-center gap-3">
                            <input
                                type="color"
                                x-model="color"
                                class="w-10 h-10 p-0 border border-[#e7e7ea] rounded-xl cursor-pointer shrink-0"
                            />
                            <input
                                type="text"
                                name="brand_accent_color"
                                x-model="color"
                                placeholder="#315c50"
                                class="ere-input w-32 text-xs font-mono uppercase p-2"
                            />
                            <div class="flex items-center gap-2">
                                <span class="w-4 h-4 rounded-full border border-[#e7e7ea]" :style="'background-color: ' + color"></span>
                                <span class="text-[11px] text-[#6e6e73]">{{ __('Applied to badges & highlights') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 2: Multilingual Descriptions -->
        <div class="ere-panel overflow-hidden">
            <div class="p-5 border-b border-[#e7e7ea] bg-[#f5f5f7]">
                <h3 class="text-sm font-semibold text-[#1d1d1f]">{{ __('2. Multilingual Company Overviews') }}</h3>
                <p class="text-xs text-[#6e6e73] mt-0.5">{{ __('Provide clear descriptions in English, Amharic, and Afaan Oromo.') }}</p>
            </div>

            <div class="p-6 space-y-5">
                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">
                        {{ __('English Description') }}
                    </label>
                    <textarea
                        name="description_en"
                        rows="4"
                        placeholder="{{ __('Detailed company bio, years of operation, development specialties...') }}"
                        class="ere-input w-full text-xs p-3"
                    >{{ old('description_en', $company->description_en) }}</textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-3 border-t border-[#e7e7ea]">
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">
                            {{ __('Amharic Description (የድርጅት መግለጫ)') }}
                        </label>
                        <textarea
                            name="description_am"
                            rows="4"
                            dir="auto"
                            placeholder="ስለ ድርጅቱ አጭር መግለጫ እዚህ ያስገቡ..."
                            class="ere-input w-full text-xs p-3 font-ethiopic"
                        >{{ old('description_am', $company->description_am) }}</textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">
                            {{ __('Afaan Oromo Description (Ibsa Dhaabbataa)') }}
                        </label>
                        <textarea
                            name="description_om"
                            rows="4"
                            placeholder="Ibsa gabaabaa waa'ee dhaabbatichaa asitti barreessi..."
                            class="ere-input w-full text-xs p-3"
                        >{{ old('description_om', $company->description_om) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 3: Contact & Headquarters Details -->
        <div class="ere-panel overflow-hidden">
            <div class="p-5 border-b border-[#e7e7ea] bg-[#f5f5f7]">
                <h3 class="text-sm font-semibold text-[#1d1d1f]">{{ __('3. Public Contact & Headquarters Details') }}</h3>
                <p class="text-xs text-[#6e6e73] mt-0.5">{{ __('Displayed on the public developer directory profile.') }}</p>
            </div>

            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">
                        {{ __('Official Website') }}
                    </label>
                    <input
                        type="url"
                        name="website"
                        value="{{ old('website', $company->website) }}"
                        placeholder="https://example.com"
                        class="ere-input w-full text-xs p-2.5"
                    />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">
                        {{ __('Inquiries Phone') }}
                    </label>
                    <input
                        type="text"
                        name="phone"
                        value="{{ old('phone', $company->phone) }}"
                        placeholder="+251 91 123 4567"
                        class="ere-input w-full text-xs p-2.5"
                    />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">
                        {{ __('Public Email') }}
                    </label>
                    <input
                        type="email"
                        name="email"
                        value="{{ old('email', $company->email) }}"
                        placeholder="contact@company.com"
                        class="ere-input w-full text-xs p-2.5"
                    />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">
                        {{ __('City / Subcity') }}
                    </label>
                    <input
                        type="text"
                        name="city"
                        value="{{ old('city', $company->city) }}"
                        placeholder="e.g. Addis Ababa, Bole"
                        class="ere-input w-full text-xs p-2.5"
                    />
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">
                        {{ __('Headquarters Physical Address') }}
                    </label>
                    <input
                        type="text"
                        name="headquarters_address"
                        value="{{ old('headquarters_address', $company->headquarters_address) }}"
                        placeholder="e.g. Namibia St, Edna Mall Plaza 4th Floor"
                        class="ere-input w-full text-xs p-2.5"
                    />
                </div>
            </div>

            <div class="p-5 bg-[#f5f5f7] border-t border-[#e7e7ea] flex items-center justify-end gap-3">
                <a
                    href="{{ route('dashboard') }}"
                    class="px-5 py-2 rounded-full bg-white hover:bg-[#e7e7ea] text-[#1d1d1f] border border-[#e7e7ea] text-xs font-semibold transition"
                >
                    {{ __('Cancel') }}
                </a>
                <button
                    type="submit"
                    class="px-6 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold shadow-xs transition cursor-pointer"
                >
                    💾 {{ __('Save Branding Changes') }}
                </button>
            </div>
        </div>
    </form>
</x-ere.dashboard-shell>

