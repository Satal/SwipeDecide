<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Exceptions\LlmResponseParsingException;
use App\Services\Llm\LlmResponseParser;
use Tests\TestCase;

class LlmResponseParserTest extends TestCase
{
    private LlmResponseParser $parser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->parser = new LlmResponseParser();
    }

    // ── Suggestions Schema ──────────────────────────────────────────

    public function test_parse_clean_json(): void
    {
        $raw = '{"suggestions": [{"title": "Gift A", "description": "A nice gift"}]}';

        $result = $this->parser->parseSuggestions($raw, 1);

        $this->assertCount(1, $result['suggestions']);
        $this->assertSame('Gift A', $result['suggestions'][0]['title']);
    }

    public function test_parse_markdown_wrapped(): void
    {
        $raw = "```json\n{\"suggestions\": [{\"title\": \"Gift A\", \"description\": \"Desc\"}]}\n```";

        $result = $this->parser->parseSuggestions($raw, 1);

        $this->assertCount(1, $result['suggestions']);
    }

    public function test_parse_preamble_text(): void
    {
        $raw = "Here are my suggestions:\n{\"suggestions\": [{\"title\": \"Gift A\", \"description\": \"Desc\"}]}";

        $result = $this->parser->parseSuggestions($raw, 1);

        $this->assertCount(1, $result['suggestions']);
    }

    public function test_parse_bare_array(): void
    {
        $raw = '[{"title": "Gift A", "description": "Desc"}, {"title": "Gift B", "description": "Desc B"}]';

        $result = $this->parser->parseSuggestions($raw, 2);

        $this->assertCount(2, $result['suggestions']);
    }

    public function test_parse_fewer_items_than_requested(): void
    {
        $raw = '{"suggestions": [{"title": "Gift A", "description": "Desc"}]}';

        $result = $this->parser->parseSuggestions($raw, 10);

        $this->assertCount(1, $result['suggestions']);
    }

    public function test_parse_more_items_truncates(): void
    {
        $suggestions = [];
        for ($i = 0; $i < 15; $i++) {
            $suggestions[] = ['title' => "Gift {$i}", 'description' => "Desc {$i}"];
        }
        $raw = json_encode(['suggestions' => $suggestions]);

        $result = $this->parser->parseSuggestions($raw, 10);

        $this->assertCount(10, $result['suggestions']);
    }

    public function test_parse_completely_invalid_throws(): void
    {
        $this->expectException(LlmResponseParsingException::class);

        $this->parser->parseSuggestions('This is not JSON at all!', 10);
    }

    public function test_parse_empty_response_throws(): void
    {
        $this->expectException(LlmResponseParsingException::class);

        $this->parser->parseSuggestions('', 10);
    }

    public function test_parse_missing_fields_uses_placeholders(): void
    {
        $raw = '{"suggestions": [{"title": "Gift A"}, {"description": "Only desc"}]}';

        $result = $this->parser->parseSuggestions($raw, 2);

        $this->assertSame('Gift A', $result['suggestions'][0]['title']);
        $this->assertSame('No description provided.', $result['suggestions'][0]['description']);
        $this->assertSame('Untitled', $result['suggestions'][1]['title']);
        $this->assertSame('Only desc', $result['suggestions'][1]['description']);
    }

    // ── Enhancement Schema ──────────────────────────────────────────

    public function test_parse_enhancement(): void
    {
        $raw = json_encode([
            'enhanced_prompt' => 'Better prompt text',
            'questions' => [
                ['question' => 'Budget?', 'options' => ['£0-25', '£25-50']],
            ],
        ]);

        $result = $this->parser->parseEnhancement($raw);

        $this->assertSame('Better prompt text', $result['enhanced_prompt']);
        $this->assertCount(1, $result['questions']);
        $this->assertSame('Budget?', $result['questions'][0]['question']);
    }

    public function test_parse_enhancement_markdown_wrapped(): void
    {
        $json = json_encode([
            'enhanced_prompt' => 'Better prompt',
            'questions' => [],
        ]);
        $raw = "```json\n{$json}\n```";

        $result = $this->parser->parseEnhancement($raw);

        $this->assertSame('Better prompt', $result['enhanced_prompt']);
    }

    // ── Preference Update Schema ────────────────────────────────────

    public function test_parse_preference_update(): void
    {
        $raw = json_encode([
            'updated_profile' => 'Prefers experiences over things',
            'changes' => ['Added: prefers experiences'],
        ]);

        $result = $this->parser->parsePreferenceUpdate($raw);

        $this->assertSame('Prefers experiences over things', $result['updated_profile']);
        $this->assertCount(1, $result['changes']);
    }
}
