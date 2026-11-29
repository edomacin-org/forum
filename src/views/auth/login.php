<?php
/**
 * Login form (AuthController::showLogin). $errorMsg is shown above the form.
 */
/** @var ?string $errorMsg */
/** @var ?string $old_login */
/** @var ?string $next */
?>

<?php /* Page heading. */ ?>
<h1 class="mb-3 h-4">Login into your account</h1>

<?php /* Login form: username or email and password, sent with POST to AuthController::login. */ ?>
<form action="/login" method="POST" style="max-width: 300px;">
    <?php /* CSRF token, and the page to return to after a successful login. */ ?>
    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
    <input type="hidden" name="next" value="<?= e($next ?? '/') ?>">

    <?php /* Error from the last attempt: wrong credentials, too many attempts, or a blocked account. */ ?>
    <?php if ($errorMsg !== null): ?>
        <div class="alert alert-danger py-2" role="alert">
            <?= e($errorMsg) ?>
        </div>
    <?php endif; ?>

    <?php /* Username or email (FR-AUTH-04). The entered value is kept after an error. */ ?>
    <div class="mb-3">
        <label for="login" class="form-label">Username or email</label>
        <input type="text" id="login" name="login" class="form-control form-control-sm"
               value="<?= e($old_login ?? '') ?>" autocomplete="username" required>
    </div>

    <?php /* Password. Never sent back to the form. */ ?>
    <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <input type="password" id="password" name="password" class="form-control form-control-sm"
               autocomplete="current-password" required>
    </div>

    <button type="submit" class="btn c-btn-primary w-100">Login</button>
</form>
