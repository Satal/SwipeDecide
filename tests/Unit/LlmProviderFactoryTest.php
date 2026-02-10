<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\LlmProviderType;
use App\Models\LlmProvider;
use App\Services\Llm\AnthropicProvider;
use App\Services\Llm\LlmProviderFactory;
use App\Services\Llm\OpenAiCompatibleProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LlmProviderFactoryTest extends TestCase
{
    use RefreshDatabase;

    private LlmProviderFactory $factory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->factory = new LlmProviderFactory();
    }

    public function test_creates_openai_provider_from_model(): void
    {
        $model = LlmProvider::create([
            'name' => 'OpenAI',
            'type' => LlmProviderType::OpenAi,
            'endpoint_url' => 'https://api.openai.com/v1/chat/completions',
            'api_key' => 'sk-test-key',
            'model' => 'gpt-4o',
            'is_default' => true,
        ]);

        $provider = $this->factory->fromModel($model);

        $this->assertInstanceOf(OpenAiCompatibleProvider::class, $provider);
        $this->assertSame('OpenAI', $provider->getName());
        $this->assertSame('gpt-4o', $provider->getModel());
    }

    public function test_creates_anthropic_provider_from_model(): void
    {
        $model = LlmProvider::create([
            'name' => 'Claude',
            'type' => LlmProviderType::Anthropic,
            'endpoint_url' => 'https://api.anthropic.com/v1/messages',
            'api_key' => 'sk-ant-test',
            'model' => 'claude-sonnet-4-5-20250929',
            'is_default' => false,
        ]);

        $provider = $this->factory->fromModel($model);

        $this->assertInstanceOf(AnthropicProvider::class, $provider);
    }

    public function test_falls_back_to_env_defaults(): void
    {
        config([
            'swipedecide.llm.default_provider' => 'openai',
            'swipedecide.llm.default_endpoint' => 'https://api.openai.com/v1/chat/completions',
            'swipedecide.llm.default_api_key' => 'sk-env-key',
            'swipedecide.llm.default_model' => 'gpt-4o',
        ]);

        // No database providers exist
        $provider = $this->factory->resolve();

        $this->assertInstanceOf(OpenAiCompatibleProvider::class, $provider);
        $this->assertSame('gpt-4o', $provider->getModel());
    }

    public function test_resolve_uses_default_database_provider(): void
    {
        $model = LlmProvider::create([
            'name' => 'My Provider',
            'type' => LlmProviderType::OpenAi,
            'endpoint_url' => 'https://api.together.xyz/v1/chat/completions',
            'api_key' => 'test-key',
            'model' => 'meta-llama/Meta-Llama-3.1-70B',
            'is_default' => true,
        ]);

        $provider = $this->factory->resolve();

        $this->assertSame('My Provider', $provider->getName());
        $this->assertSame('meta-llama/Meta-Llama-3.1-70B', $provider->getModel());
    }
}
