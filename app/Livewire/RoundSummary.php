<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\CardStatus;
use App\Enums\RoundStatus;
use App\Enums\SessionStatus;
use App\Jobs\GenerateCardsJob;
use App\Models\Card;
use App\Models\Round;
use App\Models\Session;
use Livewire\Component;

class RoundSummary extends Component
{
    public Session $session;

    public Round $round;

    public string $refinementPrompt = '';

    public function mount(Session $session, Round $round): void
    {
        $this->session = $session;
        $this->round = $round;
        $this->refinementPrompt = 'Based on my feedback, generate new suggestions that are more aligned with what I liked.';
    }

    /**
     * Start a new refinement round.
     */
    public function refineAndNextRound(): void
    {
        $newRound = Round::create([
            'session_id' => $this->session->id,
            'round_number' => $this->round->round_number + 1,
            'refinement_prompt' => $this->refinementPrompt,
            'status' => RoundStatus::Generating,
        ]);

        // Carry forward maybe cards
        $maybeCards = $this->round->cards()
            ->where('status', CardStatus::Maybe)
            ->get();

        foreach ($maybeCards as $maybeCard) {
            Card::create([
                'round_id' => $newRound->id,
                'title' => $maybeCard->title,
                'description' => $maybeCard->description,
                'sort_order' => 0,
                'status' => CardStatus::Pending,
                'carried_forward' => true,
                'source_card_id' => $maybeCard->id,
            ]);
        }

        GenerateCardsJob::dispatch($newRound, $this->refinementPrompt);

        $this->redirect(route('session.swipe', $this->session), navigate: true);
    }

    /**
     * Mark session as done.
     */
    public function finishSession(): void
    {
        // Remaining maybes treated as liked
        $this->round->cards()
            ->where('status', CardStatus::Maybe)
            ->update([
                'status' => CardStatus::Liked,
                'swiped_at' => now(),
            ]);

        $this->session->update(['status' => SessionStatus::Completed]);

        $this->redirect(route('session.done', $this->session), navigate: true);
    }

    public function render(): mixed
    {
        $cards = $this->round->cards()->get();

        $superLiked = $cards->where('status', CardStatus::SuperLiked)->values();
        $liked = $cards->where('status', CardStatus::Liked)->values();
        $maybe = $cards->where('status', CardStatus::Maybe)->values();
        $disliked = $cards->where('status', CardStatus::Disliked)->values();

        return view('livewire.round-summary', [
            'superLiked' => $superLiked,
            'liked' => $liked,
            'maybe' => $maybe,
            'disliked' => $disliked,
        ]);
    }

    /**
     * Calculate how many times a card has been seen (by following the source_card_id chain).
     */
    public static function getSeenCount(Card $card): int
    {
        $count = 1;
        $ancestor = $card;

        while ($ancestor->source_card_id) {
            $count++;
            $ancestor = $ancestor->sourceCard;
            if (! $ancestor) {
                break;
            }
        }

        return $count;
    }
}
