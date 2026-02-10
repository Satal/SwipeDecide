<?php

declare(strict_types=1);

namespace App\Services\Llm;

use App\Exceptions\LlmConnectionException;
use Illuminate\Support\Facades\Http;

class AnthropicProvider implements LlmProviderInterface
{
    public function __construct(
        private readonly string $name,
        private readonly string $endpointUrl,
        private readonly ?string $apiKey,
        private readonly string $model,
    ) {}

    public function generate(string $systemPrompt, string $userPrompt): string
    {
        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'x-api-key' => $this->apiKey ?? '',
                'anthropic-version' => '2023-06-01',
            ])
                ->timeout(30)
                ->post($this->endpointUrl, [
                    'model' => $this->model,
                    'max_tokens' => 4096,
                    'system' => $systemPrompt,
                    'messages' => [
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                ]);

            if ($response->failed()) {
                throw new LlmConnectionException(
                    "Anthropic API returned HTTP {$response->status()}: {$response->body()}"
                );
            }

            $data = $response->json();

            return $data['content'][0]['text'] ?? '';
        } catch (LlmConnectionException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new LlmConnectionException(
                "Failed to connect to Anthropic provider '{$this->name}': {$e->getMessage()}"
            );
        }
    }

    public function testConnection(): bool
    {
        try {
            $response = $this->generate(
                'You are a test assistant.',
                'Reply with exactly: OK'
            );

            return str_contains(strtolower($response), 'ok');
        } catch (\Throwable) {
            return false;
        }
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getModel(): string
    {
        return $this->model;
    }
}
