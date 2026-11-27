<?php

declare(strict_types=1);

$uri = urldecode(
    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? ''
);

$publicPath = realpath(__DIR__.'/public');
$storagePublicPath = realpath(__DIR__.'/storage/app/public');
$targetFile = $uri !== '/' ? realpath(__DIR__.'/public'.$uri) : false;

// Strictly ensure static file exists and resides within public or symlinked storage/app/public
$inAllowedRoot = $targetFile !== false
    && is_file($targetFile)
    && (
        str_starts_with($targetFile, $publicPath)
        || ($storagePublicPath !== false && str_starts_with($targetFile, $storagePublicPath))
    );

if ($inAllowedRoot) {
    return false;
}

require_once __DIR__.'/public/index.php';
