<?php

declare(strict_types=1);

namespace App\Services\Llm;

use App\Exceptions\LlmResponseParsingException;
use Illuminate\Support\Facades\Log;

class LlmResponseParser
{
    /**
     * Parse a suggestions response from the LLM.
     *
     * @return array{suggestions: array<array{title: string, description: string}>}
     */
    public function parseSuggestions(string $raw, int $expectedCount = 10): array
    {
        $data = $this->extractJson($raw);

        // Case 4: bare array without wrapper
        if (is_array($data) && array_is_list($data)) {
            $data = ['suggestions' => $data];
        }

        if (! isset($data['suggestions']) || ! is_array($data['suggestions'])) {
            throw new LlmResponseParsingException(
                'Response does not contain a valid "suggestions" array.',
                $raw
            );
        }

        $suggestions = array_map(function (array $item) {
            return [
                'title' => $item['title'] ?? 'Untitled',
                'description' => $item['description'] ?? 'No description provided.',
            ];
        }, $data['suggestions']);

        // Case 5: fewer items — accept and log
        if (count($suggestions) < $expectedCount) {
            Log::warning('LLM returned fewer suggestions than requested', [
                'expected' => $expectedCount,
                'received' => count($suggestions),
            ]);
        }

        // Case 6: more items — truncate
        if (count($suggestions) > $expectedCount) {
            $suggestions = array_slice($suggestions, 0, $expectedCount);
        }

        return ['suggestions' => $suggestions];
    }

    /**
     * Parse a prompt enhancement response from the LLM.
     *
     * @return array{enhanced_prompt: string, questions: array<array{question: string, options: array<string>}>}
     */
    public function parseEnhancement(string $raw): array
    {
        $data = $this->extractJson($raw);

        $enhancedPrompt = $data['enhanced_prompt'] ?? null;
        if (! is_string($enhancedPrompt)) {
            throw new LlmResponseParsingException(
                'Response does not contain a valid "enhanced_prompt" string.',
                $raw
            );
        }

        $questions = [];
        if (isset($data['questions']) && is_array($data['questions'])) {
            foreach ($data['questions'] as $q) {
                if (isset($q['question'], $q['options']) && is_array($q['options'])) {
                    $questions[] = [
                        'question' => (string) $q['question'],
                        'options' => array_map('strval', $q['options']),
                    ];
                }
            }
        }

        return [
            'enhanced_prompt' => $enhancedPrompt,
            'questions' => $questions,
        ];
    }

    /**
     * Parse a preference update response from the LLM.
     *
     * @return array{updated_profile: string, changes: array<string>}
     */
    public function parsePreferenceUpdate(string $raw): array
    {
        $data = $this->extractJson($raw);

        $updatedProfile = $data['updated_profile'] ?? null;
        if (! is_string($updatedProfile)) {
            throw new LlmResponseParsingException(
                'Response does not contain a valid "updated_profile" string.',
                $raw
            );
        }

        $changes = [];
        if (isset($data['changes']) && is_array($data['changes'])) {
            $changes = array_map('strval', $data['changes']);
        }

        return [
            'updated_profile' => $updatedProfile,
            'changes' => $changes,
        ];
    }

    /**
     * Extract JSON from the raw LLM response, applying recovery strategies.
     *
     * @return array<string, mixed>
     *
     * @throws LlmResponseParsingException
     */
    private function extractJson(string $raw): array
    {
        $raw = trim($raw);

        if ($raw === '') {
            throw new LlmResponseParsingException('Empty response from LLM.', $raw);
        }

        // Strategy 1: Clean JSON — try direct parse
        $decoded = $this->tryDecode($raw);
        if ($decoded !== null) {
            return $decoded;
        }

        // Strategy 2: Markdown-wrapped — strip code fences
        if (preg_match('/```(?:json)?\s*\n?(.*?)\n?\s*```/s', $raw, $matches)) {
            $decoded = $this->tryDecode(trim($matches[1]));
            if ($decoded !== null) {
                return $decoded;
            }
        }

        // Strategy 3: Preamble text — extract first JSON object or array
        if (preg_match('/(\{[\s\S]*\})\s*$/', $raw, $matches)) {
            $decoded = $this->tryDecode(trim($matches[1]));
            if ($decoded !== null) {
                return $decoded;
            }
        }

        // Also try extracting a JSON array
        if (preg_match('/(\[[\s\S]*\])\s*$/', $raw, $matches)) {
            $decoded = $this->tryDecode(trim($matches[1]));
            if ($decoded !== null) {
                return $decoded;
            }
        }

        // Strategy 7: Completely invalid
        throw new LlmResponseParsingException(
            'Could not extract valid JSON from LLM response.',
            $raw
        );
    }

    /**
     * Attempt to decode a JSON string, returning null on failure.
     *
     * @return array<string, mixed>|null
     */
    private function tryDecode(string $json): ?array
    {
        try {
            $decoded = json_decode($json, true, 64, JSON_THROW_ON_ERROR);

            if (is_array($decoded)) {
                return $decoded;
            }

            return null;
        } catch (\JsonException) {
            return null;
        }
    }
}
