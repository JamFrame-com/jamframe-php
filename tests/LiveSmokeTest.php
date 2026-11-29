<?php

declare(strict_types=1);

namespace JamFrame\Tests;

use JamFrame\Brand;
use JamFrame\Client;
use JamFrame\Exception\NotFoundException;
use PHPUnit\Framework\Attributes\Depends;

/**
 * Live smoke test against a running API. Skipped unless
 * JAMFRAME_SMOKE_API_KEY is set; JAMFRAME_SMOKE_BASE_URL defaults to the
 * local dev API. Spends 2 credits (two one-page PNG renders of a library
 * template). Run: `JAMFRAME_SMOKE_API_KEY=jf_live_… composer test:smoke`.
 *
 * @phpstan-import-type DesignDetail from \JamFrame\Types
 */
final class LiveSmokeTest extends \PHPUnit\Framework\TestCase
{
    private static ?Client $client = null;

    protected function setUp(): void
    {
        if (self::key() === null) {
            self::markTestSkipped('set ' . Brand::SMOKE_API_KEY_ENV . ' to run');
        }
    }

    private static function key(): ?string
    {
        $key = getenv(Brand::SMOKE_API_KEY_ENV);
        return is_string($key) && $key !== '' ? $key : null;
    }

    private static function client(): Client
    {
        if (self::$client === null) {
            $baseUrl = getenv(Brand::SMOKE_BASE_URL_ENV);
            self::$client = new Client(apiKey: (string) self::key(), baseUrl: is_string($baseUrl) && $baseUrl !== '' ? $baseUrl : 'http://localhost:3100');
        }
        return self::$client;
    }

    public function testAuthenticates(): void
    {
        self::assertNotSame('', self::client()->whoami()['username']);
    }

    /**
     * @return DesignDetail
     */
    public function testFindsAOnePageStillTemplateInTheLibrary(): array
    {
        $client = self::client();
        $client->designs->list(['limit' => 5]);
        $template = null;
        $seen = 0;
        foreach ($client->designs->iterate(['source' => 'library', 'limit' => 20]) as $design) {
            $seen++;
            if ($design['animated'] || $design['pages'] !== 1) {
                continue;
            }
            $detail = $client->designs->get($design['id']);
            $media = array_filter($detail['parameters'], static fn (array $p): bool => in_array($p['type'], ['video', 'audio', 'subtitles'], true));
            if ($media === []) {
                $template = $detail;
                break;
            }
        }
        self::assertGreaterThan(0, $seen, 'the template library is empty');
        self::assertNotNull($template, 'no one-page still template in the library');
        // The name search finds it, ignoring case.
        $found = $client->designs->list(['source' => 'library', 'q' => strtoupper($template['name']), 'limit' => 100]);
        self::assertContains($template['id'], array_column($found['designs'], 'id'), 'q did not find the template by name');
        return $template;
    }

    /**
     * @param DesignDetail $template
     */
    #[Depends('testFindsAOnePageStillTemplateInTheLibrary')]
    public function testRendersAPngSynchronously(array $template): string
    {
        $text = null;
        foreach ($template['parameters'] as $parameter) {
            if ($parameter['type'] === 'text' || $parameter['type'] === 'variable') {
                $text = $parameter['key'];
                break;
            }
        }
        $out = self::client()->render([
            'templateId' => $template['id'],
            'modifications' => $text !== null ? [$text => 'SDK smoke test'] : [],
            'response' => ['format' => 'png'],
        ]);
        self::assertSame('png', $out['data']['format']);
        self::assertSame(1, $out['data']['credits']);
        self::assertMatchesRegularExpression('#^https?://.+\.png#', Client::fileUrls($out['data']['content'])[0] ?? '');
        return $out['data']['renderId'];
    }

    /**
     * @param DesignDetail $template
     */
    #[Depends('testFindsAOnePageStillTemplateInTheLibrary')]
    public function testRendersAsAJobAndWaits(array $template): void
    {
        $statuses = [];
        $job = self::client()->renderAndWait(
            ['templateId' => $template['id'], 'response' => ['format' => 'png']],
            timeout: 120,
            onProgress: static function (array $j) use (&$statuses): void {
                $statuses[] = $j['status'];
            },
        );
        self::assertSame('succeeded', $job['status']);
        self::assertSame(1, $job['result']['credits']);
        self::assertSame('succeeded', end($statuses));
    }

    /**
     * @param DesignDetail $template
     */
    #[Depends('testFindsAOnePageStillTemplateInTheLibrary')]
    #[Depends('testRendersAPngSynchronously')]
    public function testFindsTheRenderInTheLog(array $template, string $renderId): void
    {
        $client = self::client();
        $page = $client->renders->list(['limit' => 10, 'designId' => $template['id']]);
        self::assertContains($renderId, array_column($page['renders'], 'id'), 'render not in the log');
        self::assertGreaterThanOrEqual(0, $page['totals']['creditsUsed']);
        $one = $client->renders->get($renderId);
        self::assertSame($renderId, $one['id']);
        self::assertSame('succeeded', $one['status']);
    }

    /**
     * @param DesignDetail $template
     */
    #[Depends('testFindsAOnePageStillTemplateInTheLibrary')]
    public function testSignsAUrl(array $template): void
    {
        $signed = self::client()->signedUrls->create(['templateId' => $template['id'], 'response' => ['format' => 'png'], 'expiresIn' => 300]);
        self::assertMatchesRegularExpression('#/r/s/.+\.png$#', $signed['data']['url']);
    }

    #[Depends('testRendersAPngSynchronously')]
    public function testPostsToASandboxAccountIfThereIsOne(string $renderId): void
    {
        $client = self::client();
        $sandbox = null;
        foreach ($client->social->accounts->list() as $account) {
            if ($account['sandbox'] && $account['status'] === 'active') {
                $sandbox = $account;
                break;
            }
        }
        $client->social->posts->list(['limit' => 5]);
        if ($sandbox === null) {
            self::markTestSkipped('no active sandbox social account in this workspace');
        }
        $post = $client->social->posts->create(['renderId' => $renderId, 'accounts' => [$sandbox['id']], 'caption' => 'SDK smoke test (sandbox)'])['post'];
        for ($i = 0; $i < 30 && !in_array($post['status'], ['published', 'partial', 'failed', 'canceled'], true); $i++) {
            sleep(1);
            $post = $client->social->posts->get($post['id']);
        }
        self::assertSame('published', $post['status']);
    }

    public function testReadsAiStatusWorkflowsAndAnalytics(): void
    {
        $client = self::client();
        $ai = $client->ai->status();
        self::assertContains($ai['status'], ['live', 'mock', 'off']);
        self::assertGreaterThanOrEqual(0, $ai['credits']['used']);
        $workflows = $client->workflows->list();
        if ($workflows !== []) {
            $client->workflows->runs->list($workflows[0]['id'], ['limit' => 1]);
        }
        self::assertGreaterThan(0, $client->social->analytics->overview()['range']['days']);
        $daily = $client->social->analytics->daily(['platform' => ['instagram', 'linkedin']]);
        self::assertCount($daily['range']['days'], $daily['days']);
        $client->social->analytics->insights();
    }

    public function testCreatesReadsAndDeletesAWebhookSubscription(): void
    {
        $subscriptions = self::client()->webhooks->subscriptions;
        $created = $subscriptions->create(['url' => 'https://example.com/jamframe-sdk-smoke', 'events' => ['design.deleted']]);
        $id = $created['subscription']['id'];
        try {
            self::assertStringStartsWith('wh_sec_', $created['signingSecret']);
            self::assertSame(['design.deleted'], $subscriptions->get($id)['events']);
        } finally {
            $subscriptions->delete($id);
        }
        $this->expectException(NotFoundException::class);
        $subscriptions->get($id);
    }
}
