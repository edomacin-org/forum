<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\BoardModel;
use App\Models\ThreadModel;

/** Public board pages: the home page with all boards and one board with its threads. */
final class BoardController extends Controller
{
    /** Home page: lists all boards in their set order (UC-01). */
    public function index(): void
    {
        $boards = (new BoardModel())->allOrdered();

        $this->render('boards/index', [
            'title'  => 'Boards',
            'boards' => $boards,
        ]);
    }

    /**
     * Board page: lists the board's threads, 20 per page, pinned first (FR-THR-04, FR-THR-05).
     * A page number past the end shows the last page.
     */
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
