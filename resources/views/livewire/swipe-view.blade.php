<div>
    {{-- Generating State --}}
    @if ($isGenerating && !$hasError)
        <div wire:poll.1s="checkGenerationStatus" class="flex min-h-[60vh] flex-col items-center justify-center text-center">
            <div class="mb-6">
                <svg class="mx-auto h-12 w-12 animate-spin text-brand-gold" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
            </div>
            <h2 class="font-display text-xl font-semibold">Generating ideas...</h2>
            <p class="mt-2 text-sm text-text-muted">This usually takes a few seconds</p>
        </div>

    {{-- Error State --}}
    @elseif ($hasError)
        <div wire:poll.5s="checkGenerationStatus" class="flex min-h-[60vh] flex-col items-center justify-center text-center">
            <div class="mb-6 flex h-16 w-16 items-center justify-center rounded-full bg-swipe-dislike/20">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-swipe-dislike" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <h2 class="mb-2 font-display text-xl font-semibold">Something went wrong</h2>
            <p class="mb-6 text-sm text-text-muted">We couldn't generate ideas this time. Please try again.</p>
            <button
                wire:click="retryGeneration"
                class="rounded-xl bg-brand-gold px-6 py-3 text-sm font-semibold text-surface-base transition-colors hover:bg-brand-gold-dark"
            >
                Retry
            </button>
            <a href="{{ route('dashboard') }}" class="mt-4 text-sm text-text-muted hover:text-brand-gold" wire:navigate>
                Back to Dashboard
            </a>
        </div>

    {{-- Swipe View --}}
    @elseif ($currentCard)
        {{-- Header --}}
        <div class="mb-4 flex items-center justify-between">
            <span class="text-sm font-medium text-text-muted">Round {{ $roundNumber }}</span>
            <span class="text-sm font-medium text-text-muted">{{ $swipedCards + 1 }} of {{ $totalCards }}</span>
        </div>

        {{-- Progress Bar --}}
        <div class="mb-6 h-1 w-full overflow-hidden rounded-full bg-surface-alt">
            <div
                class="h-full rounded-full bg-brand-gold transition-all duration-300"
                style="width: {{ $totalCards > 0 ? ($swipedCards / $totalCards) * 100 : 0 }}%"
            ></div>
        </div>

        {{-- Card Stack --}}
        <div
            x-data="swipeCard()"
            x-ref="cardContainer"
            class="relative mx-auto mb-6"
            style="height: 380px;"
        >
            {{-- Next Card (behind) --}}
            @if ($nextCard)
                <div class="absolute inset-0 flex items-center justify-center rounded-2xl border border-surface-border bg-surface-alt p-6"
                     style="transform: scale(0.95) translateY(10px); opacity: 0.5;">
                    <div class="text-center">
                        <h3 class="font-display text-lg font-semibold text-text-primary">{{ $nextCard->title }}</h3>
                    </div>
                </div>
            @endif

            {{-- Current Card --}}
            <div
                x-ref="card"
                x-on:touchstart="onStart($event)"
                x-on:touchmove="onMove($event)"
                x-on:touchend="onEnd($event)"
                x-on:mousedown="onStart($event)"
                x-on:mousemove="onMove($event)"
                x-on:mouseup="onEnd($event)"
                x-on:mouseleave="onEnd($event)"
                x-on:click="onTap($event)"
                class="absolute inset-0 cursor-grab select-none rounded-2xl border border-surface-border-light bg-surface-alt shadow-lg active:cursor-grabbing"
                :style="cardStyle"
            >
                {{-- Swipe Overlays --}}
                <div class="pointer-events-none absolute inset-0 flex items-center justify-center rounded-2xl bg-swipe-like/20 text-2xl font-bold text-swipe-like"
                     :style="'opacity: ' + likeOpacity">
                    Like
                </div>
                <div class="pointer-events-none absolute inset-0 flex items-center justify-center rounded-2xl bg-swipe-dislike/20 text-2xl font-bold text-swipe-dislike"
                     :style="'opacity: ' + dislikeOpacity">
                    Nope
                </div>
                <div class="pointer-events-none absolute inset-0 flex items-center justify-center rounded-2xl bg-swipe-maybe/20 text-2xl font-bold text-swipe-maybe"
                     :style="'opacity: ' + maybeOpacity">
                    Maybe
                </div>
                <div class="pointer-events-none absolute inset-0 flex items-center justify-center rounded-2xl bg-swipe-super-like/20 text-2xl font-bold text-swipe-super-like"
                     :style="'opacity: ' + superLikeOpacity">
                    Love It!
                </div>

                {{-- Card Content --}}
                <div class="flex h-full flex-col justify-center p-6">
                    {{-- Carried Forward Badge --}}
                    @if ($currentCard->carried_forward)
                        <div class="mb-3 inline-flex self-start rounded-full bg-surface-card px-3 py-1 text-xs text-text-muted">
                            @php
                                $seenCount = 1;
                                $ancestor = $currentCard;
                                while ($ancestor->source_card_id) {
                                    $seenCount++;
                                    $ancestor = $ancestor->sourceCard;
                                    if (!$ancestor) break;
                                }
                            @endphp
                            @if ($seenCount > 1)
                                Seen {{ $seenCount }}x
                            @else
                                &#8617; From last round
                            @endif
                        </div>
                    @endif

                    <h2 class="mb-3 font-display text-2xl font-bold leading-tight text-text-primary">
                        {{ $currentCard->title }}
                    </h2>
                    <p class="text-base leading-relaxed text-text-muted">
                        {{ $currentCard->description }}
                    </p>
                </div>
            </div>

            {{-- Dislike Reason Chips --}}
            @if ($enableDislikeReasons)
                <div
                    x-show="showDislikeReasons"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-2"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0"
                    x-transition:leave-end="opacity-0 translate-y-2"
                    class="absolute inset-x-0 bottom-0 z-10 rounded-b-2xl bg-surface-base/95 p-4 backdrop-blur-sm"
                >
                    <p class="mb-2 text-xs text-text-dim">Why not this one?</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($dislikeReasons as $reason)
                            <button
                                x-on:click="selectDislikeReason('{{ addslashes($reason) }}')"
                                class="rounded-full border border-surface-border-light bg-surface-card px-3 py-1 text-xs text-text-muted transition-colors hover:border-swipe-dislike hover:text-swipe-dislike"
                            >
                                {{ $reason }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Undo Button --}}
        @if ($lastSwipedCardId)
            <div class="mb-4 text-center">
                <button
                    wire:click="undoLastSwipe"
                    class="text-sm text-text-muted transition-colors hover:text-brand-gold"
                >
                    &#8617; Undo
                </button>
            </div>
        @endif

        {{-- Action Buttons --}}
        <div class="flex items-center justify-center gap-4">
            <button
                x-data
                x-on:click="$wire.swipeCard('{{ $currentCard->id }}', 'disliked')"
                class="flex h-14 w-14 items-center justify-center rounded-full border-2 border-swipe-dislike text-swipe-dislike transition-colors hover:bg-swipe-dislike hover:text-white"
                title="Dislike"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            <button
                x-data
                x-on:click="$wire.swipeCard('{{ $currentCard->id }}', 'maybe')"
                class="flex h-12 w-12 items-center justify-center rounded-full border-2 border-swipe-maybe text-swipe-maybe transition-colors hover:bg-swipe-maybe hover:text-white"
                title="Maybe"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </button>

            <button
                x-data
                x-on:click="$wire.swipeCard('{{ $currentCard->id }}', 'liked')"
                class="flex h-14 w-14 items-center justify-center rounded-full border-2 border-swipe-like text-swipe-like transition-colors hover:bg-swipe-like hover:text-white"
                title="Like"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                </svg>
            </button>

            <button
                x-data
                x-on:click="$wire.swipeCard('{{ $currentCard->id }}', 'super_liked')"
                class="flex h-12 w-12 items-center justify-center rounded-full border-2 border-swipe-super-like text-swipe-super-like transition-colors hover:bg-swipe-super-like hover:text-white"
                title="Super Like"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                </svg>
            </button>
        </div>

    {{-- No more cards (should redirect, but fallback) --}}
    @else
        <div class="flex min-h-[60vh] flex-col items-center justify-center text-center">
            <h2 class="font-display text-xl font-semibold">All done!</h2>
            <p class="mt-2 text-sm text-text-muted">Loading results...</p>
        </div>
    @endif
</div>

@script
<script>
    Alpine.data('swipeCard', () => ({
        isDragging: false,
        startX: 0,
        startY: 0,
        dx: 0,
        dy: 0,
        likeOpacity: 0,
        dislikeOpacity: 0,
        maybeOpacity: 0,
        superLikeOpacity: 0,
        lastTapTime: 0,
        showDislikeReasons: false,
        dislikeReasonCardId: null,
        dislikeReasonTimeout: null,
        animating: false,

        get cardStyle() {
            if (this.animating) return this._exitStyle;
            if (!this.isDragging) return 'transform: translate(0px, 0px) rotate(0deg); transition: transform 0.3s ease;';
            const rotate = this.dx * 0.1;
            return `transform: translate(${this.dx}px, ${this.dy}px) rotate(${rotate}deg); transition: none;`;
        },

        onStart(e) {
            if (this.animating) return;
            this.isDragging = true;
            const point = e.touches ? e.touches[0] : e;
            this.startX = point.clientX;
            this.startY = point.clientY;
            this.dx = 0;
            this.dy = 0;
            this.dismissDislikeReasons();
        },

        onMove(e) {
            if (!this.isDragging || this.animating) return;
            const point = e.touches ? e.touches[0] : e;
            this.dx = point.clientX - this.startX;
            this.dy = point.clientY - this.startY;

            // Calculate overlay opacities
            this.likeOpacity = Math.max(0, Math.min(1, (this.dx - 30) / 70));
            this.dislikeOpacity = Math.max(0, Math.min(1, (-this.dx - 30) / 70));

            const isVertical = Math.abs(this.dy) > Math.abs(this.dx);
            this.maybeOpacity = isVertical ? Math.max(0, Math.min(1, (-this.dy - 30) / 50)) : 0;

            if (e.cancelable) e.preventDefault();
        },

        onEnd(e) {
            if (!this.isDragging || this.animating) return;
            this.isDragging = false;

            const absDx = Math.abs(this.dx);
            const absDy = Math.abs(this.dy);

            // Check swipe thresholds
            if (this.dx > 100) {
                this.animateExit('right', 'liked');
            } else if (this.dx < -100) {
                this.animateExit('left', 'disliked');
            } else if (this.dy < -80 && absDy > absDx) {
                this.animateExit('up', 'maybe');
            } else {
                // Snap back
                this.dx = 0;
                this.dy = 0;
                this.resetOverlays();
            }
        },

        onTap(e) {
            if (Math.abs(this.dx) > 5 || Math.abs(this.dy) > 5) return;

            const now = Date.now();
            if (now - this.lastTapTime < 300) {
                // Double tap — super like
                this.lastTapTime = 0;
                this.superLikeOpacity = 1;
                this.animateExit('right', 'super_liked');
            } else {
                this.lastTapTime = now;
            }
        },

        animateExit(direction, status) {
            this.animating = true;
            let tx = 0, ty = 0;
            const distance = 600;

            if (direction === 'right') { tx = distance; ty = -50; }
            else if (direction === 'left') { tx = -distance; ty = -50; }
            else if (direction === 'up') { tx = 0; ty = -distance; }

            const rotate = tx * 0.05;
            this._exitStyle = `transform: translate(${tx}px, ${ty}px) rotate(${rotate}deg); opacity: 0; transition: all 0.3s ease;`;

            const cardId = @js($currentCard?->id);

            // Show dislike reasons if applicable
            if (status === 'disliked' && @js($enableDislikeReasons)) {
                this.dislikeReasonCardId = cardId;
                this.showDislikeReasons = true;
                this.dislikeReasonTimeout = setTimeout(() => {
                    this.dismissDislikeReasons();
                }, 2000);
            }

            // Persist the swipe via Livewire
            setTimeout(() => {
                $wire.swipeCard(cardId, status);
                this.reset();
            }, 300);
        },

        selectDislikeReason(reason) {
            if (this.dislikeReasonCardId) {
                $wire.saveDislikeReason(this.dislikeReasonCardId, reason);
            }
            this.dismissDislikeReasons();
        },

        dismissDislikeReasons() {
            this.showDislikeReasons = false;
            this.dislikeReasonCardId = null;
            if (this.dislikeReasonTimeout) {
                clearTimeout(this.dislikeReasonTimeout);
                this.dislikeReasonTimeout = null;
            }
        },

        resetOverlays() {
            this.likeOpacity = 0;
            this.dislikeOpacity = 0;
            this.maybeOpacity = 0;
            this.superLikeOpacity = 0;
        },

        reset() {
            this.animating = false;
            this._exitStyle = '';
            this.dx = 0;
            this.dy = 0;
            this.resetOverlays();
        }
    }));
</script>
@endscript
