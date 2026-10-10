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
}
