<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

/**
 * Data access for replies and their likes (SRS modules REP and LIKE).
 *
 * Deleting and removing are soft: the row stays, `deleted_at` is set, and
 * `removed_by` tells a moderator removal apart from an author deletion.
 */
final class ReplyModel extends BaseModel
{
    /**
     * Returns one page of replies of a thread, oldest first.
     *
     * Each row also carries the author name, the name of the moderator who
     * removed it, the like count, and whether the viewer has liked it. Likes
     * of deleted or removed replies are reported as 0 (FR-LIKE-06).
     *
     * @param int|null $viewerId id of the logged-in user, or null for a guest
     * @return array<int, array<string, mixed>>
     */
    public function listForThread(int $threadId, int $limit, int $offset, ?int $viewerId = null): array
    {
        return $this->fetchAll(
            'SELECT r.id, r.thread_id, r.user_id, r.body,
                    r.created_at, r.edited_at, r.deleted_at, r.removed_by,
                    u.username AS author,
                    m.username AS removed_by_name,
                    CASE WHEN r.deleted_at IS NULL
                         THEN (SELECT COUNT(*) FROM reply_likes l WHERE l.reply_id = r.id)
                         ELSE 0
                    END AS like_count,
                    EXISTS (
                        SELECT 1 FROM reply_likes l
                         WHERE l.reply_id = r.id AND l.user_id = :viewer_id
                    ) AS liked_by_viewer
               FROM replies r
               JOIN users u ON u.id = r.user_id
               LEFT JOIN users m ON m.id = r.removed_by
              WHERE r.thread_id = :thread_id
              ORDER BY r.created_at ASC, r.id ASC
              LIMIT :limit OFFSET :offset',
            [
                'thread_id' => $threadId,
                'viewer_id' => $viewerId,
                'limit'     => $limit,
                'offset'    => $offset,
            ]
        );
    }

    /** Counts all replies of a thread, including deleted and removed ones. */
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

    /**
     * Returns the page of the thread on which the reply is shown.
     *
     * The reply's position is the number of replies that come before it in
     * the same order as listForThread(), plus one.
     */
    public function pageOf(int $replyId, int $perPage): int
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS position
               FROM replies r
               JOIN replies target ON target.id = :id
              WHERE r.thread_id = target.thread_id
                AND (r.created_at, r.id) <= (target.created_at, target.id)',
            ['id' => $replyId]
        );

        return max(1, (int) ceil((int) $row['position'] / $perPage));
    }

    /**
     * Creates a reply and its attachment rows in one transaction, and moves
     * the thread's `last_activity_at` to the reply time (FR-THR-12).
     *
     * @param array<int, array{file_path: string, mime: string, width: int, height: int}> $attachments
     * @return int id of the new reply
     */
    public function create(int $threadId, int $userId, string $body, array $attachments = []): int
    {
        return $this->transaction(function () use ($threadId, $userId, $body, $attachments): int {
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

            $replyId = (int) $row['id'];

            if ($attachments !== []) {
                (new AttachmentModel($this->db))->insertManyForReply($replyId, $userId, $attachments);
            }

            $this->execute(
                'UPDATE threads
                    SET last_activity_at = :created_at
                  WHERE id = :thread_id',
                ['created_at' => $row['created_at'], 'thread_id' => $threadId]
            );

            return $replyId;
        });
    }

    /**
     * Finds a reply by id, with the state of its thread.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT r.id, r.thread_id, r.user_id, r.body,
                    r.created_at, r.edited_at, r.deleted_at, r.removed_by,
                    t.deleted_at AS thread_deleted_at
               FROM replies r
               JOIN threads t ON t.id = r.thread_id
              WHERE r.id = :id',
            ['id' => $id]
        );
    }

    /** Saves a new body and marks the reply as edited (FR-REP-03). */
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

    /** Author deletion: the reply is shown as [deleted] (FR-MOD-01). */
    public function softDelete(int $id): void
    {
        $this->execute(
            'UPDATE replies
                SET deleted_at = now()
              WHERE id = :id',
            ['id' => $id]
        );
    }

    /** Moderator removal: the reply is shown as [removed] (FR-MOD-02). */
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

    /**
     * Adds a like. A second like by the same user is ignored, because
     * (reply_id, user_id) is the primary key (FR-LIKE-02).
     */
    public function like(int $replyId, int $userId): void
    {
        $this->execute(
            'INSERT INTO reply_likes (reply_id, user_id)
             VALUES (:reply_id, :user_id)
             ON CONFLICT DO NOTHING',
            ['reply_id' => $replyId, 'user_id' => $userId]
        );
    }

    /** Removes the user's like. Does nothing if there is none (FR-LIKE-03). */
    public function unlike(int $replyId, int $userId): void
    {
        $this->execute(
            'DELETE FROM reply_likes
              WHERE reply_id = :reply_id AND user_id = :user_id',
            ['reply_id' => $replyId, 'user_id' => $userId]
        );
    }

    /** Returns the current number of likes of a reply. */
    public function countLikes(int $replyId): int
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total
               FROM reply_likes
              WHERE reply_id = :reply_id',
            ['reply_id' => $replyId]
        );

        return (int) $row['total'];
    }
}
