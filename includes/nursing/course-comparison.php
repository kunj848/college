<?php
/**
 * Interactive Responsive Course Comparison Component
 * Allows users to toggle and compare GNM, P.B.B.Sc. Nursing, B.Sc. Nursing, and M.Sc. Nursing.
 * Expects: $nursingCoursesData (array), $nursingEligibilityData (array)
 */
$compareCourses = $nursingCoursesData ?? [];
$compareElig = $nursingEligibilityData ?? [];
?>
<section class="section" id="course-comparison">
  <div class="container">
    <?php render_section_heading(
      'Side-by-Side Comparison',
      'Compare Nursing Academic Programs',
      'Select any two or more programs below to compare level, INC standard duration, entry qualification, registration outcome, and progression.'
    ); ?>

    <div class="comparison-selector" role="group" aria-label="Select nursing programs to compare" data-comparison-controls>
      <?php foreach ($compareCourses as $cid => $cObj): ?>
        <button
          type="button"
          class="comparison-toggle-btn is-selected"
          data-compare-toggle="<?= esc($cid) ?>"
          aria-pressed="true"
        >
          <span class="comparison-toggle-btn__dot" aria-hidden="true"></span>
          <span><?= esc($cObj['short_title']) ?></span>
        </button>
      <?php endforeach; ?>
    </div>

    <div class="comparison-table-wrap card card--inner-lined" style="padding:0;overflow:hidden;">
      <div class="comparison-scroll">
        <table class="comparison-table" data-comparison-table>
          <thead>
            <tr>
              <th scope="col">Criteria</th>
              <?php foreach ($compareCourses as $cid => $cObj): ?>
                <th scope="col" data-compare-col="<?= esc($cid) ?>"><?= esc($cObj['short_title']) ?></th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <tr>
              <th scope="row">Full Course Name</th>
              <?php foreach ($compareCourses as $cid => $cObj): ?>
                <td data-compare-col="<?= esc($cid) ?>"><?= esc($cObj['title']) ?></td>
              <?php endforeach; ?>
            </tr>
            <tr>
              <th scope="row">Academic Level</th>
              <?php foreach ($compareCourses as $cid => $cObj): ?>
                <td data-compare-col="<?= esc($cid) ?>"><?= esc($cObj['level']) ?></td>
              <?php endforeach; ?>
            </tr>
            <tr>
              <th scope="row">INC Standard Duration</th>
              <?php foreach ($compareCourses as $cid => $cObj): ?>
                <td data-compare-col="<?= esc($cid) ?>"><strong><?= esc($cObj['duration']) ?></strong></td>
              <?php endforeach; ?>
            </tr>
            <tr>
              <th scope="row">Entry Qualification (INC)</th>
              <?php foreach ($compareCourses as $cid => $cObj): ?>
                <td data-compare-col="<?= esc($cid) ?>"><?= esc($compareElig[$cid]['summary'] ?? '') ?></td>
              <?php endforeach; ?>
            </tr>
            <tr>
              <th scope="row">Registration / Outcome</th>
              <?php foreach ($compareCourses as $cid => $cObj): ?>
                <td data-compare-col="<?= esc($cid) ?>"><?= esc($cObj['registration_outcome']) ?></td>
              <?php endforeach; ?>
            </tr>
            <tr>
              <th scope="row">Higher Education Path</th>
              <?php foreach ($compareCourses as $cid => $cObj): ?>
                <td data-compare-col="<?= esc($cid) ?>"><?= esc($cObj['higher_education'][0] ?? '') ?></td>
              <?php endforeach; ?>
            </tr>
            <tr>
              <th scope="row">Campus Intake &amp; Fees</th>
              <?php foreach ($compareCourses as $cid => $cObj): ?>
                <td data-compare-col="<?= esc($cid) ?>"><span class="pending-badge">PENDING_VERIFICATION</span><br><small><?= esc(ADMISSION_WA_RECEIVER_DISPLAY) ?></small></td>
              <?php endforeach; ?>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Mobile Card Comparison View -->
    <div class="comparison-mobile-cards" data-comparison-mobile>
      <?php foreach ($compareCourses as $cid => $cObj): ?>
        <article class="card card--inner-lined comparison-mobile-card" data-compare-col="<?= esc($cid) ?>">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;margin-bottom:0.65rem;">
            <h3 style="font-size:1.2rem;"><?= esc($cObj['short_title']) ?></h3>
            <span class="source-pill"><?= esc($cObj['level']) ?></span>
          </div>
          <dl class="comparison-dl">
            <div><dt>Duration (INC):</dt><dd><?= esc($cObj['duration']) ?></dd></div>
            <div><dt>Entry Qualification:</dt><dd><?= esc($compareElig[$cid]['summary'] ?? '') ?></dd></div>
            <div><dt>Outcome:</dt><dd><?= esc($cObj['registration_outcome']) ?></dd></div>
            <div><dt>Campus Intake:</dt><dd>PENDING_VERIFICATION — Contact admission office</dd></div>
          </dl>
          <a href="<?= esc(page_url($cObj['slug'])) ?>" class="btn btn--navy btn--sm" style="margin-top:0.85rem;">View <?= esc($cObj['short_title']) ?></a>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
