<?php

// A tiny echo server for CurlTransportTest (php -S 127.0.0.1:<port> router.php).
declare(strict_types=1);

$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if ($path === '/v1/slow') {
    sleep(2);
}
if ($path === '/v1/limited') {
    http_response_code(429);
    header('Retry-After: 0');
    header('Content-Type: application/json');
    echo '{"error":"RATE_LIMITED","message":"Slow down"}';
    return true;
}
$input = (string) file_get_contents('php://input');
$json = json_decode($input, true);
if ($path === '/v1/render' && is_array($json) && ($json['response']['type'] ?? null) === 'file') {
    if (($json['templateId'] ?? null) === 'missing') {
        http_response_code(404);
        header('Content-Type: application/json');
        echo '{"error":"NOT_FOUND","message":"Template missing not found"}';
        return true;
    }
    // A file answer, as the API sends it: the bytes, and the render's facts in headers.
    header('Content-Type: image/png');
    header('Content-Disposition: inline; filename="echo.png"');
    header('X-Render-Id: rnd_curl');
    header('X-Render-Credits: 1');
    header('X-Render-Pages: 3');
    header('X-Render-Ms: 42');
    header('X-Render-Warnings: ["Caf\u00e9"]');
    echo "\x89PNG\r\n\x1a\n\x00\xff", $input;
    return true;
}
$headers = [];
foreach ($_SERVER as $key => $value) {
    if (str_starts_with($key, 'HTTP_')) {
        $headers[strtolower(str_replace('_', '-', substr($key, 5)))] = $value;
    }
}
if (isset($_SERVER['CONTENT_TYPE'])) {
    $headers['content-type'] = $_SERVER['CONTENT_TYPE'];
}
header('Content-Type: application/json');
header('X-Echo: yes');
echo json_encode([
    'method' => $_SERVER['REQUEST_METHOD'],
    'uri' => $_SERVER['REQUEST_URI'],
    'headers' => $headers,
    'body' => $input,
    'post' => $_POST,
    'files' => array_map(static fn (array $f): array => ['name' => $f['name'], 'type' => $f['type'], 'size' => $f['size']], $_FILES),
]);
return true;
