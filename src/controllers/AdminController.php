<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\BoardModel;
use App\Models\StatisticsModel;
use App\Models\UserModel;

/**
 * Admin area: users, boards, and statistics (UC-15, UC-16, UC-17).
 *
 * All actions are for admins only. After a change, the admin is sent back to
 * /admin with ?status=... for the message, and upage/bpage keep the current
 * page of the user and board lists.
 */
final class AdminController extends Controller
{
    private const USERS_PER_PAGE = 10;
    private const BOARDS_PER_PAGE = 10;

    private const ROLES = ['user', 'moderator', 'admin'];

    /** @var array<string, array{0: string, 1: string}> */
    private const STATUS_MESSAGES = [
        'role-updated'   => ['alert-success', 'User role updated.'],
        'user-blocked'   => ['alert-success', 'User blocked.'],
        'user-unblocked' => ['alert-success', 'User unblocked.'],
        'board-created'  => ['alert-success', 'Board created.'],
        'board-updated'  => ['alert-success', 'Board updated.'],
        'board-locked'   => ['alert-success', 'Board locked.'],
        'board-unlocked' => ['alert-success', 'Board unlocked.'],
        'invalid-role'   => ['alert-danger', 'Invalid role.'],
        'self-role'      => ['alert-danger', 'You cannot remove your own admin role.'],
        'self-block'     => ['alert-danger', 'You cannot block your own account.'],
        'last-admin'     => ['alert-danger', 'The forum must keep at least one admin.'],
        'not-found'      => ['alert-danger', 'The requested item was not found.'],
    ];

    /** Admin page with the user list and the board list, each paginated. */
    public function index(): void
    {
        $this->requireRole('admin');

        $this->renderAdmin($this->pageParam('upage'), $this->pageParam('bpage'));
    }

    /** Statistics page with totals, recent activity, and top boards, threads, and users. */
    public function statistics(): void
    {
        $this->requireRole('admin');

        $model = new StatisticsModel();

        $this->render('admin/statistics', [
            'title'           => 'Statistics',
            'totals'          => $model->totals(),
            'activity'        => $model->activityByDay(14),
            'topBoards'       => $model->topBoards(6),
            'topThreads'      => $model->topThreadsByReplies(5),
            'topLikedThreads' => $model->topThreadsByLikes(5),
            'topUsers'        => $model->mostActiveUsers(5),
        ]);
    }

    /**
     * Changes a user's role (UC-16).
     *
     * An admin cannot remove their own admin role (FR-USR-04), and the last
     * admin cannot be demoted (FR-USR-06).
     */
    public function updateRole(string $id): void
    {
        $admin = $this->requireRole('admin');

        if (!$this->checkCsrf()) {
            return;
        }

        $userPage = $this->pageParam('upage');
        $boardPage = $this->pageParam('bpage');
        $userModel = new UserModel();
        $target = $userModel->findById((int) $id);

        if ($target === null) {
            $this->redirect('/admin?status=not-found#users');
        }

        $role = (string) ($_POST['role'] ?? '');

        if (!in_array($role, self::ROLES, true)) {
            $this->redirect('/admin?status=invalid-role&upage=' . $userPage . '&bpage=' . $boardPage . '#users');
        }

        if ((int) $target['id'] === (int) $admin['id'] && $role !== 'admin') {
            $this->redirect('/admin?status=self-role&upage=' . $userPage . '&bpage=' . $boardPage . '#users');
        }

        if ($target['role'] === 'admin' && $role !== 'admin' && $userModel->countAdmins() <= 1) {
            $this->redirect('/admin?status=last-admin&upage=' . $userPage . '&bpage=' . $boardPage . '#users');
        }

        $userModel->updateRole((int) $target['id'], $role);

        $this->redirect('/admin?status=role-updated&upage=' . $userPage . '&bpage=' . $boardPage . '#users');
    }

    /**
     * Blocks a user (UC-15). An admin cannot block their own account (FR-USR-04).
     * The user is logged out on their next request (see src/bootstrap.php).
     */
    public function block(string $id): void
    {
        $admin = $this->requireRole('admin');

        if (!$this->checkCsrf()) {
            return;
        }

        $userPage = $this->pageParam('upage');
        $boardPage = $this->pageParam('bpage');
        $userModel = new UserModel();
        $target = $userModel->findById((int) $id);

        if ($target === null) {
            $this->redirect('/admin?status=not-found#users');
        }

        if ((int) $target['id'] === (int) $admin['id']) {
            $this->redirect('/admin?status=self-block&upage=' . $userPage . '&bpage=' . $boardPage . '#users');
        }

        $userModel->setBanned((int) $target['id'], true);

        $this->redirect('/admin?status=user-blocked&upage=' . $userPage . '&bpage=' . $boardPage . '#users');
    }

    /** Unblocks a user (UC-15). */
    public function unblock(string $id): void
    {
        $this->requireRole('admin');

        if (!$this->checkCsrf()) {
            return;
        }

        $userPage = $this->pageParam('upage');
        $boardPage = $this->pageParam('bpage');
        $userModel = new UserModel();
        $target = $userModel->findById((int) $id);

        if ($target === null) {
            $this->redirect('/admin?status=not-found#users');
        }

        $userModel->setBanned((int) $target['id'], false);

        $this->redirect('/admin?status=user-unblocked&upage=' . $userPage . '&bpage=' . $boardPage . '#users');
    }

    /** Creates a board (UC-17). On errors the form is shown again with the entered values. */
    public function createBoard(): void
    {
        $this->requireRole('admin');

        if (!$this->checkCsrf()) {
            return;
        }

        $userPage = $this->pageParam('upage');
        $boardPage = $this->pageParam('bpage');
        $boardModel = new BoardModel();
        $input = $this->boardInput();
        $errors = $this->validateBoard($input, $boardModel, null);

        if ($errors !== []) {
            $this->renderAdmin($userPage, $boardPage, ['create' => $errors], ['create' => $input], null, 422);
            return;
        }

        $boardModel->create($input['name'], $input['slug'], $input['description'], $input['position']);

        $this->redirect('/admin?status=board-created&upage=' . $userPage . '&bpage=' . $boardPage . '#boards');
    }

    /** Saves changes to a board. On errors the board's edit form is shown open again. */
    public function updateBoard(string $id): void
    {
        $this->requireRole('admin');

        if (!$this->checkCsrf()) {
            return;
        }

        $userPage = $this->pageParam('upage');
        $boardPage = $this->pageParam('bpage');
        $boardModel = new BoardModel();
        $board = $boardModel->findById((int) $id);

        if ($board === null) {
            $this->redirect('/admin?status=not-found#boards');
        }

        $input = $this->boardInput();
        $errors = $this->validateBoard($input, $boardModel, (int) $board['id']);

        if ($errors !== []) {
            $this->renderAdmin(
                $userPage,
                $boardPage,
                ['board_' . $board['id'] => $errors],
                ['board_' . $board['id'] => $input],
                (int) $board['id'],
                422
            );
            return;
        }

        $boardModel->update(
            (int) $board['id'],
            $input['name'],
            $input['slug'],
            $input['description'],
            $input['position']
        );

        $this->redirect('/admin?status=board-updated&upage=' . $userPage . '&bpage=' . $boardPage . '#boards');
    }

    /** Locks a board: no new threads or replies, but it stays readable (FR-BRD-04). */
    public function lockBoard(string $id): void
    {
        $this->setBoardLocked($id, true);
    }

    /** Unlocks a board. */
    public function unlockBoard(string $id): void
    {
        $this->setBoardLocked($id, false);
    }

    /** Shared logic for lockBoard() and unlockBoard(). */
    private function setBoardLocked(string $id, bool $locked): void
    {
        $this->requireRole('admin');

        if (!$this->checkCsrf()) {
            return;
        }

        $userPage = $this->pageParam('upage');
        $boardPage = $this->pageParam('bpage');
        $boardModel = new BoardModel();
        $board = $boardModel->findById((int) $id);

        if ($board === null) {
            $this->redirect('/admin?status=not-found#boards');
        }

        $boardModel->setLocked((int) $board['id'], $locked);

        $status = $locked ? 'board-locked' : 'board-unlocked';

        $this->redirect('/admin?status=' . $status . '&upage=' . $userPage . '&bpage=' . $boardPage . '#boards');
    }

    /**
     * Reads and trims the board form fields. The slug is lowercased.
     *
     * @return array{name: string, slug: string, description: string, position: int}
     */
    private function boardInput(): array
    {
        return [
            'name'        => trim((string) ($_POST['name'] ?? '')),
            'slug'        => strtolower(trim((string) ($_POST['slug'] ?? ''))),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'position'    => (int) ($_POST['position'] ?? 0),
        ];
    }

    /**
     * Validates board input and returns field => error message, empty when valid.
     *
     * The slug must be URL-safe and unique; $ignoreId skips the board being edited.
     *
     * @param array{name: string, slug: string, description: string, position: int} $input
     * @return array<string, string>
     */
    private function validateBoard(array $input, BoardModel $boardModel, ?int $ignoreId): array
    {
        $errors = [];

        $nameLength = mb_strlen($input['name']);
        if ($nameLength < 1 || $nameLength > 100) {
            $errors['name'] = 'Name must be between 1 and 100 characters.';
        }

        if (mb_strlen($input['slug']) > 100) {
            $errors['slug'] = 'Slug must be at most 100 characters.';
        } elseif (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $input['slug'])) {
            $errors['slug'] = 'Slug may contain lowercase letters, digits, and single hyphens.';
        } else {
            $existing = $boardModel->findBySlug($input['slug']);
            if ($existing !== null && (int) $existing['id'] !== $ignoreId) {
                $errors['slug'] = 'This slug is already in use.';
            }
        }

        if (mb_strlen($input['description']) > 1000) {
            $errors['description'] = 'Description must be at most 1000 characters.';
        }

        if ($input['position'] < 0) {
            $errors['position'] = 'Position must be zero or greater.';
        }

        return $errors;
    }

    /**
     * Renders the admin page. Used by index() and by board actions with errors.
     *
     * @param array<string, array<string, string>> $errors      form key => field errors
     * @param array<string, array<string, mixed>>  $old         form key => entered values
     * @param int|null                            $openBoardId board whose edit form stays open
     */
    private function renderAdmin(
        int $userPage,
        int $boardPage,
        array $errors = [],
        array $old = [],
        ?int $openBoardId = null,
        int $status = 200
    ): void {
        $userModel = new UserModel();
        $userTotal = $userModel->countAll();
        $userPages = max(1, (int) ceil($userTotal / self::USERS_PER_PAGE));
        $userPage = min(max(1, $userPage), $userPages);
        $users = $userModel->paginate(self::USERS_PER_PAGE, ($userPage - 1) * self::USERS_PER_PAGE);

        $boardModel = new BoardModel();
        $boardTotal = $boardModel->countAll();
        $boardPages = max(1, (int) ceil($boardTotal / self::BOARDS_PER_PAGE));
        $boardPage = min(max(1, $boardPage), $boardPages);
        $boards = $boardModel->paginate(self::BOARDS_PER_PAGE, ($boardPage - 1) * self::BOARDS_PER_PAGE);

        $statusKey = (string) ($_GET['status'] ?? '');

        $this->render('admin/index', [
            'title'        => 'Admin',
            'users'        => $users,
            'userPage'     => $userPage,
            'userPages'    => $userPages,
            'boards'       => $boards,
            'boardPage'    => $boardPage,
            'boardPages'   => $boardPages,
            'errors'       => $errors,
            'old'          => $old,
            'openBoardId'  => $openBoardId,
            'alert'        => self::STATUS_MESSAGES[$statusKey] ?? null,
            'nextPosition' => $boardModel->nextPosition(),
        ], $status);
    }

    /** Reads a page number from the query string or the form, at least 1. */
    private function pageParam(string $name): int
    {
        return max(1, (int) ($_GET[$name] ?? $_POST[$name] ?? 1));
    }

    /** Validates the CSRF token. Renders 403 and returns false when it is wrong. */
    private function checkCsrf(): bool
    {
        if (csrf_validate($_POST['csrf_token'] ?? null)) {
            return true;
        }

        $this->render('errors/403', ['title' => 'Forbidden'], 403);

        return false;
    }
}
