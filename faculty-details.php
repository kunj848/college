<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$pageId = 'faculty-details';
$pageNamespace = 'faculty-details';

$lookup = trim((string) ($_GET['id'] ?? ''));
$raw = $lookup !== '' ? nd_faculty_find($lookup) : null;
$pubMatch = null;

if ($raw === null && $lookup !== '' && function_exists('nd_content_read_module')) {
    $fMod = nd_content_read_module('faculty');
    foreach (($fMod['records'] ?? []) as $cand) {
        if (!is_array($cand)) {
            continue;
        }
        if (($cand['id'] ?? '') === $lookup || strcasecmp((string) ($cand['faculty_code'] ?? ''), $lookup) === 0) {
            $pubMatch = $cand;
            break;
        }
    }
}

// Strictly block missing, draft, inactive, or soft-deleted profiles on public URL
$isPubliclyVisible = ($pubMatch !== null)
    || (is_array($raw)
        && ($raw['publication_status'] ?? '') === 'published'
        && !empty($raw['is_active'])
        && empty($raw['deleted_at']));

if (!$isPubliclyVisible) {
    http_response_code(404);
    $pageTitle = 'Faculty Profile Not Available | N.D. Nakum College';
    $pageDescription = 'The requested faculty profile is unavailable or not currently published.';
    $breadcrumbs = [
        ['label' => 'Home', 'href' => 'index.php'],
        ['label' => 'Faculty Directory', 'href' => 'faculty.php'],
        ['label' => 'Unavailable'],
    ];
    include __DIR__ . '/includes/header.php';
    ?>
    <div class="fac-page">
      <section class="fac-hero" style="min-height:420px;">
        <div class="fac-hero__backdrop" aria-hidden="true">
          <div class="fac-hero__overlay"></div>
        </div>
        <div class="container" style="position:relative;z-index:2;">
          <div class="fac-hero__crumb"><?php include __DIR__ . '/includes/breadcrumb.php'; ?></div>
          <h1 class="fac-hero__title">Profile Not <em>Available</em></h1>
          <p class="fac-hero__lead">
            The requested faculty profile could not be found or is not currently published on the public directory.
          </p>
          <a href="<?= esc(page_url('faculty.php')) ?>" class="btn btn--gold">Back to Faculty Directory</a>
        </div>
      </section>
    </div>
    <?php
    include __DIR__ . '/includes/footer.php';
    return;
}

// Strip all confidential/private fields before rendering (snapshot records are already sanitized)
$profile = ($pubMatch !== null) ? $pubMatch : nd_faculty_public_record($raw);
if (!empty($profile['photo_url']) && strpos($profile['photo_url'], '/') !== 0 && !preg_match('#^https?://#i', (string) $profile['photo_url'])) {
    $profile['photo_url'] = page_url((string) $profile['photo_url']);
}
$isNursing = $profile['department_slug'] === 'nursing';
$bca = $profile['bca_data'];
$nur = $profile['nursing_data'];

$pageTitle = $profile['display_name'] . ' | ' . $profile['department_label'] . ' | N.D. Nakum College';
$pageDescription = $profile['short_intro'] !== ''
    ? $profile['short_intro']
    : ($profile['display_name'] . ', ' . $profile['designation'] . ' — ' . $profile['department_label'] . ' at N.D. Nakum College.');

$breadcrumbs = [
    ['label' => 'Home', 'href' => 'index.php'],
    ['label' => 'Academics', 'href' => 'academics.php'],
    ['label' => 'Faculty Directory', 'href' => 'faculty.php'],
    ['label' => $profile['display_name']],
];

$formatExpRange = static function (array $ex): string {
    $start = trim((string) ($ex['start_date'] ?? ''));
    $end = !empty($ex['currently_working']) ? 'Present' : trim((string) ($ex['end_date'] ?? ''));
    if ($start === '' && $end === '') {
        return '';
    }
    if ($start !== '' && $end !== '') {
        return $start . ' — ' . $end;
    }
    return $start !== '' ? $start : $end;
};

include __DIR__ . '/includes/header.php';
?>

<div class="fac-page">
  <!-- =========================================================
       1. FACULTY PROFILE HERO
       ========================================================= -->
  <section class="fac-detail-hero <?= $isNursing ? 'fac-detail-hero--nursing' : '' ?>">
    <div class="container">
      <div class="fac-hero__crumb fac-detail-anim">
        <?php include __DIR__ . '/includes/breadcrumb.php'; ?>
      </div>

      <div class="fac-detail-hero__grid">
        <div class="fac-detail-portrait fac-detail-anim">
          <?php if ($profile['photo_url'] !== ''): ?>
            <img src="<?= esc($profile['photo_url']) ?>" alt="<?= esc($profile['display_name']) ?>" loading="eager">
          <?php else: ?>
            <div class="fac-detail-portrait__initials" aria-hidden="true"><?= esc($profile['initials']) ?></div>
          <?php endif; ?>
        </div>

        <div>
          <div class="fac-detail-badges fac-detail-anim">
            <span class="fac-detail-pill"><?= esc($profile['department_label']) ?></span>
            <?php if (!empty($profile['is_featured'])): ?>
              <span class="fac-detail-pill" style="background:rgba(216,181,106,0.92);color:#101D35;border-color:transparent;">Featured Faculty</span>
            <?php endif; ?>
            <span class="fac-detail-code"><?= esc($profile['faculty_code']) ?></span>
          </div>

          <h1 class="fac-detail-name fac-detail-anim"><?= esc($profile['display_name']) ?></h1>
          <p class="fac-detail-desig fac-detail-anim"><?= esc($profile['designation']) ?></p>

          <?php if ($profile['short_intro'] !== ''): ?>
            <p class="fac-detail-intro fac-detail-anim"><?= esc($profile['short_intro']) ?></p>
          <?php endif; ?>

          <div class="fac-detail-facts fac-detail-anim">
            <?php if ($profile['highest_qualification'] !== ''): ?>
              <div class="fac-detail-fact">
                <span>Qualification</span>
                <strong><?= esc($profile['highest_qualification']) ?></strong>
              </div>
            <?php endif; ?>
            <?php if ($profile['experience_label'] !== ''): ?>
              <div class="fac-detail-fact">
                <span>Total Experience</span>
                <strong><?= esc($profile['experience_label']) ?></strong>
              </div>
            <?php endif; ?>
            <?php if ($profile['employment_type'] !== ''): ?>
              <div class="fac-detail-fact">
                <span>Appointment</span>
                <strong><?= esc($profile['employment_type']) ?></strong>
              </div>
            <?php endif; ?>
            <?php if ($profile['joining_date'] !== ''): ?>
              <div class="fac-detail-fact">
                <span>Joined</span>
                <strong><?= esc($profile['joining_date']) ?></strong>
              </div>
            <?php endif; ?>
            <?php if ($profile['official_email'] !== ''): ?>
              <div class="fac-detail-fact">
                <span>Official Email</span>
                <strong><a href="mailto:<?= esc($profile['official_email']) ?>" style="color:inherit;text-decoration:none;"><?= esc($profile['official_email']) ?></a></strong>
              </div>
            <?php endif; ?>
          </div>

          <div class="fac-hero__actions fac-detail-anim">
            <a href="<?= esc(page_url('faculty.php?dept=' . $profile['department_slug'])) ?>" class="btn btn--gold">&larr; <?= esc($isNursing ? 'Nursing Faculty' : 'B.C.A. Faculty') ?></a>
            <a href="<?= esc(page_url('faculty.php')) ?>" class="btn btn--outline-gold">All Faculty</a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- =========================================================
       2. STRUCTURED PUBLIC PROFILE DETAILS
       ========================================================= -->
  <section class="fac-detail-body">
    <div class="container">
      <div class="fac-detail-layout">
        <div class="fac-detail-stack">
          <?php if ($profile['biography'] !== ''): ?>
            <article class="fac-panel">
              <h2 class="fac-panel__title">Academic Biography</h2>
              <p class="fac-panel__prose"><?= esc($profile['biography']) ?></p>
            </article>
          <?php endif; ?>

          <?php if ($profile['teaching_philosophy'] !== ''): ?>
            <article class="fac-panel">
              <h2 class="fac-panel__title">Teaching Philosophy</h2>
              <blockquote class="fac-quote-box">&ldquo;<?= esc($profile['teaching_philosophy']) ?>&rdquo;</blockquote>
            </article>
          <?php endif; ?>

          <?php if (!empty($profile['education'])): ?>
            <article class="fac-panel">
              <h2 class="fac-panel__title">Academic Qualifications</h2>
              <div class="fac-timeline">
                <div class="fac-timeline__line" aria-hidden="true"></div>
                <?php foreach ($profile['education'] as $ed): ?>
                  <div class="fac-timeline__item">
                    <span class="fac-timeline__dot" aria-hidden="true"></span>
                    <div class="fac-timeline__top">
                      <h3 class="fac-timeline__heading">
                        <?= esc($ed['degree_name']) ?>
                        <?php if ($ed['specialization'] !== ''): ?>
                          — <?= esc($ed['specialization']) ?>
                        <?php endif; ?>
                      </h3>
                      <?php if ($ed['passing_year'] !== ''): ?>
                        <span class="fac-timeline__date"><?= esc($ed['passing_year']) ?></span>
                      <?php endif; ?>
                    </div>
                    <?php
                    $instParts = array_filter([$ed['college_name'], $ed['university_name']]);
                    if (!empty($instParts)):
                    ?>
                      <p class="fac-timeline__sub"><?= esc(implode(' · ', $instParts)) ?></p>
                    <?php endif; ?>
                    <?php if ($ed['additional_qualification'] !== '' || $ed['certification_name'] !== ''): ?>
                      <p class="fac-timeline__desc"><?= esc(implode(' | ', array_filter([$ed['additional_qualification'], $ed['certification_name']]))) ?></p>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            </article>
          <?php endif; ?>

          <?php if (!empty($profile['experience']) || !empty($profile['experience_breakdown'])): ?>
            <article class="fac-panel">
              <h2 class="fac-panel__title">Experience Timeline</h2>
              <?php if (!empty($profile['experience_breakdown'])): ?>
                <div class="fac-exp-breakdown">
                  <?php foreach ($profile['experience_breakdown'] as $type => $label): ?>
                    <span class="fac-exp-pill"><strong><?= esc(ucfirst($type)) ?>:</strong> <?= esc($label) ?></span>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
              <?php if (!empty($profile['experience'])): ?>
                <div class="fac-timeline">
                  <div class="fac-timeline__line" aria-hidden="true"></div>
                  <?php foreach ($profile['experience'] as $ex): ?>
                    <?php $range = $formatExpRange($ex); ?>
                    <div class="fac-timeline__item">
                      <span class="fac-timeline__dot" aria-hidden="true"></span>
                      <div class="fac-timeline__top">
                        <h3 class="fac-timeline__heading"><?= esc($ex['previous_designation'] !== '' ? $ex['previous_designation'] : $ex['organization_name']) ?></h3>
                        <?php if ($range !== ''): ?>
                          <span class="fac-timeline__date"><?= esc($range) ?></span>
                        <?php endif; ?>
                      </div>
                      <p class="fac-timeline__sub">
                        <?= esc(implode(' · ', array_filter([$ex['organization_name'], $ex['institution_name'], $ex['experience_type']]))) ?>
                      </p>
                      <?php if ($ex['roles_responsibilities'] !== '' || $ex['experience_description'] !== ''): ?>
                        <p class="fac-timeline__desc"><?= esc(trim($ex['roles_responsibilities'] . "\n" . $ex['experience_description'])) ?></p>
                      <?php endif; ?>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </article>
          <?php endif; ?>

          <?php if (!$isNursing): ?>
            <?php
            $bcaCatalog = nd_faculty_bca_skill_catalog();
            $hasAnyBcaSkills = false;
            foreach ($bcaCatalog as $k => $_meta) {
                if (!empty($bca[$k])) {
                    $hasAnyBcaSkills = true;
                    break;
                }
            }
            ?>
            <?php if ($hasAnyBcaSkills): ?>
              <article class="fac-panel">
                <h2 class="fac-panel__title">Technical Expertise &amp; Stack</h2>
                <?php foreach ($bcaCatalog as $catKey => $catMeta): ?>
                  <?php if (empty($bca[$catKey])) continue; ?>
                  <div class="fac-skill-group">
                    <div class="fac-skill-group__label"><?= esc($catMeta['label']) ?></div>
                    <div class="fac-chip-list">
                      <?php foreach ($bca[$catKey] as $sk): ?>
                        <?php
                        $name = is_array($sk) ? (string) ($sk['name'] ?? '') : (string) $sk;
                        $lvl = is_array($sk) ? (string) ($sk['level'] ?? '') : '';
                        if ($name === '') continue;
                        ?>
                        <span class="fac-chip fac-chip--bca">
                          <?= esc($name) ?>
                          <?php if ($lvl !== ''): ?>
                            <span class="fac-chip__lvl"><?= esc($lvl) ?></span>
                          <?php endif; ?>
                        </span>
                      <?php endforeach; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </article>
            <?php endif; ?>

            <?php
            $hasTeachingBca = !empty($bca['subjects_teaching']) || !empty($bca['practical_subjects']) || !empty($bca['semester_allocation']) || !empty($bca['industry_experience']) || !empty($bca['projects_developed']) || !empty($bca['student_project_guidance']);
            ?>
            <?php if ($hasTeachingBca): ?>
              <article class="fac-panel">
                <h2 class="fac-panel__title">Teaching, Labs &amp; Software Projects</h2>
                <?php if (!empty($bca['subjects_teaching'])): ?>
                  <div class="fac-skill-group">
                    <div class="fac-skill-group__label">Subjects Teaching</div>
                    <div class="fac-chip-list">
                      <?php foreach ($bca['subjects_teaching'] as $s): ?><span class="fac-chip"><?= esc($s) ?></span><?php endforeach; ?>
                    </div>
                  </div>
                <?php endif; ?>
                <?php if (!empty($bca['practical_subjects'])): ?>
                  <div class="fac-skill-group">
                    <div class="fac-skill-group__label">Practical / Lab Subjects</div>
                    <div class="fac-chip-list">
                      <?php foreach ($bca['practical_subjects'] as $s): ?><span class="fac-chip fac-chip--bca"><?= esc($s) ?></span><?php endforeach; ?>
                    </div>
                  </div>
                <?php endif; ?>
                <?php if (!empty($bca['semester_allocation'])): ?>
                  <div class="fac-skill-group">
                    <div class="fac-skill-group__label">Semester Allocation</div>
                    <div class="fac-chip-list">
                      <?php foreach ($bca['semester_allocation'] as $s): ?><span class="fac-chip"><?= esc($s) ?></span><?php endforeach; ?>
                    </div>
                  </div>
                <?php endif; ?>
                <?php if (!empty($bca['industry_experience'])): ?>
                  <div class="fac-skill-group">
                    <div class="fac-skill-group__label">Industry Experience</div>
                    <p class="fac-panel__prose"><?= esc($bca['industry_experience']) ?></p>
                  </div>
                <?php endif; ?>
                <?php if (!empty($bca['projects_developed'])): ?>
                  <div class="fac-skill-group">
                    <div class="fac-skill-group__label">Projects Developed</div>
                    <p class="fac-panel__prose"><?= esc($bca['projects_developed']) ?></p>
                  </div>
                <?php endif; ?>
                <?php if (!empty($bca['student_project_guidance'])): ?>
                  <div class="fac-skill-group">
                    <div class="fac-skill-group__label">Student Project Guidance</div>
                    <p class="fac-panel__prose"><?= esc($bca['student_project_guidance']) ?></p>
                  </div>
                <?php endif; ?>
              </article>
            <?php endif; ?>

            <?php if (!empty($bca['publications']) || !empty($bca['workshops']) || !empty($bca['achievements'])): ?>
              <article class="fac-panel">
                <h2 class="fac-panel__title">Research, Workshops &amp; Achievements</h2>
                <?php if (!empty($bca['publications'])): ?>
                  <div class="fac-skill-group">
                    <div class="fac-skill-group__label">Publications</div>
                    <p class="fac-panel__prose"><?= esc($bca['publications']) ?></p>
                  </div>
                <?php endif; ?>
                <?php if (!empty($bca['workshops'])): ?>
                  <div class="fac-skill-group">
                    <div class="fac-skill-group__label">Workshops &amp; FDPs</div>
                    <p class="fac-panel__prose"><?= esc($bca['workshops']) ?></p>
                  </div>
                <?php endif; ?>
                <?php if (!empty($bca['achievements'])): ?>
                  <div class="fac-skill-group">
                    <div class="fac-skill-group__label">Achievements</div>
                    <p class="fac-panel__prose"><?= esc($bca['achievements']) ?></p>
                  </div>
                <?php endif; ?>
              </article>
            <?php endif; ?>
          <?php else: ?>
            <?php
            $nurCatalog = nd_faculty_nursing_catalog();
            $hasAnyNurTags = false;
            foreach ($nurCatalog as $k => $_meta) {
                if (!empty($nur[$k])) {
                    $hasAnyNurTags = true;
                    break;
                }
            }
            ?>
            <?php if ($hasAnyNurTags): ?>
              <article class="fac-panel">
                <h2 class="fac-panel__title">Nursing Specializations &amp; Clinical Focus</h2>
                <?php foreach ($nurCatalog as $catKey => $catMeta): ?>
                  <?php if (empty($nur[$catKey])) continue; ?>
                  <div class="fac-skill-group">
                    <div class="fac-skill-group__label"><?= esc($catMeta['label']) ?></div>
                    <div class="fac-chip-list">
                      <?php foreach ($nur[$catKey] as $item): ?>
                        <span class="fac-chip fac-chip--nursing"><?= esc((string) $item) ?></span>
                      <?php endforeach; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </article>
            <?php endif; ?>

            <?php
            $hasClinicalNur = !empty($nur['total_clinical_experience']) || !empty($nur['hospital_name']) || !empty($nur['hospital_experience']) || !empty($nur['clinical_instructor_experience']) || !empty($nur['practical_training_experience']) || !empty($nur['clinical_rotation_supervision']);
            ?>
            <?php if ($hasClinicalNur): ?>
              <article class="fac-panel">
                <h2 class="fac-panel__title">Clinical &amp; Hospital Mentorship</h2>
                <?php if (!empty($nur['total_clinical_experience'])): ?>
                  <div class="fac-skill-group">
                    <div class="fac-skill-group__label">Clinical Experience Summary</div>
                    <p class="fac-panel__prose"><?= esc($nur['total_clinical_experience']) ?></p>
                  </div>
                <?php endif; ?>
                <?php if (!empty($nur['hospital_name']) || !empty($nur['hospital_experience'])): ?>
                  <div class="fac-skill-group">
                    <div class="fac-skill-group__label">Hospital Exposure</div>
                    <p class="fac-panel__prose"><?= esc(trim(($nur['hospital_name'] ?? '') . "\n" . ($nur['hospital_experience'] ?? ''))) ?></p>
                  </div>
                <?php endif; ?>
                <?php if (!empty($nur['clinical_instructor_experience'])): ?>
                  <div class="fac-skill-group">
                    <div class="fac-skill-group__label">Clinical Instructor Experience</div>
                    <p class="fac-panel__prose"><?= esc($nur['clinical_instructor_experience']) ?></p>
                  </div>
                <?php endif; ?>
                <?php if (!empty($nur['practical_training_experience'])): ?>
                  <div class="fac-skill-group">
                    <div class="fac-skill-group__label">Practical Training Experience</div>
                    <p class="fac-panel__prose"><?= esc($nur['practical_training_experience']) ?></p>
                  </div>
                <?php endif; ?>
                <?php if (!empty($nur['clinical_rotation_supervision'])): ?>
                  <div class="fac-skill-group">
                    <div class="fac-skill-group__label">Clinical Rotation Supervision</div>
                    <p class="fac-panel__prose"><?= esc($nur['clinical_rotation_supervision']) ?></p>
                  </div>
                <?php endif; ?>
              </article>
            <?php endif; ?>

            <?php if (!empty($nur['publications']) || !empty($nur['workshops']) || !empty($nur['achievements'])): ?>
              <article class="fac-panel">
                <h2 class="fac-panel__title">Research, Workshops &amp; Achievements</h2>
                <?php if (!empty($nur['publications'])): ?>
                  <div class="fac-skill-group">
                    <div class="fac-skill-group__label">Publications</div>
                    <p class="fac-panel__prose"><?= esc($nur['publications']) ?></p>
                  </div>
                <?php endif; ?>
                <?php if (!empty($nur['workshops'])): ?>
                  <div class="fac-skill-group">
                    <div class="fac-skill-group__label">Workshops &amp; Seminars</div>
                    <p class="fac-panel__prose"><?= esc($nur['workshops']) ?></p>
                  </div>
                <?php endif; ?>
                <?php if (!empty($nur['achievements'])): ?>
                  <div class="fac-skill-group">
                    <div class="fac-skill-group__label">Achievements</div>
                    <p class="fac-panel__prose"><?= esc($nur['achievements']) ?></p>
                  </div>
                <?php endif; ?>
              </article>
            <?php endif; ?>
          <?php endif; ?>
        </div>

        <!-- Side Academic Summary Column -->
        <aside class="fac-detail-stack">
          <?php
          $certs = $isNursing ? ($nur['certifications'] ?? []) : ($bca['certifications'] ?? []);
          $researchAreas = $isNursing ? ($nur['research_areas'] ?? []) : ($bca['research_areas'] ?? []);
          $links = !$isNursing ? ($bca['links'] ?? []) : [];
          $hasAnyLink = !empty($links['github']) || !empty($links['linkedin']) || !empty($links['portfolio']);
          ?>

          <?php if ($profile['areas_of_interest'] !== ''): ?>
            <article class="fac-panel">
              <h2 class="fac-panel__title">Areas of Interest</h2>
              <p class="fac-panel__prose"><?= esc($profile['areas_of_interest']) ?></p>
            </article>
          <?php endif; ?>

          <?php if (!empty($researchAreas)): ?>
            <article class="fac-panel">
              <h2 class="fac-panel__title">Research Areas</h2>
              <div class="fac-chip-list">
                <?php foreach ($researchAreas as $ra): ?>
                  <span class="fac-chip <?= $isNursing ? 'fac-chip--nursing' : 'fac-chip--bca' ?>"><?= esc((string) $ra) ?></span>
                <?php endforeach; ?>
              </div>
            </article>
          <?php endif; ?>

          <?php if (!empty($certs)): ?>
            <article class="fac-panel">
              <h2 class="fac-panel__title">Certifications</h2>
              <div class="fac-chip-list">
                <?php foreach ($certs as $c): ?>
                  <span class="fac-chip"><?= esc((string) $c) ?></span>
                <?php endforeach; ?>
              </div>
            </article>
          <?php endif; ?>

          <?php if ($profile['languages_known'] !== ''): ?>
            <article class="fac-panel">
              <h2 class="fac-panel__title">Languages Known</h2>
              <p class="fac-panel__prose"><?= esc($profile['languages_known']) ?></p>
            </article>
          <?php endif; ?>

          <?php if ($hasAnyLink): ?>
            <article class="fac-panel">
              <h2 class="fac-panel__title">Academic Profiles</h2>
              <div class="fac-ext-links">
                <?php if (!empty($links['github'])): ?>
                  <a href="<?= esc($links['github']) ?>" target="_blank" rel="noopener noreferrer" class="fac-ext-link">GitHub &nearr;</a>
                <?php endif; ?>
                <?php if (!empty($links['linkedin'])): ?>
                  <a href="<?= esc($links['linkedin']) ?>" target="_blank" rel="noopener noreferrer" class="fac-ext-link">LinkedIn &nearr;</a>
                <?php endif; ?>
                <?php if (!empty($links['portfolio'])): ?>
                  <a href="<?= esc($links['portfolio']) ?>" target="_blank" rel="noopener noreferrer" class="fac-ext-link">Portfolio &nearr;</a>
                <?php endif; ?>
              </div>
            </article>
          <?php endif; ?>

          <article class="fac-panel" style="background:var(--fac-navy);color:var(--fac-white);border-top-color:var(--fac-gold);">
            <h2 class="fac-panel__title" style="color:var(--fac-gold-light);">Department Hub</h2>
            <p class="fac-panel__prose" style="color:rgba(248,247,242,0.8);margin-bottom:1.1rem;">
              Explore programs, academic structure, and inquiries for the <?= esc($profile['department_label']) ?>.
            </p>
            <div style="display:flex;flex-wrap:wrap;gap:0.65rem;">
              <a href="<?= esc(page_url($isNursing ? 'nursing.php' : 'bca.php')) ?>" class="btn btn--gold"><?= esc($isNursing ? 'Nursing Wing' : 'B.C.A. Wing') ?></a>
              <a href="<?= esc(page_url('index.php#admissions-inquiry')) ?>" class="btn btn--outline-gold">Inquiry Desk</a>
            </div>
          </article>
        </aside>
      </div>
    </div>
  </section>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
