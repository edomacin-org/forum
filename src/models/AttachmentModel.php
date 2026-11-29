<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

/**
 * Data access for image attachments (SRS module ATT).
 *
 * Every row belongs to exactly one thread or one reply. The image file itself
 * lives on disk and is handled by ImageService; this class only stores its
 * random file name and metadata.
 */
final class AttachmentModel extends BaseModel
{
    /**
     * Inserts attachment rows for a thread.
     *
     * @param array<int, array{file_path: string, mime: string, width: int, height: int}> $attachments
     */
    public function insertManyForThread(int $threadId, int $userId, array $attachments): void
    {
        $this->insertMany('thread_id', $threadId, $userId, $attachments);
    }

    /**
     * Inserts attachment rows for a reply.
     *
     * @param array<int, array{file_path: string, mime: string, width: int, height: int}> $attachments
     */
    public function insertManyForReply(int $replyId, int $userId, array $attachments): void
    {
        $this->insertMany('reply_id', $replyId, $userId, $attachments);
    }

    /**
     * Returns the attachments of a thread's opening post, in upload order.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listForThread(int $threadId): array
    {
        return $this->fetchAll(
            'SELECT id, file_path, mime, width, height
               FROM attachments
              WHERE thread_id = :thread_id
              ORDER BY id ASC',
            ['thread_id' => $threadId]
        );
    }

    /**
     * Returns the attachments of several replies with one query, grouped by
     * reply id, so a thread page does not run one query per reply.
     *
     * @param array<int, int> $replyIds
     * @return array<int, array<int, array<string, mixed>>> reply id => attachments
     */
    public function listForReplies(array $replyIds): array
    {
        if ($replyIds === []) {
            return [];
        }

        // One numbered placeholder per id keeps the query a prepared statement.
        $placeholders = implode(', ', array_fill(0, count($replyIds), '?'));

        $stmt = $this->db->prepare(
            "SELECT id, reply_id, file_path, mime, width, height
               FROM attachments
              WHERE reply_id IN ($placeholders)
              ORDER BY id ASC"
        );
        $stmt->execute(array_values($replyIds));

        $grouped = [];
        foreach ($stmt->fetchAll() as $row) {
            $grouped[(int) $row['reply_id']][] = $row;
        }

        return $grouped;
    }

    /**
     * Returns the attachment with the state of its parent content so the
     * controller can decide whether the image may be served.
     *
     * @return array<string, mixed>|null
     */
    public function findForServing(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT a.id, a.file_path, a.mime,
                    COALESCE(t.deleted_at, r.deleted_at) AS deleted_at,
                    COALESCE(t.removed_by, r.removed_by) AS removed_by
               FROM attachments a
               LEFT JOIN threads t ON t.id = a.thread_id
               LEFT JOIN replies r ON r.id = a.reply_id
              WHERE a.id = :id',
            ['id' => $id]
        );
    }

    /**
     * Shared insert for threads and replies. $column is always one of the two
     * fixed names above, never user input, so it is safe to put in the SQL.
     *
     * @param array<int, array{file_path: string, mime: string, width: int, height: int}> $attachments
     */
    private function insertMany(string $column, int $parentId, int $userId, array $attachments): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO attachments (user_id, {$column}, file_path, mime, width, height)
             VALUES (:user_id, :parent_id, :file_path, :mime, :width, :height)"
        );

        foreach ($attachments as $attachment) {
            $stmt->execute([
                'user_id'   => $userId,
                'parent_id' => $parentId,
                'file_path' => $attachment['file_path'],
                'mime'      => $attachment['mime'],
                'width'     => $attachment['width'],
                'height'    => $attachment['height'],
            ]);
        }
    }
}
