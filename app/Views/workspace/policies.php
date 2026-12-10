<?= $this->extend('layouts/portal') ?>
<?= $this->section('content') ?>
<div class="workspace-pane">
    <header class="page-header"><h1 class="page-title">Policies &amp; rules</h1><p class="page-desc">Functional requirements and governance for the DES3083 booking portal.</p></header>
    <section class="panel">
        <div class="panel-header"><div><h2>System specifications</h2><p>Group 5 · Rapid Application Development · FFBS</p></div><span class="form-badge">FR1–FR5</span></div>
        <div class="rules-grid">
            <div class="rules-box">
                <h3>Functional requirements</h3>
                <ul>
                    <li><strong>FR1:</strong> Faculty users and administrators sign in and out using authorised accounts.</li>
                    <li><strong>FR2:</strong> Faculty users request a facility for one date, a start and end time, and a stated purpose.</li>
                    <li><strong>FR3:</strong> Users can delete their own Pending bookings.</li>
                    <li><strong>FR4:</strong> Users can edit their own Pending bookings.</li>
                    <li><strong>FR5:</strong> Administrators can approve or reject Pending bookings.</li>
                </ul>
            </div>
            <div class="rules-box">
                <h3>Business rules &amp; scope</h3>
                <ul>
                    <li><strong>Rules 1–2:</strong> The portal has two roles: faculty user and administrator.</li>
                    <li><strong>Rules 3–4:</strong> Users manage their own Pending requests; administrators review all requests.</li>
                    <li><strong>Rules 5–6:</strong> New requests start as Pending and can become Approved or Rejected.</li>
                    <li><strong>Rule 7:</strong> Approved and Rejected requests are final. They cannot be edited, deleted, or reprocessed.</li>
                    <li><strong>Advance notice:</strong> Leave two full calendar days between submitting a request and the booking date. For example, a request submitted on 30 November can book 3 December or later.</li>
                    <li><strong>Availability:</strong> Book from 08:00 to 18:00 campus time in 15-minute increments. Pending and Approved requests block overlapping time. Rejected requests release their time.</li>
                </ul>
            </div>
        </div>
        <p class="rules-note">All users see the same facility availability. The portal rechecks your time range when you submit a booking.</p>
    </section>
</div>
<?= $this->endSection() ?>
