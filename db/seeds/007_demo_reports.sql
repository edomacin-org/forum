-- Demo reports in every status, so the moderation queue has data (US-16, US-17).
-- Targets are found by thread title or reply body. A report is inserted only if the same
-- reporter has not reported the same target yet, so running it again changes nothing.
-- The resolved report points at the reply that 006_demo_removals.sql removes.

INSERT INTO reports (reporter_id, thread_id, reply_id, reason, status, handled_by, created_at, resolved_at)
SELECT reporter.id,
       t.id,
       r.id,
       v.reason,
       v.status,
       handler.id,
       COALESCE(r.created_at, t.created_at) + v.reported_after,
       COALESCE(r.created_at, t.created_at) + v.reported_after + v.handled_after
  FROM (VALUES
        ('demo_admin', 'Tractor loses power under load, black smoke', NULL,
         'other', 'open', NULL, interval '3 hours', NULL::interval),
        ('demo_admin', NULL, 'Resistant hybrids paid off for me after one bad year. Seed treatment alone did not stop the infection in a wet May.',
         'misinformation', 'open', NULL, interval '1 day', NULL),
        ('demo_admin', NULL, 'New green leaves are coming out. Looks like they will make it.',
         'spam', 'in_review', NULL, interval '5 hours', NULL),
        ('demo_admin', NULL, 'Makes sense. My soil is lighter, so I will split it.',
         'offensive', 'resolved', 'demo_moderator', interval '1 hour', interval '1 hour'),
        ('demo_user', NULL, 'Use a soil test to calculate the amount, and spread it a few months before sowing.',
         'misinformation', 'dismissed', 'demo_admin', interval '2 hours', interval '1 day')
       ) AS v(reporter, thread_title, reply_body, reason, status, handler, reported_after, handled_after)
  JOIN users reporter ON reporter.username = v.reporter
  LEFT JOIN users handler ON handler.username = v.handler
  LEFT JOIN threads t ON t.title = v.thread_title
  LEFT JOIN replies r ON r.body = v.reply_body
 WHERE (t.id IS NOT NULL OR r.id IS NOT NULL)
   AND NOT EXISTS (
        SELECT 1
          FROM reports x
         WHERE x.reporter_id = reporter.id
           AND x.thread_id IS NOT DISTINCT FROM t.id
           AND x.reply_id IS NOT DISTINCT FROM r.id
       );
