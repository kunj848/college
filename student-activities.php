<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/section-heading.php';

$pageId = 'student-activities';
$pageNamespace = 'student-activities';
$pageTitle = 'Student Activities & Clubs | N.D. Nakum Nursing & B.C.A. College';
$pageDescription = 'Co-curricular student societies, coding circles, nursing community health cells, and leadership forums at N.D. Nakum College.';

$clubs = $eventsData['clubs'] ?? [];
$publishedActivities = nd_get_published_activities(null, null, null);
$breadcrumbs = [
    ['label' => 'Home', 'href' => 'index.php'],
    ['label' => 'Activities', 'href' => 'events.php'],
    ['label' => 'Student Activities']
];

include __DIR__ . '/includes/header.php';
?>

<!-- =========================================================
     1. STUDENT ACTIVITIES HERO
     ========================================================= -->
<section class="page-hero">
  <div class="hero-atmosphere-orb hero-atmosphere-orb--gold" aria-hidden="true"></div>
  <div class="hero-atmosphere-orb hero-atmosphere-orb--blue" aria-hidden="true"></div>

  <div class="container">
    <div class="activity-hero-stagger">
      <?php include __DIR__ . '/includes/breadcrumb.php'; ?>
      <div class="eyebrow">Co-Curricular Life &amp; Leadership</div>
      <h1 class="page-hero__title">Student Societies, Coding Circles &amp; Community Outreach</h1>
      <p class="page-hero__lead">
        Education at N.D. Nakum College extends beyond lecture halls through collaborative coding cells, preventive healthcare drives, literary debates, and campus cultural initiatives.
      </p>
      <div class="activity-hero-actions">
        <a href="#campus-societies" class="btn btn--gold btn--sm" data-magnetic>View Student Clubs</a>
        <a href="<?= esc(page_url('gallery.php')) ?>" class="btn btn--outline-gold btn--sm" data-magnetic>Explore Campus Gallery</a>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     2. CO-CURRICULAR CLUBS GRID (3D TILT + INNER LINED)
     ========================================================= -->
<section class="section" id="campus-societies">
  <div class="container">
    <?php render_section_heading(
      'Active Student Forums',
      'Departmental &amp; Campus-Wide Societies',
      'Six focused student cells fostering technical collaboration, public health engagement, communication confidence, and campus camaraderie.'
    ); ?>

    <div class="grid grid-3 scene-3d-stage" data-animate="stagger">
      <?php foreach ($clubs as $idx => $club): ?>
        <article class="card card--inner-lined card-3d-layer activity-club-card" data-tilt-activity>
          <div class="activity-club-card__top">
            <span class="activity-club-card__num font-display">0<?= $idx + 1 ?></span>
            <span class="placeholder-tag"><?= esc($club['wing'] ?? 'All Students') ?></span>
          </div>
          <span class="activity-club-card__tag font-accent"><?= esc($club['tag'] ?? '') ?></span>
          <h3 class="activity-club-card__title"><?= esc($club['title']) ?></h3>
          <p class="activity-club-card__desc"><?= esc($club['description']) ?></p>
          <div class="activity-club-card__focus">
            <strong>Core Focus:</strong> <span><?= esc($club['focus'] ?? '') ?></span>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- =========================================================
     3. INTERDISCIPLINARY COLLABORATION (NAVY)
     ========================================================= -->
<section class="section section--navy">
  <div class="container">
    <div class="editorial-grid">
      <div data-animate="reveal-left">
        <div class="eyebrow">Holistic Formation</div>
        <h2 class="section-head__title" style="color:#FFFFFF;margin-bottom:1rem;">Where Technical Logic Meets Human Empathy</h2>
        <p style="color:rgba(255,255,255,0.82);margin-bottom:1.15rem;">
          Bringing B.C.A. technologists and Nursing caregivers together on one Sihor campus creates unique peer learning—from digital health literacy projects to joint seminar presentations and community service days.
        </p>
        <div style="display:flex;flex-wrap:wrap;gap:0.85rem;margin-top:1.5rem;">
          <a href="<?= esc(page_url('events.php')) ?>" class="btn btn--gold btn--sm" data-magnetic>Events &amp; Calendar</a>
          <a href="<?= esc(page_url('achievements.php')) ?>" class="btn btn--outline-gold btn--sm" data-magnetic>Institutional Achievements</a>
        </div>
      </div>

      <div class="grid" style="gap:1rem;" data-animate="stagger">
        <article class="card card--navy card--inner-lined card-3d-layer" data-tilt-activity>
          <h3 style="font-size:1.18rem;margin-bottom:0.35rem;">Peer Mentorship &amp; Study Circles</h3>
          <p style="font-size:0.9rem;">Guided peer revision sessions helping first-year learners adapt smoothly to university labs and practical schedules.</p>
        </article>
        <article class="card card--navy card--inner-lined card-3d-layer" data-tilt-activity>
          <h3 style="font-size:1.18rem;margin-bottom:0.35rem;">Community Outreach Responsibility</h3>
          <p style="font-size:0.9rem;">Regional health education and digital awareness visits nurturing civic care across Sihor and Bhavnagar.</p>
        </article>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     4. PUBLISHED STUDENT ACTIVITIES & PHOTO HIGHLIGHTS
     ========================================================= -->
<section class="section section--subtle" id="published-student-activities">
  <div class="container">
    <?php render_section_heading(
      'Latest Campus Highlights',
      'Recent Student Activities &amp; Photographs',
      'Dynamic record of published co-curricular workshops, camps, and student initiatives.'
    ); ?>

    <?php if (empty($publishedActivities)): ?>
      <?php nd_render_maintenance_state('activity', 'Student Activity Highlights'); ?>
    <?php else: ?>
      <div class="grid grid-3 scene-3d-stage" data-animate="stagger">
        <?php foreach (array_slice($publishedActivities, 0, 6) as $act):
          $cover = nd_activity_cover_image($act);
          $coverUrl = $cover ? nd_activity_media_url((string) $act['id'], (string) $cover['stored_filename']) : '';
        ?>
          <article class="card card--inner-lined card-3d-layer activity-event-card" data-tilt-activity>
            <?php if ($coverUrl !== ''): ?>
              <a href="<?= esc($coverUrl) ?>" class="activity-event-card__media media-frame glightbox" data-type="image" data-gallery="stu-act-<?= esc($act['id']) ?>" data-title="<?= esc($act['title'] ?? '') ?>">
                <img src="<?= esc($coverUrl) ?>" alt="<?= esc($act['title'] ?? '') ?>" loading="lazy">
                <span class="activity-event-card__dept"><?= esc($act['department'] ?? '') ?></span>
              </a>
            <?php endif; ?>
            <div class="activity-event-card__meta">
              <span class="placeholder-tag"><?= esc($act['category'] ?? 'Activity') ?></span>
              <span class="activity-event-card__date"><?= esc($act['activity_date'] ?? '') ?></span>
            </div>
            <h3 class="activity-event-card__title"><?= esc($act['title'] ?? '') ?></h3>
            <p class="activity-event-card__desc"><?= esc($act['short_description'] ?? '') ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
