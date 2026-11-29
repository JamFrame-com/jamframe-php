<?php

declare(strict_types=1);

namespace JamFrame\Exception;

/**
 * A design generation ended `failed`. `errorCode` and the message come from
 * the job's error. Its AI credits were refunded.
 *
 * @phpstan-import-type DesignGenerateJob from \JamFrame\Types
 */
class DesignJobFailedException extends SdkException
{
    public readonly string $errorCode;

    /**
     * @param DesignGenerateJob $job
     */
    public function __construct(public readonly array $job)
    {
        $error = $job['error'] ?? null;
        parent::__construct($error['message'] ?? 'Design generation ' . $job['jobId'] . ' failed');
        $this->errorCode = $error['error'] ?? 'INTERNAL';
    }
}
