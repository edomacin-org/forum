<?php
/** @var ?string $usernameErrorMsg */
/** @var ?string $emailErrorMsg */
/** @var ?string $passwordErrorMsg */
?>

<h1 class="mb-3">Register so you can access all the features</h1>

<form action="/register" method="POST" style="max-width: 300px;">

    <div class="mb-3">
        <label for="username" class="form-label">Username</label>
        <input type="text" id="username" name="username" class="form-control form-control-sm" required>
        <?php if ($usernameErrorMsg != null): ?>
            <p class="text-danger mt-1 mb-0">
                <?= e($usernameErrorMsg) ?>
            </p>
        <?php endif; ?>
    </div>

    <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input type="email" id="email" name="email" class="form-control form-control-sm" required>
        <?php if ($emailErrorMsg != null): ?>
            <p class="text-danger mt-1 mb-0">
                <?= e($emailErrorMsg) ?>
            </p>
        <?php endif; ?>
    </div>

    <div class="mb-3">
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
