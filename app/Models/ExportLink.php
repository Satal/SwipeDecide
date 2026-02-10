<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ExportLinkType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExportLink extends Model
{
    use HasUuids;

    protected $fillable = [
        'session_id',
        'token',
        'type',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => ExportLinkType::class,
            'expires_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(Session::class);
    }
}
