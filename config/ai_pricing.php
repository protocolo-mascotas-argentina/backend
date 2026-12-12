<?php

return [

    /*
    |--------------------------------------------------------------------------
    | AI Spend Pricing
    |--------------------------------------------------------------------------
    |
    | Estimated pricing for AI spend tracking. Neither the LLM providers nor
    | Tavily return billed amounts in their responses, so costs are computed
    | from these rates. Fill them in with the rates from your provider plans;
    | zeros mean "track tokens/credits but report $0".
    |
    */

    'currency' => env('AI_PRICING_CURRENCY', 'USD'),

    // Tavily: one basic search costs 1 credit, an advanced search 2. The web
    // search tool uses basic depth, so credits == number of searches.
    'tavily' => [
        'credits_per_search' => (int) env('TAVILY_CREDITS_PER_SEARCH', 1),
        'cost_per_credit' => (float) env('TAVILY_COST_PER_CREDIT', 0),
    ],

    // LLM token rates in currency units per 1,000,000 tokens, keyed by
    // "provider/model". `input` bills non-cached prompt tokens; cached input
    // is billed at `cache_read`. Reasoning tokens are already part of the
    // provider's output token count, so they are not billed separately.
    'default_model' => [
        'input' => (float) env('AI_DEFAULT_INPUT_COST', 0),
        'output' => (float) env('AI_DEFAULT_OUTPUT_COST', 0),
        'cache_read' => (float) env('AI_DEFAULT_CACHE_READ_COST', 0),
        'cache_write' => (float) env('AI_DEFAULT_CACHE_WRITE_COST', 0),
    ],
    'models' => [
        'openai/gpt-5' => [
            'input' => (float) env('AI_GPT5_INPUT_COST', 0),
            'output' => (float) env('AI_GPT5_OUTPUT_COST', 0),
            'cache_read' => (float) env('AI_GPT5_CACHE_READ_COST', 0),
            'cache_write' => (float) env('AI_GPT5_CACHE_WRITE_COST', 0),
        ],
        'openai/gpt-4o' => [
            'input' => (float) env('AI_GPT4O_INPUT_COST', 0),
            'output' => (float) env('AI_GPT4O_OUTPUT_COST', 0),
            'cache_read' => (float) env('AI_GPT4O_CACHE_READ_COST', 0),
            'cache_write' => (float) env('AI_GPT4O_CACHE_WRITE_COST', 0),
        ],
    ],
];
