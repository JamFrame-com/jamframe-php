<?php

declare(strict_types=1);

namespace JamFrame\Tests;

use JamFrame\Exception\ApiConnectionException;
use JamFrame\Http\Request;
use JamFrame\Http\Response;
use JamFrame\Http\Transport;

/**
 * A scripted Transport: answers from a queue (or a handler) and records
 * every request. With an empty queue and no handler it answers 404.
 */
final class MockTransport implements Transport
{
    /** @var list<Request> */
    public array $requests = [];
    /** @var list<Response|ApiConnectionException|\Closure(Request): Response> */
    private array $queue = [];

    /**
     * @param (\Closure(Request): Response)|null $handler Answers when the queue is empty.
     */
    public function __construct(private ?\Closure $handler = null)
    {
    }

    /**
     * @param array<string, string> $headers
     */
    public function push(int $status, mixed $body = null, array $headers = []): self
    {
        $text = is_string($body) ? $body : ($body === null ? '' : json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
        $this->queue[] = new Response($status, $headers + ['content-type' => 'application/json'], $text);
        return $this;
    }

    public function pushError(ApiConnectionException $error): self
    {
        $this->queue[] = $error;
        return $this;
    }

    public function send(Request $request): Response
    {
        $this->requests[] = $request;
        $next = array_shift($this->queue);
        if ($next instanceof ApiConnectionException) {
            throw $next;
        }
        if ($next instanceof Response) {
            return $next;
        }
        if ($next instanceof \Closure) {
            return $next($request);
        }
        if ($this->handler !== null) {
            return ($this->handler)($request);
        }
        return new Response(404, [], '{"error":"NOT_FOUND","message":"Not found"}');
    }

    public function last(): Request
    {
        $last = end($this->requests);
        if ($last === false) {
            throw new \LogicException('No request was sent');
        }
        return $last;
    }

    /**
     * The last request's JSON body.
     *
     * @return array<mixed>
     */
    public function lastJson(): array
    {
        $body = $this->last()->body;
        $decoded = json_decode((string) $body, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) {
            throw new \LogicException('The body is not a JSON object or array');
        }
        return $decoded;
    }

    /** The last request's path and query, without the origin. */
    public function lastPath(): string
    {
        $url = $this->last()->url;
        $path = (string) parse_url($url, PHP_URL_PATH);
        $query = parse_url($url, PHP_URL_QUERY);
        return is_string($query) ? $path . '?' . $query : $path;
    }
}
