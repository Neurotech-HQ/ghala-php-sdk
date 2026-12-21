<?php

declare(strict_types=1);

namespace Ghala\Tests;

use Ghala\Ghala;

/**
 * The SDK against spec/ghala.snapshot.json, which scripts/sync-spec.py builds from the real openapi.yaml.
 * Offline. When the API changes, the CI job "Spec drift" fails first; these tests then show which SDK
 * method or model has to follow.
 */
final class SpecContractTest extends GhalaTestCase
{
    /** @var array<string, mixed> */
    private array $scope;
    /** @var array<string, mixed> */
    private array $snapshot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->scope = json_decode((string) file_get_contents(__DIR__ . '/../spec/operations.json'), true, 512, JSON_THROW_ON_ERROR);
        $this->snapshot = json_decode((string) file_get_contents(__DIR__ . '/../spec/ghala.snapshot.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    public function testEveryCoveredOperationIsAPublicSdkMethod(): void
    {
        foreach ($this->scope['covered'] as $operation => $target) {
            [$class, $method] = explode('::', $target);
            $this->assertTrue(method_exists($class, $method), "$operation maps to $target, which does not exist");
            $this->assertTrue((new \ReflectionMethod($class, $method))->isPublic(), "$target is not public");
        }
    }

    public function testTheSnapshotAndTheScopeAgree(): void
    {
        $covered = array_keys($this->scope['covered']);
        $snapshotted = array_keys($this->snapshot['operations']);
        sort($covered);
        sort($snapshotted);

        $this->assertSame($covered, $snapshotted);
        $this->assertSame([], $this->snapshot['undecided_operations'], 'The spec has operations nobody placed in spec/operations.json');
        $this->assertSame([], $this->snapshot['unknown_tags']);
        foreach ($this->snapshot['operations'] as $operation => $details) {
            $this->assertFalse(isset($details['missing']), "$operation is gone from the spec");
        }
    }

    /** @return array<string, array{0: callable(Ghala): mixed, 1: array<string, mixed>}> */
    private function calls(): array
    {
        $sms = ['channel' => 'sms', 'from' => 'ACME', 'to' => '255712345678', 'text' => 'Hi'];

        return [
            'sendMessage' => [fn (Ghala $g) => $g->messages()->send($sms), []],
            'listMessages' => [fn (Ghala $g) => $g->messages()->list(), ['data' => [], 'has_more' => false]],
            'getMessage' => [fn (Ghala $g) => $g->messages()->get('abc'), []],
            'listMessageTemplates' => [fn (Ghala $g) => $g->messages()->templates(), ['data' => []]],
            'sendOTP' => [fn (Ghala $g) => $g->otp()->send(['identifier' => '255712345678']), []],
            'resendOTP' => [fn (Ghala $g) => $g->otp()->resend(['otp_id' => 'o1']), []],
            'verifyOTP' => [fn (Ghala $g) => $g->otp()->verify(['otp_id' => 'o1', 'code' => '1']), []],
            'upsertContact' => [fn (Ghala $g) => $g->contacts()->create(['phone' => '255712345678']), []],
            'importContacts' => [fn (Ghala $g) => $g->contacts()->import(['contacts' => []]), []],
            'listContacts' => [fn (Ghala $g) => $g->contacts()->list(), ['data' => [], 'has_more' => false]],
            'getContact' => [fn (Ghala $g) => $g->contacts()->get('abc'), []],
            'replaceContact' => [fn (Ghala $g) => $g->contacts()->update('abc', ['phone' => '255712345678']), []],
            'deleteContact' => [fn (Ghala $g) => $g->contacts()->delete('abc'), []],
            'getWallet' => [fn (Ghala $g) => $g->wallet()->balance(), []],
            'listLedger' => [fn (Ghala $g) => $g->wallet()->ledger(), ['data' => [], 'has_more' => false]],
        ];
    }

    public function testEveryCoveredOperationCallsTheMethodAndPathTheSpecGives(): void
    {
        $calls = $this->calls();
        $covered = array_keys($this->scope['covered']);
        sort($covered);
        $tested = array_keys($calls);
        sort($tested);
        $this->assertSame($covered, $tested, 'Every covered operation needs a call in this test');

        foreach ($calls as $operation => [$call, $body]) {
            $spec = $this->snapshot['operations'][$operation];
            $this->setUp();
            $this->http = new Support\FakeTransport();
            $this->http->reply((int) $spec['success'][0], $body);
            $call($this->client());

            $request = $this->http->requests[0];
            $path = parse_url($request['url'], PHP_URL_PATH);
            $this->assertSame($spec['method'], $request['method'], "$operation: method");
            $this->assertSame(preg_replace('/\{[^}]+\}/', 'abc', $spec['path']), $path, "$operation: path");
        }
    }

    public function testSendsCarryAnIdempotencyKeyAndReadsDoNot(): void
    {
        foreach (['sendMessage', 'sendOTP'] as $operation) {
            $this->http = new Support\FakeTransport();
            $this->http->reply(201, []);
            $this->calls()[$operation][0]($this->client());
            $this->assertArrayHasKey('Idempotency-Key', $this->http->requests[0]['headers'], $operation);
        }
        foreach (['getMessage', 'getWallet', 'listContacts', 'verifyOTP'] as $operation) {
            $this->http = new Support\FakeTransport();
            $this->http->reply(200, ['data' => [], 'has_more' => false]);
            $this->calls()[$operation][0]($this->client());
            $this->assertArrayNotHasKey('Idempotency-Key', $this->http->requests[0]['headers'], $operation);
        }
    }

    public function testEveryFieldOfATypedAnswerIsMappedOrDeclaredRawOnly(): void
    {
        foreach ($this->scope['models'] as $schema => $model) {
            $spec = $this->snapshot['schemas'][$schema];
            $mapped = array_keys($model['map']);
            $known = array_merge($mapped, $model['raw_only']);

            foreach ($spec['properties'] as $property) {
                $this->assertTrue(in_array($property, $known, true), "$schema.$property is in the spec but neither typed nor listed raw_only in spec/operations.json");
            }
            foreach ($known as $property) {
                $this->assertTrue(in_array($property, $spec['properties'], true), "$schema.$property is mapped, but the spec no longer has it");
            }
            foreach ($spec['required'] as $property) {
                $this->assertTrue(in_array($property, $known, true), "$schema.$property is required by the spec and not read by the SDK");
            }

            $targets = array_values($model['map']);
            foreach ($model['nested'] ?? [] as $nested) {
                $targets = array_merge($targets, array_values($nested));
            }
            foreach ($targets as $property) {
                $this->assertTrue(property_exists($model['class'], $property), "{$model['class']} has no property \$$property");
            }
        }
    }

    public function testEveryRequestFieldTheSdkDocumentsIsKnownToTheSpec(): void
    {
        // The SDK passes request bodies through as given, so a body field is checked against the spec here:
        // the fields this SDK's docs and examples use must all exist.
        $used = [
            'sendMessage' => ['channel', 'from', 'to', 'text', 'type', 'template'],
            'upsertContact' => ['phone', 'name', 'attributes'],
            'importContacts' => ['contacts'],
            'sendOTP' => ['identifier', 'channels', 'purpose'],
            'resendOTP' => ['otp_id'],
            'verifyOTP' => ['otp_id', 'code', 'identifier', 'purpose'],
        ];
        foreach ($used as $operation => $fields) {
            foreach ($fields as $field) {
                $this->assertTrue(in_array($field, $this->snapshot['operations'][$operation]['body'], true), "$operation: the spec has no body field $field");
            }
        }
    }
}
