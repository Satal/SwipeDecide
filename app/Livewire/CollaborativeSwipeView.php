<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\CardStatus;
use App\Enums\ExportLinkType;
use App\Models\CollaborativeParticipant;
use App\Models\CollaborativeSwipe;
use App\Models\ExportLink;
use Livewire\Component;

class CollaborativeSwipeView extends Component
{
    public ?string $token = null;

    public ?string $participantId = null;

    public string $displayName = '';

    public bool $needsName = true;

    public ?string $sessionTitle = null;

    public int $totalCards = 0;

    public int $swipedCards = 0;

    public bool $isComplete = false;

    public function mount(string $token): void
    {
        $this->token = $token;

        $exportLink = ExportLink::where('token', $token)
            ->where('type', ExportLinkType::Collaborative)
            ->firstOrFail();

        $this->sessionTitle = $exportLink->session->title;

        // Check if participant already exists via cookie
        $participantToken = request()->cookie('collab_participant_' . $token);
        if ($participantToken) {
            $participant = CollaborativeParticipant::where('participant_token', $participantToken)->first();
            if ($participant) {
                $this->participantId = $participant->id;
                $this->displayName = $participant->display_name;
                $this->needsName = false;
                $this->loadProgress($exportLink);
            }
        }
    }

    public function enterName(): void
    {
        $this->validate([
            'displayName' => ['required', 'string', 'min:1', 'max:100'],
        ]);

        $exportLink = ExportLink::where('token', $this->token)->firstOrFail();
        $participantToken = bin2hex(random_bytes(16));

        $participant = CollaborativeParticipant::create([
            'session_id' => $exportLink->session_id,
            'participant_token' => $participantToken,
            'display_name' => $this->displayName,
        ]);

        $this->participantId = $participant->id;
        $this->needsName = false;

        cookie()->queue('collab_participant_' . $this->token, $participantToken, 60 * 24 * 30);

        $this->loadProgress($exportLink);
    }

    public function swipeCard(string $cardId, string $status): void
    {
        if (! $this->participantId) {
            return;
        }

        CollaborativeSwipe::updateOrCreate(
            [
                'card_id' => $cardId,
                'participant_id' => $this->participantId,
            ],
            [
                'status' => CardStatus::from($status),
                'swiped_at' => now(),
            ]
        );

        $this->swipedCards++;

        if ($this->swipedCards >= $this->totalCards) {
            $this->isComplete = true;
        }
    }

    public function render(): mixed
    {
        $cards = collect();
        $currentCard = null;
        $nextCard = null;

        if (! $this->needsName && $this->token) {
            $exportLink = ExportLink::where('token', $this->token)->first();
            if ($exportLink) {
                $session = $exportLink->session;
                $round1 = $session->rounds()->where('round_number', 1)->first();
                if ($round1) {
                    $allCards = $round1->cards()->orderBy('sort_order')->get();
                    $swipedCardIds = CollaborativeSwipe::where('participant_id', $this->participantId)
                        ->pluck('card_id')
                        ->toArray();

                    $pendingCards = $allCards->reject(fn ($c) => in_array($c->id, $swipedCardIds))->values();
                    $currentCard = $pendingCards->first();
                    $nextCard = $pendingCards->get(1);
                    $cards = $allCards;
                }
            }
        }

        return view('livewire.collaborative-swipe-view', [
            'currentCard' => $currentCard,
            'nextCard' => $nextCard,
        ]);
    }

    private function loadProgress(ExportLink $exportLink): void
    {
        $session = $exportLink->session;
        $round1 = $session->rounds()->where('round_number', 1)->first();
        if ($round1) {
            $this->totalCards = $round1->cards()->count();
            $this->swipedCards = CollaborativeSwipe::where('participant_id', $this->participantId)->count();
            $this->isComplete = $this->swipedCards >= $this->totalCards;
        }
    }
}
