<?php

declare(strict_types=1);

namespace JamFrame;

use JamFrame\Exception\SdkException;

/** @internal JSON in and out. */
final class Json
{
    /**
     * Keys whose value is a JSON object. PHP has one array type, so an empty
     * `[]` under these keys is sent as `{}`, not as an empty list.
     */
    private const OBJECT_KEYS = [
        'modifications' => true,
        'response' => true,
        'pdf' => true,
        'options' => true,
        'captions' => true,
        'mapping' => true,
        'ai' => true,
        'brand' => true,
        'definition' => true,
        'trigger' => true,
        'source' => true,
        'action' => true,
    ];

    private function __construct()
    {
    }

    public static function encode(mixed $value): string
    {
        try {
            return json_encode(self::prepare($value, null, null), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
        } catch (\JsonException $e) {
            throw new SdkException('Could not encode the request body as JSON: ' . $e->getMessage(), 0, $e);
        }
    }

    private static function prepare(mixed $value, int|string|null $key, int|string|null $parentKey): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        if ($value === []) {
            $isObject = $key === null
                || (is_string($key) && isset(self::OBJECT_KEYS[$key]))
                || $parentKey === 'options';
            return $isObject ? new \stdClass() : [];
        }
        $out = [];
        foreach ($value as $k => $v) {
            $out[$k] = self::prepare($v, $k, $key);
        }
        return $out;
    }

    /** The parsed body, or the text itself when it isn't JSON. */
    public static function decode(string $text): mixed
    {
        if ($text === '') {
            return null;
        }
        try {
            return json_decode($text, true, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        } catch (\JsonException) {
            return $text;
        }
    }
}
