<?php
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (!is_string($requestPath)) {
    http_response_code(400);
    exit;
}

$path = rawurldecode($requestPath);
if (preg_match('~(?:^|/)(?:conf|data|inc|bin|vendor)(?:/|$)~i', $path)) {
    http_response_code(403);
    exit;
}

return false;
