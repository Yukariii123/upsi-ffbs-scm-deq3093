<?php
use App\Libraries\Schedule;

$reference = '#BK-' . $booking['id'];
$back = site_url('bookings/' . $booking['id']);
$decidedAt = $booking['decided_at'] === null ? null : new DateTimeImmutable($booking['decided_at']);
?>
<!doctype html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($page) ?> | UPSI Facilities</title>
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/portal.css'), 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/slip.css'), 'attr') ?>">
    <script src="<?= esc(base_url('assets/js/slip.js'), 'attr') ?>" defer></script>
</head>
<body>
    <?= $this->include('layouts/icons') ?>
    <main class="slip-page">
        <div class="slip-actions">
            <a class="btn btn-outline" href="<?= esc($back, 'attr') ?>">← Butiran tempahan / Booking details</a>
            <button class="btn btn-primary" type="button" data-print hidden>Cetak Slip / Print</button>
        </div>
        <?= $this->include('layouts/flash') ?>
        <article class="slip">
            <header class="slip-header">
                <div class="brand-mark">U<b>.</b></div>
                <div>
                    <strong>Universiti Pendidikan Sultan Idris</strong>
                    <p>Pusat Pengurusan Akademik &amp; Fasiliti Makmal</p>
                    <p>Kampus Sultan Azlan Shah &amp; Kampus Sultan Abdul Jalil Shah, Tanjong Malim, Perak</p>
                </div>
                <div class="slip-ref"><span>No. rujukan</span><b><?= esc($reference) ?></b></div>
            </header>
            <div class="slip-title">
                <div><h1>Slip Permohonan Tempahan Fasiliti</h1><p lang="en">Faculty Facility Booking Requisition</p></div>
                <div>
                    <span class="status-badge approved">Diluluskan / Approved</span>
                    <p>
                        Tarikh keputusan / Decision date:
                        <?php if ($decidedAt !== null): ?>
                            <time datetime="<?= esc($decidedAt->format(DATE_ATOM), 'attr') ?>"><?= esc($decidedAt->format('j M Y, g:i a')) ?></time>
                        <?php else: ?>
                            Tidak direkodkan / Not recorded
                        <?php endif ?>
                    </p>
                </div>
            </div>
            <section class="slip-section">
                <h2>01 · Maklumat Pemohon / Applicant information</h2>
                <dl class="slip-details">
                    <div><dt>Nama penuh / Full name</dt><dd><?= esc($booking['requester_name']) ?></dd></div>
                    <div><dt>Jabatan / Department</dt><dd><?= esc($booking['requester_department']) ?></dd></div>
                    <div><dt>Tarikh dihantar / Submitted</dt><dd><?= esc(substr($booking['created_at'], 0, 16)) ?></dd></div>
                    <div><dt>Status rekod / Record state</dt><dd>Dikunci / Finalised and locked</dd></div>
                </dl>
            </section>
            <section class="slip-section">
                <h2>02 · Fasiliti &amp; Jadual / Facility &amp; schedule</h2>
                <dl class="slip-details">
                    <div><dt>Nama fasiliti / Facility</dt><dd><?= esc($booking['facility_name']) ?></dd></div>
                    <div><dt>Kod &amp; kampus / Code &amp; campus</dt><dd><?= esc($booking['facility_code'] . ' · ' . $booking['campus']) ?></dd></div>
                    <div><dt>Kapasiti &amp; peralatan / Capacity &amp; equipment</dt><dd><?= esc($booking['capacity'] . ' · ' . $booking['equipment']) ?></dd></div>
                    <div><dt>Tarikh &amp; masa / Date &amp; time</dt><dd><?= esc($booking['booking_date'] . ' · ' . Schedule::label($booking['starts_at'], $booking['ends_at'])) ?></dd></div>
                </dl>
            </section>
            <section class="slip-section">
                <h2>03 · Tujuan Rasmi / Official purpose</h2><p class="slip-purpose"><?= esc($booking['purpose']) ?></p>
            </section>
            <section class="slip-section">
                <h2>04 · Pengesahan &amp; Kelulusan / Sign-off &amp; approval</h2>
                <div class="slip-signatures">
                    <div><b>Perakuan Pemohon</b><span>Applicant signature</span></div>
                    <div><b>Pegawai Makmal Bertugas</b><span>Facility officer signature</span></div>
                    <div><b>Kelulusan Pentadbir</b><span>Administrator signature</span></div>
                </div>
            </section>
            <section class="slip-terms">
                <h2>Peraturan penggunaan fasiliti / Facility terms</h2>
                <ol>
                    <li>Tunjukkan slip berstatus Diluluskan kepada pegawai bertugas sebelum menggunakan fasiliti.</li>
                    <li>Jaga kebersihan dan peralatan, dan laporkan sebarang kerosakan.</li>
                    <li>Pulangkan kunci dan kad akses dalam tempoh 15 minit selepas tamat sesi.</li>
                </ol>
            </section>
            <footer class="slip-footer"><span>UPSI · Faculty Facility Booking System</span><span><?= esc($reference) ?> · Dicetak <?= date('Y-m-d H:i') ?></span></footer>
        </article>
    </main>
</body>
</html>
