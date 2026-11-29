<?php

declare(strict_types=1);

namespace JamFrame\Resource;

use JamFrame\Client;
use JamFrame\RequestOptions;

/** @internal */
abstract class Resource
{
    public function __construct(protected readonly Client $client)
    {
    }

    /** One path segment, URL-encoded. */
    protected static function enc(string $value): string
    {
        return rawurlencode($value);
    }

    /**
     * Sends a request and returns `$key` of the JSON body (or the whole body).
     *
     * @param array<string, scalar|null> $query
     */
    protected function call(
        string $method,
        string $path,
        ?string $key = null,
        array $query = [],
        mixed $body = null,
        ?bool $idempotent = null,
        ?RequestOptions $options = null,
    ): mixed {
        $data = $this->client->request($method, $path, $query, $body, $idempotent, $options)->data;
        if ($key === null) {
            return $data;
        }
        return is_array($data) ? ($data[$key] ?? null) : null;
    }

    /**
     * Iterates every item of a cursor-paginated list.
     *
     * @param callable(string|null): array<string, mixed> $fetchPage
     * @return \Generator<int, mixed>
     */
    protected static function paginate(callable $fetchPage, string $itemsKey, ?string $cursor = null): \Generator
    {
        for (;;) {
            $page = $fetchPage($cursor);
            $items = $page[$itemsKey] ?? [];
            if (!is_array($items)) {
                return;
            }
            yield from array_values($items);
            $pagination = $page['pagination'] ?? null;
            $next = is_array($pagination) ? ($pagination['nextCursor'] ?? null) : null;
            if (!is_array($pagination) || ($pagination['hasMore'] ?? false) !== true || !is_string($next) || $next === '') {
                return;
            }
            $cursor = $next;
        }
    }
}
