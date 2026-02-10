<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CardStatus;
use App\Models\Round;
use App\Models\Session;
use App\Models\UserPreference;

class PromptBuilder
{
    /**
     * Build the system and user prompts for Round 1 generation.
     *
     * @return array{system: string, user: string}
     */
    public function buildRound1Prompt(Session $session): array
    {
        $cardsPerRound = $session->cards_per_round;
        $preferenceBlock = $this->getPreferenceBlock();

        $system = <<<PROMPT
            You are a brainstorming assistant. The user will describe what they're looking for.
            Generate exactly {$cardsPerRound} distinct suggestions.

            {$preferenceBlock}

            Respond ONLY with valid JSON, no preamble or markdown:
            {
              "suggestions": [
                {
                  "title": "Brief, catchy title (max 60 characters)",
                  "description": "2-3 sentence description with specific, actionable details"
                }
              ]
            }

            Rules:
            - Make each suggestion meaningfully different from the others
            - Be specific and actionable, not generic
            - Tailor suggestions to the context and constraints the user provides
            - Do not number the suggestions
            PROMPT;

        $userPrompt = $session->enhanced_prompt ?? $session->initial_prompt;

        if ($session->context_answers) {
            $answers = collect($session->context_answers)
                ->map(fn (string $answer, string $question) => "{$question}: {$answer}")
                ->implode("\n");
            $userPrompt .= "\n\nAdditional context:\n" . $answers;
        }

        return [
            'system' => $this->dedent($system),
            'user' => $userPrompt,
        ];
    }

    /**
     * Build the system and user prompts for refinement rounds (Round 2+).
     *
     * @return array{system: string, user: string}
     */
    public function buildRefinementPrompt(Session $session, Round $previousRound, string $customRefinement = ''): array
    {
        $cardsPerRound = $session->cards_per_round;
        $preferenceBlock = $this->getPreferenceBlock();
        $cards = $previousRound->cards()->get();

        $superLiked = $cards->where('status', CardStatus::SuperLiked)
            ->map(fn ($c) => ['title' => $c->title, 'description' => $c->description])
            ->values()->toArray();

        $liked = $cards->where('status', CardStatus::Liked)
            ->map(fn ($c) => ['title' => $c->title, 'description' => $c->description])
            ->values()->toArray();

        $disliked = $cards->where('status', CardStatus::Disliked)
            ->map(fn ($c) => array_filter([
                'title' => $c->title,
                'description' => $c->description,
                'reason' => $c->dislike_reason,
            ]))
            ->values()->toArray();

        $maybe = $cards->where('status', CardStatus::Maybe)
            ->map(fn ($c) => ['title' => $c->title, 'description' => $c->description])
            ->values()->toArray();

        $superLikedJson = json_encode($superLiked, JSON_PRETTY_PRINT);
        $likedJson = json_encode($liked, JSON_PRETTY_PRINT);
        $dislikedJson = json_encode($disliked, JSON_PRETTY_PRINT);
        $maybeJson = json_encode($maybe, JSON_PRETTY_PRINT);

        $system = <<<PROMPT
            You are a brainstorming assistant refining suggestions based on user feedback.

            {$preferenceBlock}

            Respond ONLY with valid JSON, no preamble or markdown:
            {
              "suggestions": [
                {
                  "title": "Brief, catchy title (max 60 characters)",
                  "description": "2-3 sentence description with specific, actionable details"
                }
              ]
            }
            PROMPT;

        $user = <<<PROMPT
            The user is iteratively refining their preferences. Here is their feedback:

            SUPER LIKED (the user LOVED these — generate more in this exact direction):
            {$superLikedJson}

            LIKED (generate more like these):
            {$likedJson}

            DISLIKED (avoid anything similar):
            {$dislikedJson}

            UNDECIDED (generate improved alternatives to these):
            {$maybeJson}

            User's additional guidance: "{$customRefinement}"

            Generate exactly {$cardsPerRound} NEW suggestions. Do not repeat any previous suggestion.
            Learn from the patterns — especially weight the super-liked items heavily.
            PROMPT;

        return [
            'system' => $this->dedent($system),
            'user' => $this->dedent($user),
        ];
    }

    /**
     * Build the prompt for enhancing a user's initial prompt.
     *
     * @return array{system: string, user: string}
     */
    public function buildPromptEnhancementPrompt(string $userPrompt): array
    {
        $system = <<<PROMPT
            You help users write better brainstorming prompts. When given a prompt, you:
            1. Rewrite it to be more specific and likely to generate better results
            2. Suggest 2-3 quick clarifying questions with multiple-choice answers

            Respond ONLY with valid JSON:
            {
              "enhanced_prompt": "The improved prompt text",
              "questions": [
                {
                  "question": "What's your budget?",
                  "options": ["Under £25", "£25-50", "£50-100", "£100+"]
                }
              ]
            }
            PROMPT;

        $user = "The user wants to brainstorm ideas. They've written this initial prompt:\n\n\"{$userPrompt}\"";

        return [
            'system' => $this->dedent($system),
            'user' => $user,
        ];
    }

    /**
     * Build the prompt for updating the preference profile after a session.
     *
     * @return array{system: string, user: string}
     */
    public function buildPreferenceUpdatePrompt(string $currentProfile, Session $session): array
    {
        $allCards = $session->rounds()->with('cards')->get()->flatMap->cards;

        $superLiked = $allCards->where('status', CardStatus::SuperLiked)->pluck('title')->implode(', ');
        $liked = $allCards->where('status', CardStatus::Liked)->pluck('title')->implode(', ');
        $disliked = $allCards->where('status', CardStatus::Disliked)
            ->map(fn ($c) => $c->title . ($c->dislike_reason ? " (reason: {$c->dislike_reason})" : ''))
            ->implode(', ');

        $system = <<<PROMPT
            You help maintain a user preference profile based on their brainstorming session data.
            Only add patterns that seem clearly consistent. Be concise.

            Respond ONLY with valid JSON:
            {
              "updated_profile": "The full updated profile text",
              "changes": ["Added: prefers experiences over physical gifts", "Updated: budget range now £25-100"]
            }
            PROMPT;

        $user = <<<PROMPT
            Here is the user's current preference profile:
            {$currentProfile}

            Here is data from their latest completed session:
            - Prompt: "{$session->initial_prompt}"
            - Super Liked: {$superLiked}
            - Liked: {$liked}
            - Disliked (with reasons): {$disliked}

            Based on this session data, suggest updates to the preference profile.
            PROMPT;

        return [
            'system' => $this->dedent($system),
            'user' => $this->dedent($user),
        ];
    }

    private function getPreferenceBlock(): string
    {
        $preference = UserPreference::first();

        if (! $preference || ! $preference->include_in_prompts) {
            return '';
        }

        $parts = [];

        if ($preference->auto_profile) {
            $parts[] = "User Preference Profile:\n{$preference->auto_profile}";
        }

        if ($preference->manual_context) {
            $parts[] = "Additional Context:\n{$preference->manual_context}";
        }

        if (empty($parts)) {
            return '';
        }

        $profile = implode("\n\n", $parts);

        return <<<BLOCK
            {$profile}

            Use these preferences to tailor suggestions, but don't be overly constrained by them —
            the user may want something different for this specific session.
            BLOCK;
    }

    private function dedent(string $text): string
    {
        $lines = explode("\n", $text);
        $minIndent = PHP_INT_MAX;

        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $indent = strlen($line) - strlen(ltrim($line));
            $minIndent = min($minIndent, $indent);
        }

        if ($minIndent === PHP_INT_MAX) {
            return $text;
        }

        return implode("\n", array_map(
            fn (string $line) => substr($line, min($minIndent, strlen($line) - strlen(ltrim($line)))),
            $lines
        ));
    }
}
