-- Marks one demo reply as removed by demo_moderator, so the [removed] label is visible (US-19).
-- Only a reply that is not deleted or removed yet is touched, so running it again changes nothing.

UPDATE replies
   SET deleted_at = created_at + interval '2 hours',
       removed_by = (SELECT id FROM users WHERE username = 'demo_moderator')
 WHERE body = 'Makes sense. My soil is lighter, so I will split it.'
   AND deleted_at IS NULL;
