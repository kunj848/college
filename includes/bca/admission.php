<?php
/**
 * B.C.A. Program Summary & Magnetic Admission Call to Action
 */
?>
<section class="section section--subtle" id="bca-admission">
  <div class="container">
    <div class="bca-card-3d" data-bca-animation="scale-reveal" style="background:linear-gradient(145deg, #101D35, #183F72);color:#FFFFFF;border-color:rgba(216,181,106,0.55);">
      <div class="bca-card-3d__layer" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:1.5rem;">
        <div style="max-width:700px;">
          <span class="placeholder-tag" style="margin-bottom:0.65rem;color:#EAD196;">Admissions &amp; Program Record</span>
          <h2 style="font-size:clamp(1.4rem,2.6vw,2rem);color:#FFFFFF;margin-bottom:0.5rem;">B.C.A. Duration, Intake &amp; Eligibility</h2>
          <p style="font-size:0.94rem;color:rgba(255,255,255,0.85);">
            <strong>Duration:</strong> <?= esc($bca['duration_placeholder'] ?? 'Confirm with college office') ?> &bull;
            <strong>Intake:</strong> <?= esc($bca['intake_placeholder'] ?? 'Confirm with college office') ?><br>
            <strong>Eligibility:</strong> <?= esc($bca['eligibility_placeholder'] ?? 'Confirm with college admission office') ?>
          </p>
          <?php include dirname(__DIR__) . '/fee-list.php'; ?>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:0.85rem;">
          <a href="<?= esc(page_url('index.php#admissions-inquiry')) ?>" class="btn btn--gold" data-magnetic>Request Prospectus</a>
          <a href="<?= esc(page_url('academics.php')) ?>" class="btn btn--outline-gold">All Academic Wings</a>
        </div>
      </div>
    </div>
  </div>
</section>
