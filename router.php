<?php
/**
 * DUO PLAY - Development & Production Router
 * Powers `php -S 0.0.0.0:8000 router.php`
 */

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $uri;

// 1. Serve existing physical static files directly
if ($uri !== '/' && file_exists($file) && !is_dir($file)) {
    // Provide correct mime types for svg/json/js/css
    $ext = pathinfo($file, PATHINFO_EXTENSION);
    $mimes = [
        'css' => 'text/css; charset=utf-8',
        'js' => 'application/javascript; charset=utf-8',
        'json' => 'application/json; charset=utf-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'ico' => 'image/x-icon'
    ];
    if (isset($mimes[$ext])) {
        header("Content-Type: {$mimes[$ext]}");
        readfile($file);
        return true;
    }
    return false;
}

// 2. Root route
if ($uri === '/' || $uri === '') {
    require __DIR__ . '/index.php';
    return true;
}

// 3. Clean URLs (e.g. /dashboard -> /dashboard.php)
if (file_exists(__DIR__ . $uri . '.php')) {
    require __DIR__ . $uri . '.php';
    return true;
}

// 4. API routes or Games routes that exist
if (file_exists($file)) {
    require $file;
    return true;
}

// 5. Fallback 404
http_response_code(404);
echo "404 Not Found: " . htmlspecialchars($uri);
return true;

