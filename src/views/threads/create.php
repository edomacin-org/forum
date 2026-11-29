<?php
/**
 * New thread form (ThreadController::create) with title, body, and up to 3 images.
 */
/** @var array $board */
/** @var ?array $errors */
/** @var ?string $old_title */
/** @var ?string $old_body */
$errors ??= [];
?>
<?php /* Page heading with the board name. */ ?>
<h1 class="mb-3 h-4">New thread in <?= e($board['name']) ?></h1>

<?php /* New thread form. multipart/form-data is needed for the image upload. */ ?>
<form action="/b/<?= e($board['slug']) ?>/new" method="POST" enctype="multipart/form-data">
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
        <?php /* Body (opening post): 10 to 10000 characters. */ ?>
        <label for="body" class="form-label">Body</label>
        <textarea id="body" name="body" rows="10"
                  class="form-control <?= isset($errors['body']) ? 'is-invalid' : '' ?>"
                  minlength="10" maxlength="10000" required><?= e($old_body ?? '') ?></textarea>
        <?php if (isset($errors['body'])): ?>
            <div class="invalid-feedback"><?= e($errors['body']) ?></div>
        <?php endif; ?>
    </div>

    <div class="mb-3">
        <?php /* Optional images: up to 3, checked again on the server (UC-18). */ ?>
        <label for="images" class="form-label">Images (optional)</label>
        <input type="file" id="images" name="images[]"
               class="form-control <?= isset($errors['images']) ? 'is-invalid' : '' ?>"
               accept="image/jpeg,image/png,image/webp" multiple>
        <div class="form-text">Up to 3 images, 5 MB each. JPEG, PNG, or WebP.</div>
        <?php if (isset($errors['images'])): ?>
            <div class="invalid-feedback"><?= e($errors['images']) ?></div>
        <?php endif; ?>
    </div>

    <?php /* Form actions: create, or cancel back to the board. */ ?>
    <button type="submit" class="btn c-btn-primary">Create thread</button>
    <a href="/b/<?= e($board['slug']) ?>" class="btn btn-link">Cancel</a>
</form>
