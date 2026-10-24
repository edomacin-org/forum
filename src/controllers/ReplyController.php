<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\ReplyModel;

final class ReplyController extends Controller
{
    /**
     * Returns the reply if the user may edit it. Otherwise renders 404/403 and returns null.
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

        $this->redirect('/threads/' . $reply['thread_id'] . '#reply-' . $reply['id']);
    }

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

        $this->redirect('/threads/' . $reply['thread_id'] . '#reply-' . $reply['id']);
    }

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

        $this->redirect('/threads/' . $reply['thread_id'] . '#reply-' . $reply['id']);
    }
}
