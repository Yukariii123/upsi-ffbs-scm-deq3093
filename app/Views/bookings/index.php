<?= $this->extend('layouts/portal') ?>
<?= $this->section('content') ?>
<div class="workspace-pane">
    <header class="page-header"><h1 class="page-title">Booking history</h1><p class="page-desc">Track your facility requests and manage pending bookings.</p></header>
    <?= $this->include('bookings/metrics') ?>
    <?= $this->include('bookings/table') ?>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= esc(base_url('assets/js/booking-history.js'), 'attr') ?>" defer></script>
<?= $this->endSection() ?>
