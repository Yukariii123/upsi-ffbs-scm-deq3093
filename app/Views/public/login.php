<?= $this->extend('layouts/portal') ?>
<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= esc(base_url('assets/css/public.css'), 'attr') ?>">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<section id="authView">
    <div class="auth-wrap">
        <a class="back-link" href="<?= esc(site_url(), 'attr') ?>">← Back to homepage</a>
        <div class="auth-card">
            <div class="auth-promo">
                <div>
                    <div class="auth-tag"><?= portal_icon('spark', 16) ?> UPSI / Faculty booking</div>
                    <h2>Spaces for great ideas<span>.</span></h2>
                    <p>Access your facility requests, booking history, and administrative decisions.</p>
                </div>
                <div class="auth-promo-bottom">
                    <div><?= portal_icon('shield') ?> Role-based portal access</div>
                    <div><?= portal_icon('calendar') ?> Track every booking request</div>
                    <div><?= portal_icon('check') ?> Clear approval workflow</div>
                </div>
            </div>
            <div class="auth-form-area">
                <div class="eyebrow">Welcome back</div>
                <h1>Sign in to your account</h1>
                <p class="subtitle">Enter your authorised UPSI credentials to access the faculty portal.</p>
                <?= $this->include('layouts/flash') ?>
                <form method="post" action="<?= esc(site_url('login'), 'attr') ?>">
                    <?= csrf_field() ?>
                    <div class="field">
                        <label for="username">Username / Staff ID</label>
                        <input type="text" name="username" id="username" value="<?= esc(session('username') ?? '', 'attr') ?>" autocomplete="username" placeholder="Enter your username" maxlength="64" required>
                    </div>
                    <div class="field">
                        <label for="password">Password</label>
                        <input type="password" name="password" id="password" autocomplete="current-password" placeholder="Enter your password" required>
                    </div>
                    <button class="btn btn-primary btn-block sign-in" type="submit">Sign in <?= portal_icon('arrow', 17) ?></button>
                </form>
                <?php if ($demoAccounts !== []): ?>
                    <form class="demo-box" method="post" action="<?= esc(site_url('login/demo'), 'attr') ?>">
                        <?= csrf_field() ?>
                        <div class="demo-head"><strong>Try a demo account</strong><small>One-click access</small></div>
                        <div class="demo-grid">
                            <?php foreach ($demoAccounts as $account): ?>
                                <button class="demo-user" type="submit" name="username" value="<?= esc($account['username'], 'attr') ?>">
                                    <strong><?= esc($account['role'] === 'Administrator' ? 'En. Razak' : $account['full_name']) ?></strong>
                                    <span><?= esc($account['role'] === 'Administrator' ? 'Administrator' : 'User · ' . explode(' • ', $account['department'])[0]) ?></span>
                                </button>
                            <?php endforeach ?>
                        </div>
                        <p class="prototype-note">Educational prototype for DES3083 (RAD). Demo bookings are shared in this installation.</p>
                    </form>
                <?php endif ?>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
