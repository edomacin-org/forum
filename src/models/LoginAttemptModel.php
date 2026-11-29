<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

/**
 * Failed login attempts, used to block password guessing (FR-AUTH-05).
 *
 * Rule: after MAX_ATTEMPTS wrong passwords for the same account within
 * WINDOW_MINUTES, login for that account is blocked until the oldest of
 * those attempts is WINDOW_MINUTES old.
 */
final class LoginAttemptModel extends BaseModel
{
    public const MAX_ATTEMPTS = 5;
    public const WINDOW_MINUTES = 15;

    /** Records one wrong password for the account. */
    public function recordFailure(int $userId): void
    {
        $this->execute(
            'INSERT INTO login_attempts (user_id) VALUES (:user_id)',
            ['user_id' => $userId]
        );
    }

    /** Deletes the account's failed attempts after a successful login. */
    public function clear(int $userId): void
    {
        $this->execute(
            'DELETE FROM login_attempts WHERE user_id = :user_id',
            ['user_id' => $userId]
        );
    }

    /**
     * Returns how many seconds the account is still blocked, or 0 when it is not.
     *
     * The query takes the MAX_ATTEMPTS-th newest failure inside the window.
     * If it exists, the account has enough recent failures, and the block
     * ends WINDOW_MINUTES after that attempt, when it leaves the window.
     */
    public function secondsBlocked(int $userId): int
    {
        $row = $this->fetchOne(
            "SELECT CEIL(EXTRACT(EPOCH FROM (
                        attempted_at + make_interval(mins => :window) - now()
                    ))) AS seconds_left
               FROM login_attempts
              WHERE user_id = :user_id
                AND attempted_at > now() - make_interval(mins => :window_check)
              ORDER BY attempted_at DESC
             OFFSET :offset
              LIMIT 1",
            [
                'user_id'      => $userId,
                'window'       => self::WINDOW_MINUTES,
                'window_check' => self::WINDOW_MINUTES,
                'offset'       => self::MAX_ATTEMPTS - 1,
            ]
        );

        return $row === null ? 0 : max(0, (int) $row['seconds_left']);
    }
}
