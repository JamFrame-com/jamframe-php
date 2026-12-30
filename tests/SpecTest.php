<?php

declare(strict_types=1);

namespace JamFrame\Tests;

use JamFrame\Client;
use JamFrame\Types;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Yaml\Yaml;

/**
 * Checks the SDK against the API's OpenAPI spec (spec/openapi.yaml, or the
 * file named by JAMFRAME_SPEC_FILE), so the SDK can't quietly fall behind:
 *
 * - every endpoint is wrapped by a method, or skipped on purpose below;
 * - every enum value the API sends or accepts is in the SDK's types;
 * - the main types (the array shapes in src/Types.php) have exactly the spec's fields.
 *
 * `composer spec:update` downloads the live spec.
 */
final class SpecTest extends \PHPUnit\Framework\TestCase
{
    /** @var array<string, mixed>|null */
    private static ?array $spec = null;
    /** @var array<string, string>|null alias name => type text */
    private static ?array $aliases = null;

    // ------------------------------------------------------------ fields

    /** @return iterable<string, array{string, string}> */
    public static function fields(): iterable
    {
        $pairs = [
            // requests
            'RenderRequest' => 'RenderRequest',
            'RenderRequest.ai' => 'RenderAiOptions',
            'RenderOptions' => 'RenderOptions',
            'RenderOptions.cmyk' => 'CmykOptions',
            'RenderOptions.compress' => 'CompressOptions',
            'RenderOptions.pdf' => 'PdfOptions',
            'RenderOptions.transition' => 'TransitionOptions',
            'RenderOptions.storage' => 'StorageOptions',
            'SignedUrlRequest' => 'SignedUrlRequest',
            'SignedUrlRequest.response' => 'SignedUrlOptions',
            'SocialPostInput' => 'SocialPostInput',
            'SocialPostInput.response' => 'SocialPostRenderOptions',
            'SocialPostInput.accounts' => 'SocialPostAccount',
            'SocialPostInput.options' => 'SocialPostOptions',
            'SocialPostInput.options.instagram' => 'InstagramPostOptions',
            'SocialPostInput.options.facebook' => 'FacebookPostOptions',
            'SocialPostInput.options.x' => 'XPostOptions',
            'SocialPostInput.options.tiktok' => 'TikTokPostOptions',
            'SocialPostInput.options.youtube' => 'YouTubePostOptions',
            'SocialPostInput.options.pinterest' => 'PinterestPostOptions',
            'SocialPostInput.options.bluesky' => 'BlueskyPostOptions',
            'SocialPostInput.options.threads' => 'ThreadsPostOptions',
            'SocialPostInput.options.buffer' => 'BufferPostOptions',
            'LinkedInPostOptions' => 'LinkedInPostOptions',
            'DesignGenerateRequest' => 'DesignGenerateRequest',
            'DesignGenerateRequest.brand' => 'BrandValues',
            'DesignPlace' => 'DesignPlace',
            'WorkflowCreate' => 'WorkflowCreateInput',
            'WorkflowUpdate' => 'WorkflowUpdateInput',
            'WorkflowRunRequest' => 'WorkflowRunRequest',
            'WorkflowDefinition' => 'WorkflowDefinition',
            'WorkflowDefinition.trigger' => 'WorkflowTrigger',
            'WorkflowDefinition.action' => 'WorkflowAction',
            // responses
            'ApiError' => 'ApiErrorBody',
            'AuthResult' => 'AuthResult',
            'Pagination' => 'Pagination',
            'Design' => 'Design',
            'Design.folder' => 'DesignFolder',
            'DesignDetail' => 'DesignDetail',
            'TemplateParameter' => 'TemplateParameter',
            'TemplateParameter.columns' => 'TableColumnInfo',
            'TemplateSize' => 'TemplateSize',
            'DesignGenerateJob' => 'DesignGenerateJob',
            'DesignGenerateJob.design' => 'GeneratedDesign',
            'DesignGenerateCallback' => 'DesignGenerateCallback',
            'RenderResult' => 'RenderResult',
            'SizedContent' => 'SizedContent',
            'StorageResult' => 'StorageResult',
            'StorageResult.files' => 'StorageResultFile',
            'StorageConnection' => 'StorageConnection',
            'StorageConnection.googleAccount' => 'StorageGoogleAccount',
            'RenderJob' => 'RenderJob',
            'RenderJobCallback' => 'RenderJobCallback',
            'RenderItem' => 'RenderItem',
            'RenderOutputFile' => 'RenderOutputFile',
            'RenderTotals' => 'RenderTotals',
            'SignedUrlResponse' => 'SignedUrlResponse',
            'SignedUrlResponse.data' => 'SignedUrl',
            'SocialAccount' => 'SocialAccount',
            'SocialMedia' => 'SocialMedia',
            'SocialPostTarget' => 'SocialPostTarget',
            'SocialPostTarget.error' => 'SocialTargetError',
            'SocialPost' => 'SocialPost',
            'SocialTargetIssues' => 'SocialTargetIssues',
            'SocialIssue' => 'SocialIssue',
            'SocialPostEvent' => 'SocialPostEvent',
            'SocialMetricValues' => 'SocialMetricValues',
            'SocialAnalyticsRange' => 'SocialAnalyticsRange',
            'SocialAnalyticsOverview' => 'SocialAnalyticsOverview',
            'SocialAnalyticsOverview.previousRange' => 'DayRange',
            'SocialAnalyticsDaily' => 'SocialAnalyticsDaily',
            'SocialAnalyticsDaily.days' => 'SocialAnalyticsDay',
            'SocialPostMetrics' => 'SocialPostMetrics',
            'SocialAnalyticsInsights' => 'SocialAnalyticsInsights',
            'SocialAnalyticsInsights.bestTimes' => 'BestTimes',
            'SocialAnalyticsInsights.bestTimes.weekdays' => 'BestTimeWeekday',
            'SocialAnalyticsInsights.bestTimes.hours' => 'BestTimeHour',
            'SocialAnalyticsInsights.bestTimes.bestWeekday' => 'Weekday',
            'SocialAnalyticsInsights.platforms' => 'PlatformSummary',
            'AiStatus' => 'AiStatus',
            'AiStatus.prices' => 'AiPrice',
            'AiStatus.credits' => 'AiCredits',
            'BackgroundRemoval' => 'BackgroundRemoval',
            'BrandAsset' => 'BrandAsset',
            'Transcription' => 'Transcription',
            'Transcription.words' => 'TranscriptWord',
            'SubtitleCue' => 'SubtitleCue',
            'SubtitleCue.words' => 'SubtitleCueWord',
            'WebhookSubscription' => 'WebhookSubscription',
            'WebhookEvent' => 'WebhookEvent',
            'Workflow' => 'Workflow',
            'Workflow.problems' => 'WorkflowProblem',
            'Workflow.trigger' => 'WorkflowTriggerSummary',
            'WorkflowSecret' => 'WorkflowSecret',
            'WorkflowRun' => 'WorkflowRun',
            'WorkflowRun.error' => 'WorkflowRunError',
            'WorkflowRunEvent' => 'WorkflowRunEvent',
            'WorkflowRunRow' => 'WorkflowRunRow',
            'WorkflowRunRow.deliveries' => 'WorkflowRowDelivery',
        ];
        foreach ($pairs as $pointer => $alias) {
            yield $pointer => [$pointer, $alias];
        }
    }

    #[DataProvider('fields')]
    public function testFieldsMatchTheSpec(string $pointer, string $alias): void
    {
        self::assertSame(self::specFields($pointer), self::shapeKeys($alias), "{$alias} vs the spec's {$pointer}");
    }

    public function testTheTypesThatRepeatAnotherHaveItsFields(): void
    {
        // PHPStan shapes can't extend each other, so these repeat their base type.
        $extends = [
            'SucceededRenderJob' => 'RenderJob',
            'WorkflowRunWithRows' => 'WorkflowRun',
        ];
        foreach ($extends as $alias => $base) {
            self::assertSame([], array_values(array_diff(self::shapeKeys($base), self::shapeKeys($alias))), $alias);
        }
        self::assertSame(self::specFields('WorkflowRun'), array_values(array_diff(self::shapeKeys('WorkflowRunWithRows'), ['rows'])));
    }

    public function testRenderFileTakesARenderRequestForOneFile(): void
    {
        // renderFile() leaves out what makes a job or several files; everything else follows the spec.
        self::assertSame(array_values(array_diff(self::specFields('RenderRequest'), ['webhookUrl', 'tag', 'expiresIn'])), self::shapeKeys('RenderFileRequest'));
        self::assertSame(array_values(array_diff(self::specFields('RenderOptions'), ['sizes'])), self::shapeKeys('RenderFileOptions'));
        $request = self::shape('RenderRequest');
        $fileRequest = self::shape('RenderFileRequest');
        foreach ($fileRequest as $field => $type) {
            self::assertSame($field === 'response' ? 'RenderOptions' : $type, $request[$field], "RenderFileRequest.{$field}");
        }
        $options = self::shape('RenderOptions');
        foreach (self::shape('RenderFileOptions') as $field => $type) {
            self::assertSame($options[$field], $type, "RenderFileOptions.{$field}");
        }
    }

    public function testTranscribeAndRemoveBackgroundInputs(): void
    {
        self::assertSame(self::specFields('TranscribeRequest'), array_values(array_diff(self::shapeKeys('TranscribeInput'), ['file', 'filename'])));
        $requestBody = self::operation('POST', '/images/remove-background')['requestBody'] ?? null;
        self::assertIsArray($requestBody);
        $schema = $requestBody['content'] ?? null;
        self::assertIsArray($schema);
        $keys = [];
        foreach ($schema as $media) {
            self::assertIsArray($media);
            self::assertIsArray($media['schema'] ?? null);
            foreach (self::parts($media['schema']) as $part) {
                $keys = array_merge($keys, array_keys(self::props($part)));
            }
        }
        $keys = array_values(array_unique($keys));
        sort($keys);
        self::assertSame($keys, array_values(array_diff(self::shapeKeys('RemoveBackgroundInput'), ['filename'])));
    }

    // ------------------------------------------------------------ enums

    /** @return iterable<string, array{string, string}> */
    public static function enums(): iterable
    {
        $pairs = [
            'ApiError.error' => 'ApiErrorCode',
            'SocialPlatform' => 'SocialPlatform',
            'WebhookEventType' => 'WebhookEventType',
            'WebhookSubscription.status' => 'WebhookSubscription.status',
            'RenderOptions.format' => 'RenderFormat',
            'RenderOptions.type' => 'RenderOptions.type',
            'RenderResult.type' => 'RenderResult.type',
            'RenderOptions.subtitles' => 'RenderOptions.subtitles',
            'RenderResult.format' => 'OutputFormat',
            'RenderOptions.cmyk.profile' => 'CmykProfile',
            'RenderOptions.compress.preset' => 'CompressPreset',
            'RenderOptions.transition' => 'TransitionType',
            'RenderOptions.transition.type' => 'TransitionOptions.type',
            'RenderRequest.ai.onError' => 'RenderAiOptions.onError',
            'StorageResult.provider' => 'StorageResult.provider',
            'StorageResult.status' => 'StorageResult.status',
            'StorageConnection.provider' => 'StorageProvider',
            'StorageConnection.jurisdiction' => 'StorageConnection.jurisdiction',
            'RenderJob.status' => 'RenderJobStatus',
            'RenderItem.source' => 'RenderSource',
            'RenderItem.status' => 'RenderItem.status',
            'SignedUrlRequest.response.format' => 'SignedUrlOptions.format',
            'SocialPostInput.response.format' => 'SocialPostRenderOptions.format',
            'WorkflowDefinition.action.format' => 'WorkflowAction.format',
            'TemplateParameter.type' => 'ParameterType',
            'TemplateParameter.columns.type' => 'TableColumnInfo.type',
            'Design.orientation' => 'Design.orientation',
            'DesignGenerateJob.status' => 'DesignGenerateJob.status',
            'DesignGenerateCallback.event' => 'DesignGenerateCallback.event',
            'RenderJobCallback.event' => 'RenderJobCallback.event',
            'SocialAccount.status' => 'SocialAccount.status',
            'SocialPost.status' => 'SocialPostStatus',
            'SocialPost.source' => 'SocialPost.source',
            'SocialPostTarget.status' => 'SocialTargetStatus',
            'SocialPostTarget.error.kind' => 'SocialTargetError.kind',
            'SocialMedia.kind' => 'SocialMedia.kind',
            'SocialIssue.level' => 'SocialIssue.level',
            'LinkedInPostOptions.visibility' => 'LinkedInPostOptions.visibility',
            'SocialPostInput.options.youtube.privacy' => 'YouTubePostOptions.privacy',
            'SocialPostInput.options.buffer.mode' => 'BufferPostOptions.mode',
            'SocialPostInput.options.threads.replyControl' => 'ThreadsPostOptions.replyControl',
            'SocialPostInput.options.tiktok.privacyLevel' => 'TikTokPostOptions.privacyLevel',
            'SocialMetricName' => 'SocialMetricName',
            'SocialPostMetrics.status' => 'SocialPostMetrics.status',
            'SocialPostMetrics.origin' => 'SocialPostMetrics.origin',
            'SocialAnalyticsInsights.bestTimes.metric' => 'BestTimes.metric',
            'AiStatus.status' => 'AiStatus.status',
            'AiStatus.prices.operation' => 'AiPrice.operation',
            'AiStatus.prices.unit' => 'AiPrice.unit',
            'BrandAsset.kind' => 'BrandAssetKind',
            'BackgroundRemoval.method' => 'BackgroundRemoval.method',
            'TranscribeRequest.style' => 'TranscribeInput.style',
            'WorkflowRun.status' => 'WorkflowRunStatus',
            'WorkflowRun.trigger' => 'WorkflowRun.trigger',
            'WorkflowRunRow.status' => 'WorkflowRunRow.status',
            'WorkflowRunRow.deliveries.status' => 'WorkflowRowDelivery.status',
            'WorkflowUpdate.status' => 'WorkflowUpdateInput.status',
            'Workflow.status' => 'Workflow.status',
            'WorkflowDefinition.trigger.kind' => 'WorkflowTrigger.kind',
        ];
        foreach ($pairs as $pointer => $alias) {
            yield $pointer => [$pointer, $alias];
        }
    }

    #[DataProvider('enums')]
    public function testEnumsMatchTheSpec(string $pointer, string $alias): void
    {
        self::assertSame(self::specEnum($pointer), self::literals($alias), "{$alias} vs the spec's {$pointer}");
    }

    public function testWebhookEventTypesConstant(): void
    {
        self::assertSame(self::specEnum('WebhookEventType'), self::sorted(Types::WEBHOOK_EVENT_TYPES));
    }

    public function testRenderJobListMatchesTheSpec(): void
    {
        $operation = self::operation('GET', '/render-jobs');
        $names = [];
        $status = null;
        foreach ((array) ($operation['parameters'] ?? []) as $parameter) {
            self::assertIsArray($parameter);
            $parameter = self::parameter($parameter);
            self::assertIsString($parameter['name'] ?? null);
            $names[] = $parameter['name'];
            if ($parameter['name'] === 'status') {
                $status = $parameter;
            }
        }
        self::assertSame(self::sorted($names), self::shapeKeys('ListRenderJobsParams'));
        self::assertIsArray($status);
        self::assertIsArray($status['schema'] ?? null);
        self::assertSame(self::sorted((array) ($status['schema']['enum'] ?? [])), self::literals('ListRenderJobsParams.status'));
        self::assertSame(self::specEnum('RenderJob.status'), self::sorted((array) ($status['schema']['enum'] ?? [])), 'the ?status filter vs RenderJob.status');

        $schema = self::dig($operation, 'responses', '200', 'content', 'application/json', 'schema');
        self::assertIsArray($schema);
        self::assertSame(self::sorted(array_keys(self::props($schema))), self::shapeKeys('RenderJobPage'));
    }

    public function testRenderFileReadsEveryHeaderOfAFileAnswer(): void
    {
        // RenderFile::fromResponse reads these. A new X-Render-* header in the spec fails here.
        $headers = self::dig(self::operation('POST', '/render'), 'responses', '200', 'headers');
        self::assertIsArray($headers);
        self::assertSame(
            ['X-Render-AI-Credits', 'X-Render-Credits', 'X-Render-Id', 'X-Render-Ms', 'X-Render-Pages', 'X-Render-Warnings'],
            self::sorted(array_keys($headers)),
        );
    }

    // ------------------------------------------------------------ endpoints

    /**
     * Not for API-key clients: the Figma plugin's import, and the public
     * links and forms that browsers open.
     */
    private const SKIPPED = [
        'GET /designs/import/figma',
        'POST /designs/import/figma',
        'GET /r/s/{token}',
        'GET /r/d/{file}',
        'GET /api/public/forms/{publicId}',
        'POST /api/public/forms/{publicId}/render',
        'POST /api/public/forms/{publicId}/uploads',
        'GET /api/public/forms/{publicId}/files/{handle}',
    ];

    /**
     * One call per endpoint. Answers don't matter: the mock answers 404.
     *
     * @return array<string, \Closure(Client): mixed>
     */
    private static function calls(): array
    {
        return [
            'POST /auth' => static fn (Client $c) => $c->whoami(),
            'POST /render' => static fn (Client $c) => $c->render(['templateId' => 't']),
            'GET /render-jobs' => static fn (Client $c) => $c->renderJobs->list(),
            'GET /render-jobs/{id}' => static fn (Client $c) => $c->renderJobs->get('j'),
            'POST /render-jobs/{id}/cancel' => static fn (Client $c) => $c->renderJobs->cancel('j'),
            'GET /storage-connections' => static fn (Client $c) => $c->storageConnections->list(),
            'GET /storage-connections/{id}' => static fn (Client $c) => $c->storageConnections->get('s'),
            'GET /renders' => static fn (Client $c) => $c->renders->list(),
            'GET /renders/{id}' => static fn (Client $c) => $c->renders->get('r'),
            'DELETE /renders/{id}/files' => static fn (Client $c) => $c->renders->deleteFiles('r'),
            'POST /signed-urls' => static fn (Client $c) => $c->signedUrls->create(['templateId' => 't']),
            'POST /signed-urls/rotate-key' => static fn (Client $c) => $c->signedUrls->rotateKey(),
            'GET /designs' => static fn (Client $c) => $c->designs->list(),
            'GET /designs/{id}' => static fn (Client $c) => $c->designs->get('d'),
            'PATCH /designs/{id}' => static fn (Client $c) => $c->designs->update('d', ['name' => 'n']),
            'DELETE /designs/{id}' => static fn (Client $c) => $c->designs->delete('d'),
            'POST /designs/{id}/duplicate' => static fn (Client $c) => $c->designs->duplicate('d'),
            'GET /assets' => static fn (Client $c) => $c->assets->list(),
            'POST /assets/upload' => static fn (Client $c) => $c->assets->upload(['url' => 'https://x/logo.png']),
            'POST /assets/colors' => static fn (Client $c) => $c->assets->createColor(['hex' => '#e11d48']),
            'GET /assets/{id}' => static fn (Client $c) => $c->assets->get('a'),
            'PATCH /assets/{id}' => static fn (Client $c) => $c->assets->update('a', ['name' => 'n']),
            'DELETE /assets/{id}' => static fn (Client $c) => $c->assets->delete('a'),
            'POST /designs/generate' => static fn (Client $c) => $c->designs->generate(['prompt' => 'p']),
            'GET /designs/generate/{jobId}' => static fn (Client $c) => $c->designJobs->get('j'),
            'GET /webhooks/subscriptions' => static fn (Client $c) => $c->webhooks->subscriptions->list(),
            'POST /webhooks/subscriptions' => static fn (Client $c) => $c->webhooks->subscriptions->create(['url' => 'https://x', 'events' => ['render.completed']]),
            'GET /webhooks/subscriptions/{id}' => static fn (Client $c) => $c->webhooks->subscriptions->get('s'),
            'DELETE /webhooks/subscriptions/{id}' => static fn (Client $c) => $c->webhooks->subscriptions->delete('s'),
            'POST /webhooks/subscriptions/{id}/test' => static fn (Client $c) => $c->webhooks->subscriptions->test('s'),
            'POST /webhooks/subscriptions/{id}/rotate-secret' => static fn (Client $c) => $c->webhooks->subscriptions->rotateSecret('s'),
            'GET /social/accounts' => static fn (Client $c) => $c->social->accounts->list(),
            'POST /social/posts' => static fn (Client $c) => $c->social->posts->create(['caption' => 'c']),
            'GET /social/posts' => static fn (Client $c) => $c->social->posts->list(),
            'GET /social/posts/{id}' => static fn (Client $c) => $c->social->posts->get('p'),
            'PATCH /social/posts/{id}' => static fn (Client $c) => $c->social->posts->update('p', ['caption' => 'c']),
            'POST /social/posts/{id}/cancel' => static fn (Client $c) => $c->social->posts->cancel('p'),
            'POST /social/posts/{id}/retry' => static fn (Client $c) => $c->social->posts->retry('p'),
            'GET /social/analytics/overview' => static fn (Client $c) => $c->social->analytics->overview(),
            'GET /social/analytics/daily' => static fn (Client $c) => $c->social->analytics->daily(),
            'GET /social/analytics/insights' => static fn (Client $c) => $c->social->analytics->insights(),
            'GET /ai/status' => static fn (Client $c) => $c->ai->status(),
            'POST /images/remove-background' => static fn (Client $c) => $c->ai->removeBackground(['url' => 'https://x/a.png']),
            'POST /ai/transcribe' => static fn (Client $c) => $c->ai->transcribe(['url' => 'https://x/a.mp3']),
            'GET /workflows' => static fn (Client $c) => $c->workflows->list(),
            'POST /workflows' => static fn (Client $c) => $c->workflows->create(),
            'GET /workflows/{id}' => static fn (Client $c) => $c->workflows->get('w'),
            'PATCH /workflows/{id}' => static fn (Client $c) => $c->workflows->update('w', ['name' => 'n']),
            'DELETE /workflows/{id}' => static fn (Client $c) => $c->workflows->delete('w'),
            'POST /workflows/{id}/run' => static fn (Client $c) => $c->workflows->run('w'),
            'POST /workflows/{id}/webhook-token' => static fn (Client $c) => $c->workflows->rotateWebhookUrl('w'),
            'GET /workflows/{id}/runs' => static fn (Client $c) => $c->workflows->runs->list('w'),
            'GET /workflows/{id}/runs/{runId}' => static fn (Client $c) => $c->workflows->runs->get('w', 'r'),
            'POST /workflows/{id}/runs/{runId}/cancel' => static fn (Client $c) => $c->workflows->runs->cancel('w', 'r'),
        ];
    }

    public function testEveryEndpointHasAMethod(): void
    {
        $operations = self::operations();
        $calls = array_keys(self::calls());
        self::assertSame([], array_values(array_diff($operations, $calls, self::SKIPPED)), 'endpoints without an SDK method');
        self::assertSame([], array_values(array_diff($calls, $operations)), "methods for endpoints the spec doesn't have");
    }

    /** @return iterable<string, array{string}> */
    public static function operationNames(): iterable
    {
        foreach (array_keys(self::calls()) as $operation) {
            yield $operation => [$operation];
        }
    }

    #[DataProvider('operationNames')]
    public function testEachMethodSendsItsRequest(string $operation): void
    {
        $api = new MockTransport();
        $client = new Client(apiKey: 'k', baseUrl: 'https://api.example.test', maxRetries: 0, transport: $api, sleep: static function (float $s): void {
        });
        try {
            self::calls()[$operation]($client);
        } catch (\Throwable) {
            // The mock answers 404.
        }
        [$method, $template] = explode(' ', $operation);
        self::assertNotEmpty($api->requests, "{$operation}: nothing was sent");
        $sent = $api->requests[0];
        self::assertSame($method, $sent->method);
        $pattern = '#^/v1' . preg_replace('#\\\\\{[^}]+\\\\\}#', '[^/]+', preg_quote($template, '#')) . '$#';
        self::assertMatchesRegularExpression($pattern, (string) parse_url($sent->url, PHP_URL_PATH));
    }

    // ------------------------------------------------------------ the spec

    /** @return array<string, mixed> */
    private static function spec(): array
    {
        if (self::$spec === null) {
            $file = getenv('JAMFRAME_SPEC_FILE') ?: dirname(__DIR__) . '/spec/openapi.yaml';
            $spec = Yaml::parseFile($file);
            self::assertIsArray($spec);
            /** @var array<string, mixed> $spec */
            self::$spec = $spec;
        }
        return self::$spec;
    }

    /** @return list<string> */
    private static function operations(): array
    {
        $paths = self::spec()['paths'] ?? [];
        self::assertIsArray($paths);
        $operations = [];
        foreach ($paths as $path => $item) {
            self::assertIsArray($item);
            foreach (array_keys($item) as $method) {
                if (in_array($method, ['get', 'post', 'put', 'patch', 'delete'], true)) {
                    $operations[] = strtoupper($method) . ' ' . $path;
                }
            }
        }
        return $operations;
    }

    /** @return array<mixed> */
    private static function operation(string $method, string $path): array
    {
        $paths = self::spec()['paths'];
        self::assertIsArray($paths);
        self::assertIsArray($paths[$path] ?? null);
        $operation = $paths[$path][strtolower($method)] ?? null;
        self::assertIsArray($operation);
        return $operation;
    }

    /**
     * `$data[$key1][$key2]…`, failing the test when a level is missing.
     *
     * @param array<mixed> $data
     */
    private static function dig(array $data, string ...$keys): mixed
    {
        $value = $data;
        foreach ($keys as $key) {
            self::assertIsArray($value);
            self::assertArrayHasKey($key, $value, 'no ' . implode('.', $keys));
            $value = $value[$key];
        }
        return $value;
    }

    /**
     * A parameter, through its `$ref` to `components/parameters`.
     *
     * @param array<mixed> $parameter
     * @return array<mixed>
     */
    private static function parameter(array $parameter): array
    {
        $ref = $parameter['$ref'] ?? null;
        if (!is_string($ref)) {
            return $parameter;
        }
        $components = self::spec()['components'] ?? null;
        self::assertIsArray($components);
        self::assertIsArray($components['parameters'] ?? null);
        $found = $components['parameters'][substr($ref, (int) strrpos($ref, '/') + 1)] ?? null;
        self::assertIsArray($found, "no parameter {$ref}");
        return $found;
    }

    /**
     * @param array<mixed> $schema
     * @return array<mixed>
     */
    private static function deref(array $schema): array
    {
        $ref = $schema['$ref'] ?? null;
        if (!is_string($ref)) {
            return $schema;
        }
        $name = substr($ref, (int) strrpos($ref, '/') + 1);
        return self::deref(self::schema($name));
    }

    /** @return array<mixed> */
    private static function schema(string $name): array
    {
        $components = self::spec()['components'] ?? null;
        self::assertIsArray($components);
        self::assertIsArray($components['schemas'] ?? null);
        $schema = $components['schemas'][$name] ?? null;
        self::assertIsArray($schema, "no schema {$name}");
        return $schema;
    }

    /**
     * The schema's parts: itself, its allOf/oneOf/anyOf options and, for an array, its items.
     *
     * @param array<mixed> $schema
     * @return list<array<mixed>>
     */
    private static function parts(array $schema): array
    {
        $s = self::deref($schema);
        $nested = [];
        foreach (['allOf', 'oneOf', 'anyOf'] as $key) {
            foreach ((array) ($s[$key] ?? []) as $option) {
                if (is_array($option)) {
                    $nested[] = $option;
                }
            }
        }
        if (is_array($s['items'] ?? null)) {
            $nested[] = $s['items'];
        }
        $out = [$s];
        foreach ($nested as $n) {
            array_push($out, ...self::parts($n));
        }
        return $out;
    }

    /**
     * @param array<mixed> $schema
     * @return array<mixed>
     */
    private static function props(array $schema): array
    {
        return is_array($schema['properties'] ?? null) ? $schema['properties'] : [];
    }

    /**
     * `RenderOptions.cmyk.profile` -> that schema, through $ref, allOf, oneOf and array items.
     *
     * @return array<mixed>
     */
    private static function at(string $pointer): array
    {
        $path = explode('.', $pointer);
        $schema = self::schema((string) array_shift($path));
        foreach ($path as $key) {
            $found = null;
            foreach (self::parts($schema) as $part) {
                $props = self::props($part);
                if (is_array($props[$key] ?? null)) {
                    $found = $props[$key];
                    break;
                }
            }
            self::assertNotNull($found, "no field {$key} in {$pointer}");
            $schema = $found;
        }
        return self::deref($schema);
    }

    /** @return list<string> */
    private static function specFields(string $pointer): array
    {
        $keys = [];
        foreach (self::parts(self::at($pointer)) as $part) {
            foreach (array_keys(self::props($part)) as $key) {
                $keys[] = (string) $key;
            }
        }
        return self::sorted(array_unique($keys));
    }

    /**
     * The enum's values, without `null` (the shape says `|null` for that).
     *
     * @return list<string>
     */
    private static function specEnum(string $pointer): array
    {
        $values = [];
        foreach (self::parts(self::at($pointer)) as $part) {
            foreach ((array) ($part['enum'] ?? []) as $value) {
                if ($value === null) {
                    continue;
                }
                $values[] = is_bool($value) ? ($value ? 'true' : 'false') : (is_scalar($value) ? (string) $value : '');
            }
        }
        self::assertNotEmpty($values, "no enum at {$pointer}");
        return self::sorted(array_unique($values));
    }

    // ------------------------------------------------------------ src/Types.php

    /** @return array<string, string> */
    private static function aliases(): array
    {
        if (self::$aliases !== null) {
            return self::$aliases;
        }
        $doc = (new \ReflectionClass(Types::class))->getDocComment();
        self::assertIsString($doc);
        $lines = [];
        foreach (explode("\n", $doc) as $line) {
            $lines[] = (string) preg_replace('#^\s*(/\*\*|\*/|\*)\s?#', '', $line);
        }
        $aliases = [];
        $count = count($lines);
        for ($i = 0; $i < $count; $i++) {
            if (preg_match('/^@phpstan-type (\w+) (.*)$/', $lines[$i], $m) !== 1) {
                continue;
            }
            $text = $m[2];
            // A shape continues until its braces balance.
            while (substr_count($text, '{') > substr_count($text, '}') && $i + 1 < $count) {
                $text .= ' ' . trim($lines[++$i]);
            }
            $aliases[$m[1]] = trim($text);
        }
        return self::$aliases = $aliases;
    }

    private static function aliasType(string $alias): string
    {
        $aliases = self::aliases();
        self::assertArrayHasKey($alias, $aliases, "no @phpstan-type {$alias} in src/Types.php");
        return $aliases[$alias];
    }

    /**
     * The top-level fields of a shape: `name => type`.
     *
     * @return array<string, string>
     */
    private static function shape(string $alias): array
    {
        $type = self::aliasType($alias);
        self::assertMatchesRegularExpression('/^array\{.*\}$/s', $type, "{$alias} is not an array shape");
        $inner = substr($type, 6, -1);
        $fields = [];
        foreach (self::splitTopLevel($inner, ',') as $piece) {
            $piece = trim($piece);
            if ($piece === '') {
                continue;
            }
            if (preg_match('/^(\w+)\??:\s*(.+)$/s', $piece, $m) !== 1) {
                self::fail("bad field in {$alias}: {$piece}");
            }
            $fields[$m[1]] = trim($m[2]);
        }
        return $fields;
    }

    /** @return list<string> */
    private static function shapeKeys(string $alias): array
    {
        return self::sorted(array_keys(self::shape($alias)));
    }

    /** @return list<string> */
    private static function splitTopLevel(string $text, string $separator): array
    {
        $pieces = [];
        $depth = 0;
        $current = '';
        $length = strlen($text);
        for ($i = 0; $i < $length; $i++) {
            $ch = $text[$i];
            if ($ch === '{' || $ch === '<' || $ch === '(') {
                $depth++;
            } elseif ($ch === '}' || $ch === '>' || $ch === ')') {
                $depth--;
            }
            if ($ch === $separator && $depth === 0) {
                $pieces[] = $current;
                $current = '';
                continue;
            }
            $current .= $ch;
        }
        $pieces[] = $current;
        return $pieces;
    }

    /**
     * Every string literal of an alias (`SocialPlatform`) or a shape's field
     * (`WebhookSubscription.status`), also through `|null`, `list<…>` and
     * other aliases that are unions of literals.
     *
     * @return list<string>
     */
    private static function literals(string $ref): array
    {
        if (str_contains($ref, '.')) {
            [$alias, $field] = explode('.', $ref, 2);
            $fields = self::shape($alias);
            self::assertArrayHasKey($field, $fields, "no field {$field} in {$alias}");
            $type = $fields[$field];
        } else {
            $type = self::aliasType($ref);
        }
        return self::sorted(array_unique(self::literalsOf($type)));
    }

    /** @return list<string> */
    private static function literalsOf(string $type): array
    {
        if (str_starts_with($type, 'array{')) {
            return [];
        }
        preg_match_all("/'([^']*)'/", $type, $quoted);
        $values = $quoted[1];
        preg_match_all('/\b([A-Z]\w*)\b/', (string) preg_replace("/'[^']*'/", '', $type), $names);
        foreach ($names[1] as $name) {
            if (isset(self::aliases()[$name])) {
                array_push($values, ...self::literalsOf(self::aliases()[$name]));
            }
        }
        return $values;
    }

    /**
     * @param array<mixed> $values
     * @return list<string>
     */
    private static function sorted(array $values): array
    {
        $strings = array_map(static fn ($v): string => is_scalar($v) ? (string) $v : '', array_values($values));
        sort($strings, SORT_STRING);
        return $strings;
    }
}
