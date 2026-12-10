<?php
$isAdmin = $user['role'] === 'Administrator';
$firstName = explode(' ', $user['full_name'], 2)[0];
$bookingRoute = $isAdmin ? 'approvals' : 'bookings';
$metrics = [
    'Total'    => ['Total bookings', 'All requests in scope', 'file'],
    'Pending'  => ['Pending review', 'Awaiting a decision', 'clock'],
    'Approved' => ['Approved', 'Finalised successfully', 'check'],
    'Rejected' => ['Rejected', 'Finalised requests', 'shield'],
];
?>
<?= $this->extend('layouts/portal') ?>
<?= $this->section('content') ?>
<div class="workspace-pane">
    <section class="dashboard-hero">
        <div>
            <div class="eyebrow">Your workspace at a glance</div>
            <h1><?= esc($isAdmin ? "Ready to review, {$firstName}?" : "Welcome back, {$firstName}.") ?></h1>
            <p><?= $isAdmin ? 'Stay on top of incoming facility requests and keep your approval queue moving.' : 'Here is what is happening with your facility bookings. Pick up right where you left off.' ?></p>
        </div>
        <a class="btn" href="<?= esc(site_url($isAdmin ? $bookingRoute : 'bookings/new'), 'attr') ?>">
            <?= portal_icon($isAdmin ? 'file' : 'plus', 17) ?> <?= $isAdmin ? 'Review requests' : 'New booking' ?>
        </a>
    </section>
    <div class="metrics-grid" aria-label="Booking totals">
        <?php foreach ($metrics as $status => [$label, $help, $icon]): ?>
            <article class="metric-card">
                <div class="metric-top"><span class="metric-label"><?= esc($label) ?></span><div class="metric-icon"><?= portal_icon($icon, 17) ?></div></div>
                <div class="metric-number"><?= $counts[$status] ?></div><div class="metric-help"><?= esc($help) ?></div>
            </article>
        <?php endforeach ?>
    </div>
    <div class="dashboard-grid">
        <section class="panel">
            <div class="panel-header">
                <div><h2>Recent requests</h2><p><?= $isAdmin ? 'Latest requests across faculties' : 'Latest requests from your account' ?></p></div>
                <a class="inline-link" href="<?= esc(site_url($bookingRoute), 'attr') ?>">View all <?= portal_icon('arrow', 14) ?></a>
            </div>
            <div class="recent-list">
                <?php if ($recent === []): ?><p class="empty-state">No booking requests yet.</p><?php endif ?>
                <?php foreach ($recent as $booking): ?>
                    <a class="recent-item recent-link" href="<?= esc(site_url('bookings/' . $booking['id']), 'attr') ?>">
                        <span class="recent-icon"><?= portal_icon('building', 20) ?></span>
                        <div class="recent-main">
                            <strong><?= esc(preg_replace('/^\[[^\]]+\]\s*/', '', $booking['facility_name'])) ?></strong>
                            <small>#BK-<?= esc($booking['id']) ?> · <?= esc($booking['booking_date']) ?><?= $isAdmin ? ' · ' . esc($booking['requester_name']) : '' ?></small>
                        </div>
                        <?php require APPPATH . 'Views/bookings/status.php' ?>
                        <span class="recent-action"><?= portal_icon('chevron', 15) ?></span>
                    </a>
                <?php endforeach ?>
            </div>
        </section>
        <div class="dashboard-side">
            <section class="panel" aria-labelledby="booking-decisions-title">
                <div class="panel-header">
                    <div>
                        <h2 id="booking-decisions-title">Booking decisions</h2>
                        <p><?= $isAdmin ? 'Recent approvals and rejections across faculties' : 'Recent approvals and rejections for your requests' ?></p>
                    </div>
                    <?= portal_icon('clock', 17) ?>
                </div>
                <?php if ($decisions === []): ?>
                    <p class="empty-state">No decisions yet. Approved and rejected requests will appear here.</p>
                <?php else: ?>
                    <ul class="recent-list decision-list" role="list">
                        <?php foreach ($decisions as $booking): ?>
                            <?php $decidedAt = $booking['decided_at'] === null ? null : new DateTimeImmutable($booking['decided_at']); ?>
                            <li class="decision-item">
                                <a class="recent-item decision-link" href="<?= esc(site_url('bookings/' . $booking['id']), 'attr') ?>">
                                    <div class="recent-main">
                                        <div class="decision-meta">
                                            <?php require APPPATH . 'Views/bookings/status.php' ?>
                                            <span>#BK-<?= esc($booking['id']) ?></span>
                                        </div>
                                        <strong><?= esc(preg_replace('/^\[[^\]]+\]\s*/', '', $booking['facility_name'])) ?></strong>
                                        <small>
                                            <?php if ($decidedAt !== null): ?>
                                                <time datetime="<?= esc($decidedAt->format(DATE_ATOM), 'attr') ?>"><?= esc($decidedAt->format('j M Y, g:i a')) ?></time>
                                            <?php else: ?>
                                                Decision date unavailable
                                            <?php endif ?>
                                        </small>
                                    </div>
                                    <?= portal_icon('chevron', 16) ?>
                                </a>
                            </li>
                        <?php endforeach ?>
                    </ul>
                <?php endif ?>
            </section>
            <aside class="tip-panel">
                <h2>Looking for a facility?</h2><p>Browse the spaces and check their locations, capacity, and equipment.</p>
                <a class="inline-link" href="<?= esc(site_url('facilities'), 'attr') ?>">Open directory <?= portal_icon('arrow', 14) ?></a>
            </aside>
        </div>
    </div>
    <section class="panel availability-teaser">
        <div><div class="eyebrow">Plan your next session</div><h2>Find a free room, without the guesswork.</h2><p>Check the availability calendar across all faculty facilities.</p></div>
        <div class="availability-teaser-metrics">
            <div><strong><?= $availability['Available'] ?></strong><span>Free 15-min blocks today</span></div>
            <div><strong><?= $availability['Booked'] ?></strong><span>Booked 15-min blocks today</span></div>
            <a class="btn btn-primary btn-sm" href="<?= esc(site_url('calendar'), 'attr') ?>">Open calendar <?= portal_icon('arrow', 14) ?></a>
        </div>
    </section>
</div>
<?= $this->endSection() ?>
