<?php
use App\Libraries\Schedule;

$dayKey = $selected->format('Y-m-d');
$url = static fn ($date) => site_url('calendar') . '?' . http_build_query(array_filter([
    'date' => $date, 'faculty' => $faculty, 'facility' => $facility,
]));
$stateLabels = ['Available' => 'Available', 'Booked' => 'Booked', 'Pending' => 'Pending request'];
?>
<?= $this->extend('layouts/portal') ?>
<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= esc(base_url('assets/css/calendar.css'), 'attr') ?>">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="workspace-pane">
    <div class="calendar-toolbar">
        <div>
            <h1 class="page-title">Facility calendar</h1>
            <p class="page-desc">Compare open and occupied time ranges across facilities.</p>
        </div>
        <form class="calendar-filters" method="get" action="<?= esc(site_url('calendar'), 'attr') ?>">
            <input type="hidden" name="date" value="<?= esc($dayKey, 'attr') ?>">
            <div class="calendar-filter">
                <label for="calendar-faculty">Faculty</label>
                <select id="calendar-faculty" name="faculty">
                    <option value="">All faculties</option>
                    <?php foreach ($faculties as $code => $name): ?>
                        <option value="<?= esc($code, 'attr') ?>" <?= $faculty === $code ? 'selected' : '' ?>><?= esc($code) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="calendar-filter">
                <label for="calendar-facility">Facility</label>
                <select id="calendar-facility" name="facility">
                    <option value="">All facilities (<?= count($roomOptions) ?>)</option>
                    <?php foreach ($roomOptions as $code => $room): ?>
                        <option value="<?= esc($code, 'attr') ?>" <?= $facility === $code ? 'selected' : '' ?>>
                            <?= esc(preg_replace('/^\[[^\]]+\]\s*/', '', $room['name'])) ?>
                        </option>
                    <?php endforeach ?>
                </select>
            </div>
            <button class="btn btn-outline" type="submit">Apply filters</button>
        </form>
    </div>
    <div class="cal-shell">
        <section class="cal-card" aria-label="Monthly facility calendar">
            <div class="cal-head">
                <div><h2><?= esc($month->format('F Y')) ?></h2><p>Availability is counted in 15-minute blocks</p></div>
                <div class="cal-month-actions">
                    <a class="cal-today" href="<?= esc($url($today->format('Y-m-d')), 'attr') ?>">Today</a>
                    <a class="cal-nav" href="<?= esc($url($month->modify('-1 month')->format('Y-m-d')), 'attr') ?>" aria-label="Previous month">‹</a>
                    <a class="cal-nav" href="<?= esc($url($month->modify('+1 month')->format('Y-m-d')), 'attr') ?>" aria-label="Next month">›</a>
                </div>
            </div>
            <div class="cal-weekdays" aria-hidden="true">
                <?php foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $weekday): ?><span><?= $weekday ?></span><?php endforeach ?>
            </div>
            <div class="cal-days">
                <?php foreach ($days as $date => ['day' => $day, 'counts' => $daily]): ?>
                    <?php
                    $bookable = $day >= $earliest;
                    $dayStatus = $bookable
                        ? "{$daily['Available']} available, {$daily['Booked']} booked, {$daily['Pending']} requested"
                        : ($day < $today ? 'Past date' : 'Too soon to book');
                    ?>
                    <a class="cal-day<?= $date === $dayKey ? ' is-selected' : '' ?><?= $day == $today ? ' is-today' : '' ?><?= $day->format('m') !== $month->format('m') ? ' is-other' : '' ?><?= ! $bookable ? ' is-unbookable' : '' ?>"
                       href="<?= esc($url($date), 'attr') ?>" <?= $date === $dayKey ? 'aria-current="date"' : '' ?>
                       aria-label="<?= esc($day->format('l, j F Y') . ', ' . $dayStatus, 'attr') ?>">
                        <span class="cal-number"><?= esc($day->format('j')) ?></span>
                        <?php if ($bookable): ?>
                            <span class="cal-dot-row" aria-hidden="true">
                                <?php foreach ($daily as $state => $count): ?>
                                    <?php if ($count > 0): ?><i class="cal-dot <?= esc(strtolower($state), 'attr') ?>"></i><?php endif ?>
                                <?php endforeach ?>
                            </span>
                            <span class="cal-day-count"><?= $daily['Available'] ?> free</span>
                        <?php endif ?>
                    </a>
                <?php endforeach ?>
            </div>
            <div class="cal-foot">
                <?php foreach ($stateLabels as $state => $label): ?><span class="cal-key <?= esc(strtolower($state), 'attr') ?>"><i></i><?= esc($label) ?></span><?php endforeach ?>
            </div>
        </section>
        <section class="cal-card" aria-label="Selected day availability">
            <div class="cal-head">
                <div><h2><?= esc($selected->format('l, j F')) ?></h2><p><?= count($rooms) ?> facilities · 08:00–18:00</p></div>
                <?= portal_icon('calendar', 21) ?>
            </div>
            <div class="cal-summary">
                <?php foreach ($days[$dayKey]['counts'] as $state => $count): ?>
                    <div class="cal-summary-card <?= esc(strtolower($state), 'attr') ?>"><strong><?= $count ?></strong><span><?= esc($state === 'Pending' ? 'Requested' : $state) ?></span></div>
                <?php endforeach ?>
            </div>
            <div class="cal-day-list">
                <?php if ($rooms === []): ?><p class="empty-state">No facilities match these filters.</p><?php endif ?>
                <?php foreach ($rooms as $room): ?>
                    <?php $timeline = $selectedPeriods[$room['code']]; ?>
                    <article class="cal-room">
                        <div class="cal-room-top">
                            <div><h3 class="cal-room-title"><?= esc(preg_replace('/^\[[^\]]+\]\s*/', '', $room['name'])) ?></h3>
                                <p class="cal-room-code"><?= esc($room['code'] . ' · ' . $room['capacity']) ?></p></div>
                            <span class="cal-room-kpi"><?= $timeline['counts']['Available'] ?> free blocks</span>
                        </div>
                        <div class="cal-slots">
                            <?php foreach ($timeline['periods'] as ['start' => $start, 'end' => $end, 'state' => $state]): ?>
                                <?php
                                $mayBook = $state === 'Available' && $selected >= $earliest && $user['role'] === 'User';
                                $label = $state === 'Available' && $selected < $earliest ? 'Free · not bookable' : $stateLabels[$state];
                                $startTime = Schedule::clock($start);
                                $endTime = Schedule::clock($end);
                                $time = Schedule::label($startTime, $endTime);
                                ?>
                                <?php if ($mayBook): ?>
                                    <a class="cal-slot available" href="<?= esc(site_url('bookings/new') . '?' . http_build_query([
                                        'facility' => $room['code'], 'date' => $dayKey, 'start' => $startTime, 'end' => $endTime,
                                    ]), 'attr') ?>"
                                       aria-label="<?= esc($room['code'] . ' ' . $time . ' available, select this range', 'attr') ?>">
                                        <span><?= esc($time) ?></span><small>Available · select range</small>
                                    </a>
                                <?php else: ?>
                                    <div class="cal-slot <?= esc(strtolower($state), 'attr') ?>"><span><?= esc($time) ?></span><small><?= esc($label) ?></small></div>
                                <?php endif ?>
                            <?php endforeach ?>
                        </div>
                    </article>
                <?php endforeach ?>
            </div>
            <p class="cal-notice">Leave two full days before your booking. The earliest date you can book is <?= $earliest->format('j M Y') ?>.</p>
        </section>
    </div>
</div>
<?= $this->endSection() ?>
