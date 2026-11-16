<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class AttachmentModel extends BaseModel
{
    /**
     * Inserts attachment rows for a thread.
     *
     * @param array<int, array{file_path: string, mime: string, width: int, height: int}> $attachments
     */
    public function insertManyForThread(int $threadId, int $userId, array $attachments): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO attachments (user_id, thread_id, file_path, mime, width, height)
             VALUES (:user_id, :thread_id, :file_path, :mime, :width, :height)'
        );

        foreach ($attachments as $attachment) {
            $stmt->execute([
                'user_id'   => $userId,
                'thread_id' => $threadId,
                'file_path' => $attachment['file_path'],
                'mime'      => $attachment['mime'],
                'width'     => $attachment['width'],
                'height'    => $attachment['height'],
            ]);
        }
    }

    /** @return array<int, array<string, mixed>> */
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
}
