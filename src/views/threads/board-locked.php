<?php
/**
 * Shown instead of the new thread form when the board is locked.
 */
/** @var array $board */
?>
<?php /* Notice that the board is locked, and a link back to it (UC-05, alternative flow B). */ ?>
<h1 class="mb-3 h-4">Board locked</h1>
<p>The board <?= e($board['name']) ?> is locked. New threads cannot be created.</p>
<p><a href="/b/<?= e($board['slug']) ?>">Back to the board</a></p>
