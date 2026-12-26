<?php

return [
    'test_code' => env('AUTH_TEST_CODE', '0000'),
    'code_ttl_minutes' => (int) env('AUTH_CODE_TTL_MINUTES', 10),
    'slot_duration_minutes' => 60,
    'availability_days' => (int) env('SLOTLY_AVAILABILITY_DAYS', 30),
    'default_timezone' => env('SLOTLY_TIMEZONE', 'Asia/Dushanbe'),
    'webhook_url' => env('WEBHOOK_URL'),
    'webhook_timeout' => (int) env('WEBHOOK_TIMEOUT', 5),
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),
];
