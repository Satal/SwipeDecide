<x-layouts.app :title="$session->title ?? 'Shared Results'">
    <div class="py-4">
        <h1 class="mb-1 font-display text-2xl font-bold text-text-primary">{{ $session->title ?? 'SwipeDecide Results' }}</h1>
        <p class="mb-6 text-sm text-text-muted">{{ $session->initial_prompt }}</p>

        @if ($cards->isEmpty())
            <p class="text-text-muted">No selections to display.</p>
        @else
            <div class="space-y-3">
                @foreach ($cards as $index => $card)
                    <div class="rounded-xl border border-surface-border bg-surface-card p-4">
                        <div class="flex items-start gap-3">
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full {{ $card->status === \App\Enums\CardStatus::SuperLiked ? 'bg-swipe-super-like/20 text-swipe-super-like' : 'bg-swipe-like/20 text-swipe-like' }} text-xs font-bold">
                                {{ $index + 1 }}
                            </span>
                            <div>
                                <h3 class="font-semibold text-text-primary">
                                    @if ($card->status === \App\Enums\CardStatus::SuperLiked)
                                        <span class="text-swipe-super-like">&#9733;</span>
                                    @endif
                                    {{ $card->title }}
                                </h3>
                                <p class="mt-0.5 text-sm text-text-muted">{{ $card->description }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="mt-8 text-center text-xs text-text-dim">
            Shared from SwipeDecide
        </div>
    </div>
</x-layouts.app>
