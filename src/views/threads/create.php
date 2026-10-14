<?php
/** @var array $board */
/** @var ?array $errors */
/** @var ?string $old_title */
/** @var ?string $old_body */
$errors ??= [];
?>
<h1 class="mb-3 h-4">New thread in <?= e($board['name']) ?></h1>

<form action="/b/<?= e($board['slug']) ?>/new" method="POST">
    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

    <div class="mb-3">
        <label for="title" class="form-label">Title</label>
        <input type="text" id="title" name="title"
               class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>"
               value="<?= e($old_title ?? '') ?>" minlength="5" maxlength="150" required>
        <?php if (isset($errors['title'])): ?>
            <div class="invalid-feedback"><?= e($errors['title']) ?></div>
        <?php endif; ?>
    </div>

    <div class="mb-3">
        <label for="body" class="form-label">Body</label>
        <textarea id="body" name="body" rows="10"
                  class="form-control <?= isset($errors['body']) ? 'is-invalid' : '' ?>"
                  minlength="10" maxlength="10000" required><?= e($old_body ?? '') ?></textarea>
        <?php if (isset($errors['body'])): ?>
            <div class="invalid-feedback"><?= e($errors['body']) ?></div>
        <?php endif; ?>
    </div>

    <button type="submit" class="btn c-btn-primary">Create thread</button>
    <a href="/b/<?= e($board['slug']) ?>" class="btn btn-link">Cancel</a>
</form>
