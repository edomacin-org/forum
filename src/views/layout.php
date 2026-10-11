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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
</head>
<body>
    <header class="site-header">
        <a class="site-title" href="/">Forum</a>
        <nav>
            <?php if ($currentUser): ?>
                <a href="/account">Account: <?= e($currentUser['username']) ?></a>
            <?php else: ?>
                <a href="/login">Log in</a>
                <span>or</span>
                <a href="/register">Register</a>
            <?php endif; ?>
        </nav>
    </header>

    <main class="container">
        <!--<center>-->
            <?= $content ?>
        <!--</center>-->
    </main>

    <footer>
        <center>
            &copy; <?= date("Y") ?> Forum
        <center>
    </footer>

    <script src="/js/app.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
