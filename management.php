<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/section-heading.php';

$pageId = 'management';
$pageNamespace = 'management';
$pageTitle = 'Management & Trust | N.D. Nakum Nursing & B.C.A. College';
$pageDescription = 'Institutional governance, managing trust framework, and stewardship principles at N.D. Nakum Nursing & B.C.A. College.';

$mgmt = $leadershipFacultyData['management'] ?? [];
$trust = $mgmt['trust_overview'] ?? [];
$trustees = $mgmt['trustees'] ?? [];
$principles = $mgmt['governance_principles'] ?? [];
$heroRelPath = ltrim((string) ($trust['hero_image'] ?? 'assets/images/leadership/management-trustee-portrait.webp'), '/');
$heroImageUrl = is_file(__DIR__ . '/' . $heroRelPath)
    ? asset($heroRelPath)
    : asset('assets/images/campus/nd-nakum-campus-original.webp');
$heroImageAlt = (string) ($trust['hero_image_alt'] ?? 'Institutional Management & Trust Leadership Portrait — N.D. Nakum College');
$heroPillars = $trust['pillars'] ?? ['Transparent Governance', 'Academic & Lab Modernization', 'Student Welfare'];

$breadcrumbs = [
    ['label' => 'Home', 'href' => 'index.php'],
    ['label' => 'Institution', 'href' => 'about.php'],
    ['label' => 'Management & Trust']
];

include __DIR__ . '/includes/header.php';
?>

<!-- =========================================================
     1. ATMOSPHERIC MANAGEMENT HERO (ARCHITECTURAL 3D SCENE)
     ========================================================= -->
<section class="page-hero">
  <div class="hero-atmosphere-orb hero-atmosphere-orb--gold" aria-hidden="true"></div>
  <div class="hero-atmosphere-orb hero-atmosphere-orb--blue" aria-hidden="true"></div>

  <div class="container">
    <div class="about-split-hero">
      <div class="management-hero-stagger">
        <?php include __DIR__ . '/includes/breadcrumb.php'; ?>
        <div class="eyebrow">Institutional Governance &amp; Leadership</div>
        <h1 class="page-hero__title">Management &amp; Trust Stewardship</h1>
        <p class="page-hero__lead">
          <?= esc($trust['summary'] ?? '') ?>
        </p>
        <div class="management-hero-pillars" aria-label="Stewardship priorities">
          <?php foreach ($heroPillars as $pillar): ?>
            <span class="management-hero-pillar">
              <span class="management-hero-pillar__dot" aria-hidden="true"></span>
              <span><?= esc($pillar) ?></span>
            </span>
          <?php endforeach; ?>
        </div>
        <div class="management-hero-actions">
          <a href="#governing-body" class="btn btn--gold btn--sm" data-magnetic>Governing Structure</a>
          <a href="<?= esc(page_url('principal.php')) ?>" class="btn btn--outline-gold btn--sm" data-magnetic>Principal's Message</a>
        </div>
      </div>

      <div class="media-frame media-frame--lined card-3d-layer management-hero-portrait" data-tilt-management>
        <img src="<?= esc($heroImageUrl) ?>" alt="<?= esc($heroImageAlt) ?>" loading="eager">
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     2. TRUSTEE & LEADERSHIP PLACEHOLDER CARDS (3D TILT + INNER LINE)
     ========================================================= -->
<section class="section" id="governing-body">
  <div class="container">
    <?php render_section_heading(
      'Governing Body',
      'Board of Trustees &amp; Administration',
      'Institutional governance and academic oversight structure; contact the administrative office for the verified trustee directory.'
    ); ?>

    <div class="grid grid-3 scene-3d-stage" data-animate="stagger">
      <?php foreach ($trustees as $member): ?>
        <article class="card card--inner-lined card-3d-layer trustee-card" data-tilt-management>
          <div class="trustee-card__media media-frame--lined">
            <img src="<?= esc(asset($member['image'] ?? 'assets/images/campus/nd-nakum-campus-original.webp')) ?>" alt="<?= esc($member['role']) ?>" loading="lazy">
          </div>
          <div class="trustee-card__body">
            <span class="placeholder-tag"><?= esc($member['role']) ?></span>
            <h3 style="font-size:1.25rem;"><?= esc($member['name']) ?></h3>
            <p class="font-accent" style="font-size:0.82rem;color:var(--clr-royal-blue);font-weight:700;">
              <?= esc($member['focus']) ?>
            </p>
            <p style="font-size:0.9rem;color:var(--text-secondary);"><?= esc($member['bio']) ?></p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- =========================================================
     3. GOVERNANCE PRINCIPLES
     ========================================================= -->
<section class="section section--navy">
  <div class="container">
    <?php render_section_heading(
      'Administrative Ethos',
      'Pillars of Institutional Stewardship',
      'Guided by long-term academic investment, regulatory compliance, and student-focused decision making.',
      true
    ); ?>

    <div class="grid grid-3 scene-3d-stage governance-principles-grid" data-animate="stagger">
      <?php foreach ($principles as $idx => $item): ?>
        <article class="card card--navy card--inner-lined card-3d-layer" data-tilt-management>
          <span class="font-display text-gold governance-num" style="font-size:2rem;display:block;margin-bottom:0.6rem;">0<?= $idx + 1 ?></span>
          <h3 style="font-size:1.3rem;margin-bottom:0.45rem;"><?= esc($item['title']) ?></h3>
          <p style="font-size:0.92rem;"><?= esc($item['detail']) ?></p>
        </article>
      <?php endforeach; ?>
    </div>

    <div style="text-align:center;margin-top:2.5rem;">
      <a href="<?= esc(page_url('principal.php')) ?>" class="btn btn--gold" data-magnetic>Read Principal's Desk</a>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
