<?php
/**
 * Admin statistics page (AdminController::statistics): total counts,
 * activity of the last 14 days, and top boards, threads, and users.
 */
/** @var array{users: int, blocked_users: int, threads: int, replies: int, likes: int, boards: int} $totals */
/** @var array<int, array{label: string, threads: int, replies: int}> $activity */
/** @var array<int, array{name: string, threads: int, replies: int}> $topBoards */
/** @var array<int, array<string, mixed>> $topThreads */
/** @var array<int, array<string, mixed>> $topLikedThreads */
/** @var array<int, array<string, mixed>> $topUsers */

// Summary cards at the top of the page: label, number, icon, and an optional note.
$cards = [
    [
        'label' => 'Users',
        'value' => $totals['users'],
        'icon'  => 'bi-people',
        'note'  => $totals['blocked_users'] . ' blocked',
    ],
    [
        'label' => 'Threads',
        'value' => $totals['threads'],
        'icon'  => 'bi-chat-square-text',
        'note'  => null,
    ],
    [
        'label' => 'Replies',
        'value' => $totals['replies'],
        'icon'  => 'bi-chat-dots',
        'note'  => null,
    ],
    [
        'label' => 'Likes',
        'value' => $totals['likes'],
        'icon'  => 'bi-hand-thumbs-up',
        'note'  => null,
    ],
    [
        'label' => 'Boards',
        'value' => $totals['boards'],
        'icon'  => 'bi-grid-3x3-gap',
        'note'  => null,
    ],
];

// Badge color for each role in the most active users table.
$roleBadge = static fn (string $role): string => match ($role) {
    'admin'     => 'text-bg-primary',
    'moderator' => 'text-bg-info',
    default     => 'text-bg-secondary',
};

// Data for the charts. The JSON_HEX flags make the JSON safe to print inside a <script> tag.
$chartData = json_encode(
    ['activity' => $activity, 'boards' => $topBoards],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
);
?>
<?php /* Header: page title and a link back to the admin page. */ ?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
        <h1 class="mb-1">Statistics</h1>
        <p class="text-muted mb-0">Site activity and the most popular content.</p>
    </div>

    <a href="/admin" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-gear me-1"></i>
        Back to admin
    </a>
</div>

<?php /* Summary cards: one card per total from $cards above. */ ?>
<div class="row g-3 mb-4">
    <?php foreach ($cards as $card): ?>
        <div class="col-6 col-lg">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle c-bg-primary text-white d-flex align-items-center
                                justify-content-center flex-shrink-0"
                         style="width: 48px; height: 48px;">
                        <i class="bi <?= e($card['icon']) ?> fs-5"></i>
                    </div>
                    <div>
                        <div class="fs-4 fw-bold lh-1"><?= number_format($card['value']) ?></div>
                        <div class="text-muted small"><?= e($card['label']) ?></div>
                        <?php if ($card['note'] !== null): ?>
                            <div class="text-muted small"><?= e($card['note']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php /* Charts: activity per day (line) and busiest boards (bar). They are drawn by Chart.js below. */ ?>
<div class="row g-3 mb-4">
    <div class="col-12 col-xl-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-3 fw-semibold">
                Activity in the last 14 days
            </div>
            <div class="card-body">
                <div style="height: 300px;">
                    <canvas id="activityChart" aria-label="New threads and replies per day"
                            role="img"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-3 fw-semibold">
                Busiest boards
            </div>
            <div class="card-body">
                <div style="height: 300px;">
                    <canvas id="boardsChart" aria-label="Threads and replies per board"
                            role="img"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <?php /* Top 5 threads by number of replies. */ ?>
    <div class="col-12 col-xl-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-3 fw-semibold">
                <i class="bi bi-chat-dots me-1"></i>
                Most discussed threads
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Thread</th>
                            <th class="text-end pe-3">Replies</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($topThreads === []): ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">No threads yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($topThreads as $index => $thread): ?>
                            <tr>
                                <td class="ps-3 text-muted"><?= $index + 1 ?></td>
                                <td>
                                    <a href="/threads/<?= e((string) $thread['id']) ?>"
                                       class="text-decoration-none d-inline-block text-truncate"
                                       style="max-width: 190px;"
                                       title="<?= e($thread['title']) ?>">
                                        <?= e($thread['title']) ?>
                                    </a>
                                    <div class="text-muted small">
                                        <?= e($thread['board_name']) ?> &middot; <?= e($thread['author']) ?>
                                    </div>
                                </td>
                                <td class="text-end pe-3 fw-semibold"><?= number_format($thread['total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php /* Top 5 threads by likes on their replies. */ ?>
    <div class="col-12 col-xl-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-3 fw-semibold">
                <i class="bi bi-hand-thumbs-up me-1"></i>
                Most liked threads
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Thread</th>
                            <th class="text-end pe-3">Likes</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($topLikedThreads === []): ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">No likes yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($topLikedThreads as $index => $thread): ?>
                            <tr>
                                <td class="ps-3 text-muted"><?= $index + 1 ?></td>
                                <td>
                                    <a href="/threads/<?= e((string) $thread['id']) ?>"
                                       class="text-decoration-none d-inline-block text-truncate"
                                       style="max-width: 190px;"
                                       title="<?= e($thread['title']) ?>">
                                        <?= e($thread['title']) ?>
                                    </a>
                                    <div class="text-muted small">
                                        <?= e($thread['board_name']) ?> &middot; <?= e($thread['author']) ?>
                                    </div>
                                </td>
                                <td class="text-end pe-3 fw-semibold"><?= number_format($thread['total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php /* Top 5 users by threads and replies written, with a role badge. */ ?>
    <div class="col-12 col-xl-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-3 fw-semibold">
                <i class="bi bi-person-lines-fill me-1"></i>
                Most active users
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>User</th>
                            <th class="text-end pe-3">Posts</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($topUsers === []): ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">No users yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($topUsers as $index => $user): ?>
                            <tr>
                                <td class="ps-3 text-muted"><?= $index + 1 ?></td>
                                <td>
                                    <span class="fw-semibold"><?= e($user['username']) ?></span>
                                    <span class="badge <?= e($roleBadge($user['role'])) ?> ms-1">
                                        <?= e($user['role']) ?>
                                    </span>
                                    <div class="text-muted small">
                                        <?= number_format($user['threads']) ?> threads &middot;
                                        <?= number_format($user['replies']) ?> replies
                                    </div>
                                </td>
                                <td class="text-end pe-3 fw-semibold"><?= number_format($user['total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php /* Chart.js from a CDN, and the code that draws both charts from the PHP data. */ ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
(() => {
    // The page still works without charts if the CDN cannot be reached.
    if (typeof Chart === 'undefined') {
        return;
    }

    const stats = <?= $chartData ?>;
    const navy = '#183059';
    const blue = '#8fb3d3';

    // Line chart: new threads and replies per day.
    new Chart(document.getElementById('activityChart'), {
        type: 'line',
        data: {
            labels: stats.activity.map((row) => row.label),
            datasets: [
                {
                    label: 'Threads',
                    data: stats.activity.map((row) => row.threads),
                    borderColor: navy,
                    backgroundColor: 'rgba(24, 48, 89, 0.12)',
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2,
                    pointRadius: 2,
                },
                {
                    label: 'Replies',
                    data: stats.activity.map((row) => row.replies),
                    borderColor: blue,
                    backgroundColor: 'rgba(143, 179, 211, 0.18)',
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2,
                    pointRadius: 2,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'bottom' },
            },
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true, ticks: { precision: 0 } },
            },
        },
    });

    // Horizontal stacked bar chart: threads and replies per board.
    new Chart(document.getElementById('boardsChart'), {
        type: 'bar',
        data: {
            labels: stats.boards.map((row) => row.name),
            datasets: [
                {
                    label: 'Threads',
                    data: stats.boards.map((row) => row.threads),
                    backgroundColor: navy,
                    borderRadius: 3,
                },
                {
                    label: 'Replies',
                    data: stats.boards.map((row) => row.replies),
                    backgroundColor: blue,
                    borderRadius: 3,
                },
            ],
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' },
            },
            scales: {
                x: { stacked: true, beginAtZero: true, ticks: { precision: 0 } },
                y: { stacked: true, grid: { display: false } },
            },
        },
    });
})();
</script>
