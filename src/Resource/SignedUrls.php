<?php

declare(strict_types=1);

namespace JamFrame\Resource;

use JamFrame\RequestOptions;

/**
 * Signed render URLs: a tamper-proof public link that renders when opened.
 *
 * @phpstan-import-type SignedUrlRequest from \JamFrame\Types
 * @phpstan-import-type SignedUrlResponse from \JamFrame\Types
 * @phpstan-import-type SignedUrlKeyRotation from \JamFrame\Types
 */
final class SignedUrls extends Resource
{
    /**
     * `POST /signed-urls`. Nothing is rendered or charged until the URL is opened.
     *
     * @param SignedUrlRequest $params
     * @return SignedUrlResponse
     */
    public function create(array $params, ?RequestOptions $options = null): array
    {
        // Signing stores nothing, so it is safe to retry.
        /** @var SignedUrlResponse */
        return $this->call('POST', '/signed-urls', body: $params, idempotent: true, options: $options);
    }

    /**
     * `POST /signed-urls/rotate-key`: every signed URL made so far stops working.
     *
     * @return SignedUrlKeyRotation
     */
    public function rotateKey(?RequestOptions $options = null): array
    {
        /** @var SignedUrlKeyRotation */
        return $this->call('POST', '/signed-urls/rotate-key', 'data', idempotent: false, options: $options);
    }
}
