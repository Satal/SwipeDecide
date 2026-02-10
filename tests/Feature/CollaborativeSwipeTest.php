<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CardStatus;
use App\Enums\ExportLinkType;
use App\Enums\RoundStatus;
use App\Enums\SessionStatus;
use App\Models\Card;
use App\Models\CollaborativeParticipant;
use App\Models\CollaborativeSwipe;
use App\Models\ExportLink;
use App\Models\Round;
use App\Models\Session;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CollaborativeSwipeTest extends TestCase
{
    use RefreshDatabase;

    private function createCollabSession(): array
    {
        $session = Session::create([
            'title' => 'Test Collab',
            'initial_prompt' => 'Test prompt',
            'status' => SessionStatus::Active,
            'cards_per_round' => 3,
        ]);

        $round = Round::create([
            'session_id' => $session->id,
            'round_number' => 1,
            'status' => RoundStatus::Completed,
        ]);

        $cards = collect();
        for ($i = 1; $i <= 3; $i++) {
            $cards->push(Card::create([
                'round_id' => $round->id,
                'title' => "Card {$i}",
                'description' => "Description {$i}",
                'sort_order' => $i,
                'status' => CardStatus::Liked,
            ]));
        }

        $link = ExportLink::create([
            'session_id' => $session->id,
            'token' => 'collab-test-token',
            'type' => ExportLinkType::Collaborative,
        ]);

        return ['session' => $session, 'round' => $round, 'cards' => $cards, 'link' => $link];
    }

    public function test_collaborative_swipe_shows_name_entry(): void
    {
        $data = $this->createCollabSession();

        Livewire::test(\App\Livewire\CollaborativeSwipeView::class, ['token' => 'collab-test-token'])
            ->assertSee('Enter your name to start swiping')
            ->assertSee($data['session']->title);
    }

    public function test_collaborative_swipe_enter_name_creates_participant(): void
    {
        $data = $this->createCollabSession();

        Livewire::test(\App\Livewire\CollaborativeSwipeView::class, ['token' => 'collab-test-token'])
            ->set('displayName', 'Sam')
            ->call('enterName');

        $this->assertDatabaseHas('collaborative_participants', [
            'session_id' => $data['session']->id,
            'display_name' => 'Sam',
        ]);
    }

    public function test_collaborative_swipe_persists_to_database(): void
    {
        $data = $this->createCollabSession();

        $participant = CollaborativeParticipant::create([
            'session_id' => $data['session']->id,
            'participant_token' => 'test-participant-token',
            'display_name' => 'Sam',
        ]);

        $component = Livewire::test(\App\Livewire\CollaborativeSwipeView::class, ['token' => 'collab-test-token']);

        // Simulate that participant is already set (skip name entry)
        $component->set('participantId', $participant->id)
            ->set('needsName', false)
            ->set('displayName', 'Sam')
            ->set('totalCards', 3)
            ->set('swipedCards', 0);

        $cardId = $data['cards'][0]->id;
        $component->call('swipeCard', $cardId, 'liked');

        $this->assertDatabaseHas('collaborative_swipes', [
            'card_id' => $cardId,
            'participant_id' => $participant->id,
            'status' => CardStatus::Liked->value,
        ]);
    }

    public function test_collaborative_swipe_completes_after_all_cards(): void
    {
        $data = $this->createCollabSession();

        $participant = CollaborativeParticipant::create([
            'session_id' => $data['session']->id,
            'participant_token' => 'test-participant-token',
            'display_name' => 'Sam',
        ]);

        $component = Livewire::test(\App\Livewire\CollaborativeSwipeView::class, ['token' => 'collab-test-token'])
            ->set('participantId', $participant->id)
            ->set('needsName', false)
            ->set('displayName', 'Sam')
            ->set('totalCards', 3)
            ->set('swipedCards', 0);

        // Swipe all 3 cards
        foreach ($data['cards'] as $card) {
            $component->call('swipeCard', $card->id, 'liked');
        }

        $component->assertSet('isComplete', true);
    }

    public function test_name_validation_rejects_empty(): void
    {
        $data = $this->createCollabSession();

        Livewire::test(\App\Livewire\CollaborativeSwipeView::class, ['token' => 'collab-test-token'])
            ->set('displayName', '')
            ->call('enterName')
            ->assertHasErrors(['displayName']);
    }
}
