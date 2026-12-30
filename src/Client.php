<?php

declare(strict_types=1);

namespace JamFrame;

use JamFrame\Exception\ApiConnectionException;
use JamFrame\Exception\ApiException;
use JamFrame\Exception\RateLimitException;
use JamFrame\Exception\RenderJobCanceledException;
use JamFrame\Exception\RenderJobFailedException;
use JamFrame\Exception\SdkException;
use JamFrame\Exception\WaitTimeoutException;
use JamFrame\Http\CurlTransport;
use JamFrame\Http\Multipart;
use JamFrame\Http\Request;
use JamFrame\Http\Response;
use JamFrame\Http\Transport;
use JamFrame\Resource\Ai;
use JamFrame\Resource\Assets;
use JamFrame\Resource\DesignJobs;
use JamFrame\Resource\Designs;
use JamFrame\Resource\RenderJobs;
use JamFrame\Resource\Renders;
use JamFrame\Resource\SignedUrls;
use JamFrame\Resource\Social;
use JamFrame\Resource\StorageConnections;
use JamFrame\Resource\Webhooks;
use JamFrame\Resource\Workflows;

/**
 * Client for the v1 API.
 *
 * ```php
 * $client = new JamFrame\Client(apiKey: getenv('JAMFRAME_API_KEY') ?: null);
 * $out = $client->render(['templateId' => $templateId, 'modifications' => ['title' => 'Hello']]);
 * echo $out['data']['content'];
 * ```
 *
 * Every method takes and returns plain arrays with the API's camelCase keys.
 * Their shapes are in Types (PHPStan / Psalm array shapes).
 *
 * @phpstan-import-type RenderRequest from Types
 * @phpstan-import-type RenderFileRequest from Types
 * @phpstan-import-type RenderOutput from Types
 * @phpstan-import-type RenderResult from Types
 * @phpstan-import-type RenderJob from Types
 * @phpstan-import-type RenderJobAccepted from Types
 * @phpstan-import-type SucceededRenderJob from Types
 * @phpstan-import-type SizedContent from Types
 * @phpstan-import-type AuthResult from Types
 */
final class Client
{
    /** The SDK's version (git tags are the versions on Packagist; a test checks the changelog). */
    public const VERSION = '0.1.10';

    private const MAX_BACKOFF = 8.0;

    public readonly string $baseUrl;
    public readonly float $timeout;
    public readonly int $maxRetries;
    public readonly float $maxRetryDelay;

    public readonly Designs $designs;
    public readonly DesignJobs $designJobs;
    public readonly Assets $assets;
    public readonly Renders $renders;
    public readonly RenderJobs $renderJobs;
    public readonly StorageConnections $storageConnections;
    public readonly SignedUrls $signedUrls;
    public readonly Social $social;
    public readonly Workflows $workflows;
    public readonly Ai $ai;
    public readonly Webhooks $webhooks;

    private readonly string $apiKey;
    private readonly Transport $transport;
    /** @var array<string, string> */
    private readonly array $headers;
    /** @var \Closure(float): void */
    private readonly \Closure $sleeper;
    /** @var \Closure(): float */
    private readonly \Closure $clock;
    /** @var \Closure(): float */
    private readonly \Closure $random;

    /**
     * @param string|null $apiKey API key (`jf_live_…`). Defaults to the `JAMFRAME_API_KEY` environment variable.
     * @param string|null $baseUrl The API's origin (`https://api.jamframe.com`) or its root (`…/v1`; the older
     *                             `…/api/v1` also works). Defaults to `JAMFRAME_BASE_URL`, then production.
     * @param float $timeout Seconds per request (a synchronous MP4 render can take 90 s).
     * @param int $maxRetries Retries after the first attempt. See README "Retries".
     * @param float $maxRetryDelay A `Retry-After` longer than this many seconds is not waited for: the 429 is thrown.
     * @param string|null $userAgent Prepended to the User-Agent header, e.g. `my-app/1.2`.
     * @param array<string, string> $defaultHeaders Extra headers sent with every request.
     * @param Transport|null $transport Sends the requests (default: CurlTransport).
     * @param (callable(float): void)|null $sleep Test hook: the sleep between retries and polls, in seconds.
     * @param (callable(): float)|null $clock Test hook: the current time in seconds.
     * @param (callable(): float)|null $random Test hook: the retry jitter, 0 to 1.
     */
    public function __construct(
        ?string $apiKey = null,
        ?string $baseUrl = null,
        float $timeout = 120.0,
        int $maxRetries = 2,
        float $maxRetryDelay = 60.0,
        ?string $userAgent = null,
        array $defaultHeaders = [],
        ?Transport $transport = null,
        ?callable $sleep = null,
        ?callable $clock = null,
        ?callable $random = null,
    ) {
        $apiKey = self::nonEmpty($apiKey) ?? self::env(Brand::API_KEY_ENV);
        if ($apiKey === null) {
            throw new SdkException('No API key: pass apiKey or set ' . Brand::API_KEY_ENV);
        }
        $this->apiKey = $apiKey;
        $this->baseUrl = self::normalizeBaseUrl(self::nonEmpty($baseUrl) ?? self::env(Brand::BASE_URL_ENV) ?? Brand::DEFAULT_BASE_URL);
        $this->timeout = $timeout;
        $this->maxRetries = max(0, $maxRetries);
        $this->maxRetryDelay = $maxRetryDelay;
        $this->transport = $transport ?? new CurlTransport();
        $this->sleeper = $sleep !== null ? \Closure::fromCallable($sleep) : static function (float $seconds): void {
            if ($seconds > 0) {
                usleep((int) round($seconds * 1_000_000));
            }
        };
        $this->clock = $clock !== null ? \Closure::fromCallable($clock) : static fn (): float => microtime(true);
        $this->random = $random !== null ? \Closure::fromCallable($random) : static fn (): float => mt_rand() / mt_getrandmax();

        $ua = Brand::USER_AGENT_PREFIX . '/' . self::VERSION . ' php/' . PHP_VERSION;
        $headers = [];
        foreach ($defaultHeaders as $name => $value) {
            $headers[$name] = $value;
        }
        $headers['Accept'] = 'application/json';
        $headers['User-Agent'] = $userAgent !== null && $userAgent !== '' ? $userAgent . ' ' . $ua : $ua;
        $this->headers = $headers;

        $this->designs = new Designs($this);
        $this->designJobs = new DesignJobs($this);
        $this->assets = new Assets($this);
        $this->renders = new Renders($this);
        $this->renderJobs = new RenderJobs($this);
        $this->storageConnections = new StorageConnections($this);
        $this->signedUrls = new SignedUrls($this);
        $this->social = new Social($this);
        $this->workflows = new Workflows($this);
        $this->ai = new Ai($this);
        $this->webhooks = new Webhooks($this);
    }

    /**
     * `POST /auth`: checks the key and names the connected workspace's owner.
     *
     * @return AuthResult
     */
    public function whoami(?RequestOptions $options = null): array
    {
        /** @var AuthResult */
        return $this->request('POST', '/auth', idempotent: true, options: $options)->data;
    }

    /**
     * `POST /render`, synchronously. Images and PDFs answer at once. A video
     * waits up to 90 s on the server; if it's still rendering then, the API
     * hands back a job and this method polls it until it's done, so you
     * always get the files. Costs 1 credit per image or PDF page, 1 per video
     * second. For the file itself (`response.type: "file"`), use renderFile().
     *
     * @param RenderRequest $params
     * @param float|null $waitTimeout If the API hands back a job: seconds to wait for it (default 600).
     * @param float|null $pollInterval First delay between polls, in seconds (default 1).
     * @param (callable(RenderJob): void)|null $onProgress Called with the job after every poll.
     * @return RenderOutput
     * @throws RenderJobFailedException
     * @throws RenderJobCanceledException
     * @throws WaitTimeoutException
     */
    public function render(
        array $params,
        ?float $waitTimeout = null,
        ?float $pollInterval = null,
        ?callable $onProgress = null,
        ?RequestOptions $options = null,
    ): array {
        if (($params['response']['type'] ?? null) === 'file') {
            // Checked before sending: the render would be charged, and its answer isn't JSON.
            throw new SdkException('response.type "file" answers with the file itself: use renderFile()');
        }
        unset($params['async']);
        $res = $this->request('POST', '/render', body: $params, idempotent: false, options: $options);
        $body = is_array($res->data) ? $res->data : [];
        if ($res->status === 202) {
            /** @var RenderJobAccepted $accepted */
            $accepted = $body['data'];
            $job = $this->renderJobs->wait($accepted['jobId'], $waitTimeout ?? 600.0, $pollInterval ?? 1.0, $onProgress, $options);
            return ['data' => $job['result'], 'warnings' => $job['warnings'] ?? []];
        }
        /** @var RenderResult $data */
        $data = $body['data'];
        /** @var list<string> $warnings */
        $warnings = $body['warnings'] ?? [];
        return ['data' => $data, 'warnings' => $warnings];
    }

    /**
     * `POST /render` with `response.type: "file"`: the file itself, not a
     * link. For one file: an image of one page (pick it with
     * `includePages`) or a PDF. Videos, `sizes`, `webhookUrl`, `tag`,
     * `expiresIn` and an image render that makes several files are a
     * BadRequestException. `async` is dropped. Nothing is stored, except in
     * your own storage with `response.storage` (a failed upload shows up only
     * in `warnings`). Errors and retries are as for render(): a 429 is
     * retried, a 5xx or a network error isn't.
     *
     * @param RenderFileRequest $params
     */
    public function renderFile(array $params, ?RequestOptions $options = null): RenderFile
    {
        unset($params['async']);
        $response = is_array($params['response'] ?? null) ? $params['response'] : [];
        $params['response'] = ['type' => 'file'] + $response;
        $res = $this->send('POST', '/render', body: $params, idempotent: false, options: $options, accept: '*/*');
        $contentType = strtolower($res->headers['content-type'] ?? '');
        if ($res->status !== 200 || str_starts_with($contentType, 'application/json')) {
            throw new SdkException(sprintf('Expected the file from POST /render, got HTTP %d (%s): %s', $res->status, $contentType, substr($res->body, 0, 200)));
        }
        return RenderFile::fromResponse($res);
    }

    /**
     * `POST /render` with `"async": true`: queues a render job and returns its id at once.
     *
     * @param RenderRequest $params
     * @return RenderJobAccepted
     */
    public function renderAsync(array $params, ?RequestOptions $options = null): array
    {
        $params['async'] = true;
        $res = $this->request('POST', '/render', body: $params, idempotent: false, options: $options);
        $data = is_array($res->data) && is_array($res->data['data'] ?? null) ? $res->data['data'] : [];
        if (!isset($data['jobId']) || !is_string($data['jobId'])) {
            throw new SdkException('Expected a render job (202), got HTTP ' . $res->status);
        }
        $status = ($data['status'] ?? 'queued') === 'running' ? 'running' : 'queued';
        return ['jobId' => $data['jobId'], 'status' => $status];
    }

    /**
     * Queues a render job (`"async": true`) and polls it with backoff until it
     * succeeds. Throws RenderJobFailedException if it fails and
     * RenderJobCanceledException if it was canceled (no credits charged for
     * either), and WaitTimeoutException if it takes longer than `$timeout`.
     *
     * @param RenderRequest $params
     * @param (callable(RenderJob): void)|null $onProgress
     * @return SucceededRenderJob
     * @throws RenderJobFailedException
     * @throws RenderJobCanceledException
     * @throws WaitTimeoutException
     */
    public function renderAndWait(
        array $params,
        float $timeout = 600.0,
        float $pollInterval = 1.0,
        ?callable $onProgress = null,
        ?RequestOptions $options = null,
    ): array {
        $accepted = $this->renderAsync($params, $options);
        return $this->renderJobs->wait($accepted['jobId'], $timeout, $pollInterval, $onProgress, $options);
    }

    /**
     * Sends one API request (paths are relative to `/v1`) with the client's
     * auth, errors and retries. The typed methods use it; it's public for
     * endpoints this version doesn't wrap yet.
     *
     * @param array<string, scalar|null> $query
     * @param mixed $body Sent as JSON (unless null).
     * @param bool|null $idempotent Safe to repeat after a 5xx or a network error (default: GET and DELETE).
     * @throws ApiException
     * @throws ApiConnectionException
     */
    public function request(
        string $method,
        string $path,
        array $query = [],
        mixed $body = null,
        ?bool $idempotent = null,
        ?RequestOptions $options = null,
        ?Multipart $multipart = null,
    ): ApiResponse {
        $response = $this->send($method, $path, $query, $body, $idempotent, $options, $multipart);
        $parsed = Json::decode($response->body);
        if (is_string($parsed)) {
            throw new SdkException(sprintf('Expected JSON from %s %s, got: %s', strtoupper($method), $path, substr($parsed, 0, 200)));
        }
        return new ApiResponse($response->status, $parsed, $response->headers);
    }

    /**
     * Sends one request with the client's auth and retries, and returns the
     * 2xx response as it came (the body unparsed). A non-2xx answer is thrown
     * as an ApiException.
     *
     * @param array<string, scalar|null> $query
     * @throws ApiException
     * @throws ApiConnectionException
     */
    private function send(
        string $method,
        string $path,
        array $query = [],
        mixed $body = null,
        ?bool $idempotent = null,
        ?RequestOptions $options = null,
        ?Multipart $multipart = null,
        ?string $accept = null,
    ): Response {
        $method = strtoupper($method);
        $url = $this->baseUrl . $path;
        $pairs = [];
        foreach ($query as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $pairs[$key] = is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
        }
        if ($pairs !== []) {
            $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($pairs, '', '&', PHP_QUERY_RFC3986);
        }

        $headers = $this->headers;
        $headers['Authorization'] = 'Bearer ' . $this->apiKey;
        if ($accept !== null) {
            $headers['Accept'] = $accept;
        }
        $payload = null;
        if ($multipart !== null) {
            $headers['Content-Type'] = $multipart->contentType();
            $payload = $multipart->body();
        } elseif ($body !== null) {
            $headers['Content-Type'] = 'application/json';
            $payload = Json::encode($body);
        }
        $timeout = $options->timeout ?? $this->timeout;
        $maxRetries = max(0, $options->maxRetries ?? $this->maxRetries);
        $idempotent ??= $method === 'GET' || $method === 'DELETE';
        $request = new Request($method, $url, $headers, $payload, $timeout);

        for ($attempt = 0; ; $attempt++) {
            $canRetry = $attempt < $maxRetries;
            try {
                $response = $this->transport->send($request);
            } catch (ApiConnectionException $e) {
                if ($canRetry && $idempotent) {
                    $this->sleep($this->backoff($attempt));
                    continue;
                }
                throw $e;
            }

            if ($response->status >= 200 && $response->status < 300) {
                return $response;
            }

            $error = ApiException::forStatus($response->status, Json::decode($response->body), $response->headers);
            if ($canRetry && $error instanceof RateLimitException) {
                // The rate limiter answers before any handler runs, so even a
                // render can be sent again: nothing happened the first time.
                $wait = $error->retryAfter ?? $this->backoff($attempt);
                if ($wait <= $this->maxRetryDelay) {
                    $this->sleep($wait);
                    continue;
                }
            } elseif ($canRetry && $idempotent && $response->status >= 500) {
                $this->sleep($this->backoff($attempt));
                continue;
            }
            throw $error;
        }
    }

    /**
     * Polls `$get` until `$done($job)` says so: first after `$pollInterval`
     * seconds, then ×1.5 each time, at most 5 s apart. `$done` may throw to
     * end the wait.
     *
     * @internal
     * @template J of array
     * @param callable(): J $get
     * @param callable(J): bool $done
     * @param (callable(J): void)|null $onProgress
     * @return J
     */
    public function poll(string $id, string $what, callable $get, callable $done, float $timeout, float $pollInterval, ?callable $onProgress): array
    {
        $deadline = $this->now() + $timeout;
        $interval = max(0.1, $pollInterval);
        for (;;) {
            $job = $get();
            if ($onProgress !== null) {
                $onProgress($job);
            }
            if ($done($job)) {
                return $job;
            }
            $remaining = $deadline - $this->now();
            if ($remaining <= 0) {
                throw new WaitTimeoutException($id, $timeout, $job, $what);
            }
            $this->sleep(min($interval, $remaining));
            $interval = min($interval * 1.5, 5.0);
        }
    }

    /** @internal */
    public function sleep(float $seconds): void
    {
        ($this->sleeper)($seconds);
    }

    /** @internal */
    public function now(): float
    {
        return ($this->clock)();
    }

    /**
     * Every file URL of a render result's `content`: a string, a page list,
     * or each size's `url`/`urls`, flattened.
     *
     * @param string|list<string>|list<SizedContent> $content
     * @return list<string>
     */
    public static function fileUrls(string|array $content): array
    {
        if (is_string($content)) {
            return $content !== '' ? [$content] : [];
        }
        $urls = [];
        foreach ($content as $entry) {
            if (is_string($entry)) {
                $urls[] = $entry;
            } elseif (isset($entry['url'])) {
                $urls[] = $entry['url'];
            } elseif (isset($entry['urls'])) {
                array_push($urls, ...$entry['urls']);
            }
        }
        return $urls;
    }

    /**
     * Resolves `https://host`, `https://host/` or `https://host/v1` to
     * `https://host/v1`. A URL ending in the older `/api/v1` is kept as given.
     */
    public static function normalizeBaseUrl(string $raw): string
    {
        $trimmed = rtrim(trim($raw), '/');
        $scheme = parse_url($trimmed, PHP_URL_SCHEME);
        $host = parse_url($trimmed, PHP_URL_HOST);
        if (!is_string($scheme) || !is_string($host) || $host === '') {
            throw new SdkException('baseUrl is not a URL: ' . $raw);
        }
        if (!in_array(strtolower($scheme), ['http', 'https'], true)) {
            throw new SdkException('baseUrl must be http(s)');
        }
        return str_ends_with($trimmed, '/v1') ? $trimmed : $trimmed . '/v1';
    }

    /** Delay before retry number `$attempt + 1`: exponential, capped, with jitter. */
    private function backoff(int $attempt): float
    {
        $base = min(self::MAX_BACKOFF, 0.5 * 2 ** $attempt);
        return $base * (0.5 + ($this->random)() / 2);
    }

    private static function env(string $name): ?string
    {
        $value = $_ENV[$name] ?? $_SERVER[$name] ?? getenv($name);
        return is_string($value) ? self::nonEmpty($value) : null;
    }

    private static function nonEmpty(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim($value);
        return $value === '' ? null : $value;
    }
}
