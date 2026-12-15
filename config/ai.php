<?php

return [
    'default_provider' => 'openrouter',

    'openrouter' => [
        'api_key' => env('OPENROUTER_API_KEY', ''),
        'base_url' => rtrim((string) env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'), '/'),
        'model' => env('OPENROUTER_MODEL', 'openai/gpt-4o-mini'),
        'timeout' => (int) env('OPENROUTER_TIMEOUT', 60),
        'supports_tools' => filter_var(env('OPENROUTER_SUPPORTS_TOOLS', true), FILTER_VALIDATE_BOOL),
        'app_url' => env('APP_URL', 'http://localhost'),
        'app_name' => env('APP_NAME', 'D2C AI Support'),
    ],
];

