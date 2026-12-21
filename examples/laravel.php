<?php

// Inside a Laravel app, after: composer require ghala/ghala-php  and  GHALA_KEY in .env

use Ghala\Laravel\Facades\Ghala;

Route::post('/orders/{id}/ready', function (string $id) {
    $result = Ghala::messages()->send([
        'channel' => 'sms',
        'from' => 'MYSHOP',
        'to' => '255712345678',
        'text' => "Your order {$id} is ready.",
    ], "order-{$id}-ready");

    return ['job' => $result['job_id']];
});
