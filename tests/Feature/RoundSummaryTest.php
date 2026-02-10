<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CardStatus;
use App\Enums\RoundStatus;
use App\Enums\SessionStatus;
use App\Jobs\GenerateCardsJob;
use App\Livewire\RoundSummary;
use App\Models\Card;
use App\Models\Round;
use App\Models\Session;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class RoundSummaryTest extends TestCase
{
    use RefreshDatabase;

    private function createCompletedRound(): array
    {
        $session = Session::create([
            'title' => 'Test Session',
            'initial_prompt' => 'Test prompt',
            'status' => SessionStatus::Active,
            'cards_per_round' => 10,
        ]);

        $round = Round::create([
            'session_id' => $session->id,
            'round_number' => 1,
            'status' => RoundStatus::Completed,
        ]);

        $superLiked = Card::create([
            'round_id' => $round->id, 'title' => 'Super Card', 'description' => 'Desc',
            'sort_order' => 1, 'status' => CardStatus::SuperLiked, 'swiped_at' => now(),
        ]);

        $liked = Card::create([
            'round_id' => $round->id, 'title' => 'Liked Card', 'description' => 'Desc',
            'sort_order' => 2, 'status' => CardStatus::Liked, 'swiped_at' => now(),
        ]);

        $maybe = Card::create([
            'round_id' => $round->id, 'title' => 'Maybe Card', 'description' => 'Desc',
            'sort_order' => 3, 'status' => CardStatus::Maybe, 'swiped_at' => now(),
        ]);

        $disliked = Card::create([
            'round_id' => $round->id, 'title' => 'Disliked Card', 'description' => 'Desc',
            'sort_order' => 4, 'status' => CardStatus::Disliked, 'swiped_at' => now(),
            'dislike_reason' => 'Too expensive',
        ]);

        return [$session, $round, compact('superLiked', 'liked', 'maybe', 'disliked')];
    }

    public function test_round_summary_shows_card_groupings(): void
    {
        [$session, $round] = $this->createCompletedRound();

        $this->get(route('session.summary', [$session, $round]))
            ->assertStatus(200)
            ->assertSee('Super Card')
            ->assertSee('Liked Card')
            ->assertSee('Maybe Card')
            ->assertSee('Disliked Card')
            ->assertSee('Too expensive');
    }

    public function test_round_summary_shows_count_summary(): void
    {
        [$session, $round] = $this->createCompletedRound();

        Livewire::test(RoundSummary::class, ['session' => $session, 'round' => $round])
            ->assertSee('Loved')
            ->assertSee('Liked')
            ->assertSee('Maybe')
            ->assertSee('Passed');
    }

    public function test_refine_creates_new_round_with_carried_forward(): void
    {
        Queue::fake();
        [$session, $round, $cards] = $this->createCompletedRound();

        Livewire::test(RoundSummary::class, ['session' => $session, 'round' => $round])
            ->call('refineAndNextRound');

        // New round should exist
        $this->assertDatabaseHas('rounds', [
            'session_id' => $session->id,
            'round_number' => 2,
            'status' => RoundStatus::Generating->value,
        ]);

        // Maybe card should be carried forward
        $newRound = Round::where('round_number', 2)->first();
        $carriedCard = $newRound->cards()->where('carried_forward', true)->first();
        $this->assertNotNull($carriedCard);
        $this->assertEquals('Maybe Card', $carriedCard->title);
        $this->assertEquals($cards['maybe']->id, $carriedCard->source_card_id);
        $this->assertEquals(CardStatus::Pending, $carriedCard->status);
    }

    public function test_refine_dispatches_generate_cards_job(): void
    {
        Queue::fake();
        [$session, $round] = $this->createCompletedRound();

        Livewire::test(RoundSummary::class, ['session' => $session, 'round' => $round])
            ->call('refineAndNextRound');

        Queue::assertPushed(GenerateCardsJob::class);
    }

    public function test_finish_session_marks_completed(): void
    {
        [$session, $round, $cards] = $this->createCompletedRound();

        Livewire::test(RoundSummary::class, ['session' => $session, 'round' => $round])
            ->call('finishSession');

        $session->refresh();
        $this->assertEquals(SessionStatus::Completed, $session->status);
    }

    public function test_finish_session_converts_maybe_to_liked(): void
    {
        [$session, $round, $cards] = $this->createCompletedRound();

        Livewire::test(RoundSummary::class, ['session' => $session, 'round' => $round])
            ->call('finishSession');

        $cards['maybe']->refresh();
        $this->assertEquals(CardStatus::Liked, $cards['maybe']->status);
    }

    public function test_finish_session_redirects_to_done(): void
    {
        [$session, $round] = $this->createCompletedRound();

        Livewire::test(RoundSummary::class, ['session' => $session, 'round' => $round])
            ->call('finishSession')
            ->assertRedirect(route('session.done', $session));
    }

    public function test_seen_count_for_carried_forward_cards(): void
    {
        $session = Session::create([
            'title' => 'Multi-round',
            'initial_prompt' => 'Test',
            'status' => SessionStatus::Active,
            'cards_per_round' => 5,
        ]);

        $round1 = Round::create([
            'session_id' => $session->id,
            'round_number' => 1,
            'status' => RoundStatus::Completed,
        ]);

        $originalCard = Card::create([
            'round_id' => $round1->id, 'title' => 'Original',
            'description' => 'Desc', 'sort_order' => 1,
            'status' => CardStatus::Maybe, 'swiped_at' => now(),
        ]);

        $round2 = Round::create([
            'session_id' => $session->id,
            'round_number' => 2,
            'status' => RoundStatus::Completed,
        ]);

        $carriedOnce = Card::create([
            'round_id' => $round2->id, 'title' => 'Original',
            'description' => 'Desc', 'sort_order' => 1,
            'status' => CardStatus::Maybe, 'swiped_at' => now(),
            'carried_forward' => true, 'source_card_id' => $originalCard->id,
        ]);

        $round3 = Round::create([
            'session_id' => $session->id,
            'round_number' => 3,
            'status' => RoundStatus::Completed,
        ]);

        $carriedTwice = Card::create([
            'round_id' => $round3->id, 'title' => 'Original',
            'description' => 'Desc', 'sort_order' => 1,
            'status' => CardStatus::Liked, 'swiped_at' => now(),
            'carried_forward' => true, 'source_card_id' => $carriedOnce->id,
        ]);

        $this->assertEquals(1, RoundSummary::getSeenCount($originalCard));
        $this->assertEquals(2, RoundSummary::getSeenCount($carriedOnce));
        $this->assertEquals(3, RoundSummary::getSeenCount($carriedTwice));
    }
}
