<?php
use App\Libraries\Schedule;

$isAdmin = $approvalView !== null;
$isQueue = $approvalView === 'queue';
$route = site_url($isAdmin ? 'approvals' : 'bookings');
$title = match ($approvalView) {
    'queue' => 'Pending requests',
    'history' => 'Finalised requests',
    default => 'Your requests',
};
$description = match ($approvalView) {
    'queue' => 'Approve or reject pending requests. Rejections require a reason and decisions are final.',
    'history' => 'Look up approved and rejected requests, and open slips for approved bookings.',
    default => 'All requests submitted under your account.',
};
$empty = 'No booking records match your filters.';
if ($isAdmin) {
    $filters = array_filter(
        ['q' => $search, 'faculty' => $faculty, 'status' => $status, 'sort' => $sort === 'newest' ? '' : $sort],
        static fn ($value) => $value !== ''
    );
    $viewParams = $isQueue ? [] : ['view' => 'history'];
    $resetUrl = $route . ($isQueue ? '' : '?view=history');
    $pageQuery = static fn (int $page): string => '?' . http_build_query($viewParams + $filters + ['page' => $page]);
    if ($search === '' && $faculty === '' && $status === '') {
        $empty = $isQueue ? 'No requests are waiting for approval.' : 'No requests have been decided yet.';
    }
}
?>
<section class="panel table-panel" <?= $isAdmin ? 'id="approval-results"' : '' ?>>
    <div class="table-heading">
        <div>
            <h2><?= esc($title) ?></h2>
            <p><?= esc($description) ?></p>
        </div>
        <form class="table-filters" method="get" action="<?= esc($route, 'attr') ?>">
            <?php if ($approvalView === 'history'): ?>
                <input type="hidden" name="view" value="history">
            <?php endif ?>
            <input class="filter-input" type="search" name="q" value="<?= esc($search, 'attr') ?>" maxlength="100" placeholder="Search requests…" aria-label="Search requests">
            <?php if ($isAdmin): ?>
                <select class="filter-select" name="faculty" aria-label="Filter by faculty">
                    <option value="">All faculties</option>
                    <?php foreach ($faculties as $code => $name): ?>
                        <option value="<?= esc($code, 'attr') ?>" <?= $faculty === $code ? 'selected' : '' ?>><?= esc($code) ?></option>
                    <?php endforeach ?>
                </select>
            <?php endif ?>
            <?php if (! $isQueue): ?>
                <select class="filter-select" name="status" aria-label="Filter by status">
                    <option value=""><?= $isAdmin ? 'All decisions' : 'All statuses' ?></option>
                    <?php foreach ($statuses as $option): ?>
                        <option value="<?= esc($option, 'attr') ?>" <?= $option === $status ? 'selected' : '' ?>><?= esc($option) ?></option>
                    <?php endforeach ?>
                </select>
            <?php endif ?>
            <?php if ($isAdmin): ?>
                <select class="filter-select" name="sort" aria-label="Sort requests">
                    <?php foreach ($sortOptions as $key => [$label]): ?>
                        <option value="<?= esc($key, 'attr') ?>" <?= $key === $sort ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach ?>
                </select>
            <?php endif ?>
            <button class="btn btn-outline btn-sm" type="submit">Apply</button>
            <?php if ($isAdmin && $filters !== []): ?>
                <a class="btn btn-outline btn-sm" href="<?= esc($resetUrl, 'attr') ?>">Reset</a>
            <?php endif ?>
        </form>
    </div>
    <div class="table-scroll" tabindex="0" role="region" aria-label="<?= esc($title, 'attr') ?>">
        <table class="data-table">
            <thead><tr>
                <th scope="col">Reference</th>
                <?php if ($isAdmin): ?><th scope="col">Requested by</th><?php endif ?>
                <th scope="col">Facility &amp; purpose</th><th scope="col">Date &amp; time</th>
                <th scope="col">Status</th><th scope="col"><?= $isQueue ? 'Decision' : 'Actions' ?></th>
            </tr></thead>
            <tbody>
                <?php if ($records === []): ?><tr><td class="empty-state" colspan="<?= $isAdmin ? 6 : 5 ?>"><?= esc($empty) ?></td></tr><?php endif ?>
                <?php foreach ($records as $booking): ?>
                    <tr>
                        <td class="font-mono"><a class="booking-reference" href="<?= esc(site_url('bookings/' . $booking['id']), 'attr') ?>">#BK-<?= esc($booking['id']) ?></a></td>
                        <?php if ($isAdmin): ?>
                            <td><strong><?= esc($booking['requester_name']) ?></strong><small>Filed: <?= esc(substr($booking['created_at'], 0, 16)) ?></small></td>
                        <?php endif ?>
                        <td><strong><?= esc($booking['facility_name']) ?></strong><small><?= esc($booking['purpose']) ?></small></td>
                        <td class="font-mono"><time datetime="<?= esc($booking['booking_date'], 'attr') ?>"><?= esc($booking['booking_date']) ?></time>
                            <small><?= esc(Schedule::label($booking['starts_at'], $booking['ends_at'])) ?></small></td>
                        <td><?php require __DIR__ . '/status.php' ?></td>
                        <td>
                            <div class="row-actions">
                                <?php if ($booking['status'] === 'Approved'): ?>
                                    <a class="table-action" href="<?= esc(site_url('bookings/' . $booking['id'] . '/slip'), 'attr') ?>">Slip</a>
                                <?php endif ?>
                                <?php if ($booking['status'] !== 'Pending'): ?>
                                    <span class="locked"><?= $isAdmin ? 'Finalised' : 'Locked' ?></span>
                                <?php elseif ($isAdmin): ?>
                                    <form method="post" action="<?= esc(site_url('approvals/' . $booking['id'] . '/decision') . $pageQuery($currentPage), 'attr') ?>">
                                        <?= csrf_field() ?>
                                        <button class="table-action accept" type="submit" name="decision" value="Approved">Approve</button>
                                    </form>
                                    <a class="table-action danger" href="<?= esc(site_url('approvals/' . $booking['id'] . '/reject') . $pageQuery($currentPage), 'attr') ?>">Reject</a>
                                <?php else: ?>
                                    <a class="table-action" href="<?= esc(site_url('bookings/new'), 'attr') ?>?edit=<?= esc($booking['id'], 'attr') ?>">Edit</a>
                                    <form method="post" action="<?= esc(site_url('bookings/' . $booking['id'] . '/delete'), 'attr') ?>" data-confirm-delete>
                                        <?= csrf_field() ?>
                                        <button class="table-action danger" type="submit">Delete</button>
                                    </form>
                                <?php endif ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php if ($isAdmin && $records !== []): ?>
        <footer class="table-footer">
            <p>Showing <?= $offset + 1 ?>–<?= $offset + count($records) ?> of <?= $total ?> requests</p>
            <?php if ($lastPage > 1): ?>
                <nav class="table-pagination" aria-label="Request pages">
                    <?php if ($currentPage > 1): ?>
                        <a class="btn btn-outline btn-sm" rel="prev" href="<?= esc($route . $pageQuery($currentPage - 1) . '#approval-results', 'attr') ?>">Previous</a>
                    <?php else: ?>
                        <button class="btn btn-outline btn-sm" type="button" disabled>Previous</button>
                    <?php endif ?>
                    <span>Page <?= $currentPage ?> of <?= $lastPage ?></span>
                    <?php if ($currentPage < $lastPage): ?>
                        <a class="btn btn-outline btn-sm" rel="next" href="<?= esc($route . $pageQuery($currentPage + 1) . '#approval-results', 'attr') ?>">Next</a>
                    <?php else: ?>
                        <button class="btn btn-outline btn-sm" type="button" disabled>Next</button>
                    <?php endif ?>
                </nav>
            <?php endif ?>
        </footer>
    <?php endif ?>
</section>
