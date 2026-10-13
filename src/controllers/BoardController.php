<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\BoardModel;
use App\Models\ThreadModel;

final class BoardController extends Controller
{
    public function index(): void
    {
        $boards = (new BoardModel())->allOrdered();

        $this->render('boards/index', [
            'title'  => 'Boards',
            'boards' => $boards,
        ]);
    }

    public function show(string $slug): void
    {
        $board = (new BoardModel())->findBySlug($slug);

        if ($board === null) {
            $this->notFound();
            return;
        }

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;

        $threadModel = new ThreadModel();
        $total = $threadModel->countForBoard($board['id']);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        $threads = $threadModel->listForBoard($board['id'], $perPage, ($page - 1) * $perPage);

        $this->render('boards/show', [
            'title'   => $board['name'],
            'board'   => $board,
            'threads' => $threads,
            'page'    => $page,
            'pages'   => $pages,
        ]);
    }
}
