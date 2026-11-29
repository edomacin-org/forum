<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\ReplyModel;
use App\Models\ReportModel;
use App\Models\ThreadModel;

/**
 * Moderation queue for moderators and admins (UC-11, US-17).
 *
 * Every action redirects back to the queue with ?status=..., which the view
 * turns into a message. "stale" means another moderator acted first.
 */
final class ModerationController extends Controller
{
    /** Shows open and in-review reports, oldest first (FR-RPT-05). */
    public function queue(): void
    {
        $this->requireRole('moderator', 'admin');

        $this->render('moderation/reports', [
            'title'   => 'Moderation queue',
            'reports' => (new ReportModel())->listQueue(),
            'status'  => $_GET['status'] ?? null,
        ]);
    }

    /** Marks a report as in review, so other moderators see that someone took it. */
    public function review(string $id): void
    {
        [$user, $report] = $this->activeReport($id);

        $ok = (new ReportModel())->markInReview($report['id'], $user['id']);

        $this->redirect('/moderation/reports?status=' . ($ok ? 'reviewed' : 'stale'));
    }

    /**
     * Removes the reported content (UC-14) and resolves every active report on it.
     *
     * If the content is already deleted or removed, only the reports are closed.
     */
    public function resolve(string $id): void
    {
        [$user, $report] = $this->activeReport($id);

        if ($report['thread_id'] !== null) {
            $type     = 'thread';
            $targetId = $report['thread_id'];
            $model    = new ThreadModel();
        } else {
            $type     = 'reply';
            $targetId = $report['reply_id'];
            $model    = new ReplyModel();
        }

        $target = $model->findById($targetId);

        if ($target !== null && $target['deleted_at'] === null) {
            $model->remove($targetId, $user['id']);
        }

        (new ReportModel())->resolveAllFor($type, $targetId, $user['id']);

        $this->redirect('/moderation/reports?status=resolved');
    }

    /** Closes only this report as dismissed; the content stays as it is (FR-RPT-07). */
    public function dismiss(string $id): void
    {
        [$user, $report] = $this->activeReport($id);

        $ok = (new ReportModel())->close($report['id'], 'dismissed', $user['id']);

        $this->redirect('/moderation/reports?status=' . ($ok ? 'dismissed' : 'stale'));
    }

    /**
     * Shared checks for POST actions: role, report exists and is active, CSRF.
     * On failure it renders 404 or 403 and stops the request.
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>} [user, report]
     */
    private function activeReport(string $id): array
    {
        $user = $this->requireRole('moderator', 'admin');

        $report = (new ReportModel())->findById((int) $id);

        if ($report === null || !in_array($report['status'], ['open', 'in_review'], true)) {
            $this->notFound();
            exit;
        }

        if (!csrf_validate($_POST['csrf_token'] ?? null)) {
            $this->render('errors/403', [
                'title' => 'Forbidden',
            ], 403);
            exit;
        }

        return [$user, $report];
    }
}
