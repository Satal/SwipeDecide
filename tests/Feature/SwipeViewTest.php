<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CardStatus;
use App\Enums\RoundStatus;
use App\Enums\SessionStatus;
use App\Livewire\SwipeView;
use App\Models\Card;
use App\Models\Round;
use App\Models\Session;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SwipeViewTest extends TestCase
{
    use RefreshDatabase;

    private function createSessionWithCards(int $cardCount = 5): array
    {
        $session = Session::create([
            'title' => 'Test Session',
            'initial_prompt' => 'Test prompt for ideas',
            'status' => SessionStatus::Active,
            'cards_per_round' => $cardCount,
        ]);

        $round = Round::create([
            'session_id' => $session->id,
            'round_number' => 1,
            'status' => RoundStatus::InProgress,
        ]);

        $cards = [];
        for ($i = 1; $i <= $cardCount; $i++) {
            $cards[] = Card::create([
                'round_id' => $round->id,
                'title' => "Card {$i}",
                'description' => "Description for card {$i}",
                'sort_order' => $i,
                'status' => CardStatus::Pending,
            ]);
        }

        return [$session, $round, $cards];
    }

    public function test_swipe_view_loads_with_generating_state(): void
    {
        $session = Session::create([
            'title' => 'Test',
            'initial_prompt' => 'Test prompt',
            'status' => SessionStatus::Active,
            'cards_per_round' => 10,
        ]);

        Round::create([
            'session_id' => $session->id,
            'round_number' => 1,
            'status' => RoundStatus::Generating,
        ]);

        $this->get(route('session.swipe', $session))
            ->assertStatus(200)
            ->assertSee('Generating ideas...');
    }

    public function test_swipe_view_shows_cards(): void
    {
        [$session, $round, $cards] = $this->createSessionWithCards(3);

        $this->get(route('session.swipe', $session))
            ->assertStatus(200)
            ->assertSee('Card 1')
            ->assertSee('1 of 3');
    }

    public function test_swipe_card_persists_to_database(): void
    {
        [$session, $round, $cards] = $this->createSessionWithCards(3);

        Livewire::test(SwipeView::class, ['session' => $session])
            ->call('swipeCard', $cards[0]->id, 'liked');

        $this->assertDatabaseHas('cards', [
            'id' => $cards[0]->id,
            'status' => CardStatus::Liked->value,
        ]);

        $cards[0]->refresh();
        $this->assertNotNull($cards[0]->swiped_at);
    }

    public function test_swipe_all_cards_completes_round(): void
    {
        [$session, $round, $cards] = $this->createSessionWithCards(3);

        $component = Livewire::test(SwipeView::class, ['session' => $session]);

        $component->call('swipeCard', $cards[0]->id, 'liked');
        $component->call('swipeCard', $cards[1]->id, 'disliked');
        $component->call('swipeCard', $cards[2]->id, 'maybe');

        $round->refresh();
        $this->assertEquals(RoundStatus::Completed, $round->status);
    }

    /**
     * CRITICAL TEST: Swipe 3 cards, simulate page refresh, verify resume at card 4.
     */
    public function test_page_refresh_resumes_at_correct_card(): void
    {
        [$session, $round, $cards] = $this->createSessionWithCards(5);

        // Swipe first 3 cards
        $component = Livewire::test(SwipeView::class, ['session' => $session]);
        $component->call('swipeCard', $cards[0]->id, 'liked');
        $component->call('swipeCard', $cards[1]->id, 'disliked');
        $component->call('swipeCard', $cards[2]->id, 'maybe');

        // Simulate page refresh by re-mounting the component
        $freshComponent = Livewire::test(SwipeView::class, ['session' => $session]);

        // Should show card 4 (the next pending card)
        $freshComponent->assertSee('Card 4')
            ->assertSee('4 of 5');  // swipedCards(3) + 1 of totalCards(5)
    }

    public function test_undo_last_swipe(): void
    {
        [$session, $round, $cards] = $this->createSessionWithCards(3);

        $component = Livewire::test(SwipeView::class, ['session' => $session])
            ->call('swipeCard', $cards[0]->id, 'liked')
            ->call('undoLastSwipe');

        $cards[0]->refresh();
        $this->assertEquals(CardStatus::Pending, $cards[0]->status);
        $this->assertNull($cards[0]->swiped_at);
    }

    public function test_undo_only_works_once(): void
    {
        [$session, $round, $cards] = $this->createSessionWithCards(3);

        $component = Livewire::test(SwipeView::class, ['session' => $session])
            ->call('swipeCard', $cards[0]->id, 'liked')
            ->call('swipeCard', $cards[1]->id, 'disliked')
            ->call('undoLastSwipe');

        // Card 2 should be undone
        $cards[1]->refresh();
        $this->assertEquals(CardStatus::Pending, $cards[1]->status);

        // Card 1 should still be liked
        $cards[0]->refresh();
        $this->assertEquals(CardStatus::Liked, $cards[0]->status);

        // Second undo should do nothing (lastSwipedCardId is now null)
        $component->call('undoLastSwipe');
        $cards[0]->refresh();
        $this->assertEquals(CardStatus::Liked, $cards[0]->status);
    }

    public function test_save_dislike_reason(): void
    {
        [$session, $round, $cards] = $this->createSessionWithCards(3);

        Livewire::test(SwipeView::class, ['session' => $session])
            ->call('swipeCard', $cards[0]->id, 'disliked')
            ->call('saveDislikeReason', $cards[0]->id, 'Too expensive');

        $this->assertDatabaseHas('cards', [
            'id' => $cards[0]->id,
            'dislike_reason' => 'Too expensive',
        ]);
    }

    public function test_error_state_shows_retry_button(): void
    {
        $session = Session::create([
            'title' => 'Test',
            'initial_prompt' => 'Test prompt',
            'status' => SessionStatus::Active,
            'cards_per_round' => 10,
        ]);

        Round::create([
            'session_id' => $session->id,
            'round_number' => 1,
            'status' => RoundStatus::Generating,
            'error_message' => 'Connection failed',
        ]);

        $this->get(route('session.swipe', $session))
            ->assertStatus(200)
            ->assertSee('Something went wrong')
            ->assertSee('Retry');
    }

    public function test_completed_session_redirects_to_detail(): void
    {
        $session = Session::create([
            'title' => 'Completed',
            'initial_prompt' => 'Test prompt',
            'status' => SessionStatus::Completed,
            'cards_per_round' => 10,
        ]);

        Livewire::test(SwipeView::class, ['session' => $session])
            ->assertRedirect(route('session.detail', $session));
    }

    public function test_progress_bar_updates_after_swipe(): void
    {
        [$session, $round, $cards] = $this->createSessionWithCards(5);

        Livewire::test(SwipeView::class, ['session' => $session])
            ->assertSet('swipedCards', 0)
            ->assertSet('totalCards', 5)
            ->call('swipeCard', $cards[0]->id, 'liked')
            ->assertSet('swipedCards', 1)
            ->call('swipeCard', $cards[1]->id, 'liked')
            ->assertSet('swipedCards', 2);
    }
}
