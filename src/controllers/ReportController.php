<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\ReplyModel;
use App\Models\ReportModel;
use App\Models\ThreadModel;

final class ReportController extends Controller
{
    public function thread(string $id): void
    {
        $user = $this->requireRole();

        $thread = (new ThreadModel())->findById((int) $id);

        $this->handle($user, 'thread', $thread, '/threads/' . $id);
    }

    public function reply(string $id): void
    {
        $user = $this->requireRole();

        $reply = (new ReplyModel())->findById((int) $id);

        if ($reply === null) {
            $this->notFound();
            return;
        }

        $this->handle($user, 'reply', $reply, '/threads/' . $reply['thread_id']);
    }

    /**
     * Validates and stores a report, then redirects back to the thread page.
     *
     * @param array<string, mixed> $user
     * @param array<string, mixed>|null $target
     */
    private function handle(array $user, string $type, ?array $target, string $url): void
    {
        if ($target === null || $target['deleted_at'] !== null || $target['removed_by'] !== null) {
            $this->notFound();
            return;
        }

        if ($target['user_id'] === $user['id'] || !csrf_validate($_POST['csrf_token'] ?? null)) {
            $this->render('errors/403', [
                'title' => 'Forbidden',
            ], 403);
            return;
        }

        $anchor = $type === 'reply' ? '#reply-' . $target['id'] : '';
        $reason = $_POST['reason'] ?? '';

        if (!in_array($reason, ReportModel::REASONS, true)) {
            $this->redirect($url . '?report=invalid' . $anchor);
        }

        $reportModel = new ReportModel();

        if ($reportModel->hasOpenReport($user['id'], $type, $target['id'])) {
            $this->redirect($url . '?report=duplicate' . $anchor);
        }

        $reportModel->create($user['id'], $type, $target['id'], $reason);

        $this->redirect($url . '?report=sent' . $anchor);
    }
}
