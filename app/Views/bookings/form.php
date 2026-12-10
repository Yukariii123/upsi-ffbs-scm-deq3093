<?php
use App\Libraries\Schedule;

$faculties = array_column($facilities, 'faculty_name', 'faculty_code');
$selectedFacility = array_column($facilities, null, 'code')[$form['facility']] ?? null;
$open = Schedule::clock(Schedule::OPEN);
$close = Schedule::clock(Schedule::CLOSE);
?>
<?= $this->extend('layouts/portal') ?>
<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= esc(base_url('assets/css/calendar.css'), 'attr') ?>">
<link rel="stylesheet" href="<?= esc(base_url('assets/css/booking.css'), 'attr') ?>">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<header class="page-header">
    <h1 class="page-title"><?= $editing ? 'Edit booking #BK-' . esc($editing['id']) : 'New Booking' ?></h1>
    <p class="page-desc">Choose a facility, find an open day, and book the time you need.</p>
</header>
<form class="booking-form" method="post" action="<?= esc(site_url($editing ? 'bookings/' . $editing['id'] . '/edit' : 'bookings'), 'attr') ?>"
      data-availability-url="<?= esc(site_url('bookings/availability'), 'attr') ?>"
      data-open="<?= Schedule::OPEN ?>" data-close="<?= Schedule::CLOSE ?>" data-step="<?= Schedule::STEP ?>"
      data-edit-id="<?= esc($editing['id'] ?? '', 'attr') ?>">
    <?= csrf_field() ?>
    <section class="panel booking-facility-panel" aria-labelledby="facility-step">
        <div class="panel-header booking-step">
            <span class="booking-step-number" aria-hidden="true">1</span>
            <div><h2 id="facility-step">Choose a facility</h2><p>Filter by faculty or pick any facility.</p></div>
        </div>
        <div class="booking-fields">
            <div class="field" id="faculty-field" hidden>
                <label for="booking-faculty">Faculty</label>
                <select id="booking-faculty">
                    <option value="">All UPSI faculties</option>
                    <?php foreach ($faculties as $code => $name): ?>
                        <option value="<?= esc($code, 'attr') ?>"><?= esc($code . ' — ' . $name) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="field">
                <label for="booking-facility">Facility <span aria-hidden="true">*</span></label>
                <select name="facility" id="booking-facility" aria-describedby="facility-spec" required>
                    <option value="">Select a facility</option>
                    <?php foreach ($facilities as $room): ?>
                        <option value="<?= esc($room['code'], 'attr') ?>" <?= $form['facility'] === $room['code'] ? 'selected' : '' ?>
                                data-faculty="<?= esc($room['faculty_code'], 'attr') ?>"
                                data-details="<?= esc($room['campus'] . ' · ' . $room['capacity'], 'attr') ?>">
                            <?= esc($room['name']) ?>
                        </option>
                    <?php endforeach ?>
                </select>
                <p class="field-helper" id="facility-spec"><?= $selectedFacility ? esc($selectedFacility['campus'] . ' · ' . $selectedFacility['capacity']) : 'Select a facility to see its location and capacity.' ?></p>
            </div>
        </div>
    </section>

    <?= $this->include('bookings/availability') ?>

    <section class="panel booking-details-panel" aria-labelledby="details-step">
        <div class="panel-header booking-step">
            <span class="booking-step-number" aria-hidden="true">3</span>
            <div><h2 id="details-step">Review your request</h2><p>Confirm the date, time, and purpose.</p></div>
        </div>
        <div class="booking-fields">
            <div class="field">
                <label for="booking-date">Booking date <span aria-hidden="true">*</span></label>
                <input type="date" name="date" id="booking-date" value="<?= esc($form['date'], 'attr') ?>"
                       min="<?= $earliest->format('Y-m-d') ?>" max="9999-12-31" data-today="<?= $today->format('Y-m-d') ?>"
                       aria-describedby="booking-notice" required>
                <p class="field-helper" id="booking-notice">Leave two full days before your booking. Earliest date: <strong><?= $earliest->format('j M Y') ?></strong>.</p>
            </div>
            <div class="booking-time-fields">
                <div class="field">
                    <label for="booking-start">Start time <span aria-hidden="true">*</span></label>
                    <input type="time" name="start" id="booking-start" value="<?= esc($form['start'], 'attr') ?>"
                           min="<?= $open ?>" max="<?= Schedule::clock(Schedule::CLOSE - Schedule::STEP) ?>" step="<?= 60 * Schedule::STEP ?>" aria-describedby="booking-hours booking-range-status" required>
                </div>
                <div class="field">
                    <label for="booking-end">End time <span aria-hidden="true">*</span></label>
                    <input type="time" name="end" id="booking-end" value="<?= esc($form['end'], 'attr') ?>"
                           min="<?= Schedule::clock(Schedule::OPEN + Schedule::STEP) ?>" max="<?= $close ?>" step="<?= 60 * Schedule::STEP ?>" aria-describedby="booking-hours booking-range-status" required>
                </div>
            </div>
            <p class="field-helper" id="booking-hours"><?= $open ?>–<?= $close ?> campus time, in <?= Schedule::STEP ?>-minute increments.</p>
            <p class="booking-range-status" id="booking-range-status" role="status" hidden></p>
            <div class="field">
                <div class="field-heading"><label for="booking-purpose">Purpose <span aria-hidden="true">*</span></label>
                    <span class="field-helper" id="purpose-counter"><?= mb_strlen($form['purpose']) ?> / 200</span></div>
                <textarea id="booking-purpose" name="purpose" maxlength="200" rows="3" aria-describedby="purpose-counter" placeholder="What will you use the facility for?" required><?= esc($form['purpose']) ?></textarea>
            </div>
            <div class="form-buttons">
                <button class="btn btn-primary" type="submit"><?= $editing ? 'Save changes' : 'Submit booking' ?></button>
                <?php if ($editing): ?><a class="btn btn-outline" href="<?= esc(site_url('bookings'), 'attr') ?>">Cancel</a><?php endif ?>
            </div>
        </div>
        <p class="form-note"><?= $editing ? 'Only your own pending requests can be edited.' : 'Your request will be pending until an administrator reviews it.' ?></p>
    </section>
</form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script type="module" src="<?= esc(base_url('assets/js/bookings.js'), 'attr') ?>"></script>
<?= $this->endSection() ?>
