<?php
/**
 * Reusable Eligibility, Required Documents & Admission Guidance Component
 * Expects: $course (array), $elig (array), $commonDocs (array)
 */
?>
<section class="section section--subtle" id="course-eligibility">
  <div class="container">
    <?php render_section_heading(
      'Eligibility & Admission Rules',
      'INC Qualification Framework & Documents',
      'Minimum educational eligibility below follows official Indian Nursing Council (INC) norms. Final admission rules, seat intake, and fees depend on Gujarat Nursing Admission Authority and college-confirmed circulars.'
    ); ?>

    <div class="grid grid-2" data-animate="stagger">
      <article class="card card--inner-lined">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;flex-wrap:wrap;margin-bottom:0.85rem;">
          <h3 style="font-size:1.3rem;">General INC Eligibility Criteria</h3>
          <span class="source-pill">INC National Framework</span>
        </div>
        <p style="font-size:0.9rem;color:var(--text-secondary);margin-bottom:0.9rem;">
          <strong>Age Requirement:</strong> <?= esc($elig['age_limit'] ?? '') ?>
        </p>
        <ul class="dept-card__list" style="margin-bottom:1.2rem;">
          <?php foreach (($elig['criteria'] ?? []) as $c): ?>
            <li><?= esc($c) ?></li>
          <?php endforeach; ?>
        </ul>
        <div class="verification-callout">
          <strong>Institutional Confirmation Status:</strong> <?= esc($elig['admission_note'] ?? 'Please contact the college admission office for confirmed information.') ?>
        </div>
      </article>

      <article class="card card--inner-lined">
        <h3 style="font-size:1.3rem;margin-bottom:0.85rem;">Indicative Admission Documents &amp; Process</h3>
        <p style="font-size:0.9rem;color:var(--text-secondary);margin-bottom:0.9rem;">
          Keep original academic certificates ready for verification during state nursing counseling and college admission reporting:
        </p>
        <ul class="dept-card__list" style="margin-bottom:1.2rem;">
          <?php foreach (($commonDocs ?? []) as $doc): ?>
            <li><?= esc($doc) ?></li>
          <?php endforeach; ?>
        </ul>
        <div class="verification-callout">
          <strong>Fee Structure &amp; Sanctioned Intake:</strong> <?= esc($course['institution_status']['fee_structure'] ?? 'PENDING_VERIFICATION') ?>
          <?php include dirname(__DIR__) . '/fee-list.php'; ?>
        </div>
      </article>
    </div>
  </div>
</section>
