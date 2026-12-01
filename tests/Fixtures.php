<?php

declare(strict_types=1);

namespace JamFrame\Tests;

/** Answers shaped like the API's. */
final class Fixtures
{
    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    public static function renderResult(array $overrides = []): array
    {
        return $overrides + [
            'content' => 'https://cdn.example.test/r/abc.png',
            'urls' => ['https://cdn.example.test/r/abc.png'],
            'expiresAt' => '2026-11-29T10:05:00.000Z',
            'type' => 'url',
            'format' => 'png',
            'pages' => [1],
            'credits' => 1,
            'renderId' => 'rnd_1',
            'responseTime' => 812,
        ];
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    public static function renderJob(string $status, array $overrides = []): array
    {
        return $overrides + [
            'id' => 'job_1',
            'status' => $status,
            'progress' => $status === 'succeeded' ? 1 : 0.4,
            'format' => 'mp4',
            'templateId' => 'tpl_1',
            'tag' => null,
            'createdAt' => '2026-11-29T10:00:00.000Z',
            'startedAt' => $status === 'queued' || $status === 'canceled' ? null : '2026-11-29T10:00:01.000Z',
            'finishedAt' => in_array($status, ['succeeded', 'failed', 'canceled'], true) ? '2026-11-29T10:01:00.000Z' : null,
            'result' => $status === 'succeeded' ? self::renderResult(['format' => 'mp4', 'content' => 'https://cdn.example.test/r/v.mp4', 'duration' => 12]) : null,
            'error' => $status === 'failed' ? ['error' => 'INTERNAL', 'message' => 'The render failed'] : null,
        ];
    }

    /** @return array<string, mixed> */
    public static function design(string $id = 'tpl_1'): array
    {
        return [
            'id' => $id,
            'name' => 'Quote card',
            'orientation' => 'square',
            'pages' => 1,
            'animated' => false,
            'createdAt' => '2026-11-01T00:00:00.000Z',
            'updatedAt' => '2026-11-02T00:00:00.000Z',
        ];
    }

    /** @return array<string, mixed> */
    public static function generateJob(string $status): array
    {
        $job = ['jobId' => 'gen_1', 'status' => $status, 'createdAt' => '2026-11-29T10:00:00.000Z'];
        if ($status === 'succeeded') {
            $job['design'] = self::design('tpl_new') + ['parameters' => [], 'sizes' => [], 'editorUrl' => 'https://app.example.test/editor/tpl_new'];
            $job['creditsCharged'] = 20;
        }
        if ($status === 'failed') {
            $job['error'] = ['error' => 'AI_BAD_OUTPUT', 'message' => 'The design agent gave up'];
        }
        return $job;
    }
}
