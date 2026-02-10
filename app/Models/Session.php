<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SessionStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Session extends Model
{
    use HasUuids;

    protected $fillable = [
        'title',
        'initial_prompt',
        'enhanced_prompt',
        'context_answers',
        'status',
        'llm_provider_id',
        'cards_per_round',
    ];

    protected function casts(): array
    {
        return [
            'context_answers' => 'array',
            'status' => SessionStatus::class,
            'cards_per_round' => 'integer',
        ];
    }

    public function rounds(): HasMany
    {
        return $this->hasMany(Round::class);
    }

    public function exportLinks(): HasMany
    {
        return $this->hasMany(ExportLink::class);
    }

    public function llmProvider(): BelongsTo
    {
        return $this->belongsTo(LlmProvider::class);
    }

    public function collaborativeParticipants(): HasMany
    {
        return $this->hasMany(CollaborativeParticipant::class);
    }

    public function latestRound(): HasMany
    {
        return $this->rounds()->latest('round_number')->limit(1);
    }
}
