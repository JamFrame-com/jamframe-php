<?php

declare(strict_types=1);

namespace JamFrame;

use JamFrame\Exception\SdkException;

/**
 * A file to upload (background removal, transcription). Methods that take a
 * `file` also accept a file path or an open stream, so you only need this
 * for bytes you already hold in memory.
 *
 * ```php
 * $client->ai->removeBackground(['file' => Upload::fromString($png, 'product.png')]);
 * ```
 */
final class Upload
{
    private function __construct(
        public readonly string $contents,
        public readonly string $filename,
        public readonly string $contentType,
    ) {
    }

    /** The file at `$path`; the name sent is its base name unless `$filename` is given. */
    public static function fromPath(string $path, ?string $filename = null, ?string $contentType = null): self
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new SdkException('Not a readable file: ' . $path . ' (for bytes in memory, use Upload::fromString())');
        }
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new SdkException('Could not read ' . $path);
        }
        return new self($contents, $filename ?? basename($path), $contentType ?? self::guessType($filename ?? $path));
    }

    /** Bytes held in memory. */
    public static function fromString(string $contents, string $filename = 'upload', ?string $contentType = null): self
    {
        return new self($contents, $filename, $contentType ?? self::guessType($filename));
    }

    /**
     * An open stream, read from its current position to the end.
     *
     * @param resource $stream
     */
    public static function fromStream($stream, ?string $filename = null, ?string $contentType = null): self
    {
        if (!is_resource($stream)) {
            throw new SdkException('fromStream() needs an open stream');
        }
        $contents = stream_get_contents($stream);
        if ($contents === false) {
            throw new SdkException('Could not read the stream');
        }
        if ($filename === null) {
            $uri = stream_get_meta_data($stream)['uri'] ?? '';
            $filename = $uri !== '' && !str_contains($uri, '://') ? basename($uri) : 'upload';
        }
        return new self($contents, $filename, $contentType ?? self::guessType($filename));
    }

    /**
     * An Upload, a file path or a stream, as an Upload.
     *
     * @internal
     */
    public static function from(mixed $file, ?string $filename = null): self
    {
        if ($file instanceof self) {
            return $filename === null ? $file : new self($file->contents, $filename, $file->contentType);
        }
        if (is_string($file)) {
            return self::fromPath($file, $filename);
        }
        if (is_resource($file)) {
            return self::fromStream($file, $filename);
        }
        throw new SdkException('file must be an Upload, a file path or an open stream');
    }

    private static function guessType(string $name): string
    {
        return match (strtolower(pathinfo($name, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'mp3' => 'audio/mpeg',
            'm4a' => 'audio/mp4',
            'wav' => 'audio/wav',
            'ogg', 'oga' => 'audio/ogg',
            'mp4' => 'video/mp4',
            'webm' => 'video/webm',
            default => 'application/octet-stream',
        };
    }
}
