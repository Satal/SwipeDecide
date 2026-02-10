<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LlmProviderType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class LlmProvider extends Model
{
    use HasUuids;

    protected $fillable = [
        'name',
        'type',
        'endpoint_url',
        'api_key',
        'model',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'type' => LlmProviderType::class,
            'is_default' => 'boolean',
        ];
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(Session::class);
    }

    public function setApiKeyAttribute(?string $value): void
    {
        $this->attributes['api_key'] = $value ? Crypt::encryptString($value) : null;
    }

    public function getDecryptedApiKeyAttribute(): ?string
    {
        return $this->api_key ? Crypt::decryptString($this->api_key) : null;
    }

    public static function boot(): void
    {
        parent::boot();

        static::saving(function (LlmProvider $provider) {
            if ($provider->is_default) {
                static::where('id', '!=', $provider->id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }
        });
    }
}
