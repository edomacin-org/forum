<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class ReportModel extends BaseModel
{
    public const REASONS = ['spam', 'harassment', 'misinformation', 'offensive', 'other'];

    public function create(int $reporterId, string $type, int $targetId, string $reason): int
    {
        $column = match ($type) {
            'thread' => 'thread_id',
            'reply'  => 'reply_id',
        };

        $row = $this->fetchOne(
            "INSERT INTO reports (reporter_id, {$column}, reason)
             VALUES (:reporter_id, :target_id, :reason)
             RETURNING id",
            [
                'reporter_id' => $reporterId,
                'target_id'   => $targetId,
                'reason'      => $reason,
            ]
        );

        return (int) $row['id'];
    }

    public function hasOpenReport(int $reporterId, string $type, int $targetId): bool
    {
        $column = match ($type) {
            'thread' => 'thread_id',
            'reply'  => 'reply_id',
        };

        $row = $this->fetchOne(
            "SELECT 1
               FROM reports
              WHERE reporter_id = :reporter_id
                AND {$column} = :target_id
                AND status IN ('open', 'in_review')
              LIMIT 1",
            [
                'reporter_id' => $reporterId,
                'target_id'   => $targetId,
            ]
        );

        return $row !== null;
    }

    public function listQueue(): array
    {
        return $this->fetchAll(
            "SELECT r.id,
                    r.reason,
                    r.status,
                    r.created_at,
                    r.thread_id,
                    r.reply_id,
                    rep.username                          AS reporter_name,
                    COALESCE(t.title, pt.title)           AS thread_title,
                    COALESCE(t.body, rp.body)             AS content_body,
                    COALESCE(t.deleted_at, rp.deleted_at) AS content_deleted_at,
                    COALESCE(t.removed_by, rp.removed_by) AS content_removed_by,
                    rp.thread_id                          AS reply_thread_id,
                    a.username                            AS author_name,
                    h.username                            AS handler_name
               FROM reports r
               JOIN users rep   ON rep.id = r.reporter_id
          LEFT JOIN threads t   ON t.id   = r.thread_id
          LEFT JOIN replies rp  ON rp.id  = r.reply_id
          LEFT JOIN threads pt  ON pt.id  = rp.thread_id
          LEFT JOIN users a     ON a.id   = COALESCE(t.user_id, rp.user_id)
          LEFT JOIN users h     ON h.id   = r.handled_by
              WHERE r.status IN ('open', 'in_review')
           ORDER BY r.created_at, r.id"
        );
    }

    public function findById(int $id): ?array
    {
        return $this->fetchOne(
            "SELECT id, reporter_id, thread_id, reply_id, reason, status, handled_by
               FROM reports
              WHERE id = :id",
            ['id' => $id]
        );
    }

    public function markInReview(int $id, int $moderatorId): bool
    {
        $count = $this->execute(
            "UPDATE reports
                SET status = 'in_review',
                    handled_by = :moderator_id
              WHERE id = :id
                AND status = 'open'",
            [
                'id'           => $id,
                'moderator_id' => $moderatorId,
            ]
        );

        return $count === 1;
    }

    public function close(int $id, string $status, int $moderatorId): bool
    {
        if (!in_array($status, ['resolved', 'dismissed'], true)) {
            throw new \InvalidArgumentException("Invalid close status: {$status}");
        }

        $count = $this->execute(
            "UPDATE reports
                SET status = :status,
                    handled_by = :moderator_id,
                    resolved_at = now()
              WHERE id = :id
                AND status IN ('open', 'in_review')",
            [
                'id'           => $id,
                'status'       => $status,
                'moderator_id' => $moderatorId,
            ]
        );

        return $count === 1;
    }

    public function resolveAllFor(string $type, int $targetId, int $moderatorId): int
    {
        $column = match ($type) {
            'thread' => 'thread_id',
            'reply'  => 'reply_id',
        };

        return $this->execute(
            "UPDATE reports
                SET status = 'resolved',
                    handled_by = :moderator_id,
                    resolved_at = now()
              WHERE {$column} = :target_id
                AND status IN ('open', 'in_review')",
            [
                'target_id'    => $targetId,
                'moderator_id' => $moderatorId,
            ]
        );
    }
}
