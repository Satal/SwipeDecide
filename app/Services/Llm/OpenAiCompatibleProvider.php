<?php

declare(strict_types=1);

namespace App\Services\Llm;

use App\Exceptions\LlmConnectionException;
use Illuminate\Support\Facades\Http;

class OpenAiCompatibleProvider implements LlmProviderInterface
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
            $headers = ['Content-Type' => 'application/json'];
            if ($this->apiKey) {
                $headers['Authorization'] = 'Bearer ' . $this->apiKey;
            }

            $payload = [
                'model' => $this->model,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt],
                ],
                'temperature' => 0.8,
            ];

            // Request JSON output format when supported by the provider
            if (str_contains($systemPrompt, 'JSON')) {
                $payload['response_format'] = ['type' => 'json_object'];
            }

            $response = Http::withHeaders($headers)
                ->timeout(30)
                ->post($this->endpointUrl, $payload);

            if ($response->failed()) {
                throw new LlmConnectionException(
                    "LLM API returned HTTP {$response->status()}: {$response->body()}"
                );
            }

            $data = $response->json();

            return $data['choices'][0]['message']['content'] ?? '';
        } catch (LlmConnectionException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new LlmConnectionException(
                "Failed to connect to LLM provider '{$this->name}': {$e->getMessage()}"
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
