<?php

declare(strict_types=1);

namespace App\Services\Llm;

use App\Enums\LlmProviderType;
use App\Models\LlmProvider;

class LlmProviderFactory
{
    /**
     * Create a provider instance from a database model.
     */
    public function fromModel(LlmProvider $model): LlmProviderInterface
    {
        $apiKey = $model->decrypted_api_key;

        return match ($model->type) {
            LlmProviderType::Anthropic => new AnthropicProvider(
                name: $model->name,
                endpointUrl: $model->endpoint_url,
                apiKey: $apiKey,
                model: $model->model,
            ),
            default => new OpenAiCompatibleProvider(
                name: $model->name,
                endpointUrl: $model->endpoint_url,
                apiKey: $apiKey,
                model: $model->model,
            ),
        };
    }

    /**
     * Create a provider from .env defaults. Used when no database providers exist.
     */
    public function fromDefaults(): LlmProviderInterface
    {
        $type = config('swipedecide.llm.default_provider', 'openai');
        $endpoint = config('swipedecide.llm.default_endpoint');
        $apiKey = config('swipedecide.llm.default_api_key');
        $model = config('swipedecide.llm.default_model', 'gpt-4o');

        if ($type === 'anthropic') {
            return new AnthropicProvider(
                name: 'Default (Anthropic)',
                endpointUrl: $endpoint ?? 'https://api.anthropic.com/v1/messages',
                apiKey: $apiKey,
                model: $model,
            );
        }

        return new OpenAiCompatibleProvider(
            name: 'Default (OpenAI-compatible)',
            endpointUrl: $endpoint ?? 'https://api.openai.com/v1/chat/completions',
            apiKey: $apiKey,
            model: $model,
        );
    }

    /**
     * Resolve the appropriate provider: use the default database provider if one exists,
     * otherwise fall back to .env configuration.
     */
    public function resolve(?LlmProvider $provider = null): LlmProviderInterface
    {
        if ($provider) {
            return $this->fromModel($provider);
        }

        $default = LlmProvider::where('is_default', true)->first();
        if ($default) {
            return $this->fromModel($default);
        }

        return $this->fromDefaults();
    }
}
