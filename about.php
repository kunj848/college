<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/section-heading.php';

$pageId = 'about';
$pageNamespace = 'about';
$pageTitle = 'About College | N.D. Nakum Nursing & B.C.A. College';
$pageDescription = 'Learn about N.D. Nakum Nursing & B.C.A. College — our educational philosophy, institutional timeline, vision & mission, and campus ethos.';

$inst = $collegeInfo['institution'] ?? [];
$timeline = $collegeInfo['about_timeline_placeholders'] ?? [];
$breadcrumbs = [
    ['label' => 'Home', 'href' => 'index.php'],
    ['label' => 'About College']
];

include __DIR__ . '/includes/header.php';
?>

<!-- =========================================================
     1. EDITORIAL SPLIT-SCREEN HERO
     ========================================================= -->
<section class="page-hero">
  <div class="page-hero__bg-glow" aria-hidden="true"></div>
  <div class="container">
    <div class="about-split-hero">
      <div class="about-hero-stagger">
        <?php include __DIR__ . '/includes/breadcrumb.php'; ?>
        <div class="eyebrow">Institutional Identity</div>
        <h1 class="page-hero__title">Rooted in Values, Built for Modern Disciplines</h1>
        <p class="page-hero__lead">
          N.D. Nakum Nursing &amp; B.C.A. College serves learners seeking disciplined higher education across both healthcare sciences and information technology.
        </p>
        <div style="display:flex;flex-wrap:wrap;gap:0.75rem;">
          <span class="placeholder-tag"><?= esc($inst['established_placeholder'] ?? '') ?></span>
          <span class="placeholder-tag"><?= esc($inst['affiliation_placeholder'] ?? '') ?></span>
        </div>
      </div>

      <div class="media-frame" data-animate="image-mask" style="aspect-ratio:4/3;">
        <img src="<?= esc(asset('assets/images/about-campus.jpg')) ?>" alt="N.D. Nakum College central library and study atrium" loading="eager">
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     2. COLLEGE INTRODUCTION & FLOATING INFO CARDS
     ========================================================= -->
<section class="section">
  <div class="container">
    <div class="editorial-grid">
      <div data-animate="reveal-left">
        <div class="eyebrow">Our Institutional Story</div>
        <h2 class="section-head__title" style="margin-bottom:1.15rem;">Bridging Healthcare Empathy and Digital Precision</h2>
        <p class="lead" style="margin-bottom:1.15rem;">
          Designed as a focused regional center for undergraduate and professional learning in Sihor, Bhavnagar, N.D. Nakum College nurtures students through structured coursework, practical lab immersion, and character-first mentorship.
        </p>
        <p style="color:var(--text-secondary);margin-bottom:1.5rem;">
          Every factual field regarding managing trust details, statutory approvals, and historical establishment dates is centralized in <code>data/college-info.json</code> so verified administrative records can be updated without altering code.
        </p>
        <a href="<?= esc(page_url('academics.php')) ?>" class="btn btn--navy" data-magnetic>Explore Academic Framework</a>
      </div>

      <div class="grid" style="gap:1.15rem;" data-animate="stagger">
        <article class="card">
          <span class="placeholder-tag" style="margin-bottom:0.65rem;">Editable Trust Record</span>
          <h3 style="font-size:1.2rem;margin-bottom:0.35rem;">Managing Trust &amp; Governance</h3>
          <p style="font-size:0.92rem;color:var(--text-secondary);"><?= esc($inst['trust_name_placeholder'] ?? '') ?></p>
        </article>
        <article class="card">
          <span class="placeholder-tag" style="margin-bottom:0.65rem;">Editable Affiliation Record</span>
          <h3 style="font-size:1.2rem;margin-bottom:0.35rem;">University &amp; Council Recognition</h3>
          <p style="font-size:0.92rem;color:var(--text-secondary);">
            <?= esc($inst['affiliation_placeholder'] ?? '') ?><br>
            <?= esc($inst['nursing_council_placeholder'] ?? '') ?>
          </p>
        </article>
        <article class="card">
          <h3 style="font-size:1.2rem;margin-bottom:0.35rem;">Campus Classification</h3>
          <p style="font-size:0.92rem;color:var(--text-secondary);"><?= esc($inst['campus_type'] ?? 'Higher Education Campus') ?> — <?= esc($contactInfo['city'] ?? 'Sihor') ?>, <?= esc($contactInfo['state'] ?? 'Gujarat') ?></p>
        </article>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     3. VISION & MISSION PREVIEW
     ========================================================= -->
<section class="section section--subtle" id="vision-mission">
  <div class="container">
    <?php render_section_heading(
      'Guiding Philosophy',
      'Vision &amp; Mission Preview',
      'A dedicated Vision &amp; Mission page is scheduled in Phase 4; below is our core institutional statement framework.',
      true
    ); ?>

    <div class="grid grid-2" data-animate="stagger">
      <article class="card card--navy" style="border-top:3px solid var(--clr-gold);">
        <div class="eyebrow" style="margin-bottom:0.65rem;">Our Vision</div>
        <h3 style="font-size:1.6rem;margin-bottom:0.85rem;">Accessible, Ethical &amp; Future-Ready Higher Education</h3>
        <p>
          To empower students from Sihor and surrounding regions with modern technological fluency in Computer Applications and disciplined, compassionate competence in Nursing Sciences.
        </p>
      </article>

      <article class="card" style="border-top:3px solid var(--clr-royal-blue);">
        <div class="eyebrow" style="margin-bottom:0.65rem;">Our Mission</div>
        <h3 style="font-size:1.6rem;margin-bottom:0.85rem;">Practice-Led Learning &amp; Holistic Character</h3>
        <p style="color:var(--text-secondary);">
          To deliver structured academic instruction backed by attentive faculty mentorship, well-maintained laboratories, ethical discipline, and community-oriented values.
        </p>
      </article>
    </div>
  </div>
</section>

<!-- =========================================================
     4. ANIMATED SVG INSTITUTIONAL TIMELINE
     ========================================================= -->
<section class="section">
  <div class="container">
    <?php render_section_heading(
      'Institutional Journey',
      'Milestones &amp; Growth Timeline',
      'All milestone years and historical notes are stored as editable placeholders in data/college-info.json pending official verification.',
      true
    ); ?>

    <div class="timeline-wrapper">
      <svg class="timeline-svg-rail" viewBox="0 0 4 600" preserveAspectRatio="none" aria-hidden="true">
        <line x1="2" y1="0" x2="2" y2="600" stroke="rgba(216,181,106,0.22)" stroke-width="2"/>
        <line class="timeline-svg-line" x1="2" y1="0" x2="2" y2="600" stroke="#D8B56A" stroke-width="3"/>
      </svg>

      <?php foreach ($timeline as $step): ?>
        <article class="timeline-item">
          <span class="placeholder-tag" style="margin-bottom:0.55rem;"><?= esc($step['phase']) ?></span>
          <h3 style="font-size:1.3rem;margin-bottom:0.4rem;"><?= esc($step['title']) ?></h3>
          <p style="color:var(--text-secondary);font-size:0.95rem;"><?= esc($step['description']) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- =========================================================
     5. PARALLAX CAMPUS & PHASE 4 GOVERNANCE NOTE
     ========================================================= -->
<section class="section section--navy" id="governance">
  <div class="container">
    <div class="editorial-grid" style="align-items:center;">
      <div class="media-frame" style="aspect-ratio:4/3;">
        <img src="<?= esc(asset('assets/images/campus-life.jpg')) ?>" alt="Students engaging in academic dialogue at N.D. Nakum College" data-animate="parallax" loading="lazy">
      </div>
      <div id="leadership" data-animate="reveal-right">
        <div class="eyebrow">Leadership &amp; Governance</div>
        <h2 class="section-head__title" style="margin-bottom:1rem;">Transparent Institutional Stewardship</h2>
        <p class="lead" style="margin-bottom:1.25rem;">
          Dedicated Management Profiles, Principal's Message, and Vision &amp; Mission standalone pages will be unlocked in Phase 4 once verified names, portraits, and official statements are supplied.
        </p>
        <div style="display:flex;flex-wrap:wrap;gap:0.9rem;">
          <a href="<?= esc(page_url('academics.php')) ?>" class="btn btn--gold" data-magnetic>Explore Academics</a>
          <a href="<?= esc(page_url('index.php#admissions-inquiry')) ?>" class="btn btn--outline-gold">Admissions Inquiry</a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
