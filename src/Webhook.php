<?php

declare(strict_types=1);

namespace JamFrame;

use JamFrame\Exception\WebhookSignatureException;

/**
 * Verifies webhook deliveries.
 *
 * ```php
 * $payload = file_get_contents('php://input');
 * try {
 *     $event = Webhook::constructEvent($payload, getallheaders(), getenv('JAMFRAME_WEBHOOK_SECRET'));
 * } catch (WebhookSignatureException) {
 *     http_response_code(400);
 *     exit;
 * }
 * ```
 *
 * @phpstan-import-type WebhookEvent from Types
 */
final class Webhook
{
    /** Headers on every delivery (brand-neutral on purpose). */
    public const HEADER_EVENT = 'x-webhook-event';
    public const HEADER_DELIVERY = 'x-webhook-delivery';
    public const HEADER_TIMESTAMP = 'x-webhook-timestamp';
    public const HEADER_SIGNATURE = 'x-webhook-signature';

    /** Deliveries older (or newer) than this many seconds are refused by default. */
    public const DEFAULT_TOLERANCE = 300;

    private function __construct()
    {
    }

    /**
     * Checks a delivery's `X-Webhook-Signature` (`t=<unix>,v1=<hex>`): the
     * HMAC-SHA256 of `"{t}.{rawBody}"` keyed with the subscription's signing
     * secret, and a timestamp within the tolerance. Pass the **raw** body
     * (`file_get_contents('php://input')`): re-encoded JSON has different
     * bytes. `$secret` may be a list (the old and new secret while you
     * rotate). `$signature` is the header value, or the request's headers
     * (`getallheaders()`, `$_SERVER`, or a PSR-7 `getHeaders()`).
     *
     * @param string|array<string, string|list<string>>|null $signature
     * @param string|list<string> $secret
     * @param int|null $now Current Unix time (for tests).
     */
    public static function verifySignature(
        string $payload,
        string|array|null $signature,
        string|array $secret,
        int $tolerance = self::DEFAULT_TOLERANCE,
        ?int $now = null,
    ): bool {
        try {
            self::check($payload, $signature, $secret, $tolerance, $now);
            return true;
        } catch (WebhookSignatureException) {
            return false;
        }
    }

    /**
     * Verifies the signature and returns the decoded event, or throws
     * WebhookSignatureException.
     *
     * @param string|array<string, string|list<string>>|null $signature
     * @param string|list<string> $secret
     * @return WebhookEvent
     * @throws WebhookSignatureException
     */
    public static function constructEvent(
        string $payload,
        string|array|null $signature,
        string|array $secret,
        int $tolerance = self::DEFAULT_TOLERANCE,
        ?int $now = null,
    ): array {
        self::check($payload, $signature, $secret, $tolerance, $now);
        try {
            $event = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new WebhookSignatureException('The webhook body is not JSON');
        }
        if (!is_array($event) || !isset($event['type']) || !is_string($event['type'])) {
            throw new WebhookSignatureException('The webhook body is not an event');
        }
        /** @var WebhookEvent $event */
        return $event;
    }

    /**
     * Builds an `X-Webhook-Signature` value for a body, as the server does.
     * For testing your own endpoint.
     */
    public static function sign(string $payload, string $secret, ?int $timestamp = null): string
    {
        $timestamp ??= time();
        return 't=' . $timestamp . ',v1=' . self::hmac($secret, $timestamp, $payload);
    }

    /**
     * @param string|array<string, string|list<string>>|null $signature
     * @param string|list<string> $secret
     */
    private static function check(string $payload, string|array|null $signature, string|array $secret, int $tolerance, ?int $now): void
    {
        $header = is_array($signature) ? self::header($signature, self::HEADER_SIGNATURE) : $signature;
        if ($header === null || $header === '') {
            throw new WebhookSignatureException('Missing X-Webhook-Signature header');
        }
        $secrets = array_values(array_filter(is_string($secret) ? [$secret] : $secret, static fn (string $s): bool => $s !== ''));
        if ($secrets === []) {
            throw new WebhookSignatureException('No signing secret given');
        }

        $timestamp = null;
        $candidates = [];
        foreach (explode(',', $header) as $part) {
            $eq = strpos($part, '=');
            if ($eq === false) {
                continue;
            }
            $key = trim(substr($part, 0, $eq));
            $value = trim(substr($part, $eq + 1));
            if ($key === 't' && preg_match('/^\d+$/', $value) === 1) {
                $timestamp = (int) $value;
            } elseif ($key === 'v1' && preg_match('/^[0-9a-fA-F]{64}$/', $value) === 1) {
                $candidates[] = strtolower($value);
            }
        }
        if ($timestamp === null || $candidates === []) {
            throw new WebhookSignatureException('Malformed X-Webhook-Signature header');
        }
        if (abs(($now ?? time()) - $timestamp) > $tolerance) {
            throw new WebhookSignatureException('Webhook timestamp is outside the tolerance (a replay, or a clock problem)');
        }
        foreach ($secrets as $key) {
            $expected = self::hmac($key, $timestamp, $payload);
            foreach ($candidates as $candidate) {
                if (hash_equals($expected, $candidate)) {
                    return;
                }
            }
        }
        throw new WebhookSignatureException('Webhook signature does not match');
    }

    private static function hmac(string $secret, int $timestamp, string $payload): string
    {
        return hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
    }

    /**
     * A header from `getallheaders()`, a PSR-7 `getHeaders()` (lists) or `$_SERVER` (`HTTP_X_…`).
     *
     * @param array<string, string|list<string>> $headers
     */
    private static function header(array $headers, string $name): ?string
    {
        $server = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        foreach ($headers as $key => $value) {
            if (strtolower((string) $key) === $name || $key === $server) {
                $first = is_array($value) ? ($value[0] ?? null) : $value;
                return is_string($first) ? $first : null;
            }
        }
        return null;
    }
}
