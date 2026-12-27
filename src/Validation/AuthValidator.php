<?php

declare(strict_types=1);

namespace App\Validation;

final class AuthValidator
{
    public const PASSWORD_MIN_LENGTH = 8;
    public const PASSWORD_MAX_BYTES = 72;

    /**
     * @return array{email: string, password: string}
     */
    public function normalizeLogin(array $input): array
    {
        return [
            'email' => $this->text($input['email'] ?? ''),
            'password' => $this->rawText($input['password'] ?? ''),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function validateLogin(array $data): array
    {
        $errors = [];

        if ($data['email'] === '') {
            $errors['email'] = 'Podaj adres e-mail.';
        } elseif ($this->length($data['email']) > 254) {
            $errors['email'] = 'Adres e-mail może mieć maksymalnie 254 znaki.';
        } elseif (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Podaj poprawny adres e-mail.';
        }

        if ($data['password'] === '') {
            $errors['password'] = 'Podaj hasło.';
        } elseif (strlen($data['password']) > self::PASSWORD_MAX_BYTES) {
            $errors['password'] = 'Hasło może mieć maksymalnie 72 znaki.';
        }

        return $errors;
    }

    /**
     * @return array{name: string, email: string, password: string, password_confirm: string, role: string, consent: bool}
     */
    public function normalizeRegister(array $input): array
    {
        $role = $this->text($input['role'] ?? 'student');

        // Rola spoza whitelisty (np. podrobione role=admin) jest ignorowana.
        if (!in_array($role, ['student', 'tutor'], true)) {
            $role = 'student';
        }

        return [
            'name' => $this->text($input['name'] ?? ''),
            'email' => $this->text($input['email'] ?? ''),
            'password' => $this->rawText($input['password'] ?? ''),
            'password_confirm' => $this->rawText($input['password_confirm'] ?? ''),
            'role' => $role,
            'consent' => ($input['consent'] ?? '') === '1',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function validateRegister(array $data): array
    {
        $errors = [];

        if ($data['name'] === '') {
            $errors['name'] = 'Podaj imię i nazwisko.';
        } elseif ($this->length($data['name']) < 3 || $this->length($data['name']) > 80) {
            $errors['name'] = 'Imię i nazwisko musi mieć od 3 do 80 znaków.';
        }

        if ($data['email'] === '') {
            $errors['email'] = 'Podaj adres e-mail.';
        } elseif ($this->length($data['email']) > 254) {
            $errors['email'] = 'Adres e-mail może mieć maksymalnie 254 znaki.';
        } elseif (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Podaj poprawny adres e-mail.';
        }

        if ($data['password'] === '') {
            $errors['password'] = 'Podaj hasło.';
        } elseif ($this->length($data['password']) < self::PASSWORD_MIN_LENGTH) {
            $errors['password'] = 'Hasło musi mieć co najmniej 8 znaków.';
        } elseif (strlen($data['password']) > self::PASSWORD_MAX_BYTES) {
            $errors['password'] = 'Hasło może mieć maksymalnie 72 znaki.';
        } elseif (!$this->isStrongPassword($data['password'])) {
            $errors['password'] = 'Hasło musi zawierać wielką i małą literę, cyfrę oraz znak specjalny.';
        }

        if ($data['password_confirm'] === '') {
            $errors['password_confirm'] = 'Powtórz hasło.';
        } elseif ($data['password'] !== $data['password_confirm']) {
            $errors['password_confirm'] = 'Hasła nie są takie same.';
        }

        if (!$data['consent']) {
            $errors['consent'] = 'Zaakceptuj regulamin i politykę prywatności.';
        }

        return $errors;
    }

    /**
     * @return array{name: string, email: string, password: string, password_confirm: string, role: string}
     */
    public function normalizeCreateUser(array $input): array
    {
        $role = $this->text($input['role'] ?? 'student');

        if (!in_array($role, ['student', 'tutor'], true)) {
            $role = 'student';
        }

        return [
            'name' => $this->text($input['name'] ?? ''),
            'email' => $this->text($input['email'] ?? ''),
            'password' => $this->rawText($input['password'] ?? ''),
            'password_confirm' => $this->rawText($input['password_confirm'] ?? ''),
            'role' => $role,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function validateCreateUser(array $data): array
    {
        $errors = [];

        if ($data['name'] === '') {
            $errors['name'] = 'Podaj imię i nazwisko.';
        } elseif ($this->length($data['name']) < 3 || $this->length($data['name']) > 80) {
            $errors['name'] = 'Imię i nazwisko musi mieć od 3 do 80 znaków.';
        }

        if ($data['email'] === '') {
            $errors['email'] = 'Podaj adres e-mail.';
        } elseif ($this->length($data['email']) > 254) {
            $errors['email'] = 'Adres e-mail może mieć maksymalnie 254 znaki.';
        } elseif (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Podaj poprawny adres e-mail.';
        }

        if ($data['password'] === '') {
            $errors['password'] = 'Podaj hasło.';
        } elseif ($this->length($data['password']) < self::PASSWORD_MIN_LENGTH) {
            $errors['password'] = 'Hasło musi mieć co najmniej 8 znaków.';
        } elseif (strlen($data['password']) > self::PASSWORD_MAX_BYTES) {
            $errors['password'] = 'Hasło może mieć maksymalnie 72 znaki.';
        } elseif (!$this->isStrongPassword($data['password'])) {
            $errors['password'] = 'Hasło musi zawierać wielką i małą literę, cyfrę oraz znak specjalny.';
        }

        if ($data['password_confirm'] === '') {
            $errors['password_confirm'] = 'Powtórz hasło.';
        } elseif ($data['password'] !== $data['password_confirm']) {
            $errors['password_confirm'] = 'Hasła nie są takie same.';
        }

        return $errors;
    }

    private function isStrongPassword(string $password): bool
    {
        return preg_match('/\p{Lu}/u', $password) === 1
            && preg_match('/\p{Ll}/u', $password) === 1
            && preg_match('/\d/', $password) === 1
            && preg_match('/[^\p{L}\p{N}\s]/u', $password) === 1;
    }

    private function text(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    private function rawText(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    private function length(string $value): int
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($value, 'UTF-8');
        }

        $count = preg_match_all('/./us', $value);

        return $count === false ? strlen($value) : $count;
    }
}
