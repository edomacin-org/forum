<?php
/**
 * Registration form (AuthController::showRegister). Each field shows its own error.
 */
/** @var array<string, string> $errors field => message; 'form' is for the whole form */
/** @var ?string $old_username */
/** @var ?string $old_email */
$errors ??= [];
?>

<?php /* Page heading. */ ?>
<h1 class="mb-3">Register so you can access all the features</h1>

<?php /* Registration form. Each field shows its own error, and the entered username and email are kept (UC-03). */ ?>
<form action="/register" method="POST" style="max-width: 300px;">
    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

    <?php /* Error that is not about one field, e.g. an expired form. */ ?>
    <?php if (isset($errors['form'])): ?>
        <div class="alert alert-danger py-2" role="alert">
            <?= e($errors['form']) ?>
        </div>
    <?php endif; ?>

    <?php /* Username: 3 to 20 letters, digits, or underscores, must be unique. */ ?>
    <div class="mb-3">
        <label for="username" class="form-label">Username</label>
        <input type="text" id="username" name="username"
               class="form-control form-control-sm <?= isset($errors['username']) ? 'is-invalid' : '' ?>"
               value="<?= e($old_username ?? '') ?>" minlength="3" maxlength="20"
               pattern="[A-Za-z0-9_]{3,20}" autocomplete="username" required>
        <?php if (isset($errors['username'])): ?>
            <div class="invalid-feedback"><?= e($errors['username']) ?></div>
        <?php endif; ?>
    </div>

    <?php /* Email: must be valid and not used by another account. */ ?>
    <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input type="email" id="email" name="email"
               class="form-control form-control-sm <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
               value="<?= e($old_email ?? '') ?>" autocomplete="email" required>
        <?php if (isset($errors['email'])): ?>
            <div class="invalid-feedback"><?= e($errors['email']) ?></div>
        <?php endif; ?>
    </div>

    <?php /* Password: at least 8 characters, stored only as a hash. Never sent back to the form. */ ?>
    <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <input type="password" id="password" name="password"
               class="form-control form-control-sm <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
               minlength="8" autocomplete="new-password" required>
        <?php if (isset($errors['password'])): ?>
            <div class="invalid-feedback"><?= e($errors['password']) ?></div>
        <?php endif; ?>
    </div>

    <button type="submit" class="btn c-btn-primary w-100">Register</button>
</form>
