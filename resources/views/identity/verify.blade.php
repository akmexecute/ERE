<x-app-layout>
    <div class="min-h-screen bg-[var(--bg)]" x-data="{
        idType: '{{ old('national_id_type', $user->national_id_type ?? 'fayda') }}',
        frontPreview: null,
        backPreview: null,
        frontFileName: '',
        backFileName: '',
        submitting: false,
        phoneVerified: {{ $user->phone_verified_at ? 'true' : 'false' }},
        verifiedDateLabel: @js($user->phone_verified_at ? $user->phone_verified_at->format('M d, Y') : ''),
        phoneInput: @js((string) ($user->phone ?? '')),
        otpCode: '',
        otpSent: false,
        otpSending: false,
        otpVerifying: false,
        otpDebugCode: '',
        otpStatusMessage: '',
        otpErrorMessage: '',
        gateAllowed: {{ ($gateCheck['allowed'] ?? false) ? 'true' : 'false' }},
        hasIdentitySubmitted: {{ $user->hasIdentitySubmitted() ? 'true' : 'false' }},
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
                    this.otpErrorMessage = firstFieldErr || data.message || 'Unable to send SMS verification code.';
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
                        action: @js($intendedAction),
                    }),
                });
                const data = await response.json();
                if (!response.ok) {
                    const firstFieldErr = data.errors ? Object.values(data.errors).flat()[0] : null;
                    this.otpErrorMessage = firstFieldErr || data.message || 'Invalid verification code.';
                    return;
                }
                this.phoneVerified = true;
                this.verifiedDateLabel = 'Verified just now';
                this.phoneInput = data.phone || this.phoneInput;
                this.otpStatusMessage = data.message || 'Telephone verified successfully.';
                this.gateAllowed = Boolean(data.gate_passed);
            } catch (err) {
                this.otpErrorMessage = 'Network error while confirming OTP. Please retry.';
            } finally {
                this.otpVerifying = false;
            }
        },
        handleFront(e) {
            const file = e.target.files[0];
            if (file) {
                this.frontFileName = file.name;
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = (ev) => this.frontPreview = ev.target.result;
                    reader.readAsDataURL(file);
                } else {
                    this.frontPreview = null;
                }
            }
        },
        handleBack(e) {
            const file = e.target.files[0];
            if (file) {
                this.backFileName = file.name;
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = (ev) => this.backPreview = ev.target.result;
                    reader.readAsDataURL(file);
                } else {
                    this.backPreview = null;
                }
            }
        }
    }">
        <!-- Full-Width Dark Navy Page Hero -->
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 sm:py-10">
                <div class="flex flex-wrap items-center justify-between gap-3 haven-breadcrumb text-white/75 mb-2">
                    <a href="{{ $redirectUrl }}" class="inline-flex items-center gap-1.5 font-semibold text-white/85 hover:text-white transition-colors">
                        <span>&larr;</span> Return to previous step
                    </a>
                    <span class="font-semibold uppercase tracking-wider text-[#ff9c73] text-xs">Step: Identity &amp; Compliance Verification</span>
                </div>
                <h1 class="text-2xl sm:text-3xl lg:text-4xl font-semibold font-display text-white tracking-tight">
                    Ethiopian Identity &amp; KYC Verification
                </h1>
                <p class="text-sm text-white/75 mt-1.5 max-w-3xl">
                    Verify your Ethiopian phone number and submit National ID (Fayda / Kebele / Passport) credentials to unlock full platform publishing and escrow trust privileges.
                </p>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 sm:py-10 space-y-6">

            <!-- Header Card -->
            <div class="haven-card haven-reveal p-6 sm:p-10 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="inline-flex items-center justify-center h-8 w-8 rounded-full bg-[#0e2238] text-white text-sm font-bold border border-white/10">
                            🇪🇹
                        </span>
                        <span class="haven-pill uppercase tracking-wider">
                            National Trust &amp; Fayda Integration
                        </span>
                    </div>

                    @if($latestVerification)
                        @php
                            $verStatus = (string) $latestVerification->status;
                            $verBadgeClass = match($verStatus) {
                                'approved' => 'bg-[var(--accent-soft)] text-[var(--accent)]',
                                'rejected' => 'bg-rose-100 text-rose-800 dark:bg-rose-950/50 dark:text-rose-300',
                                'more_info_required' => 'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300',
                                default => 'bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]',
                            };
                        @endphp
                        <span class="px-3 py-1 rounded-full text-[11px] font-semibold uppercase tracking-wider {{ $verBadgeClass }}">
                            Officer Queue: {{ str_replace('_', ' ', $verStatus) }}
                        </span>
                    @endif
                </div>
                <h1 class="font-display text-2xl sm:text-3xl font-semibold text-[var(--ink)] tracking-tight">
                    Identity Verification
                </h1>
                <p class="text-xs sm:text-sm text-[var(--muted)] leading-relaxed">
                    Under Ethiopian real estate and financial regulations, customers participating in high-value transactions (short-stay bookings, rental leases, purchase offers, and unit reservations) must provide verified telephone details and an authenticated National ID / Fayda document.
                </p>

                @if($latestVerification && in_array($latestVerification->status, ['rejected', 'more_info_required'], true) && $latestVerification->rejection_reason)
                    <div class="p-4 rounded-[18px] bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/40 text-xs text-rose-900 dark:text-rose-200 space-y-1">
                        <p class="font-bold uppercase tracking-wider text-[11px]">Verification Officer Notice</p>
                        <p>{{ $latestVerification->rejection_reason }}</p>
                    </div>
                @endif

                <!-- Phone Verification Status Banner + Inline SMS OTP Flow -->
                <div x-show="phoneVerified" x-cloak class="flex flex-wrap items-center justify-between gap-3 p-4 rounded-[18px] bg-[var(--accent-soft)] border border-[var(--accent)]/20 text-xs text-[var(--accent)] font-semibold">
                    <div class="flex items-center gap-3">
                        <span class="text-base">✓</span>
                        <div>
                            <span class="font-bold">Telephone Verified via OTP:</span>
                            <span class="ml-1 font-mono text-[var(--ink)]" x-text="phoneInput"></span>
                            <span class="ml-1" x-text="verifiedDateLabel ? '(' + verifiedDateLabel + ')' : ''"></span>
                        </div>
                    </div>
                </div>

                <div x-show="!phoneVerified" x-cloak class="p-5 rounded-[20px] bg-amber-50/90 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/40 text-xs text-amber-950 dark:text-amber-200 space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex items-start gap-2.5">
                            <span class="text-base leading-none mt-0.5">⚠️</span>
                            <div class="space-y-0.5">
                                <p class="font-bold text-amber-950 dark:text-amber-100">Telephone Unverified</p>
                                <p class="text-amber-900/90 dark:text-amber-200/80 leading-relaxed">
                                    Verify your Ethiopian mobile number with a 6-digit SMS code right here — even when your account signs in with email &amp; password.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                        <div class="sm:col-span-6 space-y-1">
                            <label for="inline_phone_input" class="block text-[11px] font-bold uppercase tracking-wider text-amber-950/80 dark:text-amber-200">
                                Mobile Telephone Number
                            </label>
                            <input
                                id="inline_phone_input"
                                type="text"
                                x-model="phoneInput"
                                placeholder="+2519XXXXXXXX"
                                class="haven-input text-xs font-mono"
                            >
                        </div>
                        <div class="sm:col-span-6 flex items-center gap-2">
                            <button
                                type="button"
                                @click="sendPhoneOtp()"
                                :disabled="otpSending"
                                class="btn btn-primary haven-btn-press text-xs disabled:opacity-50 cursor-pointer"
                            >
                                <span x-show="!otpSending" x-text="otpSent ? 'Resend SMS Code' : 'Send SMS Code'"></span>
                                <span x-show="otpSending">Sending...</span>
                            </button>
                        </div>
                    </div>

                    <div x-show="otpSent" x-cloak class="pt-3 border-t border-amber-200/80 dark:border-amber-800/40 space-y-3">
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                            <div class="sm:col-span-5 space-y-1">
                                <label for="inline_otp_code_input" class="block text-[11px] font-bold uppercase tracking-wider text-amber-950/80 dark:text-amber-200">
                                    6-Digit SMS Verification Code
                                </label>
                                <input
                                    id="inline_otp_code_input"
                                    type="text"
                                    inputmode="numeric"
                                    maxlength="8"
                                    x-model="otpCode"
                                    placeholder="000000"
                                    class="haven-input text-sm font-mono tracking-[0.25em]"
                                >
                            </div>
                            <div class="sm:col-span-7 flex flex-wrap items-center gap-2">
                                <button
                                    type="button"
                                    @click="verifyPhoneOtp()"
                                    :disabled="otpVerifying || !otpCode.trim()"
                                    class="btn btn-primary haven-btn-press text-xs disabled:opacity-50 cursor-pointer"
                                >
                                    <span x-show="!otpVerifying">Confirm Code</span>
                                    <span x-show="otpVerifying">Verifying...</span>
                                </button>
                                <button
                                    type="button"
                                    x-show="otpDebugCode"
                                    x-cloak
                                    @click="otpCode = otpDebugCode"
                                    class="px-3.5 py-2 rounded-full bg-[var(--surface)] border border-amber-300 dark:border-amber-700 text-[11px] font-mono font-semibold text-[var(--ink)] hover:bg-[var(--accent-soft)] transition cursor-pointer"
                                >
                                    SMS Test Code: <span x-text="otpDebugCode"></span> (Fill)
                                </button>
                            </div>
                        </div>
                    </div>

                    <p x-show="otpStatusMessage" x-cloak class="text-xs font-semibold text-[var(--accent)]" x-text="otpStatusMessage"></p>
                    <p x-show="otpErrorMessage" x-cloak class="text-xs font-semibold text-rose-700 dark:text-rose-400" x-text="otpErrorMessage"></p>
                </div>

                <!-- Return to Transaction CTA once gate requirements pass -->
                <div x-show="phoneVerified && hasIdentitySubmitted && gateAllowed" x-cloak class="haven-card-muted flex flex-wrap items-center justify-between gap-3 p-4 text-xs">
                    <div class="space-y-0.5">
                        <p class="font-bold text-[var(--ink)]">Ready to Proceed</p>
                        <p class="text-[var(--muted)]">Your verified phone and submitted Fayda identification satisfy transaction requirements while officer verification proceeds.</p>
                    </div>
                    <a href="{{ $redirectUrl }}" class="btn btn-primary haven-btn-press whitespace-nowrap">
                        Continue to Transaction &rarr;
                    </a>
                </div>
            </div>

            <!-- Upload Form -->
            <form action="{{ route('identity.verify.store') }}" method="POST" enctype="multipart/form-data" @submit="submitting = true" class="haven-card haven-reveal p-6 sm:p-10 space-y-8">
                @csrf
                <input type="hidden" name="redirect_url" value="{{ $redirectUrl }}">

                @if($errors->any())
                    <div class="p-4 rounded-[18px] bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/40 text-xs text-rose-800 dark:text-rose-200 font-semibold space-y-1">
                        <p class="font-bold">Please resolve the following submission errors:</p>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Document Type & Identifier -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[var(--muted)] mb-1.5">
                            Identification Document Type <span class="text-rose-500">*</span>
                        </label>
                        <select name="national_id_type" x-model="idType" class="haven-select text-sm">
                            <option value="fayda">Fayda ID (Front &amp; Back + FAN)</option>
                            <option value="passport">Passport (Front Page + Passport ID)</option>
                            <option value="fayda_digital_qr">Fayda Digital ID (QR Code / Single-Sided)</option>
                            @if($user->national_id_type === 'kebele_id')
                                <option value="kebele_id">Legacy Kebele ID</option>
                            @endif
                        </select>
                        <p class="text-[11px] text-[var(--muted)] mt-1">Select Fayda ID (front + back) or Passport (front photo page only).</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[var(--muted)] mb-1.5">
                            <span x-text="idType === 'passport' ? 'Passport ID Number' : 'National ID / Fayda Number (FAN / ID)'">National ID / Fayda Number (FAN / ID)</span> <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            name="national_id_number"
                            value="{{ old('national_id_number', $user->national_id_number) }}"
                            :placeholder="idType === 'passport' ? 'e.g. EP1234567' : 'e.g. FAN-1234-5678-9012'"
                            required
                            class="haven-input text-sm font-mono"
                        >
                        @if($user->masked_national_id)
                            <p class="text-[11px] text-[var(--muted)] mt-1">Currently on file: <span class="font-mono text-[var(--ink)] font-bold">{{ $user->masked_national_id }}</span></p>
                        @else
                            <p class="text-[11px] text-[var(--muted)] mt-1" x-text="idType === 'passport' ? 'Enter your valid passport document number.' : 'Enter your authoritative 12 or 16-digit FAN / Fayda identification number.'"></p>
                        @endif
                    </div>
                </div>

                <!-- Two Distinct Upload Fields: Front & Back -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-4 border-t border-[var(--line)]">

                    <!-- Field 1: Passport / Fayda — Front Image -->
                    <div class="space-y-3" :class="(idType === 'fayda_digital_qr' || idType === 'passport') ? 'md:col-span-2' : ''">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-[var(--ink)] uppercase tracking-wider">
                                <span x-text="idType === 'passport' ? 'Passport Bio Page — Front Image' : 'National ID/Fayda — Front Image'">National ID/Fayda — Front Image</span> <span class="text-rose-500">*</span>
                            </label>
                            @if($user->id_front_document_id)
                                <span class="haven-pill text-[10px]">
                                    ✓ On File
                                </span>
                            @else
                                <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/40">
                                    Missing
                                </span>
                            @endif
                        </div>

                        <div class="relative border-2 border-dashed border-[var(--line)] hover:border-[var(--accent)] rounded-[22px] p-6 text-center transition-all bg-[var(--surface-2)]">
                            <input
                                id="id_front_image_input"
                                type="file"
                                name="id_front_image"
                                accept="image/jpeg,image/png,image/webp,application/pdf"
                                {{ $user->id_front_document_id ? '' : 'required' }}
                                class="sr-only"
                                @change="handleFront($event)"
                            >
                            <div x-show="frontPreview" x-cloak class="space-y-3">
                                <img :src="frontPreview" alt="Front Preview" class="max-h-44 mx-auto rounded-[14px] object-contain border border-[var(--line)]">
                                <p class="text-xs text-[var(--muted)] font-medium truncate" x-text="frontFileName"></p>
                                <label for="id_front_image_input" class="inline-block text-xs font-bold text-[var(--accent)] hover:underline cursor-pointer">
                                    Replace front image
                                </label>
                            </div>
                            <div x-show="!frontPreview">
                                <div class="text-3xl mb-2">🪪</div>
                                <p class="text-xs font-bold text-[var(--ink)] uppercase tracking-wider">Upload Front Side</p>
                                <p class="text-[11px] text-[var(--muted)] mt-1">JPEG, PNG, WebP or PDF (up to 10MB)</p>
                                <label for="id_front_image_input" class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[var(--surface)] border border-[var(--line)] text-xs font-semibold text-[var(--ink)] hover:bg-[var(--accent-soft)] hover:text-[var(--accent)] transition cursor-pointer">
                                    <span>Select file</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Field 2: National ID / Fayda — Back Image (Not required for Passport or Digital QR) -->
                    <div class="space-y-3" x-show="idType !== 'fayda_digital_qr' && idType !== 'passport'" x-cloak>
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-[var(--ink)] uppercase tracking-wider">
                                National ID/Fayda — Back Image <span class="text-rose-500" x-show="idType !== 'fayda_digital_qr' && idType !== 'passport'">*</span>
                            </label>
                            @if($user->id_back_document_id)
                                <span class="haven-pill text-[10px]">
                                    ✓ On File
                                </span>
                            @else
                                <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/40">
                                    Missing
                                </span>
                            @endif
                        </div>

                        <div class="relative border-2 border-dashed border-[var(--line)] hover:border-[var(--accent)] rounded-[22px] p-6 text-center transition-all bg-[var(--surface-2)]">
                            <input
                                id="id_back_image_input"
                                type="file"
                                name="id_back_image"
                                accept="image/jpeg,image/png,image/webp,application/pdf"
                                :required="idType !== 'fayda_digital_qr' && idType !== 'passport' && {{ $user->id_back_document_id ? 'false' : 'true' }}"
                                class="sr-only"
                                @change="handleBack($event)"
                            >
                            <div x-show="backPreview" x-cloak class="space-y-3">
                                <img :src="backPreview" alt="Back Preview" class="max-h-44 mx-auto rounded-[14px] object-contain border border-[var(--line)]">
                                <p class="text-xs text-[var(--muted)] font-medium truncate" x-text="backFileName"></p>
                                <label for="id_back_image_input" class="inline-block text-xs font-bold text-[var(--accent)] hover:underline cursor-pointer">
                                    Replace back image
                                </label>
                            </div>
                            <div x-show="!backPreview">
                                <div class="text-3xl mb-2">🔄</div>
                                <p class="text-xs font-bold text-[var(--ink)] uppercase tracking-wider">Upload Back Side</p>
                                <p class="text-[11px] text-[var(--muted)] mt-1">Barcode, address &amp; signature side</p>
                                <label for="id_back_image_input" class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[var(--surface)] border border-[var(--line)] text-xs font-semibold text-[var(--ink)] hover:bg-[var(--accent-soft)] hover:text-[var(--accent)] transition cursor-pointer">
                                    <span>Select file</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Privacy & Document Protection Notice -->
                <div class="haven-card-muted p-5 text-xs text-[var(--muted)] space-y-1.5">
                    <p class="font-bold text-[var(--ink)]">🛡️ Document Privacy &amp; Access Controls</p>
                    <p class="leading-relaxed">
                        Your identification documents are stored in an encrypted private vault (`s3_private`). Original document images are strictly restricted to authorized Ethiopian verification officers. Counterparties (hosts, sellers, or landlords) only see your <strong class="text-[var(--ink)]">Verified</strong> trust badge and never receive your raw document images or unmasked credentials.
                    </p>
                </div>

                <!-- Submit Button -->
                <div class="flex flex-wrap items-center justify-end gap-3 pt-4 border-t border-[var(--line)]">
                    <a href="{{ $redirectUrl }}" class="btn haven-btn-press">
                        Cancel
                    </a>
                    <button
                        type="submit"
                        :disabled="submitting"
                        class="btn btn-primary haven-btn-press px-8 py-3 uppercase tracking-wider disabled:opacity-50 cursor-pointer"
                    >
                        <span x-show="!submitting">Submit Identification Documents</span>
                        <span x-show="submitting">Encrypting &amp; Uploading...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>

