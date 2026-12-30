<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/section-heading.php';

$pageId = 'academics';
$pageNamespace = 'academics';
$pageTitle = 'Academics Overview | N.D. Nakum Nursing & B.C.A. College';
$pageDescription = 'Explore the dual academic structure at N.D. Nakum College spanning Bachelor of Computer Applications (B.C.A.) and Nursing Sciences.';

$depts = $departmentsData['departments'] ?? [];

// Read confirmed active courses from centralized Course Master
$bcaCourses = array_values(getDepartmentCourses('BCA'));
$nursingCourses = array_values(getDepartmentCourses('Nursing'));

$bgDesktopWebp = asset('assets/images/academics/academic-background.webp');
$bgMobileWebp = asset('assets/images/academics/academic-background-mobile.webp');
$bcaLabImg = asset('assets/images/departments/bca-department.webp');
$nursingLabImg = asset('assets/images/departments/nursing-department.webp');
$bookPreviewRel = 'assets/images/academics/academic-book-preview.webp';
$bookPreviewPresent = is_file(__DIR__ . '/' . $bookPreviewRel);
$bookPreviewUrl = $bookPreviewPresent ? asset($bookPreviewRel) : '';
$crestWebp = asset('assets/images/logo/nd-nakum-logo.webp');
$crestPng = asset('assets/images/logo/nd-nakum-logo.png');

$bcaGlbRel = 'assets/models/bca-workstation.glb';
$nursingGlbRel = 'assets/models/nursing-clinical.glb';
$hasBcaGlb = is_file(__DIR__ . '/' . $bcaGlbRel);
$hasNursingGlb = is_file(__DIR__ . '/' . $nursingGlbRel);
$bcaGlbUrl = $hasBcaGlb ? asset($bcaGlbRel) : '';
$nursingGlbUrl = $hasNursingGlb ? asset($nursingGlbRel) : '';
$hasAnyShowcaseGlb = $hasBcaGlb || $hasNursingGlb;

$breadcrumbs = [
    ['label' => 'Home', 'href' => 'index.php'],
    ['label' => 'Academics']
];

include __DIR__ . '/includes/header.php';
?>

<div class="academics-page">
  <!-- =========================================================
       1. ACADEMICS OVERVIEW HERO (PRESERVED)
       ========================================================= -->
  <section class="page-hero">
    <div class="hero-atmosphere-orb hero-atmosphere-orb--gold" aria-hidden="true"></div>
    <div class="hero-atmosphere-orb hero-atmosphere-orb--blue" aria-hidden="true"></div>
    <div class="container">
      <div class="academics-hero-stagger">
        <?php include __DIR__ . '/includes/breadcrumb.php'; ?>
        <div class="eyebrow">Academic Architecture</div>
        <h1 class="page-hero__title">Structured Degrees Driven by Theory &amp; Practice</h1>
        <p class="page-hero__lead">
          Our academic framework balances university-aligned classroom instruction with laboratory immersion, guided mentorship, and ethical readiness across Computing and Nursing.
        </p>
        <div style="display:flex;flex-wrap:wrap;gap:1rem;">
          <a href="<?= esc(page_url('bca.php')) ?>" class="btn btn--gold" data-magnetic>B.C.A. Department</a>
          <a href="<?= esc(page_url('nursing.php')) ?>" class="btn btn--outline-gold" data-magnetic>Nursing Department</a>
        </div>
      </div>
    </div>
  </section>

  <!-- =========================================================
       2. 7-LAYER CINEMATIC ACADEMIC EXPERIENCE + THREE.JS BOOK
       "DEGREE & PROFESSIONAL WINGS" / "Program Portfolio & Academic Specifications"
       ========================================================= -->
  <section class="academic-experience" id="program-portfolio" data-active-wing="bca" aria-label="Degree and Professional Wings">
    <!-- LAYER 01: Responsive Dual-Wing Background Photograph (Illustrative Artwork) -->
    <picture class="academic-background" aria-hidden="true">
      <source media="(max-width: 768px)" srcset="<?= esc($bgMobileWebp) ?>" type="image/webp">
      <img src="<?= esc($bgDesktopWebp) ?>" alt="" width="1920" height="1080" loading="eager">
    </picture>

    <!-- LAYER 02: Navy & Champagne Gold Gradient Overlay + Wing Glow Washes -->
    <div class="academic-overlay" aria-hidden="true"></div>
    <div class="academic-wing-wash" aria-hidden="true"></div>

    <!-- LAYER 03: Subtle Animated Academic Grid Pattern -->
    <div class="academic-grid-pattern" aria-hidden="true"></div>

    <!-- LAYER 05/06: Soft Ambient Radial Lighting -->
    <div class="academic-ambient-light" aria-hidden="true"></div>

    <!-- LAYER 07: Foreground Editorial Heading, 3D Stage & Glassmorphism Cards -->
    <div class="academic-content">
      <div class="acad-top-split">
        <!-- Left (58%): Editorial Heading & Interactive Controls -->
        <div class="acad-editorial">
          <div class="acad-kicker">
            <span class="acad-kicker__dot" aria-hidden="true"></span>
            <span>Degree &amp; Professional Wings</span>
          </div>

          <h2 class="acad-title">
            <span class="acad-mask-line"><span class="acad-mask-inner">Program Portfolio</span></span>
            <span class="acad-mask-line"><span class="acad-mask-inner acad-gold-sweep">&amp; Academic Specifications</span></span>
          </h2>

          <div class="acad-rule" aria-hidden="true"></div>

          <p class="acad-lead">
            Review each department’s core focus. Official duration, sanctioned intake, and eligibility criteria are confirmed through the college admission office.
          </p>
        </div>

        <!-- Right (42%): Auto-Alternating BCA & Nursing 3D Model Showcase Stage -->
        <div
          class="acad-book-stage"
          data-model-present="<?= $hasAnyShowcaseGlb ? '1' : '0' ?>"
          data-bca-model-url="<?= esc($bcaGlbUrl) ?>"
          data-nursing-model-url="<?= esc($nursingGlbUrl) ?>"
          data-auto-interval="5500"
          aria-label="Interactive 3D Department Showcase — B.C.A. &amp; Nursing">
          <div class="acad-stage-halo" aria-hidden="true"></div>

          <!-- Lightweight Preview (Shown Only While GLB Models Load or If WebGL Is Unavailable) -->
          <div class="acad-model-preview">
            <?php if ($bookPreviewPresent): ?>
              <img class="acad-model-preview__img" src="<?= esc($bookPreviewUrl) ?>" alt="N.D. Nakum B.C.A. &amp; Nursing 3D Preview" width="1000" height="800" loading="eager">
            <?php else: ?>
              <div class="acad-preview-plate">
                <div class="acad-preview-emblem">
                  <picture>
                    <source srcset="<?= esc($crestWebp) ?>" type="image/webp">
                    <img src="<?= esc($crestPng) ?>" alt="N.D. Nakum College Official Logo" width="76" height="76">
                  </picture>
                </div>
                <div class="acad-preview-title">N. D. NAKUM</div>
                <div class="acad-preview-sub">B.C.A. &amp; Nursing<br>3D Showcase</div>
                <div class="acad-preview-rule" aria-hidden="true"></div>
                <div class="acad-preview-kicker">Loading 3D Experience</div>
              </div>
            <?php endif; ?>
            <div class="acad-model-preview__crest">
              <picture>
                <source srcset="<?= esc($crestWebp) ?>" type="image/webp">
                <img src="<?= esc($crestPng) ?>" alt="" width="26" height="26">
              </picture>
              <span class="acad-crest-label">B.C.A. &middot; 3D Model</span>
            </div>
          </div>

          <!-- Bounded Transparent WebGL Canvas (Auto-Cycles BCA ↔ Nursing) -->
          <canvas class="acad-model-canvas" aria-hidden="true"></canvas>

          <!-- Top-Left Live Wing Label Badge (Updates Automatically With Timer) -->
          <div class="acad-stage-live-pill" aria-live="polite">
            <span class="acad-live-dot" aria-hidden="true"></span>
            <span class="acad-crest-live">B.C.A. &middot; Computing 3D</span>
          </div>

          <!-- Champagne Gold Loading Indicator (Active Only While GLB Downloads) -->
          <div class="acad-model-loader" aria-live="polite">
            <span class="acad-model-spinner" aria-hidden="true"></span>
            <span>Loading 3D <span class="acad-model-pct">0%</span></span>
          </div>

          <span class="acad-stage-caption">B.C.A. &middot; Computing Workstation</span>

          <!-- Subtle Auto-Cycle Timer Progress Bar -->
          <div class="acad-timer-track" aria-hidden="true">
            <span class="acad-timer-fill"></span>
          </div>
        </div>
      </div>

      <!-- Two Equal-Height Glassmorphism Department Cards -->
      <div class="acad-cards-grid">
        <?php foreach ($depts as $dept): ?>
          <?php
            $isBca = (($dept['id'] ?? '') === 'bca');
            $wingKey = $isBca ? 'bca' : 'nursing';
            $labBg = $isBca ? $bcaLabImg : $nursingLabImg;
            $courseList = $isBca ? $bcaCourses : $nursingCourses;
          ?>
          <div class="acad-card-slot">
            <article class="acad-dept-card acad-dept-card--<?= esc($wingKey) ?>" data-wing-card="<?= esc($wingKey) ?>" data-tilt-academic>
              <img class="acad-card-bg-img" src="<?= esc($labBg) ?>" alt="" loading="lazy" aria-hidden="true">
              <div class="acad-card-sheen" aria-hidden="true"></div>

              <?php if ($isBca): ?>
                <!-- Lightweight Animated Technology Vector Symbols -->
                <svg class="acad-card-art" viewBox="0 0 160 92" fill="none" aria-hidden="true">
                  <text class="acad-art-symbol" x="12" y="28">&lt;/&gt;</text>
                  <text class="acad-art-symbol acad-art-symbol--b" x="108" y="24">{ }</text>
                  <ellipse cx="64" cy="36" rx="14" ry="5" stroke="#2867A5" stroke-width="1.3"/>
                  <path d="M50 36v14c0 2.8 6.3 5 14 5s14-2.2 14-5V36" stroke="#2867A5" stroke-width="1.3"/>
                  <path d="M50 43c0 2.8 6.3 5 14 5s14-2.2 14-5" stroke="#56C7E8" stroke-width="1.1"/>
                  <path d="M84 44h24l12-12h24" stroke="#56C7E8" stroke-width="1.2" stroke-linecap="round"/>
                  <circle cx="84" cy="44" r="3" fill="#56C7E8"/>
                  <circle cx="144" cy="32" r="3" fill="#2867A5"/>
                  <path d="M22 68h58l14-10" stroke="#2867A5" stroke-width="1.1" stroke-dasharray="4 3"/>
                  <rect x="108" y="56" width="22" height="18" rx="4" stroke="#183F72" stroke-width="1.2"/>
                  <line x1="114" y1="62" x2="124" y2="62" stroke="#56C7E8" stroke-width="1.1"/>
                  <line x1="114" y1="68" x2="124" y2="68" stroke="#56C7E8" stroke-width="1.1"/>
                </svg>
              <?php else: ?>
                <!-- Decorative Educational ECG, DNA Helix & Stethoscope Outline -->
                <svg class="acad-card-art" viewBox="0 0 160 92" fill="none" aria-hidden="true">
                  <path class="acad-ecg-line" d="M6 50 L36 50 L44 38 L52 62 L62 22 L72 68 L80 46 L88 50 L152 50" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                  <g class="acad-dna-mini">
                    <path d="M126 10 C138 18, 114 30, 126 38 C138 46, 114 58, 126 66" stroke="#14968A" stroke-width="1.5"/>
                    <path d="M138 10 C126 18, 150 30, 138 38 C126 46, 150 58, 138 66" stroke="#D8B56A" stroke-width="1.5"/>
                    <line x1="126" y1="18" x2="138" y2="18" stroke="#36B5A0" stroke-width="1.1"/>
                    <line x1="126" y1="38" x2="138" y2="38" stroke="#36B5A0" stroke-width="1.1"/>
                    <line x1="126" y1="58" x2="138" y2="58" stroke="#36B5A0" stroke-width="1.1"/>
                  </g>
                  <g class="acad-steth-outline">
                    <path d="M22 14v12a10 10 0 0 0 20 0V14" stroke="#0F766E" stroke-width="1.5" stroke-linecap="round"/>
                    <path d="M32 36v6a8 8 0 0 0 16 0v-2" stroke="#0F766E" stroke-width="1.5" stroke-linecap="round"/>
                    <circle cx="48" cy="36" r="4" stroke="#D8B56A" stroke-width="1.5"/>
                  </g>
                </svg>
              <?php endif; ?>

              <div class="acad-card-inner">
                <div class="acad-card-top acad-card-stagger">
                  <div class="acad-card-icon" aria-hidden="true">
                    <?php if ($isBca): ?>
                      <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                    <?php else: ?>
                      <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                    <?php endif; ?>
                  </div>
                  <span class="acad-wing-tag"><?= esc($dept['code']) ?> Wing</span>
                </div>

                <div class="acad-dept-title-wrap acad-card-stagger">
                  <h3 class="acad-dept-title"><?= esc($dept['name']) ?></h3>
                </div>

                <p class="acad-dept-summary acad-card-stagger"><?= esc($dept['summary']) ?></p>

                <?php if (!empty($courseList)): ?>
                  <div class="acad-course-list acad-card-stagger" aria-label="Confirmed active courses">
                    <?php foreach ($courseList as $c): ?>
                      <span class="acad-course-badge"><?= esc($c['display_name'] ?? $c['course_name'] ?? '') ?></span>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>

                <div class="acad-specs-box acad-card-stagger">
                  <div><strong>Duration:</strong> <?= esc($dept['duration_placeholder'] ?? '') ?></div>
                  <div><strong>Affiliation / Approval:</strong> <?= esc($dept['affiliation_placeholder'] ?? '') ?></div>
                  <div><strong>Eligibility:</strong> <?= esc($dept['eligibility_placeholder'] ?? '') ?></div>
                </div>

                <div class="acad-card-footer acad-card-stagger">
                  <a href="<?= esc(page_url($dept['slug'])) ?>" class="acad-explore-btn" data-magnetic>
                    <span><?= $isBca ? 'Explore B.C.A.' : 'Explore Nursing' ?></span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                  </a>
                </div>
              </div>
            </article>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- =========================================================
       3. ACADEMIC JOURNEY TIMELINE (PRESERVED)
       ========================================================= -->
  <section class="section section--subtle">
    <div class="container">
      <?php render_section_heading(
        'Student Progression',
        'The Four-Stage Academic Journey',
        'From foundational orientation to capstone readiness, every learner follows a clear, mentored academic rhythm.',
        true
      ); ?>

      <div class="grid grid-4 academic-journey-grid">
        <article class="card academic-journey-step">
          <span class="font-display text-gold" style="font-size:2rem;display:block;margin-bottom:0.6rem;">01</span>
          <h3 style="font-size:1.2rem;margin-bottom:0.45rem;">Foundation &amp; Orientation</h3>
          <p style="font-size:0.9rem;color:var(--text-secondary);">Introduction to core concepts, laboratory safety, library resources, and academic expectations.</p>
        </article>
        <article class="card academic-journey-step">
          <span class="font-display text-gold" style="font-size:2rem;display:block;margin-bottom:0.6rem;">02</span>
          <h3 style="font-size:1.2rem;margin-bottom:0.45rem;">Laboratory Immersion</h3>
          <p style="font-size:0.9rem;color:var(--text-secondary);">Regular practical sessions in software workstations or nursing skills demonstration suites.</p>
        </article>
        <article class="card academic-journey-step">
          <span class="font-display text-gold" style="font-size:2rem;display:block;margin-bottom:0.6rem;">03</span>
          <h3 style="font-size:1.2rem;margin-bottom:0.45rem;">Applied Projects &amp; Seminars</h3>
          <p style="font-size:0.9rem;color:var(--text-secondary);">Case presentations, software builds, internal evaluations, and collaborative peer reviews.</p>
        </article>
        <article class="card academic-journey-step">
          <span class="font-display text-gold" style="font-size:2rem;display:block;margin-bottom:0.6rem;">04</span>
          <h3 style="font-size:1.2rem;margin-bottom:0.45rem;">Career &amp; Higher Study Prep</h3>
          <p style="font-size:0.9rem;color:var(--text-secondary);">Guidance for postgraduate degrees, competitive readiness, and professional career pathways.</p>
        </article>
      </div>
    </div>
  </section>

  <!-- =========================================================
       4. PEDAGOGICAL PILLARS & MENTORSHIP (PRESERVED)
       ========================================================= -->
  <section class="section section--navy" id="mentorship">
    <div class="container">
      <div class="editorial-grid" style="align-items:center;">
        <div data-animate="reveal-left">
          <div class="eyebrow">Teaching Methodology</div>
          <h2 class="section-head__title" style="margin-bottom:1rem;">Personal Mentorship &amp; Disciplined Evaluation</h2>
          <p class="lead" style="margin-bottom:1.25rem;">
            Small-group laboratory supervision, structured internal assessments, and accessible faculty mentorship ensure students receive individual academic attention.
          </p>
          <p style="font-size:0.92rem;color:rgba(255,255,255,0.72);margin-bottom:1.5rem;">
            Explore our dedicated Faculty Directory to view department mentors across Computer Applications and Nursing Sciences.
          </p>
          <div style="display:flex;flex-wrap:wrap;gap:0.9rem;">
            <a href="<?= esc(page_url('faculty.php')) ?>" class="btn btn--gold" data-magnetic>Faculty Directory</a>
            <a href="<?= esc(page_url('index.php#admissions-inquiry')) ?>" class="btn btn--outline-gold">Contact Academic Desk</a>
          </div>
        </div>

        <div class="media-frame" data-animate="image-mask" style="aspect-ratio:4/3;">
          <img src="<?= esc(asset('assets/images/campus/nd-nakum-building-original.webp')) ?>" alt="N.D. Nakum Institute of Nursing &amp; B.C.A. College main academic building, Sihor" loading="lazy">
        </div>
      </div>
    </div>
  </section>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
