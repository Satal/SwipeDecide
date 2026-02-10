<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CollaborativeParticipant extends Model
{
    use HasUuids;

    protected $fillable = [
        'session_id',
        'participant_token',
        'display_name',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(Session::class);
    }

    public function collaborativeSwipes(): HasMany
    {
        return $this->hasMany(CollaborativeSwipe::class, 'participant_id');
    }
}
