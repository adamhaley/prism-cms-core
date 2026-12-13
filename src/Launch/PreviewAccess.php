<?php

declare(strict_types=1);

namespace PrismCms\Launch;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * The preview link that lets a browser past the coming-soon gate: `/prism/preview/{token}`
 * stores a hash of `prism.launch.preview_token` in a cookie, so changing the token locks out
 * every browser that used the old one.
 */
class PreviewAccess
{
    public const string Cookie = 'prism_preview';

    public static function token(): ?string
    {
        $token = config('prism.launch.preview_token');

        return is_string($token) && $token !== '' ? $token : null;
    }

    public static function accepts(string $token): bool
    {
        $expected = self::token();

        return $expected !== null && hash_equals($expected, $token);
    }

    public static function cookie(): Cookie
    {
        return cookie()->forever(self::Cookie, self::fingerprint((string) self::token()));
    }

    public static function granted(Request $request): bool
    {
        $token = self::token();
        $cookie = $request->cookie(self::Cookie);

        return $token !== null && is_string($cookie) && hash_equals(self::fingerprint($token), $cookie);
    }

    private static function fingerprint(string $token): string
    {
        return hash('sha256', $token);
    }
}
