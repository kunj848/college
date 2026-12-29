<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/section-heading.php';

$pageId = 'vision-mission';
$pageNamespace = 'vision-mission';
$pageTitle = 'Vision & Mission | N.D. Nakum Nursing & B.C.A. College';
$pageDescription = 'Institutional vision, mission, and core guiding values of N.D. Nakum Nursing & B.C.A. College.';

$vm = $leadershipFacultyData['vision_mission'] ?? [];
$vision = $vm['vision'] ?? [];
$mission = $vm['mission'] ?? [];
$values = $vm['core_values'] ?? [];

$breadcrumbs = [
    ['label' => 'Home', 'href' => 'index.php'],
    ['label' => 'Institution', 'href' => 'about.php'],
    ['label' => 'Vision & Mission']
];

include __DIR__ . '/includes/header.php';
?>

<!-- =========================================================
     1. SYMBOLIC ATMOSPHERIC HERO (ORBITAL COMPASS 3D SCENE)
     ========================================================= -->
<section class="page-hero">
  <div class="hero-atmosphere-orb hero-atmosphere-orb--gold" aria-hidden="true"></div>
  <div class="hero-atmosphere-orb hero-atmosphere-orb--blue" aria-hidden="true"></div>

  <div class="container">
    <div class="about-split-hero">
      <div class="vm-hero-stagger">
        <?php include __DIR__ . '/includes/breadcrumb.php'; ?>
        <div class="eyebrow">Guiding Purpose</div>
        <h1 class="page-hero__title">Vision, Mission &amp; Institutional Ethos</h1>
        <p class="page-hero__lead">
          <?= esc($vision['statement'] ?? '') ?>
        </p>
        <div style="display:flex;flex-wrap:wrap;gap:0.9rem;">
          <a href="#vision-cards" class="btn btn--gold" data-magnetic>Explore Pillars</a>
          <a href="<?= esc(page_url('about.php')) ?>" class="btn btn--outline-gold">About Institution</a>
        </div>
      </div>

      <div class="scene-3d-stage">
        <div class="vm-compass-panel card--inner-lined card-3d-layer" data-tilt-vm>
          <svg class="vm-compass-svg" viewBox="0 0 100 100" aria-hidden="true">
            <circle class="vm-compass-ring" cx="50" cy="50" r="42" stroke-dasharray="10 6"/>
            <circle class="vm-compass-ring" cx="50" cy="50" r="28" stroke-opacity="0.7" stroke-dasharray="6 4"/>
            <path d="M50 14L58 44L86 50L58 56L50 86L42 56L14 50L42 44Z" stroke="#EAD196" stroke-width="1.6" fill="rgba(216,181,106,0.16)"/>
            <circle cx="50" cy="50" r="5" fill="#EAD196"/>
          </svg>
          <span class="eyebrow" style="margin-bottom:0.45rem;">True North</span>
          <h2 style="font-size:1.55rem;color:#FFFFFF;margin-bottom:0.65rem;">
            <?= esc($vision['title'] ?? 'Empowering Regional Talent') ?>
          </h2>
          <p style="font-size:0.94rem;color:rgba(255,255,255,0.82);">
            Uniting software engineering precision with human-centred nursing care inside an ethical academic environment.
          </p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     2. VISION PILLARS & MISSION MATRIX (INNER LINING + 3D)
     ========================================================= -->
<section class="section" id="vision-cards">
  <div class="container">
    <?php render_section_heading(
      'Institutional Vision',
      'Three Pillars of Our Educational Direction',
      'Every academic policy and laboratory investment aligns with these foundational commitments.'
    ); ?>

    <div class="grid grid-3 scene-3d-stage" data-animate="stagger">
      <?php foreach (($vision['pillars'] ?? []) as $pillar): ?>
        <article class="card card--inner-lined card-3d-layer" data-tilt-vm>
          <span class="font-display text-gold" style="font-size:2rem;display:block;margin-bottom:0.6rem;"><?= esc($pillar['code']) ?></span>
          <h3 style="font-size:1.3rem;margin-bottom:0.5rem;"><?= esc($pillar['title']) ?></h3>
          <p style="font-size:0.94rem;color:var(--text-secondary);"><?= esc($pillar['desc']) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- =========================================================
     3. MISSION COMMITMENTS & VISUAL FRAME
     ========================================================= -->
<section class="section section--subtle">
  <div class="container">
    <div class="editorial-grid" style="align-items:center;">
      <div class="media-frame media-frame--lined" data-animate="image-mask" style="aspect-ratio:4/3;">
        <img src="<?= esc(asset('assets/images/campus/nd-nakum-campus-original.webp')) ?>" alt="N.D. Nakum Institute of Nursing &amp; B.C.A. College campus building in Sihor" loading="lazy">
      </div>

      <div>
        <div class="eyebrow"><?= esc($mission['eyebrow'] ?? 'Mission') ?></div>
        <h2 class="section-head__title" style="margin-bottom:1.25rem;"><?= esc($mission['title'] ?? '') ?></h2>
        <div class="grid" style="gap:1rem;" data-animate="stagger">
          <?php foreach (($mission['points'] ?? []) as $pt): ?>
            <article class="card card--inner-lined" style="padding:1.25rem 1.4rem;">
              <h3 style="font-size:1.12rem;margin-bottom:0.25rem;"><?= esc($pt['title']) ?></h3>
              <p style="font-size:0.9rem;color:var(--text-secondary);"><?= esc($pt['detail']) ?></p>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     4. CORE VALUES SYMBOLIC SHOWCASE
     ========================================================= -->
<section class="section section--navy">
  <div class="container">
    <?php render_section_heading(
      'Foundational Values',
      'Four Anchors of Campus Culture',
      'Shared institutional ideals guiding student behavior, classroom curiosity, and clinical compassion.',
      true
    ); ?>

    <div class="grid grid-4 scene-3d-stage" data-animate="stagger">
      <?php foreach ($values as $val): ?>
        <article class="card card--navy card--inner-lined card-3d-layer value-symbol-card" data-tilt-vm>
          <div class="value-symbol-card__sanskrit" style="color:var(--clr-gold-light);"><?= esc($val['symbol']) ?></div>
          <h3 style="font-size:1.1rem;margin-bottom:0.55rem;"><?= esc($val['english']) ?></h3>
          <p style="font-size:0.88rem;color:rgba(255,255,255,0.78);"><?= esc($val['note']) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
