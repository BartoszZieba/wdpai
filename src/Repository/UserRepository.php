<?php

declare(strict_types=1);

namespace App\Repository;

use App\Exceptions\EmailAlreadyExistsException;
use App\Models\User;
use PDO;
use PDOException;

/**
 * Repozytorium kont użytkowników.
 *
 * Adres e-mail jest porównywany bez względu na wielkość liter, a unikalny
 * indeks w bazie jest ostatnią linią obrony przed duplikatem.
 */
final class UserRepository
{
    public function __construct(private readonly PDO $connection)
    {
    }

    public function findByEmail(string $email): ?User
    {
        $statement = $this->connection->prepare(
            'SELECT id, name, email, role, password_hash
             FROM users
             WHERE LOWER(email) = LOWER(:email)
             LIMIT 1',
        );
        $statement->execute(['email' => trim($email)]);
        $row = $statement->fetch();

        return $row === false ? null : $this->mapRow($row);
    }

    public function find(int $id): ?User
    {
        $statement = $this->connection->prepare(
            'SELECT id, name, email, role, password_hash
             FROM users
             WHERE id = :id
             LIMIT 1',
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->mapRow($row);
    }

    public function emailExists(string $email): bool
    {
        return $this->findByEmail($email) !== null;
    }

    /**
     * @throws EmailAlreadyExistsException
     */
    public function create(
        string $name,
        string $email,
        string $passwordHash,
        string $role = 'student',
    ): User {
        $statement = $this->connection->prepare(
            'INSERT INTO users (name, email, password_hash, role)
             VALUES (:name, :email, :password_hash, :role)
             RETURNING id, name, email, role, password_hash',
        );

        try {
            $statement->execute([
                'name' => trim($name),
                'email' => strtolower(trim($email)),
                'password_hash' => $passwordHash,
                'role' => $role,
            ]);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23505') {
                throw new EmailAlreadyExistsException(
                    'Konto dla tego adresu e-mail już istnieje.',
                    0,
                    $exception,
                );
            }

            throw $exception;
        }

        $row = $statement->fetch();

        if ($row === false) {
            throw new \RuntimeException('Nie udało się utworzyć konta.');
        }

        return $this->mapRow($row);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function mapRow(array $row): User
    {
        return new User(
            id: (int) $row['id'],
            name: (string) $row['name'],
            email: (string) $row['email'],
            role: (string) $row['role'],
            passwordHash: (string) $row['password_hash'],
        );
    }
}
