<?= $this->extend('layouts/portal') ?>
<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= esc(base_url('assets/css/public.css'), 'attr') ?>">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div id="homeView">
    <section class="hero">
        <div class="home-wrap hero-layout">
            <div class="hero-copy">
                <div class="eyebrow">Universiti Pendidikan Sultan Idris <span class="hero-separator">/</span> FFBS</div>
                <h1>Better spaces.<br><span>Better learning.</span></h1>
                <p class="lede">One simple place to request faculty laboratories, teaching spaces, and meeting rooms across UPSI campuses. Less paperwork, more time for what matters.</p>
                <div class="hero-ctas">
                    <a class="btn btn-primary" href="<?= esc(site_url('login'), 'attr') ?>">Book a facility <?= portal_icon('arrow', 17) ?></a>
                    <a class="btn btn-outline" href="#facilities">Explore facilities <?= portal_icon('chevron', 16) ?></a>
                </div>
                <p class="hero-trust"><?= portal_icon('shield', 17) ?> Designed for UPSI faculty users &amp; administrators</p>
            </div>
            <div class="hero-visual" aria-hidden="true">
                <div class="mock-background"></div>
                <div class="mock-window">
                    <div class="mock-top"><strong><span class="mock-mark">U</span> Booking workspace</strong><div class="dots"><i></i><i></i><i></i></div></div>
                    <div class="mock-content">
                        <div class="mock-header"><div><span class="eyebrow">Seamless workflow</span><h2>New facility request</h2></div><span class="mock-chip">Ready to submit</span></div>
                        <div class="mock-card">
                            <div class="mock-card-icon"><?= portal_icon('building', 21) ?></div>
                            <div class="mock-card-copy"><strong>Software Engineering Lab</strong><span>FSKIK · Campus Sultan Azlan Shah</span></div>
                            <?= portal_icon('check') ?>
                        </div>
                        <div class="mock-card">
                            <div class="mock-card-icon"><?= portal_icon('calendar', 21) ?></div>
                            <div class="mock-card-copy"><strong>Choose a date and time</strong><span>Set the schedule for your request</span></div>
                            <?= portal_icon('chevron') ?>
                        </div>
                        <div class="mock-timeline"><span></span><span></span><span></span></div>
                        <div class="mock-footer"><span>Approval workflow preview</span><strong>Submit request <?= portal_icon('arrow', 13) ?></strong></div>
                    </div>
                </div>
                <div class="floating-note"><?= portal_icon('check') ?> Simple. Organised. Transparent.</div>
            </div>
        </div>
    </section>
    <div class="stat-strip"><div class="stat-strip-inner">
        <?php foreach ([[$facilityCount, 'Faculty facilities'], [$facultyCount, 'Participating faculties'], [$campusCount, 'UPSI campuses']] as [$count, $label]): ?>
            <div class="stat-item"><strong><?= sprintf('%02d', $count) ?></strong><span><?= esc($label) ?></span></div>
        <?php endforeach ?>
    </div></div>
    <section class="home-wrap section-space" id="facilities">
        <div class="section-head">
            <div><div class="eyebrow">Discover your space</div><h2>Facilities that fit your work.</h2><p>From engineering labs to collaborative meeting rooms, find spaces designed for teaching, research, and teamwork.</p></div>
            <a class="btn btn-outline" href="<?= esc(site_url('login'), 'attr') ?>">Browse full directory <?= portal_icon('arrow', 15) ?></a>
        </div>
        <div class="facility-cards">
            <?php foreach ($featured as $index => $facility): ?>
                <article class="home-facility-card">
                    <div class="facility-art v<?= $index + 1 ?>"><span class="art-code"><?= esc($facility['code']) ?></span>
                        <div class="art-icon"><?= portal_icon($index === 2 ? 'users' : 'building', 33) ?></div>
                    </div>
                    <div class="facility-card-body">
                        <div class="meta"><?= esc($facility['faculty_code']) ?> · FACILITY</div>
                        <h3><?= esc(preg_replace('/^\[[^\]]+\]\s*/', '', $facility['name'])) ?></h3>
                        <div class="facility-detail"><?= portal_icon('users', 14) ?> <?= esc($facility['capacity']) ?></div>
                        <div class="facility-detail"><?= portal_icon('pin', 14) ?> <?= esc($facility['campus']) ?></div>
                    </div>
                </article>
            <?php endforeach ?>
        </div>
    </section>
    <section class="section-muted section-space" id="how-it-works">
        <div class="home-wrap">
            <div class="section-head"><div><div class="eyebrow">How it works</div><h2>Three steps. One smooth process.</h2><p>Everything you need to request a facility and follow its approval status, all in one place.</p></div></div>
            <div class="steps">
                <article class="step"><div class="step-num">01</div><h3>Choose your space</h3><p>Browse the facility directory and select a laboratory, teaching room, or meeting space.</p></article>
                <article class="step"><div class="step-num">02</div><h3>Submit a request</h3><p>Select a date and time slot, then describe the purpose of your booking.</p></article>
                <article class="step"><div class="step-num">03</div><h3>Track the outcome</h3><p>Monitor Pending, Approved, and Rejected requests directly from your dashboard.</p></article>
            </div>
        </div>
    </section>
    <section class="home-wrap">
        <div class="cta-band">
            <div><h2>Your next booking starts here.</h2><p>Access the faculty portal and manage your requests in one place.</p></div>
            <a class="btn" href="<?= esc(site_url('login'), 'attr') ?>">Get started <?= portal_icon('arrow', 16) ?></a>
        </div>
    </section>
</div>
<?= $this->endSection() ?>
