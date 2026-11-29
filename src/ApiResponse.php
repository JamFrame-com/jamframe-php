<?php

declare(strict_types=1);

namespace JamFrame;

/** What `Client::request()` returns: the status, the parsed JSON body and the headers. */
final class ApiResponse
{
    /**
     * @param array<string, string> $headers Lower-case names.
     */
    public function __construct(
        public readonly int $status,
        public readonly mixed $data,
        public readonly array $headers,
    ) {
    }
}
