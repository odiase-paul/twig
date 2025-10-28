<?php
// router.php
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// If the file actually exists on disk (like a CSS, JS, image, etc.), serve it normally.
if ($uri !== '/' && file_exists(__DIR__ . $uri)) {
    return false;
}

// Otherwise, always load index.php to handle routing through Twig
require __DIR__ . '/index.php';
