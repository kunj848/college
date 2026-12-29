<?php
/**
 * Nursing Admission Call to Action Component
 * Connects directly to index.php#admissions-inquiry and displays contact desk info.
 */
?>
<section class="section section--navy" id="nursing-admissions">
  <div class="container">
    <div class="card card--navy card--inner-lined" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:1.75rem;">
      <div style="max-width:660px;">
        <div class="eyebrow">Admissions &amp; Counseling Desk</div>
        <h2 style="font-size:clamp(1.5rem,3vw,2.2rem);margin-bottom:0.7rem;">Confirm Admission Schedule, Fees &amp; Recognition Documents</h2>
        <p style="font-size:0.96rem;color:rgba(255,255,255,0.82);">
          Please contact the N. D. NAKUM Nursing College admission office directly for verified current-year seat intake, fee order, Gujarat Nursing Admission Committee counseling schedule, and original affiliation records.
        </p>
      </div>
      <div style="display:flex;flex-wrap:wrap;gap:0.85rem;">
        <a href="<?= esc(page_url('index.php#admissions-inquiry')) ?>" class="btn btn--gold" data-magnetic>Submit Admission Enquiry</a>
        <a href="tel:+<?= esc(ADMISSION_WA_RECEIVER_INTL) ?>" class="btn btn--outline-gold" data-no-barba>Call <?= esc(ADMISSION_WA_RECEIVER_DISPLAY) ?></a>
        <a href="<?= esc(page_url('nursing.php#course-comparison')) ?>" class="btn btn--outline-gold">Compare Programs</a>
      </div>
    </div>
  </div>
</section>
