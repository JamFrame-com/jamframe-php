<?php

declare(strict_types=1);

namespace JamFrame\Tests;

use JamFrame\Exception\ApiConnectionException;
use JamFrame\Exception\ApiTimeoutException;
use JamFrame\Exception\InternalServerException;
use JamFrame\Exception\RateLimitException;
use JamFrame\RequestOptions;

final class RetryTest extends TestCase
{
    private const LIMITED = ['error' => 'RATE_LIMITED', 'message' => 'Slow down'];

    public function testRetriesA429AfterRetryAfterEvenForARender(): void
    {
        $this->api->push(429, self::LIMITED, ['retry-after' => '3']);
        $this->api->push(200, ['data' => Fixtures::renderResult()]);
        $out = $this->client->render(['templateId' => 't']);
        self::assertSame('rnd_1', $out['data']['renderId']);
        self::assertCount(2, $this->api->requests);
        self::assertSame([3.0], $this->time->sleeps);
    }

    public function testUsesTheEnvelopesRetryAfter(): void
    {
        $this->api->push(429, self::LIMITED + ['detail' => ['retryAfter' => 7]]);
        $this->api->push(200, ['username' => 'u']);
        $this->client->whoami();
        self::assertSame([7.0], $this->time->sleeps);
    }

    public function testRetryAfterAsAnHttpDate(): void
    {
        $now = 1_700_000_000.0;
        $date = gmdate('D, d M Y H:i:s', (int) $now + 20) . ' GMT';
        self::assertSame(20.0, RateLimitException::retryAfterSeconds(['retry-after' => $date], null, $now));
        self::assertNull(RateLimitException::retryAfterSeconds([], ['retryAfter' => -1]));
    }

    public function testThrowsA429WhoseWaitIsTooLong(): void
    {
        $this->api->push(429, self::LIMITED, ['retry-after' => '120']);
        try {
            $this->client->whoami();
            self::fail('no exception');
        } catch (RateLimitException $e) {
            self::assertSame(120.0, $e->retryAfter);
            self::assertSame('RATE_LIMITED', $e->errorCode);
        }
        self::assertCount(1, $this->api->requests);
    }

    public function testBacksOffWithoutRetryAfterAndStopsAfterMaxRetries(): void
    {
        $this->api->push(429, self::LIMITED)->push(429, self::LIMITED)->push(429, self::LIMITED);
        $this->expectException(RateLimitException::class);
        try {
            $this->client->renders->list();
        } finally {
            self::assertCount(3, $this->api->requests);
            // random() = 1: the full delay, 0.5 s then 1 s.
            self::assertSame([0.5, 1.0], $this->time->sleeps);
        }
    }

    public function testRetries5xxOnIdempotentCalls(): void
    {
        $this->api->push(503, ['error' => 'INTERNAL', 'message' => 'x'])->push(200, ['renders' => []]);
        $this->client->renders->list();
        self::assertCount(2, $this->api->requests);
    }

    public function testRetries5xxOnStorageConnectionReads(): void
    {
        $this->api->push(503, ['error' => 'INTERNAL', 'message' => 'x'])->push(200, ['connection' => Fixtures::storageConnection()]);
        self::assertSame('sc_1', $this->client->storageConnections->get('sc_1')['id']);
        $this->api->push(502, ['error' => 'INTERNAL', 'message' => 'x'])->push(200, ['connections' => [Fixtures::storageConnection()]]);
        self::assertCount(1, $this->client->storageConnections->list());
        self::assertCount(4, $this->api->requests);
        self::assertSame([0.5, 0.5], $this->time->sleeps);
    }

    public function testNeverRetries5xxOnARender(): void
    {
        $this->api->push(502, ['error' => 'INTERNAL', 'message' => 'x']);
        $this->expectException(InternalServerException::class);
        try {
            $this->client->render(['templateId' => 't']);
        } finally {
            self::assertCount(1, $this->api->requests);
        }
    }

    public function testRetriesNetworkErrorsOnIdempotentCallsOnly(): void
    {
        $this->api->pushError(new ApiTimeoutException('timed out'))->push(200, ['username' => 'u']);
        $this->client->whoami();
        self::assertCount(2, $this->api->requests);

        $this->api->pushError(new ApiConnectionException('reset'));
        $this->expectException(ApiConnectionException::class);
        try {
            $this->client->social->posts->create(['caption' => 'c']);
        } finally {
            self::assertCount(3, $this->api->requests);
        }
    }

    public function testSignedUrlsAndWorkflowUpdatesAreIdempotent(): void
    {
        $this->api->push(500, ['error' => 'INTERNAL', 'message' => 'x'])->push(200, ['data' => ['url' => 'u']]);
        $this->client->signedUrls->create(['templateId' => 't']);
        $this->api->push(500, ['error' => 'INTERNAL', 'message' => 'x'])->push(200, ['workflow' => ['id' => 'w']]);
        $this->client->workflows->update('w', ['name' => 'n']);
        self::assertCount(4, $this->api->requests);
    }

    public function testMaxRetriesPerCall(): void
    {
        $this->api->push(503, ['error' => 'INTERNAL', 'message' => 'x']);
        $this->expectException(InternalServerException::class);
        try {
            $this->client->renders->list([], new RequestOptions(maxRetries: 0));
        } finally {
            self::assertCount(1, $this->api->requests);
        }
    }
}
