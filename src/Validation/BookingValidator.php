<?php

declare(strict_types=1);

namespace App\Validation;

use App\Models\Tutor;
use App\Support\Translator;

/**
 * Walidacja danych formularza rezerwacji.
 *
 * Klasa nie zapisuje danych i nie zna sesji — zwraca wyłącznie
 * znormalizowane wartości oraz komunikaty błędów.
 */
final class BookingValidator
{
    /**
     * @param array<string, mixed> $input
     * @return array{name: string, email: string, slot: string, note: string, consent: string}
     */
    public function normalize(array $input): array
    {
        return [
            'name' => $this->stringValue($input, 'name'),
            'email' => $this->stringValue($input, 'email'),
            'slot' => $this->stringValue($input, 'slot'),
            'note' => $this->stringValue($input, 'note'),
            'consent' => $this->stringValue($input, 'consent') === '1' ? '1' : '',
        ];
    }

    /**
     * @param array{name: string, email: string, slot: string, note: string, consent: string} $data
     * @return array<string, string>
     */
    public function validate(array $data, Tutor $tutor): array
    {
        $errors = [];

        if ($data['name'] === '') {
            $errors['name'] = Translator::t('validation.name_required');
        } elseif ($this->length($data['name']) < 3 || $this->length($data['name']) > 80) {
            $errors['name'] = Translator::t('validation.name_length');
        }

        if ($data['email'] === '') {
            $errors['email'] = Translator::t('validation.email_required');
        } elseif ($this->length($data['email']) > 120 || filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = Translator::t('validation.email_invalid');
        }

        $availableSlots = $tutor->slots;

        if ($data['slot'] === '') {
            $errors['slot'] = Translator::t('validation.slot_required');
        } elseif (!is_array($availableSlots) || !in_array($data['slot'], $availableSlots, true)) {
            $errors['slot'] = Translator::t('validation.slot_invalid');
        }

        if ($this->length($data['note']) > 300) {
            $errors['note'] = Translator::t('validation.note_max');
        }

        if ($data['consent'] !== '1') {
            $errors['consent'] = Translator::t('validation.booking_consent');
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $input
     */
    private function stringValue(array $input, string $key): string
    {
        $value = $input[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    private function length(string $value): int
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($value, 'UTF-8');
        }

        $length = preg_match_all('/./us', $value);

        return $length === false ? strlen($value) : $length;
    }
}
