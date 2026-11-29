<?php
/**
 * Moderation queue (ModerationController::queue): open and in-review
 * reports with the reported content and buttons to review, resolve, or dismiss.
 */
/** @var array $reports */
/** @var ?string $status */
// Result of a moderation action, set by ModerationController in the redirect URL.
$statusAlerts = [
    'reviewed'  => ['alert-info', 'Report marked as in review.'],
    'resolved'  => ['alert-success', 'Content removed and reports resolved.'],
    'dismissed' => ['alert-secondary', 'Report dismissed.'],
    'stale'     => ['alert-warning', 'Another moderator has already handled this report.'],
];
$statusAlert = $statusAlerts[$status ?? ''] ?? null;
?>
<?php /* Page heading. */ ?>
<h1>Moderation queue</h1>

<?php /* Result message of the last moderation action. */ ?>
<?php if ($statusAlert !== null): ?>
    <div class="alert <?= $statusAlert[0] ?> alert-dismissible fade show" role="alert">
        <?= e($statusAlert[1]) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php /* Report list, oldest first. Empty state when the queue is empty. */ ?>
<?php if ($reports === []): ?>
    <p>There are no open reports.</p>
<?php else: ?>
    <div class="list-group">
        <?php foreach ($reports as $report): ?>
            <?php
            $isReply = $report['reply_id'] !== null;
            $threadId = $isReply ? $report['reply_thread_id'] : $report['thread_id'];
            $link = '/threads/' . $threadId . ($isReply ? '#reply-' . $report['reply_id'] : '');
            $contentGone = $report['content_deleted_at'] !== null;
            $goneLabel = $report['content_removed_by'] !== null ? '[removed]' : '[deleted]';
            ?>
            <div class="list-group-item" id="report-<?= e((string) $report['id']) ?>">
                <?php /* Badges: content type, reason, in-review state, and [deleted]/[removed]; report date on the right. */ ?>
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <span class="badge text-bg-secondary"><?= $isReply ? 'Reply' : 'Thread' ?></span>
                        <span class="badge text-bg-danger"><?= e($report['reason']) ?></span>
                        <?php if ($report['status'] === 'in_review'): ?>
                            <span class="badge text-bg-warning">
                                In review<?= $report['handler_name'] !== null ? ' by ' . e($report['handler_name']) : '' ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($contentGone): ?>
                            <span class="badge text-bg-dark"><?= $goneLabel ?></span>
                        <?php endif; ?>
                    </div>
                    <small class="text-muted text-nowrap">
                        <?= e(format_date($report['created_at'])) ?>
                    </small>
                </div>

                <?php /* Link to the reported content on its thread page. */ ?>
                <div class="fw-semibold mt-2">
                    <?= $isReply ? 'Reply in: ' : '' ?>
                    <a href="<?= e($link) ?>" class="text-decoration-none"><?= e($report['thread_title']) ?></a>
                </div>

                <?php /* Preview of the reported text, cut to 300 characters. */ ?>
                <p class="mb-1 text-break"><?= nl2br(e(mb_strimwidth($report['content_body'], 0, 300, '...'))) ?></p>

                <?php /* Who wrote the content and who reported it. */ ?>
                <div class="text-muted small mb-2">
                    Author: <?= e($report['author_name'] ?? '[unknown]') ?>
                    &middot;
                    Reported by: <?= e($report['reporter_name']) ?>
                </div>

                <?php /* Actions: Review (only while open), Remove and resolve, or Dismiss. */ ?>
                <div class="d-flex flex-wrap gap-2">
                    <?php if ($report['status'] === 'open'): ?>
                        <form method="post" action="/moderation/reports/<?= e((string) $report['id']) ?>/review">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <button type="submit" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-eye me-1"></i>Review
                            </button>
                        </form>
                    <?php endif; ?>

                    <form method="post" action="/moderation/reports/<?= e((string) $report['id']) ?>/resolve">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <button type="submit" class="btn btn-sm btn-danger">
                            <i class="bi bi-trash me-1"></i><?= $contentGone ? 'Resolve' : 'Remove &amp; resolve' ?>
                        </button>
                    </form>

                    <form method="post" action="/moderation/reports/<?= e((string) $report['id']) ?>/dismiss">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-x-lg me-1"></i>Dismiss
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
