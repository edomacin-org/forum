-- Marks a few demo posts as edited, so the "edited" label is visible (US-13).
-- Only posts that were never edited are touched, so running it again changes nothing.

UPDATE threads
   SET edited_at = created_at + interval '25 minutes'
 WHERE title IN (
         'Best sowing date for winter wheat this autumn',
         'Cover crop mix before spring corn'
       )
   AND edited_at IS NULL;

UPDATE replies
   SET edited_at = created_at + interval '10 minutes'
 WHERE body IN (
         'Thanks both. I will aim for October 18 and raise the seed rate a little.',
         'Phone photos are fine. Just make sure the leaf or the problem area is in focus and there is enough daylight.'
       )
   AND edited_at IS NULL;
