<?php
/** @var ?string $errorMsg */
?>
<h1>Login into your account</h1>
<form class="auth-form" action="/login" method="POST">
    <label>Username: <input type="text" name="username" required></label>
    <label>Password: <input type="password" name="password" required></label>
    <?php if ($errorMsg != null) {
        echo '<p class="error">' . $errorMsg . '</p>';
    } ?>
    <button type="submit">Login</button>
</form>
