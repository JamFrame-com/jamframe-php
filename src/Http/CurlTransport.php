<?php

declare(strict_types=1);

namespace JamFrame\Http;

use JamFrame\Exception\ApiConnectionException;
use JamFrame\Exception\ApiTimeoutException;
use JamFrame\Exception\SdkException;

/** The default Transport: PHP's curl extension, one reused handle (keep-alive). */
final class CurlTransport implements Transport
{
    private ?\CurlHandle $handle = null;

    /**
     * @param array<int, mixed> $curlOptions Extra `CURLOPT_*` options, e.g. a proxy.
     */
    public function __construct(
        private readonly array $curlOptions = [],
        /** Seconds to wait for the connection (at most the request's timeout). */
        private readonly float $connectTimeout = 10.0,
    ) {
        if (!function_exists('curl_init')) {
            throw new SdkException('The curl extension is not loaded: install php-curl, or pass your own Transport');
        }
    }

    public function send(Request $request): Response
    {
        if ($this->handle === null) {
            $handle = curl_init();
            if ($handle === false) {
                throw new ApiConnectionException('curl_init() failed');
            }
            $this->handle = $handle;
        } else {
            curl_reset($this->handle);
        }
        $handle = $this->handle;

        $headers = [];
        foreach ($request->headers as $name => $value) {
            $headers[] = $name . ': ' . $value;
        }
        // curl adds "Expect: 100-continue" to large bodies, which costs a round trip.
        $headers[] = 'Expect:';

        $responseHeaders = [];
        $timeoutMs = max(1, (int) ceil($request->timeout * 1000));
        $options = [
            CURLOPT_URL => $request->url,
            CURLOPT_CUSTOMREQUEST => $request->method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT_MS => $timeoutMs,
            CURLOPT_CONNECTTIMEOUT_MS => min($timeoutMs, max(1, (int) ceil($this->connectTimeout * 1000))),
            CURLOPT_ENCODING => '',
            CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$responseHeaders): int {
                $colon = strpos($line, ':');
                if ($colon === false) {
                    // A status line: a new response (after a 100 Continue) starts over.
                    if (str_starts_with($line, 'HTTP/')) {
                        $responseHeaders = [];
                    }
                } else {
                    $responseHeaders[strtolower(trim(substr($line, 0, $colon)))] = trim(substr($line, $colon + 1));
                }
                return strlen($line);
            },
        ];
        if ($request->method === 'HEAD') {
            $options[CURLOPT_NOBODY] = true;
        }
        if ($request->body !== null) {
            $options[CURLOPT_POSTFIELDS] = $request->body;
        }
        curl_setopt_array($handle, $this->curlOptions + $options);

        $body = curl_exec($handle);
        if (!is_string($body)) {
            $errno = curl_errno($handle);
            $error = curl_error($handle);
            $path = (string) parse_url($request->url, PHP_URL_PATH);
            if ($errno === CURLE_OPERATION_TIMEDOUT) {
                throw new ApiTimeoutException(sprintf('%s %s timed out after %s s', $request->method, $path, $request->timeout));
            }
            throw new ApiConnectionException(sprintf('%s %s failed: %s', $request->method, $request->url, $error !== '' ? $error : 'curl error ' . $errno));
        }
        /** @var array<string, string> $responseHeaders */
        return new Response((int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE), $responseHeaders, $body);
    }
}
