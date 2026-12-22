<?php

declare(strict_types=1);

namespace Ghala;

/**
 * Checks that a delivery came from Ghala.
 *
 *     $event = Webhook::capture();                  // reads the request, uses GHALA_WEBHOOK_SECRET
 *     $event = Webhook::verify($rawBody, $headers, $secret);
 *
 * Check the exact bytes you received. Never decode and re-encode the JSON first: that changes the bytes
 * and breaks the signature.
 */
final class Webhook
{
    /** Seconds a timestamp may differ from now. */
    public const TOLERANCE = 300;

    /**
     * @param array<string, string|array<int, string>> $headers Any header casing.
     * @throws GhalaException with errorCode webhook_verification when the delivery is not valid.
     */
    public static function verify(
        string $rawBody,
        array $headers,
        #[\SensitiveParameter] string $secret,
        int $tolerance = self::TOLERANCE,
        ?int $now = null,
    ): WebhookEvent {
        $headers = self::lower($headers);
        $timestamp = $headers['x-ghala-timestamp'] ?? '';
        $signature = $headers['x-ghala-signature'] ?? '';

        if ($secret === '') {
            throw self::invalid('No webhook signing secret. It starts with whsec_ and is shown once in the dashboard.');
        }
        if ($timestamp === '' || !ctype_digit($timestamp)) {
            throw self::invalid('The delivery has no valid X-Ghala-Timestamp header.');
        }
        if (abs(($now ?? time()) - (int) $timestamp) > $tolerance) {
            throw self::invalid('The delivery is too old, or the clock differs. It may be a replay.');
        }

        // The key is the whole secret, whsec_ included, over "{timestamp}.{raw body}".
        $expected = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
        if ($signature === '' || !hash_equals($expected, $signature)) {
            throw self::invalid('The signature does not match. Check the secret and that you passed the raw body.');
        }

        try {
            $payload = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw self::invalid('The delivery body is not JSON.');
        }
        if (!is_array($payload)) {
            throw self::invalid('The delivery body is not an object.');
        }

        return new WebhookEvent(
            (string) ($headers['x-ghala-event'] ?? $payload['event'] ?? ''),
            (string) ($headers['x-ghala-delivery'] ?? ''),
            isset($payload['occurred_at']) ? (string) $payload['occurred_at'] : null,
            is_array($payload['data'] ?? null) ? $payload['data'] : [],
        );
    }

    /**
     * Reads the current request: its raw body from php://input, and its headers.
     * The secret comes from GHALA_WEBHOOK_SECRET unless you pass one.
     */
    public static function capture(?string $secret = null): WebhookEvent
    {
        $secret ??= (string) (getenv('GHALA_WEBHOOK_SECRET') ?: ($_ENV['GHALA_WEBHOOK_SECRET'] ?? ''));
        $raw = file_get_contents('php://input');

        $headers = [];
        foreach ($_SERVER as $name => $value) {
            if (is_string($value) && str_starts_with($name, 'HTTP_')) {
                $headers[strtolower(str_replace('_', '-', substr($name, 5)))] = $value;
            }
        }

        return self::verify($raw === false ? '' : $raw, $headers, $secret);
    }

    /**
     * @param array<string, string|array<int, string>> $headers
     * @return array<string, string>
     */
    private static function lower(array $headers): array
    {
        $out = [];
        foreach ($headers as $name => $value) {
            $out[strtolower((string) $name)] = is_array($value) ? (string) ($value[0] ?? '') : (string) $value;
        }

        return $out;
    }

    private static function invalid(string $message): GhalaException
    {
        return new GhalaException($message, 'webhook_verification', 0);
    }
}
