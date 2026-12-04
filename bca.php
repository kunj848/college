<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/section-heading.php';

$pageId = 'bca';
$pageNamespace = 'bca';
$pageTitle = 'B.C.A. Department | N.D. Nakum Nursing & B.C.A. College';
$pageDescription = 'Bachelor of Computer Applications (B.C.A.) at N.D. Nakum College — software engineering, web technologies, databases, and computing labs.';

$bca = null;
foreach (($departmentsData['departments'] ?? []) as $d) {
    if (($d['id'] ?? '') === 'bca') {
        $bca = $d;
        break;
    }
}
$tracks = $bca['curriculum_tracks'] ?? [];
$careers = $bca['careers'] ?? [];
$breadcrumbs = [
    ['label' => 'Home', 'href' => 'index.php'],
    ['label' => 'Academics', 'href' => 'academics.php'],
    ['label' => 'B.C.A. Department']
];

include __DIR__ . '/includes/header.php';
?>

<!-- =========================================================
     1. TECHNOLOGY-INSPIRED BCA HERO
     ========================================================= -->
<section class="page-hero bca-hero">
  <div class="container">
    <div class="about-split-hero">
      <div class="bca-hero-stagger">
        <?php include __DIR__ . '/includes/breadcrumb.php'; ?>
        <div class="eyebrow">Technology &amp; Software Wing</div>
        <h1 class="page-hero__title">Bachelor of Computer Applications (B.C.A.)</h1>
        <p class="page-hero__lead">
          <?= esc($bca['summary'] ?? '') ?>
        </p>

        <div class="tech-chip-row" aria-label="Core computing domains">
          <span class="tech-chip floating-tech-badge">C / C++ &amp; Java</span>
          <span class="tech-chip floating-tech-badge">Python &amp; Logic</span>
          <span class="tech-chip floating-tech-badge">HTML5 / JS / PHP</span>
          <span class="tech-chip floating-tech-badge">RDBMS &amp; SQL</span>
          <span class="tech-chip floating-tech-badge">Cloud &amp; Security</span>
        </div>

        <div style="display:flex;flex-wrap:wrap;gap:0.9rem;margin-top:1.75rem;">
          <a href="#curriculum" class="btn btn--gold" data-magnetic>Explore Curriculum</a>
          <a href="<?= esc(page_url('index.php#admissions-inquiry')) ?>" class="btn btn--outline-gold">Admission Inquiry</a>
        </div>
      </div>

      <div class="media-frame" data-animate="image-mask" style="aspect-ratio:16/10;">
        <img src="<?= esc(asset('assets/images/bca-coding.jpg')) ?>" alt="B.C.A. software engineering and dual-monitor coding workstation" loading="eager">
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     2. FOUR COMPUTING PILLARS (3D TILT)
     ========================================================= -->
<section class="section">
  <div class="container">
    <?php render_section_heading(
      'Department Strengths',
      'Four Pillars of B.C.A. Learning',
      'Designed to take learners from algorithmic fundamentals to full-stack web engineering and project delivery.'
    ); ?>

    <div class="grid grid-4" data-animate="stagger">
      <?php foreach (($bca['pillars'] ?? []) as $idx => $pillar): ?>
        <article class="card" data-tilt-bca style="border-top:3px solid var(--clr-bca-accent);">
          <span class="font-display text-gold" style="font-size:1.75rem;display:block;margin-bottom:0.6rem;">0<?= $idx + 1 ?></span>
          <h3 style="font-size:1.2rem;margin-bottom:0.5rem;"><?= esc($pillar['title']) ?></h3>
          <p style="font-size:0.92rem;color:var(--text-secondary);"><?= esc($pillar['description']) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- =========================================================
     3. INTERACTIVE CURRICULUM TIMELINE & PANELS
     ========================================================= -->
<section class="section section--subtle" id="curriculum">
  <div class="container">
    <?php render_section_heading(
      'Academic Roadmap',
      'Interactive Semester Learning Tracks',
      'Switch across academic stages below. Replace placeholder outlines in data/departments.json with the official affiliated university syllabus.'
    ); ?>

    <div class="curriculum-tabs" role="tablist" aria-label="B.C.A. Academic Stages">
      <?php foreach ($tracks as $idx => $track): ?>
        <button
          type="button"
          class="curriculum-tab-btn <?= $idx === 0 ? 'is-active' : '' ?>"
          role="tab"
          aria-selected="<?= $idx === 0 ? 'true' : 'false' ?>"
          data-curriculum-tab="track-<?= $idx ?>"
        >
          <?= esc($track['stage']) ?>
        </button>
      <?php endforeach; ?>
    </div>

    <?php foreach ($tracks as $idx => $track): ?>
      <div class="curriculum-panel <?= $idx === 0 ? 'is-active' : '' ?>" role="tabpanel" data-curriculum-panel="track-<?= $idx ?>">
        <div class="card">
          <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:1.25rem;">
            <div>
              <span class="eyebrow" style="margin-bottom:0.35rem;"><?= esc($track['stage']) ?></span>
              <h3 style="font-size:1.55rem;"><?= esc($track['focus']) ?></h3>
            </div>
            <span class="placeholder-tag"><?= esc($track['note'] ?? '') ?></span>
          </div>

          <div class="grid grid-2" style="gap:0.9rem;">
            <?php foreach (($track['topics'] ?? []) as $topic): ?>
              <div style="padding:1rem 1.2rem;border-radius:12px;background:var(--bg-surface-subtle);border:1px solid var(--border-subtle);display:flex;align-items:center;gap:0.75rem;">
                <span style="width:9px;height:9px;border-radius:50%;background:var(--clr-bca-accent);flex-shrink:0;"></span>
                <span style="font-weight:600;font-size:0.94rem;"><?= esc($topic) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- =========================================================
     4. CAREER OPPORTUNITIES & ADMISSION RECORD PLACEHOLDERS
     ========================================================= -->
<section class="section section--navy">
  <div class="container">
    <?php render_section_heading(
      'Future Pathways',
      'Career Horizons &amp; Higher Education',
      'B.C.A. graduates build versatile careers across software engineering, enterprise databases, web products, and postgraduate studies.'
    ); ?>

    <div class="grid grid-3" data-animate="stagger" style="margin-bottom:2.5rem;">
      <?php foreach ($careers as $career): ?>
        <article class="card card--navy">
          <span class="eyebrow" style="margin-bottom:0.4rem;"><?= esc($career['domain']) ?></span>
          <h3 style="font-size:1.22rem;"><?= esc($career['role']) ?></h3>
        </article>
      <?php endforeach; ?>
    </div>

    <div class="card card--navy" data-animate="fade-up" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:1.5rem;">
      <div>
        <span class="placeholder-tag" style="margin-bottom:0.6rem;">Editable Program Record</span>
        <h3 style="font-size:1.35rem;margin-bottom:0.35rem;">B.C.A. Duration, Intake &amp; Eligibility</h3>
        <p style="font-size:0.92rem;">
          <strong>Duration:</strong> <?= esc($bca['duration_placeholder'] ?? '') ?> &bull;
          <strong>Intake:</strong> <?= esc($bca['intake_placeholder'] ?? '') ?> &bull;
          <strong>Eligibility:</strong> <?= esc($bca['eligibility_placeholder'] ?? '') ?>
        </p>
      </div>
      <a href="<?= esc(page_url('index.php#admissions-inquiry')) ?>" class="btn btn--gold" data-magnetic>Request Prospectus</a>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
