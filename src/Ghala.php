<?php

declare(strict_types=1);

namespace Ghala;

use Ghala\Http\CurlTransport;
use Ghala\Http\Response;
use Ghala\Http\Transport;
use Ghala\Resources\Contacts;
use Ghala\Resources\Messages;
use Ghala\Resources\Otp;
use Ghala\Resources\Wallet;

/**
 * The Ghala client. Build one with a key, or let it read GHALA_KEY:
 *
 *     $ghala = new Ghala();                       // reads GHALA_KEY
 *     $ghala->messages()->send([...], 'order-1042-ready');
 */
class Ghala
{
    public const VERSION = '0.1.0';
    public const DEFAULT_BASE_URL = 'https://api.ghala.io';

    private string $baseUrl;
    private float $timeout;
    private int $maxRetries;
    private Transport $transport;
    /** @var callable(float): void */
    private $sleeper;

    private ?Messages $messages = null;
    private ?Otp $otp = null;
    private ?Contacts $contacts = null;
    private ?Wallet $wallet = null;

    /**
     * @param string|null $apiKey  A ghala_test_ or ghala_live_ key. Null reads the GHALA_KEY environment variable.
     * @param array{base_url?: string, timeout?: float|int, max_retries?: int, transport?: Transport, sleeper?: callable} $options
     */
    public function __construct(#[\SensitiveParameter] ?string $apiKey = null, array $options = [])
    {
        $key = $apiKey ?? self::env('GHALA_KEY');
        if ($key === null || trim($key) === '') {
            throw new \InvalidArgumentException('No Ghala key. Pass one, or set the GHALA_KEY environment variable.');
        }
        $key = trim($key);
        // Visible ASCII only: a space, a newline or a control character would let a key break out of its header.
        if (preg_match('/^[\x21-\x7e]+$/', $key) !== 1) {
            throw new \InvalidArgumentException('The Ghala key has a space, a newline or another character it cannot hold. Check it.');
        }
        Secret::set($this, $key);

        $base = $options['base_url'] ?? self::env('GHALA_API_URL') ?? self::DEFAULT_BASE_URL;
        $this->baseUrl = rtrim($base, '/');
        self::assertSecureUrl($this->baseUrl);
        $this->timeout = (float) ($options['timeout'] ?? 30);
        $this->maxRetries = max(0, (int) ($options['max_retries'] ?? 2));
        $this->transport = $options['transport'] ?? new CurlTransport();
        $this->sleeper = $options['sleeper'] ?? static function (float $seconds): void {
            usleep((int) ($seconds * 1_000_000));
        };
    }

    /**
     * Builds a client from GHALA_KEY, and GHALA_API_URL when set.
     *
     * @param array{base_url?: string, timeout?: float|int, max_retries?: int, transport?: Transport, sleeper?: callable} $options
     */
    public static function fromEnv(array $options = []): self
    {
        return new self(null, $options);
    }

    public function messages(): Messages
    {
        return $this->messages ??= new Messages($this);
    }

    public function otp(): Otp
    {
        return $this->otp ??= new Otp($this);
    }

    public function contacts(): Contacts
    {
        return $this->contacts ??= new Contacts($this);
    }

    public function wallet(): Wallet
    {
        return $this->wallet ??= new Wallet($this);
    }

    /** True for a ghala_test_ key, which sends through the sandbox and costs nothing. */
    public function isTestKey(): bool
    {
        return str_starts_with(Secret::get($this), 'ghala_test_');
    }

    public function baseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * One call to the API. The resources use this; so can you, for an endpoint the SDK has no method for yet.
     *
     * A send is repeated, after a pause, only when Ghala says the failure is retryable, and only with the same
     * Idempotency-Key, so a retry can never send twice.
     *
     * @param array<string, mixed>      $query
     * @param array<string, mixed>|null $body
     * @return array<string, mixed>
     */
    public function request(
        string $method,
        string $path,
        array $query = [],
        ?array $body = null,
        bool $idempotent = false,
        ?string $idempotencyKey = null,
    ): array {
        return $this->requestWithMeta($method, $path, $query, $body, $idempotent, $idempotencyKey)[0];
    }

    /**
     * Like request(), and also returns what came with the answer: status, request id, replay flag, rate limit.
     *
     * @param array<string, mixed>      $query
     * @param array<string, mixed>|null $body
     * @return array{0: array<string, mixed>, 1: Meta}
     */
    public function requestWithMeta(
        string $method,
        string $path,
        array $query = [],
        ?array $body = null,
        bool $idempotent = false,
        ?string $idempotencyKey = null,
    ): array {
        $method = strtoupper($method);
        $key = $idempotent ? self::resolveKey($idempotencyKey) : null;
        $url = $this->baseUrl . '/' . ltrim($path, '/') . self::queryString($query);

        $headers = [
            'Authorization' => 'Bearer ' . Secret::get($this),
            'Accept' => 'application/json',
            'User-Agent' => 'ghala-php/' . self::VERSION,
        ];
        $payload = null;
        if ($body !== null) {
            $payload = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $headers['Content-Type'] = 'application/json';
        }
        if ($key !== null) {
            $headers['Idempotency-Key'] = $key;
        }

        // Repeating is safe for a read, and for a write that carries its key.
        $repeatable = $method === 'GET' || $key !== null;

        for ($attempt = 0;; $attempt++) {
            try {
                $response = $this->transport->send($method, $url, $headers, $payload, $this->timeout);
                $decoded = $this->decode($response, $key);

                return [$decoded, new Meta(
                    $response->status,
                    $response->header('x-request-id'),
                    $key,
                    strtolower((string) $response->header('idempotency-replayed')) === 'true',
                    RateLimit::fromHeaders($response->headers),
                )];
            } catch (GhalaException $e) {
                // provider_unavailable may mean the message went out: the key replays that answer, so asking again
                // gains nothing. Look the message up instead, as the docs say.
                if (
                    !$repeatable
                    || !$e->retryable()
                    || $e->errorCode() === 'provider_unavailable'
                    || $attempt >= $this->maxRetries
                ) {
                    throw $e;
                }
                ($this->sleeper)($this->delay($attempt, $e->retryAfter()));
            }
        }
    }

    /**
     * The key goes in a header on every call, so it only travels over https. Loopback is allowed for local testing.
     */
    private static function assertSecureUrl(string $url): void
    {
        $parts = parse_url($url);
        if ($parts === false || !isset($parts['scheme'], $parts['host'])) {
            throw new \InvalidArgumentException('The Ghala base URL is not a valid URL: ' . $url);
        }
        $host = strtolower(trim($parts['host'], '[]'));
        $loopback = in_array($host, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with($host, '.localhost');
        $scheme = strtolower($parts['scheme']);
        if ($scheme !== 'https' && !($scheme === 'http' && $loopback)) {
            throw new \InvalidArgumentException(
                'The Ghala base URL must be https, so the key is never sent in clear text. http is only allowed for localhost.',
            );
        }
    }

    /** Keeps the key out of var_dump. The key is not a property at all, so no other dump can reach it either. */
    public function __debugInfo(): array
    {
        return ['baseUrl' => $this->baseUrl, 'key' => substr(Secret::get($this), 0, 15) . '...'];
    }

    public function __clone()
    {
        throw new \LogicException('A Ghala client cannot be cloned. Build a new one with new Ghala($key).');
    }

    public function __serialize(): array
    {
        throw new \LogicException('A Ghala client holds a key and cannot be serialized. Build a new one where you need it.');
    }

    /** @return array<string, mixed> */
    private function decode(Response $response, ?string $key): array
    {
        $decoded = [];
        if ($response->body !== '') {
            try {
                $parsed = json_decode($response->body, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                throw new GhalaException(
                    'Ghala answered with something that is not JSON (HTTP ' . $response->status . ').',
                    'unknown',
                    $response->status,
                    $response->status >= 500,
                    null,
                    $response->header('x-request-id'),
                    null,
                    $key,
                );
            }
            $decoded = is_array($parsed) ? $parsed : [];
        }

        if ($response->status >= 300 && $response->status < 400) {
            // Never follow a redirect: it would send the key to another host. A base URL like http://... gets here.
            throw new GhalaException(
                'Ghala answered with a redirect (HTTP ' . $response->status . '). Check the base URL: it should be https://api.ghala.io.',
                'unexpected_redirect',
                $response->status,
                false,
                null,
                $response->header('x-request-id'),
                null,
                $key,
            );
        }

        if ($response->status >= 400) {
            $retryAfter = $response->header('retry-after');
            throw GhalaException::fromResponse(
                $response->status,
                $decoded,
                $response->header('x-request-id'),
                $retryAfter !== null && ctype_digit($retryAfter) ? (int) $retryAfter : null,
                $key,
                RateLimit::fromHeaders($response->headers),
            );
        }

        return $decoded;
    }

    private function delay(int $attempt, ?int $retryAfter): float
    {
        if ($retryAfter !== null) {
            return (float) min($retryAfter, 60);
        }

        return min(8.0, 0.5 * (2 ** $attempt)) + (random_int(0, 250) / 1000);
    }

    private static function resolveKey(?string $given): string
    {
        if ($given === null) {
            return 'ghala-php-' . bin2hex(random_bytes(16));
        }
        // 1 to 255 visible ASCII characters. An empty key would switch deduplication off.
        if ($given === '' || strlen($given) > 255 || preg_match('/^[\x21-\x7e]+$/', $given) !== 1) {
            throw new \InvalidArgumentException('An idempotency key is 1 to 255 visible ASCII characters, with no spaces.');
        }

        return $given;
    }

    /** @param array<string, mixed> $query */
    private static function queryString(array $query): string
    {
        $pairs = [];
        foreach ($query as $name => $value) {
            if ($value === null) {
                continue;
            }
            if (is_bool($value)) {
                $value = $value ? 'true' : 'false';
            }
            $pairs[$name] = $value;
        }

        return $pairs === [] ? '' : '?' . http_build_query($pairs, '', '&', PHP_QUERY_RFC3986);
    }

    private static function env(string $name): ?string
    {
        $value = getenv($name);
        if ($value === false || $value === '') {
            $value = $_ENV[$name] ?? $_SERVER[$name] ?? null;
        }

        return is_string($value) && $value !== '' ? $value : null;
    }
}
