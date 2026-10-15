<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\BoardModel;
use App\Models\ThreadModel;

final class ThreadController extends Controller
{
    public function show(string $id): void
    {
        $thread = (new ThreadModel())->findById((int) $id);

        if ($thread === null) {
            $this->notFound();
            return;
        }

        $this->render('threads/show', [
            'title'  => $thread['title'],
            'thread' => $thread,
        ]);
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

        $threadId = (new ThreadModel())->create($board['id'], $user['id'], $title, $body);

        $this->redirect('/threads/' . $threadId);
    }
}
