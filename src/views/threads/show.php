<?php
/** @var array $thread */
?>
<p class="mb-2">
    <a href="/b/<?= e(rawurlencode($thread['board_slug'])) ?>" class="text-decoration-none">
        <i class="bi bi-arrow-left"></i>
        <?= e($thread['board_name']) ?>
    </a>
</p>

<h1><?= e($thread['title']) ?></h1>

<p class="text-muted small">
    <?= e($thread['author']) ?>
    &middot;
    <?= e(format_date($thread['created_at'])) ?>
    &middot;
    <?= e((string) $thread['view_count']) ?> views
</p>

<p><?= nl2br(e($thread['body'])) ?></p>
