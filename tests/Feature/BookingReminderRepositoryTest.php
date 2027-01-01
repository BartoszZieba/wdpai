<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Database;
use App\Repository\BookingRepository;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Test integracyjny wymaga uruchomionego PostgreSQL (docker compose up).
 * Na komputerze bez bazy test jest pomijany, a nie oznaczany jako błąd.
 */
final class BookingReminderRepositoryTest extends TestCase
{
    private PDO $connection;

    private string $bookingId;

    private int $tutorId;

    protected function setUp(): void
    {
        try {
            $this->connection = (new Database())->connect();
        } catch (Throwable $exception) {
            $this->markTestSkipped('Baza PostgreSQL niedostępna: ' . $exception->getMessage());
        }

        $tutorId = $this->connection->query('SELECT id FROM tutors ORDER BY id LIMIT 1')->fetchColumn();

        if ($tutorId === false) {
            $this->markTestSkipped('Brak korepetytora w danych demo.');
        }

        $this->tutorId = (int) $tutorId;
        $this->bookingId = 'BK-TST-' . strtoupper(bin2hex(random_bytes(4)));

        $statement = $this->connection->prepare(
            "INSERT INTO bookings
                (id, user_id, tutor_id, topic, price, slot, student_name, email, note, status, scheduled_at)
             VALUES
                (:id, NULL, :tutor_id, 'Geometria analityczna', 110, 'czw. 29.10 18:00',
                 'Test CRON', 'cron-test@example.com', '', 'accepted', NOW() + INTERVAL '2 hours')",
        );
        $statement->execute([
            'id' => $this->bookingId,
            'tutor_id' => $this->tutorId,
        ]);
    }

    protected function tearDown(): void
    {
        if (isset($this->connection, $this->bookingId)) {
            $statement = $this->connection->prepare('DELETE FROM bookings WHERE id = :id');
            $statement->execute(['id' => $this->bookingId]);
        }
    }

    public function testDueBookingIsFoundClaimedAndReleased(): void
    {
        $repository = new BookingRepository($this->connection);

        $ids = array_map(
            static fn ($booking): string => $booking->id,
            $repository->dueForReminder(),
        );

        $this->assertContains($this->bookingId, $ids);

        $this->assertTrue($repository->claimReminder($this->bookingId));
        $this->assertFalse($repository->claimReminder($this->bookingId));

        $idsAfterClaim = array_map(
            static fn ($booking): string => $booking->id,
            $repository->dueForReminder(),
        );
        $this->assertNotContains($this->bookingId, $idsAfterClaim);

        $repository->releaseReminder($this->bookingId);

        $idsAfterRelease = array_map(
            static fn ($booking): string => $booking->id,
            $repository->dueForReminder(),
        );
        $this->assertContains($this->bookingId, $idsAfterRelease);
    }

    public function testReminderSentAtIsPersistedInModel(): void
    {
        $repository = new BookingRepository($this->connection);
        $this->assertTrue($repository->claimReminder($this->bookingId));

        $booking = $repository->find($this->bookingId);

        $this->assertNotNull($booking);
        $this->assertNotNull($booking->scheduledAt);
        $this->assertNotNull($booking->reminderSentAt);
    }

    public function testCancelledBookingIsNotDue(): void
    {
        $statement = $this->connection->prepare(
            "UPDATE bookings SET status = 'cancelled' WHERE id = :id",
        );
        $statement->execute(['id' => $this->bookingId]);

        $ids = array_map(
            static fn ($booking): string => $booking->id,
            (new BookingRepository($this->connection))->dueForReminder(),
        );

        $this->assertNotContains($this->bookingId, $ids);
    }
}
