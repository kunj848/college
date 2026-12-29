<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/section-heading.php';

$pageId = 'academics';
$pageNamespace = 'academics';
$pageTitle = 'Academics Overview | N.D. Nakum Nursing & B.C.A. College';
$pageDescription = 'Explore the dual academic structure at N.D. Nakum College spanning Bachelor of Computer Applications (B.C.A.) and Nursing Sciences.';

$depts = $departmentsData['departments'] ?? [];
$breadcrumbs = [
    ['label' => 'Home', 'href' => 'index.php'],
    ['label' => 'Academics']
];

include __DIR__ . '/includes/header.php';
?>

<!-- =========================================================
     1. ACADEMICS OVERVIEW HERO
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
     2. INTERACTIVE PROGRAM MATRIX CARDS (3D TILT)
     ========================================================= -->
<section class="section">
  <div class="container">
    <?php render_section_heading(
      'Degree & Professional Wings',
      'Program Portfolio & Academic Specifications',
      'Review each department’s core focus. Official duration, sanctioned intake, and eligibility criteria are confirmed through the college admission office.'
    ); ?>

    <div class="grid grid-2" data-animate="stagger">
      <?php foreach ($depts as $dept): ?>
        <article class="program-matrix-card" data-tilt-academic>
          <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;">
            <div class="icon-badge" aria-hidden="true">
              <?php if (($dept['id'] ?? '') === 'bca'): ?>
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
              <?php else: ?>
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
              <?php endif; ?>
            </div>
            <span class="placeholder-tag"><?= esc($dept['code']) ?> Wing</span>
          </div>

          <div>
            <h3 style="font-size:1.65rem;margin-bottom:0.5rem;"><?= esc($dept['name']) ?></h3>
            <p style="color:var(--text-secondary);"><?= esc($dept['summary']) ?></p>
          </div>

          <div style="display:grid;gap:0.55rem;padding:1rem;border-radius:12px;background:var(--bg-surface-subtle);border:1px solid var(--border-subtle);font-size:0.86rem;">
            <div><strong>Duration:</strong> <span style="color:var(--text-secondary);"><?= esc($dept['duration_placeholder'] ?? '') ?></span></div>
            <div><strong>Affiliation / Approval:</strong> <span style="color:var(--text-secondary);"><?= esc($dept['affiliation_placeholder'] ?? '') ?></span></div>
            <div><strong>Eligibility:</strong> <span style="color:var(--text-secondary);"><?= esc($dept['eligibility_placeholder'] ?? '') ?></span></div>
          </div>

          <div style="margin-top:auto;padding-top:0.5rem;">
            <a href="<?= esc(page_url($dept['slug'])) ?>" class="btn btn--navy btn--sm" data-magnetic>
              <span>Open Full Department Page</span>
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
            </a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- =========================================================
     3. ACADEMIC JOURNEY TIMELINE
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
     4. PEDAGOGICAL PILLARS & MENTORSHIP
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

<?php include __DIR__ . '/includes/footer.php'; ?>
