<?php
/** @var array $boards */
?>
<h1>Boards</h1>

<?php if ($boards === []): ?>
    <p>There are no boards yet.</p>
<?php else: ?>
    <div class="board-list">
        <?php foreach ($boards as $board): ?>
            <div>
                <a href="/b/<?= e(rawurlencode($board['slug'])) ?>">
                    <?= e($board['name']) ?>
                </a>
                <?php if ($board['is_locked']): ?>
                    <span class="badge">locked</span>
                <?php endif; ?>
                <p><?= e($board['description']) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
