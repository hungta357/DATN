<?php

$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '/';
$file = __DIR__ . urldecode($requestPath);
if ($requestPath !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';
