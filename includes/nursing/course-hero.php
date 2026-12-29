<?php
/**
 * Reusable Nursing Course Hero + Interactive 3D Stage Component
 * Expects: $course (array), $breadcrumbs (array), $sceneMode (string)
 */
$sceneMode = $sceneMode ?? ($course['id'] ?? 'gnm');
$hotspotsMap = [
    'anm' => [
        ['label' => 'Community Health & Outreach', 'detail' => 'Primary maternal-child support, home visits & preventive education.'],
        ['label' => 'Primary First Aid & Hygiene', 'detail' => 'Safe bedside comfort, vital monitoring & infection prevention.'],
        ['label' => 'Maternal & Child Care', 'detail' => 'Antenatal guidance, immunization readiness & rural clinical care.']
    ],
    'gnm' => [
        ['label' => 'Stethoscope & Acoustic Assessment', 'detail' => 'Foundational vital-sign auscultation & patient bedside checkups.'],
        ['label' => 'Ward Nursing & First Aid Kit', 'detail' => 'Aseptic dressing, medication safety & emergency ward readiness.'],
        ['label' => 'Maternal & Community Care', 'detail' => 'Midwifery foundations & preventive public health education.']
    ],
    'pb-bsc-nursing' => [
        ['label' => 'Clinical Leadership Layer', 'detail' => 'Upgrading RNRM diploma skills to ward supervision & administration.'],
        ['label' => 'Advanced Nursing Practice', 'detail' => 'Integrating pathophysiology, pedagogy & clinical decision-making.'],
        ['label' => 'Research Literacy Beacon', 'detail' => 'Evidence-based care planning & postgraduate readiness.']
    ],
    'bsc-nursing' => [
        ['label' => 'Cardiovascular & Vital Pulse Console', 'detail' => 'Applied anatomy, physiology & patient hemodynamic monitoring concepts.'],
        ['label' => 'Respiratory & Thoracic Ring', 'detail' => 'Cardiopulmonary assessment, oxygenation & adult health care.'],
        ['label' => 'Research & Informatics Lattice', 'detail' => 'Clinical ethics, biostatistics, nursing management & safety protocols.']
    ],
    'msc-nursing' => [
        ['label' => 'Postgraduate Research Helix', 'detail' => 'Biostatistics, empirical thesis design & evidence synthesis.'],
        ['label' => 'Specialty Clinical Tracks', 'detail' => 'Advanced clinical inquiry (subject to official campus approval).'],
        ['label' => 'Academic & Leadership Orbit', 'detail' => 'Preparing nursing educators, administrators & clinical specialists.']
    ]
];
$hotspots = $hotspotsMap[$sceneMode] ?? $hotspotsMap['gnm'];
?>
<section class="page-hero nursing-hero nursing-course-hero">
  <div class="hero-atmosphere-orb hero-atmosphere-orb--blue" aria-hidden="true"></div>
  <div class="hero-atmosphere-orb hero-atmosphere-orb--gold" aria-hidden="true"></div>

  <div class="container">
    <div class="about-split-hero">
      <div class="nursing-hero-stagger">
        <?php include __DIR__ . '/../breadcrumb.php'; ?>
        <div class="eyebrow"><?= esc($course['level'] ?? 'Nursing Program') ?></div>

        <svg class="pulse-line-svg" viewBox="0 0 320 44" aria-hidden="true">
          <path class="pulse-line-path" d="M2 24 H84 L102 8 L120 38 L138 14 L152 24 H318"/>
        </svg>

        <h1 class="page-hero__title"><?= esc($course['title'] ?? '') ?></h1>
        <p class="page-hero__lead"><?= esc($course['hero_tagline'] ?? '') ?></p>

        <div class="nursing-course-meta-chips">
          <span class="nursing-meta-pill"><strong>Duration:</strong> <?= esc($course['duration'] ?? '') ?></span>
          <span class="nursing-meta-pill"><strong>Level:</strong> <?= esc($course['level'] ?? '') ?></span>
        </div>

        <div style="display:flex;flex-wrap:wrap;gap:0.9rem;margin-top:1.5rem;">
          <a href="#course-overview" class="btn btn--gold" data-magnetic>Course Details</a>
          <a href="<?= esc(page_url('index.php#admissions-inquiry')) ?>" class="btn btn--outline-gold">Admission Enquiry</a>
        </div>
      </div>

      <!-- Interactive Three.js 3D Educational Viewer Stage (Image -> GLB Check -> 3D or Keep Image) -->
      <div class="nursing-3d-stage card--inner-lined" data-nursing-3d-stage data-scene="<?= esc($sceneMode) ?>" data-nursing-glb-url="<?= esc(asset('assets/models/nursing-clinical.glb')) ?>">
        <div class="nursing-3d-stage__hud">
          <span class="nursing-3d-stage__badge" data-nursing-stage-status>Clinical Care Preview</span>
          <button type="button" class="nursing-3d-reset-btn" data-nursing-3d-reset>Reset View</button>
        </div>

        <div class="nursing-3d-viewport">
          <div class="nursing-3d-fallback">
            <picture>
              <source srcset="<?= esc(asset('assets/images/departments/nursing-department.webp')) ?>" type="image/webp">
              <img src="<?= esc(asset('assets/images/departments/nursing-department.jpg')) ?>" alt="Clinical nursing assessment and vital-signs care visual for <?= esc($course['short_title'] ?? 'Nursing') ?>" loading="eager">
            </picture>
          </div>
          <canvas class="nursing-3d-canvas" data-nursing-3d-canvas aria-label="Interactive 3D nursing educational model for <?= esc($course['short_title'] ?? 'Nursing') ?>"></canvas>
        </div>

        <div class="nursing-3d-hotspots" role="group" aria-label="3D Learning Hotspots">
          <?php foreach ($hotspots as $idx => $hs): ?>
            <button type="button" class="nursing-hotspot-btn <?= $idx === 0 ? 'is-active' : '' ?>" data-hotspot-index="<?= $idx ?>" data-hotspot-detail="<?= esc($hs['detail']) ?>">
              <?= esc($hs['label']) ?>
            </button>
          <?php endforeach; ?>
        </div>
        <p class="nursing-3d-caption" data-hotspot-caption><?= esc($hotspots[0]['detail'] ?? '') ?></p>
      </div>
    </div>
  </div>
</section>
