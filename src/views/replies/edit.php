<?php
/**
 * Stand-alone reply edit form (ReplyController::edit). Fallback for the inline edit.
 */
/** @var array $reply */
/** @var ?array $errors */
/** @var ?string $old_body */
$errors ??= [];
?>
<?php /* Page heading. */ ?>
<h1 class="mb-3 h-4">Edit reply</h1>

<?php /* Edit form: the reply text with its validation error. Cancel goes back to the reply on the thread page. */ ?>
<form action="/replies/<?= e((string) $reply['id']) ?>/edit" method="POST">
    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

    <div class="mb-3">
        <label for="body" class="form-label">Body</label>
        <textarea id="body" name="body" rows="10"
                  class="form-control <?= isset($errors['body']) ? 'is-invalid' : '' ?>"
                  minlength="1" maxlength="10000" required><?= e($old_body ?? '') ?></textarea>
        <?php if (isset($errors['body'])): ?>
            <div class="invalid-feedback"><?= e($errors['body']) ?></div>
        <?php endif; ?>
    </div>

    <?php /* Form actions. */ ?>
    <button type="submit" class="btn c-btn-primary">Save changes</button>
    <a href="/threads/<?= e((string) $reply['thread_id']) ?>#reply-<?= e((string) $reply['id']) ?>" class="btn btn-link">Cancel</a>
</form>
