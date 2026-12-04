<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/section-heading.php';

$pageId = 'nursing';
$pageNamespace = 'nursing';
$pageTitle = 'Nursing Department | N.D. Nakum Nursing & B.C.A. College';
$pageDescription = 'Department of Nursing Sciences at N.D. Nakum College — structured healthcare education, skills demonstration labs, and compassionate patient care values.';

$nursing = null;
foreach (($departmentsData['departments'] ?? []) as $d) {
    if (($d['id'] ?? '') === 'nursing') {
        $nursing = $d;
        break;
    }
}
$labs = $nursing['labs_showcase'] ?? [];
$tracks = $nursing['curriculum_tracks'] ?? [];
$breadcrumbs = [
    ['label' => 'Home', 'href' => 'index.php'],
    ['label' => 'Academics', 'href' => 'academics.php'],
    ['label' => 'Nursing Department']
];

include __DIR__ . '/includes/header.php';
?>

<!-- =========================================================
     1. HUMAN-CENTRED HEALTHCARE HERO
     ========================================================= -->
<section class="page-hero nursing-hero">
  <div class="container">
    <div class="about-split-hero">
      <div class="nursing-hero-stagger">
        <?php include __DIR__ . '/includes/breadcrumb.php'; ?>
        <div class="eyebrow">Healthcare &amp; Compassion Wing</div>

        <!-- Animated Medical Pulse SVG -->
        <svg class="pulse-line-svg" viewBox="0 0 320 44" aria-hidden="true">
          <path class="pulse-line-path" d="M2 24 H84 L102 8 L120 38 L138 14 L152 24 H318"/>
        </svg>

        <h1 class="page-hero__title">Department of Nursing Sciences</h1>
        <p class="page-hero__lead">
          <?= esc($nursing['summary'] ?? '') ?>
        </p>

        <div style="display:flex;flex-wrap:wrap;gap:0.9rem;">
          <a href="#skills-labs" class="btn btn--gold" data-magnetic>Practical Learning Labs</a>
          <a href="<?= esc(page_url('index.php#admissions-inquiry')) ?>" class="btn btn--outline-gold">Counseling Desk</a>
        </div>
      </div>

      <div class="media-frame" data-animate="image-mask" style="aspect-ratio:16/10;">
        <img src="<?= esc(asset('assets/images/nursing-lab.jpg')) ?>" alt="Nursing vital signs monitoring and clinical skills assessment demonstration" loading="eager">
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     2. FOUR NURSING EDUCATION PILLARS
     ========================================================= -->
<section class="section">
  <div class="container">
    <?php render_section_heading(
      'Care &amp; Competence',
      'Core Pillars of Nursing Education',
      'Balancing biological science knowledge, supervised skills practice, and unwavering patient empathy.'
    ); ?>

    <div class="grid grid-4" data-animate="stagger">
      <?php foreach (($nursing['pillars'] ?? []) as $pillar): ?>
        <article class="card nursing-care-card" data-tilt-nursing>
          <div class="icon-badge" style="margin-bottom:1rem;color:var(--clr-nursing-accent);" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
          </div>
          <h3 style="font-size:1.2rem;margin-bottom:0.5rem;"><?= esc($pillar['title']) ?></h3>
          <p style="font-size:0.92rem;color:var(--text-secondary);"><?= esc($pillar['description']) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- =========================================================
     3. PRACTICAL LEARNING SHOWCASE (SKILLS LABS)
     ========================================================= -->
<section class="section section--subtle" id="skills-labs">
  <div class="container">
    <?php render_section_heading(
      'Demonstration Facilities',
      'Practical Learning &amp; Skills Units',
      'Dedicated campus demonstration units help nursing learners practice procedures carefully under faculty supervision.',
      true
    ); ?>

    <div class="grid grid-2" data-animate="stagger">
      <?php foreach ($labs as $idx => $lab): ?>
        <article class="card" data-tilt-nursing>
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:0.75rem;">
            <span class="eyebrow" style="margin-bottom:0;">Unit 0<?= $idx + 1 ?></span>
            <span style="width:10px;height:10px;border-radius:50%;background:var(--clr-nursing-accent);"></span>
          </div>
          <h3 style="font-size:1.35rem;margin-bottom:0.5rem;"><?= esc($lab['name']) ?></h3>
          <p style="color:var(--text-secondary);font-size:0.95rem;"><?= esc($lab['description']) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- =========================================================
     4. LEARNING PHASES & VERIFICATION TRANSPARENCY
     ========================================================= -->
<section class="section section--navy">
  <div class="container">
    <?php render_section_heading(
      'Academic Progression',
      'Structured Nursing Curriculum Overview',
      'Curriculum phases below provide an educational overview; verify exact statutory council regulations and clinical tie-ups in data/departments.json.'
    ); ?>

    <div class="grid grid-3" data-animate="stagger" style="margin-bottom:2.5rem;">
      <?php foreach ($tracks as $track): ?>
        <article class="card card--navy">
          <span class="eyebrow" style="margin-bottom:0.4rem;"><?= esc($track['stage']) ?></span>
          <h3 style="font-size:1.25rem;margin-bottom:0.85rem;"><?= esc($track['focus']) ?></h3>
          <ul class="dept-card__list" style="margin-bottom:1rem;">
            <?php foreach (($track['topics'] ?? []) as $topic): ?>
              <li style="color:rgba(255,255,255,0.84);"><?= esc($topic) ?></li>
            <?php endforeach; ?>
          </ul>
          <span class="placeholder-tag"><?= esc($track['note'] ?? '') ?></span>
        </article>
      <?php endforeach; ?>
    </div>

    <div class="card card--navy" data-animate="fade-up" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:1.5rem;">
      <div>
        <span class="placeholder-tag" style="margin-bottom:0.6rem;">Verification Notice — No Unverified Claims</span>
        <h3 style="font-size:1.32rem;margin-bottom:0.35rem;">Regulatory Recognition, Intake &amp; Clinical Tie-Ups</h3>
        <p style="font-size:0.92rem;">
          <strong>Approval Record:</strong> <?= esc($nursing['affiliation_placeholder'] ?? '') ?><br>
          <strong>Duration &amp; Intake:</strong> <?= esc($nursing['duration_placeholder'] ?? '') ?> &bull; <?= esc($nursing['intake_placeholder'] ?? '') ?><br>
          <strong>Eligibility:</strong> <?= esc($nursing['eligibility_placeholder'] ?? '') ?>
        </p>
      </div>
      <a href="<?= esc(page_url('index.php#admissions-inquiry')) ?>" class="btn btn--gold" data-magnetic>Verify With Admissions</a>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
