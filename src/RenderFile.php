<?php

declare(strict_types=1);

namespace JamFrame;

use JamFrame\Http\Response;

/**
 * What `renderFile()` returns: the file itself (`response.type: "file"`)
 * and the render's facts from the `X-Render-*` headers.
 *
 * ```php
 * $file = $client->renderFile(['templateId' => $id, 'response' => ['format' => 'pdf']]);
 * file_put_contents($file->fileName ?? 'render.pdf', $file->content);
 * ```
 */
final class RenderFile
{
    /**
     * @param string $content The file's bytes.
     * @param string $contentType `image/png`, `image/jpeg`, `image/webp`, `image/avif` or `application/pdf`.
     * @param string|null $fileName From `Content-Disposition`: `response.name` (cleaned) or the render id, with the extension.
     * @param list<int> $pages The template pages rendered.
     * @param int $durationMs Server-side render time in milliseconds.
     * @param int|null $aiCredits AI credits charged; null for renders without AI.
     * @param list<string> $warnings Non-fatal problems (at most 5, each cut to 200 characters).
     */
    public function __construct(
        public readonly string $content,
        public readonly string $contentType,
        public readonly ?string $fileName,
        public readonly string $renderId,
        public readonly int $credits,
        public readonly array $pages,
        public readonly int $durationMs,
        public readonly ?int $aiCredits,
        public readonly array $warnings,
    ) {
    }

    /** @internal Reads the file and its facts from the API's answer. */
    public static function fromResponse(Response $response): self
    {
        $headers = $response->headers;
        $pages = [];
        foreach (explode(',', $headers['x-render-pages'] ?? '') as $page) {
            $page = trim($page);
            if (ctype_digit($page)) {
                $pages[] = (int) $page;
            }
        }
        $aiCredits = $headers['x-render-ai-credits'] ?? null;
        return new self(
            content: $response->body,
            contentType: ($headers['content-type'] ?? '') !== '' ? $headers['content-type'] : 'application/octet-stream',
            fileName: self::fileName($headers['content-disposition'] ?? null),
            renderId: $headers['x-render-id'] ?? '',
            credits: (int) ($headers['x-render-credits'] ?? 0),
            pages: $pages,
            durationMs: (int) ($headers['x-render-ms'] ?? 0),
            aiCredits: $aiCredits !== null && is_numeric($aiCredits) ? (int) $aiCredits : null,
            warnings: self::warnings($headers['x-render-warnings'] ?? null),
        );
    }

    /** The file name of a `Content-Disposition` header (`inline; filename="a.pdf"`), or null. */
    public static function fileName(?string $disposition): ?string
    {
        if ($disposition === null || $disposition === '') {
            return null;
        }
        if (preg_match("/filename\\*\\s*=\\s*[\\w-]*'[^']*'([^;\\s]+)/i", $disposition, $m) === 1) {
            $name = rawurldecode($m[1]);
        } elseif (preg_match('/filename\s*=\s*"((?:[^"\\\\]|\\\\.)*)"/i', $disposition, $m) === 1) {
            $name = (string) preg_replace('/\\\\(.)/', '$1', $m[1]);
        } elseif (preg_match('/filename\s*=\s*([^;\s]+)/i', $disposition, $m) === 1) {
            $name = $m[1];
        } else {
            return null;
        }
        // Never a path: a name to save the file under.
        $name = basename(str_replace('\\', '/', $name));
        return $name !== '' ? $name : null;
    }

    /**
     * `X-Render-Warnings`: a JSON array of strings (non-ASCII written as `\uXXXX`).
     *
     * @return list<string>
     */
    private static function warnings(?string $header): array
    {
        if ($header === null || trim($header) === '') {
            return [];
        }
        $decoded = json_decode($header, true);
        if (!is_array($decoded)) {
            return [$header];
        }
        $warnings = [];
        foreach ($decoded as $warning) {
            if (is_string($warning)) {
                $warnings[] = $warning;
            }
        }
        return $warnings;
    }
}
