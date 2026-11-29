<?php

declare(strict_types=1);

namespace JamFrame;

/** Options every call accepts as its last argument. */
final class RequestOptions
{
    public function __construct(
        /** Seconds; overrides the client's `timeout` for this call. */
        public readonly ?float $timeout = null,
        /** Overrides the client's `maxRetries` for this call. */
        public readonly ?int $maxRetries = null,
    ) {
    }
}
