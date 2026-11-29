<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

/**
 * Read-only queries used by the admin statistics page.
 *
 * Deleted threads and replies are excluded everywhere, so the numbers match
 * what visitors can actually see on the forum.
 */
final class StatisticsModel extends BaseModel
{
    /**
     * Returns the headline numbers for the statistics page in one query.
     *
     * @return array{users: int, blocked_users: int, threads: int, replies: int, likes: int, boards: int}
     */
    public function totals(): array
    {
        $row = $this->fetchOne(
            'SELECT
                (SELECT COUNT(*) FROM users)                                   AS users,
                (SELECT COUNT(*) FROM users WHERE is_banned)                   AS blocked_users,
                (SELECT COUNT(*) FROM threads WHERE deleted_at IS NULL)        AS threads,
                (SELECT COUNT(*) FROM replies WHERE deleted_at IS NULL)        AS replies,
                (SELECT COUNT(*) FROM reply_likes)                             AS likes,
                (SELECT COUNT(*) FROM boards)                                  AS boards'
        );

        return [
            'users'         => (int) $row['users'],
            'blocked_users' => (int) $row['blocked_users'],
            'threads'       => (int) $row['threads'],
            'replies'       => (int) $row['replies'],
            'likes'         => (int) $row['likes'],
            'boards'        => (int) $row['boards'],
        ];
    }

    /**
     * New threads and replies per day for the last $days days, including
     * days without any activity.
     *
     * @return array<int, array{label: string, threads: int, replies: int}>
     */
    public function activityByDay(int $days = 14): array
    {
        // The value is a validated internal integer, so it is safe to inline it
        // (PostgreSQL/PDO cannot reuse one named parameter three times).
        $days = max(1, $days);

        $rows = $this->fetchAll(
            "WITH days AS (
                SELECT generate_series(
                    (CURRENT_DATE - ($days - 1) * INTERVAL '1 day')::date,
                    CURRENT_DATE,
                    INTERVAL '1 day'
                )::date AS day
            )
            SELECT d.day,
                   COALESCE(t.total, 0) AS threads,
                   COALESCE(r.total, 0) AS replies
              FROM days d
              LEFT JOIN (
                    SELECT created_at::date AS day, COUNT(*) AS total
                      FROM threads
                     WHERE deleted_at IS NULL
                       AND created_at >= CURRENT_DATE - ($days - 1) * INTERVAL '1 day'
                     GROUP BY 1
              ) t ON t.day = d.day
              LEFT JOIN (
                    SELECT created_at::date AS day, COUNT(*) AS total
                      FROM replies
                     WHERE deleted_at IS NULL
                       AND created_at >= CURRENT_DATE - ($days - 1) * INTERVAL '1 day'
                     GROUP BY 1
              ) r ON r.day = d.day
              ORDER BY d.day"
        );

        return array_map(static fn (array $row): array => [
            'label'   => date('d.m.', strtotime((string) $row['day'])),
            'threads' => (int) $row['threads'],
            'replies' => (int) $row['replies'],
        ], $rows);
    }

    /**
     * Busiest boards. Replies are counted only when their thread is visible.
     *
     * @return array<int, array{name: string, threads: int, replies: int}>
     */
    public function topBoards(int $limit = 6): array
    {
        $rows = $this->fetchAll(
            'SELECT b.name,
                    COUNT(DISTINCT t.id) AS threads,
                    COUNT(r.id)          AS replies
               FROM boards b
               LEFT JOIN threads t ON t.board_id = b.id AND t.deleted_at IS NULL
               LEFT JOIN replies r ON r.thread_id = t.id AND r.deleted_at IS NULL
              GROUP BY b.id, b.name
              ORDER BY COUNT(DISTINCT t.id) + COUNT(r.id) DESC, b.name
              LIMIT :limit',
            ['limit' => $limit]
        );

        return array_map(static fn (array $row): array => [
            'name'    => (string) $row['name'],
            'threads' => (int) $row['threads'],
            'replies' => (int) $row['replies'],
        ], $rows);
    }

    /**
     * Threads with the most visible replies.
     *
     * @return array<int, array<string, mixed>>
     */
    public function topThreadsByReplies(int $limit = 5): array
    {
        return array_map(static fn (array $row): array => [
            'id'         => (int) $row['id'],
            'title'      => (string) $row['title'],
            'board_name' => (string) $row['board_name'],
            'author'     => (string) $row['author'],
            'total'      => (int) $row['total'],
        ], $this->fetchAll(
            'SELECT t.id, t.title, b.name AS board_name, u.username AS author,
                    COUNT(r.id) AS total
               FROM threads t
               JOIN boards b ON b.id = t.board_id
               JOIN users u  ON u.id = t.user_id
               LEFT JOIN replies r ON r.thread_id = t.id AND r.deleted_at IS NULL
              WHERE t.deleted_at IS NULL
              GROUP BY t.id, t.title, b.name, u.username
              ORDER BY COUNT(r.id) DESC, t.last_activity_at DESC
              LIMIT :limit',
            ['limit' => $limit]
        ));
    }

    /**
     * Threads whose replies collected the most likes.
     *
     * @return array<int, array<string, mixed>>
     */
    public function topThreadsByLikes(int $limit = 5): array
    {
        return array_map(static fn (array $row): array => [
            'id'         => (int) $row['id'],
            'title'      => (string) $row['title'],
            'board_name' => (string) $row['board_name'],
            'author'     => (string) $row['author'],
            'total'      => (int) $row['total'],
        ], $this->fetchAll(
            'SELECT t.id, t.title, b.name AS board_name, u.username AS author,
                    COUNT(rl.user_id) AS total
               FROM threads t
               JOIN boards b ON b.id = t.board_id
               JOIN users u  ON u.id = t.user_id
               JOIN replies r ON r.thread_id = t.id AND r.deleted_at IS NULL
               JOIN reply_likes rl ON rl.reply_id = r.id
              WHERE t.deleted_at IS NULL
              GROUP BY t.id, t.title, b.name, u.username
              ORDER BY COUNT(rl.user_id) DESC, t.last_activity_at DESC
              LIMIT :limit',
            ['limit' => $limit]
        ));
    }

    /**
     * Users with the most threads and replies.
     *
     * @return array<int, array<string, mixed>>
     */
    public function mostActiveUsers(int $limit = 5): array
    {
        return array_map(static fn (array $row): array => [
            'id'       => (int) $row['id'],
            'username' => (string) $row['username'],
            'role'     => (string) $row['role'],
            'threads'  => (int) $row['threads'],
            'replies'  => (int) $row['replies'],
            'total'    => (int) $row['threads'] + (int) $row['replies'],
        ], $this->fetchAll(
            'SELECT u.id, u.username, u.role,
                    COUNT(DISTINCT t.id) AS threads,
                    COUNT(DISTINCT r.id) AS replies
               FROM users u
               LEFT JOIN threads t ON t.user_id = u.id AND t.deleted_at IS NULL
               LEFT JOIN replies r ON r.user_id = u.id AND r.deleted_at IS NULL
              GROUP BY u.id, u.username, u.role
              ORDER BY COUNT(DISTINCT t.id) + COUNT(DISTINCT r.id) DESC, u.username
              LIMIT :limit',
            ['limit' => $limit]
        ));
    }
}
