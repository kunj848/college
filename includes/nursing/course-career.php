<?php
/**
 * Reusable Career Opportunities, Higher Education & Related Courses Component
 * Expects: $course (array), $allCourses (array)
 */
$relatedIds = $course['related_courses'] ?? [];
?>
<section class="section section--navy" id="course-careers">
  <div class="container">
    <div class="grid grid-2" data-animate="stagger" style="margin-bottom:2.5rem;">
      <article class="card card--navy card--inner-lined">
        <div class="eyebrow" style="margin-bottom:0.5rem;">Career Horizons</div>
        <h3 style="font-size:1.4rem;margin-bottom:0.85rem;">Potential Career Pathways</h3>
        <ul class="dept-card__list" style="margin-bottom:1rem;">
          <?php foreach (($course['careers'] ?? []) as $car): ?>
            <li style="color:rgba(255,255,255,0.88);"><?= esc($car) ?></li>
          <?php endforeach; ?>
        </ul>
        <p style="font-size:0.85rem;color:rgba(255,255,255,0.72);">
          Eligibility depends on qualification completion, State Nursing Council registration, clinical experience, and employer requirements.
        </p>
      </article>

      <article class="card card--navy card--inner-lined">
        <div class="eyebrow" style="margin-bottom:0.5rem;">Academic Progression</div>
        <h3 style="font-size:1.4rem;margin-bottom:0.85rem;">Higher Education &amp; Related Programs</h3>
        <ul class="dept-card__list" style="margin-bottom:1.25rem;">
          <?php foreach (($course['higher_education'] ?? []) as $he): ?>
            <li style="color:rgba(255,255,255,0.88);"><?= esc($he) ?></li>
          <?php endforeach; ?>
        </ul>
        <div style="display:flex;flex-wrap:wrap;gap:0.75rem;">
          <?php foreach ($relatedIds as $rid): ?>
            <?php if (!empty($allCourses[$rid])): ?>
              <a href="<?= esc(page_url($allCourses[$rid]['slug'])) ?>" class="btn btn--outline-gold btn--sm">
                Explore <?= esc($allCourses[$rid]['short_title']) ?>
              </a>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      </article>
    </div>
  </div>
</section>
