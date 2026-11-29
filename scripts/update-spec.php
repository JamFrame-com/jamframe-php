<?php

// Downloads the live API spec into spec/openapi.yaml, for tests/SpecTest.php.
// Usage: composer spec:update [-- <url>]
declare(strict_types=1);

$url = $argv[1] ?? 'https://app.jamframe.com/openapi.yaml';
$context = stream_context_create(['http' => ['timeout' => 30, 'ignore_errors' => true]]);
$text = @file_get_contents($url, false, $context);
$headers = function_exists('http_get_last_response_headers') ? (http_get_last_response_headers() ?? []) : ($http_response_header ?? []);
$status = isset($headers[0]) && preg_match('#^HTTP/\S+ (\d+)#', $headers[0], $m) === 1 ? (int) $m[1] : 0;
if ($text === false || $status !== 200) {
    fwrite(STDERR, "GET {$url}: HTTP {$status}\n");
    exit(1);
}
if (!str_starts_with($text, 'openapi:')) {
    fwrite(STDERR, "{$url} is not an OpenAPI document\n");
    exit(1);
}
file_put_contents(dirname(__DIR__) . '/spec/openapi.yaml', $text);
echo 'spec/openapi.yaml updated from ', $url, ' (', strlen($text), " bytes)\n";
