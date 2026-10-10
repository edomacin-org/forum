<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class BoardModel extends BaseModel
{
    /** @return array<int, array<string, mixed>> */
    public function allOrdered(): array
    {
        return $this->fetchAll(
            'SELECT id, name, slug, description, is_locked
               FROM boards
              ORDER BY position, id'
        );
    }

    /** @return array<string, mixed>|null */
    public function findBySlug(string $slug): ?array
    {
        return $this->fetchOne(
            'SELECT id, name, slug, description, is_locked
               FROM boards
              WHERE slug = :slug',
            ['slug' => $slug]
        );
    }

    /**
     * Creates a board and returns its id. RETURNING is used because PostgreSQL
     * has no lastInsertId() that works the same way as in MySQL.
     */
    public function create(string $name, string $slug, string $description, int $position): int
    {
        $row = $this->fetchOne(
            'INSERT INTO boards (name, slug, description, position)
             VALUES (:name, :slug, :description, :position)
             RETURNING id',
            [
                'name'        => $name,
                'slug'        => $slug,
                'description' => $description,
                'position'    => $position,
            ]
        );

        return (int) $row['id'];
    }
}