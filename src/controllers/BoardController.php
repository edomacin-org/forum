<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\BoardModel;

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

        $this->render('boards/show', [
            'title' => $board['name'],
            'board' => $board,
        ]);
    }
}
