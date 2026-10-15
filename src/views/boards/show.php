<?php
/** @var array $board */
/** @var ?array $currentUser */
/** @var array $threads */
/** @var int $page */
/** @var int $pages */
?>
<div class="d-flex flex-column c-min-h-100">
    <div class="d-flex justify-content-between align-items-start">
        <h1><?= e($board['name']) ?></h1>

        <?php if ($currentUser !== null && !$board['is_locked']): ?>
            <a href="/b/<?= e($board['slug']) ?>/new" class="btn c-btn-primary">New thread</a>
        <?php endif; ?>
    </div>
    <p><?= e($board['description']) ?></p>

    <?php if ($threads === []): ?>
        <p>There are no threads yet.</p>
    <?php else: ?>
        <div class="list-group mb-3">
            <?php foreach ($threads as $thread): ?>
                <a href="/threads/<?= e((string) $thread['id']) ?>"
                   class="list-group-item list-group-item-action">
                    <div class="fw-semibold">
                        <?php if ($thread['is_pinned']): ?>
                            <i class="bi bi-pin-angle-fill"></i>
                        <?php endif; ?>

                        <?= e($thread['title']) ?>

                        <?php if ($thread['is_locked']): ?>
                            <span class="badge text-bg-secondary">Locked</span>
                        <?php endif; ?>
                    </div>
                    <div class="text-muted small">
                        <?= e($thread['author']) ?>
                        &middot;
                        <?= e(format_date($thread['created_at'])) ?>
                        &middot;
                        <?= e((string) $thread['view_count']) ?> views
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($pages > 1): ?>
        <nav class="mt-auto">
            <ul class="pagination justify-content-center">
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
</div>
