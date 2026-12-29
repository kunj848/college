<?php
/**
 * Reusable Course Overview, Objectives & Learning Outcomes Component
 * Expects: $course (array)
 */
?>
<section class="section" id="course-overview">
  <div class="container">
    <div class="editorial-grid">
      <div data-animate="reveal-left">
        <div class="eyebrow">Program Overview</div>
        <h2 class="section-head__title" style="margin-bottom:1rem;"><?= esc($course['title']) ?></h2>
        <p class="lead" style="margin-bottom:1.25rem;"><?= esc($course['overview']) ?></p>

        <div class="nursing-spec-grid">
          <div class="nursing-spec-box">
            <span class="nursing-spec-box__label">Academic Level</span>
            <strong><?= esc($course['level']) ?></strong>
          </div>
          <div class="nursing-spec-box">
            <span class="nursing-spec-box__label">Standard Duration (INC)</span>
            <strong><?= esc($course['duration']) ?></strong>
          </div>
          <div class="nursing-spec-box" style="grid-column:1 / -1;">
            <span class="nursing-spec-box__label">Registration / Academic Outcome</span>
            <strong><?= esc($course['registration_outcome']) ?></strong>
          </div>
        </div>
      </div>

      <div class="grid" style="gap:1.25rem;" data-animate="stagger">
        <article class="card card--inner-lined">
          <h3 style="font-size:1.25rem;margin-bottom:0.75rem;">Course Objectives</h3>
          <ul class="dept-card__list" style="margin:0;">
            <?php foreach (($course['objectives'] ?? []) as $obj): ?>
              <li><?= esc($obj) ?></li>
            <?php endforeach; ?>
          </ul>
        </article>

        <article class="card card--inner-lined">
          <h3 style="font-size:1.25rem;margin-bottom:0.75rem;">Learning Outcomes</h3>
          <ul class="dept-card__list" style="margin:0;">
            <?php foreach (($course['outcomes'] ?? []) as $out): ?>
              <li><?= esc($out) ?></li>
            <?php endforeach; ?>
          </ul>
        </article>
      </div>
    </div>
  </div>
</section>
