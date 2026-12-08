<?php

$root = __DIR__.DIRECTORY_SEPARATOR.'client';
$uri = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$file = str_contains($uri, "\0") ? false : realpath($root.$uri);

if ($file !== false && is_file($file)
    && str_starts_with(strtolower($file), strtolower($root.DIRECTORY_SEPARATOR))) {
    return false;
}

$isNavigation = $uri === '/' || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html');
if (! in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true) || ! $isNavigation) {
    http_response_code(404);

    return;
}

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    readfile($root.DIRECTORY_SEPARATOR.'index.html');
}
