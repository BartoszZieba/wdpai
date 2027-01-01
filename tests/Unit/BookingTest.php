<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Booking;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class BookingTest extends TestCase
{
    private function booking(string $slot = 'czw. 29.10 18:00'): Booking
    {
        return new Booking(
            id: 'BK-TEST',
            userId: 1,
            tutorId: 1,
            tutorName: 'Michał K.',
            topic: 'Geometria analityczna',
            price: 110,
            slot: $slot,
            studentName: 'Ola',
            email: 'ola@example.com',
            note: '',
            status: 'pending',
            createdAt: '2026-10-28 12:00',
            scheduledAt: '2026-10-29 18:00:00',
        );
    }

    public function testScheduledAtFromSlotParsesCurrentYear(): void
    {
        $now = new DateTimeImmutable('2026-10-28 12:00:00', new DateTimeZone('Europe/Warsaw'));

        $this->assertSame(
            '2026-10-29 18:00:00',
            Booking::scheduledAtFromSlot('czw. 29.10 18:00', $now),
        );
    }

    public function testScheduledAtFromSlotRollsOverToNextYear(): void
    {
        $now = new DateTimeImmutable('2026-12-30 12:00:00', new DateTimeZone('Europe/Warsaw'));

        $this->assertSame(
            '2027-01-01 10:30:00',
            Booking::scheduledAtFromSlot('pią. 01.01 10:30', $now),
        );
    }

    public function testScheduledAtFromSlotHandlesPastDateInCurrentYear(): void
    {
        $now = new DateTimeImmutable('2026-10-29 19:00:00', new DateTimeZone('Europe/Warsaw'));

        $this->assertSame(
            '2027-10-29 18:00:00',
            Booking::scheduledAtFromSlot('czw. 29.10 18:00', $now),
        );
    }

    public function testScheduledAtFromSlotReturnsNullForRelativeOrInvalidLabels(): void
    {
        $now = new DateTimeImmutable('2026-10-28 12:00:00', new DateTimeZone('Europe/Warsaw'));

        $this->assertNull(Booking::scheduledAtFromSlot('dziś 19:00', $now));
        $this->assertNull(Booking::scheduledAtFromSlot('jutro 19:00', $now));
        $this->assertNull(Booking::scheduledAtFromSlot('31.02 18:00', $now));
        $this->assertNull(Booking::scheduledAtFromSlot('29.10 25:00', $now));
        $this->assertNull(Booking::scheduledAtFromSlot('', $now));
    }

    public function testSlotDateAndTimeSplitLabel(): void
    {
        $booking = $this->booking();

        $this->assertSame('czw. 29.10', $booking->slotDate());
        $this->assertSame('18:00', $booking->slotTime());
    }

    public function testToDashboardArrayContainsExpectedKeys(): void
    {
        $row = $this->booking()->toDashboardArray();

        $this->assertSame('BK-TEST', $row['id']);
        $this->assertSame('czw. 29.10', $row['date']);
        $this->assertSame('18:00', $row['time']);
        $this->assertTrue($row['can_cancel']);
        $this->assertFalse($row['can_review']);
    }

    public function testToArrayContainsReminderColumns(): void
    {
        $row = $this->booking()->toArray();

        $this->assertSame('2026-10-29 18:00:00', $row['scheduled_at']);
        $this->assertNull($row['reminder_sent_at']);
    }
}
