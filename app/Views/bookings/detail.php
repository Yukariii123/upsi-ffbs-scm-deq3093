<?php
use App\Libraries\Schedule;

$bookingUrl = site_url('bookings/' . $booking['id']);
[$back, $backLabel] = match (true) {
    $user['role'] !== 'Administrator' => ['bookings', 'Booking history'],
    $booking['status'] === 'Pending' => ['approvals', 'Approval queue'],
    default => ['approvals?view=history', 'Decision history'],
};
$date = new DateTimeImmutable($booking['booking_date']);
$submittedAt = new DateTimeImmutable($booking['created_at']);
$decidedAt = $booking['decided_at'] === null ? null : new DateTimeImmutable($booking['decided_at']);
?>
<?= $this->extend('layouts/portal') ?>
<?= $this->section('content') ?>
<div class="workspace-pane booking-detail">
    <header>
        <a class="inline-link" href="<?= esc(site_url($back), 'attr') ?>">← <?= esc($backLabel) ?></a>
        <div class="booking-detail-header">
            <div>
                <h1 class="page-title"><?= esc($page) ?></h1>
                <p class="page-desc">
                    <?php require __DIR__ . '/status.php' ?>
                    <?php if ($booking['status'] === 'Pending'): ?>
                        Waiting for an administrator to review this request.
                    <?php endif ?>
                </p>
            </div>
            <?php if ($booking['status'] === 'Approved'): ?>
                <a class="btn btn-primary" href="<?= esc($bookingUrl . '/slip', 'attr') ?>"><?= portal_icon('file', 16) ?> View booking slip</a>
            <?php endif ?>
        </div>
    </header>

    <?php if ($booking['status'] === 'Rejected'): ?>
        <?php $reason = trim($booking['rejection_reason'] ?? ''); ?>
        <section class="panel booking-rejection" aria-labelledby="rejection-heading">
            <h2 id="rejection-heading">Rejection reason</h2>
            <p><?= esc($reason === '' ? 'No reason was recorded for this booking.' : $reason) ?></p>
        </section>
    <?php endif ?>

    <section class="panel" aria-labelledby="booking-details-heading">
        <div class="panel-header"><h2 id="booking-details-heading">Booking details</h2></div>
        <dl class="panel-body booking-facts">
            <div><dt>Facility</dt><dd><?= esc($booking['facility_name']) ?></dd></div>
            <div><dt>Booking date</dt><dd><time datetime="<?= esc($date->format('Y-m-d'), 'attr') ?>"><?= esc($date->format('j M Y')) ?></time></dd></div>
            <div><dt>Time</dt><dd><?= esc(Schedule::label($booking['starts_at'], $booking['ends_at'])) ?></dd></div>
            <div><dt>Campus</dt><dd><?= esc($booking['campus']) ?></dd></div>
            <div><dt>Facility code</dt><dd class="font-mono"><?= esc($booking['facility_code']) ?></dd></div>
            <div><dt>Capacity</dt><dd><?= esc($booking['capacity']) ?></dd></div>
            <div class="booking-fact-wide"><dt>Equipment</dt><dd><?= esc($booking['equipment']) ?></dd></div>
            <div class="booking-fact-wide"><dt>Purpose</dt><dd><?= esc($booking['purpose']) ?></dd></div>
        </dl>
    </section>

    <section class="panel" aria-labelledby="request-heading">
        <div class="panel-header"><h2 id="request-heading">Request information</h2></div>
        <dl class="panel-body booking-facts">
            <div><dt>Requested by</dt><dd><?= esc($booking['requester_name']) ?></dd></div>
            <div><dt>Department</dt><dd><?= esc($booking['requester_department']) ?></dd></div>
            <div><dt>Submitted</dt><dd><time datetime="<?= esc($submittedAt->format(DATE_ATOM), 'attr') ?>"><?= esc($submittedAt->format('j M Y, g:i a')) ?></time></dd></div>
            <?php if ($booking['status'] !== 'Pending'): ?>
                <div>
                    <dt>Decision date</dt>
                    <dd>
                        <?php if ($decidedAt !== null): ?>
                            <time datetime="<?= esc($decidedAt->format(DATE_ATOM), 'attr') ?>"><?= esc($decidedAt->format('j M Y, g:i a')) ?></time>
                        <?php else: ?>
                            Not recorded
                        <?php endif ?>
                    </dd>
                </div>
            <?php endif ?>
        </dl>
    </section>
</div>
<?= $this->endSection() ?>
