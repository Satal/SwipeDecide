<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\CardStatus;
use App\Enums\ExportLinkType;
use App\Enums\RoundStatus;
use App\Enums\SessionStatus;
use App\Jobs\GenerateCardsJob;
use App\Models\ExportLink;
use App\Models\Round;
use App\Models\Session;
use Illuminate\Support\Str;
use Livewire\Component;

class SessionDetail extends Component
{
    public Session $session;

    public bool $editingTitle = false;

    public string $editableTitle = '';

    public ?string $expandedRoundId = null;

    public ?string $collabUrl = null;

    public function mount(Session $session): void
    {
        $this->session = $session;
        $this->editableTitle = $session->title ?? '';

        // Check for existing collaborative link
        $existingLink = $session->exportLinks()
            ->where('type', ExportLinkType::Collaborative)
            ->first();
        if ($existingLink) {
            $this->collabUrl = route('collab.swipe', $existingLink->token);
        }
    }

    public function startEditTitle(): void
    {
        $this->editingTitle = true;
    }

    public function saveTitle(): void
    {
        $this->editingTitle = false;
        $this->session->update(['title' => $this->editableTitle]);
        $this->session->refresh();
    }

    public function cancelEditTitle(): void
    {
        $this->editingTitle = false;
        $this->editableTitle = $this->session->title ?? '';
    }

    public function toggleRound(string $roundId): void
    {
        $this->expandedRoundId = $this->expandedRoundId === $roundId ? null : $roundId;
    }

    public function continueSwiping(): void
    {
        $this->redirect(route('session.swipe', $this->session), navigate: true);
    }

    public function createCollaborativeLink(): void
    {
        $link = ExportLink::create([
            'session_id' => $this->session->id,
            'token' => Str::random(32),
            'type' => ExportLinkType::Collaborative,
        ]);

        $this->collabUrl = route('collab.swipe', $link->token);
    }

    public function runAnotherRound(): void
    {
        // Reopen session if completed
        if ($this->session->status === SessionStatus::Completed) {
            $this->session->update(['status' => SessionStatus::Active]);
        }

        $lastRound = $this->session->rounds()->latest('round_number')->first();
        $nextRoundNumber = $lastRound ? $lastRound->round_number + 1 : 1;

        $newRound = Round::create([
            'session_id' => $this->session->id,
            'round_number' => $nextRoundNumber,
            'status' => RoundStatus::Generating,
        ]);

        // Carry forward maybes from last completed round
        if ($lastRound && $lastRound->status === RoundStatus::Completed) {
            $maybeCards = $lastRound->cards()
                ->where('status', CardStatus::Maybe)
                ->get();

            foreach ($maybeCards as $card) {
                \App\Models\Card::create([
                    'round_id' => $newRound->id,
                    'title' => $card->title,
                    'description' => $card->description,
                    'sort_order' => 0,
                    'status' => CardStatus::Pending,
                    'carried_forward' => true,
                    'source_card_id' => $card->id,
                ]);
            }
        }

        GenerateCardsJob::dispatch($newRound);

        $this->redirect(route('session.swipe', $this->session), navigate: true);
    }

    public function render(): mixed
    {
        $rounds = $this->session->rounds()
            ->withCount('cards')
            ->orderBy('round_number')
            ->get();

        $latestRound = $rounds->last();

        $expandedCards = null;
        if ($this->expandedRoundId) {
            $expandedCards = Round::find($this->expandedRoundId)
                ?->cards()
                ->orderBy('sort_order')
                ->get();
        }

        return view('livewire.session-detail', [
            'rounds' => $rounds,
            'latestRound' => $latestRound,
            'expandedCards' => $expandedCards,
        ]);
    }
}
