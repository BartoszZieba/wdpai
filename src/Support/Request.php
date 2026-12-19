<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Informacje o bieżącym żądaniu HTTP i nagłówki bezpieczeństwa.
 *
 * Domyślnie nie ufamy nagłówkom proxy (X-Forwarded-*). Włączamy je dopiero
 * po ustawieniu TRUST_PROXY=1, gdy aplikacja stoi za odwrotnym proxy.
 */
final class Request
{
    public static function isSecure(): bool
    {
        $https = $_SERVER['HTTPS'] ?? '';
        if (is_string($https) && $https !== '' && strtolower($https) !== 'off') {
            return true;
        }

        if ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443') {
            return true;
        }

        if (self::trustProxy()) {
            $forwardedProto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
            if (is_string($forwardedProto)) {
                $first = strtolower(trim(explode(',', $forwardedProto)[0] ?? ''));
                if ($first === 'https') {
                    return true;
                }
            }
        }

        return false;
    }

    public static function shouldForceHttps(): bool
    {
        return self::boolEnv('APP_FORCE_HTTPS', false);
    }

    /**
     * Przekierowuje cały ruch HTTP na HTTPS, jeśli włączono APP_FORCE_HTTPS.
     */
    public static function enforceHttps(): void
    {
        if (PHP_SAPI === 'cli' || !self::shouldForceHttps() || self::isSecure()) {
            return;
        }

        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', $host) ?? 'localhost';
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $uri = str_replace(["\r", "\n"], '', $uri);

        if ($host === '') {
            $host = 'localhost';
        }

        if (!str_starts_with($uri, '/')) {
            $uri = '/' . $uri;
        }

        header('Location: https://' . $host . $uri, true, 308);
        exit;
    }

    public static function clientIp(): string
    {
        if (self::trustProxy()) {
            $forwardedFor = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
            if (is_string($forwardedFor) && $forwardedFor !== '') {
                $first = trim(explode(',', $forwardedFor)[0] ?? '');
                if (filter_var($first, FILTER_VALIDATE_IP) !== false) {
                    return $first;
                }
            }
        }

        $remote = $_SERVER['REMOTE_ADDR'] ?? '';

        return is_string($remote) && filter_var($remote, FILTER_VALIDATE_IP) !== false
            ? $remote
            : '0.0.0.0';
    }

    public static function sameSite(): string
    {
        $value = getenv('SESSION_SAMESITE');

        if (is_string($value)) {
            $normalized = ucfirst(strtolower(trim($value)));
            if (in_array($normalized, ['Lax', 'Strict', 'None'], true)) {
                return $normalized;
            }
        }

        return 'Lax';
    }

    public static function trustProxy(): bool
    {
        return self::boolEnv('TRUST_PROXY', false);
    }

    public static function sendSecurityHeaders(): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header(
            "Content-Security-Policy: default-src 'self'; "
            . "base-uri 'self'; object-src 'none'; frame-ancestors 'none'; "
            . "form-action 'self'; img-src 'self' data:; "
            . "font-src 'self' https://fonts.gstatic.com; "
            . "style-src 'self' https://fonts.googleapis.com; "
            . "script-src 'self'; connect-src 'self'",
        );

        if (self::isSecure()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    private static function boolEnv(string $key, bool $default): bool
    {
        $value = getenv($key);

        if (!is_string($value) || $value === '') {
            return $default;
        }

        $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        return $parsed ?? $default;
    }
}
