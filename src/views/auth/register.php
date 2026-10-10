<?php
/** @var ?string $usernameErrorMsg */
/** @var ?string $emailErrorMsg */
/** @var ?string $passwordErrorMsg */
?>
<h1>Register so you can access all the features</h1>
<form class="auth-form" action="/register" method="POST">
    <label>Username: <input type="text" name="username"></label>
    <?php if ($usernameErrorMsg != null) {
        echo '<p class="error">' . $usernameErrorMsg . '</p>';
    } ?>
    <label>Email: <input type="email" name="email"></label>
    <?php if ($emailErrorMsg != null) {
        echo '<p class="error">' . $emailErrorMsg . '</p>';
    } ?>
    <label>Password: <input type="password" name="password"></label>
    <?php if ($passwordErrorMsg != null) {
        echo '<p class="error">' . $passwordErrorMsg . '</p>';
    } ?>
    <button type="submit">Register</button>
</form>
