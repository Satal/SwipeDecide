<?php

declare(strict_types=1);

namespace App\Services\Llm;

interface LlmProviderInterface
{
    /**
     * Send a chat completion request and return the raw text response.
     *
     * @param string $systemPrompt The system-level instruction
     * @param string $userPrompt The user's message content
     * @return string The raw text response from the LLM
     *
     * @throws \App\Exceptions\LlmConnectionException
     */
    public function generate(string $systemPrompt, string $userPrompt): string;

    /**
     * Test the connection to the LLM provider.
     *
     * @return bool True if connection successful
     */
    public function testConnection(): bool;

    /**
     * Get the display name of this provider.
     */
    public function getName(): string;

    /**
     * Get the model identifier being used.
     */
    public function getModel(): string;
}
