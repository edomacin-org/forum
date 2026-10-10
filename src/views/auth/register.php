<?php
/** @var ?string $usernameErrorMsg */
/** @var ?string $emailErrorMsg */
?>

<form action="/register" method="POST">
    <label>Username: <input type="text" name="username"></label>
    <?php if ($errorMsg != null) {
        echo '<p class="error">' . $errorMsg . '</p>'
    } ?>
    <label>Email: <input type="email" name="email"></label>
    <?php if ($errorMsg != null) {
        echo '<p class="error">' . $errorMsg . '</p>'
    } ?>
    <label>Password: <input type="password" name="password"></label>
    <button type="submit">Register</button>
</form>
