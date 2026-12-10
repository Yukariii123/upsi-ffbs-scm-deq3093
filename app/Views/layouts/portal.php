<?php
$isSignedIn = isset($user);
if ($isSignedIn) {
    $isAdmin = $user['role'] === 'Administrator';
    $roleLabel = $isAdmin ? 'Administrator' : 'Faculty user';
    $words = preg_split('/\s+/u', trim($user['full_name']));
    $initials = mb_strtoupper(count($words) > 1
        ? mb_substr($words[0], 0, 1) . mb_substr(end($words), 0, 1)
        : mb_substr($words[0], 0, 2));
    $nav = [
        ['Overview', 'overview', 'grid', null],
        ...($isAdmin ? [
            ['Booking approvals', 'approvals', 'file', $counts['Pending']],
        ] : [
            ['New booking', 'bookings/new', 'plus', null],
            ['Booking history', 'bookings', 'file', $counts['Total']],
        ]),
        ['Availability calendar', 'calendar', 'calendar', null],
        ['Facility directory', 'facilities', 'building', null],
        ['Policies & rules', 'policies', 'file', null],
    ];
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#ffffff">
    <meta name="description" content="Universiti Pendidikan Sultan Idris faculty facility bookings, availability and approvals.">
    <title><?= esc($page) ?> | UPSI Facilities</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&amp;family=IBM+Plex+Mono:wght@400;500;600&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/portal.css'), 'attr') ?>">
    <?= $this->renderSection('head') ?>
</head>
<body>
    <?= $this->include('layouts/icons') ?>
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="topbar">
        <div class="topbar-inner">
            <a class="brand" href="<?= esc(site_url($isSignedIn ? 'overview' : ''), 'attr') ?>" aria-label="UPSI Facilities home">
                <span class="brand-mark">U<b>.</b></span>
                <span class="brand-copy"><strong>UPSI Facilities</strong><span>Faculty booking portal</span></span>
            </a>
            <?php if ($isSignedIn): ?>
                <div class="topbar-right">
                    <form method="post" action="<?= esc(site_url('logout'), 'attr') ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-outline btn-sm" type="submit"><?= portal_icon('log-out', 16) ?> Log out</button>
                    </form>
                </div>
            <?php else: ?>
                <nav class="topbar-nav" aria-label="Primary navigation">
                    <a href="<?= esc(site_url(), 'attr') ?>" <?= $page === 'Home' ? 'aria-current="page"' : '' ?>>Home</a>
                    <a href="<?= esc(site_url(), 'attr') ?>#facilities">Facilities</a>
                    <a href="<?= esc(site_url(), 'attr') ?>#how-it-works">How it works</a>
                </nav>
                <div class="topbar-right header-public">
                    <a class="btn btn-outline btn-sm" href="<?= esc(site_url('login'), 'attr') ?>">Sign in</a>
                    <a class="btn btn-primary btn-sm" href="<?= esc(site_url('login'), 'attr') ?>">Booking portal <?= portal_icon('arrow', 15) ?></a>
                </div>
            <?php endif ?>
        </div>
    </header>

    <?php if ($isSignedIn): ?>
        <div id="appShell">
            <aside class="sidebar" aria-label="Workspace sidebar">
                <div class="sidebar-user">
                    <div class="sidebar-avatar" aria-hidden="true"><?= esc($initials) ?></div>
                    <strong><?= esc($user['full_name']) ?></strong>
                    <p><?= esc($user['department']) ?></p>
                    <span class="role-tag"><?= esc($roleLabel) ?></span>
                </div>
                <p class="sidebar-section-label">Workspace</p>
                <nav class="sidebar-nav" aria-label="Workspace navigation">
                    <?php foreach ($nav as [$label, $route, $icon, $count]): ?>
                        <a href="<?= esc(site_url($route), 'attr') ?>" <?= $label === $page ? 'aria-current="page"' : '' ?>>
                            <?= portal_icon($icon) ?> <?= esc($label) ?>
                            <?php if ($count !== null): ?><span class="nav-count"><?= $count ?></span><?php endif ?>
                        </a>
                    <?php endforeach ?>
                </nav>
                <div class="sidebar-lower">DES3083 · Group 5 (RAD)<br>Faculty Facility Booking System</div>
            </aside>
            <main id="main-content" class="workspace" tabindex="-1">
                <div class="workspace-topline">
                    <div class="breadcrumb">UPSI Facilities <?= portal_icon('chevron', 13) ?> <b><?= esc($page) ?></b></div>
                    <time class="today-pill" datetime="<?= date('Y-m-d') ?>"><?= portal_icon('calendar', 14) ?> <?= date('j M Y') ?></time>
                </div>
                <?= $this->include('layouts/flash') ?>
                <?= $this->renderSection('content') ?>
            </main>
        </div>
    <?php else: ?>
        <main id="main-content" tabindex="-1"><?= $this->renderSection('content') ?></main>
    <?php endif ?>
    <footer class="site-footer">
        <div><span>© UPSI Faculty Facility Booking System · DES3083 Group 5 (RAD)</span><span>Academic prototype · 2026/2027</span></div>
    </footer>
    <?= $this->renderSection('scripts') ?>
</body>
</html>
