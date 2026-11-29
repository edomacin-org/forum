<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

/**
 * Data access for reports and the moderation queue (SRS module RPT).
 *
 * A report points to exactly one thread or one reply. Its status moves from
 * open to in_review, and ends as resolved or dismissed.
 */
final class ReportModel extends BaseModel
{
    public const REASONS = ['spam', 'harassment', 'misinformation', 'offensive', 'other'];

    /**
     * Stores a new open report and returns its id (UC-10).
     *
     * @param string $type 'thread' or 'reply'
     */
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

    /**
     * Tells whether the user already has an open or in-review report for
     * this content, so the same content is not reported twice (FR-RPT-02).
     *
     * @param string $type 'thread' or 'reply'
     */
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

    /**
     * Returns the moderation queue: open and in-review reports, oldest first (FR-RPT-05).
     *
     * Each row also has the reporter, the reported text, its author, the thread
     * title, and the moderator who took the report in review.
     *
     * @return array<int, array<string, mixed>>
     */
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

    /**
     * Finds a report by id, or returns null.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        return $this->fetchOne(
            "SELECT id, reporter_id, thread_id, reply_id, reason, status, handled_by
               FROM reports
              WHERE id = :id",
            ['id' => $id]
        );
    }

    /**
     * Moves an open report to in_review and records who took it.
     *
     * @return bool false when the report was no longer open
     */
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

    /**
     * Closes a report as resolved or dismissed, with the moderator and time (FR-RPT-06, FR-RPT-07).
     *
     * The WHERE on status makes the update safe when two moderators act at once:
     * only the first one changes the row.
     *
     * @param string $status 'resolved' or 'dismissed'
     * @return bool false when the report was already closed
     */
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

    /**
     * Resolves all other open reports for the same content, because the
     * content was removed and these reports are answered too.
     *
     * @param string $type 'thread' or 'reply'
     * @return int number of reports that were resolved
     */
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
