<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$pageId = 'faculty';
$pageNamespace = 'faculty';
$pageTitle = 'Faculty Directory | N.D. Nakum Nursing & B.C.A. College';
$pageDescription = 'Explore published faculty profiles, academic qualifications, teaching specializations, and clinical expertise across the B.C.A. and Nursing departments at N.D. Nakum College.';

$initialDept = strtolower(trim((string) ($_GET['dept'] ?? 'all')));
if (!in_array($initialDept, ['all', 'bca', 'nursing'], true)) {
    $initialDept = 'all';
}

// Authoritative live, published, active, non-deleted, privacy-sanitized faculty records
$allPublic = nd_faculty_public_records(null);
$totalPublic = count($allPublic);
$bcaPublicCount = 0;
$nursingPublicCount = 0;
$initialVisibleCount = 0;
$availableDesignations = [];

foreach ($allPublic as $pub) {
    if ($pub['department_slug'] === 'bca') {
        $bcaPublicCount++;
    } elseif ($pub['department_slug'] === 'nursing') {
        $nursingPublicCount++;
    }
    if ($initialDept === 'all' || $pub['department_slug'] === $initialDept) {
        $initialVisibleCount++;
    }
    $d = trim($pub['designation']);
    if ($d !== '' && !in_array($d, $availableDesignations, true)) {
        $availableDesignations[] = $d;
    }
}
sort($availableDesignations, SORT_NATURAL | SORT_FLAG_CASE);

// Server-side adaptive layout class (matches JS updateFacultyLayout exactly)
if ($initialVisibleCount === 0) {
    $initialLayoutClass = 'faculty-layout--empty';
} elseif ($initialVisibleCount === 1) {
    $initialLayoutClass = 'faculty-layout--single';
} elseif ($initialVisibleCount === 2) {
    $initialLayoutClass = 'faculty-layout--double';
} elseif ($initialVisibleCount === 3) {
    $initialLayoutClass = 'faculty-layout--triple';
} else {
    $initialLayoutClass = 'faculty-layout--multiple';
}

$breadcrumbs = [
    ['label' => 'Home', 'href' => 'index.php'],
    ['label' => 'Academics', 'href' => 'academics.php'],
    ['label' => 'Faculty Directory'],
];

/**
 * Collect up to $limit unique approved public skill/expertise tags.
 */
$collectPublicTags = static function (array $rec, int $limit = 6): array {
    $tags = [];
    $push = static function (string $val) use (&$tags, $limit): void {
        $t = trim($val);
        if ($t !== '' && count($tags) < $limit && !in_array($t, $tags, true)) {
            $tags[] = $t;
        }
    };
    if ($rec['department_slug'] === 'bca') {
        $b = is_array($rec['bca_data'] ?? null) ? $rec['bca_data'] : [];
        foreach (['programming_languages', 'web_development', 'database_technologies', 'mobile_development', 'domain_knowledge', 'tools_technologies'] as $cat) {
            foreach (($b[$cat] ?? []) as $it) {
                $push(is_array($it) ? (string) ($it['name'] ?? '') : (string) $it);
            }
        }
    } else {
        $n = is_array($rec['nursing_data'] ?? null) ? $rec['nursing_data'] : [];
        foreach (['specializations', 'clinical_expertise', 'professional_skills'] as $cat) {
            foreach (($n[$cat] ?? []) as $it) {
                $push((string) $it);
            }
        }
    }
    return $tags;
};

/**
 * Collect teaching subjects (BCA) or course allocations (Nursing) as a readable summary.
 */
$collectSubjectsSummary = static function (array $rec): string {
    if ($rec['department_slug'] === 'bca') {
        $b = is_array($rec['bca_data'] ?? null) ? $rec['bca_data'] : [];
        $list = is_array($b['subjects_teaching'] ?? null) ? $b['subjects_teaching'] : [];
    } else {
        $n = is_array($rec['nursing_data'] ?? null) ? $rec['nursing_data'] : [];
        $list = is_array($n['course_allocation'] ?? null) ? $n['course_allocation'] : [];
    }
    $clean = array_values(array_filter(array_map('trim', array_map('strval', $list))));
    return !empty($clean) ? implode(', ', array_slice($clean, 0, 4)) : '';
};

/**
 * Build searchable lowercase text from sanitized public fields only.
 */
$buildSearchText = static function (array $rec) use ($collectPublicTags, $collectSubjectsSummary): string {
    $parts = [
        $rec['display_name'],
        $rec['faculty_code'],
        $rec['department_label'],
        $rec['department_slug'] === 'nursing' ? 'Department of Nursing Sciences' : 'Department of Computer Applications',
        $rec['designation'],
        $rec['highest_qualification'],
        $rec['primary_specialization'],
        $rec['areas_of_interest'],
        $collectSubjectsSummary($rec),
        implode(' ', $collectPublicTags($rec, 18)),
    ];
    foreach ($rec['education'] as $ed) {
        $parts[] = $ed['degree_name'];
        $parts[] = $ed['specialization'];
    }
    return strtolower(implode(' ', array_filter($parts)));
};

/**
 * Build strictly sanitized public JSON payload for the View Full Profile modal.
 */
$buildModalPayload = static function (array $rec, string $detailUrl) use ($collectPublicTags, $collectSubjectsSummary): array {
    $isNursing = $rec['department_slug'] === 'nursing';
    $bca = is_array($rec['bca_data'] ?? null) ? $rec['bca_data'] : [];
    $nur = is_array($rec['nursing_data'] ?? null) ? $rec['nursing_data'] : [];
    // Double-guard: ensure confidential Nursing registration is never included
    unset($nur['registration']);

    $eduList = [];
    foreach (($rec['education'] ?? []) as $ed) {
        $eduList[] = [
            'degree' => (string) ($ed['degree_name'] ?? ''),
            'specialization' => (string) ($ed['specialization'] ?? ''),
            'institution' => implode(' · ', array_filter([
                trim((string) ($ed['college_name'] ?? '')),
                trim((string) ($ed['university_name'] ?? '')),
            ])),
            'year' => (string) ($ed['passing_year'] ?? ''),
        ];
    }

    $expList = [];
    foreach (($rec['experience'] ?? []) as $ex) {
        $start = trim((string) ($ex['start_date'] ?? ''));
        $end = !empty($ex['currently_working']) ? 'Present' : trim((string) ($ex['end_date'] ?? ''));
        $expList[] = [
            'role' => (string) (($ex['previous_designation'] ?? '') !== '' ? $ex['previous_designation'] : ($ex['organization_name'] ?? '')),
            'org' => implode(' · ', array_filter([
                trim((string) ($ex['organization_name'] ?? '')),
                trim((string) ($ex['experience_type'] ?? '')),
            ])),
            'range' => ($start !== '' && $end !== '') ? ($start . ' — ' . $end) : ($start !== '' ? $start : $end),
            'desc' => (string) ($ex['roles_responsibilities'] ?? ''),
        ];
    }

    $skillGroups = [];
    if (!$isNursing) {
        foreach ([
            'programming_languages' => 'Programming Languages',
            'web_development' => 'Web Development',
            'database_technologies' => 'Database Technologies',
            'mobile_development' => 'Mobile Development',
            'domain_knowledge' => 'Domain Knowledge',
            'tools_technologies' => 'Tools & Technologies',
        ] as $k => $lbl) {
            if (!empty($bca[$k])) {
                $items = [];
                foreach ($bca[$k] as $it) {
                    $name = is_array($it) ? (string) ($it['name'] ?? '') : (string) $it;
                    $lvl = is_array($it) ? (string) ($it['level'] ?? '') : '';
                    if ($name !== '') {
                        $items[] = $lvl !== '' ? ($name . ' (' . $lvl . ')') : $name;
                    }
                }
                if (!empty($items)) {
                    $skillGroups[] = ['label' => $lbl, 'items' => $items];
                }
            }
        }
    } else {
        foreach ([
            'specializations' => 'Nursing Specializations',
            'clinical_expertise' => 'Clinical Expertise',
            'professional_skills' => 'Professional Nursing Skills',
            'course_allocation' => 'Courses Taught',
        ] as $k => $lbl) {
            if (!empty($nur[$k])) {
                $skillGroups[] = ['label' => $lbl, 'items' => array_values(array_map('strval', $nur[$k]))];
            }
        }
    }

    return [
        'faculty_code' => $rec['faculty_code'],
        'department_slug' => $rec['department_slug'],
        'department_label' => $isNursing ? 'Department of Nursing Sciences' : 'Department of Computer Applications',
        'display_name' => $rec['display_name'],
        'initials' => $rec['initials'],
        'designation' => $rec['designation'],
        'employment_type' => $rec['employment_type'],
        'highest_qualification' => $rec['highest_qualification'],
        'experience_label' => $rec['experience_label'],
        'experience_breakdown' => $rec['experience_breakdown'],
        'primary_specialization' => $rec['primary_specialization'],
        'subjects_summary' => $collectSubjectsSummary($rec),
        'short_intro' => $rec['short_intro'],
        'biography' => $rec['biography'],
        'teaching_philosophy' => $rec['teaching_philosophy'],
        'areas_of_interest' => $rec['areas_of_interest'],
        'languages_known' => $rec['languages_known'],
        'top_tags' => $collectPublicTags($rec, 6),
        'photo_url' => $rec['photo_url'],
        'detail_url' => $detailUrl,
        'education' => $eduList,
        'experience' => $expList,
        'skill_groups' => $skillGroups,
        'research_areas' => array_values(array_map('strval', $isNursing ? ($nur['research_areas'] ?? []) : ($bca['research_areas'] ?? []))),
        'certifications' => array_values(array_map('strval', $isNursing ? ($nur['certifications'] ?? []) : ($bca['certifications'] ?? []))),
        'achievements' => (string) ($isNursing ? ($nur['achievements'] ?? '') : ($bca['achievements'] ?? '')),
        'publications' => (string) ($isNursing ? ($nur['publications'] ?? '') : ($bca['publications'] ?? '')),
        'links' => !$isNursing ? [
            'github' => (string) ($bca['links']['github'] ?? ''),
            'linkedin' => (string) ($bca['links']['linkedin'] ?? ''),
            'portfolio' => (string) ($bca['links']['portfolio'] ?? ''),
        ] : [],
    ];
};

include __DIR__ . '/includes/header.php';
?>

<div class="fac-page">
  <!-- =========================================================
       1. CINEMATIC FACULTY DIRECTORY HERO
       ========================================================= -->
  <section class="fac-hero">
    <div class="fac-hero__backdrop" aria-hidden="true">
      <img
        src="<?= esc(asset('assets/images/campus/nd-nakum-campus-original.webp')) ?>"
        alt=""
        class="fac-hero__bg-img"
        loading="eager"
      >
      <div class="fac-hero__overlay"></div>
      <div class="fac-hero__grid-lines"></div>
    </div>

    <div class="container">
      <div class="fac-hero__inner">
        <div>
          <div class="fac-hero__crumb fac-hero-anim">
            <?php include __DIR__ . '/includes/breadcrumb.php'; ?>
          </div>
          <div class="fac-hero__eyebrow fac-hero-anim">
            <span class="fac-hero__dot" aria-hidden="true"></span>
            Educators &amp; Academic Mentors
          </div>
          <div class="fac-hero__mask fac-hero-anim">
            <h1 class="fac-hero__title">Our Academic <em>Faculty</em></h1>
          </div>
          <div class="fac-hero__rule fac-hero-anim" aria-hidden="true"></div>
          <p class="fac-hero__lead fac-hero-anim">
            Meet the published faculty members guiding students across our Bachelor of Computer Applications (B.C.A.) and Nursing Sciences wings at N.D. Nakum College, Sihor, Bhavnagar.
          </p>
          <div class="fac-hero__actions fac-hero-anim">
            <a href="#faculty-directory" class="btn btn--gold">Explore Directory</a>
            <a href="<?= esc(page_url('academics.php')) ?>" class="btn btn--outline-gold">Academics Overview</a>
          </div>
        </div>

        <aside class="fac-stats-panel fac-hero-anim" aria-label="Published faculty statistics">
          <div class="fac-stat">
            <span class="fac-stat__num" data-fac-counter="<?= (int) $totalPublic ?>"><?= (int) $totalPublic ?></span>
            <span class="fac-stat__label">Total</span>
          </div>
          <div class="fac-stat fac-stat--bca">
            <span class="fac-stat__num" data-fac-counter="<?= (int) $bcaPublicCount ?>"><?= (int) $bcaPublicCount ?></span>
            <span class="fac-stat__label">B.C.A.</span>
          </div>
          <div class="fac-stat fac-stat--nursing">
            <span class="fac-stat__num" data-fac-counter="<?= (int) $nursingPublicCount ?>"><?= (int) $nursingPublicCount ?></span>
            <span class="fac-stat__label">Nursing</span>
          </div>
        </aside>
      </div>
    </div>
  </section>

  <!-- =========================================================
       2. ADAPTIVE FACULTY DIRECTORY (0 / 1 / 2 / 3 / 4+ AUTO LAYOUT)
       ========================================================= -->
  <section class="fac-directory" id="faculty-directory" data-active-dept="<?= esc($initialDept) ?>">
    <!-- Subtle Low-Contrast Academic Background Patterns -->
    <div class="fac-directory__bg" aria-hidden="true">
      <div class="fac-directory__mesh"></div>
      <svg class="fac-bg-pattern fac-bg-bca" viewBox="0 0 800 420" fill="none" preserveAspectRatio="xMidYMid slice">
        <path d="M60 80h180l40 40h160M520 340h190l40-40M110 310l70-70h150l50 50h120" stroke="currentColor" stroke-width="1.2"/>
        <circle cx="240" cy="80" r="4" fill="currentColor"/>
        <circle cx="440" cy="120" r="4" fill="currentColor"/>
        <circle cx="520" cy="340" r="4" fill="currentColor"/>
        <circle cx="180" cy="240" r="4" fill="currentColor"/>
        <circle cx="380" cy="290" r="4" fill="currentColor"/>
      </svg>
      <svg class="fac-bg-pattern fac-bg-nursing" viewBox="0 0 900 320" fill="none" preserveAspectRatio="xMidYMid slice">
        <path d="M0 160h220l26-52 30 112 28-88 22 28h170l24-46 28 96 26-74 18 24h308" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
    </div>

    <div class="container fac-directory__inner">
      <div class="fac-directory__head">
        <div>
          <div class="fac-section-eyebrow">Teaching Wings</div>
          <h2 class="fac-section-title">Published Faculty Profiles</h2>
        </div>
        <div class="fac-result-meta" data-faculty-count aria-live="polite">
          <?= $initialVisibleCount === 1 ? '1 faculty member' : esc((string) $initialVisibleCount) . ' faculty members' ?>
        </div>
      </div>

      <div class="fac-toolbar" role="search" aria-label="Filter and search faculty directory">
        <div class="fac-tabs" role="group" aria-label="Department filter">
          <button type="button" class="fac-tab <?= $initialDept === 'all' ? 'is-active' : '' ?>" data-faculty-filter="all" aria-pressed="<?= $initialDept === 'all' ? 'true' : 'false' ?>">
            All <span class="fac-tab__count"><?= (int) $totalPublic ?></span>
          </button>
          <button type="button" class="fac-tab <?= $initialDept === 'bca' ? 'is-active' : '' ?>" data-faculty-filter="bca" aria-pressed="<?= $initialDept === 'bca' ? 'true' : 'false' ?>">
            B.C.A. <span class="fac-tab__count"><?= (int) $bcaPublicCount ?></span>
          </button>
          <button type="button" class="fac-tab <?= $initialDept === 'nursing' ? 'is-active' : '' ?>" data-faculty-filter="nursing" aria-pressed="<?= $initialDept === 'nursing' ? 'true' : 'false' ?>">
            Nursing <span class="fac-tab__count"><?= (int) $nursingPublicCount ?></span>
          </button>
        </div>

        <div class="fac-controls">
          <div class="fac-search-wrap">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <circle cx="11" cy="11" r="7"></circle>
              <path d="M20 20l-3.5-3.5" stroke-linecap="round"></path>
            </svg>
            <input type="search" class="fac-search" data-faculty-search placeholder="Search name, skill, specialization..." aria-label="Search faculty">
          </div>

          <?php if (!empty($availableDesignations)): ?>
            <select class="fac-select" data-faculty-designation aria-label="Filter by designation">
              <option value="">All Designations</option>
              <?php foreach ($availableDesignations as $des): ?>
                <option value="<?= esc(strtolower($des)) ?>"><?= esc($des) ?></option>
              <?php endforeach; ?>
            </select>
          <?php endif; ?>

          <button type="button" class="fac-clear-btn" data-faculty-clear <?= $initialDept === 'all' ? 'hidden' : '' ?>>Clear</button>
        </div>
      </div>

      <!-- Single Reusable Card Component — layout transforms purely via parent class -->
      <div class="fac-grid <?= esc($initialLayoutClass) ?>" data-faculty-grid data-faculty-count="<?= (int) $initialVisibleCount ?>">
        <?php foreach ($allPublic as $pub): ?>
          <?php
          $isNursing = $pub['department_slug'] === 'nursing';
          $deptFullName = $isNursing ? 'Department of Nursing Sciences' : 'Department of Computer Applications';
          $hiddenClass = ($initialDept !== 'all' && $pub['department_slug'] !== $initialDept) ? 'is-hidden' : '';
          $detailUrl = page_url('faculty-details.php?id=' . rawurlencode($pub['faculty_code']));
          $allTags = $collectPublicTags($pub, 6);
          $subjectsSummary = $collectSubjectsSummary($pub);
          $modalPayload = $buildModalPayload($pub, $detailUrl);
          ?>
          <div
            class="fac-card-shell <?= $hiddenClass ?>"
            data-faculty-card
            data-faculty-dept="<?= esc($pub['department_slug']) ?>"
            data-faculty-desig="<?= esc(strtolower($pub['designation'])) ?>"
            data-faculty-search-text="<?= esc($buildSearchText($pub)) ?>"
          >
            <article class="fac-card <?= $isNursing ? 'fac-card--nursing' : 'fac-card--bca' ?>" data-tilt-faculty>
              <div class="fac-card__media">
                <?php if ($pub['photo_url'] !== ''): ?>
                  <img src="<?= esc($pub['photo_url']) ?>" alt="<?= esc($pub['display_name']) ?> — <?= esc($deptFullName) ?>" class="fac-card__img" loading="lazy">
                <?php else: ?>
                  <div class="fac-card__initials" aria-hidden="true">
                    <span class="fac-card__initials-text"><?= esc($pub['initials']) ?></span>
                    <span class="fac-card__initials-sub"><?= esc($isNursing ? 'Nursing Wing' : 'B.C.A. Wing') ?></span>
                  </div>
                <?php endif; ?>
                <div class="fac-card__gold-frame" aria-hidden="true"></div>
                <div class="fac-card__media-scrim" aria-hidden="true"></div>
                <span class="fac-card__dept-badge"><?= esc($isNursing ? 'Nursing' : 'B.C.A.') ?></span>
                <?php if (!empty($pub['is_featured'])): ?>
                  <span class="fac-card__featured-badge">Featured</span>
                <?php endif; ?>
                <span class="fac-card__code-tag"><?= esc($pub['faculty_code']) ?></span>
              </div>

              <div class="fac-card__body">
                <div class="fac-card__dept-eyebrow"><?= esc($deptFullName) ?></div>

                <div class="fac-card__name-mask">
                  <h3 class="fac-card__name">
                    <a href="<?= esc($detailUrl) ?>" class="fac-card__name-text"><?= esc($pub['display_name']) ?></a>
                  </h3>
                </div>
                <div class="fac-card__gold-rule" aria-hidden="true"></div>

                <div class="fac-card__desig"><?= esc($pub['designation']) ?></div>

                <?php if ($pub['short_intro'] !== ''): ?>
                  <p class="fac-card__intro"><?= esc($pub['short_intro']) ?></p>
                <?php endif; ?>

                <div class="fac-card__info-grid">
                  <?php if ($pub['highest_qualification'] !== ''): ?>
                    <div class="fac-info-item">
                      <span class="fac-info-item__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2.5 9 2.5 12 0v-5"/></svg>
                      </span>
                      <div>
                        <span class="fac-info-item__label">Education</span>
                        <strong class="fac-info-item__val"><?= esc($pub['highest_qualification']) ?></strong>
                      </div>
                    </div>
                  <?php endif; ?>

                  <?php if ($pub['experience_label'] !== ''): ?>
                    <div class="fac-info-item">
                      <span class="fac-info-item__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/></svg>
                      </span>
                      <div>
                        <span class="fac-info-item__label">Experience</span>
                        <strong class="fac-info-item__val"><?= esc($pub['experience_label']) ?></strong>
                      </div>
                    </div>
                  <?php endif; ?>

                  <?php if ($pub['primary_specialization'] !== ''): ?>
                    <div class="fac-info-item">
                      <span class="fac-info-item__icon" aria-hidden="true">
                        <?php if ($isNursing): ?>
                          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                        <?php else: ?>
                          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                        <?php endif; ?>
                      </span>
                      <div>
                        <span class="fac-info-item__label">Specialization</span>
                        <strong class="fac-info-item__val"><?= esc($pub['primary_specialization']) ?></strong>
                      </div>
                    </div>
                  <?php endif; ?>

                  <?php if ($subjectsSummary !== ''): ?>
                    <div class="fac-info-item">
                      <span class="fac-info-item__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                      </span>
                      <div>
                        <span class="fac-info-item__label"><?= esc($isNursing ? 'Courses Taught' : 'Subjects') ?></span>
                        <strong class="fac-info-item__val"><?= esc($subjectsSummary) ?></strong>
                      </div>
                    </div>
                  <?php endif; ?>
                </div>

                <?php if (!empty($allTags)): ?>
                  <div class="fac-card__tags" aria-label="<?= esc($isNursing ? 'Clinical and nursing skills' : 'Technical skills') ?>">
                    <?php foreach ($allTags as $tIdx => $tag): ?>
                      <span class="fac-card__tag <?= $tIdx >= 3 ? 'fac-card__tag--extra' : '' ?>"><?= esc($tag) ?></span>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>

                <div class="fac-card__footer">
                  <button
                    type="button"
                    class="fac-card__primary-btn"
                    data-faculty-profile="<?= esc((string) json_encode($modalPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>"
                  >
                    <span>View Full Profile</span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                      <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"></path>
                    </svg>
                  </button>
                  <a href="<?= esc($detailUrl) ?>" class="fac-card__page-link" aria-label="Open full biography page for <?= esc($pub['display_name']) ?>">
                    Full Page &nearr;
                  </a>
                </div>
              </div>
            </article>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="fac-empty" data-faculty-empty <?= $initialVisibleCount > 0 ? 'hidden' : '' ?>>
        <div class="fac-empty__icon" aria-hidden="true">
          <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M22 10L12 5 2 10l10 5 10-5z"></path>
            <path d="M6 12v5c3 2.5 9 2.5 12 0v-5"></path>
            <path d="M22 10v6"></path>
          </svg>
        </div>
        <h3 class="fac-empty__title">No Faculty Profiles Available</h3>
        <p class="fac-empty__desc" data-faculty-empty-msg>
          <?php if ($totalPublic === 0): ?>
            Official B.C.A. and Nursing faculty profiles are managed by the college administration and will appear here once published.
          <?php else: ?>
            No faculty profiles are currently available for this selection. Reset filters to view all published faculty members.
          <?php endif; ?>
        </p>
        <?php if ($totalPublic === 0): ?>
          <a href="<?= esc(page_url('index.php#admissions-inquiry')) ?>" class="btn btn--gold">Contact College Office</a>
        <?php else: ?>
          <button type="button" class="btn btn--gold" data-faculty-empty-reset>Reset Filter</button>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- =========================================================
       3. ACADEMIC MENTORSHIP APPROACH
       ========================================================= -->
  <section class="fac-spotlight">
    <div class="container">
      <div class="fac-section-eyebrow" style="color:var(--fac-gold-light);">Academic Support</div>
      <h2 class="fac-section-title" style="color:var(--fac-white);">How Our Faculty Guide Student Growth</h2>
      <div class="fac-spotlight__grid">
        <article class="fac-spot-card">
          <span class="fac-spot-card__tag">B.C.A. Wing</span>
          <h3>Programming &amp; Lab Mentorship</h3>
          <p>Structured guidance across programming fundamentals, database modeling, web technologies, and semester software project reviews.</p>
        </article>
        <article class="fac-spot-card">
          <span class="fac-spot-card__tag">Nursing Wing</span>
          <h3>Supervised Clinical Demonstrations</h3>
          <p>Attentive mentorship during anatomy study, foundational nursing procedures, simulation lab practice, and clinical readiness sessions.</p>
        </article>
        <article class="fac-spot-card">
          <span class="fac-spot-card__tag">Both Wings</span>
          <h3>Continuous Academic Counseling</h3>
          <p>Regular internal evaluation feedback, disciplined study habits, and higher-education or career pathway guidance.</p>
        </article>
      </div>
    </div>
  </section>

  <!-- =========================================================
       4. FULL PROFILE MODAL (STRICTLY SANITIZED PUBLIC DATA)
       ========================================================= -->
  <div class="fac-modal" id="fac-quick-modal" role="dialog" aria-modal="true" aria-labelledby="fac-modal-title" data-lenis-prevent hidden>
    <div class="fac-modal__backdrop" data-fac-modal-close></div>
    <div class="fac-modal__dialog fac-modal__dialog--full" data-lenis-prevent>
      <button type="button" class="fac-modal__close" data-fac-modal-close aria-label="Close faculty profile">&times;</button>
      <div data-fac-modal-body></div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
