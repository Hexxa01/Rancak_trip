<?php

namespace App\Support;

final class GoogleMapsUrl
{
    public static function isAllowed(?string $value): bool
    {
        if (! $value || ! filter_var($value, FILTER_VALIDATE_URL) || (str_contains($value, chr(92)) || preg_match('/[\x00-\x20]/', $value))) {
            return false;
        }
        $url = parse_url($value);
        if (($url['scheme'] ?? '') !== 'https' || isset($url['user']) || isset($url['pass']) || (isset($url['port']) && $url['port'] !== 443)) {
            return false;
        }
        $host = strtolower($url['host'] ?? '');
        $path = $url['path'] ?? '/';
        if (in_array($host, ['maps.google.com', 'maps.app.goo.gl'], true)) {
            return true;
        }

        return in_array($host, ['www.google.com', 'goo.gl'], true) && ($path === '/maps' || str_starts_with($path, '/maps/'));
    }
}
