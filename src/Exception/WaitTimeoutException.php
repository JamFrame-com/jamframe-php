<?php

declare(strict_types=1);

namespace JamFrame\Exception;

/**
 * Waiting for a job (a render job, a design generation or a workflow run)
 * took longer than allowed. The job keeps running on the server.
 */
class WaitTimeoutException extends SdkException
{
    /**
     * @param array<mixed>|null $lastJob The job as last seen.
     */
    public function __construct(
        public readonly string $jobId,
        float $timeout,
        public readonly ?array $lastJob = null,
        string $what = 'Render job',
    ) {
        $status = isset($lastJob['status']) && is_string($lastJob['status']) ? $lastJob['status'] : 'unknown';
        parent::__construct(sprintf('%s %s did not finish within %d s (last status: %s)', $what, $jobId, (int) round($timeout), $status));
    }
}
