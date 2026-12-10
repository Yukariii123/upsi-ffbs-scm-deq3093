<?php
use App\Libraries\Schedule;
use App\Models\BookingModel;

$reason = old('rejection_reason', '', false);
$maxLength = BookingModel::REJECTION_REASON_MAX_LENGTH;
?>
<?= $this->extend('layouts/portal') ?>
<?= $this->section('content') ?>
<div class="workspace-pane">
    <header class="page-header">
        <h1 class="page-title">Reject booking #BK-<?= esc($booking['id']) ?></h1>
        <p class="page-desc">This decision is final. The requester can read your reason on the booking details page.</p>
    </header>
    <section class="panel rejection-panel" aria-labelledby="rejection-booking">
        <div class="panel-header">
            <div>
                <h2 id="rejection-booking"><?= esc($booking['facility_name']) ?></h2>
                <p><?= esc($booking['requester_name']) ?> · <?= esc($booking['booking_date'] . ' · ' . Schedule::label($booking['starts_at'], $booking['ends_at'])) ?></p>
            </div>
        </div>
        <form class="panel-body" method="post" action="<?= esc($action, 'attr') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="decision" value="Rejected">
            <div class="field">
                <label for="rejection-reason">Rejection reason <span aria-hidden="true">*</span></label>
                <textarea id="rejection-reason" name="rejection_reason" maxlength="<?= $maxLength ?>" rows="3"
                          aria-describedby="rejection-reason-hint" required><?= esc(is_string($reason) ? $reason : '') ?></textarea>
                <p id="rejection-reason-hint" class="field-helper">Explain why the booking was rejected in up to <?= $maxLength ?> characters.</p>
            </div>
            <div class="form-buttons">
                <a class="btn btn-outline" href="<?= esc($back, 'attr') ?>">Cancel</a>
                <button class="btn btn-danger" type="submit">Reject booking</button>
            </div>
        </form>
    </section>
</div>
<?= $this->endSection() ?>
