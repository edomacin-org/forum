<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\AttachmentModel;
use App\Services\ImageService;

final class AttachmentController extends Controller
{
    /**
     * Serves an uploaded image. Images of deleted or removed content are only
     * available to moderators and admins.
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
