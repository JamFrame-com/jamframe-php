<?php

declare(strict_types=1);

namespace JamFrame\Tests;

use JamFrame\Client;
use JamFrame\Exception\RenderJobFailedException;
use JamFrame\Exception\SdkException;
use JamFrame\Exception\WaitTimeoutException;

final class RenderTest extends TestCase
{
    public function testRendersSynchronously(): void
    {
        $this->api->push(200, ['data' => Fixtures::renderResult(), 'warnings' => ['Unknown key: subtitle']]);
        $out = $this->client->render(['templateId' => 't', 'modifications' => ['title' => 'Hi'], 'async' => true]);
        self::assertSame('https://cdn.example.test/r/abc.png', $out['data']['content']);
        self::assertSame(['Unknown key: subtitle'], $out['warnings']);
        self::assertSame(['templateId' => 't', 'modifications' => ['title' => 'Hi']], $this->api->lastJson());
    }

    public function testWarningsAreAlwaysThere(): void
    {
        $this->api->push(200, ['data' => Fixtures::renderResult()]);
        self::assertSame([], $this->client->render(['templateId' => 't'])['warnings']);
    }

    public function testPollsAnMp4ThatTurnedIntoAJob(): void
    {
        $this->api->push(202, ['data' => ['jobId' => 'job_1', 'status' => 'running']]);
        $this->api->push(200, ['job' => Fixtures::renderJob('running')]);
        $this->api->push(200, ['job' => Fixtures::renderJob('succeeded', ['warnings' => ['w']])]);
        $seen = [];
        $out = $this->client->render(
            ['templateId' => 't', 'response' => ['format' => 'mp4']],
            onProgress: static function (array $job) use (&$seen): void {
                $seen[] = $job['status'];
            },
        );
        self::assertSame('https://cdn.example.test/r/v.mp4', $out['data']['content']);
        self::assertSame(['w'], $out['warnings']);
        self::assertSame(['running', 'succeeded'], $seen);
        self::assertSame('/v1/render-jobs/job_1', $this->api->lastPath());
        self::assertSame([1.0], $this->time->sleeps);
    }

    public function testRenderAsyncReturnsTheJob(): void
    {
        $this->api->push(202, ['data' => ['jobId' => 'job_9', 'status' => 'queued']]);
        $accepted = $this->client->renderAsync(['templateId' => 't', 'webhookUrl' => 'https://hooks.test/x']);
        self::assertSame(['jobId' => 'job_9', 'status' => 'queued'], $accepted);
        self::assertSame(['templateId' => 't', 'webhookUrl' => 'https://hooks.test/x', 'async' => true], $this->api->lastJson());
    }

    public function testRenderAsyncNeedsAJob(): void
    {
        $this->api->push(200, ['data' => Fixtures::renderResult()]);
        $this->expectException(SdkException::class);
        $this->client->renderAsync(['templateId' => 't']);
    }

    public function testRenderAndWaitBacksOff(): void
    {
        $this->api->push(202, ['data' => ['jobId' => 'job_1', 'status' => 'queued']]);
        for ($i = 0; $i < 6; $i++) {
            $this->api->push(200, ['job' => Fixtures::renderJob('running')]);
        }
        $this->api->push(200, ['job' => Fixtures::renderJob('succeeded')]);
        $job = $this->client->renderAndWait(['templateId' => 't']);
        self::assertSame('succeeded', $job['status']);
        self::assertSame(12, $job['result']['duration'] ?? null);
        self::assertSame([1.0, 1.5, 2.25, 3.375, 5.0, 5.0], $this->time->sleeps);
    }

    public function testAFailedJobThrows(): void
    {
        $this->api->push(200, ['job' => Fixtures::renderJob('failed')]);
        try {
            $this->client->renderJobs->wait('job_1');
            self::fail('no exception');
        } catch (RenderJobFailedException $e) {
            self::assertSame('INTERNAL', $e->errorCode);
            self::assertSame('The render failed', $e->getMessage());
            self::assertSame('job_1', $e->job['id']);
        }
    }

    public function testWaitingTooLongThrows(): void
    {
        $this->api = new MockTransport(static fn () => new \JamFrame\Http\Response(200, [], (string) json_encode(['job' => Fixtures::renderJob('running')])));
        $client = $this->makeClient(api: $this->api);
        try {
            $client->renderJobs->wait('job_1', timeout: 10);
            self::fail('no exception');
        } catch (WaitTimeoutException $e) {
            self::assertSame('job_1', $e->jobId);
            self::assertSame('running', $e->lastJob['status'] ?? null);
            self::assertStringContainsString('did not finish within 10 s', $e->getMessage());
        }
        self::assertEqualsWithDelta(10.0, array_sum($this->time->sleeps), 0.0001);
    }

    public function testFileUrls(): void
    {
        self::assertSame(['a'], Client::fileUrls('a'));
        self::assertSame([], Client::fileUrls(''));
        self::assertSame(['a', 'b'], Client::fileUrls(['a', 'b']));
        self::assertSame(['x', 'y1', 'y2'], Client::fileUrls([
            ['size' => 'original', 'name' => 'Original', 'width' => 1, 'height' => 1, 'pages' => [1], 'url' => 'x'],
            ['size' => 'story', 'name' => 'Story', 'width' => 1, 'height' => 1, 'pages' => [1, 2], 'urls' => ['y1', 'y2']],
        ]));
    }
}
