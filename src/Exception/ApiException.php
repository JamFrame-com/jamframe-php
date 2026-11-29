<?php

declare(strict_types=1);

namespace JamFrame\Exception;

/**
 * The API answered with a non-2xx status. `errorCode` is the envelope's
 * stable `error` field (e.g. `QUOTA_EXCEEDED`), `getMessage()` its
 * human-readable text, `detail` its optional structured context.
 * `getCode()` is the HTTP status, like `status`.
 */
class ApiException extends SdkException
{
    public readonly int $status;
    public readonly string $errorCode;
    /** @var array<string, mixed>|null */
    public readonly ?array $detail;
    /** @var array<string, string> Response headers, lower-case names. */
    public readonly array $headers;
    /** The parsed body (or the raw text when it wasn't JSON). */
    public readonly mixed $body;

    /**
     * @param array<string, string> $headers
     */
    public function __construct(int $status, mixed $body, array $headers = [])
    {
        $envelope = self::envelope($body);
        $message = $envelope['message'] ?? 'HTTP ' . $status
            . (is_string($body) && $body !== '' ? ': ' . substr($body, 0, 200) : '');
        parent::__construct($message, $status);
        $this->status = $status;
        $this->errorCode = $envelope['error'] ?? 'HTTP_' . $status;
        $this->detail = $envelope['detail'] ?? null;
        $this->headers = $headers;
        $this->body = $body;
    }

    /**
     * The exception class for a status code.
     *
     * @param array<string, string> $headers
     */
    public static function forStatus(int $status, mixed $body, array $headers = []): self
    {
        return match (true) {
            $status === 400 => new BadRequestException($status, $body, $headers),
            $status === 401 => new AuthenticationException($status, $body, $headers),
            $status === 402 => new PaymentRequiredException($status, $body, $headers),
            $status === 403 => new PermissionDeniedException($status, $body, $headers),
            $status === 404 => new NotFoundException($status, $body, $headers),
            $status === 409 => new ConflictException($status, $body, $headers),
            $status === 422 => new UnprocessableEntityException($status, $body, $headers),
            $status === 429 => new RateLimitException($status, $body, $headers),
            $status >= 500 => new InternalServerException($status, $body, $headers),
            default => new self($status, $body, $headers),
        };
    }

    /**
     * @return array{error: string, message: string, detail?: array<string, mixed>}|null
     */
    protected static function envelope(mixed $body): ?array
    {
        if (!is_array($body) || !isset($body['error']) || !is_string($body['error'])) {
            return null;
        }
        $envelope = [
            'error' => $body['error'],
            'message' => isset($body['message']) && is_string($body['message']) ? $body['message'] : $body['error'],
        ];
        if (isset($body['detail']) && is_array($body['detail'])) {
            /** @var array<string, mixed> $detail */
            $detail = $body['detail'];
            $envelope['detail'] = $detail;
        }
        return $envelope;
    }
}
