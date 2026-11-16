<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class UserModel extends BaseModel
{
    public function create(string $username, string $email, string $password_hash): ?int
    {
        $row = $this->fetchOne('INSERT INTO users(username, email, password_hash, role) VALUES (:username, :email, :password_hash, :role) RETURNING id', [
            'username' => $username,
            'email' => $email,
            'password_hash' => $password_hash,
            'role' => 'user',
        ]);
        if ($row == null) {
            return null;
        }
        return (int)$row['id'];
    }

    /** @return array<string, mixed>|null */
    public function findByUsername(string $username): ?array
    {
        return $this->fetchOne('SELECT * FROM users WHERE username = :username', ['username' => $username]);
    }

    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        return $this->fetchOne('SELECT * FROM users WHERE email = :email', ['email' => $email]);
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT id, username, email, role, is_banned, created_at
               FROM users
              WHERE id = :id',
            ['id' => $id]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function paginate(int $limit, int $offset): array
    {
        return $this->fetchAll(
            'SELECT id, username, email, role, is_banned, created_at
               FROM users
              ORDER BY id
              LIMIT :limit OFFSET :offset',
            ['limit' => $limit, 'offset' => $offset]
        );
    }

    public function countAll(): int
    {
        $row = $this->fetchOne('SELECT COUNT(*) AS total FROM users');

        return (int) $row['total'];
    }

    public function countAdmins(): int
    {
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM users WHERE role = 'admin'");

        return (int) $row['total'];
    }

    public function updateRole(int $id, string $role): void
    {
        $this->execute(
            'UPDATE users SET role = :role WHERE id = :id',
            ['id' => $id, 'role' => $role]
        );
    }

    public function setBanned(int $id, bool $banned): void
    {
        $this->execute(
            'UPDATE users SET is_banned = :is_banned WHERE id = :id',
            ['id' => $id, 'is_banned' => $banned ? 'true' : 'false']
        );
    }
}
