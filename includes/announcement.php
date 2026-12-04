<?php
$topNotice = $noticesData['notices'][0] ?? null;
?>
<?php if ($topNotice): ?>
<div class="announcement-bar" id="announcement-bar" role="region" aria-label="Institutional announcement">
  <div class="container announcement-bar__inner">
    <div style="display:flex;align-items:center;gap:0.75rem;min-width:0;flex:1;">
      <span class="announcement-bar__badge"><?= esc($topNotice['category'] ?? 'Notice') ?></span>
      <p class="announcement-bar__text"><?= esc($topNotice['title'] ?? '') ?></p>
    </div>
    <button type="button" class="announcement-bar__close" id="announcement-close" aria-label="Dismiss announcement">
      <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
    </button>
  </div>
</div>
<?php endif; ?>
