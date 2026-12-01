<?php

declare(strict_types=1);

namespace JamFrame\Tests;

use JamFrame\Brand;
use JamFrame\Client;
use JamFrame\Exception\ApiException;
use JamFrame\Exception\AuthenticationException;
use JamFrame\Exception\BadRequestException;
use JamFrame\Exception\ConflictException;
use JamFrame\Exception\InternalServerException;
use JamFrame\Exception\NotFoundException;
use JamFrame\Exception\PaymentRequiredException;
use JamFrame\Exception\PermissionDeniedException;
use JamFrame\Exception\RateLimitException;
use JamFrame\Exception\SdkException;
use JamFrame\Exception\UnprocessableEntityException;
use JamFrame\RequestOptions;
use PHPUnit\Framework\Attributes\DataProvider;

final class ClientTest extends TestCase
{
    public function testSendsTheKeyTheUserAgentAndJson(): void
    {
        $this->api->push(200, ['username' => 'Ada', 'workspaceId' => 'ws_1']);
        $me = $this->client->whoami();
        self::assertSame('Ada', $me['username']);
        $request = $this->api->last();
        self::assertSame('POST', $request->method);
        self::assertSame('https://api.example.test/v1/auth', $request->url);
        self::assertSame('Bearer jf_live_test', $request->headers['Authorization']);
        self::assertSame('application/json', $request->headers['Accept']);
        self::assertStringStartsWith(Brand::USER_AGENT_PREFIX . '/' . Client::VERSION . ' php/', $request->headers['User-Agent']);
        self::assertNull($request->body);
        self::assertSame(120.0, $request->timeout);
    }

    public function testUserAgentPrefixAndDefaultHeaders(): void
    {
        $client = new Client(apiKey: 'k', baseUrl: 'https://x.test', userAgent: 'my-app/1.2', defaultHeaders: ['X-Trace' => 't1'], transport: $this->api);
        $this->api->push(200, ['username' => 'u']);
        $client->whoami();
        self::assertStringStartsWith('my-app/1.2 ' . Brand::USER_AGENT_PREFIX . '/', $this->api->last()->headers['User-Agent']);
        self::assertSame('t1', $this->api->last()->headers['X-Trace']);
    }

    /** @return iterable<array{string, string}> */
    public static function baseUrls(): iterable
    {
        yield ['https://api.jamframe.com', 'https://api.jamframe.com/v1'];
        yield ['https://api.jamframe.com/', 'https://api.jamframe.com/v1'];
        yield ['https://api.jamframe.com/v1', 'https://api.jamframe.com/v1'];
        yield ['https://api.jamframe.com/v1/', 'https://api.jamframe.com/v1'];
        yield ['https://app.jamframe.com/api/v1', 'https://app.jamframe.com/api/v1'];
        yield ['  http://localhost:3100  ', 'http://localhost:3100/v1'];
    }

    #[DataProvider('baseUrls')]
    public function testNormalizesTheBaseUrl(string $raw, string $expected): void
    {
        self::assertSame($expected, Client::normalizeBaseUrl($raw));
    }

    public function testRefusesABadBaseUrl(): void
    {
        $this->expectException(SdkException::class);
        Client::normalizeBaseUrl('ftp://example.com');
    }

    public function testReadsTheKeyAndBaseUrlFromTheEnvironment(): void
    {
        putenv(Brand::API_KEY_ENV . '=jf_live_env');
        putenv(Brand::BASE_URL_ENV . '=https://env.example.test');
        try {
            $client = new Client(transport: $this->api);
            self::assertSame('https://env.example.test/v1', $client->baseUrl);
            $this->api->push(200, ['username' => 'u']);
            $client->whoami();
            self::assertSame('Bearer jf_live_env', $this->api->last()->headers['Authorization']);
        } finally {
            putenv(Brand::API_KEY_ENV);
            putenv(Brand::BASE_URL_ENV);
        }
    }

    public function testDefaultsToProduction(): void
    {
        $client = new Client(apiKey: 'k', transport: $this->api);
        self::assertSame(Brand::DEFAULT_BASE_URL . '/v1', $client->baseUrl);
    }

    public function testNeedsAKey(): void
    {
        putenv(Brand::API_KEY_ENV);
        $this->expectException(SdkException::class);
        $this->expectExceptionMessage(Brand::API_KEY_ENV);
        new Client(apiKey: '  ', transport: $this->api);
    }

    public function testBuildsTheQueryAndSkipsEmptyValues(): void
    {
        $this->api->push(200, ['designs' => [], 'pagination' => ['nextCursor' => null, 'hasMore' => false]]);
        $this->client->designs->list(['source' => 'library', 'q' => 'quote card', 'limit' => 5, 'cursor' => null]);
        self::assertSame('/v1/designs?source=library&q=quote%20card&limit=5', $this->api->lastPath());
    }

    public function testEncodesPathSegments(): void
    {
        $this->api->push(200, ['design' => Fixtures::design()]);
        $this->client->designs->get('a/b c');
        self::assertSame('/v1/designs/a%2Fb%20c', $this->api->lastPath());
    }

    public function testSendsEmptyMapsAsJsonObjects(): void
    {
        $this->api->push(200, ['data' => Fixtures::renderResult()]);
        $this->client->render(['templateId' => 't', 'modifications' => [], 'response' => ['format' => 'png', 'includePages' => []]]);
        self::assertSame('{"templateId":"t","modifications":{},"response":{"format":"png","includePages":[]}}', $this->api->last()->body);

        $this->api->push(200, ['data' => Fixtures::renderResult(['format' => 'pdf'])]);
        $this->client->render(['templateId' => 't', 'response' => ['format' => 'pdf', 'pdf' => []]]);
        self::assertSame('{"templateId":"t","response":{"format":"pdf","pdf":{}}}', $this->api->last()->body);

        $this->api->push(200, ['post' => ['id' => 'p']]);
        $this->client->social->posts->retry('p');
        self::assertSame('{}', $this->api->last()->body);

        $this->api->push(201, ['post' => ['id' => 'p'], 'checks' => []]);
        $this->client->social->posts->create(['caption' => 'é/ü', 'options' => ['x' => []], 'accounts' => ['a1']]);
        self::assertSame('{"caption":"é/ü","options":{"x":{}},"accounts":["a1"]}', $this->api->last()->body);
        self::assertSame('application/json', $this->api->last()->headers['Content-Type']);
    }

    public function testPerCallTimeout(): void
    {
        $this->api->push(200, ['username' => 'u']);
        $this->client->whoami(new RequestOptions(timeout: 5));
        self::assertSame(5.0, $this->api->last()->timeout);
    }

    /** @return iterable<array{int, class-string<ApiException>}> */
    public static function statuses(): iterable
    {
        yield [400, BadRequestException::class];
        yield [401, AuthenticationException::class];
        yield [402, PaymentRequiredException::class];
        yield [403, PermissionDeniedException::class];
        yield [404, NotFoundException::class];
        yield [409, ConflictException::class];
        yield [422, UnprocessableEntityException::class];
        yield [429, RateLimitException::class];
        yield [500, InternalServerException::class];
        yield [503, InternalServerException::class];
        yield [418, ApiException::class];
    }

    /**
     * @param class-string<ApiException> $class
     */
    #[DataProvider('statuses')]
    public function testMapsStatusesToExceptions(int $status, string $class): void
    {
        $client = $this->makeClient(maxRetries: 0);
        $this->api->push($status, ['error' => 'SOME_CODE', 'message' => 'Something is wrong', 'detail' => ['field' => 'x']]);
        try {
            $client->renders->list();
            self::fail('no exception');
        } catch (ApiException $e) {
            self::assertSame($class, $e::class);
            self::assertSame($status, $e->status);
            self::assertSame($status, $e->getCode());
            self::assertSame('SOME_CODE', $e->errorCode);
            self::assertSame('Something is wrong', $e->getMessage());
            self::assertSame(['field' => 'x'], $e->detail);
        }
    }

    public function testAnErrorThatIsNotJson(): void
    {
        $client = $this->makeClient(maxRetries: 0);
        $this->api->push(502, '<html>Bad gateway</html>', ['content-type' => 'text/html']);
        try {
            $client->renders->list();
            self::fail('no exception');
        } catch (InternalServerException $e) {
            self::assertSame('HTTP_502', $e->errorCode);
            self::assertSame('HTTP 502: <html>Bad gateway</html>', $e->getMessage());
            self::assertNull($e->detail);
        }
    }

    public function testASuccessThatIsNotJson(): void
    {
        $this->api->push(200, 'hello', ['content-type' => 'text/plain']);
        $this->expectException(SdkException::class);
        $this->expectExceptionMessage('Expected JSON from GET /renders');
        $this->client->renders->list();
    }

    public function testRequestSendsAnyCall(): void
    {
        $this->api->push(200, ['ok' => true], ['x-request-id' => 'r1']);
        $res = $this->client->request('get', '/something', query: ['flag' => true, 'n' => 2]);
        self::assertSame(200, $res->status);
        self::assertSame(['ok' => true], $res->data);
        self::assertSame('r1', $res->headers['x-request-id']);
        self::assertSame('/v1/something?flag=true&n=2', $this->api->lastPath());
    }
}
