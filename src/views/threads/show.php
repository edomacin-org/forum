<?php
/**
 * Thread page (ThreadController::show): opening post, images, replies with
 * likes, and the forms for reply, edit, delete, report, and moderation.
 *
 * Deleted and removed content is shown as [deleted] or [removed]; only
 * moderators and admins see the original text (FR-MOD-03). Inline editing
 * uses Bootstrap collapse, and likes use public/js/app.js.
 */
/** @var array $thread */
/** @var array $replies */
/** @var array $attachments */
/** @var array $reply_attachments reply id => list of attachments */
/** @var int $page */
/** @var int $pages */
/** @var ?array $errors */
/** @var ?string $old_body */
/** @var ?array $currentUser */
$errors ??= [];
$attachments ??= [];
$reply_attachments ??= [];
$isLocked = $thread['is_locked'] || $thread['board_is_locked'];
// deleted_at is set both when the author deletes and when a moderator removes; removed_by tells them apart.
$threadDeleted = $thread['deleted_at'] !== null;
$threadRemoved = $thread['removed_by'] !== null;
$threadLabel = $threadRemoved ? '[removed]' : '[deleted]';
// Moderators and admins still see the original text of deleted and removed posts (SRS FR-MOD-03).
$isModerator = $currentUser !== null && in_array($currentUser['role'], ['moderator', 'admin'], true);
$canEditThread = $currentUser !== null
    && $currentUser['id'] === $thread['user_id']
    && $thread['deleted_at'] === null
    && $thread['removed_by'] === null;
$canReportThread = $currentUser !== null
    && $currentUser['id'] !== $thread['user_id']
    && !$threadDeleted;
// Result of a report, set by ReportController in the redirect URL.
$reportAlerts = [
    'sent'      => ['alert-success', 'Thank you, your report has been sent.'],
    'duplicate' => ['alert-warning', 'You have already reported this content.'],
    'invalid'   => ['alert-danger', 'Please choose a reason.'],
];
$reportAlert = $reportAlerts[$_GET['report'] ?? ''] ?? null;
// Moderator buttons show the opposite of the current state.
$lockAction = $thread['is_locked'] ? 'unlock' : 'lock';
$pinAction = $thread['is_pinned'] ? 'unpin' : 'pin';
?>
<?php /* Back link to the board this thread belongs to. */ ?>
<p class="mb-2">
    <a href="/b/<?= e(rawurlencode($thread['board_slug'])) ?>" class="text-decoration-none">
        <i class="bi bi-arrow-left"></i>
        <?= e($thread['board_name']) ?>
    </a>
</p>

<?php /* Result of a report (sent, duplicate, or invalid), from ?report=... in the URL. */ ?>
<?php if ($reportAlert !== null): ?>
    <div class="alert <?= $reportAlert[0] ?> alert-dismissible fade show" role="alert">
        <?= e($reportAlert[1]) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php /* Edit title / Edit body toggle both elements with the same class: the text hides, the form shows. */ ?>
<h1 id="thread-title" class="collapse show edit-thread-title">
    <?php if ($threadDeleted): ?>
        <span class="text-muted"><?= $threadLabel ?></span>
        <?php if ($isModerator): ?>
            <small class="text-muted fs-5"><?= e($thread['title']) ?></small>
        <?php endif; ?>
    <?php else: ?>
        <?= e($thread['title']) ?>
    <?php endif; ?>
    <?php if ($thread['is_pinned']): ?>
        <span class="badge text-bg-secondary"><i class="bi bi-pin-angle-fill"></i> Pinned</span>
    <?php endif; ?>
    <?php if ($thread['is_locked']): ?>
        <span class="badge text-bg-secondary">Locked</span>
    <?php endif; ?>
</h1>

<?php /* Inline title edit form, hidden until the author clicks "Edit title". */ ?>
<?php if ($canEditThread): ?>
    <form id="edit-thread-title-form" action="/threads/<?= e((string) $thread['id']) ?>/edit" method="POST"
          class="collapse edit-thread-title mb-2">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

        <div class="mb-2">
            <label for="edit-thread-title" class="visually-hidden">Title</label>
            <input type="text" id="edit-thread-title" name="title" class="form-control form-control-lg"
                   value="<?= e($thread['title']) ?>" minlength="5" maxlength="150" required>
        </div>

        <button type="submit" class="btn c-btn-primary btn-sm">Save title</button>
        <button type="button" class="btn btn-link btn-sm"
                data-bs-toggle="collapse" data-bs-target=".edit-thread-title">
            Cancel
        </button>
    </form>
<?php endif; ?>

<?php /* Thread meta line: author, date, views, "edited" time, and the actions the viewer may use. */ ?>
<div class="text-muted small mb-3">
    <?php if ($threadDeleted): ?>
        <?= $threadLabel ?>
        <?php if ($isModerator): ?>
            (<?= e($thread['author']) ?>)
        <?php endif; ?>
    <?php else: ?>
        <?= e($thread['author']) ?>
    <?php endif; ?>
    &middot;
    <?= e(format_date($thread['created_at'])) ?>
    &middot;
    <?= e((string) $thread['view_count']) ?> views
    <?php if ($thread['edited_at'] !== null): ?>
        &middot;
        edited <?= e(format_date($thread['edited_at'])) ?>
    <?php endif; ?>
    <?php /* Author actions: edit title, edit body, delete (with a confirm dialog). */ ?>
    <?php if ($canEditThread): ?>
        &middot;
        <button type="button" class="btn btn-link btn-sm p-0 align-baseline"
                data-bs-toggle="collapse" data-bs-target=".edit-thread-title"
                aria-expanded="false" aria-controls="thread-title edit-thread-title-form">
            Edit title
        </button>
        &middot;
        <button type="button" class="btn btn-link btn-sm p-0 align-baseline"
                data-bs-toggle="collapse" data-bs-target=".edit-thread-body"
                aria-expanded="false" aria-controls="thread-body edit-thread-body-form">
            Edit body
        </button>
        &middot;
        <form action="/threads/<?= e((string) $thread['id']) ?>/delete" method="POST" class="d-inline"
              onsubmit="return confirm('Delete this thread?');">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <button type="submit" class="btn btn-link btn-sm p-0 align-baseline text-danger">Delete</button>
        </form>
    <?php endif; ?>
    <?php /* Moderator actions: remove, lock/unlock, pin/unpin. */ ?>
    <?php if ($isModerator && !$threadDeleted): ?>
        &middot;
        <form action="/threads/<?= e((string) $thread['id']) ?>/remove" method="POST" class="d-inline"
              onsubmit="return confirm('Remove this thread as a moderator?');">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <button type="submit" class="btn btn-link btn-sm p-0 align-baseline text-danger">Remove</button>
        </form>
        &middot;
        <form action="/threads/<?= e((string) $thread['id']) ?>/<?= $lockAction ?>" method="POST" class="d-inline">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <button type="submit" class="btn btn-link btn-sm p-0 align-baseline"><?= ucfirst($lockAction) ?></button>
        </form>
        &middot;
        <form action="/threads/<?= e((string) $thread['id']) ?>/<?= $pinAction ?>" method="POST" class="d-inline">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <button type="submit" class="btn btn-link btn-sm p-0 align-baseline"><?= ucfirst($pinAction) ?></button>
        </form>
    <?php endif; ?>
    <?php /* Moderators see who removed the thread. */ ?>
    <?php if ($isModerator && $threadRemoved): ?>
        &middot;
        removed by <?= e($thread['removed_by_name'] ?? 'unknown') ?>
    <?php endif; ?>
    <?php /* Report link for other users; it opens the report form below. */ ?>
    <?php if ($canReportThread): ?>
        &middot;
        <button type="button" class="btn btn-link btn-sm p-0 align-baseline text-muted"
                data-bs-toggle="collapse" data-bs-target="#report-thread-form"
                aria-expanded="false" aria-controls="report-thread-form">
            Report
        </button>
    <?php endif; ?>
</div>

<?php /* Report form for the thread: choose a reason and send (UC-10). */ ?>
<?php if ($canReportThread): ?>
    <form id="report-thread-form" action="/threads/<?= e((string) $thread['id']) ?>/report" method="POST"
          class="collapse mb-3">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

        <div class="d-flex gap-2 align-items-center">
            <label for="report-thread-reason" class="visually-hidden">Reason</label>
            <select id="report-thread-reason" name="reason" class="form-select form-select-sm w-auto" required>
                <option value="">Choose a reason</option>
                <?php foreach (\App\Models\ReportModel::REASONS as $reason): ?>
                    <option value="<?= e($reason) ?>"><?= e(ucfirst($reason)) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-outline-danger btn-sm">Send report</button>
        </div>
    </form>
<?php endif; ?>

<?php /* Opening post. Deleted or removed text is visible only to moderators (FR-MOD-03). */ ?>
<div id="thread-body" class="collapse show edit-thread-body">
    <?php if ($threadDeleted): ?>
        <p class="text-muted"><?= $threadLabel ?></p>
        <?php if ($isModerator): ?>
            <p class="text-muted"><?= nl2br(e($thread['body'])) ?></p>
        <?php endif; ?>
    <?php else: ?>
        <p><?= nl2br(e($thread['body'])) ?></p>
    <?php endif; ?>
</div>

<?php /* Inline body edit form, hidden until the author clicks "Edit body". */ ?>
<?php if ($canEditThread): ?>
    <form id="edit-thread-body-form" action="/threads/<?= e((string) $thread['id']) ?>/edit" method="POST"
          class="collapse edit-thread-body mb-3">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

        <div class="mb-2">
            <label for="edit-thread-body" class="visually-hidden">Body</label>
            <textarea id="edit-thread-body" name="body" rows="10" class="form-control"
                      minlength="10" maxlength="10000" required><?= e($thread['body']) ?></textarea>
        </div>

        <button type="submit" class="btn c-btn-primary btn-sm">Save body</button>
        <button type="button" class="btn btn-link btn-sm"
                data-bs-toggle="collapse" data-bs-target=".edit-thread-body">
            Cancel
        </button>
    </form>
<?php endif; ?>

<?php /* Images of the opening post. Click opens the full image in a new tab. */ ?>
<?php if ($attachments !== [] && (!$threadDeleted || $isModerator)): ?>
    <div class="d-flex flex-wrap gap-2 my-3">
        <?php foreach ($attachments as $attachment): ?>
            <?php $attachmentUrl = '/attachments/' . $attachment['id']; ?>
            <a href="<?= e($attachmentUrl) ?>" target="_blank" rel="noopener">
                <img src="<?= e($attachmentUrl) ?>"
                     class="attachment-thumb"
                     alt="Thread image"
                     width="<?= e((string) $attachment['width']) ?>"
                     height="<?= e((string) $attachment['height']) ?>"
                     loading="lazy">
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<hr>

<?php /* Replies heading with the Reply button that opens the reply form. */ ?>
<div class="d-flex align-items-center gap-2 mb-3">
    <h2 class="h5 mb-0">Replies</h2>

    <?php if ($currentUser !== null && !$isLocked && !$threadDeleted): ?>
        <button type="button" class="btn c-btn-primary btn-sm"
                data-bs-toggle="collapse" data-bs-target="#reply-form"
                aria-expanded="<?= $errors !== [] ? 'true' : 'false' ?>" aria-controls="reply-form">
            Reply
        </button>
    <?php endif; ?>
</div>

<?php /* Reply area: a notice when replying is not possible, a login link for guests, or the reply form. */ ?>
<?php if ($threadDeleted): ?>
    <p class="text-muted">This thread was <?= $threadRemoved ? 'removed by a moderator' : 'deleted' ?>.</p>
<?php elseif ($isLocked): ?>
    <p class="text-muted"><i class="bi bi-lock"></i>
        <?= $thread['is_locked'] ? 'This thread is locked.' : 'This board is locked.' ?>
    </p>
<?php elseif ($currentUser === null): ?>
    <p><a href="<?= e(login_url()) ?>">Log in</a> to reply.</p>
<?php else: ?>
    <form id="reply-form" action="/threads/<?= e((string) $thread['id']) ?>/replies" method="POST"
          enctype="multipart/form-data" class="collapse mb-3 <?= $errors !== [] ? 'show' : '' ?>">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

        <div class="mb-3">
            <?php /* Reply text: 1 to 10000 characters. */ ?>
            <label for="body" class="form-label">Your reply</label>
            <textarea id="body" name="body" rows="5"
                      class="form-control <?= isset($errors['body']) ? 'is-invalid' : '' ?>"
                      minlength="1" maxlength="10000" required><?= e($old_body ?? '') ?></textarea>
            <?php if (isset($errors['body'])): ?>
                <div class="invalid-feedback"><?= e($errors['body']) ?></div>
            <?php endif; ?>
        </div>

        <div class="mb-3">
            <?php /* Optional images for the reply: up to 3. */ ?>
            <label for="reply-images" class="form-label">Images (optional)</label>
            <input type="file" id="reply-images" name="images[]"
                   class="form-control <?= isset($errors['images']) ? 'is-invalid' : '' ?>"
                   accept="image/jpeg,image/png,image/webp" multiple>
            <div class="form-text">Up to 3 images, 5 MB each. JPEG, PNG, or WebP.</div>
            <?php if (isset($errors['images'])): ?>
                <div class="invalid-feedback"><?= e($errors['images']) ?></div>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn c-btn-primary">Post reply</button>
    </form>
<?php endif; ?>

<?php /* Reply list, oldest first, 20 per page. Deleted and removed replies keep their place. */ ?>
<?php if ($replies === []): ?>
    <p class="text-muted">No replies yet.</p>
<?php else: ?>
    <?php foreach ($replies as $reply): ?>
        <?php
        $replyId = (string) $reply['id'];
        $replyDeleted = $reply['deleted_at'] !== null;
        $replyRemoved = $reply['removed_by'] !== null;
        $replyLabel = $replyRemoved ? '[removed]' : '[deleted]';
        $canEditReply = $currentUser !== null
            && $currentUser['id'] === $reply['user_id']
            && $reply['deleted_at'] === null
            && $reply['removed_by'] === null;
        $canReportReply = $currentUser !== null
            && $currentUser['id'] !== $reply['user_id']
            && !$replyDeleted;
        // Guests and authors see only the count; everyone else gets a button (FR-LIKE-01, FR-LIKE-05).
        $canLikeReply = $currentUser !== null
            && $currentUser['id'] !== $reply['user_id']
            && !$replyDeleted
            && !$threadDeleted;
        $likedReply = (bool) $reply['liked_by_viewer'];
        $likeCount = (string) $reply['like_count'];
        $images = $reply_attachments[$reply['id']] ?? [];
        ?>
        <?php /* One reply card. The id is the anchor used after posting or editing. */ ?>
        <div id="reply-<?= e($replyId) ?>" class="card mb-2">
            <div class="card-body">
                <?php /* Reply meta line: author, date, "edited" time, and the actions the viewer may use. */ ?>
                <div class="text-muted small mb-1">
                    <?php if ($replyDeleted): ?>
                        <?= $replyLabel ?>
                        <?php if ($isModerator): ?>
                            (<?= e($reply['author']) ?>)
                        <?php endif; ?>
                    <?php else: ?>
                        <?= e($reply['author']) ?>
                    <?php endif; ?>
                    &middot;
                    <?= e(format_date($reply['created_at'])) ?>
                    <?php if ($reply['edited_at'] !== null): ?>
                        &middot;
                        edited <?= e(format_date($reply['edited_at'])) ?>
                    <?php endif; ?>
                    <?php /* Author actions: edit and delete. */ ?>
                    <?php if ($canEditReply): ?>
                        &middot;
                        <button type="button" class="btn btn-link btn-sm p-0 align-baseline"
                                data-bs-toggle="collapse" data-bs-target=".edit-reply-<?= e($replyId) ?>"
                                aria-expanded="false"
                                aria-controls="reply-body-<?= e($replyId) ?> edit-reply-<?= e($replyId) ?>">
                            Edit
                        </button>
                        &middot;
                        <form action="/replies/<?= e($replyId) ?>/delete" method="POST" class="d-inline"
                              onsubmit="return confirm('Delete this reply?');">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <button type="submit" class="btn btn-link btn-sm p-0 align-baseline text-danger">
                                Delete
                            </button>
                        </form>
                    <?php endif; ?>
                    <?php /* Moderator action: remove the reply. */ ?>
                    <?php if ($isModerator && !$replyDeleted): ?>
                        &middot;
                        <form action="/replies/<?= e($replyId) ?>/remove" method="POST" class="d-inline"
                              onsubmit="return confirm('Remove this reply as a moderator?');">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <button type="submit" class="btn btn-link btn-sm p-0 align-baseline text-danger">
                                Remove
                            </button>
                        </form>
                    <?php endif; ?>
                    <?php if ($isModerator && $replyRemoved): ?>
                        &middot;
                        removed by <?= e($reply['removed_by_name'] ?? 'unknown') ?>
                    <?php endif; ?>
                    <?php /* Report link for other users. */ ?>
                    <?php if ($canReportReply): ?>
                        &middot;
                        <button type="button" class="btn btn-link btn-sm p-0 align-baseline text-muted"
                                data-bs-toggle="collapse" data-bs-target="#report-reply-<?= e($replyId) ?>"
                                aria-expanded="false" aria-controls="report-reply-<?= e($replyId) ?>">
                            Report
                        </button>
                    <?php endif; ?>
                </div>
                <?php /* Edit and Cancel toggle both elements with this class: the body hides, the form shows. */ ?>
                <div id="reply-body-<?= e($replyId) ?>" class="collapse show edit-reply-<?= e($replyId) ?>">
                    <?php if ($replyDeleted): ?>
                        <span class="text-muted"><?= $replyLabel ?></span>
                        <?php if ($isModerator): ?>
                            <div class="text-muted"><?= nl2br(e($reply['body'])) ?></div>
                        <?php endif; ?>
                    <?php else: ?>
                        <?= nl2br(e($reply['body'])) ?>
                    <?php endif; ?>
                </div>

                <?php /* Images of this reply. */ ?>
                <?php if ($images !== [] && (!$replyDeleted || $isModerator)): ?>
                    <div class="d-flex flex-wrap gap-2 mt-2">
                        <?php foreach ($images as $attachment): ?>
                            <?php $attachmentUrl = '/attachments/' . $attachment['id']; ?>
                            <a href="<?= e($attachmentUrl) ?>" target="_blank" rel="noopener">
                                <img src="<?= e($attachmentUrl) ?>"
                                     class="attachment-thumb"
                                     alt="Reply image"
                                     width="<?= e((string) $attachment['width']) ?>"
                                     height="<?= e((string) $attachment['height']) ?>"
                                     loading="lazy">
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php /* The like button is updated by public/js/app.js without a page reload (UC-09). */ ?>
                <?php if (!$replyDeleted): ?>
                    <div class="mt-2">
                        <?php if ($canLikeReply): ?>
                            <button type="button"
                                    class="btn btn-sm js-like <?= $likedReply ? 'btn-success' : 'btn-outline-secondary' ?>"
                                    data-reply-id="<?= e($replyId) ?>"
                                    data-liked="<?= $likedReply ? '1' : '0' ?>"
                                    aria-pressed="<?= $likedReply ? 'true' : 'false' ?>"
                                    aria-label="Like this reply">
                                <i class="bi <?= $likedReply ? 'bi-hand-thumbs-up-fill' : 'bi-hand-thumbs-up' ?>"></i>
                                <span class="js-like-count"><?= e($likeCount) ?></span>
                            </button>
                        <?php else: ?>
                            <span class="text-muted small" title="Likes">
                                <i class="bi bi-hand-thumbs-up"></i>
                                <?= e($likeCount) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php /* Inline reply edit form, shown in place of the body. */ ?>
                <?php if ($canEditReply): ?>
                    <form id="edit-reply-<?= e($replyId) ?>" action="/replies/<?= e($replyId) ?>/edit" method="POST"
                          class="collapse edit-reply-<?= e($replyId) ?>">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

                        <div class="mb-2">
                            <label for="edit-body-<?= e($replyId) ?>" class="visually-hidden">Edit reply</label>
                            <textarea id="edit-body-<?= e($replyId) ?>" name="body" rows="5" class="form-control"
                                      minlength="1" maxlength="10000" required><?= e($reply['body']) ?></textarea>
                        </div>

                        <button type="submit" class="btn c-btn-primary btn-sm">Save changes</button>
                        <button type="button" class="btn btn-link btn-sm"
                                data-bs-toggle="collapse" data-bs-target=".edit-reply-<?= e($replyId) ?>">
                            Cancel
                        </button>
                    </form>
                <?php endif; ?>

                <?php /* Report form for this reply. */ ?>
                <?php if ($canReportReply): ?>
                    <form id="report-reply-<?= e($replyId) ?>" action="/replies/<?= e($replyId) ?>/report"
                          method="POST" class="collapse mt-2">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

                        <div class="d-flex gap-2 align-items-center">
                            <label for="report-reason-<?= e($replyId) ?>" class="visually-hidden">Reason</label>
                            <select id="report-reason-<?= e($replyId) ?>" name="reason"
                                    class="form-select form-select-sm w-auto" required>
                                <option value="">Choose a reason</option>
                                <?php foreach (\App\Models\ReportModel::REASONS as $reason): ?>
                                    <option value="<?= e($reason) ?>"><?= e(ucfirst($reason)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-outline-danger btn-sm">Send report</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php /* Reply pagination, shown only when there is more than one page. */ ?>
<?php if ($pages > 1): ?>
    <nav>
        <ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $pages; $i++): ?>
                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
<?php endif; ?>
