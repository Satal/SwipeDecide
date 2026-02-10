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

class ComparisonViewTest extends TestCase
{
    use RefreshDatabase;

    private function createCollabSession(): array
    {
        $session = Session::create([
            'title' => 'Date Night Ideas',
            'initial_prompt' => 'Date night ideas',
            'status' => SessionStatus::Completed,
            'cards_per_round' => 5,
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
                'title' => "Option {$i}",
                'description' => "Description {$i}",
                'sort_order' => $i,
                'status' => CardStatus::Liked,
            ]));
        }

        $link = ExportLink::create([
            'session_id' => $session->id,
            'token' => 'test-collab-token',
            'type' => ExportLinkType::Collaborative,
        ]);

        return ['session' => $session, 'round' => $round, 'cards' => $cards, 'link' => $link];
    }

    public function test_comparison_view_shows_waiting_with_no_participants(): void
    {
        $data = $this->createCollabSession();

        Livewire::test(\App\Livewire\ComparisonView::class, ['token' => 'test-collab-token'])
            ->assertSee('Waiting for participants')
            ->assertSee('At least 2 people need to complete swiping');
    }

    public function test_comparison_view_shows_waiting_with_one_participant(): void
    {
        $data = $this->createCollabSession();

        CollaborativeParticipant::create([
            'session_id' => $data['session']->id,
            'participant_token' => 'p1-token',
            'display_name' => 'Sam',
        ]);

        Livewire::test(\App\Livewire\ComparisonView::class, ['token' => 'test-collab-token'])
            ->assertSee('Waiting for participants')
            ->assertSee('Sam');
    }

    public function test_comparison_view_shows_perfect_matches(): void
    {
        $data = $this->createCollabSession();
        $cards = $data['cards'];

        $p1 = CollaborativeParticipant::create([
            'session_id' => $data['session']->id,
            'participant_token' => 'p1-token',
            'display_name' => 'Sam',
        ]);
        $p2 = CollaborativeParticipant::create([
            'session_id' => $data['session']->id,
            'participant_token' => 'p2-token',
            'display_name' => 'Jess',
        ]);

        // Both super-like option 1
        CollaborativeSwipe::create(['card_id' => $cards[0]->id, 'participant_id' => $p1->id, 'status' => CardStatus::SuperLiked, 'swiped_at' => now()]);
        CollaborativeSwipe::create(['card_id' => $cards[0]->id, 'participant_id' => $p2->id, 'status' => CardStatus::SuperLiked, 'swiped_at' => now()]);

        // Both like option 2
        CollaborativeSwipe::create(['card_id' => $cards[1]->id, 'participant_id' => $p1->id, 'status' => CardStatus::Liked, 'swiped_at' => now()]);
        CollaborativeSwipe::create(['card_id' => $cards[1]->id, 'participant_id' => $p2->id, 'status' => CardStatus::Liked, 'swiped_at' => now()]);

        // Conflict on option 3
        CollaborativeSwipe::create(['card_id' => $cards[2]->id, 'participant_id' => $p1->id, 'status' => CardStatus::Liked, 'swiped_at' => now()]);
        CollaborativeSwipe::create(['card_id' => $cards[2]->id, 'participant_id' => $p2->id, 'status' => CardStatus::Disliked, 'swiped_at' => now()]);

        Livewire::test(\App\Livewire\ComparisonView::class, ['token' => 'test-collab-token'])
            ->assertSee('Sam')
            ->assertSee('Jess')
            ->assertSee('Perfect Matches')
            ->assertSee('Matches')
            ->assertSee('Conflicts')
            ->assertSee('Option 1')
            ->assertSee('Option 2')
            ->assertSee('Option 3');
    }

    public function test_comparison_view_strong_and_partial_matches(): void
    {
        $data = $this->createCollabSession();
        $cards = $data['cards'];

        $p1 = CollaborativeParticipant::create([
            'session_id' => $data['session']->id,
            'participant_token' => 'p1-token',
            'display_name' => 'Sam',
        ]);
        $p2 = CollaborativeParticipant::create([
            'session_id' => $data['session']->id,
            'participant_token' => 'p2-token',
            'display_name' => 'Jess',
        ]);

        // Strong match: one super-liked, one liked
        CollaborativeSwipe::create(['card_id' => $cards[0]->id, 'participant_id' => $p1->id, 'status' => CardStatus::SuperLiked, 'swiped_at' => now()]);
        CollaborativeSwipe::create(['card_id' => $cards[0]->id, 'participant_id' => $p2->id, 'status' => CardStatus::Liked, 'swiped_at' => now()]);

        // Partial match: one liked, one maybe
        CollaborativeSwipe::create(['card_id' => $cards[1]->id, 'participant_id' => $p1->id, 'status' => CardStatus::Liked, 'swiped_at' => now()]);
        CollaborativeSwipe::create(['card_id' => $cards[1]->id, 'participant_id' => $p2->id, 'status' => CardStatus::Maybe, 'swiped_at' => now()]);

        // Both disliked
        CollaborativeSwipe::create(['card_id' => $cards[2]->id, 'participant_id' => $p1->id, 'status' => CardStatus::Disliked, 'swiped_at' => now()]);
        CollaborativeSwipe::create(['card_id' => $cards[2]->id, 'participant_id' => $p2->id, 'status' => CardStatus::Disliked, 'swiped_at' => now()]);

        Livewire::test(\App\Livewire\ComparisonView::class, ['token' => 'test-collab-token'])
            ->assertSee('Strong Matches')
            ->assertSee('Almost Matches')
            ->assertSee('Show Both Disliked');
    }

    public function test_comparison_view_toggle_disliked(): void
    {
        $data = $this->createCollabSession();
        $cards = $data['cards'];

        $p1 = CollaborativeParticipant::create([
            'session_id' => $data['session']->id,
            'participant_token' => 'p1-token',
            'display_name' => 'Sam',
        ]);
        $p2 = CollaborativeParticipant::create([
            'session_id' => $data['session']->id,
            'participant_token' => 'p2-token',
            'display_name' => 'Jess',
        ]);

        // All disliked
        foreach ($cards as $card) {
            CollaborativeSwipe::create(['card_id' => $card->id, 'participant_id' => $p1->id, 'status' => CardStatus::Disliked, 'swiped_at' => now()]);
            CollaborativeSwipe::create(['card_id' => $card->id, 'participant_id' => $p2->id, 'status' => CardStatus::Disliked, 'swiped_at' => now()]);
        }

        Livewire::test(\App\Livewire\ComparisonView::class, ['token' => 'test-collab-token'])
            ->assertSee('Show Both Disliked')
            ->call('toggleDisliked')
            ->assertSee('Both Disliked')
            ->assertSee('Option 1');
    }
}
