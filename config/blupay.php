<?php

return [
    'api_key' => env('BLUPAY_API_KEY'),
    'base_url' => env('BLUPAY_BASE_URL', 'https://blupay.me/api'),
    'timeout_ms' => (int) env('BLUPAY_TIMEOUT_MS', 10000),
    'webhook_secret' => env('BLUPAY_WEBHOOK_SECRET'),
];
