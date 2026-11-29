<?php

declare(strict_types=1);

namespace JamFrame\Http;

use JamFrame\Upload;

/** @internal A multipart/form-data body: one file and some text fields. */
final class Multipart
{
    public readonly string $boundary;

    /**
     * @param array<string, string> $fields
     */
    public function __construct(
        public readonly Upload $file,
        public readonly array $fields = [],
        ?string $boundary = null,
    ) {
        $this->boundary = $boundary ?? '----jamframe' . bin2hex(random_bytes(12));
    }

    public function contentType(): string
    {
        return 'multipart/form-data; boundary=' . $this->boundary;
    }

    public function body(): string
    {
        $out = '';
        foreach ($this->fields as $name => $value) {
            $out .= '--' . $this->boundary . "\r\n"
                . 'Content-Disposition: form-data; name="' . self::quote($name) . "\"\r\n\r\n"
                . $value . "\r\n";
        }
        $out .= '--' . $this->boundary . "\r\n"
            . 'Content-Disposition: form-data; name="file"; filename="' . self::quote($this->file->filename) . "\"\r\n"
            . 'Content-Type: ' . $this->file->contentType . "\r\n\r\n"
            . $this->file->contents . "\r\n"
            . '--' . $this->boundary . "--\r\n";
        return $out;
    }

    private static function quote(string $value): string
    {
        return str_replace(['\\', '"', "\r", "\n"], ['\\\\', '%22', '%0D', '%0A'], $value);
    }
}
