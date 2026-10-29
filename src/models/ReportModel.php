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
}
