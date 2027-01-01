<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;

/**
 * Sesja zalogowanego użytkownika.
 *
 * W sesji trzymamy tylko identyfikator i podstawowe dane potrzebne do
 * wyświetlenia interfejsu. Hash hasła pozostaje wyłącznie w bazie.
 */
final class Auth
{
    private const SESSION_KEY = 'auth_user';
    private const INTENDED_KEY = 'intended_url';

    public static function login(User $user): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        self::store($user);
        Session::set('logged_in_at', time());
    }

    /**
     * Odświeża dane konta w sesji po zmianie profilu (np. uploadzie avatara),
     * bez ponownego generowania identyfikatora sesji.
     */
    public static function refresh(User $user): void
    {
        self::store($user);
    }

    /**
     * @return array{id: int, name: string, email: string, role: string, initials: string, avatar: string|null}|null
     */
    public static function user(): ?array
    {
        $user = Session::get(self::SESSION_KEY);

        if (!is_array($user)) {
            return null;
        }

        $id = $user['id'] ?? null;
        $name = $user['name'] ?? null;
        $email = $user['email'] ?? null;
        $role = $user['role'] ?? null;
        $initials = $user['initials'] ?? null;
        $avatar = $user['avatar'] ?? null;

        if (!is_int($id) || !is_string($name) || !is_string($email) || !is_string($role)) {
            return null;
        }

        return [
            'id' => $id,
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'initials' => is_string($initials) && $initials !== '' ? $initials : '?',
            'avatar' => is_string($avatar) && $avatar !== '' ? $avatar : null,
        ];
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? null) === 'admin';
    }

    public static function rememberIntended(string $url): void
    {
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            Session::set(self::INTENDED_KEY, $url);
        }
    }

    public static function pullIntended(): ?string
    {
        $url = Session::get(self::INTENDED_KEY);
        Session::forget(self::INTENDED_KEY);

        if (!is_string($url) || !str_starts_with($url, '/') || str_starts_with($url, '//')) {
            return null;
        }

        return $url;
    }

    private static function store(User $user): void
    {
        Session::set(self::SESSION_KEY, [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'initials' => $user->initials(),
            'avatar' => $user->avatarPath,
        ]);
    }

    public static function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
