<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UserPreference extends Model
{
    use HasUuids;

    protected $fillable = [
        'auto_profile',
        'manual_context',
        'include_in_prompts',
    ];

    protected function casts(): array
    {
        return [
            'include_in_prompts' => 'boolean',
        ];
    }

    /**
     * Get the singleton preference record, creating it if it does not exist.
     */
    public static function singleton(): self
    {
        return static::firstOrCreate([], [
            'include_in_prompts' => true,
        ]);
    }
}
