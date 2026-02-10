<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\RoundStatus;
use App\Enums\SessionStatus;
use App\Jobs\GenerateCardsJob;
use App\Livewire\PromptEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class PromptEntryTest extends TestCase
{
    use RefreshDatabase;

    public function test_prompt_entry_page_loads(): void
    {
        $this->get(route('session.new'))
            ->assertStatus(200)
            ->assertSee('New Session')
            ->assertSee('Generate Ideas');
    }

    public function test_prompt_entry_shows_template_chips(): void
    {
        $this->get(route('session.new'))
            ->assertSee('Gift ideas')
            ->assertSee('Business names')
            ->assertSee('Dinner ideas');
    }

    public function test_template_chip_fills_prompt(): void
    {
        Livewire::test(PromptEntry::class)
            ->call('useTemplate', 'Personalised gift ideas for [person] who loves [interests]')
            ->assertSet('prompt', 'Personalised gift ideas for [person] who loves [interests]');
    }

    public function test_prompt_validation_rejects_short_input(): void
    {
        Livewire::test(PromptEntry::class)
            ->set('prompt', 'Too short')
            ->call('startSession')
            ->assertHasErrors(['prompt' => 'min']);
    }

    public function test_prompt_validation_rejects_empty_input(): void
    {
        Livewire::test(PromptEntry::class)
            ->set('prompt', '')
            ->call('startSession')
            ->assertHasErrors(['prompt' => 'required']);
    }

    public function test_start_session_creates_session_and_round(): void
    {
        Queue::fake();

        Livewire::test(PromptEntry::class)
            ->set('prompt', 'Birthday gift ideas for my mum who loves gardening')
            ->call('startSession');

        $this->assertDatabaseHas('sessions', [
            'initial_prompt' => 'Birthday gift ideas for my mum who loves gardening',
            'status' => SessionStatus::Active->value,
        ]);

        $this->assertDatabaseHas('rounds', [
            'round_number' => 1,
            'status' => RoundStatus::Generating->value,
        ]);
    }

    public function test_start_session_dispatches_generate_cards_job(): void
    {
        Queue::fake();

        Livewire::test(PromptEntry::class)
            ->set('prompt', 'Birthday gift ideas for my mum who loves gardening')
            ->call('startSession');

        Queue::assertPushed(GenerateCardsJob::class, function (GenerateCardsJob $job) {
            return $job->round->round_number === 1;
        });
    }

    public function test_start_session_redirects_to_swipe_view(): void
    {
        Queue::fake();

        $component = Livewire::test(PromptEntry::class)
            ->set('prompt', 'Birthday gift ideas for my mum who loves gardening')
            ->call('startSession');

        $session = \App\Models\Session::first();
        $component->assertRedirect(route('session.swipe', $session));
    }

    public function test_title_auto_generated_from_prompt(): void
    {
        Queue::fake();

        Livewire::test(PromptEntry::class)
            ->set('prompt', 'Short prompt here')
            ->call('startSession');

        $this->assertDatabaseHas('sessions', [
            'title' => 'Short prompt here',
        ]);
    }

    public function test_title_truncated_at_word_boundary(): void
    {
        Queue::fake();

        $longPrompt = 'Birthday gift ideas for my wonderful mum who absolutely loves gardening and cooking';

        Livewire::test(PromptEntry::class)
            ->set('prompt', $longPrompt)
            ->call('startSession');

        $session = \App\Models\Session::first();
        $this->assertLessThanOrEqual(55, mb_strlen($session->title)); // 50 + room for word + …
        $this->assertStringEndsWith('…', $session->title);
    }
}
