<?php

declare(strict_types=1);

namespace App\Repository;

use DateTimeImmutable;
use DateTimeZone;
use PDO;

/**
 * Audyt prób logowania i ochrona przed zgadywaniem hasła.
 *
 * W bazie zapisujemy wyłącznie e-mail, adres IP, wynik i czas. Hasło ani
 * jego hash nigdy nie trafiają do tej tabeli.
 */
final class LoginAttemptRepository
{
    public const WINDOW_MINUTES = 15;
    public const MAX_FAILURES = 3;

    public function __construct(private readonly PDO $connection)
    {
    }

    public function countRecentFailures(string $email, string $ipAddress): int
    {
        $cutoff = $this->cutoff();

        $statement = $this->connection->prepare(
            'SELECT COUNT(*)
             FROM login_attempts
             WHERE success = FALSE
               AND attempted_at >= :cutoff
               AND (LOWER(email) = LOWER(:email) OR ip_address = :ip_address)',
        );
        $statement->execute([
            'cutoff' => $cutoff,
            'email' => trim($email),
            'ip_address' => $ipAddress,
        ]);

        return (int) $statement->fetchColumn();
    }

    public function countRecentFailuresForIp(string $ipAddress): int
    {
        $statement = $this->connection->prepare(
            'SELECT COUNT(*)
             FROM login_attempts
             WHERE success = FALSE
               AND attempted_at >= :cutoff
               AND ip_address = :ip_address',
        );
        $statement->execute([
            'cutoff' => $this->cutoff(),
            'ip_address' => $ipAddress,
        ]);

        return (int) $statement->fetchColumn();
    }

    public function record(string $email, string $ipAddress, bool $success): void
    {
        $statement = $this->connection->prepare(
            'INSERT INTO login_attempts (email, ip_address, success)
             VALUES (:email, :ip_address, :success)',
        );
        $statement->execute([
            'email' => substr(trim($email), 0, 255),
            'ip_address' => substr($ipAddress, 0, 45),
            'success' => $success ? 1 : 0,
        ]);
    }

    private function cutoff(): string
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));

        return $now
            ->modify('-' . self::WINDOW_MINUTES . ' minutes')
            ->format('Y-m-d H:i:sP');
    }
}
