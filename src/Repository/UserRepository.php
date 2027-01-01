<?php

declare(strict_types=1);

namespace App\Repository;

use App\Support\Translator;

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
            'SELECT id, name, email, role, password_hash, is_blocked, avatar_path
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
            'SELECT id, name, email, role, password_hash, is_blocked, avatar_path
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
     * Lista kont dla panelu administratora — bez hashy i bez pól wewnętrznych.
     *
     * @return list<array{id: int, name: string, email: string, role: string, isBlocked: bool}>
     */
    public function findAllForAdmin(): array
    {
        $statement = $this->connection->query(
            'SELECT id, name, email, role, is_blocked
             FROM users
             ORDER BY id ASC',
        );

        $users = [];

        foreach ($statement->fetchAll() as $row) {
            $users[] = [
                'id' => (int) $row['id'],
                'name' => (string) $row['name'],
                'email' => (string) $row['email'],
                'role' => (string) $row['role'],
                'isBlocked' => (bool) $row['is_blocked'],
            ];
        }

        return $users;
    }

    public function updateAvatar(int $id, ?string $avatarPath): bool
    {
        $statement = $this->connection->prepare(
            'UPDATE users
             SET avatar_path = :avatar_path
             WHERE id = :id',
        );
        $statement->bindValue(':avatar_path', $avatarPath, $avatarPath === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() === 1;
    }

    public function setBlocked(int $id, bool $isBlocked): bool
    {
        $statement = $this->connection->prepare(
            'UPDATE users
             SET is_blocked = :is_blocked
             WHERE id = :id',
        );
        $statement->bindValue(':is_blocked', $isBlocked, PDO::PARAM_BOOL);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() === 1;
    }

    public function delete(int $id): bool
    {
        $statement = $this->connection->prepare(
            'DELETE FROM users
             WHERE id = :id',
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() === 1;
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
             RETURNING id, name, email, role, password_hash, is_blocked, avatar_path',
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
                    Translator::t('error.email_exists'),
                    0,
                    $exception,
                );
            }

            throw $exception;
        }

        $row = $statement->fetch();

        if ($row === false) {
            throw new \RuntimeException(Translator::t('error.create_account'));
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
            isBlocked: (bool) ($row['is_blocked'] ?? false),
            avatarPath: isset($row['avatar_path']) && $row['avatar_path'] !== ''
                ? (string) $row['avatar_path']
                : null,
        );
    }
}
