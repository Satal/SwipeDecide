<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\CardStatus;
use App\Enums\RoundStatus;
use App\Enums\SessionStatus;
use App\Jobs\GenerateCardsJob;
use App\Models\Round;
use App\Models\Session;
use Livewire\Component;

class SwipeView extends Component
{
    public Session $session;

    public ?string $currentRoundId = null;

    public string $roundStatus = '';

    public ?string $errorMessage = null;

    public int $totalCards = 0;

    public int $swipedCards = 0;

    public ?string $lastSwipedCardId = null;

    public function mount(Session $session): void
    {
        $this->session = $session;

        // If session is completed and all rounds done, redirect to detail
        if ($session->status === SessionStatus::Completed) {
            $this->redirect(route('session.detail', $session), navigate: true);

            return;
        }

        $this->loadCurrentRound();
    }

    public function loadCurrentRound(): void
    {
        $round = $this->session->rounds()
            ->whereIn('status', [RoundStatus::Generating, RoundStatus::InProgress])
            ->latest('round_number')
            ->first();

        if (! $round) {
            // All rounds completed, redirect to session detail
            $this->redirect(route('session.detail', $this->session), navigate: true);

            return;
        }

        $this->currentRoundId = $round->id;
        $this->roundStatus = $round->status->value;
        $this->errorMessage = $round->error_message;

        if ($round->status === RoundStatus::InProgress) {
            $this->totalCards = $round->cards()->count();
            $this->swipedCards = $round->cards()
                ->where('status', '!=', CardStatus::Pending)
                ->count();
        }
    }

    /**
     * Called by wire:poll when round is generating.
     */
    public function checkGenerationStatus(): void
    {
        if (! $this->currentRoundId) {
            return;
        }

        $round = Round::find($this->currentRoundId);
        if (! $round) {
            return;
        }

        $this->roundStatus = $round->status->value;
        $this->errorMessage = $round->error_message;

        if ($round->status === RoundStatus::InProgress) {
            $this->totalCards = $round->cards()->count();
            $this->swipedCards = $round->cards()
                ->where('status', '!=', CardStatus::Pending)
                ->count();
        }
    }

    /**
     * Retry a failed generation.
     */
    public function retryGeneration(): void
    {
        if (! $this->currentRoundId) {
            return;
        }

        $round = Round::find($this->currentRoundId);
        if (! $round) {
            return;
        }

        $round->update([
            'status' => RoundStatus::Generating,
            'error_message' => null,
        ]);

        $this->roundStatus = RoundStatus::Generating->value;
        $this->errorMessage = null;

        GenerateCardsJob::dispatch($round);
    }

    /**
     * Persist a swipe decision. This is the critical persistence point.
     */
    public function swipeCard(string $cardId, string $status): void
    {
        $round = Round::find($this->currentRoundId);
        if (! $round) {
            return;
        }

        $card = $round->cards()->where('id', $cardId)->first();
        if (! $card) {
            return;
        }

        $cardStatus = CardStatus::from($status);

        $card->update([
            'status' => $cardStatus,
            'swiped_at' => now(),
        ]);

        $this->lastSwipedCardId = $cardId;
        $this->swipedCards = $round->cards()
            ->where('status', '!=', CardStatus::Pending)
            ->count();

        // Check if all cards have been swiped
        if ($this->swipedCards >= $this->totalCards) {
            $round->update(['status' => RoundStatus::Completed]);
            $this->redirect(route('session.summary', [$this->session, $round]), navigate: true);
        }
    }

    /**
     * Undo the last swipe.
     */
    public function undoLastSwipe(): void
    {
        if (! $this->lastSwipedCardId || ! $this->currentRoundId) {
            return;
        }

        $round = Round::find($this->currentRoundId);
        if (! $round) {
            return;
        }

        $card = $round->cards()->where('id', $this->lastSwipedCardId)->first();
        if (! $card) {
            return;
        }

        $card->update([
            'status' => CardStatus::Pending,
            'swiped_at' => null,
            'dislike_reason' => null,
        ]);

        $this->lastSwipedCardId = null;
        $this->swipedCards = $round->cards()
            ->where('status', '!=', CardStatus::Pending)
            ->count();
    }

    /**
     * Save a dislike reason for a card.
     */
    public function saveDislikeReason(string $cardId, string $reason): void
    {
        $round = Round::find($this->currentRoundId);
        if (! $round) {
            return;
        }

        $card = $round->cards()->where('id', $cardId)->first();
        if (! $card) {
            return;
        }

        $card->update(['dislike_reason' => $reason]);
    }

    public function render(): mixed
    {
        $cards = [];
        $currentCard = null;
        $nextCard = null;
        $roundNumber = 1;

        if ($this->currentRoundId) {
            $round = Round::find($this->currentRoundId);
            if ($round) {
                $roundNumber = $round->round_number;
                $allCards = $round->cards()->orderBy('sort_order')->get();

                // Find the current pending card and the next one
                $pendingCards = $allCards->where('status', CardStatus::Pending)->values();
                $currentCard = $pendingCards->first();
                $nextCard = $pendingCards->get(1);

                $cards = $allCards;
            }
        }

        return view('livewire.swipe-view', [
            'cards' => $cards,
            'currentCard' => $currentCard,
            'nextCard' => $nextCard,
            'roundNumber' => $roundNumber,
            'isGenerating' => $this->roundStatus === RoundStatus::Generating->value,
            'hasError' => $this->errorMessage !== null && $this->roundStatus === RoundStatus::Generating->value,
            'dislikeReasons' => config('swipedecide.dislike_reasons', []),
            'enableDislikeReasons' => config('swipedecide.enable_dislike_reasons', true),
        ]);
    }
}
