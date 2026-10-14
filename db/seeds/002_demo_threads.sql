-- Demo threads for testing the board thread list (pagination, pinned, locked).
-- threads has no unique column, so idempotency is checked by title.

-- 25 regular threads in Crop Farming (more than one page of 20).
INSERT INTO threads (board_id, user_id, title, body, created_at, last_activity_at)
SELECT
  (SELECT id FROM boards WHERE slug = 'crop-farming'),
  (SELECT id FROM users WHERE username = 'demo_user'),
  'Demo thread ' || n,
  'This is demo thread number ' || n || ', created by the seed script for testing.',
  now() - n * interval '1 hour',
  now() - n * interval '1 hour'
FROM generate_series(1, 25) AS n
WHERE NOT EXISTS (
  SELECT 1 FROM threads WHERE title = 'Demo thread ' || n
);

-- One pinned thread (always shown first) and one locked thread.
INSERT INTO threads (board_id, user_id, title, body, is_pinned, is_locked, created_at, last_activity_at)
SELECT
  (SELECT id FROM boards WHERE slug = 'crop-farming'),
  (SELECT id FROM users WHERE username = 'demo_moderator'),
  t.title,
  t.body,
  t.is_pinned,
  t.is_locked,
  now() - interval '30 days',
  now() - interval '30 days'
FROM (
  VALUES
    ('Demo pinned thread: board rules', 'Read this before posting. This thread is pinned.', TRUE, FALSE),
    ('Demo locked thread', 'This thread is locked, new replies are not allowed.', FALSE, TRUE)
) AS t (title, body, is_pinned, is_locked)
WHERE NOT EXISTS (
  SELECT 1 FROM threads WHERE threads.title = t.title
);
