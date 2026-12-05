<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\User\User;
use App\Domain\User\UserMapperInterface;
use DateTimeImmutable;
use PDO;

final class PdoUserMapper implements UserMapperInterface
{
    private const DATE = 'Y-m-d H:i:s';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findById(int $id): ?User
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->hydrate($row) : null;
    }

    public function findByEmail(string $email): ?User
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->hydrate($row) : null;
    }

    public function save(User $user): void
    {
        $now = new DateTimeImmutable();
        $user->updatedAt = $now;

        if ($user->id === null) {
            $stmt = $this->pdo->prepare(
                'INSERT INTO users (name, email, password_hash, created_at, updated_at)
                 VALUES (:name, :email, :password_hash, :created_at, :updated_at)'
            );
            $stmt->execute([
                'name' => $user->name,
                'email' => $user->email,
                'password_hash' => $user->passwordHash,
                'created_at' => $user->createdAt->format(self::DATE),
                'updated_at' => $now->format(self::DATE),
            ]);
            $user->id = (int) $this->pdo->lastInsertId();

            return;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET name = :name, email = :email, password_hash = :password_hash, updated_at = :updated_at
             WHERE id = :id'
        );
        $stmt->execute([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'password_hash' => $user->passwordHash,
            'updated_at' => $now->format(self::DATE),
        ]);
    }

    private function hydrate(array $row): User
    {
        return new User(
            id: (int) $row['id'],
            name: (string) $row['name'],
            email: (string) $row['email'],
            passwordHash: (string) $row['password_hash'],
            createdAt: new DateTimeImmutable((string) $row['created_at']),
            updatedAt: new DateTimeImmutable((string) $row['updated_at']),
        );
    }
}
