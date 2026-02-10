<div>
    @if ($needsName)
        <div class="flex min-h-[60vh] flex-col items-center justify-center text-center">
            <h1 class="mb-2 font-display text-2xl font-bold text-text-primary">{{ $sessionTitle }}</h1>
            <p class="mb-6 text-sm text-text-muted">Enter your name to start swiping</p>
            <div class="w-full max-w-xs">
                <input type="text" wire:model="displayName" placeholder="Your name"
                       class="mb-3 w-full rounded-xl border border-surface-border bg-surface-alt px-4 py-3 text-center text-text-primary focus:border-brand-gold focus:outline-none" />
                @error('displayName') <p class="mb-3 text-sm text-swipe-dislike">{{ $message }}</p> @enderror
                <button wire:click="enterName" class="w-full rounded-xl bg-brand-gold py-3 font-semibold text-surface-base">Start Swiping</button>
            </div>
        </div>
    @elseif ($isComplete)
        <div class="flex min-h-[60vh] flex-col items-center justify-center text-center">
            <h1 class="mb-2 font-display text-xl font-bold text-text-primary">All done!</h1>
            <p class="mb-6 text-sm text-text-muted">You've swiped through all the cards.</p>
            <a href="{{ route('collab.compare', $token) }}" class="rounded-xl bg-brand-gold px-6 py-3 font-semibold text-surface-base">View Comparison</a>
        </div>
    @elseif ($currentCard)
        <div class="mb-4 flex items-center justify-between">
            <span class="text-sm text-text-muted">{{ $displayName }}</span>
            <span class="text-sm text-text-muted">{{ $swipedCards + 1 }} of {{ $totalCards }}</span>
        </div>
        <div class="mb-6 h-1 w-full overflow-hidden rounded-full bg-surface-alt">
            <div class="h-full rounded-full bg-brand-gold transition-all duration-300" style="width: {{ $totalCards > 0 ? ($swipedCards / $totalCards) * 100 : 0 }}%"></div>
        </div>
        <div class="rounded-2xl border border-surface-border-light bg-surface-alt p-6 shadow-lg" style="min-height: 300px;">
            <div class="flex h-full flex-col justify-center">
                <h2 class="mb-3 font-display text-2xl font-bold text-text-primary">{{ $currentCard->title }}</h2>
                <p class="text-base text-text-muted">{{ $currentCard->description }}</p>
            </div>
        </div>
        <div class="mt-6 flex items-center justify-center gap-4">
            <button wire:click="swipeCard('{{ $currentCard->id }}', 'disliked')" class="flex h-14 w-14 items-center justify-center rounded-full border-2 border-swipe-dislike text-swipe-dislike hover:bg-swipe-dislike hover:text-white" title="Dislike">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
            <button wire:click="swipeCard('{{ $currentCard->id }}', 'maybe')" class="flex h-12 w-12 items-center justify-center rounded-full border-2 border-swipe-maybe text-swipe-maybe hover:bg-swipe-maybe hover:text-white" title="Maybe">?</button>
            <button wire:click="swipeCard('{{ $currentCard->id }}', 'liked')" class="flex h-14 w-14 items-center justify-center rounded-full border-2 border-swipe-like text-swipe-like hover:bg-swipe-like hover:text-white" title="Like">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" /></svg>
            </button>
            <button wire:click="swipeCard('{{ $currentCard->id }}', 'super_liked')" class="flex h-12 w-12 items-center justify-center rounded-full border-2 border-swipe-super-like text-swipe-super-like hover:bg-swipe-super-like hover:text-white" title="Super Like">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" /></svg>
            </button>
        </div>
    @endif
</div>
