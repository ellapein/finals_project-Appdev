<?php

return [
    // Code an adviser must enter when creating an adviser account.
    'adviser_code' => env('PEERCHECK_ADVISER_CODE', 'SORSU-ADVISER'),
    'max_team_size' => 8,

    // Emerging technology: AI Feedback Assistant
    //   local     = built-in rule-based language analysis (no internet, no API key, no data leaves the server)
    //   gemini    = Google Gemini API   (set GEMINI_API_KEY)
    //   anthropic = Anthropic Claude API (set ANTHROPIC_API_KEY)
    // If an AI provider fails or is not configured, the assistant automatically falls back to "local".
    'ai' => [
        'driver' => env('PEERCHECK_AI_DRIVER', 'local'),
        'timeout' => 20,
        'gemini' => [
            'key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL', 'gemini-2.0-flash'),
        ],
        'anthropic' => [
            'key' => env('ANTHROPIC_API_KEY'),
            'model' => env('ANTHROPIC_MODEL', 'claude-haiku-4-5'),
        ],
    ],
];
