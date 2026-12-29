<!-- Signature Sticky Navigation Bar with Moving Golden Light-Beam Border -->
<header class="site-header" id="site-header">
  <nav class="site-nav-shell" aria-label="Primary Navigation">
    <!-- Moving bottom light particle rail -->
    <div class="nav-beam-track" aria-hidden="true">
      <span class="nav-beam-particle"></span>
    </div>

    <!-- Brand Identity -->
    <a href="<?= esc(page_url('index.php')) ?>" class="nav-brand">
      <picture class="nav-brand__crest-frame">
        <source srcset="<?= esc(asset('assets/images/logo/nd-nakum-logo.webp')) ?>" type="image/webp">
        <img src="<?= esc(asset('assets/images/logo/nd-nakum-logo.png')) ?>" alt="N.D. Nakum College Official Logo" class="nav-brand__crest" width="46" height="46">
      </picture>
      <span class="nav-brand__text">
        <span class="nav-brand__title">ND Nakum Institute of</span>
        <span class="nav-brand__sub">Nursing &amp; B.C.A. College</span>
      </span>
    </a>

    <!-- Desktop Links -->
    <ul class="nav-menu" id="desktop-nav-menu">
      <?php foreach ($primaryNav as $item): ?>
        <?php
          $hasMega = !empty($item['is_megamenu']) && !empty($item['mega_columns']);
          $hasChildren = !empty($item['children']) || $hasMega;
          $matchIds = $item['match_ids'] ?? [$item['id']];
          $parentActive = in_array($pageId, $matchIds, true) ? 'is-active' : '';
        ?>
        <li class="nav-item <?= $hasChildren ? 'has-dropdown' : '' ?> <?= $hasMega ? 'has-megamenu' : '' ?>">
          <a
            href="<?= esc(page_url($item['href'])) ?>"
            class="nav-link <?= $parentActive ?>"
            data-nav-id="<?= esc($item['id']) ?>"
            data-match-ids="<?= esc(implode(',', $matchIds)) ?>"
            <?php if ($hasChildren): ?>aria-haspopup="true" aria-expanded="false" <?php endif; ?>>
            <span><?= esc($item['label']) ?></span>
            <?php if ($hasChildren): ?>
              <svg class="nav-link__chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M6 9l6 6 6-6" />
              </svg>
            <?php endif; ?>
          </a>

          <?php if ($hasMega): ?>
            <div class="nav-dropdown nav-megamenu" role="menu" aria-label="Nursing Department Menu">
              <div class="nav-dropdown__inner-line" aria-hidden="true"></div>
              <div class="nav-megamenu__grid">
                <div class="nav-megamenu__col">
                  <div class="nav-megamenu__heading">Nursing Programs &amp; Hub</div>
                  <?php foreach ($item['mega_columns']['programs'] as $prog): ?>
                    <a href="<?= esc(page_url($prog['href'])) ?>" class="nav-dropdown__link <?= is_active_page($pageId, $prog['id']) ?>" data-dropdown-id="<?= esc($prog['id']) ?>" role="menuitem">
                      <span class="nav-megamenu__icon" aria-hidden="true">
                        <?php if (($prog['icon'] ?? '') === 'diploma'): ?>
                          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        <?php elseif (($prog['icon'] ?? '') === 'upgrade'): ?>
                          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
                        <?php elseif (($prog['icon'] ?? '') === 'degree'): ?>
                          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                        <?php elseif (($prog['icon'] ?? '') === 'research'): ?>
                          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
                        <?php else: ?>
                          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                        <?php endif; ?>
                      </span>
                      <span class="nav-dropdown__content">
                        <span class="nav-dropdown__title" style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;">
                          <span><?= esc($prog['label']) ?></span>
                          <span class="nav-megamenu__duration"><?= esc($prog['duration']) ?></span>
                        </span>
                        <span class="nav-dropdown__meta"><?= esc($prog['meta']) ?></span>
                      </span>
                    </a>
                  <?php endforeach; ?>
                </div>
                <div class="nav-megamenu__col nav-megamenu__col--right">
                  <div class="nav-megamenu__heading">Training, Labs &amp; Verification</div>
                  <?php foreach ($item['mega_columns']['campus'] as $camp): ?>
                    <a href="<?= esc(page_url($camp['href'])) ?>" class="nav-dropdown__link" data-dropdown-id="<?= esc($camp['id']) ?>" role="menuitem">
                      <span class="nav-dropdown__bullet" aria-hidden="true"></span>
                      <span class="nav-dropdown__content">
                        <span class="nav-dropdown__title"><?= esc($camp['label']) ?></span>
                        <span class="nav-dropdown__meta"><?= esc($camp['meta']) ?></span>
                      </span>
                      <svg class="nav-dropdown__arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                    </a>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          <?php elseif ($hasChildren): ?>
            <div class="nav-dropdown" role="menu">
              <div class="nav-dropdown__inner-line" aria-hidden="true"></div>
              <?php foreach ($item['children'] as $child): ?>
                <a href="<?= esc(page_url($child['href'])) ?>" class="nav-dropdown__link <?= is_active_page($pageId, $child['id']) ?>" data-dropdown-id="<?= esc($child['id']) ?>" role="menuitem">
                  <span class="nav-dropdown__bullet" aria-hidden="true"></span>
                  <span class="nav-dropdown__content">
                    <span class="nav-dropdown__title"><?= esc($child['label']) ?></span>
                    <span class="nav-dropdown__meta"><?= esc($child['meta']) ?></span>
                  </span>
                  <svg class="nav-dropdown__arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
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
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M5 12h14M12 5l7 7-7 7" />
        </svg>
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
        <picture class="nav-brand__crest-frame">
          <source srcset="<?= esc(asset('assets/images/logo/nd-nakum-logo.webp')) ?>" type="image/webp">
          <img src="<?= esc(asset('assets/images/logo/nd-nakum-logo.png')) ?>" alt="" class="nav-brand__crest" width="46" height="46">
        </picture>
        <span class="nav-brand__text">
          <span class="nav-brand__title">N.D. Nakum</span>
          <span class="nav-brand__sub">Nursing &amp; B.C.A.</span>
        </span>
      </div>
      <button type="button" class="mobile-drawer__close" id="mobile-menu-close" aria-label="Close navigation menu">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
          <path d="M18 6L6 18M6 6l12 12" />
        </svg>
      </button>
    </div>

    <div class="mobile-drawer__nav">
      <div class="mobile-drawer__group-label">Core Navigation</div>
      <a href="<?= esc(page_url('index.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'home') ?>">Home</a>
      <a href="<?= esc(page_url('bca.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'bca') ?>">B.C.A. Department</a>

      <div class="mobile-accordion">
        <button type="button" class="mobile-accordion__trigger" aria-expanded="false">
          <span>Institution</span>
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 9l6 6 6-6"/></svg>
        </button>
        <div class="mobile-accordion__panel">
          <a href="<?= esc(page_url('about.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'about') ?>">About College</a>
          <a href="<?= esc(page_url('vision-mission.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'vision-mission') ?>">Vision &amp; Mission</a>
          <a href="<?= esc(page_url('management.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'management') ?>">Management &amp; Trust</a>
          <a href="<?= esc(page_url('principal.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'principal') ?>">Principal's Desk</a>
        </div>
      </div>

      <div class="mobile-accordion">
        <button type="button" class="mobile-accordion__trigger" aria-expanded="false">
          <span>Academics</span>
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 9l6 6 6-6"/></svg>
        </button>
        <div class="mobile-accordion__panel">
          <a href="<?= esc(page_url('academics.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'academics') ?>">Academics Overview</a>
          <a href="<?= esc(page_url('bca.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'bca') ?>">B.C.A. Department</a>
          <a href="<?= esc(page_url('faculty.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'faculty') ?>">Faculty Directory</a>
        </div>
      </div>

      <div class="mobile-accordion is-open">
        <button type="button" class="mobile-accordion__trigger" aria-expanded="true">
          <span>Nursing Department</span>
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 9l6 6 6-6"/></svg>
        </button>
        <div class="mobile-accordion__panel">
          <a href="<?= esc(page_url('nursing.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'nursing') ?>">Nursing Overview</a>
          <a href="<?= esc(page_url('anm.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'anm') ?>">ANM (2 Years • GNC)</a>
          <a href="<?= esc(page_url('gnm.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'gnm') ?>">GNM (3 Years Diploma)</a>
          <a href="<?= esc(page_url('pb-bsc-nursing.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'pb-bsc-nursing') ?>">P.B.B.Sc. Nursing (2 Years)</a>
          <a href="<?= esc(page_url('bsc-nursing.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'bsc-nursing') ?>">B.Sc. Nursing (4 Years)</a>
          <a href="<?= esc(page_url('msc-nursing.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'msc-nursing') ?>">M.Sc. Nursing (2 Years)</a>
          <a href="<?= esc(page_url('faculty.php?dept=nursing')) ?>" class="mobile-drawer__link">Nursing Faculty</a>
          <a href="<?= esc(page_url('nursing.php#clinical-training')) ?>" class="mobile-drawer__link">Clinical Training</a>
          <a href="<?= esc(page_url('nursing.php#nursing-labs')) ?>" class="mobile-drawer__link">Nursing Laboratories</a>
          <a href="<?= esc(page_url('nursing.php#recognition-affiliation')) ?>" class="mobile-drawer__link">Recognition &amp; Affiliation</a>
          <a href="<?= esc(page_url('nursing.php#nursing-admissions')) ?>" class="mobile-drawer__link">Nursing Admissions</a>
          <a href="<?= esc(page_url('nursing.php#nursing-gallery')) ?>" class="mobile-drawer__link">Nursing Gallery</a>
        </div>
      </div>

      <div class="mobile-accordion">
        <button type="button" class="mobile-accordion__trigger" aria-expanded="false">
          <span>Activities &amp; Campus</span>
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 9l6 6 6-6"/></svg>
        </button>
        <div class="mobile-accordion__panel">
          <a href="<?= esc(page_url('events.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'events') ?>">Events &amp; Calendar</a>
          <a href="<?= esc(page_url('student-activities.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'student-activities') ?>">Student Activities</a>
          <a href="<?= esc(page_url('achievements.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'achievements') ?>">Achievements</a>
          <a href="<?= esc(page_url('gallery.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'gallery') ?>">Campus Gallery</a>
          <a href="<?= esc(page_url('notices.php')) ?>" class="mobile-drawer__link <?= is_active_page($pageId, 'notices') ?>">Notices &amp; Circulars</a>
        </div>
      </div>
    </div>

    <div style="margin-top:auto;padding-top:1rem;border-top:1px solid rgba(255,255,255,0.12);">
      <a href="<?= esc(page_url('index.php#admissions-inquiry')) ?>" class="btn btn--gold" style="width:100%;">Admissions Inquiry</a>
    </div>
  </div>
</div>