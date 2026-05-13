<?php

return [
    'api_key' => env('BIRDEYE_API_KEY'),
    'base_url' => env('BIRDEYE_BASE_URL', 'https://public-api.birdeye.so'),
    'chain' => env('BIRDEYE_CHAIN', 'solana'),
    'rate_limit_ms' => (int) env('BIRDEYE_RATE_LIMIT_MS', 1500),
];
