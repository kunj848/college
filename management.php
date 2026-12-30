<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/section-heading.php';

$pageId = 'management';
$pageNamespace = 'management';
$pageTitle = 'Management & Trust | N.D. Nakum Nursing & B.C.A. College';
$pageDescription = 'Shivshakti Education Trust — connecting Gyanmanjari Modern School and N. D. Nakum Institute of Nursing & B.C.A. College in Sihor, Bhavnagar, Gujarat.';

$mgmt = $leadershipFacultyData['management'] ?? [];
$trustHero = $mgmt['trust_overview'] ?? [];
$principles = $mgmt['governance_principles'] ?? [];
$heroRelPath = ltrim((string) ($trustHero['hero_image'] ?? 'assets/images/leadership/management-trustee-portrait.webp'), '/');
$heroImageUrl = is_file(__DIR__ . '/' . $heroRelPath)
    ? asset($heroRelPath)
    : asset('assets/images/campus/nd-nakum-campus-original.webp');
$heroImageAlt = (string) ($trustHero['hero_image_alt'] ?? 'Institutional Management & Trust Leadership Portrait — N.D. Nakum College');
$heroPillars = $trustHero['pillars'] ?? ['Transparent Governance', 'Academic & Lab Modernization', 'Student Welfare'];

// Load configurable institutional showcase data
$institutionsPath = __DIR__ . '/data/institutions.json';
$institutionsData = is_file($institutionsPath)
    ? (json_decode((string) file_get_contents($institutionsPath), true) ?: [])
    : [];

$trustData = is_array($institutionsData['trust'] ?? null) ? $institutionsData['trust'] : [];
$schoolData = is_array($institutionsData['school'] ?? null) ? $institutionsData['school'] : [];
$collegeData = is_array($institutionsData['college'] ?? null) ? $institutionsData['college'] : [];

$schoolImgRel = ltrim((string) ($schoolData['image'] ?? 'assets/images/management/gyanmanjari-modern-school.webp'), '/');
$hasVerifiedSchoolPhoto = is_file(__DIR__ . '/' . $schoolImgRel);
$schoolImgUrl = $hasVerifiedSchoolPhoto ? asset($schoolImgRel) : '';

$schoolLogoRel = ltrim((string) ($schoolData['logo'] ?? 'assets/images/management/gyanmanjari-modern-school-logo.webp'), '/');
$schoolLogoJpgRel = preg_replace('/\.webp$/i', '.jpg', $schoolLogoRel);
$hasSchoolLogo = is_file(__DIR__ . '/' . $schoolLogoRel);
$schoolLogoUrl = $hasSchoolLogo ? asset($schoolLogoRel) : '';
$schoolLogoJpgUrl = is_file(__DIR__ . '/' . $schoolLogoJpgRel) ? asset($schoolLogoJpgRel) : $schoolLogoUrl;

$collegeImgRel = ltrim((string) ($collegeData['image'] ?? 'assets/images/management/nd-nakum-college.webp'), '/');
$collegeImgUrl = is_file(__DIR__ . '/' . $collegeImgRel)
    ? asset($collegeImgRel)
    : asset('assets/images/campus/nd-nakum-campus-original.webp');

// Read confirmed active courses from centralized Course Master
$activeCourses = getDepartmentCourses();
$wingBadges = [];
$courseBadges = [];
foreach ($activeCourses as $courseEntry) {
    $dept = (string) ($courseEntry['department'] ?? '');
    if ($dept !== '' && !in_array($dept, $wingBadges, true)) {
        $wingBadges[] = $dept === 'BCA' ? 'B.C.A.' : $dept;
    }
    $courseLabel = (string) ($courseEntry['display_name'] ?? '');
    if ($courseLabel !== '' && $courseLabel !== 'BCA') {
        $courseBadges[] = $courseLabel;
    }
}

$collegePhone = trim((string) ($contactInfo['phone_primary'] ?? ''));
$collegePhoneHref = preg_replace('/[^\d+]/', '', $collegePhone);

$trustNameLines = is_array($trustData['name_lines'] ?? null) && !empty($trustData['name_lines'])
    ? $trustData['name_lines']
    : ['Shivshakti', 'Education Trust'];
$mgmtName = trim((string) ($trustData['management_name'] ?? 'Shri V. D. Nakum'));
$mgmtWords = preg_split('/\s+/', $mgmtName) ?: [];
$taglineLines = is_array($trustData['tagline_lines'] ?? null) && !empty($trustData['tagline_lines'])
    ? $trustData['tagline_lines']
    : ['One Vision.', 'Two Institutions.', 'A Brighter Future.'];

$breadcrumbs = [
    ['label' => 'Home', 'href' => 'index.php'],
    ['label' => 'Institution', 'href' => 'about.php'],
    ['label' => 'Management & Trust']
];

include __DIR__ . '/includes/header.php';
?>

<!-- =========================================================
     1. ATMOSPHERIC MANAGEMENT HERO (PRESERVED)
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
          <?= esc($trustHero['summary'] ?? '') ?>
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
          <a href="#governing-body" class="btn btn--gold btn--sm" data-magnetic>Our Institutions</a>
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
     2. THREE-COLUMN EDUCATIONAL INSTITUTION & TRUST SHOWCASE
     Left: Gyanmanjari Modern School | Center: Shivshakti Trust | Right: N.D. Nakum College
     ========================================================= -->
<section class="management-trust-showcase" id="governing-body" aria-label="Shivshakti Education Trust and Institutions">
  <div class="mts-bg-pattern" aria-hidden="true"></div>

  <div class="mts-container">
    <div class="mts-grid-wrap">
      <!-- Subtle Gold Connecting SVG Paths (Desktop Only, Behind Content) -->
      <svg class="mts-connections" viewBox="0 0 1200 420" preserveAspectRatio="none" fill="none" aria-hidden="true">
        <defs>
          <linearGradient id="mts-conn-grad-l" x1="292" y1="210" x2="502" y2="210" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#D8B56A" stop-opacity="0.28"/>
            <stop offset="55%" stop-color="#D8B56A" stop-opacity="0.88"/>
            <stop offset="100%" stop-color="#F1D99D" stop-opacity="0.98"/>
          </linearGradient>
          <linearGradient id="mts-conn-grad-r" x1="698" y1="210" x2="908" y2="210" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#F1D99D" stop-opacity="0.98"/>
            <stop offset="45%" stop-color="#D8B56A" stop-opacity="0.88"/>
            <stop offset="100%" stop-color="#D8B56A" stop-opacity="0.28"/>
          </linearGradient>
        </defs>
        <path class="mts-conn-path mts-conn-path--left" d="M292 210 C362 152, 422 268, 502 210" stroke="url(#mts-conn-grad-l)"/>
        <path class="mts-conn-path mts-conn-path--right" d="M698 210 C778 268, 838 152, 908 210" stroke="url(#mts-conn-grad-r)"/>
        <circle class="mts-conn-node" cx="292" cy="210" r="4" fill="#D8B56A"/>
        <circle class="mts-conn-node" cx="502" cy="210" r="4.5" fill="#F1D99D"/>
        <circle class="mts-conn-node" cx="698" cy="210" r="4.5" fill="#F1D99D"/>
        <circle class="mts-conn-node" cx="908" cy="210" r="4" fill="#D8B56A"/>
        <circle class="mts-conn-pulse mts-conn-pulse--left" r="3.5"/>
        <circle class="mts-conn-pulse mts-conn-pulse--right" r="3.5"/>
      </svg>

      <div class="mts-grid">
        <!-- LEFT COLUMN: Gyanmanjari Modern School, Sihor -->
        <article class="mts-inst-card mts-inst-card--school" data-tilt-inst>
          <div class="mts-card-media">
            <?php if ($hasVerifiedSchoolPhoto): ?>
              <img src="<?= esc($schoolImgUrl) ?>" alt="<?= esc(($schoolData['name'] ?? 'Gyanmanjari Modern School') . ', ' . ($schoolData['location_label'] ?? 'Sihor, Gujarat')) ?>" width="960" height="600" loading="lazy">
              <?php if ($hasSchoolLogo): ?>
                <picture class="mts-logo-corner-crest">
                  <source srcset="<?= esc($schoolLogoUrl) ?>" type="image/webp">
                  <img src="<?= esc($schoolLogoJpgUrl) ?>" alt="" width="48" height="48">
                </picture>
              <?php endif; ?>
            <?php elseif ($hasSchoolLogo): ?>
              <div class="mts-logo-showcase">
                <div class="mts-logo-medallion">
                  <picture>
                    <source srcset="<?= esc($schoolLogoUrl) ?>" type="image/webp">
                    <img src="<?= esc($schoolLogoJpgUrl) ?>" alt="<?= esc(($schoolData['name'] ?? 'Gyanmanjari Modern School') . ' Official Logo') ?>" width="160" height="160" loading="lazy">
                  </picture>
                </div>
              </div>
            <?php else: ?>
              <div class="mts-photo-placeholder" role="img" aria-label="Official photograph of Gyanmanjari Modern School, Sihor pending verification">
                <div class="mts-photo-placeholder__icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 21h18"/>
                    <path d="M5 21V9l7-4 7 4v12"/>
                    <path d="M9 21v-5h6v5"/>
                    <path d="M9 11h.01M15 11h.01"/>
                  </svg>
                </div>
                <p class="mts-photo-placeholder__title"><?= esc($schoolData['name'] ?? 'Gyanmanjari Modern School') ?></p>
              </div>
            <?php endif; ?>
          </div>

          <div class="mts-card-body">
            <div class="mts-card-badges mts-stagger-item">
              <span class="mts-badge-cat"><?= esc($schoolData['category'] ?? 'School Education') ?></span>
              <span class="mts-badge-loc"><?= esc($schoolData['location_label'] ?? 'Sihor, Gujarat') ?></span>
            </div>

            <div class="mts-card-title-wrap mts-stagger-item">
              <h2 class="mts-card-title"><?= esc($schoolData['name'] ?? 'Gyanmanjari Modern School') ?></h2>
              <?php if (!empty($schoolData['gujarati_name'])): ?>
                <p class="mts-card-gujarati" lang="gu"><?= esc($schoolData['gujarati_name']) ?></p>
              <?php endif; ?>
            </div>

            <p class="mts-card-desc mts-stagger-item">
              <?= esc($schoolData['description'] ?? '') ?>
            </p>

            <div class="mts-card-address mts-stagger-item">
              <svg class="mts-pin-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                <circle cx="12" cy="10" r="3"/>
              </svg>
              <div><?= esc($schoolData['address'] ?? '') ?></div>
            </div>

            <div class="mts-card-footer mts-stagger-item">
              <a href="<?= esc($schoolData['maps_url'] ?? 'https://www.google.com/maps/search/?api=1&query=Gyanmanjari+Modern+School+Nesda+Road+Sihor+Gujarat+364240') ?>" class="mts-map-btn" target="_blank" rel="noopener noreferrer" data-no-barba>
                <span><?= esc($schoolData['cta_label'] ?? 'View School Location') ?></span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M7 17L17 7"/>
                  <path d="M8 7h9v9"/>
                </svg>
              </a>
            </div>
          </div>
        </article>

        <!-- CENTER COLUMN: Open-Space Animated Trust & Management Message -->
        <div class="mts-center-trust">
          <div class="mts-center-glow" aria-hidden="true"></div>

          <!-- Decorative Academic Emblem (Not a fabricated official Trust logo) -->
          <div class="mts-trust-icon" aria-hidden="true">
            <svg viewBox="0 0 48 48" width="36" height="36" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M6 18L24 9l18 9-18 9-18-9z"/>
              <path d="M13 22v8c0 2.5 5 5 11 5s11-2.5 11-5v-8"/>
              <path d="M40 19v11"/>
              <path d="M24 35v5"/>
            </svg>
          </div>

          <p class="mts-legacy-label"><?= esc($trustData['top_label'] ?? 'OUR EDUCATIONAL LEGACY') ?></p>

          <div class="mts-gold-divider" aria-hidden="true"></div>

          <h2 class="mts-trust-heading">
            <?php foreach ($trustNameLines as $idx => $line): ?>
              <span class="mts-mask-line">
                <span class="mts-mask-inner <?= $idx === count($trustNameLines) - 1 ? 'mts-gold-sweep' : '' ?>"><?= esc($line) ?></span>
              </span>
            <?php endforeach; ?>
          </h2>

          <p class="mts-trust-sub"><?= esc($trustData['secondary_text'] ?? 'A Commitment to Education') ?></p>

          <div class="mts-mgmt-block">
            <p class="mts-mgmt-label"><?= esc($trustData['management_label'] ?? 'Under the Management of') ?></p>
            <p class="mts-mgmt-name">
              <?php foreach ($mgmtWords as $w): ?>
                <span class="mts-word"><?= esc($w) ?></span>
              <?php endforeach; ?>
              <span class="mts-mgmt-underline" aria-hidden="true"></span>
            </p>
          </div>

          <div class="mts-tagline">
            <?php foreach ($taglineLines as $tl): ?>
              <span class="mts-tagline-line"><?= esc($tl) ?></span>
            <?php endforeach; ?>
          </div>

          <p class="mts-support-msg">
            <?= esc($trustData['supporting_message'] ?? '') ?>
          </p>
        </div>

        <!-- RIGHT COLUMN: N. D. Nakum Institute of Nursing & B.C.A. College -->
        <article class="mts-inst-card mts-inst-card--college" data-tilt-inst>
          <div class="mts-card-media">
            <img src="<?= esc($collegeImgUrl) ?>" alt="N. D. Nakum Institute of Nursing &amp; B.C.A. College campus building in Sihor, Bhavnagar, Gujarat" width="960" height="600" loading="lazy">
          </div>

          <div class="mts-card-body">
            <div class="mts-card-badges mts-stagger-item">
              <span class="mts-badge-cat"><?= esc($collegeData['category'] ?? 'Higher Education') ?></span>
              <span class="mts-badge-loc"><?= esc($collegeData['location_label'] ?? 'Sihor, Gujarat') ?></span>
            </div>

            <div class="mts-card-title-wrap mts-stagger-item">
              <h2 class="mts-card-title"><?= esc($collegeData['name'] ?? 'N. D. Nakum Institute of Nursing & B.C.A. College') ?></h2>
            </div>

            <?php if (!empty($wingBadges) || !empty($courseBadges)): ?>
              <div class="mts-course-chips mts-stagger-item" aria-label="Confirmed active programmes">
                <?php foreach ($wingBadges as $wb): ?>
                  <span class="mts-course-chip mts-course-chip--wing"><?= esc($wb) ?></span>
                <?php endforeach; ?>
                <?php foreach ($courseBadges as $cb): ?>
                  <span class="mts-course-chip"><?= esc($cb) ?></span>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <p class="mts-card-desc mts-stagger-item">
              <?= esc($collegeData['description'] ?? '') ?>
            </p>

            <div class="mts-card-address mts-stagger-item">
              <svg class="mts-pin-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                <circle cx="12" cy="10" r="3"/>
              </svg>
              <div>
                <div><?= esc($collegeData['address'] ?? '') ?></div>
                <?php if ($collegePhone !== ''): ?>
                  <a href="tel:<?= esc($collegePhoneHref) ?>" class="mts-contact-line" data-no-barba>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                    <span><?= esc($collegePhone) ?></span>
                  </a>
                <?php endif; ?>
              </div>
            </div>

            <div class="mts-card-footer mts-stagger-item">
              <a href="<?= esc($collegeData['maps_url'] ?? 'https://www.google.com/maps/search/?api=1&query=N+D+Nakum+Institute+of+Nursing+Nesda+Road+Sihor+Gujarat+364240') ?>" class="mts-map-btn" target="_blank" rel="noopener noreferrer" data-no-barba>
                <span><?= esc($collegeData['cta_label'] ?? 'View College Location') ?></span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M7 17L17 7"/>
                  <path d="M8 7h9v9"/>
                </svg>
              </a>
              <a href="<?= esc(page_url((string) ($collegeData['academics_href'] ?? 'academics.php'))) ?>" class="mts-sec-link">
                <span>Academics</span>
              </a>
            </div>
          </div>
        </article>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     3. GOVERNANCE PRINCIPLES (PRESERVED)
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
