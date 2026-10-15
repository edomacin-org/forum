<?php
/** @var array $board */
?>
<h1 class="mb-3 h-4">Board locked</h1>
<p>The board <?= e($board['name']) ?> is locked. New threads cannot be created.</p>
<p><a href="/b/<?= e($board['slug']) ?>">Back to the board</a></p>
