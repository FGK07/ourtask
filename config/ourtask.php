<?php

declare(strict_types=1);

return [
    'ai' => [
        'default_provider' => (string) env('AI_DEFAULT_PROVIDER', 'gemini'),
        'gemini_model' => (string) env('GEMINI_MODEL', 'gemini-3.1-flash-lite'),
        'free_daily_quota' => (int) env('AI_FREE_DAILY_QUOTA', 10),
        'pro_daily_quota' => (int) env('AI_PRO_DAILY_QUOTA', 100),
        'draft_ttl_hours' => 24,
    ],
];
