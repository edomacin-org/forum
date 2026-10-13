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
                    b.name AS board_name
               FROM threads t
               JOIN users u  ON u.id = t.user_id
               JOIN boards b ON b.id = t.board_id
              WHERE t.id = :id',
            ['id' => $id]
        );
    }
}
