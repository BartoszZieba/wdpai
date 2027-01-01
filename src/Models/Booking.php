<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Translator;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Encja rezerwacji odtwarzana z tabeli bookings.
 */
final class Booking
{
    public function __construct(
        public readonly string $id,
        public readonly ?int $userId,
        public readonly int $tutorId,
        public readonly string $tutorName,
        public readonly string $topic,
        public readonly int $price,
        public readonly string $slot,
        public readonly string $studentName,
        public readonly string $email,
        public readonly string $note,
        public readonly string $status,
        public readonly string $createdAt,
        public readonly ?string $scheduledAt = null,
        public readonly ?string $reminderSentAt = null,
    ) {
    }

    /**
     * Wyznacza datę lekcji z etykiety terminu w formacie "29.10 18:00".
     * Zwraca null dla etykiet względnych (np. "dziś 19:00").
     */
    public static function scheduledAtFromSlot(
        string $slot,
        ?DateTimeImmutable $now = null,
        ?DateTimeZone $timezone = null,
    ): ?string {
        if (preg_match('/(\d{1,2})\.(\d{1,2})(?:\s+|-)(\d{1,2}):(\d{2})/', $slot, $matches) !== 1) {
            return null;
        }

        $day = (int) $matches[1];
        $month = (int) $matches[2];
        $hour = (int) $matches[3];
        $minute = (int) $matches[4];

        if (!checkdate($month, $day, 2024) || $hour > 23 || $minute > 59) {
            return null;
        }

        $timezone ??= new DateTimeZone('Europe/Warsaw');
        $now ??= new DateTimeImmutable('now', $timezone);
        $candidate = $now->setDate((int) $now->format('Y'), $month, $day)->setTime($hour, $minute);

        if ($candidate < $now) {
            $candidate = $candidate->modify('+1 year');
        }

        return $candidate->format('Y-m-d H:i:s');
    }

    public function statusLabel(): string
    {
        $key = 'status.' . $this->status;
        $label = Translator::t($key);

        return $label === $key ? $this->status : $label;
    }

    public function canCancel(): bool
    {
        return in_array($this->status, ['pending', 'accepted'], true);
    }

    public function canReview(): bool
    {
        return $this->status === 'completed';
    }

    public function slotDate(): string
    {
        if (preg_match('/^(.*?)\s+(\d{2}:\d{2})$/', $this->slot, $matches) === 1) {
            return $matches[1];
        }

        return $this->slot;
    }

    public function slotTime(): string
    {
        if (preg_match('/^(.*?)\s+(\d{2}:\d{2})$/', $this->slot, $matches) === 1) {
            return $matches[2];
        }

        return '';
    }

    /**
     * Format oczekiwany przez widok panelu ucznia.
     *
     * @return array<string, int|string|bool>
     */
    public function toDashboardArray(): array
    {
        return [
            'id' => $this->id,
            'date' => $this->slotDate(),
            'time' => $this->slotTime(),
            'tutor' => $this->tutorName,
            'topic' => $this->topic,
            'price' => $this->price,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'can_cancel' => $this->canCancel(),
            'can_review' => $this->canReview(),
        ];
    }

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'tutor_id' => $this->tutorId,
            'tutor_name' => $this->tutorName,
            'topic' => $this->topic,
            'price' => $this->price,
            'slot' => $this->slot,
            'name' => $this->studentName,
            'email' => $this->email,
            'note' => $this->note,
            'status' => $this->status,
            'created_at' => $this->createdAt,
            'scheduled_at' => $this->scheduledAt,
            'reminder_sent_at' => $this->reminderSentAt,
        ];
    }
}
