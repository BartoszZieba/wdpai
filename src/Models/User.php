<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Translator;

/**
 * Konto użytkownika odtwarzane z tabeli users.
 *
 * Hasło jest przechowywane wyłącznie jako hash i nigdy nie trafia do sesji
 * ani do widoku.
 */
final readonly class User
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public string $role,
        public string $passwordHash,
        public bool $isBlocked = false,
        public ?string $avatarPath = null,
    ) {
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $initials = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            if ($part === '') {
                continue;
            }

            $initials .= function_exists('mb_substr')
                ? mb_substr($part, 0, 1, 'UTF-8')
                : substr($part, 0, 1);
        }

        $initials = function_exists('mb_strtoupper')
            ? mb_strtoupper($initials, 'UTF-8')
            : strtoupper($initials);

        return $initials !== '' ? $initials : '?';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function roleLabel(): string
    {
        $key = 'admin.role.' . $this->role;
        $label = Translator::t($key);

        return $label === $key ? $this->role : $label;
    }
}
