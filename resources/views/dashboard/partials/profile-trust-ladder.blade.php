@php
    $trustService = app(\App\Domains\Verification\Services\ProfileTrustStageService::class);
    $stages = $trustStages ?? $trustService->buildStagesForUser($user);
    $defaultStage = $initialTrustStage ?? $trustService->resolveInitialActiveStage($stages);
    $selectedFromOld = (int) old('submitted_level', 0);
    $initialOpenStage = ($selectedFromOld >= 1 && $selectedFromOld <= 5) ? $selectedFromOld : $defaultStage;
    $userOwnedProperties = $ownedProperties ?? collect();

    $propertiesPayload = $userOwnedProperties->map(function ($prop): array {
        $cityParts = array_filter([
            $prop->subcity?->name_en ?? null,
            $prop->city?->name_en ?? null,
        ]);

        return [
            'id' => $prop->id,
            'label' => $prop->title_en.' ('.$prop->property_code.')',
            'address' => (string) ($prop->address_line ?? $prop->title_en),
            'city_subcity' => implode(', ', $cityParts),
        ];
    })->values();
@endphp

<!-- Sequential Platform Trust & Verification Ladder -->
<div
    id="profile-trust-verification"
    class="haven-card haven-reveal p-6 sm:p-8 space-y-5"
    x-data="{
        selectedLevel: {{ $initialOpenStage }},
        submitting: false,
        idType: @js((string) old('id_type', $user->national_id_type === 'passport' ? 'passport' : 'fayda')),
        frontFileName: '',
        frontPreview: null,
        backFileName: '',
        backPreview: null,
        deedFileName: '',
        inspectionPhotoName: '',
        tradeLicenseFileName: '',
        tinFileName: '',
        phoneVerified: {{ $user->phone_verified_at ? 'true' : 'false' }},
        changingPhone: false,
        phoneInput: @js((string) ($user->phone ?? '')),
        verifiedPhoneLabel: @js((string) ($user->phone ?? '')),
        otpCode: '',
        otpSent: false,
        otpSending: false,
        otpVerifying: false,
        otpDebugCode: '',
        otpStatusMessage: '',
        otpErrorMessage: '',
        ownedProperties: @js($propertiesPayload),
        inspectionAddress: @js((string) old('property_address', '')),
        inspectionCitySubcity: @js((string) old('city_subcity', '')),
        async sendPhoneOtp() {
            this.otpErrorMessage = '';
            this.otpStatusMessage = '';
            this.otpSending = true;
            try {
                const response = await fetch('{{ route('identity.phone.send') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: JSON.stringify({ phone: this.phoneInput }),
                });
                const data = await response.json();
                if (!response.ok) {
                    const firstFieldErr = data.errors ? Object.values(data.errors).flat()[0] : null;
                    this.otpErrorMessage = firstFieldErr || data.message || 'Unable to send SMS code.';
                    return;
                }
                this.otpSent = true;
                this.phoneInput = data.phone || this.phoneInput;
                this.otpStatusMessage = data.message || 'Verification code sent.';
                this.otpDebugCode = data.debug_code || '';
            } catch (err) {
                this.otpErrorMessage = 'Network error while requesting SMS OTP. Please retry.';
            } finally {
                this.otpSending = false;
            }
        },
        async verifyPhoneOtp() {
            this.otpErrorMessage = '';
            this.otpStatusMessage = '';
            this.otpVerifying = true;
            try {
                const response = await fetch('{{ route('identity.phone.verify') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: JSON.stringify({
                        phone: this.phoneInput,
                        code: this.otpCode,
                    }),
                });
                const data = await response.json();
                if (!response.ok) {
                    const firstFieldErr = data.errors ? Object.values(data.errors).flat()[0] : null;
                    this.otpErrorMessage = firstFieldErr || data.message || 'Invalid verification code.';
                    return;
                }
                this.phoneVerified = true;
                this.changingPhone = false;
                this.verifiedPhoneLabel = data.phone || this.phoneInput;
                this.phoneInput = this.verifiedPhoneLabel;
                this.otpCode = '';
                this.otpSent = false;
                this.otpDebugCode = '';
                this.otpStatusMessage = data.message || 'Mobile verified via SMS OTP. Submit Level 1 below for staff review.';
            } catch (err) {
                this.otpErrorMessage = 'Network error while confirming OTP. Please retry.';
            } finally {
                this.otpVerifying = false;
            }
        },
        handlePreview(event, nameKey, previewKey) {
            const file = event.target.files[0];
            if (!file) {
                return;
            }
            this[nameKey] = file.name;
            if (previewKey && file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (ev) => {
                    this[previewKey] = ev.target.result;
                };
                reader.readAsDataURL(file);
            } else if (previewKey) {
                this[previewKey] = null;
            }
        },
        prefillInspectionProperty(propertyId) {
            if (!propertyId) {
                return;
            }
            const match = this.ownedProperties.find((p) => String(p.id) === String(propertyId));
            if (!match) {
                return;
            }
            if (!this.inspectionAddress && match.address) {
                this.inspectionAddress = match.address;
            }
            if (!this.inspectionCitySubcity && match.city_subcity) {
                this.inspectionCitySubcity = match.city_subcity;
            }
        }
    }"
>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="font-display text-lg font-semibold text-[var(--ink)]">Platform Trust &amp; Verification Level</h3>
            <p class="text-xs text-[var(--muted)]">
                Complete each stage in order. Staff verification is required after every stage before the next level unlocks.
            </p>
        </div>
        <span class="haven-pill">
            Level {{ (int) $user->verification_level }} / 5
        </span>
    </div>

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/40 text-xs text-rose-900 dark:text-rose-200 space-y-1">
            <p class="font-semibold">Please resolve the following verification fields:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- 5-Step Interactive Progress Strip -->
    <div class="haven-stagger grid grid-cols-1 sm:grid-cols-5 gap-2.5 text-xs">
        @foreach($stages as $level => $stage)
            @php
                $st = $stage['status'];
                $cardTone = match ($st) {
                    'approved' => 'border-[var(--accent)]/35 bg-[var(--accent-soft)]/55 text-[var(--ink)]',
                    'pending', 'under_review' => 'border-amber-300 dark:border-amber-700 bg-amber-50/75 dark:bg-amber-950/30 text-[var(--ink)]',
                    'rejected', 'more_info_required' => 'border-rose-300 dark:border-rose-700 bg-rose-50/80 dark:bg-rose-950/30 text-[var(--ink)]',
                    'unsubmitted' => 'border-[var(--ink)]/20 bg-[var(--surface)] text-[var(--ink)]',
                    default => 'border-[var(--line)] bg-[var(--surface-2)] text-[var(--muted)] opacity-75',
                };
                $pillTone = match ($st) {
                    'approved' => 'text-[var(--accent)]',
                    'pending', 'under_review' => 'text-amber-800 dark:text-amber-300',
                    'rejected', 'more_info_required' => 'text-rose-700 dark:text-rose-300',
                    'unsubmitted' => 'text-[var(--accent)]',
                    default => 'text-[var(--muted)]',
                };
            @endphp
            <button
                type="button"
                @click="selectedLevel = {{ $level }}"
                :class="selectedLevel === {{ $level }} ? 'ring-2 ring-[var(--ink)] border-[var(--ink)]' : ''"
                class="p-3.5 rounded-2xl border text-left transition cursor-pointer flex flex-col justify-between gap-2 {{ $cardTone }}"
            >
                <div class="flex items-center justify-between gap-1 w-full">
                    <span class="font-semibold text-[var(--ink)]">Level {{ $level }}</span>
                    <span class="text-[10px] font-semibold {{ $pillTone }}">
                        @if($st === 'approved')
                            <span class="inline-flex items-center gap-1"><x-ere.icon name="check" /> Verified</span>
                        @elseif($st === 'locked')
                            Locked
                        @else
                            {{ $stage['status_label'] }}
                        @endif
                    </span>
                </div>
                <p class="text-[11px] font-medium text-[var(--ink)]/85 leading-snug">{{ $stage['title'] }}</p>
            </button>
        @endforeach
    </div>

    <!-- Focused Active Stage Workspace -->
    @foreach($stages as $level => $stage)
        @php
            $st = $stage['status'];
            $payload = $stage['payload'];
        @endphp
        <div
            x-show="selectedLevel === {{ $level }}"
            x-cloak
            class="haven-tab-panel rounded-2xl border border-[var(--line)] bg-[var(--surface-2)]/75 p-5 sm:p-6 space-y-5"
        >
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-[var(--line)] pb-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h4 class="font-display text-sm font-semibold text-[var(--ink)]">
                            Level {{ $level }}: {{ $stage['title'] }}
                        </h4>
                        <span class="haven-pill-neutral text-[10px]">
                            {{ $stage['status_label'] }}
                        </span>
                    </div>
                    <p class="text-xs text-[var(--muted)]">{{ $stage['description'] }}</p>
                </div>

                @if($stage['verification_reference'])
                    <div class="text-right text-[11px] text-[var(--muted)]">
                        <span class="block font-mono font-semibold text-[var(--ink)]">{{ $stage['verification_reference'] }}</span>
                        @if($stage['submitted_at'])
                            <span>Submitted {{ $stage['submitted_at'] }}</span>
                        @endif
                    </div>
                @endif
            </div>

            @if($st === 'locked')
                <div class="p-4 rounded-2xl bg-[var(--surface)] border border-[var(--line)] flex flex-wrap items-center justify-between gap-3 text-xs">
                    <div class="space-y-0.5">
                        <p class="font-semibold text-[var(--ink)]">Prerequisite Staff Approval Required</p>
                        <p class="text-[var(--muted)]">{{ $stage['lock_reason'] }}</p>
                    </div>
                    <button
                        type="button"
                        @click="selectedLevel = {{ max(1, $level - 1) }}"
                        class="btn btn-primary haven-btn-press text-xs cursor-pointer"
                    >
                        Go to Level {{ max(1, $level - 1) }}
                    </button>
                </div>
            @elseif($st === 'approved')
                <div class="p-4 rounded-2xl bg-[var(--accent-soft)]/65 border border-[var(--accent)]/25 flex flex-wrap items-center justify-between gap-3 text-xs">
                    <div class="space-y-0.5">
                        <p class="font-semibold text-[var(--accent)] inline-flex items-center gap-1.5"><x-ere.icon name="check" /> Level {{ $level }} Approved by Staff</p>
                        <p class="text-[var(--ink)]">
                            {{ $stage['title'] }} is verified on your account.
                            @if($stage['reviewed_at'])
                                Approved on {{ $stage['reviewed_at'] }}.
                            @endif
                        </p>
                    </div>
                    @if($level < 5)
                        <button
                            type="button"
                            @click="selectedLevel = {{ $level + 1 }}"
                            class="btn btn-primary haven-btn-press text-xs cursor-pointer"
                        >
                            Continue to Level {{ $level + 1 }}
                        </button>
                    @endif
                </div>
            @elseif(in_array($st, ['pending', 'under_review'], true))
                <div class="p-4 rounded-2xl bg-amber-50/90 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/40 space-y-2 text-xs">
                    <p class="font-semibold text-amber-950 dark:text-amber-100 inline-flex items-center gap-1.5">
                        <x-ere.icon name="hourglass" />
                        <span>In Staff Verification Queue ({{ $stage['status_label'] }})</span>
                    </p>
                    <p class="text-amber-900 dark:text-amber-200 leading-relaxed">
                        Authorized ERE verification staff are reviewing your Level {{ $level }} submission.
                        @if($level < 5)
                            Level {{ $level + 1 }} will unlock immediately once staff approve this stage.
                        @endif
                    </p>
                    @if(! empty($payload))
                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-2">
                            @foreach($payload as $pKey => $pVal)
                                @continue(in_array($pKey, ['stage', 'stage_label', 'property_id'], true))
                                @continue($pVal === null || $pVal === '')
                                <div class="px-3 py-2 rounded-xl bg-[var(--surface)] border border-amber-200/70 dark:border-amber-800/40">
                                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-[var(--muted)]">
                                        {{ ucwords(str_replace('_', ' ', (string) $pKey)) }}
                                    </dt>
                                    <dd class="mt-0.5 font-medium text-[var(--ink)] break-words">
                                        @if(is_bool($pVal))
                                            {{ $pVal ? 'Yes' : 'No' }}
                                        @elseif(is_array($pVal))
                                            {{ implode(', ', $pVal) }}
                                        @elseif($pKey === 'id_number' && is_string($pVal) && strlen($pVal) > 4)
                                            {{ str_repeat('*', max(0, strlen($pVal) - 4)).substr($pVal, -4) }}
                                        @else
                                            {{ (string) $pVal }}
                                        @endif
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif
                </div>
            @endif

            @if($stage['can_submit'])
                @if($stage['feedback'])
                    <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/40 text-xs text-rose-900 dark:text-rose-200 space-y-1">
                        <p class="font-semibold">Staff Review Feedback — Resubmission Required</p>
                        <p>{{ $stage['feedback'] }}</p>
                    </div>
                @endif

                {{-- LEVEL 1: OTP Mobile Verified --}}
                @if($level === 1)
                    <div class="space-y-4">
                        <div class="p-4 rounded-2xl bg-[var(--surface)] border border-[var(--line)] space-y-3 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="font-semibold text-[var(--ink)]">Step 1A: Ethiopian Mobile SMS OTP</span>
                                    <p class="text-[11px] text-[var(--muted)]">Confirm ownership of your mobile number via 6-digit SMS code.</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span
                                        x-show="phoneVerified"
                                        x-cloak
                                        class="haven-pill inline-flex items-center gap-1 text-[11px]"
                                    >
                                        <x-ere.icon name="check" /> OTP Confirmed (<span class="font-mono" x-text="verifiedPhoneLabel"></span>)
                                    </span>
                                    <button
                                        type="button"
                                        x-show="phoneVerified"
                                        x-cloak
                                        @click="changingPhone = !changingPhone"
                                        class="text-[11px] font-semibold text-[var(--accent)] hover:underline cursor-pointer"
                                    >
                                        <span x-text="changingPhone ? 'Cancel' : 'Change Number'"></span>
                                    </button>
                                </div>
                            </div>

                            <div x-show="!phoneVerified || changingPhone" x-cloak class="space-y-3 pt-2 border-t border-[var(--line)]">
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                                    <div class="sm:col-span-7 space-y-1">
                                        <label for="trust_otp_phone" class="block text-[11px] font-semibold text-[var(--muted)]">
                                            Ethiopian Mobile Number
                                        </label>
                                        <input
                                            id="trust_otp_phone"
                                            type="text"
                                            x-model="phoneInput"
                                            placeholder="+2519XXXXXXXX"
                                            class="haven-input text-xs font-mono"
                                        >
                                    </div>
                                    <div class="sm:col-span-5">
                                        <button
                                            type="button"
                                            @click="sendPhoneOtp()"
                                            :disabled="otpSending"
                                            class="w-full btn btn-primary haven-btn-press text-xs disabled:opacity-50 cursor-pointer"
                                        >
                                            <span x-show="!otpSending">Send SMS Code</span>
                                            <span x-show="otpSending">Sending...</span>
                                        </button>
                                    </div>
                                </div>

                                <div x-show="otpSent" x-cloak class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end pt-1">
                                    <div class="sm:col-span-7 space-y-1">
                                        <label for="trust_otp_code" class="block text-[11px] font-semibold text-[var(--muted)]">
                                            6-Digit SMS Verification Code
                                        </label>
                                        <input
                                            id="trust_otp_code"
                                            type="text"
                                            maxlength="6"
                                            x-model="otpCode"
                                            placeholder="123456"
                                            class="haven-input text-xs font-mono tracking-widest"
                                        >
                                    </div>
                                    <div class="sm:col-span-5">
                                        <button
                                            type="button"
                                            @click="verifyPhoneOtp()"
                                            :disabled="otpVerifying || otpCode.length < 4"
                                            class="w-full btn btn-primary haven-btn-press text-xs disabled:opacity-50 cursor-pointer"
                                        >
                                            <span x-show="!otpVerifying">Confirm SMS Code</span>
                                            <span x-show="otpVerifying">Verifying...</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div x-show="otpStatusMessage" x-cloak class="p-3 rounded-xl bg-[var(--accent-soft)] text-[var(--accent)] font-medium">
                                <span x-text="otpStatusMessage"></span>
                                <span x-show="otpDebugCode" class="block mt-1 font-mono font-semibold text-[var(--ink)]">
                                    Local Preview OTP: <span x-text="otpDebugCode"></span>
                                </span>
                            </div>

                            <div x-show="otpErrorMessage" x-cloak class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/40 text-rose-800 dark:text-rose-200 font-medium" x-text="otpErrorMessage"></div>
                        </div>

                        <form
                            method="POST"
                            action="{{ route('profile.verification.submit', 1) }}"
                            @submit="submitting = true"
                            class="flex flex-wrap items-center justify-between gap-3 p-4 rounded-2xl bg-[var(--surface)] border border-[var(--line)] text-xs"
                        >
                            @csrf
                            <input type="hidden" name="submitted_level" value="1">
                            <div>
                                <p class="font-semibold text-[var(--ink)]">Step 1B: Submit OTP Confirmation to Verification Staff</p>
                                <p class="text-[var(--muted)]" x-show="phoneVerified" x-cloak>
                                    Ready to submit your verified number for Level 1 staff review.
                                </p>
                                <p class="text-amber-800 dark:text-amber-300" x-show="!phoneVerified" x-cloak>
                                    Confirm your SMS OTP above before submitting Level 1.
                                </p>
                            </div>
                            <button
                                type="submit"
                                :disabled="!phoneVerified || submitting"
                                class="btn btn-primary haven-btn-press text-xs disabled:opacity-45 cursor-pointer"
                            >
                                Submit Level 1 for Staff Review
                            </button>
                        </form>
                    </div>

                {{-- LEVEL 2: Passport / Fayda ID --}}
                @elseif($level === 2)
                    <form
                        method="POST"
                        action="{{ route('profile.verification.submit', 2) }}"
                        enctype="multipart/form-data"
                        @submit="submitting = true"
                        class="space-y-4 bg-[var(--surface)] p-5 rounded-2xl border border-[var(--line)] text-xs"
                    >
                        @csrf
                        <input type="hidden" name="submitted_level" value="2">
                        <input type="hidden" name="id_type" :value="idType">

                        <div class="space-y-2">
                            <span class="block text-[11px] font-semibold uppercase tracking-wider text-[var(--muted)]">
                                Select Identification Document Type
                            </span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <button
                                    type="button"
                                    @click="idType = 'fayda'"
                                    :class="idType === 'fayda' ? 'border-[var(--accent)] bg-[var(--accent-soft)]/65 text-[var(--ink)]' : 'border-[var(--line)] bg-[var(--surface-2)] text-[var(--muted)]'"
                                    class="p-3 rounded-xl border text-left transition cursor-pointer"
                                >
                                    <span class="block font-semibold text-[var(--ink)]">Fayda ID</span>
                                    <span class="text-[11px]">Requires FAN number + Front &amp; Back images</span>
                                </button>
                                <button
                                    type="button"
                                    @click="idType = 'passport'"
                                    :class="idType === 'passport' ? 'border-[var(--accent)] bg-[var(--accent-soft)]/65 text-[var(--ink)]' : 'border-[var(--line)] bg-[var(--surface-2)] text-[var(--muted)]'"
                                    class="p-3 rounded-xl border text-left transition cursor-pointer"
                                >
                                    <span class="block font-semibold text-[var(--ink)]">Passport</span>
                                    <span class="text-[11px]">Requires Passport ID + Front image only</span>
                                </button>
                            </div>
                        </div>

                        <div x-show="idType === 'fayda'" x-cloak class="space-y-1.5">
                            <label for="level2_fan_number" class="block font-semibold text-[var(--ink)]">
                                FAN Number <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="level2_fan_number"
                                type="text"
                                name="fan_number"
                                value="{{ old('fan_number', $user->national_id_type !== 'passport' ? $user->national_id_number : '') }}"
                                :required="idType === 'fayda'"
                                :disabled="idType !== 'fayda'"
                                placeholder="e.g. FAN-1234-5678-9012"
                                class="haven-input text-xs font-mono"
                            >
                        </div>

                        <div x-show="idType === 'passport'" x-cloak class="space-y-1.5">
                            <label for="level2_passport_number" class="block font-semibold text-[var(--ink)]">
                                Passport ID Number <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="level2_passport_number"
                                type="text"
                                name="passport_number"
                                value="{{ old('passport_number', $user->national_id_type === 'passport' ? $user->national_id_number : '') }}"
                                :required="idType === 'passport'"
                                :disabled="idType !== 'passport'"
                                placeholder="e.g. EP1234567"
                                class="haven-input text-xs font-mono"
                            >
                        </div>

                        <div class="grid grid-cols-1 gap-4" :class="idType === 'fayda' ? 'sm:grid-cols-2' : 'sm:grid-cols-1'">
                            <div class="space-y-1.5">
                                <label for="level2_front_image" class="block font-semibold text-[var(--ink)]">
                                    <span x-text="idType === 'passport' ? 'Passport Front Image (Bio Page)' : 'Fayda Front Image'"></span>
                                    <span class="text-rose-500">*</span>
                                </label>
                                <label for="level2_front_image" class="block rounded-2xl border-2 border-dashed border-[var(--line)] hover:border-[var(--accent)] p-4 text-center bg-[var(--surface-2)] cursor-pointer transition">
                                    <input
                                        id="level2_front_image"
                                        type="file"
                                        name="front_image"
                                        required
                                        accept="image/jpeg,image/png,image/webp,application/pdf"
                                        class="sr-only"
                                        @change="handlePreview($event, 'frontFileName', 'frontPreview')"
                                    >
                                    <template x-if="frontPreview">
                                        <img :src="frontPreview" alt="Front side preview" class="max-h-32 mx-auto rounded-xl object-contain border border-[var(--line)] mb-2">
                                    </template>
                                    <span class="block font-semibold text-[var(--ink)]" x-text="frontFileName || 'Choose Front File (JPEG, PNG, WebP, PDF)'"></span>
                                </label>
                            </div>

                            <div x-show="idType === 'fayda'" x-cloak class="space-y-1.5">
                                <label for="level2_back_image" class="block font-semibold text-[var(--ink)]">
                                    Fayda Back Image <span class="text-rose-500">*</span>
                                </label>
                                <label for="level2_back_image" class="block rounded-2xl border-2 border-dashed border-[var(--line)] hover:border-[var(--accent)] p-4 text-center bg-[var(--surface-2)] cursor-pointer transition">
                                    <input
                                        id="level2_back_image"
                                        type="file"
                                        name="back_image"
                                        :required="idType === 'fayda'"
                                        :disabled="idType !== 'fayda'"
                                        accept="image/jpeg,image/png,image/webp,application/pdf"
                                        class="sr-only"
                                        @change="handlePreview($event, 'backFileName', 'backPreview')"
                                    >
                                    <template x-if="backPreview">
                                        <img :src="backPreview" alt="Back side preview" class="max-h-32 mx-auto rounded-xl object-contain border border-[var(--line)] mb-2">
                                    </template>
                                    <span class="block font-semibold text-[var(--ink)]" x-text="backFileName || 'Choose Back File (JPEG, PNG, WebP, PDF)'"></span>
                                </label>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-end pt-2">
                            <button
                                type="submit"
                                :disabled="submitting"
                                class="btn btn-primary haven-btn-press disabled:opacity-50 cursor-pointer"
                            >
                                Submit Passport / Fayda ID
                            </button>
                        </div>
                    </form>

                {{-- LEVEL 3: Title Deed Vault --}}
                @elseif($level === 3)
                    <form
                        method="POST"
                        action="{{ route('profile.verification.submit', 3) }}"
                        enctype="multipart/form-data"
                        @submit="submitting = true"
                        class="space-y-4 bg-[var(--surface)] p-5 rounded-2xl border border-[var(--line)] text-xs"
                    >
                        @csrf
                        <input type="hidden" name="submitted_level" value="3">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label for="level3_deed_number" class="block font-semibold text-[var(--ink)]">
                                    Title Deed / Carta Number <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    id="level3_deed_number"
                                    type="text"
                                    name="title_deed_number"
                                    value="{{ old('title_deed_number') }}"
                                    required
                                    placeholder="e.g. AA-BOLE-04-2025-8812"
                                    class="haven-input text-xs font-mono"
                                >
                            </div>

                            <div class="space-y-1.5">
                                <label for="level3_authority" class="block font-semibold text-[var(--ink)]">
                                    Issuing Land Authority <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    id="level3_authority"
                                    type="text"
                                    name="issuing_authority"
                                    value="{{ old('issuing_authority', 'Addis Ababa Land Development & Management Bureau') }}"
                                    required
                                    class="haven-input text-xs"
                                >
                            </div>

                            <div class="space-y-1.5">
                                <label for="level3_parcel_ref" class="block font-semibold text-[var(--ink)]">
                                    Parcel / Sub-City Plot Reference
                                </label>
                                <input
                                    id="level3_parcel_ref"
                                    type="text"
                                    name="parcel_reference"
                                    value="{{ old('parcel_reference') }}"
                                    placeholder="e.g. Bole Woreda 03, Block 14"
                                    class="haven-input text-xs"
                                >
                            </div>

                            @if($userOwnedProperties->isNotEmpty())
                                <div class="space-y-1.5">
                                    <label for="level3_property_id" class="block font-semibold text-[var(--ink)]">
                                        Link Owned Property (Optional)
                                    </label>
                                    <select id="level3_property_id" name="property_id" class="haven-select text-xs">
                                        <option value="">Account-level vault record (no property link)</option>
                                        @foreach($userOwnedProperties as $ownedProp)
                                            <option value="{{ $ownedProp->id }}" @selected((int) old('property_id') === $ownedProp->id)>
                                                {{ $ownedProp->title_en }} ({{ $ownedProp->property_code }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                        </div>

                        <div class="space-y-1.5">
                            <label for="level3_deed_file" class="block font-semibold text-[var(--ink)]">
                                Title Deed Document Scan / PDF <span class="text-rose-500">*</span>
                            </label>
                            <label for="level3_deed_file" class="block rounded-2xl border-2 border-dashed border-[var(--line)] hover:border-[var(--accent)] p-4 text-center bg-[var(--surface-2)] cursor-pointer transition">
                                <input
                                    id="level3_deed_file"
                                    type="file"
                                    name="title_deed_file"
                                    required
                                    accept="application/pdf,image/jpeg,image/png,image/webp"
                                    class="sr-only"
                                    @change="handlePreview($event, 'deedFileName', null)"
                                >
                                <span class="block font-semibold text-[var(--ink)]" x-text="deedFileName || 'Upload Title Deed into Encrypted Vault (PDF, JPEG, PNG, WebP)'"></span>
                            </label>
                        </div>

                        <div class="space-y-1.5">
                            <label for="level3_notes" class="block font-semibold text-[var(--ink)]">
                                Vault Notes (Optional)
                            </label>
                            <textarea
                                id="level3_notes"
                                name="vault_notes"
                                rows="2"
                                placeholder="Any helpful clarification for the Title Deed officer..."
                                class="haven-textarea text-xs"
                            >{{ old('vault_notes') }}</textarea>
                        </div>

                        <div class="flex flex-wrap items-center justify-end pt-2">
                            <button
                                type="submit"
                                :disabled="submitting"
                                class="btn btn-primary haven-btn-press disabled:opacity-50 cursor-pointer"
                            >
                                Upload to Title Deed Vault
                            </button>
                        </div>
                    </form>

                {{-- LEVEL 4: Physical Inspection --}}
                @elseif($level === 4)
                    <form
                        method="POST"
                        action="{{ route('profile.verification.submit', 4) }}"
                        enctype="multipart/form-data"
                        @submit="submitting = true"
                        class="space-y-4 bg-[var(--surface)] p-5 rounded-2xl border border-[var(--line)] text-xs"
                    >
                        @csrf
                        <input type="hidden" name="submitted_level" value="4">

                        @if($userOwnedProperties->isNotEmpty())
                            <div class="space-y-1.5">
                                <label for="level4_property_id" class="block font-semibold text-[var(--ink)]">
                                    Select Property for Physical Inspection (Optional)
                                </label>
                                <select
                                    id="level4_property_id"
                                    name="property_id"
                                    @change="prefillInspectionProperty($event.target.value)"
                                    class="haven-select text-xs"
                                >
                                    <option value="">Enter custom property address below</option>
                                    @foreach($userOwnedProperties as $ownedProp)
                                        <option value="{{ $ownedProp->id }}" @selected((int) old('property_id') === $ownedProp->id)>
                                            {{ $ownedProp->title_en }} ({{ $ownedProp->property_code }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label for="level4_address" class="block font-semibold text-[var(--ink)]">
                                    Property Street / Site Address <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    id="level4_address"
                                    type="text"
                                    name="property_address"
                                    x-model="inspectionAddress"
                                    required
                                    placeholder="e.g. Cameroon St, near Atlas Junction"
                                    class="haven-input text-xs"
                                >
                            </div>

                            <div class="space-y-1.5">
                                <label for="level4_city_subcity" class="block font-semibold text-[var(--ink)]">
                                    City / Sub-City <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    id="level4_city_subcity"
                                    type="text"
                                    name="city_subcity"
                                    x-model="inspectionCitySubcity"
                                    required
                                    placeholder="e.g. Bole, Addis Ababa"
                                    class="haven-input text-xs"
                                >
                            </div>

                            <div class="space-y-1.5">
                                <label for="level4_date" class="block font-semibold text-[var(--ink)]">
                                    Preferred Inspection Date <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    id="level4_date"
                                    type="date"
                                    name="preferred_inspection_date"
                                    value="{{ old('preferred_inspection_date', now()->addDays(2)->format('Y-m-d')) }}"
                                    min="{{ now()->format('Y-m-d') }}"
                                    required
                                    class="haven-input text-xs"
                                >
                            </div>

                            <div class="space-y-1.5">
                                <label for="level4_contact_phone" class="block font-semibold text-[var(--ink)]">
                                    On-Site Inspection Contact Phone <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    id="level4_contact_phone"
                                    type="text"
                                    name="contact_phone"
                                    value="{{ old('contact_phone', $user->phone) }}"
                                    required
                                    placeholder="+2519XXXXXXXX"
                                    class="haven-input text-xs font-mono"
                                >
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label for="level4_photo" class="block font-semibold text-[var(--ink)]">
                                Supporting Property Photo / Gate Access Sheet (Optional)
                            </label>
                            <label for="level4_photo" class="block rounded-2xl border-2 border-dashed border-[var(--line)] hover:border-[var(--accent)] p-4 text-center bg-[var(--surface-2)] cursor-pointer transition">
                                <input
                                    id="level4_photo"
                                    type="file"
                                    name="inspection_photo"
                                    accept="image/jpeg,image/png,image/webp,application/pdf"
                                    class="sr-only"
                                    @change="handlePreview($event, 'inspectionPhotoName', null)"
                                >
                                <span class="block font-semibold text-[var(--ink)]" x-text="inspectionPhotoName || 'Attach Optional Exterior / Landmark Photo (JPEG, PNG, WebP, PDF)'"></span>
                            </label>
                        </div>

                        <div class="space-y-1.5">
                            <label for="level4_notes" class="block font-semibold text-[var(--ink)]">
                                Property Access &amp; Inspection Notes (Optional)
                            </label>
                            <textarea
                                id="level4_notes"
                                name="inspection_notes"
                                rows="2"
                                placeholder="Gate code, best inspection window, compound caretaker contact..."
                                class="haven-textarea text-xs"
                            >{{ old('inspection_notes') }}</textarea>
                        </div>

                        <div class="flex flex-wrap items-center justify-end pt-2">
                            <button
                                type="submit"
                                :disabled="submitting"
                                class="btn btn-primary haven-btn-press disabled:opacity-50 cursor-pointer"
                            >
                                Request Physical Inspection
                            </button>
                        </div>
                    </form>

                {{-- LEVEL 5: Trade License / TIN --}}
                @elseif($level === 5)
                    <form
                        method="POST"
                        action="{{ route('profile.verification.submit', 5) }}"
                        enctype="multipart/form-data"
                        @submit="submitting = true"
                        class="space-y-4 bg-[var(--surface)] p-5 rounded-2xl border border-[var(--line)] text-xs"
                    >
                        @csrf
                        <input type="hidden" name="submitted_level" value="5">

                        <div class="space-y-1.5">
                            <label for="level5_business_name" class="block font-semibold text-[var(--ink)]">
                                Registered Business / Legal Name <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="level5_business_name"
                                type="text"
                                name="business_legal_name"
                                value="{{ old('business_legal_name') }}"
                                required
                                placeholder="e.g. Ethio Prime Real Estate PLC"
                                class="haven-input text-xs"
                            >
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label for="level5_trade_license" class="block font-semibold text-[var(--ink)]">
                                    Trade License Number <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    id="level5_trade_license"
                                    type="text"
                                    name="trade_license_number"
                                    value="{{ old('trade_license_number') }}"
                                    required
                                    placeholder="e.g. MT/AA/3/0045123/2016"
                                    class="haven-input text-xs font-mono"
                                >
                            </div>

                            <div class="space-y-1.5">
                                <label for="level5_tin" class="block font-semibold text-[var(--ink)]">
                                    TIN Number <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    id="level5_tin"
                                    type="text"
                                    name="tin_number"
                                    value="{{ old('tin_number') }}"
                                    required
                                    placeholder="e.g. 0012345678"
                                    class="haven-input text-xs font-mono"
                                >
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label for="level5_license_file" class="block font-semibold text-[var(--ink)]">
                                    Trade License Document <span class="text-rose-500">*</span>
                                </label>
                                <label for="level5_license_file" class="block rounded-2xl border-2 border-dashed border-[var(--line)] hover:border-[var(--accent)] p-4 text-center bg-[var(--surface-2)] cursor-pointer transition">
                                    <input
                                        id="level5_license_file"
                                        type="file"
                                        name="trade_license_file"
                                        required
                                        accept="application/pdf,image/jpeg,image/png,image/webp"
                                        class="sr-only"
                                        @change="handlePreview($event, 'tradeLicenseFileName', null)"
                                    >
                                    <span class="block font-semibold text-[var(--ink)]" x-text="tradeLicenseFileName || 'Upload Trade License (PDF, JPEG, PNG, WebP)'"></span>
                                </label>
                            </div>

                            <div class="space-y-1.5">
                                <label for="level5_tin_file" class="block font-semibold text-[var(--ink)]">
                                    TIN Certificate (Optional)
                                </label>
                                <label for="level5_tin_file" class="block rounded-2xl border-2 border-dashed border-[var(--line)] hover:border-[var(--accent)] p-4 text-center bg-[var(--surface-2)] cursor-pointer transition">
                                    <input
                                        id="level5_tin_file"
                                        type="file"
                                        name="tin_certificate_file"
                                        accept="application/pdf,image/jpeg,image/png,image/webp"
                                        class="sr-only"
                                        @change="handlePreview($event, 'tinFileName', null)"
                                    >
                                    <span class="block font-semibold text-[var(--ink)]" x-text="tinFileName || 'Upload TIN Certificate (Optional)'"></span>
                                </label>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-end pt-2">
                            <button
                                type="submit"
                                :disabled="submitting"
                                class="btn btn-primary haven-btn-press disabled:opacity-50 cursor-pointer"
                            >
                                Submit Trade License &amp; TIN
                            </button>
                        </div>
                    </form>
                @endif
            @endif
        </div>
    @endforeach
</div>
