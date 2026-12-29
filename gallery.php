<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/section-heading.php';

$pageId = 'gallery';
$pageNamespace = 'gallery';
$pageTitle = 'Campus Gallery | N.D. Nakum Nursing & B.C.A. College';
$pageDescription = 'Explore published campus activity photographs across Computing, Nursing Sciences, and college-wide events at N.D. Nakum College, Sihor.';

$publishedActivities = nd_get_published_activities(null, null, null);
$galleryPhotos = [];
foreach ($publishedActivities as $act) {
    $actId = (string) ($act['id'] ?? '');
    $dept = (string) ($act['department'] ?? 'College-wide');
    $deptSlug = strtolower($dept);
    foreach (($act['images'] ?? []) as $img) {
        $stored = (string) ($img['stored_filename'] ?? '');
        if ($actId === '' || $stored === '') {
            continue;
        }
        $galleryPhotos[] = [
            'url' => nd_activity_media_url($actId, $stored),
            'dept' => $dept,
            'filter' => $deptSlug,
            'category' => $act['category'] ?? 'Activity',
            'title' => $act['title'] ?? 'Campus Activity',
            'caption' => $act['short_description'] ?? '',
            'date' => $act['activity_date'] ?? '',
        ];
    }
}

$breadcrumbs = [
    ['label' => 'Home', 'href' => 'index.php'],
    ['label' => 'Activities', 'href' => 'events.php'],
    ['label' => 'Campus Gallery']
];

include __DIR__ . '/includes/header.php';
?>

<!-- =========================================================
     1. GALLERY HERO
     ========================================================= -->
<section class="page-hero">
  <div class="hero-atmosphere-orb hero-atmosphere-orb--gold" aria-hidden="true"></div>
  <div class="hero-atmosphere-orb hero-atmosphere-orb--blue" aria-hidden="true"></div>

  <div class="container">
    <div class="activity-hero-stagger">
      <?php include __DIR__ . '/includes/breadcrumb.php'; ?>
      <div class="eyebrow">Visual Activity Archive</div>
      <h1 class="page-hero__title">Campus Moments &amp; Student Activity Photographs</h1>
      <p class="page-hero__lead">
        Browse verified photographs uploaded by the college across B.C.A. workshops, Nursing practical initiatives, and annual campus celebrations.
      </p>
    </div>
  </div>
</section>

<!-- =========================================================
     2. DYNAMIC GLIGHTBOX GALLERY GRID
     ========================================================= -->
<section class="section">
  <div class="container">
    <?php render_section_heading(
      'Activity Gallery',
      'Published Event &amp; Activity Photographs',
      'Click any photograph to open high-resolution inspection via GLightbox or filter moments by academic department.'
    ); ?>

    <?php if (empty($galleryPhotos)): ?>
      <?php nd_render_maintenance_state('activity', 'Activity Photo Gallery'); ?>
    <?php else: ?>
      <div class="activity-filter-bar" role="tablist" aria-label="Filter gallery images by department">
        <button type="button" class="activity-filter-btn is-active" data-filter-target="all" data-filter-scope="gallery" aria-pressed="true">All Photos</button>
        <button type="button" class="activity-filter-btn" data-filter-target="bca" data-filter-scope="gallery" aria-pressed="false">B.C.A.</button>
        <button type="button" class="activity-filter-btn" data-filter-target="nursing" data-filter-scope="gallery" aria-pressed="false">Nursing</button>
        <button type="button" class="activity-filter-btn" data-filter-target="college-wide" data-filter-scope="gallery" aria-pressed="false">College-wide</button>
      </div>

      <div class="grid grid-3 scene-3d-stage" id="gallery-filter-grid" data-animate="stagger">
        <?php foreach ($galleryPhotos as $item): ?>
          <article class="card card--inner-lined card-3d-layer activity-gallery-card" data-filter-item="<?= esc($item['filter']) ?>" data-tilt-activity>
            <a
              href="<?= esc($item['url']) ?>"
              class="activity-gallery-card__media media-frame glightbox"
              data-type="image"
              data-gallery="nd-campus-gallery"
              data-title="<?= esc($item['title']) ?> — <?= esc($item['caption']) ?>"
            >
              <img src="<?= esc($item['url']) ?>" alt="<?= esc($item['title']) ?>" loading="lazy">
              <span class="activity-gallery-card__zoom" aria-hidden="true">View Fullscreen</span>
            </a>
            <div class="activity-gallery-card__body">
              <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;">
                <span class="placeholder-tag"><?= esc($item['dept']) ?></span>
                <span style="font-size:0.78rem;color:var(--text-muted);"><?= esc($item['date']) ?></span>
              </div>
              <h3 style="font-size:1.15rem;margin-top:0.55rem;margin-bottom:0.35rem;"><?= esc($item['title']) ?></h3>
              <p style="font-size:0.88rem;color:var(--text-secondary);"><?= esc($item['caption']) ?></p>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- =========================================================
     3. CAMPUS VISIT INVITATION
     ========================================================= -->
<section class="section section--navy">
  <div class="container">
    <div style="text-align:center;max-width:720px;margin-inline:auto;">
      <div class="eyebrow" style="justify-content:center;">Visit Sihor Campus</div>
      <h2 class="section-head__title" style="color:#FFFFFF;margin-bottom:0.85rem;">Schedule an In-Person Campus &amp; Department Visit</h2>
      <p style="color:rgba(255,255,255,0.8);margin-bottom:1.75rem;">
        Prospective students and parents are welcome at Nesda Road, Sihor to inspect laboratories, interact with faculty, and confirm admission requirements.
      </p>
      <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:0.9rem;">
        <a href="<?= esc(page_url('index.php#admissions-inquiry')) ?>" class="btn btn--gold" data-magnetic>Submit Admission Inquiry</a>
        <a href="tel:+<?= esc(ADMISSION_WA_RECEIVER_INTL) ?>" class="btn btn--outline-gold" data-no-barba>Call <?= esc(ADMISSION_WA_RECEIVER_DISPLAY) ?></a>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
