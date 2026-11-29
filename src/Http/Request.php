<?php

declare(strict_types=1);

namespace JamFrame\Http;

/** One HTTP request, as the client hands it to a Transport. */
final class Request
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly string $method,
        public readonly string $url,
        public readonly array $headers,
        public readonly ?string $body,
        /** Seconds before the request is abandoned. */
        public readonly float $timeout,
    ) {
    }
}
