<?php
/**
 * B.C.A. Career Horizons & Verified Faculty Preview
 */
$careerList = $bcaData['careers_list'] ?? $careers;
$careerDisclaimer = $bcaData['career_disclaimer'] ?? '';
$bcaFaculty = array_values(array_filter($leadershipFacultyData['faculty']['members'] ?? [], function ($m) {
    return ($m['department'] ?? '') === 'bca';
}));
?>
<section class="section bca-section-dark" id="careers">
  <div class="container">
    <?php render_section_heading(
      'Future Pathways',
      'Career Horizons &amp; Higher Education',
      'B.C.A. graduates explore roles across software engineering, web development, data management, and postgraduate studies such as M.C.A. or M.Sc. IT.'
    ); ?>

    <div class="bca-career-grid" data-bca-animation="stagger" style="margin-bottom:2rem;">
      <?php foreach ($careerList as $item): ?>
        <article class="bca-card-3d">
          <div class="bca-card-3d__layer">
            <span class="eyebrow" style="margin-bottom:0.35rem;font-size:0.7rem;"><?= esc($item['domain'] ?? 'IT') ?></span>
            <h3 style="font-size:1.08rem;margin-bottom:0.35rem;"><?= esc($item['role']) ?></h3>
            <?php if (!empty($item['note'])): ?>
              <p style="font-size:0.82rem;color:rgba(255,255,255,0.72);"><?= esc($item['note']) ?></p>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <?php if ($careerDisclaimer !== ''): ?>
      <div class="bca-note-banner" data-bca-animation="fade-up" style="margin-bottom:3rem;">
        <?= esc($careerDisclaimer) ?>
      </div>
    <?php endif; ?>

    <!-- B.C.A. Faculty Directory Link & Verified-Only Preview -->
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:1rem;margin-bottom:1.5rem;">
      <div>
        <div class="eyebrow">Academic Mentors</div>
        <h3 style="font-size:1.6rem;">B.C.A. Department Mentorship</h3>
      </div>
      <a href="<?= esc(page_url('faculty.php?dept=bca')) ?>" class="btn btn--outline-gold btn--sm">View Faculty Directory</a>
    </div>

    <div class="grid grid-3" data-bca-animation="stagger">
      <?php foreach ($bcaFaculty as $fac): ?>
        <article class="bca-card-3d">
          <div class="bca-card-3d__layer">
            <span class="placeholder-tag" style="margin-bottom:0.55rem;color:var(--clr-gold-light);"><?= esc($fac['designation'] ?? 'Faculty') ?></span>
            <h4 style="font-size:1.12rem;margin-bottom:0.35rem;"><?= esc($fac['name'] ?? '') ?></h4>
            <p style="font-size:0.86rem;"><?= esc($fac['specialization'] ?? '') ?></p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
