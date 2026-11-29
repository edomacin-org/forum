<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\ReplyModel;
use App\Models\ReportModel;
use App\Models\ThreadModel;

/**
 * Lets logged-in users report a thread or a reply (UC-10, SRS module RPT).
 *
 * The result is shown on the thread page through ?report=sent|duplicate|invalid.
 */
final class ReportController extends Controller
{
    /** Reports a thread's opening post. */
    public function thread(string $id): void
    {
        $user = $this->requireRole();

        $thread = (new ThreadModel())->findById((int) $id);

        $this->handle($user, 'thread', $thread, '/threads/' . $id . '?');
    }

    /** Reports a reply and sends the user back to the page that shows it. */
    public function reply(string $id): void
    {
        $user = $this->requireRole();

        $replyModel = new ReplyModel();
        $reply = $replyModel->findById((int) $id);

        if ($reply === null) {
            $this->notFound();
            return;
        }

        $page = $replyModel->pageOf($reply['id'], ThreadController::REPLIES_PER_PAGE);

        $this->handle($user, 'reply', $reply, '/threads/' . $reply['thread_id'] . '?page=' . $page . '&');
    }

    /**
     * Validates and stores a report, then redirects back to the thread page.
     *
     * Rules: the content must be visible, the user cannot report their own
     * content (FR-RPT-03), the reason must be from the fixed list (FR-RPT-01),
     * and only one open report per user and content is allowed (FR-RPT-02).
     *
     * @param array<string, mixed>      $user
     * @param array<string, mixed>|null $target the thread or reply row
     * @param string                    $url    thread URL ending with "?" or "&", ready for the report parameter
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
            $this->redirect($url . 'report=invalid' . $anchor);
        }

        $reportModel = new ReportModel();

        if ($reportModel->hasOpenReport($user['id'], $type, $target['id'])) {
            $this->redirect($url . 'report=duplicate' . $anchor);
        }

        $reportModel->create($user['id'], $type, $target['id'], $reason);

        $this->redirect($url . 'report=sent' . $anchor);
    }
}
