<?php

declare(strict_types=1);

namespace JamFrame\Tests;

use JamFrame\Client;
use JamFrame\Exception\ConflictException;
use JamFrame\Exception\RenderJobCanceledException;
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

    public function testSendsATablesRowsAsGiven(): void
    {
        $this->api->push(200, ['data' => Fixtures::renderResult(['format' => 'pdf'])]);
        $items = [
            ['description' => 'Menu board redesign', 'qty' => 1, 'rate' => 450],
            ['_row' => 'group', 'description' => 'Photos'],
            ['description' => 'Retouching', '_indent' => 1, 'qty' => 30, 'rate' => 8],
            ['Rush fee', 1, 150, null],
        ];
        $this->client->render(['templateId' => 'doc-invoice', 'modifications' => ['items' => $items, 'currency' => 'EUR'], 'response' => ['format' => 'pdf']]);
        self::assertSame(
            '{"templateId":"doc-invoice","modifications":{"items":[{"description":"Menu board redesign","qty":1,"rate":450},{"_row":"group","description":"Photos"},{"description":"Retouching","_indent":1,"qty":30,"rate":8},["Rush fee",1,150,null]],"currency":"EUR"},"response":{"format":"pdf"}}',
            (string) $this->api->last()->body,
        );
        // An empty list stays a list (it empties the table), not an object.
        $this->api->push(200, ['data' => Fixtures::renderResult()]);
        $this->client->render(['templateId' => 'doc-invoice', 'modifications' => ['items' => []]]);
        self::assertSame('{"templateId":"doc-invoice","modifications":{"items":[]}}', (string) $this->api->last()->body);
    }

    public function testSendsStorageAndReadsWhatWasSaved(): void
    {
        $this->api->push(200, ['data' => Fixtures::renderResult(['format' => 'pdf', 'name' => 'Invoice-1042', 'storage' => Fixtures::storageResult()])]);
        $out = $this->client->render([
            'templateId' => 't',
            'response' => ['format' => 'pdf', 'name' => 'Invoice 1042', 'storage' => ['connection' => 'sc_1', 'folder' => 'invoices/2026']],
        ]);
        self::assertSame(Fixtures::storageResult(), $out['data']['storage'] ?? null);
        self::assertSame(
            ['templateId' => 't', 'response' => ['format' => 'pdf', 'name' => 'Invoice 1042', 'storage' => ['connection' => 'sc_1', 'folder' => 'invoices/2026']]],
            $this->api->lastJson(),
        );
    }

    public function testAFailedUploadIsAWarningNotAnError(): void
    {
        $storage = ['connection' => 'sc_9', 'provider' => null, 'status' => 'failed', 'files' => [], 'error' => 'The storage connection was deleted'];
        $warning = "response.storage: the files weren't saved to your storage: The storage connection was deleted. They are still in JamFrame.";
        $this->api->push(200, ['data' => Fixtures::renderResult(['storage' => $storage]), 'warnings' => [$warning]]);
        $out = $this->client->render(['templateId' => 't', 'response' => ['storage' => ['connection' => 'sc_9']]]);
        $saved = $out['data']['storage'] ?? null;
        self::assertNotNull($saved);
        self::assertSame('failed', $saved['status']);
        self::assertNull($saved['provider']);
        self::assertSame('The storage connection was deleted', $saved['error'] ?? null);
        self::assertSame([$warning], $out['warnings']);
    }

    public function testAJobResultHasTheStorageToo(): void
    {
        $storage = ['connection' => 'sc_2', 'provider' => 'google_drive', 'status' => 'succeeded', 'files' => [['path' => 'JamFrame renders/Promo.mp4', 'url' => 'https://drive.google.com/file/d/abc/view']]];
        $result = Fixtures::renderResult(['format' => 'mp4', 'content' => 'https://cdn.example.test/r/v.mp4', 'storage' => $storage]);
        $this->api->push(202, ['data' => ['jobId' => 'job_1', 'status' => 'queued']]);
        $this->api->push(200, ['job' => Fixtures::renderJob('succeeded', ['result' => $result])]);
        $job = $this->client->renderAndWait(['templateId' => 't', 'response' => ['format' => 'mp4', 'storage' => ['connection' => 'sc_2']]]);
        self::assertSame($storage, $job['result']['storage'] ?? null);
        $sent = json_decode((string) $this->api->requests[0]->body, true);
        self::assertSame(['templateId' => 't', 'response' => ['format' => 'mp4', 'storage' => ['connection' => 'sc_2']], 'async' => true], $sent);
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
        $accepted = $this->client->renderAsync(['templateId' => 't', 'webhookUrl' => 'https://hooks.test/x', 'tag' => 'order-1042']);
        self::assertSame(['jobId' => 'job_9', 'status' => 'queued'], $accepted);
        self::assertSame(['templateId' => 't', 'webhookUrl' => 'https://hooks.test/x', 'tag' => 'order-1042', 'async' => true], $this->api->lastJson());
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

    public function testACanceledJobThrows(): void
    {
        $this->api->push(200, ['job' => Fixtures::renderJob('canceled', ['tag' => 'order-1042'])]);
        try {
            $this->client->renderJobs->wait('job_1');
            self::fail('no exception');
        } catch (RenderJobCanceledException $e) {
            self::assertSame('The render job was canceled. No credits were charged.', $e->getMessage());
            self::assertSame('canceled', $e->job['status']);
            self::assertSame('order-1042', $e->job['tag']);
        }
        self::assertSame([], $this->time->sleeps);
    }

    public function testRenderAndWaitStopsWhenTheJobIsCanceled(): void
    {
        $this->api->push(202, ['data' => ['jobId' => 'job_1', 'status' => 'queued']]);
        $this->api->push(200, ['job' => Fixtures::renderJob('queued')]);
        $this->api->push(200, ['job' => Fixtures::renderJob('canceled')]);
        $this->expectException(RenderJobCanceledException::class);
        try {
            $this->client->renderAndWait(['templateId' => 't']);
        } finally {
            self::assertCount(3, $this->api->requests);
            self::assertSame([1.0], $this->time->sleeps);
        }
    }

    public function testAnUnknownStatusEndsTheWait(): void
    {
        $this->api->push(200, ['job' => Fixtures::renderJob('paused')]);
        try {
            $this->client->renderJobs->wait('job_1');
            self::fail('no exception');
        } catch (SdkException $e) {
            self::assertNotInstanceOf(WaitTimeoutException::class, $e);
            self::assertSame('Render job job_1 has an unknown status: "paused". A newer version of this SDK may know it.', $e->getMessage());
        }
        self::assertCount(1, $this->api->requests);
        self::assertSame([], $this->time->sleeps);
    }

    public function testRenderStopsOnAnUnknownStatusToo(): void
    {
        $this->api->push(202, ['data' => ['jobId' => 'job_1', 'status' => 'running']]);
        $this->api->push(200, ['job' => Fixtures::renderJob('archived')]);
        $this->expectException(SdkException::class);
        $this->expectExceptionMessage('unknown status: "archived"');
        $this->client->render(['templateId' => 't', 'response' => ['format' => 'mp4']]);
    }

    public function testListsRenderJobs(): void
    {
        $this->api->push(200, ['jobs' => [Fixtures::renderJob('queued', ['tag' => 'order-1042'])], 'pagination' => ['nextCursor' => null, 'hasMore' => false]]);
        $page = $this->client->renderJobs->list(['status' => 'queued', 'limit' => 10]);
        self::assertSame('order-1042', $page['jobs'][0]['tag']);
        self::assertFalse($page['pagination']['hasMore']);
        self::assertSame('GET', $this->api->last()->method);
        self::assertSame('/v1/render-jobs?status=queued&limit=10', $this->api->lastPath());
    }

    public function testIteratesEveryRenderJob(): void
    {
        $this->api->push(200, ['jobs' => [Fixtures::renderJob('failed', ['id' => 'a']), Fixtures::renderJob('failed', ['id' => 'b'])], 'pagination' => ['nextCursor' => 'c2', 'hasMore' => true]]);
        $this->api->push(200, ['jobs' => [Fixtures::renderJob('failed', ['id' => 'c'])], 'pagination' => ['nextCursor' => null, 'hasMore' => false]]);
        $ids = [];
        foreach ($this->client->renderJobs->iterate(['status' => 'failed', 'cursor' => 'ignored']) as $job) {
            $ids[] = $job['id'];
        }
        self::assertSame(['a', 'b', 'c'], $ids);
        self::assertSame('https://api.example.test/v1/render-jobs?status=failed', $this->api->requests[0]->url);
        self::assertSame('/v1/render-jobs?status=failed&cursor=c2', $this->api->lastPath());
    }

    public function testCancelsAQueuedJob(): void
    {
        $this->api->push(200, ['job' => Fixtures::renderJob('canceled')]);
        $job = $this->client->renderJobs->cancel('job 1');
        self::assertSame('canceled', $job['status']);
        self::assertNull($job['result']);
        self::assertSame('POST', $this->api->last()->method);
        self::assertSame('/v1/render-jobs/job%201/cancel', $this->api->lastPath());
        self::assertNull($this->api->last()->body);
    }

    public function testCancelingAJobThatStartedIsAConflict(): void
    {
        $this->api->push(409, ['error' => 'CONFLICT', 'message' => 'The render job already started (running)']);
        try {
            $this->client->renderJobs->cancel('job_1');
            self::fail('no exception');
        } catch (ConflictException $e) {
            self::assertSame(409, $e->status);
            self::assertSame('CONFLICT', $e->errorCode);
            self::assertSame('The render job already started (running)', $e->getMessage());
        }
        self::assertCount(1, $this->api->requests);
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
