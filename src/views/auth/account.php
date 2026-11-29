<?php
/**
 * Account page (AuthController::showAccount): the logged-in user's details.
 */
/** @var array $user */
/** @var string $joined_at */
?>

<?php /* Page heading. */ ?>
<div class="mb-4">
    <h1><i class="bi bi-person-circle"></i> Account</h1>
    <p class="text-secondary">Your account information</p>
</div>

<?php /* Account details: username, email, role, and the date the account was created. */ ?>
<div class="border rounded p-3 mb-3" style="max-width: 500px;">

    <p>
        <i class="bi bi-person text-primary me-2"></i>
        <strong>Username:</strong>
        <?= e($user['username']) ?>
    </p>

    <p>
        <i class="bi bi-envelope text-primary me-2"></i>
        <strong>Email:</strong>
        <?= e($user['email']) ?>
    </p>

    <p>
        <i class="bi bi-shield-lock text-primary me-2"></i>
        <strong>Role:</strong>
        <span class="badge bg-secondary">
            <?= e($user['role']) ?>
        </span>
    </p>

    <p class="mb-0">
        <i class="bi bi-calendar3 text-primary me-2"></i>
        <strong>Joined:</strong>
        <?= e($joined_at) ?>
    </p>

</div>

<?php /* Log out button. It ends the session and returns to the home page. */ ?>
<a href="/logout" class="btn btn-outline-danger">
    <i class="bi bi-box-arrow-right me-1"></i>
    Log out
</a>
