<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ExportLinkType;
use App\Enums\RoundStatus;
use App\Enums\SessionStatus;
use App\Models\ExportLink;
use App\Models\Round;
use App\Models\Session;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SessionDetailCollabTest extends TestCase
{
    use RefreshDatabase;

    public function test_share_for_comparison_button_visible_when_round_1_complete(): void
    {
        $session = Session::create([
            'title' => 'Test Session',
            'initial_prompt' => 'Test prompt',
            'status' => SessionStatus::Completed,
            'cards_per_round' => 5,
        ]);

        Round::create([
            'session_id' => $session->id,
            'round_number' => 1,
            'status' => RoundStatus::Completed,
        ]);

        Livewire::test(\App\Livewire\SessionDetail::class, ['session' => $session])
            ->assertSee('Share for Comparison');
    }

    public function test_share_for_comparison_button_hidden_when_round_1_not_complete(): void
    {
        $session = Session::create([
            'title' => 'Test Session',
            'initial_prompt' => 'Test prompt',
            'status' => SessionStatus::Active,
            'cards_per_round' => 5,
        ]);

        Round::create([
            'session_id' => $session->id,
            'round_number' => 1,
            'status' => RoundStatus::InProgress,
        ]);

        Livewire::test(\App\Livewire\SessionDetail::class, ['session' => $session])
            ->assertDontSee('Share for Comparison');
    }

    public function test_create_collaborative_link(): void
    {
        $session = Session::create([
            'title' => 'Test Session',
            'initial_prompt' => 'Test prompt',
            'status' => SessionStatus::Completed,
            'cards_per_round' => 5,
        ]);

        Round::create([
            'session_id' => $session->id,
            'round_number' => 1,
            'status' => RoundStatus::Completed,
        ]);

        Livewire::test(\App\Livewire\SessionDetail::class, ['session' => $session])
            ->call('createCollaborativeLink')
            ->assertSet('collabUrl', fn ($val) => str_contains($val, '/collab/'));

        $this->assertDatabaseHas('export_links', [
            'session_id' => $session->id,
            'type' => ExportLinkType::Collaborative->value,
        ]);
    }

    public function test_existing_collab_link_shown_on_mount(): void
    {
        $session = Session::create([
            'title' => 'Test Session',
            'initial_prompt' => 'Test prompt',
            'status' => SessionStatus::Completed,
            'cards_per_round' => 5,
        ]);

        Round::create([
            'session_id' => $session->id,
            'round_number' => 1,
            'status' => RoundStatus::Completed,
        ]);

        ExportLink::create([
            'session_id' => $session->id,
            'token' => 'existing-token',
            'type' => ExportLinkType::Collaborative,
        ]);

        Livewire::test(\App\Livewire\SessionDetail::class, ['session' => $session])
            ->assertSee('Collaborative Link')
            ->assertDontSee('Share for Comparison');
    }
}
