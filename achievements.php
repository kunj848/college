<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/section-heading.php';

$pageId = 'achievements';
$pageNamespace = 'achievements';
$pageTitle = 'Achievements & Milestones | N.D. Nakum Nursing & B.C.A. College';
$pageDescription = 'Institutional milestones, academic merit frameworks, and community service achievements at N.D. Nakum Nursing & B.C.A. College.';

$achievements = $achievementsData['achievements'] ?? [];
$milestones = $achievementsData['milestones'] ?? [];
$testimonials = $achievementsData['testimonials'] ?? [];

$breadcrumbs = [
    ['label' => 'Home', 'href' => 'index.php'],
    ['label' => 'Activities', 'href' => 'events.php'],
    ['label' => 'Achievements']
];

include __DIR__ . '/includes/header.php';
?>

<!-- =========================================================
     1. ACHIEVEMENTS HERO
     ========================================================= -->
<section class="page-hero">
  <div class="hero-atmosphere-orb hero-atmosphere-orb--gold" aria-hidden="true"></div>
  <div class="hero-atmosphere-orb hero-atmosphere-orb--blue" aria-hidden="true"></div>

  <div class="container">
    <div class="activity-hero-stagger">
      <?php include __DIR__ . '/includes/breadcrumb.php'; ?>
      <div class="eyebrow">Academic Standards &amp; Impact</div>
      <h1 class="page-hero__title">Institutional Benchmarks &amp; Community Milestones</h1>
      <p class="page-hero__lead">
        Measuring growth through disciplined scholarship, practical lab excellence, transparent regulatory standards, and meaningful community outreach across Sihor and Bhavnagar.
      </p>
    </div>

    <div class="stats-grid" style="margin-top:2.4rem;" data-animate="stagger">
      <?php foreach ($milestones as $ms): ?>
        <div class="stat-card" style="background:rgba(255,255,255,0.06);border-color:rgba(216,181,106,0.34);color:#FFFFFF;">
          <div class="stat-card__value" style="color:var(--clr-gold-light);"><?= esc($ms['code']) ?></div>
          <h3 class="font-accent" style="font-size:1rem;color:#FFFFFF;margin-bottom:0.35rem;"><?= esc($ms['label']) ?></h3>
          <p style="font-size:0.84rem;color:rgba(255,255,255,0.74);"><?= esc($ms['detail']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- =========================================================
     2. ACHIEVEMENTS & OUTREACH GRID
     ========================================================= -->
<section class="section">
  <div class="container">
    <?php render_section_heading(
      'Pillars of Recognition',
      'Academic Merit &amp; Outreach Record',
      'Individual examination rank holders and statutory certificates are confirmed and displayed through the official college administrative office.'
    ); ?>

    <div class="grid grid-2 scene-3d-stage" data-animate="stagger">
      <?php foreach ($achievements as $ach): ?>
        <article class="card card--inner-lined card-3d-layer" data-tilt-activity>
          <div style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;margin-bottom:0.85rem;">
            <span class="placeholder-tag"><?= esc($ach['category'] ?? 'Achievement') ?></span>
            <span class="font-accent" style="font-size:0.8rem;color:var(--text-muted);"><?= esc($ach['year'] ?? '') ?></span>
          </div>
          <h3 style="font-size:1.35rem;margin-bottom:0.55rem;"><?= esc($ach['title']) ?></h3>
          <p style="font-size:0.94rem;color:var(--text-secondary);"><?= esc($ach['description']) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- =========================================================
     3. DEPARTMENT PERSPECTIVES (NAVY)
     ========================================================= -->
<section class="section section--navy">
  <div class="container">
    <?php render_section_heading(
      'Learning Ethos',
      'Perspectives Across Both Wings',
      'How structured mentorship and practical readiness shape student growth at N.D. Nakum College.',
      true
    ); ?>

    <div class="grid grid-3 scene-3d-stage" data-animate="stagger">
      <?php foreach ($testimonials as $voice): ?>
        <article class="card card--navy card--inner-lined card-3d-layer" data-tilt-activity>
          <p style="font-size:0.96rem;line-height:1.72;color:rgba(255,255,255,0.88);margin-bottom:1.25rem;">
            &ldquo;<?= esc($voice['quote']) ?>&rdquo;
          </p>
          <div style="padding-top:0.85rem;border-top:1px solid rgba(216,181,106,0.28);">
            <strong style="display:block;color:var(--clr-gold-light);font-size:0.95rem;"><?= esc($voice['name']) ?></strong>
            <span style="font-size:0.8rem;color:rgba(255,255,255,0.68);"><?= esc($voice['program']) ?></span>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <div style="text-align:center;margin-top:2.4rem;">
      <a href="<?= esc(page_url('index.php#admissions-inquiry')) ?>" class="btn btn--gold" data-magnetic>Begin Your Admission Inquiry</a>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
