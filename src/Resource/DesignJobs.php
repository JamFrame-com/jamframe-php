<?php

declare(strict_types=1);

namespace JamFrame\Resource;

use JamFrame\Exception\DesignJobFailedException;
use JamFrame\Exception\WaitTimeoutException;
use JamFrame\RequestOptions;

/**
 * Design generations started by `designs->generate()` or `designs->generateAsync()`.
 *
 * @phpstan-import-type DesignGenerateJob from \JamFrame\Types
 * @phpstan-import-type GeneratedDesign from \JamFrame\Types
 */
final class DesignJobs extends Resource
{
    /**
     * `GET /designs/generate/{jobId}`.
     *
     * @return DesignGenerateJob
     */
    public function get(string $jobId, ?RequestOptions $options = null): array
    {
        /** @var DesignGenerateJob */
        return $this->call('GET', '/designs/generate/' . self::enc($jobId), 'data', options: $options);
    }

    /**
     * Polls a generation until it succeeds (returned, with `design`). Throws
     * DesignJobFailedException when it fails and WaitTimeoutException after
     * `$timeout` seconds.
     *
     * @param (callable(DesignGenerateJob): void)|null $onProgress
     * @return DesignGenerateJob&array{status: 'succeeded', design: GeneratedDesign}
     * @throws DesignJobFailedException
     * @throws WaitTimeoutException
     */
    public function wait(
        string $jobId,
        float $timeout = 600.0,
        float $pollInterval = 1.0,
        ?callable $onProgress = null,
        ?RequestOptions $options = null,
    ): array {
        $pollOptions = new RequestOptions(maxRetries: $options?->maxRetries);
        /** @var DesignGenerateJob&array{status: 'succeeded', design: GeneratedDesign} */
        return $this->client->poll(
            $jobId,
            'Design generation',
            fn (): array => $this->get($jobId, $pollOptions),
            static function (array $job): bool {
                if ($job['status'] === 'failed') {
                    throw new DesignJobFailedException($job);
                }
                return $job['status'] === 'succeeded' && isset($job['design']);
            },
            $timeout,
            $pollInterval,
            $onProgress,
        );
    }
}
