<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Llm\LlmProviderFactory;
use App\Services\Llm\LlmResponseParser;
use App\Services\PromptBuilder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class EnhancePromptJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 60;

    public function __construct(
        public readonly string $jobKey,
        public readonly string $userPrompt,
    ) {}

    public function handle(
        LlmProviderFactory $factory,
        PromptBuilder $promptBuilder,
        LlmResponseParser $parser,
    ): void {
        try {
            $provider = $factory->resolve();
            $prompts = $promptBuilder->buildPromptEnhancementPrompt($this->userPrompt);

            $rawResponse = $provider->generate($prompts['system'], $prompts['user']);
            $result = $parser->parseEnhancement($rawResponse);

            Cache::put($this->jobKey, [
                'status' => 'complete',
                'enhanced_prompt' => $result['enhanced_prompt'],
                'questions' => $result['questions'],
            ], now()->addMinutes(30));
        } catch (\Throwable $e) {
            Log::error('EnhancePromptJob failed', [
                'job_key' => $this->jobKey,
                'error' => $e->getMessage(),
            ]);

            Cache::put($this->jobKey, [
                'status' => 'failed',
                'error' => 'Could not enhance the prompt. You can proceed with your original prompt.',
            ], now()->addMinutes(30));
        }
    }
}
