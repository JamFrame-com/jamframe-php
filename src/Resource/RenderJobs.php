<?php

declare(strict_types=1);

namespace JamFrame\Resource;

use JamFrame\Exception\RenderJobFailedException;
use JamFrame\Exception\WaitTimeoutException;
use JamFrame\RequestOptions;

/**
 * Render jobs: MP4 renders and `async` renders.
 *
 * @phpstan-import-type RenderJob from \JamFrame\Types
 * @phpstan-import-type SucceededRenderJob from \JamFrame\Types
 */
final class RenderJobs extends Resource
{
    /**
     * `GET /render-jobs/{id}`.
     *
     * @return RenderJob
     */
    public function get(string $id, ?RequestOptions $options = null): array
    {
        /** @var RenderJob */
        return $this->call('GET', '/render-jobs/' . self::enc($id), 'job', options: $options);
    }

    /**
     * Polls a job until it succeeds: first after `$pollInterval` seconds, then
     * ×1.5 each time, at most 5 s apart. Throws RenderJobFailedException when
     * it fails and WaitTimeoutException after `$timeout` seconds.
     *
     * @param (callable(RenderJob): void)|null $onProgress
     * @return SucceededRenderJob
     * @throws RenderJobFailedException
     * @throws WaitTimeoutException
     */
    public function wait(
        string $id,
        float $timeout = 600.0,
        float $pollInterval = 1.0,
        ?callable $onProgress = null,
        ?RequestOptions $options = null,
    ): array {
        $pollOptions = new RequestOptions(maxRetries: $options?->maxRetries);
        /** @var SucceededRenderJob */
        return $this->client->poll(
            $id,
            'Render job',
            fn (): array => $this->get($id, $pollOptions),
            static function (array $job): bool {
                if ($job['status'] === 'failed') {
                    throw new RenderJobFailedException($job);
                }
                return $job['status'] === 'succeeded' && $job['result'] !== null;
            },
            $timeout,
            $pollInterval,
            $onProgress,
        );
    }
}
