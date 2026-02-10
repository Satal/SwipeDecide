<div class="rounded-xl border border-surface-border bg-surface-card p-3">
    <div class="flex items-start justify-between">
        <div class="flex-1">
            <h4 class="font-semibold text-text-primary">{{ $card->title }}</h4>
            <p class="mt-0.5 text-sm text-text-muted">{{ $card->description }}</p>
            @if ($card->dislike_reason)
                <p class="mt-1 text-xs text-swipe-dislike">Reason: {{ $card->dislike_reason }}</p>
            @endif
        </div>
        <div class="ml-2 flex shrink-0 flex-col items-end gap-1">
            @if ($card->carried_forward)
                @php
                    $seenCount = \App\Livewire\RoundSummary::getSeenCount($card);
                @endphp
                <span class="rounded-full bg-surface-alt px-2 py-0.5 text-xs text-text-dim">
                    @if ($seenCount > 1)
                        Seen {{ $seenCount }}x
                    @else
                        &#8617; From last round
                    @endif
                </span>
            @endif
        </div>
    </div>
</div>
