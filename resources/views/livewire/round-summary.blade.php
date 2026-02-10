<div>
    {{-- Header --}}
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold text-text-primary">Round {{ $round->round_number }} Results</h1>
        <p class="mt-1 text-sm text-text-muted">{{ $session->title }}</p>
    </div>

    {{-- Count Summary --}}
    <div class="mb-6 grid grid-cols-4 gap-3">
        <div class="rounded-xl bg-surface-alt p-3 text-center">
            <div class="text-lg font-bold text-swipe-super-like">{{ $superLiked->count() }}</div>
            <div class="text-xs text-text-muted">Loved</div>
        </div>
        <div class="rounded-xl bg-surface-alt p-3 text-center">
            <div class="text-lg font-bold text-swipe-like">{{ $liked->count() }}</div>
            <div class="text-xs text-text-muted">Liked</div>
        </div>
        <div class="rounded-xl bg-surface-alt p-3 text-center">
            <div class="text-lg font-bold text-swipe-maybe">{{ $maybe->count() }}</div>
            <div class="text-xs text-text-muted">Maybe</div>
        </div>
        <div class="rounded-xl bg-surface-alt p-3 text-center">
            <div class="text-lg font-bold text-swipe-dislike">{{ $disliked->count() }}</div>
            <div class="text-xs text-text-muted">Passed</div>
        </div>
    </div>

    {{-- Super Liked --}}
    @if ($superLiked->isNotEmpty())
        <div class="mb-5">
            <h2 class="mb-2 text-sm font-semibold text-swipe-super-like">Super Liked</h2>
            <div class="space-y-2">
                @foreach ($superLiked as $card)
                    @include('livewire.partials.summary-card', ['card' => $card, 'color' => 'swipe-super-like'])
                @endforeach
            </div>
        </div>
    @endif

    {{-- Liked --}}
    @if ($liked->isNotEmpty())
        <div class="mb-5">
            <h2 class="mb-2 text-sm font-semibold text-swipe-like">Liked</h2>
            <div class="space-y-2">
                @foreach ($liked as $card)
                    @include('livewire.partials.summary-card', ['card' => $card, 'color' => 'swipe-like'])
                @endforeach
            </div>
        </div>
    @endif

    {{-- Maybe --}}
    @if ($maybe->isNotEmpty())
        <div class="mb-5">
            <h2 class="mb-2 text-sm font-semibold text-swipe-maybe">Maybe</h2>
            <div class="space-y-2">
                @foreach ($maybe as $card)
                    @include('livewire.partials.summary-card', ['card' => $card, 'color' => 'swipe-maybe'])
                @endforeach
            </div>
            <p class="mt-2 text-xs text-text-dim">These will carry forward to the next round</p>
        </div>
    @endif

    {{-- Disliked --}}
    @if ($disliked->isNotEmpty())
        <div class="mb-5">
            <h2 class="mb-2 text-sm font-semibold text-swipe-dislike">Passed</h2>
            <div class="space-y-2">
                @foreach ($disliked as $card)
                    @include('livewire.partials.summary-card', ['card' => $card, 'color' => 'swipe-dislike'])
                @endforeach
            </div>
        </div>
    @endif

    {{-- Refinement Prompt --}}
    <div class="mb-4 mt-8">
        <label for="refinement" class="mb-2 block text-sm font-medium text-text-muted">
            Refine your next round
        </label>
        <textarea
            wire:model="refinementPrompt"
            id="refinement"
            rows="3"
            class="w-full resize-none rounded-xl border border-surface-border bg-surface-alt px-4 py-3 text-sm text-text-primary placeholder-text-dim focus:border-brand-gold focus:outline-none focus:ring-1 focus:ring-brand-gold"
        ></textarea>
    </div>

    {{-- Action Buttons --}}
    <div class="space-y-3">
        <button
            wire:click="refineAndNextRound"
            wire:loading.attr="disabled"
            class="w-full rounded-xl bg-brand-gold py-3.5 text-center font-semibold text-surface-base transition-colors hover:bg-brand-gold-dark disabled:opacity-50"
        >
            <span wire:loading.remove wire:target="refineAndNextRound">Refine & Next Round</span>
            <span wire:loading wire:target="refineAndNextRound">Starting next round...</span>
        </button>

        <button
            wire:click="finishSession"
            wire:loading.attr="disabled"
            class="w-full rounded-xl border border-surface-border-light py-3.5 text-center font-semibold text-text-primary transition-colors hover:border-brand-gold hover:text-brand-gold disabled:opacity-50"
        >
            <span wire:loading.remove wire:target="finishSession">I'm Done</span>
            <span wire:loading wire:target="finishSession">Finishing session...</span>
        </button>
    </div>
</div>
