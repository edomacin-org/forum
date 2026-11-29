<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

/**
 * Data access for threads (SRS modules THR and VIEW).
 *
 * A thread holds its opening post (title and body) itself; replies are in
 * their own table. Deleting and removing are soft, like for replies.
 */
final class ThreadModel extends BaseModel
{
    /**
     * Finds a thread with its author, board, and the moderator who removed it.
     *
     * Deleted and removed threads are returned too; the controller and view
     * decide what to show (FR-MOD-03).
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT t.id, t.board_id, t.user_id, t.title, t.body,
                    t.view_count, t.is_pinned, t.is_locked,
                    t.created_at, t.edited_at, t.deleted_at, t.removed_by,
                    u.username AS author,
                    b.slug AS board_slug,
                    b.name AS board_name,
                    b.is_locked AS board_is_locked,
                    m.username AS removed_by_name
               FROM threads t
               JOIN users u  ON u.id = t.user_id
               JOIN boards b ON b.id = t.board_id
               LEFT JOIN users m ON m.id = t.removed_by
              WHERE t.id = :id',
            ['id' => $id]
        );
    }

    /**
     * Returns one page of visible threads of a board.
     * Pinned threads come first, then the most recently active (FR-THR-04).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listForBoard(int $boardId, int $limit, int $offset): array
    {
        return $this->fetchAll(
            'SELECT t.id, t.title, t.view_count, t.is_pinned, t.is_locked,
                    t.created_at, t.last_activity_at,
                    u.username AS author
               FROM threads t
               JOIN users u ON u.id = t.user_id
              WHERE t.board_id = :board_id
                AND t.deleted_at IS NULL
              ORDER BY t.is_pinned DESC, t.last_activity_at DESC
              LIMIT :limit OFFSET :offset',
            ['board_id' => $boardId, 'limit' => $limit, 'offset' => $offset]
        );
    }

    /** Counts visible threads of a board, for pagination (FR-THR-05). */
    public function countForBoard(int $boardId): int
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total
               FROM threads
              WHERE board_id = :board_id
                AND deleted_at IS NULL',
            ['board_id' => $boardId]
        );

        return (int) $row['total'];
    }

    /** Creates a thread and returns its id. */
    public function create(int $boardId, int $userId, string $title, string $body): int
    {
        $row = $this->fetchOne(
            'INSERT INTO threads (board_id, user_id, title, body)
             VALUES (:board_id, :user_id, :title, :body)
             RETURNING id',
            [
                'board_id' => $boardId,
                'user_id'  => $userId,
                'title'    => $title,
                'body'     => $body,
            ]
        );

        return (int) $row['id'];
    }

    /**
     * Creates a thread and its attachment rows in one transaction.
     *
     * @param array<int, array{file_path: string, mime: string, width: int, height: int}> $attachments
     */
    public function createWithAttachments(
        int $boardId,
        int $userId,
        string $title,
        string $body,
        array $attachments
    ): int {
        return $this->transaction(function () use ($boardId, $userId, $title, $body, $attachments): int {
            $threadId = $this->create($boardId, $userId, $title, $body);

            if ($attachments !== []) {
                (new AttachmentModel($this->db))->insertManyForThread($threadId, $userId, $attachments);
            }

            return $threadId;
        });
    }

    /** Saves a new title and body and marks the thread as edited (FR-THR-07). */
    public function update(int $id, string $title, string $body): void
    {
        $this->execute(
            'UPDATE threads
                SET title = :title,
                    body = :body,
                    edited_at = now()
              WHERE id = :id',
            [
                'id'    => $id,
                'title' => $title,
                'body'  => $body,
            ]
        );
    }

    /** Author deletion: the thread is shown as [deleted] (FR-MOD-01). */
    public function softDelete(int $id): void
    {
        $this->execute(
            'UPDATE threads
                SET deleted_at = now()
                WHERE id = :id',
            ['id' => $id]
        );
    }

    /** Moderator removal: the thread is shown as [removed] (FR-MOD-02). */
    public function remove(int $id, int $moderatorId): void
    {
        $this->execute(
            'UPDATE threads
                SET deleted_at = now(),
                    removed_by = :moderator_id
                WHERE id = :id',
            ['id' => $id, 'moderator_id' => $moderatorId]
        );
    }

    /**
     * Locks/unlocks or pins/unpins a thread (FR-THR-09, FR-THR-10).
     *
     * match() maps the flag to a fixed column name, so no user input reaches the
     * SQL. The boolean is sent as 'true'/'false', because PDO sends false as an
     * empty string, which PostgreSQL rejects.
     *
     * @param string $flag 'locked' or 'pinned'
     */
    public function setFlag(int $id, string $flag, bool $value): void
    {
        $column = match ($flag) {
            'locked' => 'is_locked',
            'pinned' => 'is_pinned',
        };

        $this->execute(
            "UPDATE threads
                SET {$column} = :value
                WHERE id = :id",
            ['id' => $id, 'value' => $value ? 'true' : 'false']
        );
    }

    /**
     * Counts a view at most once per viewer per day (FR-VIEW-01 to FR-VIEW-04).
     *
     * The INSERT is skipped by ON CONFLICT when the viewer has a row for today
     * already (unique per thread, viewer, and day). view_count is increased only
     * when the INSERT really added a row, all in one statement.
     *
     * @param int|null    $userId logged-in user, or null for a guest
     * @param string|null $ipHash salted hash of the guest IP, never the raw IP
     * @return bool true when a new view was counted
     */
    public function recordView(int $threadId, ?int $userId, ?string $ipHash): bool
    {
        return $this->execute(
            "WITH ins AS (
                INSERT INTO thread_views (thread_id, user_id, ip_hash)
                VALUES (:thread_id, :user_id, :ip_hash)
                ON CONFLICT DO NOTHING
                RETURNING thread_id
            )
            UPDATE threads
                SET view_count = view_count + 1
                WHERE id IN (SELECT thread_id FROM ins)",
            ['thread_id' => $threadId, 'user_id' => $userId, 'ip_hash' => $ipHash]
        ) > 0;
    }
}
