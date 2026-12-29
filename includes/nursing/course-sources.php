<?php
/**
 * Official Source Verification & Recognition Ledger Component
 * Expects: $nursingVerificationData (array), optional $course (array)
 */
$records = $nursingVerificationData['records'] ?? [];
$publicNotice = $nursingVerificationData['public_notice'] ?? '';
?>
<section class="section" id="recognition-affiliation">
  <div class="container">
    <?php render_section_heading(
      'Academic Transparency',
      'Official Reference Sources &amp; Verification Ledger',
      $publicNotice
    ); ?>

    <?php if (!empty($course['institution_status'])): ?>
      <div class="grid grid-3" data-animate="stagger" style="margin-bottom:2rem;">
        <article class="card card--inner-lined">
          <span class="pending-badge" style="margin-bottom:0.55rem;">PENDING_VERIFICATION</span>
          <h3 style="font-size:1.15rem;margin-bottom:0.35rem;">GNC / INC Recognition Status</h3>
          <p style="font-size:0.88rem;color:var(--text-secondary);"><?= esc($course['institution_status']['gnc_directory_note']) ?></p>
        </article>
        <article class="card card--inner-lined">
          <span class="pending-badge" style="margin-bottom:0.55rem;">PENDING_VERIFICATION</span>
          <h3 style="font-size:1.15rem;margin-bottom:0.35rem;">Sanctioned Seat Intake</h3>
          <p style="font-size:0.88rem;color:var(--text-secondary);"><?= esc($course['institution_status']['sanctioned_intake']) ?></p>
        </article>
        <article class="card card--inner-lined">
          <span class="pending-badge" style="margin-bottom:0.55rem;">PENDING_VERIFICATION</span>
          <h3 style="font-size:1.15rem;margin-bottom:0.35rem;">University Affiliation &amp; Prospectus</h3>
          <p style="font-size:0.88rem;color:var(--text-secondary);">
            <?= esc($course['institution_status']['university_board'] ?? 'PENDING_VERIFICATION — Please contact the college admission office for confirmed affiliation details.') ?>
            <?php if (!empty($course['institution_status']['prospectus_url'])): ?>
              <br><a href="<?= esc($course['institution_status']['prospectus_url']) ?>" target="_blank" rel="noopener noreferrer" data-no-barba>Download Official Prospectus &nearr;</a>
            <?php else: ?>
              <br>Official prospectus PDF: Please contact the college admission office.
            <?php endif; ?>
          </p>
        </article>
      </div>
    <?php endif; ?>

    <div class="card card--inner-lined" style="padding:0;overflow:hidden;">
      <div class="comparison-scroll">
        <table class="verification-table">
          <thead>
            <tr>
              <th scope="col">Source Organization</th>
              <th scope="col">Document Title</th>
              <th scope="col">Applicable Course</th>
              <th scope="col">Verification Date</th>
              <th scope="col">Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($records as $rec): ?>
              <tr>
                <td>
                  <a href="<?= esc($rec['source_url']) ?>" target="_blank" rel="noopener noreferrer" data-no-barba style="color:var(--clr-royal-blue);font-weight:700;text-decoration:underline;">
                    <?= esc($rec['source_organization']) ?> &nearr;
                  </a>
                </td>
                <td>
                  <strong><?= esc($rec['document_title']) ?></strong><br>
                  <small style="color:var(--text-muted);"><?= esc($rec['document_reference']) ?></small>
                </td>
                <td><?= esc($rec['applicable_course']) ?></td>
                <td><?= esc($rec['verification_date']) ?><br><small><?= esc($rec['academic_year']) ?></small></td>
                <td>
                  <?php if ($rec['verification_status'] === 'NATIONAL_FRAMEWORK_VERIFIED'): ?>
                    <span class="source-pill">INC National Guideline</span>
                  <?php elseif ($rec['verification_status'] === 'REFERENCE_PORTAL'): ?>
                    <span class="source-pill">Official Portal</span>
                  <?php else: ?>
                    <span class="pending-badge">PENDING_VERIFICATION</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>
