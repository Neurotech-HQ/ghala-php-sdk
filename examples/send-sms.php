<?php

// php examples/send-sms.php
// Needs GHALA_KEY in the environment. Use a ghala_test_ key.

require __DIR__ . '/../vendor/autoload.php';

use Ghala\Ghala;
use Ghala\GhalaException;

$ghala = Ghala::fromEnv();

try {
    $result = $ghala->messages()->send([
        'channel' => 'sms',
        'from' => 'MYSHOP',
        'to' => '255712345678',
        'text' => 'Your order 1042 is ready.',
    ], 'order-1042-ready');

    echo "Queued job {$result->jobId} ({$result->status}), charged {$result->chargedMinor}\n";
} catch (GhalaException $e) {
    fwrite(STDERR, "{$e->errorCode()}: {$e->getMessage()} (request {$e->requestId()})\n");
    exit(1);
}
