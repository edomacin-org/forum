<?php
/**
 * Registration form (AuthController::showRegister). Each field shows its own error.
 */
/** @var ?string $usernameErrorMsg */
/** @var ?string $emailErrorMsg */
/** @var ?string $passwordErrorMsg */
?>

<?php /* Page heading. */ ?>
<h1 class="mb-3">Register so you can access all the features</h1>

<?php /* Registration form. Each field shows its own error message under the input. */ ?>
<form action="/register" method="POST" style="max-width: 300px;">

    <div class="mb-3">
        <?php /* Username: 3 to 20 letters, digits, or underscores, must be unique. */ ?>
        <label for="username" class="form-label">Username</label>
        <input type="text" id="username" name="username" class="form-control form-control-sm" required>
        <?php if ($usernameErrorMsg != null): ?>
            <p class="text-danger mt-1 mb-0">
                <?= e($usernameErrorMsg) ?>
            </p>
        <?php endif; ?>
    </div>

    <div class="mb-3">
        <?php /* Email: must be valid and not used by another account. */ ?>
        <label for="email" class="form-label">Email</label>
        <input type="email" id="email" name="email" class="form-control form-control-sm" required>
        <?php if ($emailErrorMsg != null): ?>
            <p class="text-danger mt-1 mb-0">
                <?= e($emailErrorMsg) ?>
            </p>
        <?php endif; ?>
    </div>

    <div class="mb-3">
        <?php /* Password: at least 8 characters, stored only as a hash. */ ?>
        <label for="password" class="form-label">Password</label>
        <input type="password" id="password" name="password" class="form-control form-control-sm" required>
        <?php if ($passwordErrorMsg != null): ?>
            <p class="text-danger mt-1 mb-0">
                <?= e($passwordErrorMsg) ?>
            </p>
        <?php endif; ?>
    </div>

    <button type="submit" class="btn c-btn-primary w-100">Register</button>

</form>
