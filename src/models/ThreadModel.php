<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class ThreadModel extends BaseModel
{
    /** @return array<string, mixed>|null */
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

    /** @return array<int, array<string, mixed>> */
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

    public function softDelete(int $id): void
    {
        $this->execute(
            'UPDATE threads
                SET deleted_at = now()
                WHERE id = :id',
            ['id' => $id]
        );
    }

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
