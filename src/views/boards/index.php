<?php
/**
 * Home page (BoardController::index): all boards as cards. Locked boards get a label.
 */
/** @var array $boards */
?>
<?php /* Page heading. */ ?>
<h1>Boards</h1>

<?php /* Empty state when no boards exist yet (UC-01, alternative flow). */ ?>
<?php if ($boards === []): ?>
    <p>There are no boards yet.</p>
<?php else: ?>
    <?php /* Board grid: one card per board, 1 to 3 columns depending on screen width. */ ?>
    <div class="row g-3">
        <?php foreach ($boards as $board): ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 border-0">
                    <div class="card-body">
                        <?php /* Board name as a link to the board page, with a Locked badge when the board is locked. */ ?>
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

                        <?php /* Short description of the board. */ ?>
                        <p class="card-text">
                            <?= e($board['description']) ?>
                        </p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
