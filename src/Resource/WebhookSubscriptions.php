<?php

declare(strict_types=1);

namespace JamFrame\Resource;

use JamFrame\RequestOptions;

/**
 * Webhook subscriptions of the key's workspace.
 *
 * @phpstan-import-type PageParams from \JamFrame\Types
 * @phpstan-import-type WebhookEventType from \JamFrame\Types
 * @phpstan-import-type WebhookSubscription from \JamFrame\Types
 * @phpstan-import-type WebhookSubscriptionInput from \JamFrame\Types
 * @phpstan-import-type WebhookSubscriptionPage from \JamFrame\Types
 * @phpstan-import-type WebhookSubscriptionWithSecret from \JamFrame\Types
 * @phpstan-import-type WebhookTestResult from \JamFrame\Types
 */
final class WebhookSubscriptions extends Resource
{
    /**
     * `GET /webhooks/subscriptions`: one page.
     *
     * @param PageParams $params
     * @return WebhookSubscriptionPage
     */
    public function list(array $params = [], ?RequestOptions $options = null): array
    {
        $query = ['cursor' => $params['cursor'] ?? null, 'limit' => $params['limit'] ?? null];
        /** @var WebhookSubscriptionPage */
        return $this->call('GET', '/webhooks/subscriptions', query: $query, options: $options);
    }

    /**
     * Every subscription across pages.
     *
     * @param PageParams $params
     * @return \Generator<int, WebhookSubscription>
     */
    public function iterate(array $params = [], ?RequestOptions $options = null): \Generator
    {
        unset($params['cursor']);
        /** @var \Generator<int, WebhookSubscription> */
        return self::paginate(fn (?string $cursor): array => $this->list(['cursor' => $cursor] + $params, $options), 'subscriptions');
    }

    /**
     * `GET /webhooks/subscriptions/{id}`.
     *
     * @return WebhookSubscription
     */
    public function get(string $id, ?RequestOptions $options = null): array
    {
        /** @var WebhookSubscription */
        return $this->call('GET', '/webhooks/subscriptions/' . self::enc($id), 'subscription', options: $options);
    }

    /**
     * Subscribes a URL to events. The `signingSecret` is returned once: store it.
     *
     * @param WebhookSubscriptionInput $input
     * @return WebhookSubscriptionWithSecret
     */
    public function create(array $input, ?RequestOptions $options = null): array
    {
        /** @var WebhookSubscriptionWithSecret */
        return $this->call('POST', '/webhooks/subscriptions', body: $input, idempotent: false, options: $options);
    }

    public function delete(string $id, ?RequestOptions $options = null): void
    {
        $this->call('DELETE', '/webhooks/subscriptions/' . self::enc($id), options: $options);
    }

    /**
     * Queues a signed sample delivery of `$eventType` (default: the subscription's first event).
     *
     * @param WebhookEventType|null $eventType
     * @return WebhookTestResult
     */
    public function test(string $id, ?string $eventType = null, ?RequestOptions $options = null): array
    {
        $body = $eventType !== null ? ['eventType' => $eventType] : [];
        /** @var WebhookTestResult */
        return $this->call('POST', '/webhooks/subscriptions/' . self::enc($id) . '/test', body: $body, idempotent: false, options: $options);
    }

    /**
     * A new signing secret; the old one stops working at once.
     *
     * @return WebhookSubscriptionWithSecret
     */
    public function rotateSecret(string $id, ?RequestOptions $options = null): array
    {
        /** @var WebhookSubscriptionWithSecret */
        return $this->call('POST', '/webhooks/subscriptions/' . self::enc($id) . '/rotate-secret', idempotent: false, options: $options);
    }
}
