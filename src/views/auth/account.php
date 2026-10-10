<?php
/** @var array $user */
/** @var string $joined_at */
?>

<h1>Account</h1>
<p>Username: <?= $user['username'] ?></p>
<p>Email: <?= $user['email'] ?></p>
<p>Role: <?= $user['role'] ?></p>
<p>Joined: <?= $joined_at ?></p>
<a href="/logout">Log out</a>
