<div class="group relative rounded-xl border border-surface-border bg-surface-card p-4 transition-colors hover:border-surface-border-light">
    <a href="{{ route('session.detail', $session) }}" class="block" wire:navigate>
        <div class="mb-2 flex items-start justify-between">
            <h3 class="font-semibold leading-tight text-text-primary">
                {{ $session->title ?? 'Untitled Session' }}
            </h3>
            <span @class([
                'ml-2 shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium',
                'bg-brand-gold/20 text-brand-gold' => $session->status === \App\Enums\SessionStatus::Active,
                'bg-swipe-like/20 text-swipe-like' => $session->status === \App\Enums\SessionStatus::Completed,
            ])>
                {{ $session->status === \App\Enums\SessionStatus::Active ? 'In Progress' : 'Completed' }}
            </span>
        </div>

        <div class="flex items-center gap-3 text-xs text-text-muted">
            <span>{{ \App\Livewire\Dashboard::formatDate($session->created_at) }}</span>
            <span class="text-text-dim">&middot;</span>
            <span>{{ $session->rounds_count }} {{ str('round')->plural($session->rounds_count) }}</span>

            @php
                $likedCount = $this->getLikedCountForSession($session);
            @endphp
            @if ($likedCount > 0)
                <span class="text-text-dim">&middot;</span>
                <span class="text-swipe-like">{{ $likedCount }} liked</span>
            @endif
        </div>
    </a>

    {{-- Delete Button --}}
    <button
        wire:click="confirmDelete('{{ $session->id }}')"
        class="absolute right-3 top-3 hidden rounded-lg p-1.5 text-text-dim transition-colors hover:bg-swipe-dislike/20 hover:text-swipe-dislike group-hover:block"
        title="Delete session"
    >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
        </svg>
    </button>
</div>
