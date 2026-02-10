<div>
    {{-- Header --}}
    <div class="mb-8 flex items-center justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold text-brand-gold">SwipeDecide</h1>
            <p class="text-sm text-text-muted">Swipe your way to a decision</p>
        </div>
        <a
            href="{{ route('session.new') }}"
            class="rounded-xl bg-brand-gold px-5 py-2.5 text-sm font-semibold text-surface-base transition-colors hover:bg-brand-gold-dark"
            wire:navigate
        >
            + New Session
        </a>
    </div>

    @if ($activeSessions->isEmpty() && $completedSessions->isEmpty())
        {{-- Empty State --}}
        <div class="mt-20 flex flex-col items-center text-center">
            <div class="mb-6 flex h-20 w-20 items-center justify-center rounded-2xl bg-surface-alt">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-brand-gold" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5.002 5.002 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                </svg>
            </div>
            <h2 class="mb-2 font-display text-xl font-semibold">No sessions yet</h2>
            <p class="mb-8 max-w-xs text-text-muted">
                Start your first brainstorming session and let AI generate ideas for you to swipe through.
            </p>
            <a
                href="{{ route('session.new') }}"
                class="rounded-xl bg-brand-gold px-6 py-3 text-sm font-semibold text-surface-base transition-colors hover:bg-brand-gold-dark"
                wire:navigate
            >
                Create Your First Session
            </a>
        </div>
    @else
        {{-- In Progress Sessions --}}
        @if ($activeSessions->isNotEmpty())
            <div class="mb-6">
                <h2 class="mb-3 text-xs font-semibold uppercase tracking-wider text-text-muted">
                    In Progress ({{ $activeSessions->count() }})
                </h2>
                <div class="space-y-3">
                    @foreach ($activeSessions as $session)
                        @include('livewire.partials.session-card', ['session' => $session])
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Completed Sessions --}}
        @if ($completedSessions->isNotEmpty())
            <div class="mb-6">
                <h2 class="mb-3 text-xs font-semibold uppercase tracking-wider text-text-muted">
                    Completed ({{ $completedSessions->count() }})
                </h2>
                <div class="space-y-3">
                    @foreach ($completedSessions as $session)
                        @include('livewire.partials.session-card', ['session' => $session])
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Load More --}}
        @if ($hasMore)
            <div class="mt-4 text-center">
                <button
                    wire:click="loadMore"
                    wire:loading.attr="disabled"
                    class="rounded-lg border border-surface-border-light px-6 py-2 text-sm text-text-muted transition-colors hover:border-brand-gold hover:text-brand-gold"
                >
                    <span wire:loading.remove wire:target="loadMore">Load More</span>
                    <span wire:loading wire:target="loadMore">Loading...</span>
                </button>
            </div>
        @endif
    @endif

    {{-- Delete Confirmation Modal --}}
    @if ($deletingSessionId)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 px-4"
            x-data
            x-on:keydown.escape.window="$wire.cancelDelete()"
        >
            <div class="w-full max-w-sm rounded-2xl bg-surface-alt p-6 shadow-xl">
                <h3 class="mb-2 font-display text-lg font-semibold">Delete Session?</h3>
                <p class="mb-6 text-sm text-text-muted">
                    This will permanently delete the session and all its rounds, cards, and export links. This cannot be undone.
                </p>
                <div class="flex gap-3">
                    <button
                        wire:click="cancelDelete"
                        class="flex-1 rounded-xl border border-surface-border-light px-4 py-2.5 text-sm font-medium text-text-primary transition-colors hover:bg-surface-card"
                    >
                        Cancel
                    </button>
                    <button
                        wire:click="deleteSession('{{ $deletingSessionId }}')"
                        class="flex-1 rounded-xl bg-swipe-dislike px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-red-600"
                    >
                        Delete
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
