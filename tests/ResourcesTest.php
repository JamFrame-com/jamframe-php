<?php

declare(strict_types=1);

namespace JamFrame\Tests;

use JamFrame\Exception\ApiException;
use JamFrame\Exception\DesignJobFailedException;
use JamFrame\Exception\NotFoundException;
use JamFrame\Exception\SdkException;
use JamFrame\Upload;

final class ResourcesTest extends TestCase
{
    public function testIteratesEveryPage(): void
    {
        $this->api->push(200, ['designs' => [Fixtures::design('a'), Fixtures::design('b')], 'pagination' => ['nextCursor' => 'c2', 'hasMore' => true]]);
        $this->api->push(200, ['designs' => [Fixtures::design('c')], 'pagination' => ['nextCursor' => null, 'hasMore' => false]]);
        $ids = [];
        foreach ($this->client->designs->iterate(['source' => 'library', 'limit' => 2]) as $design) {
            $ids[] = $design['id'];
        }
        self::assertSame(['a', 'b', 'c'], $ids);
        self::assertSame('/v1/designs?source=library&cursor=c2&limit=2', $this->api->lastPath());
    }

    public function testListsAndIteratesOneFolder(): void
    {
        $inFolder = static fn (string $id): array => Fixtures::design($id) + ['folder' => ['id' => 'fld_1', 'name' => 'Sunny Bakery']];
        $this->api->push(200, ['designs' => [$inFolder('a')], 'pagination' => ['nextCursor' => null, 'hasMore' => false]]);
        $page = $this->client->designs->list(['folder' => 'Sunny Bakery', 'q' => 'poster']);
        self::assertSame('Sunny Bakery', $page['designs'][0]['folder']['name'] ?? null);
        self::assertSame('/v1/designs?q=poster&folder=Sunny%20Bakery', $this->api->lastPath());

        $this->api->push(200, ['designs' => [$inFolder('a')], 'pagination' => ['nextCursor' => 'c2', 'hasMore' => true]]);
        $this->api->push(200, ['designs' => [$inFolder('b')], 'pagination' => ['nextCursor' => null, 'hasMore' => false]]);
        $designs = iterator_to_array($this->client->designs->iterate(['folder' => 'fld_1']), false);
        self::assertSame(['a', 'b'], array_column($designs, 'id'));
        self::assertSame('/v1/designs?folder=fld_1&cursor=c2', $this->api->lastPath());
    }

    public function testAFolderThatDoesNotExistIsNotFound(): void
    {
        $this->api->push(404, ['error' => 'NOT_FOUND', 'message' => 'No folder "Bakery" in this workspace. Its folders: "Sunny Bakery".']);
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('Its folders: "Sunny Bakery"');
        $this->client->designs->list(['folder' => 'Bakery']);
    }

    public function testDuplicatesWithANameAndFolderOrWithoutABody(): void
    {
        $this->api->push(201, ['design' => Fixtures::design('tpl_2')]);
        $copy = $this->client->designs->duplicate('tpl 1', ['name' => 'Spring menu', 'folder' => 'Sunny Bakery']);
        self::assertSame('tpl_2', $copy['id']);
        self::assertSame('POST', $this->api->last()->method);
        self::assertSame('/v1/designs/tpl%201/duplicate', $this->api->lastPath());
        self::assertSame(['name' => 'Spring menu', 'folder' => 'Sunny Bakery'], $this->api->lastJson());

        // An empty object would be refused, so nothing is sent.
        $this->api->push(201, ['design' => Fixtures::design('tpl_3')]);
        $this->client->designs->duplicate('tpl_1');
        self::assertNull($this->api->last()->body);

        $this->api->push(201, ['design' => Fixtures::design('tpl_4')]);
        $this->client->designs->duplicate('tpl_1', ['folder' => null]);
        self::assertSame(['folder' => null], $this->api->lastJson());
    }

    public function testRenamesMovesAndDeletesATemplate(): void
    {
        $this->api->push(200, ['design' => Fixtures::design('tpl_1')]);
        self::assertSame('tpl_1', $this->client->designs->update('tpl_1', ['name' => 'Summer menu'])['id']);
        self::assertSame('PATCH', $this->api->last()->method);
        self::assertSame(['name' => 'Summer menu'], $this->api->lastJson());

        $this->api->push(200, ['design' => Fixtures::design('tpl_1')]);
        $this->client->designs->update('tpl_1', ['folder' => null]);
        self::assertSame(['folder' => null], $this->api->lastJson());

        $this->api->push(204);
        $this->client->designs->delete('tpl_1');
        self::assertSame('DELETE', $this->api->last()->method);
        self::assertSame('/v1/designs/tpl_1', $this->api->lastPath());
    }

    public function testOnlyChangesThatAreSafeToRepeatAreRetried(): void
    {
        $retried = [
            fn () => $this->client->designs->update('t', ['name' => 'n']),
            fn () => $this->client->designs->delete('t'),
            fn () => $this->client->assets->update('a', ['name' => 'n']),
            fn () => $this->client->assets->delete('a'),
        ];
        $sentOnce = [
            fn () => $this->client->designs->duplicate('t'),
            fn () => $this->client->assets->upload(['url' => 'https://example.test/logo.png']),
            fn () => $this->client->assets->createColor(['hex' => '#e11d48']),
            fn () => $this->client->social->posts->update('p', ['caption' => 'c']),
        ];
        foreach ([[$retried, 3], [$sentOnce, 1]] as [$calls, $expected]) {
            foreach ($calls as $i => $call) {
                $before = count($this->api->requests);
                for ($n = 0; $n < $expected; $n++) {
                    $this->api->push(502, ['error' => 'BAD_GATEWAY', 'message' => 'Bad gateway']);
                }
                try {
                    $call();
                    self::fail('no exception');
                } catch (ApiException $e) {
                    self::assertSame(502, $e->status);
                }
                self::assertCount($before + $expected, $this->api->requests, "call {$i}");
            }
        }
    }

    public function testListsAndIteratesTheBrandLibrary(): void
    {
        $this->api->push(200, ['assets' => [self::asset()], 'pagination' => ['nextCursor' => 'ast_1', 'hasMore' => true]]);
        $page = $this->client->assets->list(['kind' => 'image', 'tag' => 'logo', 'q' => 'white', 'limit' => 1]);
        self::assertSame('Logo', $page['assets'][0]['name']);
        self::assertSame('/v1/assets?kind=image&tag=logo&q=white&limit=1', $this->api->lastPath());

        $this->api->push(200, ['assets' => [self::asset()], 'pagination' => ['nextCursor' => 'ast_1', 'hasMore' => true]]);
        $this->api->push(200, ['assets' => [self::asset(['id' => 'ast_2'])], 'pagination' => ['nextCursor' => null, 'hasMore' => false]]);
        $assets = iterator_to_array($this->client->assets->iterate(['tag' => 'logo']), false);
        self::assertSame(['ast_1', 'ast_2'], array_column($assets, 'id'));
        self::assertSame('/v1/assets?tag=logo&cursor=ast_1', $this->api->lastPath());
    }

    public function testAddsAnAssetFromAUrlAndFromAFile(): void
    {
        $this->api->push(201, ['asset' => self::asset()]);
        $asset = $this->client->assets->upload(['url' => 'https://example.test/logo.png', 'name' => 'Logo', 'tags' => ['logo', 'acme.com']]);
        self::assertSame('ast_1', $asset['id']);
        self::assertSame('/v1/assets/upload', $this->api->lastPath());
        self::assertSame(['url' => 'https://example.test/logo.png', 'name' => 'Logo', 'tags' => ['logo', 'acme.com']], $this->api->lastJson());

        $this->api->push(201, ['asset' => self::asset(['kind' => 'font', 'family' => 'Acme', 'weight' => 700, 'style' => null])]);
        $font = $this->client->assets->upload(['file' => Upload::fromString('FONTDATA', 'acme.woff2'), 'kind' => 'font', 'family' => 'Acme', 'weight' => 700, 'tags' => ['logo', 'acme.com']]);
        self::assertSame('Acme', $font['family'] ?? null);
        $body = (string) $this->api->last()->body;
        self::assertStringContainsString("name=\"tags\"\r\n\r\nlogo,acme.com\r\n", $body);
        self::assertStringContainsString("name=\"weight\"\r\n\r\n700\r\n", $body);
        self::assertStringContainsString('name="file"; filename="acme.woff2"', $body);
        self::assertStringContainsString("\r\n\r\nFONTDATA\r\n", $body);
    }

    public function testAddsAColorAndGetsChangesAndDeletesAnAsset(): void
    {
        $this->api->push(201, ['asset' => self::asset(['kind' => 'color', 'url' => '#e11d48', 'hex' => '#e11d48'])]);
        $color = $this->client->assets->createColor(['hex' => '#e11d48', 'name' => 'Brand red']);
        self::assertSame('#e11d48', $color['hex'] ?? null);
        self::assertSame('/v1/assets/colors', $this->api->lastPath());
        self::assertSame(['hex' => '#e11d48', 'name' => 'Brand red'], $this->api->lastJson());

        $this->api->push(200, ['asset' => self::asset()]);
        self::assertSame('image', $this->client->assets->get('ast_1')['kind']);

        $this->api->push(200, ['asset' => self::asset(['tags' => []])]);
        self::assertSame([], $this->client->assets->update('ast_1', ['tags' => []])['tags']);
        self::assertSame('PATCH', $this->api->last()->method);
        self::assertSame('{"tags":[]}', $this->api->last()->body);

        $this->api->push(204);
        $this->client->assets->delete('ast_1');
        self::assertSame('DELETE', $this->api->last()->method);
        self::assertSame('/v1/assets/ast_1', $this->api->lastPath());
    }

    /**
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    private static function asset(array $fields = []): array
    {
        return $fields + ['id' => 'ast_1', 'kind' => 'image', 'name' => 'Logo', 'url' => 'https://cdn.example.test/logo.png', 'mimeType' => 'image/png', 'size' => 10, 'tags' => ['logo'], 'meta' => null];
    }

    public function testChangesAScheduledPostAndTakesItsTimeOffWithNull(): void
    {
        $this->api->push(200, ['post' => ['id' => 'post_1'], 'checks' => []]);
        $changed = $this->client->social->posts->update('post_1', ['scheduledAt' => '2026-11-12T09:00', 'timezone' => 'Europe/Paris']);
        self::assertSame('post_1', $changed['post']['id']);
        self::assertSame([], $changed['checks']);
        self::assertSame('PATCH', $this->api->last()->method);
        self::assertSame('/v1/social/posts/post_1', $this->api->lastPath());
        self::assertSame(['scheduledAt' => '2026-11-12T09:00', 'timezone' => 'Europe/Paris'], $this->api->lastJson());

        $this->api->push(200, ['post' => ['id' => 'post_1'], 'checks' => []]);
        $this->client->social->posts->update('post_1', ['scheduledAt' => null]);
        self::assertSame('{"scheduledAt":null}', $this->api->last()->body);
    }

    public function testEveryIteratorPages(): void
    {
        $page = static fn (string $key): array => [$key => [['id' => '1']], 'pagination' => ['nextCursor' => null, 'hasMore' => false]];
        $this->api->push(200, $page('renders') + ['totals' => []]);
        self::assertCount(1, iterator_to_array($this->client->renders->iterate(['status' => 'failed'])));
        $this->api->push(200, $page('posts'));
        self::assertCount(1, iterator_to_array($this->client->social->posts->iterate(['status' => 'attention'])));
        $this->api->push(200, $page('runs'));
        self::assertCount(1, iterator_to_array($this->client->workflows->runs->iterate('w1')));
        self::assertSame('/v1/workflows/w1/runs', $this->api->lastPath());
        $this->api->push(200, $page('subscriptions'));
        self::assertCount(1, iterator_to_array($this->client->webhooks->subscriptions->iterate()));
    }

    public function testListsStorageConnections(): void
    {
        $drive = Fixtures::storageConnection([
            'id' => 'sc_2',
            'name' => 'Team Drive',
            'provider' => 'google_drive',
            'folder' => 'JamFrame renders',
            'googleAccount' => ['id' => 'wc_1', 'email' => 'team@example.com', 'status' => 'active'],
        ]);
        unset($drive['bucket'], $drive['region'], $drive['accessKeyId'], $drive['secretTail']);
        $this->api->push(200, ['connections' => [Fixtures::storageConnection(), $drive]]);
        $connections = $this->client->storageConnections->list();
        self::assertSame([Fixtures::storageConnection(), $drive], $connections);
        self::assertSame('google_drive', $connections[1]['provider']);
        self::assertSame('team@example.com', $connections[1]['googleAccount']['email'] ?? null);
        self::assertSame('GET', $this->api->last()->method);
        self::assertSame('/v1/storage-connections', $this->api->lastPath());
    }

    public function testGetsAStorageConnection(): void
    {
        $this->api->push(200, ['connection' => Fixtures::storageConnection()]);
        $connection = $this->client->storageConnections->get('sc 1');
        self::assertSame('sc_1', $connection['id']);
        self::assertSame('acme-invoices', $connection['bucket'] ?? null);
        self::assertNull($connection['lastUsedAt']);
        self::assertSame('GET', $this->api->last()->method);
        self::assertSame('/v1/storage-connections/sc%201', $this->api->lastPath());
    }

    public function testAnUnknownStorageConnectionIsNotFound(): void
    {
        $this->api->push(404, ['error' => 'NOT_FOUND', 'message' => 'Storage connection nope not found in this workspace']);
        try {
            $this->client->storageConnections->get('nope');
            self::fail('no exception');
        } catch (NotFoundException $e) {
            self::assertSame(404, $e->status);
            self::assertSame('NOT_FOUND', $e->errorCode);
            self::assertSame('Storage connection nope not found in this workspace', $e->getMessage());
        }
        self::assertCount(1, $this->api->requests);
    }

    public function testGenerateReturnsADesignThatIsReady(): void
    {
        $this->api->push(200, ['data' => Fixtures::generateJob('succeeded')]);
        $job = $this->client->designs->generate(['prompt' => 'A sale post', 'async' => true, 'webhookUrl' => 'https://x.test']);
        self::assertSame('tpl_new', $job['design']['id']);
        self::assertSame(['prompt' => 'A sale post'], $this->api->lastJson());
    }

    public function testGeneratePollsPastTheApisWait(): void
    {
        $this->api->push(202, ['data' => Fixtures::generateJob('running')]);
        $this->api->push(200, ['data' => Fixtures::generateJob('running')]);
        $this->api->push(200, ['data' => Fixtures::generateJob('succeeded')]);
        $job = $this->client->designs->generate(['prompt' => 'p']);
        self::assertSame('https://app.example.test/editor/tpl_new', $job['design']['editorUrl'] ?? null);
        self::assertSame('/v1/designs/generate/gen_1', $this->api->lastPath());
    }

    public function testAFailedGenerationThrows(): void
    {
        $this->api->push(200, ['data' => Fixtures::generateJob('failed')]);
        try {
            $this->client->designs->generate(['prompt' => 'p']);
            self::fail('no exception');
        } catch (DesignJobFailedException $e) {
            self::assertSame('AI_BAD_OUTPUT', $e->errorCode);
            self::assertSame('gen_1', $e->job['jobId']);
        }
    }

    public function testGenerateAsync(): void
    {
        $this->api->push(202, ['data' => ['jobId' => 'gen_2', 'status' => 'running']]);
        self::assertSame(['jobId' => 'gen_2', 'status' => 'running'], $this->client->designs->generateAsync(['prompt' => 'p', 'webhookUrl' => 'https://x.test']));
        self::assertSame(['prompt' => 'p', 'webhookUrl' => 'https://x.test', 'async' => true], $this->api->lastJson());
    }

    public function testAnalyticsJoinsLists(): void
    {
        $this->api->push(200, ['range' => []]);
        $this->client->social->analytics->daily(['from' => '2026-10-01', 'platform' => ['instagram', 'linkedin'], 'accountId' => 'a1']);
        self::assertSame('/v1/social/analytics/daily?from=2026-10-01&platform=instagram%2Clinkedin&accountId=a1', $this->api->lastPath());
    }

    public function testRetryWithATarget(): void
    {
        $this->api->push(200, ['post' => ['id' => 'p']]);
        $this->client->social->posts->retry('p', 't1');
        self::assertSame(['targetId' => 't1'], $this->api->lastJson());
    }

    public function testWorkflowRunAndWait(): void
    {
        $run = ['id' => 'run_1', 'workflowId' => 'w1', 'status' => 'queued'];
        $this->api->push(202, ['run' => $run]);
        $this->api->push(200, ['run' => ['status' => 'running'] + $run + ['rows' => []]]);
        $this->api->push(200, ['run' => ['status' => 'partial'] + $run + ['rows' => [['index' => 0]]]]);
        $done = $this->client->workflows->runAndWait('w1', ['maxRows' => 2]);
        self::assertSame('partial', $done['status']);
        self::assertSame('/v1/workflows/w1/runs/run_1', $this->api->lastPath());
        self::assertSame(['maxRows' => 2], json_decode((string) $this->api->requests[0]->body, true));
    }

    public function testRotateWebhookUrlAndDelete(): void
    {
        $this->api->push(200, ['webhookUrl' => 'https://api.example.test/hooks/w/abc']);
        self::assertSame('https://api.example.test/hooks/w/abc', $this->client->workflows->rotateWebhookUrl('w1'));
        $this->api->push(204);
        $this->client->workflows->delete('w1');
        self::assertSame('DELETE', $this->api->last()->method);
    }

    public function testWebhookSubscriptionTestSendsTheEventType(): void
    {
        $this->api->push(202, ['delivery' => [], 'sample' => []]);
        $this->client->webhooks->subscriptions->test('s1', 'render.completed');
        self::assertSame(['eventType' => 'render.completed'], $this->api->lastJson());
        $this->api->push(202, ['delivery' => [], 'sample' => []]);
        $this->client->webhooks->subscriptions->test('s1');
        self::assertSame('{}', $this->api->last()->body);
    }

    public function testRemoveBackgroundFromAUrl(): void
    {
        $this->api->push(200, ['url' => 'https://cdn.example.test/cut.png']);
        $this->client->ai->removeBackground(['url' => 'https://example.test/p.jpg', 'name' => 'Product']);
        self::assertSame(['url' => 'https://example.test/p.jpg', 'name' => 'Product'], $this->api->lastJson());
    }

    public function testRemoveBackgroundUploadsAFile(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'jf');
        self::assertIsString($path);
        rename($path, $path . '.png');
        $path .= '.png';
        file_put_contents($path, "\x89PNG-bytes");
        try {
            $this->api->push(200, ['url' => 'https://cdn.example.test/cut.png']);
            $this->client->ai->removeBackground(['file' => $path, 'name' => 'Product']);
            $request = $this->api->last();
            self::assertMatchesRegularExpression('#^multipart/form-data; boundary=(\S+)$#', $request->headers['Content-Type']);
            $body = (string) $request->body;
            self::assertStringContainsString("name=\"name\"\r\n\r\nProduct\r\n", $body);
            self::assertStringContainsString('name="file"; filename="' . basename($path) . "\"\r\nContent-Type: image/png\r\n\r\n\x89PNG-bytes\r\n", $body);
        } finally {
            unlink($path);
        }
    }

    public function testTranscribeUploadsBytesWithItsOptions(): void
    {
        $this->api->push(200, ['text' => 'hi', 'cues' => []]);
        // A null field is left out (PHPStan says language can't be null; PHP callers may still pass it).
        // @phpstan-ignore argument.type
        $this->client->ai->transcribe(['file' => Upload::fromString('ID3', 'voice.mp3'), 'style' => 'short', 'words' => true, 'start' => 1.5, 'language' => null]);
        $body = (string) $this->api->last()->body;
        self::assertStringContainsString("name=\"style\"\r\n\r\nshort\r\n", $body);
        self::assertStringContainsString("name=\"words\"\r\n\r\ntrue\r\n", $body);
        self::assertStringContainsString("name=\"start\"\r\n\r\n1.5\r\n", $body);
        self::assertStringNotContainsString('name="language"', $body);
        self::assertStringContainsString("filename=\"voice.mp3\"\r\nContent-Type: audio/mpeg\r\n\r\nID3\r\n", $body);
    }

    public function testTranscribeFromAStreamAndFromAUrl(): void
    {
        $stream = fopen('php://memory', 'r+');
        self::assertIsResource($stream);
        fwrite($stream, 'RIFF');
        rewind($stream);
        $this->api->push(200, []);
        $this->client->ai->transcribe(['file' => $stream, 'filename' => 'a.wav']);
        self::assertStringContainsString("filename=\"a.wav\"\r\nContent-Type: audio/wav\r\n\r\nRIFF\r\n", (string) $this->api->last()->body);

        $this->api->push(200, []);
        $this->client->ai->transcribe(['url' => 'https://example.test/a.mp3', 'maxLines' => 1]);
        self::assertSame(['url' => 'https://example.test/a.mp3', 'maxLines' => 1], $this->api->lastJson());
    }

    public function testAMissingFileIsAClearError(): void
    {
        $this->expectException(SdkException::class);
        $this->expectExceptionMessage('Not a readable file');
        $this->client->ai->removeBackground(['file' => '/nope/missing.png']);
    }

    public function testNeedsAUrlOrAFile(): void
    {
        $this->expectException(SdkException::class);
        $this->client->ai->transcribe(['style' => 'short']);
    }
}
