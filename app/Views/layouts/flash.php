<?php if ($error = session('error')): ?>
    <div class="feedback feedback-error" role="alert"><?= esc($error) ?></div>
<?php elseif ($success = session('success')): ?>
    <div class="feedback feedback-success" role="status"><?= esc($success) ?></div>
<?php endif ?>
