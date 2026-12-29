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
  <div class="hero-atmosphere-orb hero-atmosphere-orb--gold" aria-hidden="true"></div>
  <div class="hero-atmosphere-orb hero-atmosphere-orb--blue" aria-hidden="true"></div>
  <div class="container">
    <div class="about-split-hero">
      <div class="about-hero-stagger">
        <?php include __DIR__ . '/includes/breadcrumb.php'; ?>
        <div class="eyebrow">Institutional Identity</div>
        <h1 class="page-hero__title">Rooted in Values, Built for Modern Disciplines</h1>
        <p class="page-hero__lead">
          Welcome to N. D. Nakum Nursing &amp; B.C.A. College, Bhavnagar, an educational institution committed to providing quality higher education in Nursing and Computer Applications. Our college is dedicated to nurturing young minds, developing professional competencies, and empowering students to build successful careers in the rapidly evolving fields of healthcare and information technology.
        </p>
      </div>

      <div class="media-frame media-frame--lined card-3d-layer" data-animate="image-mask" style="aspect-ratio:4/3;">
        <img src="<?= esc(asset('assets/images/campus/nd-nakum-campus-original.webp')) ?>" alt="N.D. Nakum Institute of Nursing &amp; B.C.A. College campus building in Sihor, Bhavnagar" loading="eager">
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     2. WHO WE ARE & COLLEGE INTRODUCTION
     ========================================================= -->
<section class="section">
  <div class="container">
    <div class="editorial-grid">
      <div data-animate="reveal-left">
        <div class="eyebrow">Educational Approach</div>
        <h2 class="section-head__title" style="margin-bottom:1.15rem;">Disciplined Learning for Modern Careers</h2>
        <p class="lead" style="margin-bottom:1.1rem;">
          At N. D. Nakum College, we believe that education is a powerful foundation for personal growth, professional success, and social development. Our educational approach combines academic knowledge, practical experience, ethical values, and personality development to prepare students for the challenges and opportunities of the modern world.
        </p>
        <p style="color:var(--text-secondary);margin-bottom:1.6rem;">
          The institution strives to create a disciplined, supportive, and inspiring academic environment where students can explore their potential, develop their individual strengths, and achieve their educational and professional aspirations.
        </p>

        <div class="eyebrow" style="margin-bottom:0.55rem;">Who We Are</div>
        <h3 style="font-size:1.55rem;margin-bottom:0.85rem;">Healthcare Compassion &amp; Digital Competence</h3>
        <p style="color:var(--text-secondary);margin-bottom:1rem;">
          N. D. Nakum Nursing &amp; B.C.A. College brings together two important pillars of modern society — healthcare and technology. Through our academic programmes, we aim to develop skilled professionals who can contribute meaningfully to their respective fields.
        </p>
        <p style="color:var(--text-secondary);margin-bottom:1rem;">
          <strong>Nursing Programmes:</strong> Our Nursing programmes focus on developing compassionate healthcare professionals equipped with clinical knowledge, practical competencies, patient-care skills, and professional ethics.
        </p>
        <p style="color:var(--text-secondary);margin-bottom:1rem;">
          <strong>B.C.A. Programme:</strong> Our B.C.A. programme focuses on developing technically competent individuals with knowledge of computer programming, software development, database management, web technologies, and emerging digital technologies.
        </p>
        <p style="color:var(--clr-deep-navy);font-weight:500;margin-bottom:1.6rem;">
          We encourage students to become independent learners, responsible citizens, creative thinkers, and confident professionals.
        </p>
        <a href="<?= esc(page_url('academics.php')) ?>" class="btn btn--navy" data-magnetic>Explore Academic Framework</a>
      </div>

      <div class="grid" style="gap:1.15rem;" data-animate="stagger">
        <article class="card">
          <span class="placeholder-tag" style="margin-bottom:0.65rem;">Governance Record</span>
          <h3 style="font-size:1.2rem;margin-bottom:0.35rem;">Managing Trust &amp; Governance</h3>
          <p style="font-size:0.92rem;color:var(--text-secondary);"><?= esc($inst['trust_name_placeholder'] ?? '') ?></p>
        </article>
        <article class="card">
          <span class="placeholder-tag" style="margin-bottom:0.65rem;">Regulatory Record</span>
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
      'Explore our institutional purpose below or visit the dedicated Vision &amp; Mission page for core values.',
      true
    ); ?>

    <div class="grid grid-2 scene-3d-stage" data-animate="stagger">
      <article class="card card--navy card--inner-lined card-3d-layer" style="border-top:3px solid var(--clr-gold);">
        <div class="eyebrow" style="margin-bottom:0.65rem;">Our Vision</div>
        <h3 style="font-size:1.6rem;margin-bottom:0.85rem;">Accessible, Ethical &amp; Future-Ready Higher Education</h3>
        <p style="margin-bottom:1.1rem;">
          To empower students from Sihor and surrounding regions with modern technological fluency in Computer Applications and disciplined, compassionate competence in Nursing Sciences.
        </p>
        <a href="<?= esc(page_url('vision-mission.php')) ?>" class="btn btn--outline-gold btn--sm">Read Vision &amp; Mission</a>
      </article>

      <article class="card card--inner-lined card-3d-layer" style="border-top:3px solid var(--clr-royal-blue);">
        <div class="eyebrow" style="margin-bottom:0.65rem;">Our Mission</div>
        <h3 style="font-size:1.6rem;margin-bottom:0.85rem;">Practice-Led Learning &amp; Holistic Character</h3>
        <p style="color:var(--text-secondary);margin-bottom:1.1rem;">
          To deliver structured academic instruction backed by attentive faculty mentorship, well-maintained laboratories, ethical discipline, and community-oriented values.
        </p>
        <a href="<?= esc(page_url('vision-mission.php')) ?>" class="btn btn--navy btn--sm">Explore Core Values</a>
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
      'Key phases shaping academic growth, computing workstations, and healthcare skills infrastructure on campus.',
      true
    ); ?>

    <div class="timeline-wrapper">
      <svg class="timeline-svg-rail" viewBox="0 0 4 600" preserveAspectRatio="none" aria-hidden="true">
        <line x1="2" y1="0" x2="2" y2="600" stroke="rgba(216,181,106,0.22)" stroke-width="2" />
        <line class="timeline-svg-line" x1="2" y1="0" x2="2" y2="600" stroke="#D8B56A" stroke-width="3" />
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
        <img src="<?= esc(asset('assets/images/campus/nd-nakum-building-original.webp')) ?>" alt="N.D. Nakum Institute of Nursing &amp; B.C.A. College main academic building" data-animate="parallax" loading="lazy">
      </div>
      <div id="leadership" data-animate="reveal-right">
        <div class="eyebrow">Leadership &amp; Governance</div>
        <h2 class="section-head__title" style="margin-bottom:1rem;">Transparent Institutional Stewardship</h2>
        <p class="lead" style="margin-bottom:1.25rem;">
          Explore our dedicated Management &amp; Trust governance structure and the Principal's Desk address for institutional vision and administrative stewardship.
        </p>
        <div style="display:flex;flex-wrap:wrap;gap:0.9rem;">
          <a href="<?= esc(page_url('management.php')) ?>" class="btn btn--gold" data-magnetic>Management &amp; Trust</a>
          <a href="<?= esc(page_url('principal.php')) ?>" class="btn btn--outline-gold">Principal's Desk</a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>