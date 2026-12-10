<?= $this->extend('layouts/portal') ?>
<?= $this->section('content') ?>
<div class="workspace-pane">
    <header class="page-header"><h1 class="page-title">Booking approvals</h1><p class="page-desc">Review faculty requests and look up past decisions.</p></header>
    <?= $this->include('bookings/metrics') ?>
    <nav class="approval-views" aria-label="Approval views">
        <a class="btn btn-outline btn-sm" href="<?= esc(site_url('approvals'), 'attr') ?>" <?= $approvalView === 'queue' ? 'aria-current="page"' : '' ?>>Approval queue</a>
        <a class="btn btn-outline btn-sm" href="<?= esc(site_url('approvals') . '?view=history', 'attr') ?>" <?= $approvalView === 'history' ? 'aria-current="page"' : '' ?>>Decision history</a>
    </nav>
    <?= $this->include('bookings/table') ?>
</div>
<?= $this->endSection() ?>
