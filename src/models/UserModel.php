<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;
use PDOException;

/**
 * Data access for user accounts (SRS modules AUTH and USR).
 *
 * Passwords are stored only as hashes. The hash is created in the controller
 * with password_hash() and passed in here.
 */
final class UserModel extends BaseModel
{
    /**
     * Creates a user with the role 'user' and returns the new id.
     *
     * Returns null when the username or email is already taken. The form
     * checks this first, but two registrations at the same moment can both
     * pass that check, so the UNIQUE constraint in the database (SQLSTATE
     * 23505) is the final guard and is turned into a normal result here.
     */
    public function create(string $username, string $email, string $password_hash): ?int
    {
        try {
            $row = $this->fetchOne(
                'INSERT INTO users (username, email, password_hash, role)
                 VALUES (:username, :email, :password_hash, :role)
                 RETURNING id',
                [
                    'username'      => $username,
                    'email'         => $email,
                    'password_hash' => $password_hash,
                    'role'          => 'user',
                ]
            );
        } catch (PDOException $e) {
            if ($e->getCode() === '23505') {
                return null;
            }
            throw $e;
        }

        return $row === null ? null : (int) $row['id'];
    }

    /**
     * Finds a user for login by username or email (FR-AUTH-04), including
     * the password hash. Both columns are unique, so at most one row matches.
     *
     * @return array<string, mixed>|null
     */
    public function findByLogin(string $login): ?array
    {
        return $this->fetchOne(
            'SELECT id, username, password_hash, role, is_banned
               FROM users
              WHERE username = :username OR email = :email
              LIMIT 1',
            ['username' => $login, 'email' => $login]
        );
    }

    /**
     * Finds a user by username. Used to reject a username that is already taken.
     * The password hash is not selected, because it is not needed here.
     *
     * @return array<string, mixed>|null
     */
    public function findByUsername(string $username): ?array
    {
        return $this->fetchOne('SELECT id, username FROM users WHERE username = :username', ['username' => $username]);
    }

    /**
     * Finds a user by email. Used to reject an email that is already registered.
     *
     * @return array<string, mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        return $this->fetchOne('SELECT id, email FROM users WHERE email = :email', ['email' => $email]);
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
