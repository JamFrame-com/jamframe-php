<?php

declare(strict_types=1);

namespace JamFrame\Tests;

use JamFrame\Client;

abstract class TestCase extends \PHPUnit\Framework\TestCase
{
    protected MockTransport $api;
    protected FakeTime $time;
    protected Client $client;

    protected function setUp(): void
    {
        $this->api = new MockTransport();
        $this->time = new FakeTime();
        $this->client = $this->makeClient();
    }

    protected function makeClient(int $maxRetries = 2, ?MockTransport $api = null): Client
    {
        return new Client(
            apiKey: 'jf_live_test',
            baseUrl: 'https://api.example.test',
            maxRetries: $maxRetries,
            transport: $api ?? $this->api,
            sleep: $this->time->sleep(...),
            clock: $this->time->now(...),
            random: static fn (): float => 1.0,
        );
    }
}
