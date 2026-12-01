<?php

declare(strict_types=1);

namespace JamFrame\Tests;

use JamFrame\Exception\BadRequestException;
use JamFrame\Exception\InternalServerException;
use JamFrame\Exception\SdkException;
use JamFrame\RenderFile;

final class RenderFileTest extends TestCase
{
    /** PNG signature, a NUL byte and bytes that aren't UTF-8: the body must come back untouched. */
    private const PNG = "\x89PNG\r\n\x1a\n\x00\x00\x00\rIHDR\xff\xfe\x80";

    public function testReturnsTheBytesAndTheHeaders(): void
    {
        $this->api->push(200, self::PNG, [
            'content-type' => 'image/png',
            'content-disposition' => 'inline; filename="Jane-Doe-certificate.png"',
            'x-render-id' => 'rnd_7',
            'x-render-credits' => '1',
            'x-render-pages' => '2',
            'x-render-ms' => '812',
            'x-render-ai-credits' => '3',
            'x-render-warnings' => '["Unknown key: subtitle","Café → not found"]',
        ]);
        $file = $this->client->renderFile([
            'templateId' => 't',
            'response' => ['format' => 'png', 'includePages' => [2], 'name' => 'Jane Doe certificate'],
            'async' => true,
        ]);
        self::assertSame(self::PNG, $file->content);
        self::assertSame('image/png', $file->contentType);
        self::assertSame('Jane-Doe-certificate.png', $file->fileName);
        self::assertSame('rnd_7', $file->renderId);
        self::assertSame(1, $file->credits);
        self::assertSame([2], $file->pages);
        self::assertSame(812, $file->durationMs);
        self::assertSame(3, $file->aiCredits);
        self::assertSame(['Unknown key: subtitle', 'Café → not found'], $file->warnings);

        $request = $this->api->last();
        self::assertSame('POST', $request->method);
        self::assertSame('/v1/render', $this->api->lastPath());
        self::assertSame('*/*', $request->headers['Accept']);
        self::assertSame(
            ['templateId' => 't', 'response' => ['type' => 'file', 'format' => 'png', 'includePages' => [2], 'name' => 'Jane Doe certificate']],
            $this->api->lastJson(),
        );
    }

    public function testOptionalHeadersCanBeMissing(): void
    {
        $this->api->push(200, '%PDF-1.7', [
            'content-type' => 'application/pdf',
            'x-render-id' => 'rnd_8',
            'x-render-credits' => '2',
            'x-render-pages' => '1,2',
            'x-render-ms' => '1840',
        ]);
        // `type` is always "file" here, whatever was passed.
        $file = $this->client->renderFile(['templateId' => 't', 'response' => ['type' => 'url', 'format' => 'pdf']]);
        self::assertSame('%PDF-1.7', $file->content);
        self::assertSame('application/pdf', $file->contentType);
        self::assertNull($file->fileName);
        self::assertSame([1, 2], $file->pages);
        self::assertSame(2, $file->credits);
        self::assertNull($file->aiCredits);
        self::assertSame([], $file->warnings);
        self::assertSame(['templateId' => 't', 'response' => ['type' => 'file', 'format' => 'pdf']], $this->api->lastJson());
    }

    public function testSendsStorageAndAFailedUploadIsAWarning(): void
    {
        $warning = 'response.storage: the files weren\'t saved to "Invoices bucket": Access Denied. They are still in JamFrame.';
        $this->api->push(200, self::PNG, [
            'content-type' => 'image/png',
            'x-render-id' => 'rnd_9',
            'x-render-warnings' => json_encode([$warning], JSON_THROW_ON_ERROR),
        ]);
        $file = $this->client->renderFile(['templateId' => 't', 'response' => ['format' => 'png', 'storage' => ['connection' => 'sc_1', 'folder' => '']]]);
        self::assertSame(self::PNG, $file->content);
        self::assertSame([$warning], $file->warnings);
        self::assertSame(
            ['templateId' => 't', 'response' => ['type' => 'file', 'format' => 'png', 'storage' => ['connection' => 'sc_1', 'folder' => '']]],
            $this->api->lastJson(),
        );
    }

    public function testWithoutResponseOptions(): void
    {
        $this->api->push(200, self::PNG, ['content-type' => 'image/png', 'x-render-id' => 'r', 'x-render-pages' => '1']);
        $this->client->renderFile(['templateId' => 't']);
        self::assertSame('{"templateId":"t","response":{"type":"file"}}', $this->api->last()->body);
    }

    public function testAnErrorIsTheUsualException(): void
    {
        $this->api->push(400, [
            'error' => 'VALIDATION_ERROR',
            'message' => 'response.type "file" returns one file, and this render makes 3 images.',
            'detail' => ['field' => 'response.type'],
        ]);
        try {
            $this->client->renderFile(['templateId' => 't', 'response' => ['format' => 'png']]);
            self::fail('no exception');
        } catch (BadRequestException $e) {
            self::assertSame(400, $e->status);
            self::assertSame('VALIDATION_ERROR', $e->errorCode);
            self::assertStringStartsWith('response.type "file" returns one file', $e->getMessage());
            self::assertSame(['field' => 'response.type'], $e->detail);
        }
        self::assertCount(1, $this->api->requests);
    }

    public function testRetriesA429ButNeverA5xx(): void
    {
        $this->api->push(429, ['error' => 'RATE_LIMITED', 'message' => 'Slow down'], ['retry-after' => '2']);
        $this->api->push(200, self::PNG, ['content-type' => 'image/png', 'x-render-id' => 'r', 'x-render-pages' => '1']);
        self::assertSame(self::PNG, $this->client->renderFile(['templateId' => 't'])->content);
        self::assertSame([2.0], $this->time->sleeps);

        $this->api->push(502, ['error' => 'INTERNAL', 'message' => 'x']);
        $this->expectException(InternalServerException::class);
        try {
            $this->client->renderFile(['templateId' => 't']);
        } finally {
            self::assertCount(3, $this->api->requests);
        }
    }

    public function testRefusesAJsonAnswer(): void
    {
        $this->api->push(200, ['data' => Fixtures::renderResult()]);
        $this->expectException(SdkException::class);
        $this->expectExceptionMessage('Expected the file from POST /render, got HTTP 200 (application/json)');
        $this->client->renderFile(['templateId' => 't']);
    }

    public function testRefusesAJob(): void
    {
        $this->api->push(202, ['data' => ['jobId' => 'job_1', 'status' => 'queued']]);
        $this->expectException(SdkException::class);
        $this->expectExceptionMessage('got HTTP 202');
        $this->client->renderFile(['templateId' => 't']);
    }

    public function testRenderRefusesTypeFileBeforeSending(): void
    {
        try {
            $this->client->render(['templateId' => 't', 'response' => ['type' => 'file']]);
            self::fail('no exception');
        } catch (SdkException $e) {
            self::assertStringContainsString('renderFile()', $e->getMessage());
        }
        self::assertSame([], $this->api->requests);
    }

    public function testAWarningsHeaderThatIsNotJson(): void
    {
        $this->api->push(200, self::PNG, ['content-type' => 'image/png', 'x-render-warnings' => 'not json']);
        $file = $this->client->renderFile(['templateId' => 't']);
        self::assertSame(['not json'], $file->warnings);
        self::assertSame('', $file->renderId);
        self::assertSame([], $file->pages);
    }

    /** @return iterable<array{string|null, string|null}> */
    public static function dispositions(): iterable
    {
        yield ['inline; filename="invoice-1042.pdf"', 'invoice-1042.pdf'];
        yield ['attachment; filename=report.pdf', 'report.pdf'];
        yield ['inline; filename="a\"b.png"', 'a"b.png'];
        yield ["inline; filename*=UTF-8''caf%C3%A9.png", 'café.png'];
        yield ['inline; filename="../../etc/passwd"', 'passwd'];
        yield ['inline', null];
        yield ['', null];
        yield [null, null];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dispositions')]
    public function testReadsTheFileName(?string $header, ?string $expected): void
    {
        self::assertSame($expected, RenderFile::fileName($header));
    }
}
