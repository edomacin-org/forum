<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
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
}
