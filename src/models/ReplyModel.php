<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class ReplyModel extends BaseModel
{
    /** @return array<int, array<string, mixed>> */
    public function listForThread(int $threadId, int $limit, int $offset): array
    {
        return $this->fetchAll(
            'SELECT r.id, r.thread_id, r.user_id, r.body,
                    r.created_at, r.edited_at, r.deleted_at, r.removed_by,
                    u.username AS author,
                    m.username AS removed_by_name
               FROM replies r
               JOIN users u ON u.id = r.user_id
               LEFT JOIN users m ON m.id = r.removed_by
              WHERE r.thread_id = :thread_id
              ORDER BY r.created_at ASC, r.id ASC
              LIMIT :limit OFFSET :offset',
            ['thread_id' => $threadId, 'limit' => $limit, 'offset' => $offset]
        );
    }

    public function countForThread(int $threadId): int
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total
               FROM replies
              WHERE thread_id = :thread_id',
            ['thread_id' => $threadId]
        );

        return (int) $row['total'];
    }

    public function create(int $threadId, int $userId, string $body): int
    {
        return $this->transaction(function () use ($threadId, $userId, $body): int {
            $row = $this->fetchOne(
                'INSERT INTO replies (thread_id, user_id, body)
                 VALUES (:thread_id, :user_id, :body)
                 RETURNING id, created_at',
                [
                    'thread_id' => $threadId,
                    'user_id'   => $userId,
                    'body'      => $body,
                ]
            );

            $this->execute(
                'UPDATE threads
                    SET last_activity_at = :created_at
                  WHERE id = :thread_id',
                ['created_at' => $row['created_at'], 'thread_id' => $threadId]
            );

            return (int) $row['id'];
        });
    }

    public function findById(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT r.id, r.thread_id, r.user_id, r.body,
                    r.edited_at, r.deleted_at, r.removed_by
               FROM replies r
              WHERE r.id = :id',
            ['id' => $id]
        );
    }

    public function update(int $id, string $body): void
    {
        $this->execute(
            'UPDATE replies
                SET body = :body,
                    edited_at = now()
              WHERE id = :id',
            ['id' => $id, 'body' => $body]
        );
    }

    public function softDelete(int $id): void
    {
        $this->execute(
            'UPDATE replies
                SET deleted_at = now()
                WHERE id = :id',
            ['id' => $id]
        );
    }

    public function remove(int $id, int $moderatorId): void
    {
        $this->execute(
            'UPDATE replies
                SET deleted_at = now(),
                    removed_by = :moderator_id
                WHERE id = :id',
            ['id' => $id, 'moderator_id' => $moderatorId]
        );
    }



}
