<?php
/**
 * Stand-alone thread edit form (ThreadController::edit). Fallback for the inline edit.
 */
/** @var array $thread */
/** @var ?array $errors */
/** @var ?string $old_title */
/** @var ?string $old_body */
$errors ??= [];
?>
<?php /* Page heading. */ ?>
<h1 class="mb-3 h-4">Edit thread</h1>

<?php /* Edit form for the opening post. On errors the entered values are kept. */ ?>
<form action="/threads/<?= e((string) $thread['id']) ?>/edit" method="POST">
    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

    <div class="mb-3">
        <?php /* Title: 5 to 150 characters. */ ?>
        <label for="title" class="form-label">Title</label>
        <input type="text" id="title" name="title"
               class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>"
               value="<?= e($old_title ?? '') ?>" minlength="5" maxlength="150" required>
        <?php if (isset($errors['title'])): ?>
            <div class="invalid-feedback"><?= e($errors['title']) ?></div>
        <?php endif; ?>
    </div>

    <div class="mb-3">
        <?php /* Body: 10 to 10000 characters. */ ?>
        <label for="body" class="form-label">Body</label>
        <textarea id="body" name="body" rows="10"
                  class="form-control <?= isset($errors['body']) ? 'is-invalid' : '' ?>"
                  minlength="10" maxlength="10000" required><?= e($old_body ?? '') ?></textarea>
        <?php if (isset($errors['body'])): ?>
            <div class="invalid-feedback"><?= e($errors['body']) ?></div>
        <?php endif; ?>
    </div>

    <?php /* Form actions: save, or cancel back to the thread. */ ?>
    <button type="submit" class="btn c-btn-primary">Save changes</button>
    <a href="/threads/<?= e((string) $thread['id']) ?>" class="btn btn-link">Cancel</a>
</form>
