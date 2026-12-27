<?php

return [
    'providers' => [
        'gemini' => [
            'api_key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
            'input_cost_per_million' => (float) env('GEMINI_INPUT_COST_PER_MILLION', 0.30),
            'output_cost_per_million' => (float) env('GEMINI_OUTPUT_COST_PER_MILLION', 2.50),
        ],
        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
            'input_cost_per_million' => (float) env('OPENAI_INPUT_COST_PER_MILLION', 0.15),
            'output_cost_per_million' => (float) env('OPENAI_OUTPUT_COST_PER_MILLION', 0.60),
        ],
    ],
];
