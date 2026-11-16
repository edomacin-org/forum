CREATE TABLE attachments(
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    thread_id BIGINT REFERENCES threads(id) ON DELETE CASCADE,
    reply_id BIGINT REFERENCES replies(id) ON DELETE CASCADE,
    file_path TEXT NOT NULL,
    mime TEXT NOT NULL,
    width INT NOT NULL,
    height INT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK ((thread_id IS NULL) <> (reply_id IS NULL))
);

CREATE INDEX attachments_thread_idx ON attachments (thread_id)
    WHERE thread_id IS NOT NULL;

CREATE INDEX attachments_reply_idx ON attachments (reply_id)
    WHERE reply_id IS NOT NULL;
