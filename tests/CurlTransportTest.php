<?php

declare(strict_types=1);

namespace JamFrame\Tests;

use JamFrame\Client;
use JamFrame\Exception\ApiConnectionException;
use JamFrame\Exception\ApiTimeoutException;
use JamFrame\Exception\NotFoundException;
use JamFrame\Exception\RateLimitException;
use JamFrame\Http\CurlTransport;
use JamFrame\RequestOptions;
use JamFrame\Upload;

/** The real curl transport against PHP's built-in web server. */
final class CurlTransportTest extends \PHPUnit\Framework\TestCase
{
    /** @var resource|null */
    private static $server = null;
    private static int $port = 0;

    public static function setUpBeforeClass(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::assertIsResource($socket);
        $name = (string) stream_socket_get_name($socket, false);
        fclose($socket);
        self::$port = (int) substr($name, (int) strrpos($name, ':') + 1);
        $command = [PHP_BINARY, '-S', '127.0.0.1:' . self::$port, __DIR__ . '/server/router.php'];
        $process = proc_open($command, [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
        self::assertIsResource($process);
        self::$server = $process;
        for ($i = 0; $i < 100; $i++) {
            $probe = @fsockopen('127.0.0.1', self::$port);
            if ($probe !== false) {
                fclose($probe);
                return;
            }
            usleep(50_000);
        }
        self::fail('the test server did not start');
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$server !== null) {
            proc_terminate(self::$server);
            proc_close(self::$server);
            self::$server = null;
        }
    }

    private function client(int $maxRetries = 0): Client
    {
        return new Client(apiKey: 'jf_live_curl', baseUrl: 'http://127.0.0.1:' . self::$port, maxRetries: $maxRetries, transport: new CurlTransport());
    }

    /** @return array<string, mixed> */
    private static function echoed(mixed $data): array
    {
        self::assertIsArray($data);
        /** @var array<string, mixed> $data */
        return $data;
    }

    public function testSendsJsonAndReadsTheAnswer(): void
    {
        $res = $this->client()->request('POST', '/render', query: ['a' => 'b c'], body: ['templateId' => 't', 'modifications' => []]);
        $echo = self::echoed($res->data);
        self::assertSame(200, $res->status);
        self::assertSame('yes', $res->headers['x-echo']);
        self::assertSame('POST', $echo['method']);
        self::assertSame('/v1/render?a=b%20c', $echo['uri']);
        self::assertSame('{"templateId":"t","modifications":{}}', $echo['body']);
        self::assertIsArray($echo['headers']);
        self::assertSame('Bearer jf_live_curl', $echo['headers']['authorization']);
        self::assertSame('application/json', $echo['headers']['content-type']);
        self::assertIsString($echo['headers']['user-agent']);
        self::assertStringStartsWith('jamframe-php/', $echo['headers']['user-agent']);
    }

    public function testSendsAMultipartUpload(): void
    {
        $res = $this->client()->request('POST', '/images/remove-background', idempotent: false, multipart: new \JamFrame\Http\Multipart(
            Upload::fromString(str_repeat('x', 2048), 'photo.jpg'),
            ['name' => 'Product'],
        ));
        $echo = self::echoed($res->data);
        self::assertSame(['name' => 'Product'], $echo['post']);
        self::assertSame(['file' => ['name' => 'photo.jpg', 'type' => 'image/jpeg', 'size' => 2048]], $echo['files']);
    }

    public function testPatchAndDelete(): void
    {
        $client = $this->client();
        self::assertSame('PATCH', self::echoed($client->request('PATCH', '/workflows/w', body: ['name' => 'n'])->data)['method']);
        self::assertSame('DELETE', self::echoed($client->request('DELETE', '/workflows/w')->data)['method']);
    }

    public function testReadsAFileAnswer(): void
    {
        $file = $this->client()->renderFile(['templateId' => 't', 'response' => ['format' => 'png']]);
        $body = '{"templateId":"t","response":{"type":"file","format":"png"}}';
        self::assertSame("\x89PNG\r\n\x1a\n\x00\xff" . $body, $file->content);
        self::assertSame('image/png', $file->contentType);
        self::assertSame('echo.png', $file->fileName);
        self::assertSame('rnd_curl', $file->renderId);
        self::assertSame(1, $file->credits);
        self::assertSame([3], $file->pages);
        self::assertSame(42, $file->durationMs);
        self::assertNull($file->aiCredits);
        self::assertSame(['Café'], $file->warnings);
    }

    public function testAFileRequestThatFailsIsAnApiError(): void
    {
        try {
            $this->client()->renderFile(['templateId' => 'missing']);
            self::fail('no exception');
        } catch (NotFoundException $e) {
            self::assertSame('NOT_FOUND', $e->errorCode);
            self::assertSame('Template missing not found', $e->getMessage());
        }
    }

    public function testMapsErrors(): void
    {
        try {
            $this->client()->request('GET', '/limited');
            self::fail('no exception');
        } catch (RateLimitException $e) {
            self::assertSame(0.0, $e->retryAfter);
            self::assertSame('RATE_LIMITED', $e->errorCode);
        }
    }

    public function testTimesOut(): void
    {
        $this->expectException(ApiTimeoutException::class);
        $this->client()->request('GET', '/slow', options: new RequestOptions(timeout: 0.5));
    }

    public function testAConnectionThatIsRefused(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::assertIsResource($socket);
        $name = (string) stream_socket_get_name($socket, false);
        fclose($socket);
        $client = new Client(apiKey: 'k', baseUrl: 'http://' . $name, maxRetries: 0, transport: new CurlTransport());
        try {
            $client->whoami();
            self::fail('no exception');
        } catch (ApiConnectionException $e) {
            self::assertNotInstanceOf(ApiTimeoutException::class, $e);
            self::assertStringContainsString('POST http://' . $name . '/v1/auth failed', $e->getMessage());
        }
    }

    public function testReusesTheHandle(): void
    {
        $client = $this->client();
        for ($i = 0; $i < 3; $i++) {
            self::assertSame('GET', self::echoed($client->request('GET', '/designs')->data)['method']);
        }
    }
}
