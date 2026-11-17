<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Env;
use App\Models\AttachmentModel;
use App\Models\BoardModel;
use App\Models\ReplyModel;
use App\Models\ThreadModel;
use App\Services\ImageService;

final class ThreadController extends Controller
{
    private const REPLIES_PER_PAGE = 20;

    /**
     * Renders the thread page with one page of replies. Used by show and by reply on validation errors.
     *
     * @param array<string, mixed>  $thread
     * @param array<string, string> $errors
     */
    private function renderThread(array $thread, int $page, array $errors = [], string $oldBody = '', int $status = 200): void
    {
        $replyModel = new ReplyModel();
        $total = $replyModel->countForThread($thread['id']);
        $pages = max(1, (int) ceil($total / self::REPLIES_PER_PAGE));
        $page = min($page, $pages);
        $replies = $replyModel->listForThread($thread['id'], self::REPLIES_PER_PAGE, ($page - 1) * self::REPLIES_PER_PAGE);
        $attachments = (new AttachmentModel())->listForThread((int) $thread['id']);

        $this->render('threads/show', [
            // The browser tab must not show the original title of deleted or removed content.
            'title'       => $thread['deleted_at'] === null
                ? $thread['title']
                : ($thread['removed_by'] !== null ? '[removed]' : '[deleted]'),
            'thread'      => $thread,
            'replies'     => $replies,
            'attachments' => $attachments,
            'page'        => $page,
            'pages'       => $pages,
            'errors'      => $errors,
            'old_body'    => $oldBody,
        ], $status);
    }

    /**
     * Returns the thread if the user may edit it. Otherwise renders 404/403 and returns null.
     *
     * @param array<string, mixed> $user
     * @return array<string, mixed>|null
     */
    private function findEditableThread(string $id, array $user): ?array
    {
        $thread = (new ThreadModel())->findById((int) $id);

        if ($thread === null || $thread['deleted_at'] !== null || $thread['removed_by'] !== null) {
            $this->notFound();
            return null;
        }

        if ($thread['user_id'] !== $user['id']) {
            $this->render('errors/403', ['title' => 'Forbidden'], 403);
            return null;
        }

        return $thread;
    }

    /**
     * Locks, unlocks, pins or unpins a thread. Only moderators and admins.
     */
    private function changeFlag(string $id, string $flag, bool $value): void
    {
        $this->requireRole('moderator', 'admin');

        $thread = (new ThreadModel())->findById((int) $id);

        if ($thread === null || $thread['deleted_at'] !== null) {
            $this->notFound();
            return;
        }

        if (!csrf_validate($_POST['csrf_token'] ?? null)) {
            $this->render('errors/403', [
                'title' => 'Forbidden',
            ], 403);
            return;
        }

        (new ThreadModel())->setFlag($thread['id'], $flag, $value);

        $this->redirect('/threads/' . $thread['id']);
    }

    public function show(string $id): void
    {
        $thread = (new ThreadModel())->findById((int) $id);

        if ($thread === null) {
            $this->notFound();
            return;
        }

        // Views are counted only for visible threads (UC-02, FR-VIEW-01 to FR-VIEW-04).
        if ($thread['deleted_at'] === null) {
            $user = $this->currentUser();

            if ($user !== null) {
                $counted = (new ThreadModel())->recordView($thread['id'], $user['id'], null);
            } else {
                $ipHash = hash('sha256', Env::get('VIEW_SALT', '') . $_SERVER['REMOTE_ADDR']);
                $counted = (new ThreadModel())->recordView($thread['id'], null, $ipHash);
            }

            // $thread was loaded before the update, so show the new count right away.
            if ($counted) {
                $thread['view_count']++;
            }
        }

        $page = max(1, (int) ($_GET['page'] ?? 1));

        $this->renderThread($thread, $page);
    }

    public function create(string $slug): void
    {
        $this->requireRole();

        $board = (new BoardModel())->findBySlug($slug);

        if ($board === null) {
            $this->notFound();
            return;
        }

        if ($board['is_locked']) {
            $this->render('threads/board-locked', [
                'title' => 'Board locked',
                'board' => $board,
            ], 403);
            return;
        }

        $this->render('threads/create', [
            'title' => 'New thread',
            'board' => $board,
        ]);
    }

    public function store(string $slug): void
    {
        $user = $this->requireRole();

        $board = (new BoardModel())->findBySlug($slug);

        if ($board === null) {
            $this->notFound();
            return;
        }

        if ($board['is_locked']) {
            $this->render('threads/board-locked', [
                'title' => 'Board locked',
                'board' => $board,
            ], 403);
            return;
        }

        if (!csrf_validate($_POST['csrf_token'] ?? null)) {
            $this->render('errors/403', [
                'title' => 'Forbidden',
            ], 403);
            return;
        }

        $title = trim($_POST['title'] ?? '');
        $body = trim($_POST['body'] ?? '');

        $errors = [];

        $titleLength = mb_strlen($title);
        if ($titleLength < 5 || $titleLength > 150) {
            $errors['title'] = 'Title must be between 5 and 150 characters.';
        }

        $bodyLength = mb_strlen($body);
        if ($bodyLength < 10 || $bodyLength > 10000) {
            $errors['body'] = 'Body must be between 10 and 10000 characters.';
        }

        $imageService = new ImageService();
        $files = ImageService::normalize($_FILES['images'] ?? []);

        $imageErrors = $imageService->validate($files);
        if ($imageErrors !== []) {
            $errors['images'] = implode(' ', $imageErrors);
        }

        if ($errors !== []) {
            $this->render('threads/create', [
                'title'     => 'New thread',
                'board'     => $board,
                'errors'    => $errors,
                'old_title' => $title,
                'old_body'  => $body,
            ], 422);
            return;
        }

        $stored = [];

        try {
            // Files are written first; if the database insert fails, they are deleted below.
            $stored = $imageService->storeAll($files);
            $threadId = (new ThreadModel())->createWithAttachments(
                (int) $board['id'],
                (int) $user['id'],
                $title,
                $body,
                $stored
            );
        } catch (\Throwable $e) {
            error_log($e->getMessage());
            $imageService->delete(array_column($stored, 'file_path'));

            $this->render('threads/create', [
                'title'     => 'New thread',
                'board'     => $board,
                'errors'    => ['images' => 'The thread could not be saved. Please try again.'],
                'old_title' => $title,
                'old_body'  => $body,
            ], 500);
            return;
        }

        $this->redirect('/threads/' . $threadId);
    }

    public function reply(string $id): void
    {
        $user = $this->requireRole();

        $thread = (new ThreadModel())->findById((int) $id);

        if ($thread === null || $thread['deleted_at'] !== null || $thread['removed_by'] !== null) {
            $this->notFound();
            return;
        }

        if ($thread['is_locked'] || $thread['board_is_locked']) {
            $this->render('errors/403', [
                'title' => 'Forbidden',
            ], 403);
            return;
        }

        if (!csrf_validate($_POST['csrf_token'] ?? null)) {
            $this->render('errors/403', [
                'title' => 'Forbidden',
            ], 403);
            return;
        }

        $body = trim($_POST['body'] ?? '');

        $errors = [];

        $bodyLength = mb_strlen($body);
        if ($bodyLength < 1 || $bodyLength > 10000) {
            $errors['body'] = 'Reply must be between 1 and 10000 characters.';
        }

        if ($errors !== []) {
            $page = max(1, (int) ($_GET['page'] ?? 1));
            $this->renderThread($thread, $page, $errors, $body, 422);
            return;
        }

        $replyModel = new ReplyModel();
        $replyId = $replyModel->create($thread['id'], $user['id'], $body);

        $total = $replyModel->countForThread($thread['id']);
        $lastPage = max(1, (int) ceil($total / self::REPLIES_PER_PAGE));

        $this->redirect('/threads/' . $thread['id'] . '?page=' . $lastPage . '#reply-' . $replyId);
    }

    public function edit(string $id): void
    {
        $user = $this->requireRole();

        $thread = $this->findEditableThread($id, $user);

        if ($thread === null) {
            return;
        }

        $this->render('threads/edit', [
            'title'     => 'Edit thread',
            'thread'    => $thread,
            'old_title' => $thread['title'],
            'old_body'  => $thread['body'],
        ]);
    }

    public function update(string $id): void
    {
        $user = $this->requireRole();

        $thread = $this->findEditableThread($id, $user);

        if ($thread === null) {
            return;
        }

        if (!csrf_validate($_POST['csrf_token'] ?? null)) {
            $this->render('errors/403', [
                'title' => 'Forbidden',
            ], 403);
            return;
        }

        // The thread page edits title and body in separate forms, so a missing field keeps its current value.
        $title = trim($_POST['title'] ?? $thread['title']);
        $body  = trim($_POST['body'] ?? $thread['body']);

        $errors = [];

        $titleLength = mb_strlen($title);
        if ($titleLength < 5 || $titleLength > 150) {
            $errors['title'] = 'Title must be between 5 and 150 characters.';
        }

        $bodyLength = mb_strlen($body);
        if ($bodyLength < 10 || $bodyLength > 10000) {
            $errors['body'] = 'Body must be between 10 and 10000 characters.';
        }

        if ($errors !== []) {
            $this->render('threads/edit', [
                'title'     => 'Edit thread',
                'thread'    => $thread,
                'errors'    => $errors,
                'old_title' => $title,
                'old_body'  => $body,
            ], 422);
            return;
        }

        (new ThreadModel())->update($thread['id'], $title, $body);

        $this->redirect('/threads/' . $thread['id']);
    }

    public function delete(string $id): void
    {
        $user = $this->requireRole();

        $thread = $this->findEditableThread($id, $user);

        if ($thread === null) {
            return;
        }

        if (!csrf_validate($_POST['csrf_token'] ?? null)) {
            $this->render('errors/403', [
                'title' => 'Forbidden',
            ], 403);
            return;
        }

        (new ThreadModel())->softDelete($thread['id']);

        $this->redirect('/threads/' . $id);
    }

    public function remove(string $id): void
    {
        $user = $this->requireRole('moderator', 'admin');

        $thread = (new ThreadModel())->findById((int) $id);

        if ($thread === null || $thread['deleted_at'] !== null) {
            $this->notFound();
            return;
        }

        if (!csrf_validate($_POST['csrf_token'] ?? null)) {
            $this->render('errors/403', [
                'title' => 'Forbidden',
            ], 403);
            return;
        }

        (new ThreadModel())->remove($thread['id'], $user['id']);

        $this->redirect('/threads/' . $thread['id']);
    }

    public function lock(string $id): void
    {
        $this->changeFlag($id, 'locked', true);
    }

    public function unlock(string $id): void
    {
        $this->changeFlag($id, 'locked', false);
    }

    public function pin(string $id): void
    {
        $this->changeFlag($id, 'pinned', true);
    }

    public function unpin(string $id): void
    {
        $this->changeFlag($id, 'pinned', false);
    }


}
