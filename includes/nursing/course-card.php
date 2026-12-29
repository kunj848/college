<?php
/**
 * Reusable 3D Interactive Nursing Course Card
 * Expects: $courseCard (array), $courseElig (array)
 */
?>
<article class="card card--inner-lined card-3d-layer nursing-program-card" data-tilt-nursing>
  <div class="nursing-program-card__media media-frame--lined">
    <img src="<?= esc(asset($courseCard['image'] ?? 'assets/images/campus/nd-nakum-campus-original.webp')) ?>" alt="<?= esc($courseCard['title']) ?>" loading="lazy">
    <span class="nursing-program-card__level"><?= esc($courseCard['level']) ?></span>
    <span class="nursing-program-card__duration"><?= esc($courseCard['duration']) ?></span>
  </div>

  <div class="nursing-program-card__body">
    <div class="nursing-program-card__code"><?= esc($courseCard['code']) ?></div>
    <h3 style="font-size:1.4rem;margin-bottom:0.45rem;"><?= esc($courseCard['title']) ?></h3>
    <p style="font-size:0.93rem;color:var(--text-secondary);margin-bottom:0.85rem;"><?= esc($courseCard['overview']) ?></p>

    <div class="nursing-program-card__elig">
      <strong>INC Eligibility Summary:</strong>
      <span><?= esc($courseElig['summary'] ?? '') ?></span>
    </div>

    <div class="nursing-program-card__actions">
      <a href="<?= esc(page_url($courseCard['slug'])) ?>" class="btn btn--navy btn--sm" data-magnetic>
        <span>View Course</span>
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
      </a>
      <a href="<?= esc(page_url('index.php#admissions-inquiry')) ?>" class="btn btn--ghost btn--sm">Admission Enquiry</a>
    </div>

    <div class="nursing-program-card__footer">
      <a href="https://www.indiannursingcouncil.org/nursingprograms" target="_blank" rel="noopener noreferrer" data-no-barba>INC Guidelines Reference &nearr;</a>
      <span class="pending-badge">College Intake: Contact Office</span>
    </div>
  </div>
</article>
