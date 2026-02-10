<div>
    <div class="mb-6 text-center">
        <h1 class="font-display text-2xl font-bold text-text-primary">{{ $sessionTitle }}</h1>
        <p class="mt-1 text-sm text-text-muted">Comparison Results</p>
    </div>

    @if (!empty($waitingForMore) && $waitingForMore)
        <div class="flex min-h-[40vh] flex-col items-center justify-center text-center">
            <div class="mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-swipe-maybe/20">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-swipe-maybe" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h2 class="mb-2 font-display text-lg font-semibold text-text-primary">Waiting for participants</h2>
            <p class="text-sm text-text-muted">
                {{ $participants->count() }} participant{{ $participants->count() !== 1 ? 's' : '' }} so far.
                At least 2 people need to complete swiping before results can be compared.
            </p>

            @if ($participants->isNotEmpty())
                <div class="mt-4 space-y-1">
                    @foreach ($participants as $participant)
                        <span class="inline-block rounded-full bg-surface-alt px-3 py-1 text-xs text-text-muted">
                            {{ $participant->display_name }}
                        </span>
                    @endforeach
                </div>
            @endif
        </div>
    @elseif ($categories->isEmpty())
        <div class="flex min-h-[40vh] flex-col items-center justify-center text-center">
            <p class="text-text-muted">No comparison data available yet.</p>
        </div>
    @else
        {{-- Participants header --}}
        <div class="mb-6 flex items-center justify-center gap-4">
            <span class="rounded-full bg-surface-alt px-4 py-1.5 text-sm font-medium text-text-primary">{{ $p1->display_name }}</span>
            <span class="text-text-dim">vs</span>
            <span class="rounded-full bg-surface-alt px-4 py-1.5 text-sm font-medium text-text-primary">{{ $p2->display_name }}</span>
        </div>

        {{-- Category sections --}}
        @foreach ($categories as $category)
            @php
                $isCollapsible = $category['collapsible'] ?? false;
                $isDislikedSection = $category['label'] === 'Both Disliked';
            @endphp

            @if ($isDislikedSection && !$showDisliked)
                <button
                    wire:click="toggleDisliked"
                    class="mt-4 w-full rounded-xl border border-surface-border-light py-2.5 text-center text-sm text-text-muted transition-colors hover:text-text-primary"
                >
                    Show Both Disliked ({{ $category['items']->count() }})
                </button>
            @else
                <div class="mb-6">
                    <div class="mb-3 flex items-center gap-2">
                        <span class="text-{{ $category['colour'] }}">{!! $category['emoji'] !!}</span>
                        <h2 class="text-sm font-semibold uppercase tracking-wider text-text-muted">
                            {{ $category['label'] }} ({{ $category['items']->count() }})
                        </h2>
                        @if ($isDislikedSection)
                            <button wire:click="toggleDisliked" class="ml-auto text-xs text-text-dim hover:text-text-muted">Hide</button>
                        @endif
                    </div>

                    <div class="space-y-2">
                        @foreach ($category['items'] as $item)
                            <div class="rounded-xl border border-surface-border bg-surface-card p-4">
                                <h3 class="font-semibold text-text-primary">{{ $item->card->title }}</h3>
                                <p class="mt-1 text-sm text-text-muted">{{ $item->card->description }}</p>
                                <div class="mt-2 flex items-center gap-3 text-xs">
                                    <span class="flex items-center gap-1">
                                        <span class="font-medium text-text-primary">{{ $p1->display_name }}:</span>
                                        @include('livewire.partials.swipe-status-badge', ['status' => $item->status1])
                                    </span>
                                    <span class="flex items-center gap-1">
                                        <span class="font-medium text-text-primary">{{ $p2->display_name }}:</span>
                                        @include('livewire.partials.swipe-status-badge', ['status' => $item->status2])
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    @endif
</div>
