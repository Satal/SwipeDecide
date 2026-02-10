@php
    $badgeClasses = match($status) {
        \App\Enums\CardStatus::SuperLiked => 'bg-swipe-super-like/20 text-swipe-super-like',
        \App\Enums\CardStatus::Liked => 'bg-swipe-like/20 text-swipe-like',
        \App\Enums\CardStatus::Maybe => 'bg-swipe-maybe/20 text-swipe-maybe',
        \App\Enums\CardStatus::Disliked => 'bg-swipe-dislike/20 text-swipe-dislike',
        default => 'bg-surface-alt text-text-dim',
    };
    $badgeLabel = match($status) {
        \App\Enums\CardStatus::SuperLiked => 'Super Liked',
        \App\Enums\CardStatus::Liked => 'Liked',
        \App\Enums\CardStatus::Maybe => 'Maybe',
        \App\Enums\CardStatus::Disliked => 'Disliked',
        default => 'Pending',
    };
@endphp
<span class="rounded-full px-2 py-0.5 {{ $badgeClasses }}">{{ $badgeLabel }}</span>
