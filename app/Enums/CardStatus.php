<?php

declare(strict_types=1);

namespace App\Enums;

enum CardStatus: string
{
    case Pending = 'pending';
    case Liked = 'liked';
    case Disliked = 'disliked';
    case Maybe = 'maybe';
    case SuperLiked = 'super_liked';
}
