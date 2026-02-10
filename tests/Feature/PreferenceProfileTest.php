<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\UserPreference;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PreferenceProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_shows_preference_section(): void
    {
        Livewire::test(\App\Livewire\Settings::class)
            ->assertSee('Preference Profile')
            ->assertSee('Include preferences in new session prompts');
    }

    public function test_settings_shows_empty_profile_state(): void
    {
        Livewire::test(\App\Livewire\Settings::class)
            ->assertSee('No auto-generated profile yet');
    }

    public function test_settings_shows_existing_auto_profile(): void
    {
        UserPreference::create([
            'auto_profile' => 'Prefers experiences over physical gifts',
            'include_in_prompts' => true,
        ]);

        Livewire::test(\App\Livewire\Settings::class)
            ->assertSee('Prefers experiences over physical gifts');
    }

    public function test_save_manual_context(): void
    {
        Livewire::test(\App\Livewire\Settings::class)
            ->set('manualContext', 'My wife loves photography and hiking')
            ->call('savePreferences');

        $preference = UserPreference::first();
        $this->assertEquals('My wife loves photography and hiking', $preference->manual_context);
    }

    public function test_toggle_include_in_prompts(): void
    {
        UserPreference::create([
            'include_in_prompts' => true,
        ]);

        Livewire::test(\App\Livewire\Settings::class)
            ->set('includeInPrompts', false)
            ->call('savePreferences');

        $preference = UserPreference::first();
        $this->assertFalse($preference->include_in_prompts);
    }

    public function test_reset_preferences(): void
    {
        UserPreference::create([
            'auto_profile' => 'Some profile data',
            'manual_context' => 'Some manual context',
            'include_in_prompts' => true,
        ]);

        Livewire::test(\App\Livewire\Settings::class)
            ->call('confirmResetPreferences')
            ->assertSet('showPreferenceReset', true)
            ->call('resetPreferences');

        $preference = UserPreference::first();
        $this->assertNull($preference->auto_profile);
        $this->assertNull($preference->manual_context);
    }

    public function test_preference_included_in_prompt_builder(): void
    {
        UserPreference::create([
            'auto_profile' => 'Prefers eco-friendly options',
            'manual_context' => 'Budget is around £50',
            'include_in_prompts' => true,
        ]);

        $session = \App\Models\Session::create([
            'title' => 'Test',
            'initial_prompt' => 'Gift ideas',
            'status' => \App\Enums\SessionStatus::Active,
            'cards_per_round' => 5,
        ]);

        $builder = new \App\Services\PromptBuilder();
        $prompts = $builder->buildRound1Prompt($session);

        $this->assertStringContainsString('Prefers eco-friendly options', $prompts['system']);
        $this->assertStringContainsString('Budget is around £50', $prompts['system']);
    }

    public function test_preference_excluded_when_disabled(): void
    {
        UserPreference::create([
            'auto_profile' => 'Prefers eco-friendly options',
            'include_in_prompts' => false,
        ]);

        $session = \App\Models\Session::create([
            'title' => 'Test',
            'initial_prompt' => 'Gift ideas',
            'status' => \App\Enums\SessionStatus::Active,
            'cards_per_round' => 5,
        ]);

        $builder = new \App\Services\PromptBuilder();
        $prompts = $builder->buildRound1Prompt($session);

        $this->assertStringNotContainsString('eco-friendly', $prompts['system']);
    }
}
