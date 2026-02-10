<div>
    {{-- Header --}}
    <div class="mb-6 text-center">
        <div class="mb-4 flex h-16 w-16 mx-auto items-center justify-center rounded-full bg-swipe-like/20">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-swipe-like" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
        </div>
        <h1 class="font-display text-2xl font-bold text-text-primary">Session Complete</h1>
        <p class="mt-1 text-sm text-text-muted">{{ $session->title }}</p>
    </div>

    @if ($finalCards->isEmpty())
        <div class="mb-8 text-center">
            <p class="text-text-muted">No liked items from this session.</p>
        </div>
    @else
        {{-- Results List --}}
        <div class="mb-6">
            <h2 class="mb-3 text-xs font-semibold uppercase tracking-wider text-text-muted">
                Your selections ({{ $finalCards->count() }})
            </h2>
            <div class="space-y-3">
                @foreach ($finalCards as $index => $card)
                    <div class="rounded-xl border border-surface-border bg-surface-card p-4">
                        <div class="flex items-start gap-3">
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full {{ $card->status === \App\Enums\CardStatus::SuperLiked ? 'bg-swipe-super-like/20 text-swipe-super-like' : 'bg-swipe-like/20 text-swipe-like' }} text-xs font-bold">
                                {{ $index + 1 }}
                            </span>
                            <div class="flex-1">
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
        </div>

        {{-- Copy to Clipboard --}}
        <div class="mb-4" x-data="{ copied: false }">
            <button
                x-on:click="
                    navigator.clipboard.writeText(@js($clipboardText)).then(() => {
                        copied = true;
                        setTimeout(() => copied = false, 2000);
                    })
                "
                class="w-full rounded-xl border border-surface-border-light py-3 text-center text-sm font-medium text-text-primary transition-colors hover:border-brand-gold hover:text-brand-gold"
            >
                <span x-show="!copied">Copy to Clipboard</span>
                <span x-show="copied" x-cloak class="text-swipe-like">Copied!</span>
            </button>
        </div>
    @endif

    {{-- Export Buttons --}}
    @if ($finalCards->isNotEmpty())
        <div class="mb-4 grid grid-cols-2 gap-3">
            <a
                href="{{ route('session.export.pdf', $session) }}"
                class="rounded-xl border border-surface-border-light py-2.5 text-center text-sm font-medium text-text-muted transition-colors hover:border-brand-gold hover:text-brand-gold"
            >
                Download PDF
            </a>
            @if ($shareUrl)
                <div x-data="{ copied: false }" class="relative">
                    <button
                        x-on:click="navigator.clipboard.writeText(@js($shareUrl)).then(() => { copied = true; setTimeout(() => copied = false, 2000); })"
                        class="w-full rounded-xl border border-swipe-like/50 py-2.5 text-center text-sm font-medium text-swipe-like transition-colors hover:bg-swipe-like/10"
                    >
                        <span x-show="!copied">Copy Share Link</span>
                        <span x-show="copied" x-cloak>Copied!</span>
                    </button>
                </div>
            @else
                <button
                    wire:click="createShareLink"
                    class="rounded-xl border border-surface-border-light py-2.5 text-center text-sm font-medium text-text-muted transition-colors hover:border-brand-gold hover:text-brand-gold"
                >
                    Create Share Link
                </button>
            @endif
        </div>
    @endif

    {{-- Preference Profile Update --}}
    @if (!$preferenceDismissed && !$preferenceAccepted)
        @if ($preferenceLoading)
            <div class="mb-4 rounded-xl border border-brand-gold/30 bg-surface-alt p-4" wire:poll.3s="checkPreferenceStatus">
                <div class="flex items-center gap-3">
                    <svg class="h-5 w-5 animate-spin text-brand-gold" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <div>
                        <p class="text-sm font-medium text-text-primary">Updating preference profile...</p>
                        <p class="text-xs text-text-muted">Analysing your swipe patterns</p>
                    </div>
                </div>
            </div>
        @elseif ($proposedProfile)
            <div class="mb-4 rounded-xl border border-brand-gold/30 bg-surface-alt p-4">
                <h3 class="mb-2 text-sm font-semibold text-text-primary">Preference Profile Update</h3>
                @if ($proposedChanges)
                    <ul class="mb-3 space-y-1">
                        @foreach ($proposedChanges as $change)
                            <li class="text-xs text-text-muted">&bull; {{ $change }}</li>
                        @endforeach
                    </ul>
                @endif
                <div class="flex gap-2">
                    <button
                        wire:click="acceptPreferenceUpdate"
                        class="flex-1 rounded-lg bg-brand-gold py-2 text-sm font-semibold text-surface-base transition-colors hover:bg-brand-gold-dark"
                    >
                        Accept
                    </button>
                    <button
                        wire:click="dismissPreferenceUpdate"
                        class="flex-1 rounded-lg border border-surface-border-light py-2 text-sm text-text-muted transition-colors hover:text-text-primary"
                    >
                        Dismiss
                    </button>
                </div>
            </div>
        @endif
    @elseif ($preferenceAccepted)
        <div class="mb-4 rounded-xl border border-swipe-like/30 bg-swipe-like/5 p-3 text-center text-sm text-swipe-like">
            Preference profile updated
        </div>
    @endif

    {{-- Navigation --}}
    <div class="space-y-3">
        <a
            href="{{ route('dashboard') }}"
            class="block w-full rounded-xl bg-brand-gold py-3.5 text-center font-semibold text-surface-base transition-colors hover:bg-brand-gold-dark"
            wire:navigate
        >
            Dashboard
        </a>
        <a
            href="{{ route('session.new') }}"
            class="block w-full rounded-xl border border-surface-border-light py-3.5 text-center font-semibold text-text-primary transition-colors hover:border-brand-gold hover:text-brand-gold"
            wire:navigate
        >
            New Session
        </a>
    </div>
</div>
