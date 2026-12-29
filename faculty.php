<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/section-heading.php';

$pageId = 'faculty';
$pageNamespace = 'faculty';
$pageTitle = 'Faculty Directory | N.D. Nakum Nursing & B.C.A. College';
$pageDescription = 'Meet the academic mentors and department faculty structure across B.C.A. and Nursing Sciences at N.D. Nakum College.';

$facultyData = $leadershipFacultyData['faculty'] ?? [];
$members = $facultyData['members'] ?? [];
$initialDept = $_GET['dept'] ?? 'all';
if (!in_array($initialDept, ['all', 'bca', 'nursing'], true)) {
    $initialDept = 'all';
}

$breadcrumbs = [
    ['label' => 'Home', 'href' => 'index.php'],
    ['label' => 'Academics', 'href' => 'academics.php'],
    ['label' => 'Faculty Directory']
];

include __DIR__ . '/includes/header.php';
?>

<!-- =========================================================
     1. FACULTY DIRECTORY HERO (CONSTELLATION 3D SCENE)
     ========================================================= -->
<section class="page-hero">
  <div class="hero-atmosphere-orb hero-atmosphere-orb--gold" aria-hidden="true"></div>
  <div class="hero-atmosphere-orb hero-atmosphere-orb--blue" aria-hidden="true"></div>

  <div class="container">
    <div class="about-split-hero">
      <div class="faculty-hero-stagger">
        <?php include __DIR__ . '/includes/breadcrumb.php'; ?>
        <div class="eyebrow">Educators &amp; Mentors</div>
        <h1 class="page-hero__title">Academic Faculty Directory</h1>
        <p class="page-hero__lead">
          <?= esc($facultyData['intro'] ?? '') ?>
        </p>
        <div style="display:flex;flex-wrap:wrap;gap:0.9rem;">
          <a href="#faculty-grid" class="btn btn--gold" data-magnetic>Browse Departments</a>
          <a href="<?= esc(page_url('academics.php')) ?>" class="btn btn--outline-gold">Academics Overview</a>
        </div>
      </div>

      <div class="media-frame media-frame--lined card-3d-layer" data-animate="image-mask" style="aspect-ratio:4/3;">
        <img src="<?= esc(asset('assets/images/campus/nd-nakum-building-original.webp')) ?>" alt="N.D. Nakum Institute of Nursing &amp; B.C.A. College main academic building" loading="eager">
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     2. INTERACTIVE FILTERABLE 3D FACULTY GRID (GSAP FLIP + INNER LINE)
     ========================================================= -->
<section class="section" id="faculty-grid">
  <div class="container">
    <?php render_section_heading(
      'Teaching Wings',
      'Department Mentors &amp; Educators',
      'Filter by department below. Confirm current semester faculty details and office hours with the college academic office.'
    ); ?>

    <div class="faculty-filter-bar" role="group" aria-label="Filter faculty by department">
      <button type="button" class="faculty-filter-btn <?= $initialDept === 'all' ? 'is-active' : '' ?>" data-faculty-filter="all" aria-pressed="<?= $initialDept === 'all' ? 'true' : 'false' ?>">All Departments</button>
      <button type="button" class="faculty-filter-btn <?= $initialDept === 'bca' ? 'is-active' : '' ?>" data-faculty-filter="bca" aria-pressed="<?= $initialDept === 'bca' ? 'true' : 'false' ?>">B.C.A. Wing</button>
      <button type="button" class="faculty-filter-btn <?= $initialDept === 'nursing' ? 'is-active' : '' ?>" data-faculty-filter="nursing" aria-pressed="<?= $initialDept === 'nursing' ? 'true' : 'false' ?>">Nursing Wing</button>
    </div>

    <div class="grid grid-3 scene-3d-stage">
      <?php foreach ($members as $mem): ?>
        <?php $hiddenInit = ($initialDept !== 'all' && ($mem['department'] ?? '') !== $initialDept) ? 'is-hidden' : ''; ?>
        <article class="card card--inner-lined card-3d-layer faculty-card <?= $hiddenInit ?>" data-tilt-faculty data-faculty-dept="<?= esc($mem['department']) ?>">
          <div class="faculty-card__media media-frame--lined">
            <img src="<?= esc(asset($mem['image'] ?? 'assets/images/campus/nd-nakum-campus-original.webp')) ?>" alt="<?= esc($mem['dept_label']) ?>" loading="lazy">
            <span class="faculty-card__badge"><?= esc($mem['dept_label']) ?></span>
          </div>
          <div class="faculty-card__body">
            <span class="placeholder-tag"><?= esc($mem['designation']) ?></span>
            <h3 style="font-size:1.22rem;margin-top:0.25rem;"><?= esc($mem['name']) ?></h3>
            <p style="font-size:0.88rem;color:var(--clr-royal-blue);font-weight:600;"><?= esc($mem['specialization']) ?></p>
            <p style="font-size:0.84rem;color:var(--text-secondary);">
              <strong>Qualification:</strong> <?= esc($mem['qualification']) ?><br>
              <strong>Experience:</strong> <?= esc($mem['experience']) ?>
            </p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- =========================================================
     3. SWIPER MENTORSHIP SPOTLIGHT CAROUSEL
     ========================================================= -->
<section class="section section--navy">
  <div class="container">
    <?php render_section_heading(
      'Academic Support',
      'How Our Faculty Guide Student Growth',
      'Swipe across key mentorship practices across Computer Applications and Nursing Sciences.'
    ); ?>

    <div class="swiper faculty-spotlight-swiper" style="padding-bottom:2.75rem;">
      <div class="swiper-wrapper">
        <div class="swiper-slide">
          <article class="card card--navy card--inner-lined" style="height:100%;">
            <span class="eyebrow" style="margin-bottom:0.45rem;">B.C.A. Wing</span>
            <h3 style="font-size:1.3rem;margin-bottom:0.5rem;">Code Review &amp; Lab Guidance</h3>
            <p style="font-size:0.92rem;">Step-by-step debugging, database normalization reviews, and semester software project mentoring.</p>
          </article>
        </div>
        <div class="swiper-slide">
          <article class="card card--navy card--inner-lined" style="height:100%;">
            <span class="eyebrow" style="margin-bottom:0.45rem;">Nursing Wing</span>
            <h3 style="font-size:1.3rem;margin-bottom:0.5rem;">Supervised Skills Demonstrations</h3>
            <p style="font-size:0.92rem;">Attentive observation during anatomy study, vital-sign assessment practice, and sterile technique sessions.</p>
          </article>
        </div>
        <div class="swiper-slide">
          <article class="card card--navy card--inner-lined" style="height:100%;">
            <span class="eyebrow" style="margin-bottom:0.45rem;">Both Wings</span>
            <h3 style="font-size:1.3rem;margin-bottom:0.5rem;">Continuous Academic Counseling</h3>
            <p style="font-size:0.92rem;">Regular internal evaluation feedback, attendance support, and career/higher-study orientation.</p>
          </article>
        </div>
      </div>
      <div class="swiper-pagination"></div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
