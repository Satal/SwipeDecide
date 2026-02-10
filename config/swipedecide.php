<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Cards Per Round
    |--------------------------------------------------------------------------
    |
    | The default number of new cards the LLM generates per round.
    | Carried-forward maybe cards are added on top of this number.
    |
    */

    'cards_per_round' => (int) env('SWIPEDECIDE_CARDS_PER_ROUND', 10),

    /*
    |--------------------------------------------------------------------------
    | Dislike Reasons
    |--------------------------------------------------------------------------
    |
    | When enabled, quick-tap reason chips appear after a left swipe.
    | Auto-dismisses after 2 seconds if no tap.
    |
    */

    'enable_dislike_reasons' => (bool) env('SWIPEDECIDE_ENABLE_DISLIKE_REASONS', true),

    /*
    |--------------------------------------------------------------------------
    | Prompt Enhancement
    |--------------------------------------------------------------------------
    |
    | When enabled, shows an "Enhance Prompt" button that sends the user's
    | prompt to the LLM for improvement suggestions before generation.
    |
    */

    'enable_prompt_enhancement' => (bool) env('SWIPEDECIDE_ENABLE_PROMPT_ENHANCEMENT', true),

    /*
    |--------------------------------------------------------------------------
    | Default LLM Provider
    |--------------------------------------------------------------------------
    |
    | These values are used when no LLM providers have been configured via
    | the Settings UI. Once a provider is added in the database, these
    | .env defaults are ignored in favour of the database provider.
    |
    */

    'llm' => [
        'default_provider' => env('LLM_DEFAULT_PROVIDER', 'openai'),
        'default_endpoint' => env('LLM_DEFAULT_ENDPOINT', 'https://api.openai.com/v1/chat/completions'),
        'default_api_key' => env('LLM_DEFAULT_API_KEY'),
        'default_model' => env('LLM_DEFAULT_MODEL', 'gpt-4o'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Dislike Reason Options
    |--------------------------------------------------------------------------
    |
    | The available quick-tap reason chips shown after a left swipe.
    |
    */

    'dislike_reasons' => [
        'Too generic',
        'Too expensive',
        'Not their style',
        'Already have it',
        'Not practical',
    ],

    /*
    |--------------------------------------------------------------------------
    | Prompt Templates
    |--------------------------------------------------------------------------
    |
    | Pre-built prompt templates shown as tappable chips on the prompt entry
    | screen. Each has an emoji icon, a short label, and the template text.
    |
    */

    'prompt_templates' => [
        ['icon' => '🎁', 'label' => 'Gift ideas', 'prompt' => 'Personalised gift ideas for [person] who loves [interests]'],
        ['icon' => '🏢', 'label' => 'Business names', 'prompt' => 'Business name ideas for a [type] company that [does what]'],
        ['icon' => '🍽️', 'label' => 'Dinner ideas', 'prompt' => 'Dinner recipes for tonight using [ingredients/constraints]'],
        ['icon' => '🏖️', 'label' => 'Holiday destinations', 'prompt' => 'Holiday ideas for [group] who enjoy [activities], budget [£X]'],
        ['icon' => '📚', 'label' => 'Book recommendations', 'prompt' => 'Book recommendations for someone who loved [books/genres]'],
        ['icon' => '🏠', 'label' => 'Home improvements', 'prompt' => 'Weekend project ideas for [space/budget]'],
    ],

];
