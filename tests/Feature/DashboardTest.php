<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CardStatus;
use App\Enums\RoundStatus;
use App\Enums\SessionStatus;
use App\Livewire\Dashboard;
use App\Models\Card;
use App\Models\Round;
use App\Models\Session;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_loads_with_empty_state(): void
    {
        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('No sessions yet')
            ->assertSee('Create Your First Session');
    }

    public function test_dashboard_shows_active_sessions(): void
    {
        $session = Session::create([
            'title' => 'Gift Ideas for Mum',
            'initial_prompt' => 'Birthday gift ideas for my mum',
            'status' => SessionStatus::Active,
            'cards_per_round' => 10,
        ]);

        Round::create([
            'session_id' => $session->id,
            'round_number' => 1,
            'status' => RoundStatus::InProgress,
        ]);

        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Gift Ideas for Mum')
            ->assertSee('In Progress')
            ->assertDontSee('No sessions yet');
    }

    public function test_dashboard_shows_completed_sessions(): void
    {
        Session::create([
            'title' => 'Dinner Plans',
            'initial_prompt' => 'Dinner ideas',
            'status' => SessionStatus::Completed,
            'cards_per_round' => 10,
        ]);

        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Dinner Plans')
            ->assertSee('Completed');
    }

    public function test_dashboard_can_delete_session(): void
    {
        $session = Session::create([
            'title' => 'To Delete',
            'initial_prompt' => 'Test prompt',
            'status' => SessionStatus::Active,
            'cards_per_round' => 10,
        ]);

        Livewire::test(Dashboard::class)
            ->assertSee('To Delete')
            ->call('confirmDelete', $session->id)
            ->assertSee('Delete Session?')
            ->call('deleteSession', $session->id)
            ->assertDontSee('To Delete');

        $this->assertDatabaseMissing('sessions', ['id' => $session->id]);
    }

    public function test_dashboard_delete_cascades_to_rounds_and_cards(): void
    {
        $session = Session::create([
            'title' => 'Cascade Test',
            'initial_prompt' => 'Test',
            'status' => SessionStatus::Active,
            'cards_per_round' => 10,
        ]);

        $round = Round::create([
            'session_id' => $session->id,
            'round_number' => 1,
            'status' => RoundStatus::InProgress,
        ]);

        $card = Card::create([
            'round_id' => $round->id,
            'title' => 'Test Card',
            'description' => 'Description',
            'sort_order' => 1,
            'status' => CardStatus::Pending,
        ]);

        Livewire::test(Dashboard::class)
            ->call('deleteSession', $session->id);

        $this->assertDatabaseMissing('sessions', ['id' => $session->id]);
        $this->assertDatabaseMissing('rounds', ['id' => $round->id]);
        $this->assertDatabaseMissing('cards', ['id' => $card->id]);
    }

    public function test_dashboard_groups_sessions_correctly(): void
    {
        Session::create([
            'title' => 'Active One',
            'initial_prompt' => 'Prompt',
            'status' => SessionStatus::Active,
            'cards_per_round' => 10,
        ]);

        Session::create([
            'title' => 'Done One',
            'initial_prompt' => 'Prompt',
            'status' => SessionStatus::Completed,
            'cards_per_round' => 10,
        ]);

        Livewire::test(Dashboard::class)
            ->assertSeeInOrder(['In Progress', 'Active One', 'Completed', 'Done One']);
    }

    public function test_format_date_shows_today(): void
    {
        $this->assertSame('Today', Dashboard::formatDate(now()));
    }

    public function test_format_date_shows_yesterday(): void
    {
        $this->assertSame('Yesterday', Dashboard::formatDate(now()->subDay()));
    }

    public function test_format_date_shows_day_name_within_week(): void
    {
        $date = now()->subDays(3);
        $this->assertSame($date->format('l'), Dashboard::formatDate($date));
    }
}
