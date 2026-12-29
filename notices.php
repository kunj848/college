<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/section-heading.php';

$pageId = 'notices';
$pageNamespace = 'notices';
$pageTitle = 'Notices & Announcements | N.D. Nakum Nursing & B.C.A. College';
$pageDescription = 'Official college notices, admission desk bulletins, B.C.A. and Nursing academic circulars, and campus guidelines.';

$notices = $noticesData['notices'] ?? [];
$breadcrumbs = [
    ['label' => 'Home', 'href' => 'index.php'],
    ['label' => 'Activities', 'href' => 'events.php'],
    ['label' => 'Notices & Circulars']
];

include __DIR__ . '/includes/header.php';
?>

<!-- =========================================================
     1. NOTICE BOARD HERO
     ========================================================= -->
<section class="page-hero">
  <div class="hero-atmosphere-orb hero-atmosphere-orb--gold" aria-hidden="true"></div>
  <div class="hero-atmosphere-orb hero-atmosphere-orb--blue" aria-hidden="true"></div>

  <div class="container">
    <div class="activity-hero-stagger">
      <?php include __DIR__ . '/includes/breadcrumb.php'; ?>
      <div class="eyebrow">Academic &amp; Administrative Bulletins</div>
      <h1 class="page-hero__title">Official Notice Board &amp; Circulars</h1>
      <p class="page-hero__lead">
        Review current admission advisories, syllabus availability, examination readiness guidelines, and campus orientation announcements.
      </p>
    </div>
  </div>
</section>

<!-- =========================================================
     2. SEARCHABLE & FILTERABLE NOTICE BOARD
     ========================================================= -->
<section class="section">
  <div class="container">
    <div class="notice-toolbar">
      <div class="activity-filter-bar" role="tablist" aria-label="Filter notices by category">
        <button type="button" class="activity-filter-btn is-active" data-filter-target="all" data-filter-scope="notices" aria-pressed="true">All Circulars</button>
        <button type="button" class="activity-filter-btn" data-filter-target="admissions" data-filter-scope="notices" aria-pressed="false">Admissions</button>
        <button type="button" class="activity-filter-btn" data-filter-target="academics" data-filter-scope="notices" aria-pressed="false">Academics</button>
        <button type="button" class="activity-filter-btn" data-filter-target="nursing" data-filter-scope="notices" aria-pressed="false">Nursing</button>
        <button type="button" class="activity-filter-btn" data-filter-target="campus" data-filter-scope="notices" aria-pressed="false">Campus</button>
      </div>

      <label class="notice-search-wrap" for="notice-search-input">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input id="notice-search-input" type="search" placeholder="Search circulars or keywords..." aria-label="Search college notices">
      </label>
    </div>

    <div class="grid grid-2 scene-3d-stage" id="notices-filter-grid" data-animate="stagger">
      <?php foreach ($notices as $notice): ?>
        <article
          class="card card--inner-lined card-3d-layer activity-notice-card <?= !empty($notice['urgent']) ? 'is-urgent' : '' ?>"
          data-filter-item="<?= esc($notice['filter'] ?? 'campus') ?>"
          data-search-text="<?= esc(strtolower(($notice['title'] ?? '') . ' ' . ($notice['summary'] ?? '') . ' ' . ($notice['category'] ?? ''))) ?>"
          data-tilt-activity
        >
          <div class="activity-notice-card__head">
            <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;">
              <span class="placeholder-tag"><?= esc($notice['category'] ?? 'Notice') ?></span>
              <?php if (!empty($notice['urgent'])): ?>
                <span class="activity-priority-badge">Priority</span>
              <?php endif; ?>
            </div>
            <span class="activity-notice-card__date"><?= esc($notice['date'] ?? 'Circular') ?></span>
          </div>
          <h2 style="font-size:1.25rem;margin-bottom:0.55rem;"><?= esc($notice['title']) ?></h2>
          <p style="font-size:0.93rem;color:var(--text-secondary);margin-bottom:0.9rem;"><?= esc($notice['summary']) ?></p>
          <?php if (!empty($notice['action_note'])): ?>
            <div class="activity-notice-card__note">
              <strong>Guidance:</strong> <span><?= esc($notice['action_note']) ?></span>
            </div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>

    <p id="notice-empty-state" class="notice-empty-state" hidden>
      No matching notices found for your current search filter. Try clearing the search box or switching to All Circulars.
    </p>
  </div>
</section>

<!-- =========================================================
     3. ADMINISTRATIVE CONFIRMATION HELPLINE
     ========================================================= -->
<section class="section section--navy">
  <div class="container">
    <div style="text-align:center;max-width:740px;margin-inline:auto;">
      <div class="eyebrow" style="justify-content:center;">Official Confirmation Desk</div>
      <h2 class="section-head__title" style="color:#FFFFFF;margin-bottom:0.85rem;">Need Confirmed Schedule or Circular Dates?</h2>
      <p style="color:rgba(255,255,255,0.8);margin-bottom:1.75rem;">
        Connect directly with our college office for official counseling windows, university exam forms, and prospectus verification.
      </p>
      <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:0.9rem;">
        <a href="tel:+<?= esc(ADMISSION_WA_RECEIVER_INTL) ?>" class="btn btn--gold" data-no-barba>Call Desk: <?= esc(ADMISSION_WA_RECEIVER_DISPLAY) ?></a>
        <a href="https://wa.me/<?= esc(ADMISSION_WA_RECEIVER_INTL) ?>" target="_blank" rel="noopener noreferrer" class="btn btn--outline-gold" data-no-barba>WhatsApp Office</a>
        <a href="<?= esc(page_url('index.php#admissions-inquiry')) ?>" class="btn btn--outline-gold" data-magnetic>Inquiry Form</a>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
