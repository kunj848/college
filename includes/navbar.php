<!-- Signature Sticky Navigation Bar with Moving Golden Light-Beam Border -->
<header class="site-header" id="site-header">
  <nav class="site-nav-shell" aria-label="Primary Navigation">
    <!-- Moving bottom light particle rail -->
    <div class="nav-beam-track" aria-hidden="true">
      <span class="nav-beam-particle"></span>
    </div>

    <!-- Brand Identity -->
    <a href="<?= esc(page_url('index.php')) ?>" class="nav-brand">
      <img src="<?= esc(asset('assets/images/crest.svg')) ?>" alt="N.D. Nakum College Crest" class="nav-brand__crest">
      <span class="nav-brand__text">
        <span class="nav-brand__title">N.D. Nakum College</span>
        <span class="nav-brand__sub">Nursing &amp; B.C.A.</span>
      </span>
    </a>

    <!-- Desktop Links -->
    <ul class="nav-menu" id="desktop-nav-menu">
      <?php foreach ($primaryNav as $item): ?>
        <?php $hasChildren = !empty($item['children']); ?>
        <li class="nav-item <?= $hasChildren ? 'has-dropdown' : '' ?>">
          <a
            href="<?= esc(page_url($item['href'])) ?>"
            class="nav-link <?= is_active_page($pageId, $item['id']) ?>"
            data-nav-id="<?= esc($item['id']) ?>"
            <?php if ($hasChildren): ?>aria-haspopup="true" aria-expanded="false"<?php endif; ?>
          >
            <span><?= esc($item['label']) ?></span>
            <?php if ($hasChildren): ?>
              <svg class="nav-link__chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
            <?php endif; ?>
          </a>

          <?php if ($hasChildren): ?>
            <div class="nav-dropdown" role="menu">
              <?php foreach ($item['children'] as $child): ?>
                <a href="<?= esc(page_url($child['href'])) ?>" class="nav-dropdown__link" role="menuitem">
                  <span>
                    <?= esc($child['label']) ?>
                    <span class="nav-dropdown__meta"><?= esc($child['meta']) ?></span>
                  </span>
                  <?php if (empty($child['live'])): ?>
                    <span class="nav-dropdown__soon">Phase 4</span>
                  <?php endif; ?>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>

    <!-- Actions: Magnetic Admission CTA + Mobile Hamburger -->
    <div class="nav-actions">
      <a href="<?= esc(page_url('index.php#admissions-inquiry')) ?>" class="btn btn--gold btn--sm btn-nav-cta" data-magnetic>
        <span>Admissions Inquiry</span>
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
      </a>

      <button type="button" class="nav-hamburger" id="mobile-menu-toggle" aria-label="Open navigation menu" aria-expanded="false" aria-controls="mobile-drawer">
        <span class="nav-hamburger__line"></span>
        <span class="nav-hamburger__line"></span>
        <span class="nav-hamburger__line"></span>
      </button>
    </div>
  </nav>
</header>

<!-- Mobile Slide Navigation Drawer -->
<div class="mobile-drawer" id="mobile-drawer" aria-hidden="true" role="dialog" aria-modal="true" aria-label="Mobile Navigation">
  <div class="mobile-drawer__backdrop" id="mobile-drawer-backdrop"></div>
  <div class="mobile-drawer__panel">
    <div class="mobile-drawer__head">
      <div class="nav-brand">
        <img src="<?= esc(asset('assets/images/crest.svg')) ?>" alt="" class="nav-brand__crest">
        <span class="nav-brand__text">
          <span class="nav-brand__title">N.D. Nakum</span>
          <span class="nav-brand__sub">Nursing &amp; B.C.A.</span>
        </span>
      </div>
      <button type="button" class="mobile-drawer__close" id="mobile-menu-close" aria-label="Close navigation menu">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
      </button>
    </div>

    <div class="mobile-drawer__nav">
      <div class="mobile-drawer__group-label">Priority Pages</div>
      <a href="<?= esc(page_url('index.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'home') ?>">Home</a>
      <a href="<?= esc(page_url('about.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'about') ?>">About College</a>
      <a href="<?= esc(page_url('academics.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'academics') ?>">Academics Overview</a>
      <a href="<?= esc(page_url('bca.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'bca') ?>">B.C.A. Department</a>
      <a href="<?= esc(page_url('nursing.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'nursing') ?>">Nursing Department</a>

      <div class="mobile-drawer__group-label">Campus &amp; Quick Sections</div>
      <a href="<?= esc(page_url('about.php#vision-mission')) ?>" class="mobile-drawer__link">Vision &amp; Mission</a>
      <a href="<?= esc(page_url('index.php#admissions-inquiry')) ?>" class="mobile-drawer__link">Admissions Guidance</a>
    </div>

    <div style="margin-top:auto;padding-top:1rem;border-top:1px solid rgba(255,255,255,0.12);">
      <a href="<?= esc(page_url('index.php#admissions-inquiry')) ?>" class="btn btn--gold" style="width:100%;">Admissions Inquiry</a>
    </div>
  </div>
</div>
