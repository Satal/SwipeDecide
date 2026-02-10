<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CardStatus;
use App\Enums\RoundStatus;
use App\Enums\SessionStatus;
use App\Jobs\GenerateCardsJob;
use App\Livewire\SessionDetail;
use App\Models\Card;
use App\Models\Round;
use App\Models\Session;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class SessionDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_session_detail_shows_session_info(): void
    {
        $session = Session::create([
            'title' => 'My Test Session',
            'initial_prompt' => 'Gift ideas for mum',
            'status' => SessionStatus::Active,
            'cards_per_round' => 10,
        ]);

        Round::create([
            'session_id' => $session->id,
            'round_number' => 1,
            'status' => RoundStatus::Completed,
        ]);

        $this->get(route('session.detail', $session))
            ->assertStatus(200)
            ->assertSee('My Test Session')
            ->assertSee('Gift ideas for mum')
            ->assertSee('Round 1');
    }

    public function test_editable_title(): void
    {
        $session = Session::create([
            'title' => 'Old Title',
            'initial_prompt' => 'Test',
            'status' => SessionStatus::Active,
            'cards_per_round' => 10,
        ]);

        Livewire::test(SessionDetail::class, ['session' => $session])
            ->call('startEditTitle')
            ->assertSet('editingTitle', true)
            ->set('editableTitle', 'New Title')
            ->call('saveTitle');

        $session->refresh();
        $this->assertEquals('New Title', $session->title);
    }

    public function test_continue_swiping_redirects(): void
    {
        $session = Session::create([
            'title' => 'Test',
            'initial_prompt' => 'Test',
            'status' => SessionStatus::Active,
            'cards_per_round' => 10,
        ]);

        Round::create([
            'session_id' => $session->id,
            'round_number' => 1,
            'status' => RoundStatus::InProgress,
        ]);

        Livewire::test(SessionDetail::class, ['session' => $session])
            ->assertSee('Continue Swiping')
            ->call('continueSwiping')
            ->assertRedirect(route('session.swipe', $session));
    }

    public function test_run_another_round_from_completed_session(): void
    {
        Queue::fake();

        $session = Session::create([
            'title' => 'Test',
            'initial_prompt' => 'Test',
            'status' => SessionStatus::Completed,
            'cards_per_round' => 10,
        ]);

        Round::create([
            'session_id' => $session->id,
            'round_number' => 1,
            'status' => RoundStatus::Completed,
        ]);

        Livewire::test(SessionDetail::class, ['session' => $session])
            ->call('runAnotherRound');

        $session->refresh();
        $this->assertEquals(SessionStatus::Active, $session->status);

        $this->assertDatabaseHas('rounds', [
            'session_id' => $session->id,
            'round_number' => 2,
            'status' => RoundStatus::Generating->value,
        ]);

        Queue::assertPushed(GenerateCardsJob::class);
    }

    public function test_expand_round_shows_cards(): void
    {
        $session = Session::create([
            'title' => 'Test',
            'initial_prompt' => 'Test',
            'status' => SessionStatus::Active,
            'cards_per_round' => 10,
        ]);

        $round = Round::create([
            'session_id' => $session->id,
            'round_number' => 1,
            'status' => RoundStatus::Completed,
        ]);

        Card::create([
            'round_id' => $round->id, 'title' => 'Visible Card', 'description' => 'Desc',
            'sort_order' => 1, 'status' => CardStatus::Liked, 'swiped_at' => now(),
        ]);

        Livewire::test(SessionDetail::class, ['session' => $session])
            ->call('toggleRound', $round->id)
            ->assertSee('Visible Card');
    }
}
