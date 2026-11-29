<?php

declare(strict_types=1);

namespace JamFrame\Tests;

use JamFrame\Exception\WebhookSignatureException;
use JamFrame\Webhook;

final class WebhookTest extends TestCase
{
    private const SECRET = 'wh_sec_test';
    private const BODY = '{"id":"whe_1","type":"render.completed","createdAt":"2026-11-29T10:00:00.000Z","data":{"id":"job_1"}}';

    public function testMatchesTheServersSignature(): void
    {
        // The server signs HMAC-SHA256("{t}.{body}") with the secret.
        $t = 1_764_000_000;
        $expected = hash_hmac('sha256', $t . '.' . self::BODY, self::SECRET);
        self::assertSame('t=' . $t . ',v1=' . $expected, Webhook::sign(self::BODY, self::SECRET, $t));
    }

    public function testVerifiesAndConstructsTheEvent(): void
    {
        $header = Webhook::sign(self::BODY, self::SECRET);
        self::assertTrue(Webhook::verifySignature(self::BODY, $header, self::SECRET));
        $event = Webhook::constructEvent(self::BODY, $header, self::SECRET);
        self::assertSame('render.completed', $event['type']);
        self::assertSame('job_1', $event['data']['id']);
        self::assertTrue($this->client->webhooks->verifySignature(self::BODY, $header, self::SECRET));
        self::assertSame('whe_1', $this->client->webhooks->constructEvent(self::BODY, $header, self::SECRET)['id']);
    }

    public function testReadsTheHeaderFromHeaderArrays(): void
    {
        $header = Webhook::sign(self::BODY, self::SECRET);
        self::assertTrue(Webhook::verifySignature(self::BODY, ['X-Webhook-Signature' => $header, 'Content-Type' => 'application/json'], self::SECRET));
        self::assertTrue(Webhook::verifySignature(self::BODY, ['x-webhook-signature' => [$header]], self::SECRET));
        self::assertTrue(Webhook::verifySignature(self::BODY, ['HTTP_X_WEBHOOK_SIGNATURE' => $header], self::SECRET));
        self::assertFalse(Webhook::verifySignature(self::BODY, ['Content-Type' => 'application/json'], self::SECRET));
    }

    public function testAcceptsAnyOfSeveralSecrets(): void
    {
        $header = Webhook::sign(self::BODY, 'new');
        self::assertTrue(Webhook::verifySignature(self::BODY, $header, ['old', 'new']));
        self::assertFalse(Webhook::verifySignature(self::BODY, $header, ['old']));
        self::assertFalse(Webhook::verifySignature(self::BODY, $header, ['']));
    }

    public function testRefusesTamperingAndReplays(): void
    {
        $t = 1_764_000_000;
        $header = Webhook::sign(self::BODY, self::SECRET, $t);
        self::assertFalse(Webhook::verifySignature(self::BODY . ' ', $header, self::SECRET, now: $t));
        self::assertTrue(Webhook::verifySignature(self::BODY, $header, self::SECRET, now: $t + 300));
        self::assertFalse(Webhook::verifySignature(self::BODY, $header, self::SECRET, now: $t + 301));
        self::assertFalse(Webhook::verifySignature(self::BODY, $header, self::SECRET, now: $t - 301));
        self::assertTrue(Webhook::verifySignature(self::BODY, $header, self::SECRET, tolerance: 1000, now: $t + 900));
    }

    /** @return iterable<array{string}> */
    public static function badHeaders(): iterable
    {
        yield [''];
        yield ['v1=abc'];
        yield ['t=1764000000'];
        yield ['t=abc,v1=' . str_repeat('a', 64)];
        yield ['t=1764000000,v1=' . str_repeat('z', 64)];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('badHeaders')]
    public function testRefusesMalformedHeaders(string $header): void
    {
        self::assertFalse(Webhook::verifySignature(self::BODY, $header, self::SECRET, now: 1_764_000_000));
    }

    public function testConstructEventExplainsWhy(): void
    {
        try {
            Webhook::constructEvent(self::BODY, null, self::SECRET);
            self::fail('no exception');
        } catch (WebhookSignatureException $e) {
            self::assertSame('Missing X-Webhook-Signature header', $e->getMessage());
        }
        $notEvent = '{"hello":1}';
        $this->expectException(WebhookSignatureException::class);
        $this->expectExceptionMessage('not an event');
        Webhook::constructEvent($notEvent, Webhook::sign($notEvent, self::SECRET), self::SECRET);
    }
}
