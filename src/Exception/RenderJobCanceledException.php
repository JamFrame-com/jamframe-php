<?php

declare(strict_types=1);

namespace JamFrame\Exception;

/**
 * A render job ended `canceled`: it was canceled before it started
 * (`renderJobs->cancel()`). Nothing was rendered and no credits were charged.
 *
 * @phpstan-import-type RenderJob from \JamFrame\Types
 */
class RenderJobCanceledException extends SdkException
{
    /**
     * @param RenderJob $job
     */
    public function __construct(public readonly array $job)
    {
        parent::__construct('The render job was canceled. No credits were charged.');
    }
}
