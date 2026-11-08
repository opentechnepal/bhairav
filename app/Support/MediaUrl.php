<?php

namespace App\Support;

use Illuminate\Support\Facades\URL;

class MediaUrl
{
    public static function fromPublicDisk(?string $path): ?string
    {
        $path = self::normalizePath($path);

        if ($path === null) {
            return null;
        }

        return self::normalizeAbsolute(URL::asset('storage/'.$path));
    }

    public static function fromPublicDiskUrl(?string $url): ?string
    {
        if (! filled($url)) {
            return null;
        }

        $url = (string) $url;

        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return self::normalizeAbsolute($url);
        }

        if (str_starts_with($url, '/storage/')) {
            return self::normalizeAbsolute(URL::to($url));
        }

        if (str_starts_with($url, 'storage/')) {
            return self::fromPublicDisk($url);
        }

        return self::fromPublicDisk($url);
    }

    protected static function normalizePath(?string $path): ?string
    {
        if (! filled($path)) {
            return null;
        }

        $path = ltrim(str_replace('\\', '/', (string) $path), '/');

        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        return $path !== '' ? $path : null;
    }

    protected static function normalizeAbsolute(string $url): string
    {
        if (! app()->runningInConsole() && request()->isSecure() && str_starts_with($url, 'http://')) {
            $parsed = parse_url($url);
            $host = is_array($parsed) ? ($parsed['host'] ?? null) : null;

            if ($host !== null && self::matchesRequestHost($host)) {
                return 'https://'.substr($url, strlen('http://'));
            }
        }

        if (app()->environment('production') && str_starts_with($url, 'http://')) {
            $appUrl = config('app.url');

            if (is_string($appUrl) && str_starts_with($appUrl, 'https://')) {
                return 'https://'.substr($url, strlen('http://'));
            }
        }

        return $url;
    }

    protected static function matchesRequestHost(string $host): bool
    {
        $requestHost = request()->getHost();

        return strcasecmp($host, $requestHost) === 0
            || strcasecmp($host, 'www.'.$requestHost) === 0
            || strcasecmp('www.'.$host, $requestHost) === 0;
    }
}
