<?= $this->extend('layouts/portal') ?>
<?= $this->section('content') ?>
<div class="workspace-pane">
    <header class="page-header">
        <h1 class="page-title">Facility directory</h1>
        <p class="page-desc">Explore teaching and collaboration spaces across the UPSI campuses.</p>
    </header>
    <section class="panel">
        <div class="panel-header"><div><h2>Spaces across campus</h2><p>Browse capacity, locations, and equipment.</p></div>
            <span class="form-badge"><?= sprintf('%02d', count($facilities)) ?> facilities</span></div>
        <div class="catalog-grid">
            <?php if ($facilities === []): ?><p class="empty-state">No facilities are listed yet.</p><?php endif ?>
            <?php foreach ($facilities as $room): ?>
                <article class="catalog-card">
                    <div>
                        <div class="catalog-tag"><?= esc($room['code'] . ' · ' . $room['faculty_code']) ?></div>
                        <h3><?= esc(preg_replace('/^\[[^\]]+\]\s*/', '', $room['name'])) ?></h3><p><?= esc($room['equipment']) ?></p>
                    </div>
                    <div class="catalog-card-bottom"><span><?= esc($room['campus']) ?></span><strong><?= esc($room['capacity']) ?></strong></div>
                </article>
            <?php endforeach ?>
        </div>
    </section>
</div>
<?= $this->endSection() ?>
