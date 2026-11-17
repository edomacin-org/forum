-- Align thread_views with the SRS (FR-VIEW-01 to FR-VIEW-04):
-- guests are stored as a salted IP hash, views are counted per day,
-- and each user or guest is recorded at most once per thread per day.
ALTER TABLE thread_views
    DROP COLUMN guest_hash,
    ADD COLUMN ip_hash TEXT,
    ALTER COLUMN viewed_on TYPE DATE,
    ALTER COLUMN viewed_on SET DEFAULT CURRENT_DATE,
    ADD CONSTRAINT thread_views_user_day_uniq UNIQUE (thread_id, user_id, viewed_on),
    ADD CONSTRAINT thread_views_ip_day_uniq UNIQUE (thread_id, ip_hash, viewed_on);
