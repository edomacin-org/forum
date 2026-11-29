<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

/**
 * Data access for boards (SRS module BRD).
 *
 * A board groups threads by topic. Its slug is used in the URL (/b/{slug}),
 * and its position sets the order on the home page.
 */
final class BoardModel extends BaseModel
{
    /**
     * Returns all boards in home page order: by position, then by id (FR-BRD-01).
     *
     * @return array<int, array<string, mixed>>
     */
    public function allOrdered(): array
    {
        return $this->fetchAll(
            'SELECT id, name, slug, description, is_locked
               FROM boards
              ORDER BY position, id'
        );
    }

    /**
     * Finds a board by its URL slug, or returns null.
     *
     * @return array<string, mixed>|null
     */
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
     * Finds a board by id, or returns null. Used by the admin pages.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT id, name, slug, description, position, is_locked
               FROM boards
              WHERE id = :id',
            ['id' => $id]
        );
    }

    /**
     * Returns one page of boards for the admin board list.
     *
     * @return array<int, array<string, mixed>>
     */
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

    /** Counts all boards, for admin pagination. */
    public function countAll(): int
    {
        $row = $this->fetchOne('SELECT COUNT(*) AS total FROM boards');

        return (int) $row['total'];
    }

    /** Returns the position after the last board, used as the default for a new board. */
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

    /** Saves the name, slug, description, and position of a board. */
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

    /**
     * Locks or unlocks a board. A locked board accepts no new threads or replies (FR-BRD-04).
     *
     * The boolean is sent as 'true'/'false', because PDO sends false as an empty
     * string, which PostgreSQL does not accept for a BOOLEAN column.
     */
    public function setLocked(int $id, bool $locked): void
    {
        $this->execute(
            'UPDATE boards SET is_locked = :is_locked WHERE id = :id',
            ['id' => $id, 'is_locked' => $locked ? 'true' : 'false']
        );
    }
}