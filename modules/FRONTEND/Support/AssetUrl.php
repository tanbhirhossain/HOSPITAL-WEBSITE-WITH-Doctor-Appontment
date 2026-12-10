<?php

namespace Modules\FRONTEND\Support;

/**
 * Normalises stored asset URLs so they resolve against the host serving the
 * page.
 *
 * Media library URLs and some seeded columns are stored as absolute URLs that
 * were baked in from whatever APP_URL / upload host was active at the time
 * (e.g. http://192.168.10.100:7000/storage/42/icu-1.jpg). Those hosts are not
 * reachable from a browser, so the images render blank even though the file is
 * present on disk. Stripping the scheme + host leaves a root-relative
 * /storage/... path that works on every environment.
 */
class AssetUrl
{
    /**
     * Local paths that should always be served from the current origin.
     *
     * @var array<int, string>
     */
    private const LOCAL_PREFIXES = ['/storage/', '/assets/', '/compiled/', '/build/'];

    public static function relative(?string $url): ?string
    {
        if (blank($url)) {
            return $url;
        }

        $url = trim($url);

        // Already relative, or a data/uri/blob reference.
        if (str_starts_with($url, '/') || str_starts_with($url, 'data:') || str_starts_with($url, 'blob:')) {
            return $url;
        }

        $parts = parse_url($url);
        if ($parts === false || ! isset($parts['host'])) {
            return $url;
        }

        $path = $parts['path'] ?? '';
        if ($path === '') {
            return $url;
        }

        foreach (self::LOCAL_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                $query = isset($parts['query']) ? '?'.$parts['query'] : '';

                return $path.$query;
            }
        }

        // Some records store the storage path without a leading slash.
        foreach (self::LOCAL_PREFIXES as $prefix) {
            $bare = ltrim($prefix, '/');
            if (str_starts_with($path, '/'.$bare) === false && str_starts_with($path, $bare)) {
                return '/'.$path.(isset($parts['query']) ? '?'.$parts['query'] : '');
            }
        }

        // Anything else (a genuine CDN, YouTube poster, ...) is left alone.
        return $url;
    }
}