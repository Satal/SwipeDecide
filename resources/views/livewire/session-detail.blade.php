<div>
    {{-- Back --}}
    <div class="mb-6">
        <a href="{{ route('dashboard') }}" class="text-sm text-text-muted hover:text-brand-gold" wire:navigate>
            &larr; Back to Dashboard
        </a>
    </div>

    {{-- Title --}}
    <div class="mb-2">
        @if ($editingTitle)
            <div class="flex items-center gap-2">
                <input
                    type="text"
                    wire:model="editableTitle"
                    wire:keydown.enter="saveTitle"
                    wire:keydown.escape="cancelEditTitle"
                    class="flex-1 rounded-lg border border-surface-border bg-surface-alt px-3 py-1.5 font-display text-xl font-bold text-text-primary focus:border-brand-gold focus:outline-none"
                    autofocus
                />
                <button wire:click="saveTitle" class="text-sm text-swipe-like hover:underline">Save</button>
                <button wire:click="cancelEditTitle" class="text-sm text-text-muted hover:underline">Cancel</button>
            </div>
        @else
            <h1
                wire:click="startEditTitle"
                class="cursor-pointer font-display text-2xl font-bold text-text-primary hover:text-brand-gold"
                title="Click to edit"
            >
                {{ $session->title ?? 'Untitled Session' }}
            </h1>
        @endif
    </div>

    {{-- Meta --}}
    <div class="mb-6 flex items-center gap-3 text-sm text-text-muted">
        <span>{{ $session->created_at->format('j M Y') }}</span>
        <span class="text-text-dim">&middot;</span>
        <span>{{ $session->initial_prompt }}</span>
    </div>

    {{-- Status Badge + Action --}}
    <div class="mb-6 flex items-center justify-between">
        <span @class([
            'rounded-full px-3 py-1 text-xs font-medium',
            'bg-brand-gold/20 text-brand-gold' => $session->status === \App\Enums\SessionStatus::Active,
            'bg-swipe-like/20 text-swipe-like' => $session->status === \App\Enums\SessionStatus::Completed,
        ])>
            {{ $session->status === \App\Enums\SessionStatus::Active ? 'In Progress' : 'Completed' }}
        </span>

        @if ($latestRound)
            @if ($latestRound->status === \App\Enums\RoundStatus::Generating)
                <span class="flex items-center gap-2 text-sm text-brand-gold">
                    <svg class="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    Generating...
                </span>
            @elseif ($latestRound->status === \App\Enums\RoundStatus::InProgress)
                <button
                    wire:click="continueSwiping"
                    class="rounded-lg bg-brand-gold px-4 py-2 text-sm font-semibold text-surface-base transition-colors hover:bg-brand-gold-dark"
                >
                    Continue Swiping
                </button>
            @elseif ($latestRound->status === \App\Enums\RoundStatus::Completed)
                <button
                    wire:click="runAnotherRound"
                    wire:loading.attr="disabled"
                    class="rounded-lg bg-brand-gold px-4 py-2 text-sm font-semibold text-surface-base transition-colors hover:bg-brand-gold-dark disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="runAnotherRound">Run Another Round</span>
                    <span wire:loading wire:target="runAnotherRound">Starting...</span>
                </button>
            @endif
        @endif
    </div>

    {{-- Collaborative Share --}}
    @php
        $round1 = $rounds->firstWhere('round_number', 1);
        $round1Complete = $round1 && $round1->status === \App\Enums\RoundStatus::Completed;
    @endphp
    @if ($round1Complete)
        <div class="mb-6" x-data="{ copied: false }">
            @if ($collabUrl)
                <div class="rounded-xl border border-brand-gold/30 bg-surface-alt p-4">
                    <h3 class="mb-2 text-sm font-semibold text-text-primary">Collaborative Link</h3>
                    <p class="mb-3 text-xs text-text-muted">Share this link so someone else can swipe and compare results.</p>
                    <div class="flex gap-2">
                        <input
                            type="text"
                            value="{{ $collabUrl }}"
                            readonly
                            class="flex-1 rounded-lg border border-surface-border bg-surface-base px-3 py-2 text-xs text-text-muted"
                        />
                        <button
                            x-on:click="navigator.clipboard.writeText(@js($collabUrl)).then(() => { copied = true; setTimeout(() => copied = false, 2000); })"
                            class="shrink-0 rounded-lg bg-brand-gold px-3 py-2 text-xs font-semibold text-surface-base transition-colors hover:bg-brand-gold-dark"
                        >
                            <span x-show="!copied">Copy</span>
                            <span x-show="copied" x-cloak>Copied!</span>
                        </button>
                    </div>
                </div>
            @else
                <button
                    wire:click="createCollaborativeLink"
                    class="w-full rounded-xl border border-brand-gold/30 py-3 text-center text-sm font-medium text-brand-gold transition-colors hover:bg-brand-gold/10"
                >
                    Share for Comparison
                </button>
            @endif
        </div>
    @endif

    {{-- Round Timeline --}}
    <div class="space-y-3">
        @foreach ($rounds as $round)
            <div class="rounded-xl border border-surface-border bg-surface-card">
                {{-- Round Header --}}
                <button
                    wire:click="toggleRound('{{ $round->id }}')"
                    class="flex w-full items-center justify-between p-4 text-left"
                >
                    <div>
                        <span class="font-semibold text-text-primary">Round {{ $round->round_number }}</span>
                        <span class="ml-2 text-sm text-text-muted">{{ $round->cards_count }} cards</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span @class([
                            'rounded-full px-2 py-0.5 text-xs font-medium',
                            'bg-brand-gold/20 text-brand-gold' => $round->status === \App\Enums\RoundStatus::Generating,
                            'bg-swipe-maybe/20 text-swipe-maybe' => $round->status === \App\Enums\RoundStatus::InProgress,
                            'bg-swipe-like/20 text-swipe-like' => $round->status === \App\Enums\RoundStatus::Completed,
                        ])>
                            {{ match($round->status) {
                                \App\Enums\RoundStatus::Generating => 'Generating',
                                \App\Enums\RoundStatus::InProgress => 'In Progress',
                                \App\Enums\RoundStatus::Completed => 'Completed',
                            } }}
                        </span>
                        <svg xmlns="http://www.w3.org/2000/svg"
                             class="h-4 w-4 text-text-dim transition-transform {{ $expandedRoundId === $round->id ? 'rotate-180' : '' }}"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </button>

                {{-- Expanded Cards --}}
                @if ($expandedRoundId === $round->id && $expandedCards)
                    <div class="border-t border-surface-border px-4 pb-4 pt-2">
                        <div class="space-y-2">
                            @foreach ($expandedCards as $card)
                                <div class="flex items-start gap-2 rounded-lg bg-surface-base p-2">
                                    <span @class([
                                        'mt-0.5 h-2 w-2 shrink-0 rounded-full',
                                        'bg-swipe-super-like' => $card->status === \App\Enums\CardStatus::SuperLiked,
                                        'bg-swipe-like' => $card->status === \App\Enums\CardStatus::Liked,
                                        'bg-swipe-maybe' => $card->status === \App\Enums\CardStatus::Maybe,
                                        'bg-swipe-dislike' => $card->status === \App\Enums\CardStatus::Disliked,
                                        'bg-text-dim' => $card->status === \App\Enums\CardStatus::Pending,
                                    ])></span>
                                    <div class="flex-1">
                                        <span class="text-sm font-medium text-text-primary">{{ $card->title }}</span>
                                        <span class="text-xs text-text-muted"> — {{ $card->description }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>
