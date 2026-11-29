<?php

declare(strict_types=1);

namespace JamFrame\Http;

use JamFrame\Exception\ApiConnectionException;
use JamFrame\Exception\ApiTimeoutException;

/**
 * Sends requests. The default is CurlTransport; pass your own to the client
 * (proxies, instrumentation, tests).
 */
interface Transport
{
    /**
     * Sends the request and returns the response, whatever its status.
     *
     * @throws ApiTimeoutException when it takes longer than `$request->timeout`
     * @throws ApiConnectionException when no response came back
     */
    public function send(Request $request): Response;
}
