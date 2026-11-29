<?php

declare(strict_types=1);

namespace JamFrame\Resource;

use JamFrame\Client;
use JamFrame\Webhook;

/**
 * Webhook subscriptions, and the signature check (also on the Webhook class).
 *
 * @phpstan-import-type WebhookEvent from \JamFrame\Types
 */
final class Webhooks
{
    public readonly WebhookSubscriptions $subscriptions;

    public function __construct(Client $client)
    {
        $this->subscriptions = new WebhookSubscriptions($client);
    }

    /**
     * Same as `Webhook::verifySignature()`.
     *
     * @param string|array<string, string|list<string>>|null $signature
     * @param string|list<string> $secret
     */
    public function verifySignature(string $payload, string|array|null $signature, string|array $secret, int $tolerance = Webhook::DEFAULT_TOLERANCE): bool
    {
        return Webhook::verifySignature($payload, $signature, $secret, $tolerance);
    }

    /**
     * Same as `Webhook::constructEvent()`.
     *
     * @param string|array<string, string|list<string>>|null $signature
     * @param string|list<string> $secret
     * @return WebhookEvent
     */
    public function constructEvent(string $payload, string|array|null $signature, string|array $secret, int $tolerance = Webhook::DEFAULT_TOLERANCE): array
    {
        return Webhook::constructEvent($payload, $signature, $secret, $tolerance);
    }
}
