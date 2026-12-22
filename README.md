# Ghala PHP SDK

The official PHP and Laravel library for [Ghala](https://ghala.io): send SMS and WhatsApp messages, send and check one-time codes, manage contacts, read your wallet, and verify webhooks.

Plain PHP works on its own. In Laravel, the package registers itself.

> **Keep your key on the server.** A Ghala key must never go to a browser, a mobile app or a public repository. Read it from `GHALA_KEY`. If it leaks, revoke it in the dashboard and make a new one. See [SECURITY.md](SECURITY.md).

## Install

```bash
composer require ghala/ghala-php
```

Needs PHP 8.1 or newer with the `curl` and `json` extensions.

## Your first message

Create an API key in the Ghala dashboard. Start with a **test key** (`ghala_test_...`): it costs nothing. Keep the key in your environment, never in code.

> **A test key can still reach a real phone.** When Ghala's real sandbox is on, SMS and WhatsApp sent with a test key are delivered, within the sandbox caps. Send only to a number you own.

```bash
export GHALA_KEY=ghala_test_...
```

```php
use Ghala\Ghala;

$ghala = Ghala::fromEnv();

$result = $ghala->messages()->send([
    'channel' => 'sms',
    'from'    => 'MYSHOP',
    'to'      => '255712345678',
    'text'    => 'Your order 1042 is ready.',
], 'order-1042-ready');

echo $result->jobId;
```

`from` must be a sender ID your workspace has approved. `MYSHOP` stands for yours: an unapproved sender is refused with `sender_id_not_approved`. `GhalaTest` works with a test key.

Swap in a `ghala_live_...` key when you are ready to send for real. Test keys and live keys use the same code.

## Laravel

The service provider and the `Ghala` facade are found automatically. Add the key to `.env`:

```
GHALA_KEY=ghala_test_...
```

```php
use Ghala\Laravel\Facades\Ghala;

Ghala::messages()->send([
    'channel' => 'sms',
    'from'    => 'MYSHOP',
    'to'      => '255712345678',
    'text'    => 'Your order 1042 is ready.',
], 'order-1042-ready');
```

To change the options, publish the config file:

```bash
php artisan vendor:publish --tag=ghala-config
```

## Sending

`messages()->send()` is one call for every channel. `to` is one number or a list of up to 1,000. Numbers can be in any format; Ghala returns them as `255712345678`.

```php
// WhatsApp template
$ghala->messages()->send([
    'channel'  => 'whatsapp',
    'to'       => ['255712345678', '255754000111'],
    'template' => ['name' => 'order_update', 'language' => 'en', 'params' => ['Customer name', '1042']],
], 'order-update-batch-7');
```

The answer is a `SendResult`: `jobId`, `status`, the `messages` created, `chargedMinor`, and any number that was `invalid`, `suppressed` or a `duplicate`. Money is in minor units, in fields that end `Minor`.

Read messages back:

```php
$message = $ghala->messages()->get($id);
$message->status;              // queued, sent, delivered, read, failed ...
$message->isDelivered();

foreach ($ghala->messages()->each(['status' => 'failed']) as $message) {
    // every match, across pages, one request per page
}
```

### Answers

Every call answers with a typed object: `SendResult`, `Message`, `Contact`, `OtpSent`, `OtpVerified`, `WalletBalance`, `LedgerEntry`. Your editor completes the properties, and a typo is an error instead of a quiet `null`.

Each is also readable as the array the API sent, and keeps any field the API adds later:

```php
$result->jobId;          // typed property
$result['job_id'];       // the same, as an array
$result->toArray();      // everything the API sent
```

Each also carries `meta`: the HTTP `status`, the `requestId` (quote it to support), the `idempotencyKey` it was sent with, `replayed` (true when Ghala answered from an earlier call with the same key and sent nothing new), and the `rateLimit` (`limit`, `remaining`, `resetsAt`).

```php
if ($result->meta->replayed) {
    // this key was already used: nothing new was sent
}
$result->meta->rateLimit?->remaining;
```

### Idempotency

Every send carries an `Idempotency-Key`. Pass one tied to what you are sending for, such as `order-1042-ready`, and a retry of the same request never sends twice, even from another process. Ghala keeps a key for 24 hours. If you pass none, the SDK makes one and reuses it on its own retries.

A key reused with a different body fails with `idempotency_key_reused`.

## One-time codes

```php
$sent = $ghala->otp()->send([
    'identifier' => '255712345678',
    'channels'   => ['whatsapp', 'sms'],
    'purpose'    => 'login',
]);

// Later, when the person types the code:
$checked = $ghala->otp()->verify(['otp_id' => $sent->otpId, 'code' => '482913']);
$checked->verified; // true
```

A wrong, expired or used code throws a `GhalaException` with the code `invalid_code`. Five wrong codes end the request.

## Contacts and wallet

```php
$contact = $ghala->contacts()->create(['phone' => '255712345678', 'name' => 'Customer name']); // creates or merges
$contact->wasCreated(); // false when it merged into an existing contact
$ghala->contacts()->get($id);
$ghala->contacts()->update($id, ['phone' => '255712345678', 'name' => 'New name']); // replaces the contact, so phone is required
$ghala->contacts()->delete($id);
$ghala->contacts()->import(['contacts' => [['phone' => '255712345678']]]);

$balance = $ghala->wallet()->balance();
echo $balance->availableMinor;
```

## Errors

Every failure is a `Ghala\GhalaException`. Branch on the code, not on the message.

```php
use Ghala\GhalaException;

try {
    $ghala->messages()->send($params, $key);
} catch (GhalaException $e) {
    $e->errorCode();   // 'insufficient_funds', 'rate_limited', 'unknown_field', ...
    $e->status();      // HTTP status, 0 when nothing came back
    $e->retryable();   // true only when trying again can help
    $e->field();       // the field at fault, when there is one
    $e->requestId();   // quote this to support
    $e->retryAfter();  // seconds, on a rate limit
    $e->rateLimit();   // limit, remaining and reset time, when Ghala sent them
}
```

The SDK retries by itself, up to `max_retries` times (default 2), only when `retryable()` is true, only when the call is safe to repeat (a read, or a write with an idempotency key), and waits for `Retry-After`. It never retries `provider_unavailable`: the provider may already have taken the message, so look it up with `messages()->get()` or `messages()->list()` before sending again.

## Webhooks

Ghala signs every delivery. Verify it before you trust it, using the exact bytes you received.

```php
use Ghala\Webhook;

$event = Webhook::capture(); // reads the request, secret from GHALA_WEBHOOK_SECRET

if ($event->isDelivered()) {
    // $event->id() is the message id
}
```

Or pass the parts yourself, for example from a Laravel request:

```php
$event = Webhook::verify($request->getContent(), $request->headers->all(), config('ghala.webhook_secret'));
```

A bad signature, or a delivery older than 5 minutes, throws a `GhalaException` with the code `webhook_verification`. Answer with a `2xx` fast. A delivery is retried, and `$event->deliveryId` stays the same across retries, so dedupe on it.

Do not decode and re-encode the JSON before you verify: the bytes change and the signature fails.

## Options

| Option | Default | |
|---|---|---|
| `base_url` | `https://api.ghala.io` | Or set `GHALA_API_URL`. Must be https, so the key never travels in clear text. `http://localhost` is allowed for local tests. |
| `timeout` | `30` | Seconds to wait for an answer. |
| `max_retries` | `2` | `0` turns retries off. |

```php
$ghala = new Ghala('ghala_test_...', ['timeout' => 10, 'max_retries' => 1]);
```

The key is read from `GHALA_KEY` when you pass none. It is never logged, and it is hidden from `var_dump`.

## Tests

```bash
composer install
composer check        # code style, static analysis and tests
vendor/bin/phpunit    # tests only
```

The tests under `tests/` run offline against a fake transport. To also run `tests/SandboxTest.php` against the real API, set:

- `GHALA_TEST_KEY`: a `ghala_test_` key. A live key is refused.
- `GHALA_TEST_PHONE`: a number you own. With Ghala's real sandbox on, SMS and WhatsApp from a test key really go out, so never use a customer's number.
- `GHALA_TEST_FROM`: the sender ID, `GhalaTest` by default.

Nothing is charged to you. A sandbox cap or a paused sandbox skips the test instead of failing it. Anything else, a missing scope included, fails.

### Staying in step with the API

`spec/ghala.snapshot.json` records the operations and answer shapes this SDK was built against, taken from `openapi.yaml` in the monorepo. `tests/SpecContractTest.php` checks, offline, that every covered operation calls the method and path the spec gives, and that every field of a typed answer is either typed or listed as raw only in `spec/operations.json`.

To compare with the live spec (needs Python and `pip install pyyaml`):

```bash
python3 scripts/sync-spec.py path/to/openapi.yaml            # reports drift, exits 1 when there is some
python3 scripts/sync-spec.py path/to/openapi.yaml --write    # refreshes the snapshot once the SDK follows
```

The `Spec drift` workflow runs this every Monday and on changes to the SDK.

## Help

- Docs: https://docs.ghala.io
- Bugs and ideas: open an issue on this repository
- See [CONTRIBUTING.md](CONTRIBUTING.md) and [CHANGELOG.md](CHANGELOG.md)

## License

MIT. See [LICENSE](LICENSE).
