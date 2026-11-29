<?php

declare(strict_types=1);

namespace JamFrame\Exception;

/** 429: rate limited. `retryAfter` is in seconds when the API said. */
class RateLimitException extends ApiException
{
    public readonly ?float $retryAfter;

    /**
     * @param array<string, string> $headers
     */
    public function __construct(int $status, mixed $body, array $headers = [])
    {
        parent::__construct($status, $body, $headers);
        $this->retryAfter = self::retryAfterSeconds($headers, $this->detail);
    }

    /**
     * `Retry-After` (seconds or an HTTP date), else the envelope's `detail.retryAfter`.
     *
     * @param array<string, string> $headers
     * @param array<string, mixed>|null $detail
     */
    public static function retryAfterSeconds(array $headers, ?array $detail, ?float $now = null): ?float
    {
        $raw = trim($headers['retry-after'] ?? '');
        if ($raw !== '') {
            if (is_numeric($raw) && (float) $raw >= 0) {
                return (float) $raw;
            }
            $date = strtotime($raw);
            if ($date !== false) {
                return max(0.0, $date - ($now ?? microtime(true)));
            }
        }
        $fromBody = $detail['retryAfter'] ?? null;
        if (is_int($fromBody) || is_float($fromBody) || (is_string($fromBody) && is_numeric($fromBody))) {
            $seconds = (float) $fromBody;
            return $seconds >= 0 ? $seconds : null;
        }
        return null;
    }
}
