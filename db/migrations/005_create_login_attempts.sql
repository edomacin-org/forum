-- Failed login attempts per account, for the temporary login block (FR-AUTH-05).
-- A row is written for every wrong password and all rows of the account are
-- deleted after a successful login. Attempts for usernames that do not exist
-- are not stored, because there is no account to block.
CREATE TABLE login_attempts(
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    attempted_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- The block check reads the newest attempts of one account.
CREATE INDEX login_attempts_user_time_idx ON login_attempts (user_id, attempted_at DESC);
