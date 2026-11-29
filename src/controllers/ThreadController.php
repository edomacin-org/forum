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

/**
 * Thread pages and actions (SRS modules THR, REP, VIEW).
 *
 * Covers showing a thread, creating one, replying, editing, deleting, and the
 * moderator actions remove, lock, and pin. Every POST action checks the role,
 * the state of the thread, and the CSRF token before it changes anything.
 */
final class ThreadController extends Controller
{
    /** Replies per thread page (FR-THR-06). Public so ReplyController can find a reply's page. */
    public const REPLIES_PER_PAGE = 20;

    /**
     * Renders the thread page with one page of replies, their images, and like data.
     * Used by show() and by reply() when the reply form has errors.
     *
     * @param array<string, mixed>  $thread
     * @param array<string, string> $errors  field => message, for the reply form
     * @param string                $oldBody reply text to put back into the form
     */
    private function renderThread(array $thread, int $page, array $errors = [], string $oldBody = '', int $status = 200): void
    {
        $replyModel = new ReplyModel();
        $total = $replyModel->countForThread($thread['id']);
        $pages = max(1, (int) ceil($total / self::REPLIES_PER_PAGE));
        $page = min($page, $pages);
        $viewer = $this->currentUser();
        $replies = $replyModel->listForThread(
            $thread['id'],
            self::REPLIES_PER_PAGE,
            ($page - 1) * self::REPLIES_PER_PAGE,
            $viewer['id'] ?? null
        );
        $attachmentModel = new AttachmentModel();
        $attachments = $attachmentModel->listForThread((int) $thread['id']);
        $replyAttachments = $attachmentModel->listForReplies(array_column($replies, 'id'));

        $this->render('threads/show', [
            // The browser tab must not show the original title of deleted or removed content.
            'title'       => $thread['deleted_at'] === null
                ? $thread['title']
                : ($thread['removed_by'] !== null ? '[removed]' : '[deleted]'),
            'thread'      => $thread,
            'replies'     => $replies,
            'attachments' => $attachments,
            'reply_attachments' => $replyAttachments,
            'page'        => $page,
            'pages'       => $pages,
            'errors'      => $errors,
            'old_body'    => $oldBody,
        ], $status);
    }

    /**
     * Returns the thread if the user may edit or delete it. Otherwise renders
     * 404 (missing, deleted, or removed) or 403 (not the author) and returns null.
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
     *
     * @param string $flag 'locked' or 'pinned'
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

    /**
     * Thread page (UC-02). Records a view and shows the requested page of replies.
     *
     * Deleted and removed threads are still shown, as [deleted] or [removed],
     * but their views are not counted. Guests are counted by a salted hash of
     * their IP address; the raw address is never stored (FR-VIEW-03).
     */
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

    /** Shows the new thread form. A locked board shows a notice instead (UC-05, alt. B). */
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

    /**
     * Creates a thread with optional images (UC-05).
     *
     * Text and images are validated first. Then the images are saved and the
     * thread is inserted with its attachment rows in one transaction. If the
     * insert fails, the saved files are deleted, so no orphan files remain.
     */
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

    /**
     * Adds a reply with optional images to a thread (UC-06).
     *
     * Locked threads and locked boards accept no replies. After saving, the user
     * is sent to the last page, where the new reply is, and to its anchor.
     */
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

        $imageService = new ImageService();
        $files = ImageService::normalize($_FILES['images'] ?? []);

        $imageErrors = $imageService->validate($files);
        if ($imageErrors !== []) {
            $errors['images'] = implode(' ', $imageErrors);
        }

        if ($errors !== []) {
            $page = max(1, (int) ($_GET['page'] ?? 1));
            $this->renderThread($thread, $page, $errors, $body, 422);
            return;
        }

        $replyModel = new ReplyModel();
        $stored = [];

        try {
            // Files are written first; if the database insert fails, they are deleted below (NFR-REL-01).
            $stored = $imageService->storeAll($files);
            $replyId = $replyModel->create($thread['id'], $user['id'], $body, $stored);
        } catch (\Throwable $e) {
            error_log($e->getMessage());
            $imageService->delete(array_column($stored, 'file_path'));

            $page = max(1, (int) ($_GET['page'] ?? 1));
            $this->renderThread(
                $thread,
                $page,
                ['images' => 'The reply could not be saved. Please try again.'],
                $body,
                500
            );
            return;
        }

        $total = $replyModel->countForThread($thread['id']);
        $lastPage = max(1, (int) ceil($total / self::REPLIES_PER_PAGE));

        $this->redirect('/threads/' . $thread['id'] . '?page=' . $lastPage . '#reply-' . $replyId);
    }

    /**
     * Shows the stand-alone edit form. The thread page edits inline, so this page is mainly a fallback.
     */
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

    /** Saves the edited title and/or body of the author's own thread (UC-07). */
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

    /**
     * Author deletes their own thread (UC-08). It stays as [deleted], and its replies stay visible.
     */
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

    /** Moderator or admin removes a thread (UC-14). It is shown as [removed]. */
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

    /** Locks a thread, so it accepts no new replies (UC-12). */
    public function lock(string $id): void
    {
        $this->changeFlag($id, 'locked', true);
    }

    /** Unlocks a thread (UC-12). */
    public function unlock(string $id): void
    {
        $this->changeFlag($id, 'locked', false);
    }

    /** Pins a thread to the top of its board (UC-13). */
    public function pin(string $id): void
    {
        $this->changeFlag($id, 'pinned', true);
    }

    /** Unpins a thread (UC-13). */
    public function unpin(string $id): void
    {
        $this->changeFlag($id, 'pinned', false);
    }
}
