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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
    <div class="d-flex flex-column vh-100">
        <header class="flex-shrink-0 d-flex align-items-center justify-content-between
                       m-0 mt-lg-5 mx-lg-5 px-3 py-2
                       c-bg-primary text-white">

            <a href="/" class="d-flex align-items-center gap-2 fs-4 fw-bold
                               text-uppercase text-decoration-none c-text-primary">
                <i class="bi bi-chat-square-text"></i>
                Forum
            </a>

            <nav class="d-flex align-items-center gap-3">
                <?php if ($currentUser): ?>
                    <?php if ($currentUser['role'] === 'admin'): ?>
                        <a href="/admin"
                           class="text-decoration-none c-text-primary">
                            <i class="bi bi-gear me-1"></i>
                            Admin
                        </a>

                        <a href="/admin/statistics"
                           class="text-decoration-none c-text-primary">
                            <i class="bi bi-bar-chart me-1"></i>
                            Statistics
                        </a>
                    <?php endif; ?>

                    <?php if (in_array($currentUser['role'], ['moderator', 'admin'], true)): ?>
                        <a href="/moderation/reports"
                           class="text-decoration-none c-text-primary">
                            <i class="bi bi-flag me-1"></i>
                            Moderation
                        </a>
                    <?php endif; ?>

                    <a href="/account"
                       class="text-decoration-none c-text-primary">
                        <i class="bi bi-person-circle me-1"></i>
                        <?= e($currentUser['username']) ?>
                    </a>
                <?php else: ?>
                    <a href="/login"
                       class="text-decoration-none c-text-primary">
                        <i class="bi bi-box-arrow-in-right me-1"></i>
                        Log in
                    </a>

                    <a href="/register"
                       class="btn btn-sm btn-outline-light">
                        <i class="bi bi-person-plus me-1"></i>
                        Register
                    </a>
                <?php endif; ?>
            </nav>

        </header>

        <main class="p-4 border-start border-end border-3 flex-grow-1 mx-0 mx-lg-5 overflow-y-auto">
            <?= $content ?>
        </main>

        <footer class="flex-shrink-0 text-center c-bg-primary c-text-primary p-1 m-0 mb-lg-5 mx-lg-5">
            &copy; <?= date("Y") ?> Forum
        </footer>
    </div>

    <script src="/js/app.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
