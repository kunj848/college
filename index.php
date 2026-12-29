<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/section-heading.php';

$pageId = 'home';
$pageNamespace = 'home';
$pageTitle = 'N.D. Nakum Nursing & B.C.A. College | Excellence in Healthcare & Computing';
$pageDescription = 'Official static website for N.D. Nakum Nursing & B.C.A. College — uniting compassionate Nursing education and modern Computer Applications (B.C.A.).';

$stats = $collegeInfo['stats_placeholders'] ?? [];
$depts = $departmentsData['departments'] ?? [];
$events = nd_get_published_activities(null, null, null);
$notices = $noticesData['notices'] ?? [];

include __DIR__ . '/includes/header.php';
?>

<!-- =========================================================
     1. CINEMATIC HERO SECTION
     ========================================================= -->
<section class="home-hero">
  <div class="home-hero__backdrop" aria-hidden="true">
    <img src="<?= esc(asset('assets/images/campus/nd-nakum-campus-original.webp')) ?>" alt="" loading="eager">
  </div>
  <div class="home-hero__mouse-glow" aria-hidden="true"></div>

  <div class="container">
    <div class="home-hero__grid">
      <div>
        <div class="eyebrow">N.D. Nakum Educational Campus</div>
        <h1 class="home-hero__title" data-hero-split>
          Shaping Skilled Technologists &amp; Compassionate Caregivers
        </h1>
        <p class="home-hero__subtitle">
          <?= esc($collegeInfo['institution']['tagline'] ?? '') ?>
        </p>

        <div class="home-hero__cta-row">
          <a href="<?= esc(page_url('academics.php')) ?>" class="btn btn--gold" data-magnetic>
            <span>Explore Academic Wings</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M5 12h14M12 5l7 7-7 7" />
            </svg>
          </a>
          <a href="<?= esc(page_url('about.php')) ?>" class="btn btn--outline-gold" data-magnetic>
            <span>Discover Our Campus</span>
          </a>
        </div>
      </div>

      <div class="home-hero__visual-stack scene-3d-stage">
        <div class="home-hero__frame media-frame media-frame--lined card-3d-layer">
          <img src="<?= esc(asset('assets/images/campus/nd-nakum-entrance-gate.webp')) ?>" alt="N.D. Nakum Institute of Nursing &amp; B.C.A. College campus entrance gate" loading="eager">
        </div>
        <div class="home-hero__floating-card card--inner-lined card-3d-layer">
          <div>
            <span class="font-accent" style="font-size:0.74rem;letter-spacing:0.12em;text-transform:uppercase;color:var(--clr-gold-light);">Dual Undergraduate Focus</span>
            <p style="font-family:var(--font-display);font-size:1.15rem;color:#FFFFFF;margin-top:0.15rem;">B.C.A. &amp; Nursing Sciences</p>
          </div>
          <a href="<?= esc(page_url('#admissions-inquiry')) ?>" class="btn btn--gold btn--sm">Inquire</a>
        </div>
      </div>
    </div>
  </div>

  <a href="#academic-wings" class="scroll-indicator" aria-label="Scroll to Academic Wings">
    <span>Scroll</span>
    <span class="scroll-indicator__line"></span>
  </a>
</section>

<!-- =========================================================
     2. ANNOUNCEMENT MARQUEE BAND
     ========================================================= -->
<div class="marquee-band" aria-label="Campus highlights ticker">
  <div class="marquee-track">
    <?php for ($loop = 0; $loop < 2; $loop++): ?>
      <span class="marquee-item"><span class="marquee-dot"></span> B.C.A. Department — Software Engineering &amp; Computing Labs</span>
      <span class="marquee-item"><span class="marquee-dot"></span> Nursing Department — Human-Centred Clinical Skills Education</span>
      <span class="marquee-item"><span class="marquee-dot"></span> Excellence in Academics, Ethics &amp; Student Mentorship</span>
      <span class="marquee-item"><span class="marquee-dot"></span> Sihor, Bhavnagar, Gujarat — Co-Educational Academic Campus</span>
    <?php endfor; ?>
  </div>
</div>

<!-- =========================================================
     3. DUAL ACADEMIC WINGS (3D DEPARTMENT CARDS)
     ========================================================= -->
<section class="section" id="academic-wings">
  <div class="container">
    <?php render_section_heading(
      'Academic Departments',
      'Two Distinct Disciplines, One Institutional Ethos',
      'N.D. Nakum College brings together analytical computing education and compassionate healthcare training within a unified scholarly campus.'
    ); ?>

    <div class="dept-showcase-grid" data-animate="stagger">
      <?php foreach ($depts as $dept): ?>
        <article class="dept-card card--inner-lined" data-tilt-card>
          <div class="dept-card__media media-frame--lined" data-dept-3d-card data-dept-id="<?= esc($dept['id']) ?>" data-glb-url="<?= esc(!empty($dept['model_glb']) ? asset($dept['model_glb']) : '') ?>">
            <img class="dept-card__fallback" src="<?= esc(asset($dept['image'] ?? 'assets/images/campus/nd-nakum-building-original.webp')) ?>" alt="<?= esc($dept['name']) ?>" loading="eager">
            <canvas class="dept-card__3d-canvas" data-dept-3d-canvas aria-hidden="true"></canvas>
            <span class="dept-card__tag"><?= esc($dept['code']) ?></span>
            <span class="dept-card__3d-badge" aria-hidden="true"><?= esc($dept['model_badge'] ?? 'Interactive 3D GLB') ?></span>
          </div>
          <div class="dept-card__body">
            <h3 style="font-size:1.55rem;"><?= esc($dept['name']) ?></h3>
            <p style="color:var(--text-secondary);"><?= esc($dept['summary']) ?></p>

            <ul class="dept-card__list">
              <?php foreach (array_slice($dept['pillars'] ?? [], 0, 3) as $pillar): ?>
                <li><?= esc($pillar['title']) ?></li>
              <?php endforeach; ?>
            </ul>

            <div style="margin-top:auto;display:flex;align-items:center;justify-content:flex-start;gap:1rem;flex-wrap:wrap;">
              <a href="<?= esc(page_url($dept['slug'])) ?>" class="btn btn--navy btn--sm" data-magnetic>
                <span>Explore <?= esc($dept['code']) ?> Wing</span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M5 12h14M12 5l7 7-7 7" />
                </svg>
              </a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- =========================================================
     4. INSTITUTIONAL SNAPSHOT (VERIFIED & PLACEHOLDER METRICS)
     ========================================================= -->
<section class="section section--subtle">
  <div class="container">
    <?php render_section_heading(
      'Institutional Overview',
      'Campus Structure & Academic Highlights',
      'Key academic indicators for N.D. Nakum Nursing & B.C.A. College; official intake and faculty figures are confirmed through the admission office.',
      true
    ); ?>

    <div class="stats-grid" data-animate="stagger">
      <?php foreach ($stats as $stat): ?>
        <div class="stat-card">
          <?php if (empty($stat['is_placeholder']) && is_numeric($stat['value'])): ?>
            <div class="stat-card__value" data-animate="counter" data-target="<?= esc($stat['value']) ?>" data-pad="2" data-suffix="<?= esc($stat['suffix'] ?? '') ?>">00</div>
          <?php else: ?>
            <div class="stat-card__value" style="font-size:1.55rem;padding-block:0.35rem;"><?= esc($stat['value']) ?></div>
          <?php endif; ?>
          <h3 class="font-accent" style="font-size:1rem;margin-bottom:0.3rem;"><?= esc($stat['label']) ?></h3>
          <p style="font-size:0.85rem;color:var(--text-muted);"><?= esc($stat['note']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- =========================================================
     5. HORIZONTAL ACADEMIC SHOWCASE
     ========================================================= -->
<section class="section section--navy horizontal-showcase">
  <div class="container">
    <div class="pillars-header-bar">
      <?php render_section_heading(
        'Campus Learning Pillars',
        'Designed for Depth, Practice & Character',
        'Explore our five foundational pillars shaping student life across both Nursing and B.C.A. programs.'
      ); ?>
      <div class="pillars-nav-controls" aria-label="Campus learning pillars slider controls">
        <button type="button" class="pillars-nav-btn pillars-prev" aria-label="Previous pillar">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
        </button>
        <button type="button" class="pillars-nav-btn pillars-next" aria-label="Next pillar">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
        </button>
      </div>
    </div>

    <div class="swiper home-pillars-swiper">
      <div class="swiper-wrapper">
        <article class="swiper-slide showcase-slide">
          <span class="showcase-slide__num">01</span>
          <h3>Structured Theory &amp; Mentorship</h3>
          <p>Focused classroom instruction guided by academic syllabi, conceptual clarity, and regular faculty-student mentoring.</p>
        </article>
        <article class="swiper-slide showcase-slide">
          <span class="showcase-slide__num">02</span>
          <h3>Modern Computing Workstations</h3>
          <p>Dedicated B.C.A. programming and web engineering lab sessions built around hands-on coding and database design.</p>
        </article>
        <article class="swiper-slide showcase-slide">
          <span class="showcase-slide__num">03</span>
          <h3>Nursing Skills Demonstrations</h3>
          <p>Guided nursing foundation practice, anatomical models, and patient-safety protocols in a calm demonstration environment.</p>
        </article>
        <article class="swiper-slide showcase-slide">
          <span class="showcase-slide__num">04</span>
          <h3>Scholarly Library Atrium</h3>
          <p>Quiet study environment with textbooks, reference volumes, and academic periodicals supporting independent research.</p>
        </article>
        <article class="swiper-slide showcase-slide">
          <span class="showcase-slide__num">05</span>
          <h3>Community &amp; Ethical Growth</h3>
          <p>Cultivating civic responsibility, technical curiosity, and empathetic service across Gujarat's evolving workforce.</p>
        </article>
      </div>
      <div class="swiper-pagination"></div>
    </div>
  </div>
</section>

<!-- =========================================================
     6. CAMPUS GALLERY PREVIEW (CLIP-PATH MASK + GLIGHTBOX)
     ========================================================= -->
<section class="section">
  <div class="container">
    <?php render_section_heading(
      'Campus Atmosphere',
      'N.D. Nakum Educational Campus',
      'Explore views of the N.D. Nakum Institute of Nursing &amp; B.C.A. College campus building in Sihor, Bhavnagar.'
    ); ?>

    <div class="grid grid-2" data-animate="stagger">
      <a href="<?= esc(asset('assets/images/campus/nd-nakum-campus-original.jpg')) ?>" class="media-frame glightbox" data-type="image" data-gallery="campus-preview" data-title="N.D. Nakum Institute — Campus Academic Complex" data-animate="image-mask" style="aspect-ratio:16/10;">
        <img src="<?= esc(asset('assets/images/campus/nd-nakum-campus-original.webp')) ?>" alt="N.D. Nakum Institute of Nursing &amp; B.C.A. College campus complex in Sihor, Bhavnagar" loading="lazy">
      </a>
      <a href="<?= esc(asset('assets/images/campus/nd-nakum-building-original.jpg')) ?>" class="media-frame glightbox" data-type="image" data-gallery="campus-preview" data-title="N.D. Nakum Institute — Main Academic Building" data-animate="image-mask" style="aspect-ratio:16/10;">
        <img src="<?= esc(asset('assets/images/campus/nd-nakum-building-original.webp')) ?>" alt="N.D. Nakum Institute of Nursing &amp; B.C.A. College main academic building" loading="lazy">
      </a>
    </div>
  </div>
</section>

<!-- =========================================================
     7. EVENTS & NOTICES PREVIEW (SWIPER)
     ========================================================= -->
<section class="section section--subtle">
  <div class="container">
    <?php render_section_heading(
      'Campus Updates',
      'Events &amp; Institutional Notices',
      'Stay updated with institutional notices, academic workshops, and campus calendar announcements.'
    ); ?>

    <?php if (empty($events)): ?>
      <?php nd_render_maintenance_state('activity', 'Campus Activities & Highlights'); ?>
    <?php else: ?>
      <div class="swiper home-events-swiper" style="padding-bottom:2.75rem;">
        <div class="swiper-wrapper">
          <?php foreach ($events as $evt):
            $cover = nd_activity_cover_image($evt);
            $coverUrl = $cover ? nd_activity_media_url((string) $evt['id'], (string) $cover['stored_filename']) : '';
          ?>
            <div class="swiper-slide">
              <article class="card" style="height:100%;display:flex;flex-direction:column;gap:0.85rem;">
                <?php if ($coverUrl !== ''): ?>
                  <a href="<?= esc($coverUrl) ?>" class="media-frame glightbox" data-type="image" data-gallery="home-act-<?= esc($evt['id']) ?>" data-title="<?= esc($evt['title'] ?? '') ?>" style="aspect-ratio:16/10;">
                    <img src="<?= esc($coverUrl) ?>" alt="<?= esc($evt['title'] ?? '') ?>" loading="lazy">
                  </a>
                <?php endif; ?>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;">
                  <span class="placeholder-tag"><?= esc($evt['department'] ?? 'Campus') ?></span>
                  <span style="font-size:0.8rem;color:var(--text-muted);"><?= esc($evt['activity_date'] ?? '') ?></span>
                </div>
                <h3 style="font-size:1.2rem;"><?= esc($evt['title'] ?? '') ?></h3>
                <p style="font-size:0.92rem;color:var(--text-secondary);"><?= esc($evt['short_description'] ?? '') ?></p>
              </article>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="swiper-pagination"></div>
      </div>
    <?php endif; ?>

    <div class="grid grid-3" style="margin-top:1.5rem;" data-animate="stagger">
      <?php foreach (array_slice($notices, 0, 3) as $notice): ?>
        <article class="card">
          <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;margin-bottom:0.65rem;">
            <span class="placeholder-tag"><?= esc($notice['category'] ?? 'Notice') ?></span>
            <span style="font-size:0.78rem;color:var(--text-muted);"><?= esc($notice['date'] ?? '') ?></span>
          </div>
          <h3 style="font-size:1.08rem;margin-bottom:0.45rem;"><?= esc($notice['title']) ?></h3>
          <p style="font-size:0.88rem;color:var(--text-secondary);"><?= esc($notice['summary']) ?></p>
        </article>
      <?php endforeach; ?>
    </div>

    <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:0.9rem;margin-top:2.25rem;">
      <a href="<?= esc(page_url('events.php')) ?>" class="btn btn--navy btn--sm" data-magnetic>View All Campus Events</a>
      <a href="<?= esc(page_url('student-activities.php')) ?>" class="btn btn--outline-gold btn--sm" style="color:var(--clr-deep-navy);border-color:rgba(16,29,53,0.28);" data-magnetic>Explore Student Clubs</a>
      <a href="<?= esc(page_url('notices.php')) ?>" class="btn btn--outline-gold btn--sm" style="color:var(--clr-deep-navy);border-color:rgba(16,29,53,0.28);" data-magnetic>Open Notice Board</a>
    </div>
  </div>
</section>

<!-- =========================================================
     8. ADMISSIONS INQUIRY CTA & CONTACT STRIP
     ========================================================= -->
<section class="section section--navy" id="admissions-inquiry">
  <div class="container">
    <?php include __DIR__ . '/includes/admission-form.php'; ?>

    <div style="margin-top:3rem;">
      <?php include __DIR__ . '/includes/contact-cards.php'; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>