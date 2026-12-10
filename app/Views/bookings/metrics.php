<?php
$isAdmin = $user['role'] === 'Administrator';
$labels = ['Total' => $isAdmin ? 'All requests' : 'My requests', 'Pending' => 'Pending', 'Approved' => 'Approved', 'Rejected' => 'Rejected'];
?>
<div class="record-metrics" aria-label="Booking totals">
    <?php foreach ($labels as $key => $label): ?>
        <div class="mini-stat"><span><?= esc($label) ?></span><strong><?= $counts[$key] ?></strong></div>
    <?php endforeach ?>
</div>
