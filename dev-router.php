<?php

/**
 * Router for `php -S`, used by the local/VPS dev server.
 *
 * PHP's built-in server sends no Cache-Control for static files, so browsers
 * fall back to heuristic caching and can keep an old JS bundle after a
 * rebuild. Vite's filenames are content-hashed, so:
 *   /compiled/**  -> immutable (safe forever, the name changes per build)
 *   everything else -> no-store (index.php, robots.txt, uploads, ...)
 *
 * Anything that is not a real file is handed to Laravel's front controller.
 */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$public = __DIR__.'/public';
$file = realpath($public.$path);

// public/storage is a symlink to storage/app/public. realpath() resolves the
// symlink, so the resolved file no longer sits under public/ and a plain
// prefix check rejected every media-library upload, handing /storage/... to
// Laravel (which answered with an HTML error page instead of the image).
// Accept anything that resolves inside public/ or inside that symlink target.
$publicReal = realpath($public);
$storageReal = realpath($public.'/storage');

if (
    $path !== '/'
    && $file !== false
    && (
        str_starts_with($file, $publicReal)
        || ($storageReal !== false && str_starts_with($file, $storageReal))
    )
    && is_file($file)
) {
    $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

    $types = [
        'js' => 'text/javascript; charset=utf-8',
        'mjs' => 'text/javascript; charset=utf-8',
        'css' => 'text/css; charset=utf-8',
        'json' => 'application/json; charset=utf-8',
        'map' => 'application/json; charset=utf-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'avif' => 'image/avif',
        'ico' => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'otf' => 'font/otf',
        'txt' => 'text/plain; charset=utf-8',
        'pdf' => 'application/pdf',
        'mp4' => 'video/mp4',
        'webm' => 'video/webm',
    ];

    header('Content-Type: '.($types[$extension] ?? 'application/octet-stream'));
    header('Content-Length: '.filesize($file));

    if (str_starts_with($path, '/compiled/')) {
        // Content-hashed by Vite: the URL changes whenever the file does.
        header('Cache-Control: public, max-age=31536000, immutable');
    } else {
        header('Cache-Control: no-store, must-revalidate');
        header('Pragma: no-cache');
    }

    readfile($file);

    return true;
}

require $public.'/index.php';
