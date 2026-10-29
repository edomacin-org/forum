CREATE TABLE reports(
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    reporter_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    thread_id BIGINT REFERENCES threads(id) ON DELETE CASCADE,
    reply_id BIGINT REFERENCES replies(id) ON DELETE CASCADE,
    reason TEXT NOT NULL CHECK (reason IN ('spam', 'harassment', 'misinformation', 'offensive', 'other')),
    status TEXT NOT NULL DEFAULT 'open' CHECK (status IN ('open', 'in_review', 'resolved', 'dismissed')),
    handled_by BIGINT REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at TIMESTAMPTZ,
    CHECK ((thread_id IS NULL) <> (reply_id IS NULL))
);

-- One active report per user and target (FR-RPT-02).
CREATE UNIQUE INDEX reports_active_thread_uniq ON reports (reporter_id, thread_id)
    WHERE thread_id IS NOT NULL AND status IN ('open', 'in_review');

CREATE UNIQUE INDEX reports_active_reply_uniq ON reports (reporter_id, reply_id)
    WHERE reply_id IS NOT NULL AND status IN ('open', 'in_review');

-- Moderation queue: active reports, oldest first.
CREATE INDEX reports_queue_idx ON reports (created_at)
    WHERE status IN ('open', 'in_review');
