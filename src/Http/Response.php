<?php

declare(strict_types=1);

namespace JamFrame\Http;

/** One HTTP response, as a Transport hands it back. */
final class Response
{
    /** @var array<string, string> Lower-case header names. */
    public readonly array $headers;

    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly int $status,
        array $headers,
        public readonly string $body,
    ) {
        $this->headers = array_change_key_case($headers, CASE_LOWER);
    }
}
