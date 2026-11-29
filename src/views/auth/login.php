<?php
/**
 * Login form (AuthController::showLogin). $errorMsg is shown above the form.
 */
/** @var ?string $errorMsg */
?>

<?php /* Page heading. */ ?>
<h1 class="mb-3 h-4">Login into your account</h1>

<?php /* Login form: username and password, sent with POST to AuthController::login. */ ?>
<form action="/login" method="POST" class="" style="max-width: 300px;">
    <div class="mb-3">
        <label for="username" class="form-label">Username</label>
        <input type="text" id="username" name="username" class="form-control form-control-sm" required>
    </div>

    <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <input type="password" id="password" name="password" class="form-control form-control-sm" required>
    </div>

    <?php /* Error from the last attempt, e.g. wrong credentials or a blocked account. */ ?>
    <?php if ($errorMsg != null): ?>
        <p class="text-danger">
            <?= e($errorMsg) ?>
        </p>
    <?php endif; ?>

    <button type="submit" class="btn c-btn-primary w-100">Login</button>
</form>
