-- Marks one demo reply as deleted by its author, so the [deleted] label is visible (US-14).
-- Only a reply that is not deleted yet is touched, so running it again changes nothing.

UPDATE replies
   SET deleted_at = created_at + interval '30 minutes'
 WHERE body = 'I had the same last year. I waited three warm days and the new leaves were green again. Check the newest leaf before spending money on a spray.'
   AND deleted_at IS NULL;
