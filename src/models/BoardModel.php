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

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT id, name, slug, description, position, is_locked
               FROM boards
              WHERE id = :id',
            ['id' => $id]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function paginate(int $limit, int $offset): array
    {
        return $this->fetchAll(
            'SELECT id, name, slug, description, position, is_locked
               FROM boards
              ORDER BY position, id
              LIMIT :limit OFFSET :offset',
            ['limit' => $limit, 'offset' => $offset]
        );
    }

    public function countAll(): int
    {
        $row = $this->fetchOne('SELECT COUNT(*) AS total FROM boards');

        return (int) $row['total'];
    }

    public function nextPosition(): int
    {
        $row = $this->fetchOne('SELECT COALESCE(MAX(position), 0) + 1 AS next_position FROM boards');

        return (int) $row['next_position'];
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

    public function update(int $id, string $name, string $slug, string $description, int $position): void
    {
        $this->execute(
            'UPDATE boards
                SET name = :name,
                    slug = :slug,
                    description = :description,
                    position = :position
              WHERE id = :id',
            [
                'id'          => $id,
                'name'        => $name,
                'slug'        => $slug,
                'description' => $description,
                'position'    => $position,
            ]
        );
    }

    public function setLocked(int $id, bool $locked): void
    {
        $this->execute(
            'UPDATE boards SET is_locked = :is_locked WHERE id = :id',
            ['id' => $id, 'is_locked' => $locked ? 'true' : 'false']
        );
    }
}