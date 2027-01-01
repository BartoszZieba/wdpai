<?php

declare(strict_types=1);

namespace App\Repository;

use App\Support\Translator;

use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use PDO;

/**
 * Repozytorium rezerwacji.
 *
 * Zapis rezerwacji blokuje wybrany termin w tutor_slots w tej samej
 * transakcji, dzięki czemu dwa równoległe żądania nie zajmą tego
 * samego terminu.
 */
final class BookingRepository
{
    public function __construct(private readonly PDO $connection)
    {
    }

    public function save(Booking $booking): void
    {
        $this->connection->beginTransaction();

        try {
            $slot = $this->connection->prepare(
                'SELECT id
                 FROM tutor_slots
                 WHERE tutor_id = :tutor_id AND label = :label AND is_available = TRUE
                 FOR UPDATE',
            );
            $slot->execute([
                'tutor_id' => $booking->tutorId,
                'label' => $booking->slot,
            ]);
            $slotId = $slot->fetchColumn();

            if ($slotId === false) {
                throw new SlotUnavailableException(Translator::t('booking.slot_unavailable'));
            }

            $this->connection->prepare(
                'UPDATE tutor_slots SET is_available = FALSE WHERE id = :id',
            )->execute(['id' => (int) $slotId]);

            $statement = $this->connection->prepare(
                'INSERT INTO bookings
                    (id, user_id, tutor_id, topic, price, slot, student_name, email, note, status, created_at, scheduled_at)
                 VALUES
                    (:id, :user_id, :tutor_id, :topic, :price, :slot, :student_name, :email, :note, :status, :created_at, :scheduled_at)',
            );
            $statement->execute([
                'id' => $booking->id,
                'user_id' => $booking->userId,
                'tutor_id' => $booking->tutorId,
                'topic' => $booking->topic,
                'price' => $booking->price,
                'slot' => $booking->slot,
                'student_name' => $booking->studentName,
                'email' => $booking->email,
                'note' => $booking->note,
                'status' => $booking->status,
                'created_at' => $booking->createdAt,
                'scheduled_at' => $booking->scheduledAt,
            ]);

            $this->connection->commit();
        } catch (\Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function create(Booking $booking): void
    {
        $this->save($booking);
    }

    public function find(string $id): ?Booking
    {
        $statement = $this->connection->prepare($this->selectSql() . ' WHERE b.id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->mapRow($row);
    }

    /**
     * @return list<Booking>
     */
    public function findAll(): array
    {
        $statement = $this->connection->query(
            $this->selectSql() . ' ORDER BY b.created_at DESC, b.id DESC',
        );

        return array_map(
            fn (array $row): Booking => $this->mapRow($row),
            $statement->fetchAll(),
        );
    }

    /**
     * @return list<Booking>
     */
    public function all(): array
    {
        return $this->findAll();
    }

    /**
     * Rezerwacje konkretnego użytkownika — panel ucznia nie pokazuje
     * rezerwacji innych osób.
     *
     * @return list<Booking>
     */
    public function findByUser(int $userId): array
    {
        $statement = $this->connection->prepare(
            $this->selectSql() . ' WHERE b.user_id = :user_id
             ORDER BY b.created_at DESC, b.id DESC',
        );
        $statement->execute(['user_id' => $userId]);

        return array_map(
            fn (array $row): Booking => $this->mapRow($row),
            $statement->fetchAll(),
        );
    }

    public function latest(): ?Booking
    {
        $statement = $this->connection->query(
            $this->selectSql() . ' ORDER BY b.created_at DESC, b.id DESC LIMIT 1',
        );
        $row = $statement->fetch();

        return $row === false ? null : $this->mapRow($row);
    }

    /**
     * Rezerwacje w ciągu najbliższych 24 godzin, którym nie wysłano jeszcze przypomnienia.
     *
     * @return list<Booking>
     */
    public function dueForReminder(): array
    {
        $statement = $this->connection->query(
            $this->selectSql() . " WHERE b.status IN ('pending', 'accepted')
                 AND b.reminder_sent_at IS NULL
                 AND b.scheduled_at IS NOT NULL
                 AND b.scheduled_at > NOW()
                 AND b.scheduled_at <= NOW() + INTERVAL '24 hours'
             ORDER BY b.scheduled_at ASC, b.id ASC",
        );

        return array_map(
            fn (array $row): Booking => $this->mapRow($row),
            $statement->fetchAll(),
        );
    }

    /**
     * Rezerwuje rezerwację do wysłania przypomnienia. Warunek
     * reminder_sent_at IS NULL zapewnia idempotencję przy równoległych
     * uruchomieniach CRON-a — tylko jeden proces wygra aktualizację.
     */
    public function claimReminder(string $id): bool
    {
        $statement = $this->connection->prepare(
            'UPDATE bookings
             SET reminder_sent_at = NOW()
             WHERE id = :id AND reminder_sent_at IS NULL',
        );
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }

    /**
     * Zwalnia rezerwację przypomnienia po błędzie wysyłki, żeby kolejny
     * przebieg CRON-a mógł ponowić próbę.
     */
    public function releaseReminder(string $id): void
    {
        $statement = $this->connection->prepare(
            'UPDATE bookings
             SET reminder_sent_at = NULL
             WHERE id = :id',
        );
        $statement->execute(['id' => $id]);
    }

    private function selectSql(): string
    {
        return 'SELECT b.id, b.user_id, b.tutor_id, b.topic, b.price, b.slot,
                       b.student_name, b.email, b.note, b.status, b.created_at,
                       b.scheduled_at, b.reminder_sent_at,
                       t.name AS tutor_name
                FROM bookings b
                JOIN tutors t ON t.id = b.tutor_id';
    }

    /**
     * @param array<string, mixed> $row
     */
    private function mapRow(array $row): Booking
    {
        return new Booking(
            id: (string) $row['id'],
            userId: $row['user_id'] === null ? null : (int) $row['user_id'],
            tutorId: (int) $row['tutor_id'],
            tutorName: (string) $row['tutor_name'],
            topic: (string) $row['topic'],
            price: (int) $row['price'],
            slot: (string) $row['slot'],
            studentName: (string) $row['student_name'],
            email: (string) $row['email'],
            note: (string) $row['note'],
            status: (string) $row['status'],
            createdAt: substr((string) $row['created_at'], 0, 16),
            scheduledAt: $row['scheduled_at'] === null ? null : (string) $row['scheduled_at'],
            reminderSentAt: $row['reminder_sent_at'] === null ? null : (string) $row['reminder_sent_at'],
        );
    }
}
