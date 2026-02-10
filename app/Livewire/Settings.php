<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\LlmProviderType;
use App\Models\LlmProvider;
use App\Models\UserPreference;
use App\Services\Llm\LlmProviderFactory;
use Illuminate\Support\Facades\Crypt;
use Livewire\Component;

class Settings extends Component
{
    // Provider form
    public bool $showProviderForm = false;

    public ?string $editingProviderId = null;

    public string $providerName = '';

    public string $providerType = 'openai';

    public string $providerEndpoint = '';

    public string $providerApiKey = '';

    public string $providerModel = '';

    public bool $providerIsDefault = false;

    // Test connection
    public ?string $testResult = null;

    public ?string $testProviderId = null;

    // Delete confirmation
    public ?string $deletingProviderId = null;

    // Global settings
    public int $cardsPerRound;

    public bool $enableDislikeReasons;

    public bool $enablePromptEnhancement;

    // Preference profile
    public string $manualContext = '';

    public bool $includeInPrompts = true;

    public bool $showPreferenceReset = false;

    public function mount(): void
    {
        $this->cardsPerRound = (int) config('swipedecide.cards_per_round', 10);
        $this->enableDislikeReasons = (bool) config('swipedecide.enable_dislike_reasons', true);
        $this->enablePromptEnhancement = (bool) config('swipedecide.enable_prompt_enhancement', true);

        // Load preference profile
        $preference = UserPreference::singleton();
        $this->manualContext = $preference->manual_context ?? '';
        $this->includeInPrompts = $preference->include_in_prompts;

        // Auto-create from .env if no providers exist and API key is set
        if (LlmProvider::count() === 0 && config('swipedecide.llm.default_api_key')) {
            $type = config('swipedecide.llm.default_provider', 'openai');

            LlmProvider::create([
                'name' => 'Default Provider',
                'type' => LlmProviderType::from($type),
                'endpoint_url' => config('swipedecide.llm.default_endpoint', 'https://api.openai.com/v1/chat/completions'),
                'api_key' => config('swipedecide.llm.default_api_key'),
                'model' => config('swipedecide.llm.default_model', 'gpt-4o'),
                'is_default' => true,
            ]);
        }
    }

    public function showAddForm(): void
    {
        $this->resetForm();
        $this->showProviderForm = true;
    }

    public function editProvider(string $id): void
    {
        $provider = LlmProvider::findOrFail($id);
        $this->editingProviderId = $id;
        $this->providerName = $provider->name;
        $this->providerType = $provider->type->value;
        $this->providerEndpoint = $provider->endpoint_url;
        $this->providerApiKey = ''; // Don't show existing key
        $this->providerModel = $provider->model;
        $this->providerIsDefault = $provider->is_default;
        $this->showProviderForm = true;
    }

    public function saveProvider(): void
    {
        $this->validate([
            'providerName' => ['required', 'string', 'max:255'],
            'providerType' => ['required', 'in:openai,anthropic,ollama,custom'],
            'providerEndpoint' => ['required', 'url', 'max:500'],
            'providerModel' => ['required', 'string', 'max:255'],
        ]);

        $data = [
            'name' => $this->providerName,
            'type' => LlmProviderType::from($this->providerType),
            'endpoint_url' => $this->providerEndpoint,
            'model' => $this->providerModel,
            'is_default' => $this->providerIsDefault,
        ];

        if ($this->editingProviderId) {
            $provider = LlmProvider::findOrFail($this->editingProviderId);
            if ($this->providerApiKey !== '') {
                $data['api_key'] = $this->providerApiKey;
            }
            $provider->update($data);
        } else {
            $this->validate([
                'providerApiKey' => ['required', 'string'],
            ]);
            $data['api_key'] = $this->providerApiKey;
            LlmProvider::create($data);
        }

        $this->resetForm();
    }

    public function cancelForm(): void
    {
        $this->resetForm();
    }

    public function setDefault(string $id): void
    {
        $provider = LlmProvider::findOrFail($id);
        $provider->update(['is_default' => true]);
    }

    public function confirmDelete(string $id): void
    {
        $this->deletingProviderId = $id;
    }

    public function cancelDelete(): void
    {
        $this->deletingProviderId = null;
    }

    public function deleteProvider(string $id): void
    {
        LlmProvider::findOrFail($id)->delete();
        $this->deletingProviderId = null;
    }

    public function testConnection(string $id): void
    {
        $this->testProviderId = $id;
        $this->testResult = null;

        try {
            $model = LlmProvider::findOrFail($id);
            $factory = new LlmProviderFactory();
            $provider = $factory->fromModel($model);
            $success = $provider->testConnection();

            $this->testResult = $success ? 'success' : 'failed';
        } catch (\Throwable $e) {
            $this->testResult = 'failed';
        }
    }

    public function savePreferences(): void
    {
        $preference = UserPreference::singleton();
        $preference->update([
            'manual_context' => $this->manualContext ?: null,
            'include_in_prompts' => $this->includeInPrompts,
        ]);
    }

    public function confirmResetPreferences(): void
    {
        $this->showPreferenceReset = true;
    }

    public function cancelResetPreferences(): void
    {
        $this->showPreferenceReset = false;
    }

    public function resetPreferences(): void
    {
        $preference = UserPreference::singleton();
        $preference->update([
            'auto_profile' => null,
            'manual_context' => null,
        ]);
        $this->manualContext = '';
        $this->showPreferenceReset = false;
    }

    public function render(): mixed
    {
        $preference = UserPreference::singleton();

        return view('livewire.settings', [
            'providers' => LlmProvider::orderByDesc('is_default')->orderBy('name')->get(),
            'providerTypes' => [
                'openai' => 'OpenAI-compatible',
                'anthropic' => 'Anthropic',
                'ollama' => 'Ollama',
                'custom' => 'Custom',
            ],
            'autoProfile' => $preference->auto_profile,
        ]);
    }

    private function resetForm(): void
    {
        $this->showProviderForm = false;
        $this->editingProviderId = null;
        $this->providerName = '';
        $this->providerType = 'openai';
        $this->providerEndpoint = '';
        $this->providerApiKey = '';
        $this->providerModel = '';
        $this->providerIsDefault = false;
        $this->testResult = null;
        $this->testProviderId = null;
    }
}
