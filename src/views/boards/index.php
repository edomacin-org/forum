<?php
/** @var array $boards */
?>
<h1>Boards</h1>

<?php if ($boards === []): ?>
    <p>There are no boards yet.</p>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($boards as $board): ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 border-0">
                    <div class="card-body">
                        <h5 class="card-title">
                            <a href="/b/<?= e(rawurlencode($board['slug'])) ?>"
                               class="text-decoration-none">
                                <?= e($board['name']) ?>
                            </a>

                            <?php if ($board['is_locked']): ?>
                                <span class="badge text-bg-secondary">
                                    Locked
                                </span>
                            <?php endif; ?>
                        </h5>

                        <p class="card-text">
                            <?= e($board['description']) ?>
                        </p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
