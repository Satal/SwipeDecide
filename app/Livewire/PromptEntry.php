<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\RoundStatus;
use App\Enums\SessionStatus;
use App\Jobs\EnhancePromptJob;
use App\Jobs\GenerateCardsJob;
use App\Models\Session;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Livewire\Component;

class PromptEntry extends Component
{
    public string $prompt = '';

    // Enhancement state
    public bool $enhancing = false;

    public ?string $enhanceJobKey = null;

    public ?string $enhancedPrompt = null;

    public array $contextQuestions = [];

    public array $contextAnswers = [];

    public bool $showEnhancement = false;

    public bool $enhanceFailed = false;

    public function useTemplate(string $templatePrompt): void
    {
        $this->prompt = $templatePrompt;
        $this->resetEnhancement();
    }

    public function enhancePrompt(): void
    {
        $this->validate([
            'prompt' => ['required', 'string', 'min:10'],
        ], [
            'prompt.min' => 'Please write at least 10 characters to give the AI enough context.',
        ]);

        $this->enhanceJobKey = 'enhance:' . Str::uuid()->toString();
        $this->enhancing = true;
        $this->enhanceFailed = false;

        Cache::put($this->enhanceJobKey, ['status' => 'processing'], now()->addMinutes(30));

        EnhancePromptJob::dispatch($this->enhanceJobKey, $this->prompt);
    }

    public function checkEnhancement(): void
    {
        if (! $this->enhanceJobKey) {
            return;
        }

        $result = Cache::get($this->enhanceJobKey);
        if (! $result) {
            return;
        }

        if ($result['status'] === 'complete') {
            $this->enhancing = false;
            $this->enhancedPrompt = $result['enhanced_prompt'];
            $this->contextQuestions = $result['questions'] ?? [];
            $this->showEnhancement = true;
        } elseif ($result['status'] === 'failed') {
            $this->enhancing = false;
            $this->enhanceFailed = true;
        }
    }

    public function useEnhanced(): void
    {
        if ($this->enhancedPrompt) {
            $this->prompt = $this->enhancedPrompt;
        }
        $this->showEnhancement = false;
    }

    public function keepOriginal(): void
    {
        $this->showEnhancement = false;
    }

    public function answerQuestion(int $questionIndex, string $answer): void
    {
        if (isset($this->contextQuestions[$questionIndex])) {
            $question = $this->contextQuestions[$questionIndex]['question'];
            $this->contextAnswers[$question] = $answer;
        }
    }

    public function startSession(): void
    {
        $this->validate([
            'prompt' => ['required', 'string', 'min:10'],
        ], [
            'prompt.min' => 'Please write at least 10 characters to give the AI enough context.',
        ]);

        $title = $this->generateTitle($this->prompt);

        $sessionData = [
            'title' => $title,
            'initial_prompt' => $this->prompt,
            'status' => SessionStatus::Active,
            'cards_per_round' => config('swipedecide.cards_per_round', 10),
        ];

        // Save enhanced prompt if it was used
        if ($this->enhancedPrompt && $this->enhancedPrompt !== $this->prompt) {
            $sessionData['enhanced_prompt'] = $this->enhancedPrompt;
        }

        // Save context answers if any
        if (! empty($this->contextAnswers)) {
            $sessionData['context_answers'] = $this->contextAnswers;
        }

        $session = Session::create($sessionData);

        $round = $session->rounds()->create([
            'round_number' => 1,
            'status' => RoundStatus::Generating,
        ]);

        GenerateCardsJob::dispatch($round);

        $this->redirect(route('session.swipe', $session), navigate: true);
    }

    public function render(): mixed
    {
        return view('livewire.prompt-entry', [
            'templates' => config('swipedecide.prompt_templates', []),
            'enableEnhancement' => config('swipedecide.enable_prompt_enhancement', true),
        ]);
    }

    private function resetEnhancement(): void
    {
        $this->enhancing = false;
        $this->enhancedPrompt = null;
        $this->contextQuestions = [];
        $this->contextAnswers = [];
        $this->showEnhancement = false;
        $this->enhanceFailed = false;
    }

    private function generateTitle(string $prompt): string
    {
        $maxLength = 50;

        if (mb_strlen($prompt) <= $maxLength) {
            return $prompt;
        }

        $truncated = mb_substr($prompt, 0, $maxLength);
        $lastSpace = mb_strrpos($truncated, ' ');

        if ($lastSpace !== false && $lastSpace > 20) {
            $truncated = mb_substr($truncated, 0, $lastSpace);
        }

        return $truncated . '…';
    }
}
