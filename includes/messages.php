<?php
/** Messages for the visitor: session expiry, success and errors. */
$notices = take_flash();
if (!empty($GLOBALS['session_expired']) && ($page ?? '') !== 'login') {
    $notices[] = ['type' => 'warning', 'text' => EXPIRED_TEXT];
}
?>
<div id="toasts" class="toasts" aria-live="polite">
  <?php foreach ($notices as $toast): ?>
    <div class="toast toast-<?= e($toast['type']) ?>" role="status">
      <span><?= e($toast['text']) ?></span>
      <button type="button" class="toast-close" aria-label="Close message">&times;</button>
    </div>
  <?php endforeach; ?>
</div>
