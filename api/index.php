<?php

$projectRoot = dirname(__DIR__);
$requestedRoute = isset($_GET['route']) ? $_GET['route'] : 'index.php';
$requestedRoute = ltrim($requestedRoute, '/\\');

if ($requestedRoute === '' || $requestedRoute === '.') {
    $requestedRoute = 'index.php';
}

if (strpos($requestedRoute, '..') !== false) {
    http_response_code(400);
    exit('Invalid route.');
}

$targetPath = realpath($projectRoot . DIRECTORY_SEPARATOR . $requestedRoute);

if ($targetPath === false || strpos($targetPath, $projectRoot) !== 0 || !is_file($targetPath)) {
    http_response_code(404);
    exit('Page not found.');
}

if (pathinfo($targetPath, PATHINFO_EXTENSION) !== 'php') {
    http_response_code(403);
    exit('Unsupported route.');
}

chdir($projectRoot);
require $targetPath;
?>
