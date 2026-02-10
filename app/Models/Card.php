<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CardStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Card extends Model
{
    use HasUuids;

    protected $fillable = [
        'round_id',
        'title',
        'description',
        'sort_order',
        'status',
        'dislike_reason',
        'carried_forward',
        'source_card_id',
        'swiped_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => CardStatus::class,
            'carried_forward' => 'boolean',
            'sort_order' => 'integer',
            'swiped_at' => 'datetime',
        ];
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(Round::class);
    }

    public function sourceCard(): BelongsTo
    {
        return $this->belongsTo(Card::class, 'source_card_id');
    }

    public function derivedCards(): HasMany
    {
        return $this->hasMany(Card::class, 'source_card_id');
    }

    public function collaborativeSwipes(): HasMany
    {
        return $this->hasMany(CollaborativeSwipe::class);
    }
}
