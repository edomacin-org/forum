<?php
/**
 * Board page (BoardController::show): the board's threads, pinned first,
 * with pagination and a "New thread" button for logged-in users.
 */
/** @var array $board */
/** @var ?array $currentUser */
/** @var array $threads */
/** @var int $page */
/** @var int $pages */
?>
<div class="d-flex flex-column c-min-h-100">
    <?php /* Header: board name and the New thread button (only for logged-in users on an unlocked board). */ ?>
    <div class="d-flex justify-content-between align-items-start">
        <h1><?= e($board['name']) ?></h1>

        <?php if ($currentUser !== null && !$board['is_locked']): ?>
            <a href="/b/<?= e($board['slug']) ?>/new" class="btn c-btn-primary">New thread</a>
        <?php endif; ?>
    </div>
    <?php /* Board description. */ ?>
    <p><?= e($board['description']) ?></p>

    <?php /* Thread list: pinned first, then most recently active. Empty state when there are none. */ ?>
    <?php if ($threads === []): ?>
        <p>There are no threads yet.</p>
    <?php else: ?>
        <div class="list-group mb-3">
            <?php foreach ($threads as $thread): ?>
                <a href="/threads/<?= e((string) $thread['id']) ?>"
                   class="list-group-item list-group-item-action">
                    <?php /* Thread title with pin icon and Locked badge. */ ?>
                    <div class="fw-semibold">
                        <?php if ($thread['is_pinned']): ?>
                            <i class="bi bi-pin-angle-fill"></i>
                        <?php endif; ?>

                        <?= e($thread['title']) ?>

                        <?php if ($thread['is_locked']): ?>
                            <span class="badge text-bg-secondary">Locked</span>
                        <?php endif; ?>
                    </div>
                    <?php /* Thread meta: author, creation date, and view count. */ ?>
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

    <?php /* Pagination, shown only when there is more than one page of threads. */ ?>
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
