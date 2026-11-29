<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\ReplyModel;

/**
 * Actions on a single reply: edit, delete, moderator removal, and likes.
 *
 * Creating a reply lives in ThreadController::reply(), because the reply
 * form is part of the thread page.
 */
final class ReplyController extends Controller
{
    /**
     * Shows the stand-alone edit form. The thread page edits inline, so this
     * page is mainly a fallback.
     */
    public function edit(string $id): void
    {
        $user = $this->requireRole();

        $reply = $this->findEditableReply($id, $user);

        if ($reply === null) {
            return;
        }

        $this->render('replies/edit', [
            'title'    => 'Edit reply',
            'reply'    => $reply,
            'old_body' => $reply['body'],
        ]);
    }

    /**
     * Saves an edited reply (UC-07). Only the author can do this, and only
     * while the reply is not deleted or removed.
     */
    public function update(string $id): void
    {
        $user = $this->requireRole();

        $reply = $this->findEditableReply($id, $user);

        if ($reply === null) {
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
            $this->render('replies/edit', [
                'title'    => 'Edit reply',
                'reply'    => $reply,
                'errors'   => $errors,
                'old_body' => $body,
            ], 422);
            return;
        }

        (new ReplyModel())->update($reply['id'], $body);

        $this->redirectToReply($reply);
    }

    /**
     * Author deletes their own reply (UC-08). It stays in place as [deleted].
     */
    public function delete(string $id): void
    {
        $user = $this->requireRole();

        $reply = $this->findEditableReply($id, $user);

        if ($reply === null) {
            return;
        }

        if (!csrf_validate($_POST['csrf_token'] ?? null)) {
            $this->render('errors/403', [
                'title' => 'Forbidden',
            ], 403);
            return;
        }

        (new ReplyModel())->softDelete($reply['id']);

        $this->redirectToReply($reply);
    }

    /**
     * Moderator or admin removes any reply (UC-14). It stays in place as [removed].
     */
    public function remove(string $id): void
    {
        $user = $this->requireRole('moderator', 'admin');

        $reply = (new ReplyModel())->findById((int) $id);

        if ($reply === null || $reply['deleted_at'] !== null) {
            $this->notFound();
            return;
        }

        if (!csrf_validate($_POST['csrf_token'] ?? null)) {
            $this->render('errors/403', [
                'title' => 'Forbidden',
            ], 403);
            return;
        }

        (new ReplyModel())->remove($reply['id'], $user['id']);

        $this->redirectToReply($reply);
    }

    /** Likes a reply (UC-09). Called with fetch, answers with JSON. */
    public function like(string $id): void
    {
        $this->changeLike($id, true);
    }

    /** Removes the user's like from a reply (UC-09). Called with fetch, answers with JSON. */
    public function unlike(string $id): void
    {
        $this->changeLike($id, false);
    }

    /**
     * Shared logic for like and unlike.
     *
     * The request comes from public/js/app.js, so every answer is JSON, also
     * the errors, and the CSRF token is read from the X-CSRF-Token header
     * (FR-AUTH-09). The answer {liked, count} lets the page update the button
     * without a reload (FR-LIKE-04).
     */
    private function changeLike(string $id, bool $liked): void
    {
        $user = $this->currentUser();

        // Guests are not redirected to /login like in requireRole(), because fetch would follow the redirect.
        if ($user === null) {
            $this->json(['error' => 'Log in to like replies.'], 401);
            return;
        }

        if (!csrf_validate($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            $this->json(['error' => 'Invalid CSRF token.'], 403);
            return;
        }

        $replyModel = new ReplyModel();
        $reply = $replyModel->findById((int) $id);

        // Likes on deleted or removed content cannot be changed (FR-LIKE-06).
        if ($reply === null || $reply['deleted_at'] !== null || $reply['thread_deleted_at'] !== null) {
            $this->json(['error' => 'Reply not found.'], 404);
            return;
        }

        if ($reply['user_id'] === $user['id']) {
            $this->json(['error' => 'You cannot like your own reply.'], 403);
            return;
        }

        if ($liked) {
            $replyModel->like($reply['id'], $user['id']);
        } else {
            $replyModel->unlike($reply['id'], $user['id']);
        }

        $this->json([
            'liked' => $liked,
            'count' => $replyModel->countLikes($reply['id']),
        ]);
    }

    /**
     * Returns the reply if the user may edit or delete it. Otherwise renders
     * 404 (missing, deleted, or removed) or 403 (not the author) and returns null.
     *
     * @param array<string, mixed> $user
     * @return array<string, mixed>|null
     */
    private function findEditableReply(string $id, array $user): ?array
    {
        $reply = (new ReplyModel())->findById((int) $id);

        if ($reply === null || $reply['deleted_at'] !== null || $reply['removed_by'] !== null) {
            $this->notFound();
            return null;
        }

        if ($reply['user_id'] !== $user['id']) {
            $this->render('errors/403', ['title' => 'Forbidden'], 403);
            return null;
        }

        return $reply;
    }

    /**
     * Redirects to the reply on the thread page, on the page where it is
     * shown, so a reply on page 2 does not send the user back to page 1.
     *
     * @param array<string, mixed> $reply
     */
    private function redirectToReply(array $reply): never
    {
        $page = (new ReplyModel())->pageOf($reply['id'], ThreadController::REPLIES_PER_PAGE);

        $this->redirect('/threads/' . $reply['thread_id'] . '?page=' . $page . '#reply-' . $reply['id']);
    }
}
