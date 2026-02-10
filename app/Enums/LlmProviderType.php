<?php

declare(strict_types=1);

namespace App\Enums;

enum LlmProviderType: string
{
    case OpenAi = 'openai';
    case Anthropic = 'anthropic';
    case Ollama = 'ollama';
    case Custom = 'custom';
}
