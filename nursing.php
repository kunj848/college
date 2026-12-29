<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/section-heading.php';

$pageId = 'nursing';
$pageNamespace = 'nursing';
$pageTitle = 'Nursing Department | N. D. NAKUM Nursing & B.C.A. College, Bhavnagar';
$pageDescription = 'Explore Nursing Education at N. D. NAKUM Nursing College, Sihor, Bhavnagar — GNM, Post Basic B.Sc. Nursing, B.Sc. Nursing, M.Sc. Nursing, INC guidelines, 3D learning models, and transparent verification.';
$pageKeywords = 'N. D. NAKUM Nursing College, Nursing College in Bhavnagar, Nursing Courses in Gujarat, GNM Nursing Course, B.Sc. Nursing Course, Post Basic B.Sc. Nursing, M.Sc. Nursing';

$breadcrumbs = [
    ['label' => 'Home', 'href' => 'index.php'],
    ['label' => 'Academics', 'href' => 'academics.php'],
    ['label' => 'Nursing Department']
];

$schemaOrg = [
    '@context' => 'https://schema.org',
    '@type' => 'EducationalOrganization',
    'name' => $siteName,
    'url' => ($collegeInfo['seo']['canonical_base'] ?? '') . 'nursing.php',
    'address' => [
        '@type' => 'PostalAddress',
        'addressLocality' => 'Sihor, Bhavnagar',
        'addressRegion' => 'Gujarat',
        'postalCode' => '364240',
        'addressCountry' => 'IN'
    ]
];
$extraHeadHtml = '<script type="application/ld+json">' . json_encode($schemaOrg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';

$clinicalAreas = $nursingCurriculumData['clinical_areas_overview'] ?? [];
$labsOverview = $nursingCurriculumData['laboratories_overview'] ?? [];
$pathway = $nursingEn['pathway'] ?? [];

include __DIR__ . '/includes/header.php';
?>

<!-- =========================================================
     SECTION 1: CINEMATIC NURSING HERO + 3D MEDICAL STAGE
     ========================================================= -->
<section class="page-hero nursing-hero">
  <div class="hero-atmosphere-orb hero-atmosphere-orb--blue" aria-hidden="true"></div>
  <div class="hero-atmosphere-orb hero-atmosphere-orb--gold" aria-hidden="true"></div>

  <div class="container">
    <div class="about-split-hero">
      <div class="nursing-hero-stagger">
        <?php include __DIR__ . '/includes/breadcrumb.php'; ?>

        <svg class="pulse-line-svg" viewBox="0 0 320 44" aria-hidden="true">
          <path class="pulse-line-path" d="M2 24 H84 L102 8 L120 38 L138 14 L152 24 H318"/>
        </svg>

        <div>
          <div class="eyebrow"><?= esc($nursingEn['hero']['eyebrow']) ?></div>
          <h1 class="page-hero__title"><?= esc($nursingEn['hero']['title']) ?></h1>
          <p class="page-hero__lead"><?= esc($nursingEn['hero']['description']) ?></p>
        </div>

        <div style="display:flex;flex-wrap:wrap;gap:0.9rem;">
          <a href="#nursing-programs" class="btn btn--gold" data-magnetic><?= esc($nursingEn['hero']['cta_programs']) ?></a>
          <a href="<?= esc(page_url('index.php#admissions-inquiry')) ?>" class="btn btn--outline-gold"><?= esc($nursingEn['hero']['cta_enquiry']) ?></a>
        </div>
      </div>

      <!-- Interactive 3D Nursing Visual (Image -> GLB Check -> 3D or Keep Image) -->
      <div class="nursing-3d-stage card--inner-lined" data-nursing-3d-stage data-scene="nursing-overview" data-nursing-glb-url="<?= esc(asset('assets/models/nursing-clinical.glb')) ?>">
        <div class="nursing-3d-stage__hud">
          <span class="nursing-3d-stage__badge" data-nursing-stage-status>Clinical Care Preview</span>
          <button type="button" class="nursing-3d-reset-btn" data-nursing-3d-reset>Reset View</button>
        </div>
        <div class="nursing-3d-viewport">
          <div class="nursing-3d-fallback">
            <picture>
              <source srcset="<?= esc(asset('assets/images/departments/nursing-department.webp')) ?>" type="image/webp">
              <img src="<?= esc(asset('assets/images/departments/nursing-department.jpg')) ?>" alt="Clinical nursing assessment and vital-signs care visual" loading="eager">
            </picture>
          </div>
          <canvas class="nursing-3d-canvas" data-nursing-3d-canvas aria-label="Interactive 3D Nursing Care & Medical Equipment Visualization"></canvas>
        </div>
        <div class="nursing-3d-hotspots" role="group" aria-label="3D Nursing Focus Areas">
          <button type="button" class="nursing-hotspot-btn is-active" data-hotspot-index="0" data-hotspot-detail="Foundational clinical assessment, vital signs monitoring, and patient safety protocols.">Clinical Assessment</button>
          <button type="button" class="nursing-hotspot-btn" data-hotspot-index="1" data-hotspot-detail="Sterile procedures, bedside nursing care, and first-aid readiness kits.">Ward Readiness</button>
          <button type="button" class="nursing-hotspot-btn" data-hotspot-index="2" data-hotspot-detail="Preventive community outreach, maternal health, and compassionate bedside ethics.">Community &amp; Ethics</button>
        </div>
        <p class="nursing-3d-caption" data-hotspot-caption>Foundational clinical assessment, vital signs monitoring, and patient safety protocols.</p>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     SECTION 2: NURSING DEPARTMENT INTRODUCTION (EN / GU)
     ========================================================= -->
<section class="section">
  <div class="container">
    <div>
      <?php render_section_heading(
        $nursingEn['intro']['eyebrow'],
        $nursingEn['intro']['title'],
        $nursingEn['intro']['description']
      ); ?>
      <div class="grid grid-4 scene-3d-stage" data-animate="stagger">
        <?php foreach ($nursingEn['intro']['pillars'] as $pillar): ?>
          <article class="card nursing-care-card card--inner-lined card-3d-layer" data-tilt-nursing>
            <div class="icon-badge nursing-float-symbol" style="margin-bottom:1rem;color:var(--clr-medical-teal);" aria-hidden="true">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
            </div>
            <h3 style="font-size:1.18rem;margin-bottom:0.45rem;"><?= esc($pillar['title']) ?></h3>
            <p style="font-size:0.9rem;color:var(--text-secondary);"><?= esc($pillar['desc']) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     SECTION 3: EXPLORE NURSING PROGRAMS (4 3D COURSE CARDS)
     ========================================================= -->
<section class="section section--subtle" id="nursing-programs">
  <div class="container">
    <?php render_section_heading(
      'Academic Programs',
      'Explore Nursing Courses &amp; National INC Frameworks',
      'Select any program below to view full duration, INC eligibility rules, learning areas, and campus verification status.'
    ); ?>

    <div class="grid grid-2 scene-3d-stage" data-animate="stagger">
      <?php foreach ($nursingCoursesData as $cid => $courseCard): ?>
        <?php $courseElig = $nursingEligibilityData[$cid] ?? []; ?>
        <?php include __DIR__ . '/includes/nursing/course-card.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- =========================================================
     SECTION 4: INTERACTIVE NURSING CAREER PATHWAYS
     ========================================================= -->
<section class="section" id="nursing-pathways">
  <div class="container">
    <?php render_section_heading(
      $pathway['eyebrow'],
      $pathway['title'],
      $pathway['subtitle'],
      true
    ); ?>

    <div class="grid" style="gap:1.5rem;" data-animate="stagger">
      <article class="card card--inner-lined pathway-track-card">
        <span class="source-pill">Pathway A</span>
        <h3 style="font-size:1.3rem;margin-top:0.65rem;"><?= esc($pathway['pathway_a_label']) ?></h3>
        <div class="pathway-steps">
          <?php foreach ($pathway['pathway_a_steps'] as $i => $step): ?>
            <?php if ($i > 0): ?><span class="pathway-step-arrow" aria-hidden="true">&rarr;</span><?php endif; ?>
            <span class="pathway-step-node"><?= esc($step) ?></span>
          <?php endforeach; ?>
        </div>
      </article>

      <article class="card card--inner-lined pathway-track-card">
        <span class="source-pill">Pathway B</span>
        <h3 style="font-size:1.3rem;margin-top:0.65rem;"><?= esc($pathway['pathway_b_label']) ?></h3>
        <div class="pathway-steps">
          <?php foreach ($pathway['pathway_b_steps'] as $i => $step): ?>
            <?php if ($i > 0): ?><span class="pathway-step-arrow" aria-hidden="true">&rarr;</span><?php endif; ?>
            <span class="pathway-step-node"><?= esc($step) ?></span>
          <?php endforeach; ?>
        </div>
      </article>
    </div>
  </div>
</section>

<!-- =========================================================
     INTERACTIVE COURSE COMPARISON MATRIX
     ========================================================= -->
<?php include __DIR__ . '/includes/nursing/course-comparison.php'; ?>

<!-- =========================================================
     SECTION 5: CLINICAL LEARNING EXPERIENCE
     ========================================================= -->
<section class="section section--navy" id="clinical-training">
  <div class="container">
    <?php render_section_heading(
      'Clinical Education Domains',
      'Supervised Clinical &amp; Patient Safety Areas',
      'Core clinical domains prescribed across nursing education. Specific partner hospital MOUs for this campus remain PENDING_VERIFICATION until official documentation is provided.'
    ); ?>

    <div class="grid grid-4" data-animate="stagger">
      <?php foreach ($clinicalAreas as $area): ?>
        <article class="card card--navy card--inner-lined">
          <h3 style="font-size:1.12rem;margin-bottom:0.45rem;color:#5EEAD4;"><?= esc($area['name']) ?></h3>
          <p style="font-size:0.88rem;"><?= esc($area['desc']) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- =========================================================
     SECTION 6: NURSING LABORATORIES
     ========================================================= -->
<section class="section section--subtle" id="nursing-labs">
  <div class="container">
    <?php render_section_heading(
      'Practical Infrastructure',
      'Nursing Skills &amp; Demonstration Laboratories',
      'Standard nursing education laboratories as outlined under national norms. Campus-specific lab inventory and inspection details are marked PENDING_VERIFICATION.',
      true
    ); ?>

    <div class="grid grid-3" data-animate="stagger">
      <?php foreach ($labsOverview as $idx => $lab): ?>
        <article class="card card--inner-lined">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;margin-bottom:0.6rem;">
            <span class="eyebrow" style="margin:0;">Lab 0<?= $idx + 1 ?></span>
            <span class="pending-badge"><?= esc($lab['status']) ?></span>
          </div>
          <h3 style="font-size:1.2rem;margin-bottom:0.45rem;"><?= esc($lab['name']) ?></h3>
          <p style="font-size:0.9rem;color:var(--text-secondary);"><?= esc($lab['desc']) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- =========================================================
     SECTION 7: RECOGNITION & AFFILIATION LEDGER
     ========================================================= -->
<?php include __DIR__ . '/includes/nursing/course-sources.php'; ?>

<!-- =========================================================
     SECTION 8: CAREER OPPORTUNITIES
     ========================================================= -->
<section class="section section--subtle">
  <div class="container">
    <?php render_section_heading(
      'Professional Horizons',
      'Potential Nursing Career Opportunities',
      $nursingEn['careers_disclaimer'],
      true
    ); ?>

    <div class="grid grid-4" data-animate="stagger">
      <?php
      $allCareers = ['Staff Nurse', 'Registered Nurse (RNRM)', 'Community Health Nurse', 'Clinical Nurse', 'Nursing Tutor / Educator', 'Nursing Administrator', 'Nursing Researcher', 'Specialized Nursing Professional'];
      foreach ($allCareers as $role):
      ?>
        <article class="card card--inner-lined" style="text-align:center;padding:1.5rem 1.25rem;">
          <h3 style="font-size:1.12rem;color:var(--clr-deep-navy);"><?= esc($role) ?></h3>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- =========================================================
     REPRESENTATIVE NURSING VISUAL GALLERY
     ========================================================= -->
<section class="section" id="nursing-gallery">
  <div class="container">
    <?php render_section_heading(
      'Visual Showcase',
      'N.D. Nakum Campus Building View',
      'Authentic campus exterior photograph of N.D. Nakum Institute of Nursing &amp; B.C.A. College, Sihor, Bhavnagar.'
    ); ?>

    <div class="grid grid-2" data-animate="stagger">
      <a href="<?= esc(asset('assets/images/campus/nd-nakum-campus-original.jpg')) ?>" class="media-frame media-frame--lined glightbox" data-type="image" data-gallery="nursing-gallery" data-title="N.D. Nakum Institute — Campus Academic Complex" style="aspect-ratio:16/10;">
        <img src="<?= esc(asset('assets/images/campus/nd-nakum-campus-original.webp')) ?>" alt="N.D. Nakum Institute of Nursing &amp; B.C.A. College campus complex in Sihor, Bhavnagar" loading="lazy">
      </a>
      <a href="<?= esc(asset('assets/images/campus/nd-nakum-building-original.jpg')) ?>" class="media-frame media-frame--lined glightbox" data-type="image" data-gallery="nursing-gallery" data-title="Department of Nursing Sciences — Main Academic Building" style="aspect-ratio:16/10;">
        <img src="<?= esc(asset('assets/images/campus/nd-nakum-building-original.webp')) ?>" alt="Department of Nursing Sciences main academic building in Sihor" loading="lazy">
      </a>
    </div>
  </div>
</section>

<!-- =========================================================
     DYNAMIC NURSING ACTIVITIES & GALLERY HIGHLIGHTS
     ========================================================= -->
<section class="section section--subtle" id="nursing-activities">
  <div class="container">
    <?php render_section_heading(
      'Nursing Department Activities',
      'Clinical Camps, Workshops &amp; Academic Events',
      'Published Nursing Wing and College-wide activities curated by the college administration.',
      true
    ); ?>

    <?php $nursingActivities = nd_get_published_activities('Nursing', null, null); ?>
    <?php if (empty($nursingActivities)): ?>
      <?php nd_render_maintenance_state('activity', 'Nursing Activities'); ?>
    <?php else: ?>
      <div class="grid grid-3" data-animate="stagger">
        <?php foreach ($nursingActivities as $nAct):
          $cover = nd_activity_cover_image($nAct);
          $coverUrl = $cover ? nd_activity_media_url((string) $nAct['id'], (string) $cover['stored_filename']) : '';
        ?>
          <article class="card card--inner-lined activity-event-card">
            <?php if ($coverUrl !== ''): ?>
              <a href="<?= esc($coverUrl) ?>" class="activity-event-card__media media-frame glightbox" data-type="image" data-gallery="nurs-act-<?= esc($nAct['id']) ?>" data-title="<?= esc($nAct['title'] ?? '') ?>">
                <img src="<?= esc($coverUrl) ?>" alt="<?= esc($nAct['title'] ?? '') ?>" loading="lazy">
                <span class="activity-event-card__dept"><?= esc($nAct['department'] ?? 'Nursing') ?></span>
              </a>
            <?php endif; ?>
            <div class="activity-event-card__meta">
              <span class="placeholder-tag"><?= esc($nAct['category'] ?? 'Nursing') ?></span>
              <span class="activity-event-card__date"><?= esc($nAct['activity_date'] ?? '') ?></span>
            </div>
            <h3 class="activity-event-card__title"><?= esc($nAct['title'] ?? '') ?></h3>
            <?php if (!empty($nAct['nursing_course'])): ?>
              <p style="font-size:0.78rem;font-weight:700;color:var(--clr-royal-blue);margin-bottom:0.35rem;">Track: <?= esc($allCourses[$nAct['nursing_course']]['short_title'] ?? strtoupper((string) $nAct['nursing_course'])) ?></p>
            <?php endif; ?>
            <p class="activity-event-card__desc"><?= esc($nAct['short_description'] ?? '') ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- =========================================================
     SECTION 9: NURSING FAQ ACCORDION
     ========================================================= -->
<?php include __DIR__ . '/includes/nursing/course-faq.php'; ?>

<!-- =========================================================
     SECTION 10: ADMISSION CALL TO ACTION
     ========================================================= -->
<?php include __DIR__ . '/includes/nursing/admission-cta.php'; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
