<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

/**
 * Data access for user accounts (SRS modules AUTH and USR).
 *
 * Passwords are stored only as hashes. The hash is created in the controller
 * with password_hash() and passed in here.
 */
final class UserModel extends BaseModel
{
    /** Creates a user with the role 'user' and returns the new id, or null on failure. */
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

    /**
     * Finds a user by username, including the password hash for login.
     *
     * @return array<string, mixed>|null
     */
    public function findByUsername(string $username): ?array
    {
        return $this->fetchOne('SELECT * FROM users WHERE username = :username', ['username' => $username]);
    }

    /**
     * Finds a user by email. Used to reject an email that is already registered.
     *
     * @return array<string, mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        return $this->fetchOne('SELECT * FROM users WHERE email = :email', ['email' => $email]);
    }

    /**
     * Finds a user by id, without the password hash.
     * Called on every request to refresh the session user (role and ban).
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT id, username, email, role, is_banned, created_at
               FROM users
              WHERE id = :id',
            ['id' => $id]
        );
    }

    /**
     * Returns one page of users for the admin user list (FR-USR-01).
     *
     * @return array<int, array<string, mixed>>
     */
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

    /** Counts all users, for admin pagination. */
    public function countAll(): int
    {
        $row = $this->fetchOne('SELECT COUNT(*) AS total FROM users');

        return (int) $row['total'];
    }

    /** Counts admins, so the last admin cannot lose the role (FR-USR-06). */
    public function countAdmins(): int
    {
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM users WHERE role = 'admin'");

        return (int) $row['total'];
    }

    /** Sets a user's role to 'user', 'moderator', or 'admin' (FR-USR-02). */
    public function updateRole(int $id, string $role): void
    {
        $this->execute(
            'UPDATE users SET role = :role WHERE id = :id',
            ['id' => $id, 'role' => $role]
        );
    }

    /** Blocks or unblocks a user (FR-USR-03). Their content stays visible (FR-USR-05). */
    public function setBanned(int $id, bool $banned): void
    {
        $this->execute(
            'UPDATE users SET is_banned = :is_banned WHERE id = :id',
            ['id' => $id, 'is_banned' => $banned ? 'true' : 'false']
        );
    }
}
