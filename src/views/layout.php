<?php
/** @var string $title */
/** @var string $content */
/** @var array|null $currentUser */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e($_SESSION['csrf_token']) ?>">
    <title><?= e($title) ?> | Forum</title>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
    <header class="site-header">
        <a class="site-title" href="/">Forum</a>
        <nav>
            <?php if ($currentUser): ?>
                <span>Logged in as <?= e($currentUser['username']) ?></span>
                <a href="/logout">Log out</a>
            <?php else: ?>
                <a href="/login">Log in</a>
                <a href="/register">Register</a>
            <?php endif; ?>
        </nav>
    </header>

    <main class="container">
        <?= $content ?>
    </main>

    <script src="/js/app.js"></script>
</body>
</html>
