<?php

declare(strict_types=1);

namespace JamFrame\Exception;

/**
 * A render job ended `failed`. `errorCode` and the message come from the
 * job's error. No credits were charged.
 *
 * @phpstan-import-type RenderJob from \JamFrame\Types
 */
class RenderJobFailedException extends SdkException
{
    public readonly string $errorCode;

    /**
     * @param RenderJob $job
     */
    public function __construct(public readonly array $job)
    {
        $error = $job['error'] ?? null;
        parent::__construct($error['message'] ?? 'Render job ' . $job['id'] . ' failed');
        $this->errorCode = $error['error'] ?? 'INTERNAL';
    }
}
