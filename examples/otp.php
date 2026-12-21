<?php

// php examples/otp.php 255712345678 [code]
// Sends a code, then checks it when you pass one.

require __DIR__ . '/../vendor/autoload.php';

use Ghala\Ghala;
use Ghala\GhalaException;

$ghala = Ghala::fromEnv();
$phone = $argv[1] ?? '255712345678';

try {
    $sent = $ghala->otp()->send(['identifier' => $phone, 'channels' => ['sms'], 'purpose' => 'login']);
    echo "Code sent, request {$sent['otp_id']}\n";

    if (isset($argv[2])) {
        $ghala->otp()->verify(['otp_id' => $sent['otp_id'], 'code' => $argv[2]]);
        echo "Code accepted\n";
    }
} catch (GhalaException $e) {
    fwrite(STDERR, "{$e->errorCode()}: {$e->getMessage()}\n");
    exit(1);
}
