<?php

return [
    // Your key: ghala_test_... to try things for free, ghala_live_... to send for real.
    'key' => env('GHALA_KEY'),

    // Leave empty for https://api.ghala.io.
    'base_url' => env('GHALA_API_URL'),

    // Seconds to wait for an answer.
    'timeout' => 30,

    // How often a failure Ghala marks as retryable is repeated, with the same Idempotency-Key.
    'max_retries' => 2,

    // The signing secret of your webhook endpoint (starts with whsec_).
    'webhook_secret' => env('GHALA_WEBHOOK_SECRET'),
];
