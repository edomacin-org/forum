<?php
/**
 * Page frame shared by every page: head, navigation, main content, and footer.
 *
 * Prints the view's HTML from $content. The CSRF meta tag is read by
 * public/js/app.js for fetch requests. Admin and Moderation links are shown
 * only to the roles that can use them.
 */
/** @var string $title */
/** @var string $content */
/** @var array|null $currentUser */
?>
<!DOCTYPE html>
<html lang="en">
<?php /* Head: charset, mobile viewport, CSRF token for fetch, page title, Bootstrap and icons, own styles. */ ?>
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
    <?php /* Full-height column: header and footer stay fixed, only the main area scrolls. */ ?>
    <div class="d-flex flex-column vh-100">
        <header class="flex-shrink-0 d-flex align-items-center justify-content-between
                       m-0 mt-lg-5 mx-lg-5 px-3 py-2
                       c-bg-primary text-white">

            <?php /* Logo: link to the home page. */ ?>
            <a href="/" class="d-flex align-items-center gap-2 fs-4 fw-bold
                               text-uppercase text-decoration-none c-text-primary">
                <i class="bi bi-chat-square-text"></i>
                Forum
            </a>

            <?php /* Navigation. Links depend on who is logged in: admin, moderator, user, or guest. */ ?>
            <nav class="d-flex align-items-center gap-3">
                <?php if ($currentUser): ?>
                    <?php /* Admin only: admin page and statistics. */ ?>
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

                    <?php /* Moderators and admins: the moderation queue. */ ?>
                    <?php if (in_array($currentUser['role'], ['moderator', 'admin'], true)): ?>
                        <a href="/moderation/reports"
                           class="text-decoration-none c-text-primary">
                            <i class="bi bi-flag me-1"></i>
                            Moderation
                        </a>
                    <?php endif; ?>

                    <?php /* Every logged-in user: link to the account page with the username. */ ?>
                    <a href="/account"
                       class="text-decoration-none c-text-primary">
                        <i class="bi bi-person-circle me-1"></i>
                        <?= e($currentUser['username']) ?>
                    </a>
                <?php else: ?>
                    <?php /* Guests: log in and register. */ ?>
                    <a href="<?= e(login_url()) ?>"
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

        <?php /* Main content: the HTML of the current view. */ ?>
        <main class="p-4 border-start border-end border-3 flex-grow-1 mx-0 mx-lg-5 overflow-y-auto">
            <?= $content ?>
        </main>

        <?php /* Footer with the current year. */ ?>
        <footer class="flex-shrink-0 text-center c-bg-primary c-text-primary p-1 m-0 mb-lg-5 mx-lg-5">
            &copy; <?= date("Y") ?> Forum
        </footer>
    </div>

    <?php /* Scripts at the end of body, so the page is shown before they load. app.js handles likes. */ ?>
    <script src="/js/app.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
