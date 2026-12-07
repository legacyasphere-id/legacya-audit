<?php

namespace App\Support;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

class UnlockCookieSigner
{
    public static function makeCookie(string $publicId, string $rawToken): Cookie
    {
        $cookieName = (string) config('audit.unlock_cookie', 'legacya_audit_unlock');
        $payload = "{$publicId}.{$rawToken}";
        $sig = hash_hmac('sha256', $payload, (string) config('app.key'));
        $value = "{$payload}.{$sig}";

        return cookie(
            name: $cookieName,
            value: $value,
            minutes: 60 * 24 * 30,
            path: '/',
            domain: null,
            secure: app()->isProduction(),
            httpOnly: true,
            raw: false,
            sameSite: 'lax',
        );
    }

    public static function extractTokenForAudit(Request $request, string $publicId): ?string
    {
        $headerToken = $request->header('X-Unlock-Token') ?: $request->bearerToken();
        if (is_string($headerToken) && strlen($headerToken) >= 32) {
            return trim($headerToken);
        }

        $cookieName = (string) config('audit.unlock_cookie', 'legacya_audit_unlock');
        $cookieVal = $request->cookie($cookieName);
        if (! is_string($cookieVal) || $cookieVal === '') {
            return null;
        }

        $parts = explode('.', $cookieVal);
        if (count($parts) !== 3) {
            return null;
        }

        [$cookiePublicId, $rawToken, $sig] = $parts;
        if ($cookiePublicId !== $publicId) {
            return null;
        }

        $expected = hash_hmac('sha256', "{$cookiePublicId}.{$rawToken}", (string) config('app.key'));
        if (! hash_equals($expected, $sig)) {
            return null;
        }

        return $rawToken;
    }
}
