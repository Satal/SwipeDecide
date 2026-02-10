<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RoundStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Round extends Model
{
    use HasUuids;

    protected $fillable = [
        'session_id',
        'round_number',
        'refinement_prompt',
        'llm_raw_response',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'status' => RoundStatus::class,
            'round_number' => 'integer',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(Session::class);
    }

    public function cards(): HasMany
    {
        return $this->hasMany(Card::class)->orderBy('sort_order');
    }
}
