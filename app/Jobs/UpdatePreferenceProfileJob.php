<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Session;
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

class UpdatePreferenceProfileJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 60;

    public function __construct(
        public readonly string $jobKey,
        public readonly Session $session,
        public readonly string $currentProfile,
    ) {}

    public function handle(
        LlmProviderFactory $factory,
        PromptBuilder $promptBuilder,
        LlmResponseParser $parser,
    ): void {
        try {
            $provider = $factory->resolve();
            $prompts = $promptBuilder->buildPreferenceUpdatePrompt($this->currentProfile, $this->session);
            $rawResponse = $provider->generate($prompts['system'], $prompts['user']);
            $result = $parser->parsePreferenceUpdate($rawResponse);

            Cache::put($this->jobKey, [
                'status' => 'complete',
                'updated_profile' => $result['updated_profile'],
                'changes' => $result['changes'],
            ], now()->addMinutes(30));
        } catch (\Throwable $e) {
            Log::error('UpdatePreferenceProfileJob failed', [
                'job_key' => $this->jobKey,
                'error' => $e->getMessage(),
            ]);

            Cache::put($this->jobKey, [
                'status' => 'failed',
                'error' => $e->getMessage(),
            ], now()->addMinutes(30));
        }
    }
}
