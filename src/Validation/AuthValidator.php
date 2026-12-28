<?php

declare(strict_types=1);

namespace App\Validation;

use App\Support\Translator;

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
            $errors['email'] = Translator::t('validation.email_required');
        } elseif ($this->length($data['email']) > 254) {
            $errors['email'] = Translator::t('validation.email_max');
        } elseif (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = Translator::t('validation.email_invalid');
        }

        if ($data['password'] === '') {
            $errors['password'] = Translator::t('validation.password_required');
        } elseif (strlen($data['password']) > self::PASSWORD_MAX_BYTES) {
            $errors['password'] = Translator::t('validation.password_max');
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
            $errors['name'] = Translator::t('validation.name_required');
        } elseif ($this->length($data['name']) < 3 || $this->length($data['name']) > 80) {
            $errors['name'] = Translator::t('validation.name_length');
        }

        if ($data['email'] === '') {
            $errors['email'] = Translator::t('validation.email_required');
        } elseif ($this->length($data['email']) > 254) {
            $errors['email'] = Translator::t('validation.email_max');
        } elseif (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = Translator::t('validation.email_invalid');
        }

        if ($data['password'] === '') {
            $errors['password'] = Translator::t('validation.password_required');
        } elseif ($this->length($data['password']) < self::PASSWORD_MIN_LENGTH) {
            $errors['password'] = Translator::t('validation.password_min');
        } elseif (strlen($data['password']) > self::PASSWORD_MAX_BYTES) {
            $errors['password'] = Translator::t('validation.password_max');
        } elseif (!$this->isStrongPassword($data['password'])) {
            $errors['password'] = Translator::t('validation.password_strong');
        }

        if ($data['password_confirm'] === '') {
            $errors['password_confirm'] = Translator::t('validation.password_confirm_required');
        } elseif ($data['password'] !== $data['password_confirm']) {
            $errors['password_confirm'] = Translator::t('validation.password_confirm_mismatch');
        }

        if (!$data['consent']) {
            $errors['consent'] = Translator::t('validation.consent_register');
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
            $errors['name'] = Translator::t('validation.name_required');
        } elseif ($this->length($data['name']) < 3 || $this->length($data['name']) > 80) {
            $errors['name'] = Translator::t('validation.name_length');
        }

        if ($data['email'] === '') {
            $errors['email'] = Translator::t('validation.email_required');
        } elseif ($this->length($data['email']) > 254) {
            $errors['email'] = Translator::t('validation.email_max');
        } elseif (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = Translator::t('validation.email_invalid');
        }

        if ($data['password'] === '') {
            $errors['password'] = Translator::t('validation.password_required');
        } elseif ($this->length($data['password']) < self::PASSWORD_MIN_LENGTH) {
            $errors['password'] = Translator::t('validation.password_min');
        } elseif (strlen($data['password']) > self::PASSWORD_MAX_BYTES) {
            $errors['password'] = Translator::t('validation.password_max');
        } elseif (!$this->isStrongPassword($data['password'])) {
            $errors['password'] = Translator::t('validation.password_strong');
        }

        if ($data['password_confirm'] === '') {
            $errors['password_confirm'] = Translator::t('validation.password_confirm_required');
        } elseif ($data['password'] !== $data['password_confirm']) {
            $errors['password_confirm'] = Translator::t('validation.password_confirm_mismatch');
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
