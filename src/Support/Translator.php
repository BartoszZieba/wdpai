<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Prosty translator oparty na katalogach lang/pl.php i lang/en.php.
 *
 * Klucze są płaskie (np. home.title), a dynamiczne wartości z bazy danych
 * tłumaczymy przez mapę _data, żeby nie zmieniać wartości formularzy.
 */
final class Translator
{
    public const LOCALES = ['pl', 'en'];

    private const DEFAULT_LOCALE = 'pl';

    private static string $locale = self::DEFAULT_LOCALE;

    /** @var array<string, mixed> */
    private static array $messages = [];

    /** @var array<string, mixed> */
    private static array $fallback = [];

    public static function init(?string $locale = null): void
    {
        $requested = $locale ?? (isset($_SESSION['locale']) ? (string) $_SESSION['locale'] : null);
        self::setLocale($requested ?? self::DEFAULT_LOCALE);
    }

    public static function setLocale(string $locale): void
    {
        $locale = in_array($locale, self::LOCALES, true) ? $locale : self::DEFAULT_LOCALE;
        self::$locale = $locale;

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['locale'] = $locale;
        }

        self::$messages = self::load($locale);
        self::$fallback = $locale === self::DEFAULT_LOCALE
            ? self::$messages
            : self::load(self::DEFAULT_LOCALE);
    }

    public static function locale(): string
    {
        self::ensureLoaded();

        return self::$locale;
    }

    /**
     * @param array<string, scalar|null> $params
     */
    public static function t(string $key, array $params = []): string
    {
        self::ensureLoaded();

        $value = self::$messages[$key] ?? self::$fallback[$key] ?? $key;

        return self::replace((string) $value, $params);
    }

    /**
     * Odmiana rzeczownika po liczbie (PL: one/few/many, EN: one/many).
     *
     * @param array<string, scalar|null> $params
     */
    public static function plural(string $key, int $count, array $params = []): string
    {
        self::ensureLoaded();

        $suffix = self::pluralSuffix($count);
        $value = self::$messages[$key . '.' . $suffix]
            ?? self::$fallback[$key . '.' . $suffix]
            ?? self::$fallback[$key . '.many']
            ?? $key;

        return self::replace((string) $value, ['count' => $count] + $params);
    }

    /**
     * Tłumaczenie wartości pochodzącej z bazy (poziom, dział, bio, opinia, slot).
     */
    public static function data(string $value): string
    {
        self::ensureLoaded();

        $map = self::$messages['_data'] ?? [];

        return is_array($map) && isset($map[$value]) && is_string($map[$value])
            ? $map[$value]
            : $value;
    }

    /**
     * @return array{js: array<string, string>, data: array<string, string>}
     */
    public static function jsMessages(): array
    {
        self::ensureLoaded();

        $js = self::$messages['_js'] ?? [];
        $data = self::$messages['_data'] ?? [];

        return [
            'js' => is_array($js) ? $js : [],
            'data' => is_array($data) ? $data : [],
        ];
    }

    private static function ensureLoaded(): void
    {
        if (self::$messages === []) {
            self::setLocale(self::DEFAULT_LOCALE);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function load(string $locale): array
    {
        $path = dirname(__DIR__, 2) . '/lang/' . $locale . '.php';

        if (!is_file($path)) {
            return [];
        }

        $messages = require $path;

        return is_array($messages) ? $messages : [];
    }

    private static function pluralSuffix(int $count): string
    {
        if (self::$locale === 'en') {
            return $count === 1 ? 'one' : 'many';
        }

        if ($count === 1) {
            return 'one';
        }

        $mod10 = $count % 10;
        $mod100 = $count % 100;

        if ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) {
            return 'few';
        }

        return 'many';
    }

    /**
     * @param array<string, scalar|null> $params
     */
    private static function replace(string $value, array $params): string
    {
        foreach ($params as $name => $param) {
            $value = str_replace('{' . $name . '}', (string) $param, $value);
        }

        return $value;
    }
}
