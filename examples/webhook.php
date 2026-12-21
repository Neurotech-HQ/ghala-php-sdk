<?php

// Point your webhook endpoint at this file, with GHALA_WEBHOOK_SECRET set.

require __DIR__ . '/../vendor/autoload.php';

use Ghala\GhalaException;
use Ghala\Webhook;

try {
    $event = Webhook::capture();
} catch (GhalaException $e) {
    http_response_code(400);
    exit;
}

// $event->deliveryId is the same on every retry: skip a delivery you already handled.
if ($event->isDelivered()) {
    error_log("Message {$event->id()} delivered");
} elseif ($event->isFailed()) {
    error_log("Message {$event->id()} failed");
}

http_response_code(204);
