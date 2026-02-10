<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\CardStatus;
use App\Enums\RoundStatus;
use App\Models\Card;
use App\Models\Round;
use App\Services\Llm\LlmProviderFactory;
use App\Services\Llm\LlmResponseParser;
use App\Services\PromptBuilder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateCardsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 60;

    public function __construct(
        public readonly Round $round,
        public readonly ?string $customRefinement = null,
    ) {}

    public function handle(
        LlmProviderFactory $factory,
        PromptBuilder $promptBuilder,
        LlmResponseParser $parser,
    ): void {
        $session = $this->round->session;
        $provider = $factory->resolve($session->llmProvider);

        try {
            // Build the appropriate prompt
            if ($this->round->round_number === 1) {
                $prompts = $promptBuilder->buildRound1Prompt($session);
            } else {
                $previousRound = $session->rounds()
                    ->where('round_number', $this->round->round_number - 1)
                    ->firstOrFail();

                $prompts = $promptBuilder->buildRefinementPrompt(
                    $session,
                    $previousRound,
                    $this->customRefinement ?? ''
                );
            }

            // Call the LLM
            $rawResponse = $provider->generate($prompts['system'], $prompts['user']);

            // Store raw response for debugging
            $this->round->update(['llm_raw_response' => $rawResponse]);

            // Parse the response
            $result = $parser->parseSuggestions($rawResponse, $session->cards_per_round);

            if (empty($result['suggestions'])) {
                throw new \RuntimeException('LLM returned zero suggestions.');
            }

            // Determine starting sort_order (after any carried-forward cards)
            $maxSortOrder = $this->round->cards()->max('sort_order') ?? 0;

            // Create card records
            foreach ($result['suggestions'] as $index => $suggestion) {
                Card::create([
                    'round_id' => $this->round->id,
                    'title' => $suggestion['title'],
                    'description' => $suggestion['description'],
                    'sort_order' => $maxSortOrder + $index + 1,
                    'status' => CardStatus::Pending,
                ]);
            }

            // Shuffle all cards in the round (mix carried-forward with new)
            $allCards = $this->round->cards()->get()->shuffle();
            foreach ($allCards as $order => $card) {
                $card->update(['sort_order' => $order + 1]);
            }

            // Mark round as ready for swiping
            $this->round->update(['status' => RoundStatus::InProgress]);

        } catch (\Throwable $e) {
            Log::error('GenerateCardsJob failed', [
                'round_id' => $this->round->id,
                'error' => $e->getMessage(),
            ]);

            $this->round->update([
                'status' => RoundStatus::Generating,
                'error_message' => $e->getMessage(),
            ]);
        }
    }
}
