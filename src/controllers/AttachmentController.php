<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\AttachmentModel;
use App\Services\ImageService;

/**
 * Serves uploaded images (SRS module ATT).
 *
 * Images are stored outside public/, so the web server cannot serve them
 * directly. Every image goes through this controller, which checks access first.
 */
final class AttachmentController extends Controller
{
    /**
     * Serves an uploaded image. Images of deleted or removed content are only
     * available to moderators and admins (FR-ATT-06).
     *
     * X-Content-Type-Options: nosniff stops the browser from guessing another
     * file type than the stored MIME type.
     */
    public function show(string $id): void
    {
        $attachment = (new AttachmentModel())->findForServing((int) $id);

        if ($attachment === null) {
            $this->notFound();
            return;
        }

        $user = $this->currentUser();
        $isModerator = $user !== null && in_array($user['role'], ['moderator', 'admin'], true);

        if ($attachment['deleted_at'] !== null && !$isModerator) {
            $this->notFound();
            return;
        }

        $path = (new ImageService())->path((string) $attachment['file_path']);

        if (!is_file($path)) {
            $this->notFound();
            return;
        }

        header('Content-Type: ' . $attachment['mime']);
        header('Content-Length: ' . (string) filesize($path));
        header('Cache-Control: private, max-age=86400');
        header('X-Content-Type-Options: nosniff');

        readfile($path);
    }
}
