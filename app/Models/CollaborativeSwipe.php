<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CardStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollaborativeSwipe extends Model
{
    use HasUuids;

    protected $fillable = [
        'card_id',
        'participant_id',
        'status',
        'dislike_reason',
        'swiped_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => CardStatus::class,
            'swiped_at' => 'datetime',
        ];
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(CollaborativeParticipant::class, 'participant_id');
    }
}
