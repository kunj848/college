<?php
/**
 * B.C.A. Department Overview, Academic Studio Showcase & Four Computing Pillars
 * (Red-rectangle fake code terminal removed and replaced with an authentic academic layout.)
 */
$ov = $bcaData['overview'] ?? [];
?>
<section class="section" id="about-bca">
  <div class="container">
    <div class="editorial-grid" style="align-items:start;margin-bottom:clamp(2.5rem,5vw,4rem);">
      <div data-bca-animation="slide-left">
        <div class="eyebrow"><?= esc($ov['eyebrow'] ?? 'Department Overview') ?></div>
        <h2 class="section-head__title" style="margin-bottom:1rem;"><?= esc($ov['title'] ?? '') ?></h2>
        <p class="lead" style="margin-bottom:1.5rem;"><?= esc($ov['lead'] ?? '') ?></p>

        <div class="bca-overview-highlights">
          <?php foreach (($ov['highlights'] ?? []) as $hIdx => $hl): ?>
            <article class="bca-overview-row">
              <span class="bca-bento-icon" aria-hidden="true">
                <?php if ($hIdx === 0): ?>
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                <?php elseif ($hIdx === 1): ?>
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                <?php else: ?>
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                <?php endif; ?>
              </span>
              <div>
                <span class="bca-overview-row__label"><?= esc($hl['label']) ?></span>
                <h3 class="bca-overview-row__title"><?= esc($hl['value']) ?></h3>
                <p class="bca-overview-row__desc"><?= esc($hl['detail']) ?></p>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Academic Computing Profile & Authentic Lab Showcase (Replaces Old Red-Box Terminal) -->
      <aside class="bca-editorial-showcase" data-bca-animation="slide-right" aria-label="B.C.A. Programme Profile and Computing Studio">
        <figure class="bca-studio-figure">
          <picture>
            <source srcset="<?= esc(asset('assets/images/campus/nd-nakum-building-original.webp')) ?>" type="image/webp">
            <img
              src="<?= esc(asset('assets/images/campus/nd-nakum-building-original.jpg')) ?>"
              alt="N.D. Nakum Institute of Nursing &amp; B.C.A. College main academic building, Sihor, Bhavnagar"
              loading="lazy"
            >
          </picture>
          <figcaption class="bca-studio-figure__caption">
            <span>N.D. Nakum College Campus &amp; B.C.A. Academic Block</span>
            <span class="bca-mono" style="font-size:0.74rem;color:var(--clr-gold-light);">CBCS Framework</span>
          </figcaption>
        </figure>

        <div class="bca-academic-ledger">
          <div class="bca-academic-ledger__head">
            <span class="bca-academic-ledger__kicker">Programme Summary</span>
            <h3>Academic Specification &amp; Outcomes</h3>
          </div>

          <dl class="bca-academic-dl">
            <div class="bca-academic-dl__row">
              <dt>Eligibility Reference</dt>
              <dd><?= esc($bca['eligibility_placeholder'] ?? '12th Standard in relevant stream (confirm admission rules with office)') ?></dd>
            </div>
            <div class="bca-academic-dl__row">
              <dt>Programme Focus</dt>
              <dd>Programming logic, relational databases, web systems, and supervised laboratory projects.</dd>
            </div>
            <div class="bca-academic-dl__row">
              <dt>Attendance Standard</dt>
              <dd>80% regular class &amp; practical attendance required per Semester I CBCS syllabus norms.</dd>
            </div>
            <div class="bca-academic-dl__row">
              <dt>Official Verification</dt>
              <dd><?= esc($bca['affiliation_placeholder'] ?? 'Affiliated university records confirmed at the college office') ?></dd>
            </div>
          </dl>
        </div>
      </aside>
    </div>

    <?php render_section_heading(
      'Programme Pillars',
      'Four Pillars of B.C.A. Learning',
      'Designed to take learners from algorithmic fundamentals to full-stack web engineering and project delivery.'
    ); ?>

    <div class="grid grid-4" data-bca-animation="stagger">
      <?php foreach (($bca['pillars'] ?? []) as $idx => $pillar): ?>
        <article class="bca-pillar-card">
          <div class="bca-pillar-head">
            <span class="bca-pillar-num">0<?= $idx + 1 ?></span>
            <span class="bca-pillar-rule" aria-hidden="true"></span>
          </div>
          <h3><?= esc($pillar['title']) ?></h3>
          <p><?= esc($pillar['description']) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
