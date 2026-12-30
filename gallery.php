<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/section-heading.php';

$pageId = 'gallery';
$pageNamespace = 'gallery';
$pageTitle = 'Activities | N.D. Nakum Nursing & B.C.A. College';
$pageDescription = 'Browse published campus activity photographs across Computing, Nursing Sciences, and college-wide events at N.D. Nakum College, Sihor.';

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
    ['label' => 'Activities']
];

include __DIR__ . '/includes/header.php';
?>

<!-- =========================================================
     1. COMPACT ACTIVITIES HERO
     ========================================================= -->
<section class="page-hero">
  <div class="hero-atmosphere-orb hero-atmosphere-orb--gold" aria-hidden="true"></div>
  <div class="hero-atmosphere-orb hero-atmosphere-orb--blue" aria-hidden="true"></div>

  <div class="container">
    <div class="activity-hero-stagger">
      <?php include __DIR__ . '/includes/breadcrumb.php'; ?>
      <div class="eyebrow">Activities</div>
      <h1 class="page-hero__title">Campus Activity Photographs</h1>
      <p class="page-hero__lead">
        Explore published photographs from B.C.A. workshops, Nursing practical initiatives, and college-wide events at N.D. Nakum College.
      </p>
    </div>
  </div>
</section>

<!-- =========================================================
     2. ACTIVITY IMAGES ONLY (GLIGHTBOX PHOTO GRID)
     ========================================================= -->
<section class="section" <?= nd_live_section_attrs('activities') ?>>
  <div class="container">
    <?php render_section_heading(
      'Activity Gallery',
      'Published Activity Images',
      'Filter photographs by department or click any image to view it fullscreen.'
    ); ?>

    <?php if (empty($galleryPhotos)): ?>
      <?php nd_render_maintenance_state('activity', 'Activity Photo Gallery'); ?>
    <?php else: ?>
      <div class="activity-filter-bar" role="tablist" aria-label="Filter activity images by department">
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
              data-title="<?= esc($item['title']) ?><?= $item['caption'] !== '' ? ' — ' . esc($item['caption']) : '' ?>"
              style="aspect-ratio:4/3;display:block;overflow:hidden;"
            >
              <img src="<?= esc($item['url']) ?>" alt="<?= esc($item['title']) ?>" loading="lazy" style="width:100%;height:100%;object-fit:cover;display:block;">
              <span class="activity-gallery-card__zoom" aria-hidden="true">View Fullscreen</span>
            </a>
            <div class="activity-gallery-card__body">
              <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;">
                <span class="placeholder-tag"><?= esc($item['dept']) ?></span>
                <?php if ($item['date'] !== ''): ?>
                  <span style="font-size:0.78rem;color:var(--text-muted);"><?= esc($item['date']) ?></span>
                <?php endif; ?>
              </div>
              <h3 style="font-size:1.12rem;margin-top:0.5rem;margin-bottom:0.25rem;"><?= esc($item['title']) ?></h3>
              <?php if ($item['caption'] !== ''): ?>
                <p style="font-size:0.86rem;color:var(--text-secondary);margin:0;"><?= esc($item['caption']) ?></p>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
