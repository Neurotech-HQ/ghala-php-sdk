<?php

declare(strict_types=1);

namespace Ghala\Http;

use Ghala\GhalaException;

final class CurlTransport implements Transport
{
    /** The most an answer may hold, in bytes. Ghala answers are small; more is refused, not read into memory. */
    private const MAX_BODY = 10_000_000;

    public function send(string $method, string $url, array $headers, ?string $body, float $timeout): Response
    {
        $handle = curl_init($url);
        if ($handle === false) {
            throw new GhalaException('Could not start the request.', 'network_error');
        }

        $lines = [];
        foreach ($headers as $name => $value) {
            $lines[] = $name . ': ' . $value;
        }

        $responseHeaders = [];
        $received = '';
        $tooBig = false;
        curl_setopt_array($handle, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $lines,
            CURLOPT_TIMEOUT_MS => (int) ($timeout * 1000),
            CURLOPT_CONNECTTIMEOUT_MS => (int) (min($timeout, 10.0) * 1000),
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_WRITEFUNCTION => static function ($ch, string $chunk) use (&$received, &$tooBig): int {
                $received .= $chunk;
                if (strlen($received) > self::MAX_BODY) {
                    $tooBig = true;

                    return 0;
                }

                return strlen($chunk);
            },
            CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$responseHeaders): int {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }

                return strlen($line);
            },
        ]);
        if ($body !== null) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, $body);
        }

        $raw = curl_exec($handle);
        if ($tooBig) {
            curl_close($handle);
            throw new GhalaException('The answer is larger than the SDK accepts.', 'response_too_large');
        }
        if ($raw === false) {
            $errno = curl_errno($handle);
            $message = curl_error($handle);
            curl_close($handle);
            if ($errno === CURLE_OPERATION_TIMEDOUT) {
                throw new GhalaException("The request timed out after {$timeout} seconds.", 'timeout', 0, true);
            }
            throw new GhalaException('Network error calling Ghala: ' . $message, 'network_error', 0, true);
        }

        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        curl_close($handle);

        return new Response($status, $responseHeaders, $received);
    }
}
