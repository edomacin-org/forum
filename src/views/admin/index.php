<?php
/**
 * Admin page (AdminController::index): user list with role and block
 * controls, and board list with create, edit, and lock forms. Both lists are
 * paginated separately (upage, bpage).
 */
/** @var array $users */
/** @var int $userPage */
/** @var int $userPages */
/** @var array $boards */
/** @var int $boardPage */
/** @var int $boardPages */
/** @var array $errors */
/** @var array $old */
/** @var ?int $openBoardId */
/** @var ?array $alert */
/** @var int $nextPosition */
/** @var ?array $currentUser */
$errors ??= [];
$old ??= [];
$alert ??= null;

$createErrors = $errors['create'] ?? [];
$createOld = $old['create'] ?? [];
$createName = (string) ($createOld['name'] ?? '');
$createSlug = (string) ($createOld['slug'] ?? '');
$createDescription = (string) ($createOld['description'] ?? '');
$createPosition = (string) ($createOld['position'] ?? $nextPosition);

$userPageLink = fn (int $page): string => '?upage=' . $page . '&bpage=' . $boardPage . '#users';
$boardPageLink = fn (int $page): string => '?upage=' . $userPage . '&bpage=' . $page . '#boards';
?>
<?php /* Page heading. */ ?>
<h1 class="mb-3">Admin</h1>

<?php /* Result message of the last admin action (from ?status=...). */ ?>
<?php if ($alert !== null): ?>
    <div class="alert <?= e($alert[0]) ?> alert-dismissible fade show" role="alert">
        <?= e($alert[1]) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php /* Users section: every user with role, status, and admin actions (UC-15, UC-16). */ ?>
<section id="users" class="mb-5">
    <h2 class="h4 mb-3">Users</h2>

    <?php /* Empty state, or the paginated user table. */ ?>
    <?php if ($users === []): ?>
        <p class="text-muted">There are no users yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <?php
                    $isSelf = $currentUser !== null && (int) $currentUser['id'] === (int) $user['id'];
                    $isBanned = (bool) $user['is_banned'];
                    ?>
                    <?php /* One user row: username (with a "You" badge for the current admin) and email. */ ?>
                    <tr>
                        <td>
                            <?= e($user['username']) ?>
                            <?php if ($isSelf): ?>
                                <span class="badge text-bg-secondary">You</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-break"><?= e($user['email']) ?></td>
                        <td>
                            <?php /* Role: a select with Save for other users; your own role is fixed, so you cannot remove your admin role. */ ?>
                            <?php if ($isSelf): ?>
                                <span class="badge text-bg-primary">admin</span>
                            <?php else: ?>
                                <form action="/admin/users/<?= e((string) $user['id']) ?>/role" method="POST"
                                      class="d-flex gap-1">
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="upage" value="<?= e((string) $userPage) ?>">
                                    <input type="hidden" name="bpage" value="<?= e((string) $boardPage) ?>">

                                    <label for="role-<?= e((string) $user['id']) ?>" class="visually-hidden">Role</label>
                                    <select id="role-<?= e((string) $user['id']) ?>" name="role"
                                            class="form-select form-select-sm w-auto">
                                        <?php foreach (['user', 'moderator', 'admin'] as $role): ?>
                                            <option value="<?= e($role) ?>" <?= $user['role'] === $role ? 'selected' : '' ?>>
                                                <?= e($role) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>

                                    <button type="submit" class="btn c-btn-primary btn-sm">Save</button>
                                </form>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php /* Status badge: Blocked or Active. */ ?>
                            <?php if ($isBanned): ?>
                                <span class="badge text-bg-danger">Blocked</span>
                            <?php else: ?>
                                <span class="badge text-bg-success">Active</span>
                            <?php endif; ?>
                        </td>
                        <?php /* Block or Unblock button. Your own account cannot be blocked. */ ?>
                        <td class="text-end">
                            <?php if ($isSelf): ?>
                                <span class="text-muted small">Current account</span>
                            <?php elseif ($isBanned): ?>
                                <form action="/admin/users/<?= e((string) $user['id']) ?>/unblock" method="POST"
                                      class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="upage" value="<?= e((string) $userPage) ?>">
                                    <input type="hidden" name="bpage" value="<?= e((string) $boardPage) ?>">
                                    <button type="submit" class="btn btn-outline-success btn-sm">Unblock</button>
                                </form>
                            <?php else: ?>
                                <form action="/admin/users/<?= e((string) $user['id']) ?>/block" method="POST"
                                      class="d-inline"
                                      onsubmit="return confirm('Block this user? Their posts will stay visible.');">
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="upage" value="<?= e((string) $userPage) ?>">
                                    <input type="hidden" name="bpage" value="<?= e((string) $boardPage) ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Block</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php /* User pagination. The board page (bpage) is kept in every link. */ ?>
        <?php if ($userPages > 1): ?>
            <nav>
                <ul class="pagination justify-content-center">
                    <?php for ($page = 1; $page <= $userPages; $page++): ?>
                        <li class="page-item <?= $page === $userPage ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e($userPageLink($page)) ?>"><?= $page ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php /* Boards section: create form and the board table (UC-17). */ ?>
<section id="boards" class="mb-5">
    <h2 class="h4 mb-3">Boards</h2>

    <?php /* New board form. On errors the entered values are kept. Position defaults to after the last board. */ ?>
    <div class="card mb-3">
        <div class="card-body">
            <h3 class="h6">New board</h3>

            <form action="/admin/boards" method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="upage" value="<?= e((string) $userPage) ?>">
                <input type="hidden" name="bpage" value="<?= e((string) $boardPage) ?>">

                <div class="row g-2">
                    <div class="col-12 col-md-4">
                        <label for="board-name" class="form-label">Name</label>
                        <input type="text" id="board-name" name="name"
                               class="form-control <?= isset($createErrors['name']) ? 'is-invalid' : '' ?>"
                               value="<?= e($createName) ?>" maxlength="100" required>
                        <?php if (isset($createErrors['name'])): ?>
                            <div class="invalid-feedback"><?= e($createErrors['name']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-12 col-md-3">
                        <label for="board-slug" class="form-label">Slug</label>
                        <input type="text" id="board-slug" name="slug"
                               class="form-control <?= isset($createErrors['slug']) ? 'is-invalid' : '' ?>"
                               value="<?= e($createSlug) ?>" maxlength="100" required>
                        <?php if (isset($createErrors['slug'])): ?>
                            <div class="invalid-feedback"><?= e($createErrors['slug']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-12 col-md-2">
                        <label for="board-position" class="form-label">Position</label>
                        <input type="number" id="board-position" name="position"
                               class="form-control <?= isset($createErrors['position']) ? 'is-invalid' : '' ?>"
                               value="<?= e($createPosition) ?>" min="0" required>
                        <?php if (isset($createErrors['position'])): ?>
                            <div class="invalid-feedback"><?= e($createErrors['position']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-12 col-md-3">
                        <label for="board-description" class="form-label">Description</label>
                        <input type="text" id="board-description" name="description"
                               class="form-control <?= isset($createErrors['description']) ? 'is-invalid' : '' ?>"
                               value="<?= e($createDescription) ?>" maxlength="1000">
                        <?php if (isset($createErrors['description'])): ?>
                            <div class="invalid-feedback"><?= e($createErrors['description']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <button type="submit" class="btn c-btn-primary btn-sm mt-3">Create board</button>
            </form>
        </div>
    </div>

    <?php /* Empty state, or the paginated board table. */ ?>
    <?php if ($boards === []): ?>
        <p class="text-muted">There are no boards yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Position</th>
                        <th>Name</th>
                        <th>Slug</th>
                        <th>Description</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($boards as $board): ?>
                    <?php
                    $boardId = (string) $board['id'];
                    $editErrors = $errors['board_' . $board['id']] ?? [];
                    $editOld = $old['board_' . $board['id']] ?? [];
                    $editName = (string) ($editOld['name'] ?? $board['name']);
                    $editSlug = (string) ($editOld['slug'] ?? $board['slug']);
                    $editDescription = (string) ($editOld['description'] ?? $board['description']);
                    $editPosition = (string) ($editOld['position'] ?? $board['position']);
                    $isOpen = $openBoardId !== null && (int) $openBoardId === (int) $board['id'];
                    $lockAction = $board['is_locked'] ? 'unlock' : 'lock';
                    ?>
                    <tr>
                        <?php /* Board data: position, name, slug, description, and Locked/Open status. */ ?>
                        <td><?= e((string) $board['position']) ?></td>
                        <td><?= e($board['name']) ?></td>
                        <td><code><?= e($board['slug']) ?></code></td>
                        <td class="text-break"><?= e((string) $board['description']) ?></td>
                        <td>
                            <?php if ($board['is_locked']): ?>
                                <span class="badge text-bg-secondary">Locked</span>
                            <?php else: ?>
                                <span class="badge text-bg-success">Open</span>
                            <?php endif; ?>
                        </td>
                        <?php /* Actions: Edit opens the edit row below; Lock/Unlock toggles new posts on the board. */ ?>
                        <td class="text-end">
                            <button type="button" class="btn btn-outline-secondary btn-sm"
                                    data-bs-toggle="collapse" data-bs-target="#board-edit-<?= e($boardId) ?>"
                                    aria-expanded="<?= $isOpen ? 'true' : 'false' ?>"
                                    aria-controls="board-edit-<?= e($boardId) ?>">
                                Edit
                            </button>

                            <form action="/admin/boards/<?= e($boardId) ?>/<?= e($lockAction) ?>" method="POST"
                                  class="d-inline">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="upage" value="<?= e((string) $userPage) ?>">
                                <input type="hidden" name="bpage" value="<?= e((string) $boardPage) ?>">
                                <button type="submit"
                                        class="btn btn-outline-<?= $board['is_locked'] ? 'success' : 'danger' ?> btn-sm">
                                    <?= ucfirst($lockAction) ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php /* Hidden edit row for this board. It stays open when the last save had errors. */ ?>
                    <tr class="collapse <?= $isOpen ? 'show' : '' ?>" id="board-edit-<?= e($boardId) ?>">
                        <td colspan="6">
                            <form action="/admin/boards/<?= e($boardId) ?>/update" method="POST"
                                  class="bg-light border rounded p-3">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="upage" value="<?= e((string) $userPage) ?>">
                                <input type="hidden" name="bpage" value="<?= e((string) $boardPage) ?>">

                                <div class="row g-2">
                                    <div class="col-12 col-md-4">
                                        <label for="edit-name-<?= e($boardId) ?>" class="form-label">Name</label>
                                        <input type="text" id="edit-name-<?= e($boardId) ?>" name="name"
                                               class="form-control <?= isset($editErrors['name']) ? 'is-invalid' : '' ?>"
                                               value="<?= e($editName) ?>" maxlength="100" required>
                                        <?php if (isset($editErrors['name'])): ?>
                                            <div class="invalid-feedback"><?= e($editErrors['name']) ?></div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="col-12 col-md-3">
                                        <label for="edit-slug-<?= e($boardId) ?>" class="form-label">Slug</label>
                                        <input type="text" id="edit-slug-<?= e($boardId) ?>" name="slug"
                                               class="form-control <?= isset($editErrors['slug']) ? 'is-invalid' : '' ?>"
                                               value="<?= e($editSlug) ?>" maxlength="100" required>
                                        <?php if (isset($editErrors['slug'])): ?>
                                            <div class="invalid-feedback"><?= e($editErrors['slug']) ?></div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="col-12 col-md-2">
                                        <label for="edit-position-<?= e($boardId) ?>" class="form-label">Position</label>
                                        <input type="number" id="edit-position-<?= e($boardId) ?>" name="position"
                                               class="form-control <?= isset($editErrors['position']) ? 'is-invalid' : '' ?>"
                                               value="<?= e($editPosition) ?>" min="0" required>
                                        <?php if (isset($editErrors['position'])): ?>
                                            <div class="invalid-feedback"><?= e($editErrors['position']) ?></div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="col-12 col-md-3">
                                        <label for="edit-description-<?= e($boardId) ?>" class="form-label">Description</label>
                                        <input type="text" id="edit-description-<?= e($boardId) ?>" name="description"
                                               class="form-control <?= isset($editErrors['description']) ? 'is-invalid' : '' ?>"
                                               value="<?= e($editDescription) ?>" maxlength="1000">
                                        <?php if (isset($editErrors['description'])): ?>
                                            <div class="invalid-feedback"><?= e($editErrors['description']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <button type="submit" class="btn c-btn-primary btn-sm mt-3">Save changes</button>
                                <button type="button" class="btn btn-link btn-sm"
                                        data-bs-toggle="collapse" data-bs-target="#board-edit-<?= e($boardId) ?>">
                                    Cancel
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php /* Board pagination. The user page (upage) is kept in every link. */ ?>
        <?php if ($boardPages > 1): ?>
            <nav>
                <ul class="pagination justify-content-center">
                    <?php for ($page = 1; $page <= $boardPages; $page++): ?>
                        <li class="page-item <?= $page === $boardPage ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e($boardPageLink($page)) ?>"><?= $page ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
