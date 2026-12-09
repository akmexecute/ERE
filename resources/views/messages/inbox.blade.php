<x-ere.dashboard-shell
    :title="__('Inquiries & Messages')"
    :subtitle="__('Pipeline conversations, buyer inquiries, attachment exchanges, and seller contact controls.')"
    activeWorkspace="personal"
    activeNav="inbox"
    :breadcrumbs="[
        ['label' => __('Dashboard'), 'url' => route('dashboard')],
        ['label' => __('Inquiries & Messages')]
    ]"
>
    <div
        x-data="{
            revealedPhone: null,
            revealingPhone: false,
            phoneError: null,
            attachmentName: null,
            async revealSellerPhone(listingId) {
                this.revealingPhone = true;
                this.phoneError = null;
                try {
                    const res = await fetch(`/listings/${listingId}/reveal-phone`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        }
                    });
                    const data = await res.json();
                    if (res.ok && data.phone) {
                        this.revealedPhone = data.phone;
                    } else {
                        this.phoneError = data.message || 'Phone disclosure restricted by seller privacy preferences.';
                    }
                } catch (e) {
                    this.phoneError = 'Unable to verify authorization for phone reveal.';
                } finally {
                    this.revealingPhone = false;
                }
            }
        }"
        class="space-y-6 text-[var(--ink)]"
    >
        @if (session('success'))
            <div class="p-4 sm:p-5 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/20 text-[var(--accent)] text-sm font-semibold flex items-center justify-between shadow-xs haven-fade">
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 sm:p-5 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/40 text-rose-800 dark:text-rose-200 text-xs font-semibold space-y-1 shadow-xs haven-fade">
                @foreach ($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="haven-card haven-reveal overflow-hidden grid grid-cols-1 lg:grid-cols-12 min-h-[78vh]">

            <!-- Column 1 (3 cols): Inquiry & Conversation List -->
            <div class="lg:col-span-3 border-b lg:border-b-0 lg:border-r border-[var(--line)] bg-[var(--surface-2)] flex flex-col min-w-0">
                <div class="p-5 border-b border-[var(--line)] flex items-center justify-between bg-[var(--surface)]">
                    <div>
                        <h1 class="font-display text-base font-semibold text-[var(--ink)]">Inquiries &amp; Messages</h1>
                        <p class="text-[11px] text-[var(--muted)] mt-0.5">Pipeline conversations</p>
                    </div>
                    <span class="haven-pill">
                        {{ $inquiries->count() }}
                    </span>
                </div>

                <div class="flex-1 overflow-y-auto divide-y divide-[var(--line)] p-3 space-y-1.5 haven-stagger">
                    @forelse($inquiries as $inq)
                        @php
                            $isActive = $activeInquiry && $activeInquiry->id === $inq->id;
                            $isBuyer = (auth()->id() === $inq->buyer_id);
                            $counterpart = $isBuyer ? $inq->seller : $inq->buyer;
                            $unreadCount = $isBuyer ? $inq->unread_buyer_count : $inq->unread_seller_count;
                        @endphp
                        <a
                            href="{{ route('messages.inbox', $inq->uuid) }}"
                            class="block p-4 rounded-2xl transition-all {{ $isActive ? 'bg-[var(--surface)] border border-[var(--accent)]/40 shadow-xs ring-1 ring-[var(--accent)]/15' : 'hover:bg-[var(--surface)]/80 border border-transparent' }}"
                        >
                            <div class="flex items-center justify-between text-[11px] text-[var(--muted)] mb-1.5">
                                <span class="font-mono font-semibold text-[var(--ink)]">{{ $inq->inquiry_code }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $inq->status->value === 'closed' ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : ($inq->status->value === 'lost' ? 'bg-[var(--line)] text-[var(--muted)]' : 'bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]') }}">
                                    {{ $inq->status->value }}
                                </span>
                            </div>

                            <p class="text-xs font-semibold text-[var(--ink)] truncate">
                                {{ $inq->property?->title_en ?? ($inq->listing?->title ?? 'Property Inquiry') }}
                            </p>

                            <div class="flex items-center justify-between text-[11px] text-[var(--muted)] mt-1.5 font-medium">
                                <span class="truncate">{{ $counterpart?->name ?? 'User' }}</span>
                                @if($unreadCount > 0)
                                    <span class="px-2 py-0.5 rounded-full bg-rose-600 text-white font-bold text-[10px]">
                                        {{ $unreadCount }}
                                    </span>
                                @else
                                    <span class="text-[10px] text-[var(--muted)]">
                                        {{ $inq->last_message_at ? $inq->last_message_at->diffForHumans(null, true) : 'New' }}
                                    </span>
                                @endif
                            </div>
                        </a>
                    @empty
                        <div class="p-8 text-center text-[var(--muted)] space-y-2">
                            <span class="inline-flex items-center justify-center w-11 h-11 rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)]"><x-ere.icon name="message-circle" /></span>
                            <p class="text-xs font-semibold text-[var(--ink)]">No inquiries yet</p>
                            <p class="text-[11px] text-[var(--muted)]">Contact property owners on marketplace listings to start a conversation.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Column 2 (6 cols): Contextual Conversation Stream -->
            @if($activeInquiry)
                @php
                    $isBuyer = (auth()->id() === $activeInquiry->buyer_id);
                    $otherUser = $isBuyer ? $activeInquiry->seller : $activeInquiry->buyer;
                @endphp
                <div class="lg:col-span-6 flex flex-col justify-between bg-[var(--surface)] min-w-0">
                    <!-- Thread Header -->
                    <div class="p-5 border-b border-[var(--line)] flex items-center justify-between gap-3 bg-[var(--surface)]">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="w-11 h-11 rounded-full bg-[#0e2238] text-white font-semibold flex items-center justify-center text-sm shrink-0 border border-white/15">
                                {{ substr($otherUser?->name ?? 'U', 0, 1) }}
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm font-semibold text-[var(--ink)] truncate">{{ $otherUser?->name ?? 'Participant' }}</h3>
                                <p class="text-xs text-[var(--muted)] font-medium truncate">
                                    {{ $isBuyer ? 'Property Owner / Seller' : 'Prospective Buyer' }} •
                                    <span class="font-mono font-semibold text-[var(--ink)]">{{ $activeInquiry->inquiry_code }}</span>
                                </p>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="haven-pill-neutral uppercase tracking-wider">
                                {{ $activeInquiry->status->value }}
                            </span>
                        </div>
                    </div>

                    <!-- Messages Stream -->
                    <div class="flex-1 p-6 space-y-4 overflow-y-auto bg-[var(--surface-2)]/60 max-h-[58vh]">
                        @forelse($activeInquiry->messages as $msg)
                            @if($msg->message_type === 'system')
                                <!-- System Status / Audit Notification -->
                                <div class="text-center my-3">
                                    <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-[var(--surface)] border border-[var(--line)] text-[var(--muted)] text-[11px] font-semibold shadow-2xs">
                                        <x-ere.icon name="zap" class="text-[var(--accent)]" />
                                        <span>{{ $msg->body }}</span>
                                    </span>
                                </div>
                            @else
                                @php
                                    $isMine = ($msg->sender_id === auth()->id());
                                @endphp
                                <div class="flex flex-col {{ $isMine ? 'items-end' : 'items-start' }}">
                                    <div class="max-w-md rounded-3xl p-4 shadow-2xs text-xs {{ $isMine ? 'bg-[#0e2238] text-white rounded-br-sm border border-white/10' : 'bg-[var(--surface)] border border-[var(--line)] text-[var(--ink)] rounded-bl-sm' }}">
                                        <div class="flex items-center justify-between gap-4 mb-1.5 opacity-75 text-[11px]">
                                            <strong class="font-semibold">{{ $isMine ? 'You' : ($msg->sender?->name ?? 'User') }}</strong>
                                            <span>{{ $msg->created_at->format('M d, H:i') }}</span>
                                        </div>

                                        <p class="leading-relaxed whitespace-pre-line">{{ $msg->body }}</p>

                                        @if($msg->attachments->isNotEmpty())
                                            <div class="mt-3 pt-2.5 border-t {{ $isMine ? 'border-white/10' : 'border-[var(--line)]' }} space-y-1">
                                                @foreach($msg->attachments as $att)
                                                    <a
                                                        href="{{ route('inquiries.attachments.download', ['uuid' => $activeInquiry->uuid, 'attachmentId' => $att->id]) }}"
                                                        class="flex items-center gap-2 p-2 rounded-xl text-[11px] font-semibold transition {{ $isMine ? 'bg-white/10 hover:bg-white/15 text-white' : 'bg-[var(--surface-2)] hover:bg-[var(--line)] text-[var(--ink)]' }}"
                                                    >
                                                        <x-ere.icon name="paperclip" />
                                                        <span class="truncate">{{ $att->original_filename }}</span>
                                                        <span class="text-[10px] opacity-75">({{ number_format($att->file_size_bytes / 1024, 0) }} KB)</span>
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                    @if($isMine && $msg->read_at)
                                        <span class="text-[10px] text-[var(--muted)] mt-1 pr-1 font-medium">Read {{ $msg->read_at->diffForHumans(null, true) }}</span>
                                    @endif
                                </div>
                            @endif
                        @empty
                            <div class="text-center py-12 text-[var(--muted)] text-xs font-medium">
                                No messages yet. Send a message below to start the conversation.
                            </div>
                        @endforelse
                    </div>

                    <!-- Message Reply Form -->
                    <form
                        action="{{ route('inquiries.messages.store', $activeInquiry->uuid) }}"
                        method="POST"
                        enctype="multipart/form-data"
                        class="p-4 bg-[var(--surface)] border-t border-[var(--line)] space-y-2.5"
                    >
                        @csrf
                        <div class="flex items-center gap-2.5">
                            <input
                                type="text"
                                name="body"
                                placeholder="Type your message here..."
                                class="haven-input flex-1 text-xs py-3 px-4"
                            >

                            <!-- Attachment Button -->
                            <label class="cursor-pointer p-3 rounded-2xl border border-[var(--line)] bg-[var(--surface-2)] hover:bg-[var(--line)] text-[var(--ink)] transition shadow-2xs inline-flex items-center justify-center" title="Attach Document / Photo">
                                <x-ere.icon name="paperclip" />
                                <input
                                    type="file"
                                    name="attachment"
                                    class="hidden"
                                    accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx"
                                    @change="attachmentName = $event.target.files[0] ? $event.target.files[0].name : null"
                                >
                            </label>

                            <button
                                type="submit"
                                class="btn btn-primary haven-btn-press text-xs py-3 px-6 cursor-pointer"
                            >
                                Send
                            </button>
                        </div>

                        <template x-if="attachmentName">
                            <div class="flex items-center justify-between text-[11px] bg-[var(--surface-2)] py-1.5 px-3 rounded-full text-[var(--ink)] border border-[var(--line)]">
                                <span>Attached: <strong class="text-[var(--ink)]" x-text="attachmentName"></strong></span>
                                <button type="button" @click="attachmentName = null" aria-label="Remove attachment" class="text-[var(--muted)] hover:text-[var(--ink)] ml-2 inline-flex items-center cursor-pointer"><x-ere.icon name="x" /></button>
                            </div>
                        </template>
                    </form>
                </div>

                <!-- Column 3 (3 cols): Property Context & SRS Section 73 Lead Status Pipeline -->
                <div class="lg:col-span-3 border-t lg:border-t-0 lg:border-l border-[var(--line)] p-6 space-y-6 bg-[var(--surface)] min-w-0">
                    <!-- Linked Property Context -->
                    @if($activeInquiry->property)
                        <div class="space-y-3">
                            <span class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)] block">Linked Property</span>
                            @php
                                $thumb = $activeInquiry->property->images?->first();
                            @endphp
                            @if($thumb)
                                <div class="h-32 rounded-2xl overflow-hidden bg-[var(--surface-2)] border border-[var(--line)]">
                                    <img
                                        src="{{ asset('storage/' . $thumb->original_sanitized_path) }}"
                                        alt="{{ $activeInquiry->property->title_en }}"
                                        class="w-full h-full object-cover"
                                    >
                                </div>
                            @endif
                            <h4 class="font-display text-sm font-semibold text-[var(--ink)]">{{ $activeInquiry->property->title_en }}</h4>
                            <p class="text-xs text-[var(--muted)] font-mono">{{ $activeInquiry->property->property_code }}</p>

                            @if($activeInquiry->listing)
                                <p class="font-display text-lg font-semibold text-[var(--ink)] tabular-nums">
                                    {{ \App\Support\Money\EtbFormatter::format($activeInquiry->listing->price_etb) }}
                                </p>
                                @if($activeInquiry->property->area_sqm)
                                    <p class="text-[11px] text-[var(--muted)] font-medium">
                                        {{ number_format((float)$activeInquiry->property->area_sqm, 1) }} m²
                                        @if($activeInquiry->listing->price_per_sqm_etb)
                                            • {{ \App\Support\Money\EtbFormatter::format($activeInquiry->listing->price_per_sqm_etb) }}/m²
                                        @endif
                                    </p>
                                @endif
                                <a
                                    href="{{ url('/listings/' . $activeInquiry->listing->slug) }}"
                                    target="_blank"
                                    class="inline-block text-xs text-[var(--accent)] hover:underline font-semibold"
                                >
                                    View Full Listing →
                                </a>
                            @endif
                        </div>
                    @endif

                    <!-- SRS Section 73: Inquiry Pipeline Status Selector -->
                    <div class="pt-4 border-t border-[var(--line)] space-y-2">
                        <label class="block text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">
                            Pipeline Status
                        </label>
                        <form action="{{ route('inquiries.status.update', $activeInquiry->uuid) }}" method="POST">
                            @csrf
                            <select
                                name="status"
                                onchange="this.form.submit()"
                                class="haven-select text-xs font-semibold"
                            >
                                @foreach(['new' => '1. New Lead', 'contacted' => '2. Contacted', 'viewing' => '3. Viewing Scheduled', 'negotiating' => '4. Negotiating', 'offer' => '5. Offer Made', 'closed' => '6. Deal Closed', 'lost' => '7. Lost / Archived'] as $val => $label)
                                    <option value="{{ $val }}" {{ $activeInquiry->status->value === $val ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                        <p class="text-[10px] text-[var(--muted)] leading-normal">
                            Status updates create immutable audit records in the conversation history.
                        </p>
                    </div>

                    <!-- SRS Section 75: Phone Privacy Guard -->
                    @if($activeInquiry->listing)
                        <div class="haven-card-muted p-4 space-y-2.5">
                            <span class="text-xs font-semibold text-[var(--ink)] block">Seller Phone Privacy</span>

                            <template x-if="!revealedPhone">
                                <div>
                                    <button
                                        type="button"
                                        @click="revealSellerPhone({{ $activeInquiry->listing->id }})"
                                        :disabled="revealingPhone"
                                        class="w-full btn btn-primary haven-btn-press text-xs disabled:opacity-50 cursor-pointer"
                                    >
                                        <span x-text="revealingPhone ? 'Authorizing...' : 'Reveal Verified Phone'"></span>
                                    </button>
                                    <template x-if="phoneError">
                                        <p class="text-[11px] text-amber-800 dark:text-amber-300 mt-2 bg-amber-50 dark:bg-amber-950/30 p-2.5 rounded-xl border border-amber-200 dark:border-amber-800/40" x-text="phoneError"></p>
                                    </template>
                                </div>
                            </template>

                            <template x-if="revealedPhone">
                                <a
                                    :href="'tel:' + revealedPhone"
                                    class="w-full py-2.5 px-4 rounded-full bg-[var(--accent)] text-white text-xs font-semibold hover:opacity-90 transition shadow-xs flex items-center justify-center gap-1.5"
                                >
                                    <x-ere.icon name="phone" />
                                    <span x-text="revealedPhone"></span>
                                </a>
                            </template>

                            <p class="text-[10px] text-[var(--muted)] leading-normal font-medium">
                                Protected by anti-scraper rate limits and audit logs per SRS Section 75.
                            </p>
                        </div>
                    @endif
                </div>
            @else
                <div class="lg:col-span-9 flex flex-col items-center justify-center p-12 text-center text-[var(--muted)] space-y-3">
                    <span class="w-12 h-12 rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)] flex items-center justify-center"><x-ere.icon name="inbox" /></span>
                    <h1 class="font-display text-xl font-semibold text-[var(--ink)]">Select a Conversation</h1>
                    <p class="text-xs text-[var(--muted)] max-w-sm leading-relaxed">
                        Choose an inquiry from the left panel to review messages, exchange attachments, and manage pipeline progression.
                    </p>
                </div>
            @endif

        </div>
    </div>
</x-ere.dashboard-shell>
