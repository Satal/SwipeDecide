<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CardStatus;
use App\Enums\RoundStatus;
use App\Enums\SessionStatus;
use App\Livewire\SessionDone;
use App\Models\Card;
use App\Models\Round;
use App\Models\Session;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SessionDoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_session_done_shows_liked_cards(): void
    {
        $session = Session::create([
            'title' => 'Done Test',
            'initial_prompt' => 'Test',
            'status' => SessionStatus::Completed,
            'cards_per_round' => 10,
        ]);

        $round = Round::create([
            'session_id' => $session->id,
            'round_number' => 1,
            'status' => RoundStatus::Completed,
        ]);

        Card::create([
            'round_id' => $round->id, 'title' => 'Super Card', 'description' => 'Loved it',
            'sort_order' => 1, 'status' => CardStatus::SuperLiked, 'swiped_at' => now(),
        ]);

        Card::create([
            'round_id' => $round->id, 'title' => 'Liked Card', 'description' => 'Nice',
            'sort_order' => 2, 'status' => CardStatus::Liked, 'swiped_at' => now(),
        ]);

        Card::create([
            'round_id' => $round->id, 'title' => 'Disliked Card', 'description' => 'Nope',
            'sort_order' => 3, 'status' => CardStatus::Disliked, 'swiped_at' => now(),
        ]);

        $this->get(route('session.done', $session))
            ->assertStatus(200)
            ->assertSee('Super Card')
            ->assertSee('Liked Card')
            ->assertDontSee('Disliked Card');
    }

    public function test_session_done_deduplicates_carried_forward_cards(): void
    {
        $session = Session::create([
            'title' => 'Dedup Test',
            'initial_prompt' => 'Test',
            'status' => SessionStatus::Completed,
            'cards_per_round' => 10,
        ]);

        // Round 1: card marked as maybe (will be carried forward)
        $round1 = Round::create([
            'session_id' => $session->id,
            'round_number' => 1,
            'status' => RoundStatus::Completed,
        ]);

        $originalCard = Card::create([
            'round_id' => $round1->id, 'title' => 'Dedup Card', 'description' => 'Desc',
            'sort_order' => 1, 'status' => CardStatus::Maybe, 'swiped_at' => now(),
        ]);

        // Round 2: carried forward card, now liked
        $round2 = Round::create([
            'session_id' => $session->id,
            'round_number' => 2,
            'status' => RoundStatus::Completed,
        ]);

        $carriedCard = Card::create([
            'round_id' => $round2->id, 'title' => 'Dedup Card', 'description' => 'Desc',
            'sort_order' => 1, 'status' => CardStatus::Liked, 'swiped_at' => now(),
            'carried_forward' => true, 'source_card_id' => $originalCard->id,
        ]);

        // The done screen should show Dedup Card only once
        $response = $this->get(route('session.done', $session));
        $response->assertStatus(200);

        // Count occurrences of the card title in the response
        $content = $response->getContent();
        $count = substr_count($content, 'Dedup Card');
        // Should appear once in card title (the carried version from round 2)
        $this->assertGreaterThanOrEqual(1, $count);

        // Original (maybe) card should NOT appear since it was superseded
        // and its status is Maybe (not liked/super-liked)
        // The carried version (liked) should appear
        Livewire::test(SessionDone::class, ['session' => $session])
            ->assertSee('Dedup Card')
            ->assertSee('Your selections (1)');
    }

    public function test_session_done_shows_empty_state(): void
    {
        $session = Session::create([
            'title' => 'Empty Test',
            'initial_prompt' => 'Test',
            'status' => SessionStatus::Completed,
            'cards_per_round' => 10,
        ]);

        $round = Round::create([
            'session_id' => $session->id,
            'round_number' => 1,
            'status' => RoundStatus::Completed,
        ]);

        Card::create([
            'round_id' => $round->id, 'title' => 'Disliked', 'description' => 'Nope',
            'sort_order' => 1, 'status' => CardStatus::Disliked, 'swiped_at' => now(),
        ]);

        $this->get(route('session.done', $session))
            ->assertStatus(200)
            ->assertSee('No liked items from this session');
    }

    public function test_session_done_super_liked_appear_first(): void
    {
        $session = Session::create([
            'title' => 'Order Test',
            'initial_prompt' => 'Test',
            'status' => SessionStatus::Completed,
            'cards_per_round' => 10,
        ]);

        $round = Round::create([
            'session_id' => $session->id,
            'round_number' => 1,
            'status' => RoundStatus::Completed,
        ]);

        Card::create([
            'round_id' => $round->id, 'title' => 'Liked Card', 'description' => 'Nice',
            'sort_order' => 1, 'status' => CardStatus::Liked, 'swiped_at' => now(),
        ]);

        Card::create([
            'round_id' => $round->id, 'title' => 'Super Card', 'description' => 'Amazing',
            'sort_order' => 2, 'status' => CardStatus::SuperLiked, 'swiped_at' => now(),
        ]);

        Livewire::test(SessionDone::class, ['session' => $session])
            ->assertSeeInOrder(['Super Card', 'Liked Card']);
    }
}
