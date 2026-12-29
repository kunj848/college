<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/section-heading.php';

$pageId = 'events';
$pageNamespace = 'events';
$pageTitle = 'Events & Academic Calendar | N.D. Nakum Nursing & B.C.A. College';
$pageDescription = 'Explore technical symposiums, nursing awareness camps, cultural orientation programs, and campus workshops at N.D. Nakum College.';

$dynamicActivities = nd_get_published_activities(null, null, null);
$breadcrumbs = [
    ['label' => 'Home', 'href' => 'index.php'],
    ['label' => 'Activities', 'href' => 'student-activities.php'],
    ['label' => 'Events & Calendar']
];

include __DIR__ . '/includes/header.php';
?>

<!-- =========================================================
     1. EVENTS & CALENDAR HERO
     ========================================================= -->
<section class="page-hero">
  <div class="hero-atmosphere-orb hero-atmosphere-orb--gold" aria-hidden="true"></div>
  <div class="hero-atmosphere-orb hero-atmosphere-orb--blue" aria-hidden="true"></div>

  <div class="container">
    <div class="about-split-hero">
      <div class="activity-hero-stagger">
        <?php include __DIR__ . '/includes/breadcrumb.php'; ?>
        <div class="eyebrow">Campus Calendar &amp; Workshops</div>
        <h1 class="page-hero__title">Academic Symposiums, Clinical Camps &amp; Campus Gatherings</h1>
        <p class="page-hero__lead">
          Throughout the academic year, N.D. Nakum College organizes coding exhibitions, healthcare awareness drives, orientation weeks, and interdisciplinary student seminars.
        </p>
        <div class="activity-hero-actions">
          <a href="#events-directory" class="btn btn--gold btn--sm" data-magnetic>Browse Activities</a>
          <a href="<?= esc(page_url('notices.php')) ?>" class="btn btn--outline-gold btn--sm" data-magnetic>Official Notice Board</a>
        </div>
      </div>

      <div class="media-frame media-frame--lined card-3d-layer" style="aspect-ratio:16/10;">
        <img src="<?= esc(asset('assets/images/campus/nd-nakum-building-original.webp')) ?>" alt="N.D. Nakum Educational Campus Academic Block" loading="eager">
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     2. DYNAMIC PUBLISHED ACTIVITIES SHOWCASE
     ========================================================= -->
<section class="section" id="events-directory">
  <div class="container">
    <?php render_section_heading(
      'Program Highlights',
      'Campus Events &amp; Seminars',
      'Published campus activities and department highlights across B.C.A., Nursing, and College-wide student programs.'
    ); ?>

    <?php if (empty($dynamicActivities)): ?>
      <?php nd_render_maintenance_state('activity', 'Events & Activities'); ?>
    <?php else: ?>
      <div class="activity-filter-bar" role="tablist" aria-label="Filter campus activities by department">
        <button type="button" class="activity-filter-btn is-active" data-filter-target="all" data-filter-scope="events" aria-pressed="true">All Activities</button>
        <button type="button" class="activity-filter-btn" data-filter-target="bca" data-filter-scope="events" aria-pressed="false">B.C.A.</button>
        <button type="button" class="activity-filter-btn" data-filter-target="nursing" data-filter-scope="events" aria-pressed="false">Nursing</button>
        <button type="button" class="activity-filter-btn" data-filter-target="college-wide" data-filter-scope="events" aria-pressed="false">College-wide</button>
      </div>

      <div class="grid grid-3 scene-3d-stage" id="events-filter-grid" data-animate="stagger">
        <?php foreach ($dynamicActivities as $act):
          $cover = nd_activity_cover_image($act);
          $coverUrl = $cover ? nd_activity_media_url((string) $act['id'], (string) $cover['stored_filename']) : '';
          $deptSlug = strtolower((string) ($act['department'] ?? 'college-wide'));
          $imgs = is_array($act['images'] ?? null) ? $act['images'] : [];
        ?>
          <article class="card card--inner-lined card-3d-layer activity-event-card" data-filter-item="<?= esc($deptSlug) ?>" data-tilt-activity>
            <?php if ($coverUrl !== ''): ?>
              <a
                href="<?= esc($coverUrl) ?>"
                class="activity-event-card__media media-frame glightbox"
                data-type="image"
                data-gallery="act-album-<?= esc($act['id']) ?>"
                data-title="<?= esc($act['title'] ?? '') ?>"
              >
                <img src="<?= esc($coverUrl) ?>" alt="<?= esc($act['title'] ?? 'Campus Activity') ?>" loading="lazy">
                <span class="activity-event-card__dept"><?= esc($act['department'] ?? 'College-wide') ?></span>
              </a>
            <?php endif; ?>

            <div class="activity-event-card__meta">
              <span class="placeholder-tag"><?= esc($act['category'] ?? 'Activity') ?></span>
              <span class="activity-event-card__date"><?= esc($act['activity_date'] ?? '') ?></span>
            </div>
            <h3 class="activity-event-card__title"><?= esc($act['title'] ?? '') ?></h3>
            <p class="activity-event-card__desc"><?= esc($act['short_description'] ?? '') ?></p>
            <?php if (!empty($act['detailed_description'])): ?>
              <p style="font-size:0.86rem;color:var(--text-muted);margin-bottom:0.85rem;"><?= esc($act['detailed_description']) ?></p>
            <?php endif; ?>
            <div class="activity-event-card__venue">
              <span>Academic Year: <?= esc($act['academic_year'] ?? '') ?> &bull; <?= count($imgs) ?> photo(s)</span>
            </div>

            <?php
              foreach ($imgs as $extraImg):
                $sFile = (string) ($extraImg['stored_filename'] ?? '');
                if ($cover && $sFile === (string) ($cover['stored_filename'] ?? '')) {
                    continue;
                }
            ?>
              <a
                href="<?= esc(nd_activity_media_url((string) $act['id'], $sFile)) ?>"
                class="glightbox activity-card-album"
                data-type="image"
                data-gallery="act-album-<?= esc($act['id']) ?>"
                data-title="<?= esc($act['title'] ?? '') ?>"
              ></a>
            <?php endforeach; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- =========================================================
     3. ANNUAL ACADEMIC RHYTHM
     ========================================================= -->
<section class="section section--navy">
  <div class="container">
    <?php render_section_heading(
      'Yearly Rhythm',
      'Balanced Academic &amp; Co-Curricular Progression',
      'Every term combines structured coursework with practical demonstrations, workshops, and community participation.'
    ); ?>

    <div class="grid grid-4 scene-3d-stage" data-animate="stagger">
      <article class="card card--navy card--inner-lined card-3d-layer" data-tilt-activity>
        <span class="font-display text-gold" style="font-size:1.75rem;display:block;margin-bottom:0.5rem;">Term I</span>
        <h3 style="font-size:1.15rem;margin-bottom:0.45rem;">Induction &amp; Foundations</h3>
        <p style="font-size:0.88rem;">Orientation briefings, syllabus overview, computing lab onboarding, and healthcare ethics introduction.</p>
      </article>
      <article class="card card--navy card--inner-lined card-3d-layer" data-tilt-activity>
        <span class="font-display text-gold" style="font-size:1.75rem;display:block;margin-bottom:0.5rem;">Term II</span>
        <h3 style="font-size:1.15rem;margin-bottom:0.45rem;">Skill Labs &amp; Seminars</h3>
        <p style="font-size:0.88rem;">Guided programming workshops, vital signs demonstrations, and department guest sessions.</p>
      </article>
      <article class="card card--navy card--inner-lined card-3d-layer" data-tilt-activity>
        <span class="font-display text-gold" style="font-size:1.75rem;display:block;margin-bottom:0.5rem;">Term III</span>
        <h3 style="font-size:1.15rem;margin-bottom:0.45rem;">Outreach &amp; Showcases</h3>
        <p style="font-size:0.88rem;">Community health camps, software capstone demos, cultural festivals, and sports participation.</p>
      </article>
      <article class="card card--navy card--inner-lined card-3d-layer" data-tilt-activity>
        <span class="font-display text-gold" style="font-size:1.75rem;display:block;margin-bottom:0.5rem;">Term IV</span>
        <h3 style="font-size:1.15rem;margin-bottom:0.45rem;">Evaluation &amp; Readiness</h3>
        <p style="font-size:0.88rem;">University practical exams, viva reviews, academic mentorship, and higher-study guidance.</p>
      </article>
    </div>

    <div style="text-align:center;margin-top:2.4rem;">
      <a href="<?= esc(page_url('student-activities.php')) ?>" class="btn btn--gold" data-magnetic>Explore Student Clubs &amp; Societies</a>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
