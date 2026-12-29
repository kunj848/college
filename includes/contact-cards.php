<?php
/**
 * Reusable Institutional Contact Cards Strip
 */
$c = $contactInfo ?? [];
?>
<div class="contact-strip" data-animate="stagger">
  <div class="contact-pill-card">
    <div class="contact-pill-card__icon" aria-hidden="true">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
    </div>
    <div>
      <h3 class="font-accent" style="font-size:0.95rem;margin-bottom:0.25rem;">Campus Location</h3>
      <p style="font-size:0.88rem;color:var(--text-secondary);">
        <?= esc($c['address_line1'] ?? '[Campus Address Placeholder]') ?>,
        <?= esc(($c['city'] ?? 'Sihor') . ', ' . ($c['district'] ?? 'Bhavnagar') . ', ' . ($c['state'] ?? 'Gujarat')) ?>
        <?= esc($c['postal_code'] ?? '') ?>
      </p>
    </div>
  </div>

  <div class="contact-pill-card">
    <div class="contact-pill-card__icon" aria-hidden="true">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
    </div>
    <div>
      <h3 class="font-accent" style="font-size:0.95rem;margin-bottom:0.25rem;">Admissions &amp; Office Desk</h3>
      <p style="font-size:0.88rem;color:var(--text-secondary);">
        <a data-no-barba href="tel:+<?= esc(ADMISSION_WA_RECEIVER_INTL) ?>"><?= esc($c['phone_admissions'] ?? ADMISSION_WA_RECEIVER_DISPLAY) ?></a><br>
        <span style="font-size:0.8rem;color:var(--text-muted);"><?= esc($c['office_hours'] ?? '') ?></span>
      </p>
    </div>
  </div>

  <div class="contact-pill-card">
    <div class="contact-pill-card__icon" aria-hidden="true">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
    </div>
    <div>
      <h3 class="font-accent" style="font-size:0.95rem;margin-bottom:0.25rem;">WhatsApp &amp; Email</h3>
      <p style="font-size:0.88rem;color:var(--text-secondary);">
        <a data-no-barba href="https://wa.me/<?= esc(ADMISSION_WA_RECEIVER_INTL) ?>" target="_blank" rel="noopener noreferrer">WhatsApp <?= esc(ADMISSION_WA_RECEIVER_DISPLAY) ?></a><br>
        <?= esc($c['email_general'] ?? '[Email Placeholder]') ?>
      </p>
    </div>
  </div>
</div>
