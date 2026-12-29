<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/section-heading.php';

$pageId = 'principal';
$pageNamespace = 'principal';
$pageTitle = "Principal's Desk | N.D. Nakum Nursing & B.C.A. College";
$pageDescription = "Editorial message from the Principal's Desk at N.D. Nakum Nursing & B.C.A. College.";

$principal = $leadershipFacultyData['principal'] ?? [];
$breadcrumbs = [
    ['label' => 'Home', 'href' => 'index.php'],
    ['label' => 'Institution', 'href' => 'about.php'],
    ['label' => "Principal's Desk"]
];

include __DIR__ . '/includes/header.php';
?>

<!-- =========================================================
     1. EDITORIAL PRINCIPAL HERO (3D RESONANCE WAVE SCENE)
     ========================================================= -->
<section class="page-hero">
  <div class="hero-atmosphere-orb hero-atmosphere-orb--gold" aria-hidden="true"></div>
  <div class="hero-atmosphere-orb hero-atmosphere-orb--blue" aria-hidden="true"></div>

  <div class="container">
    <div class="about-split-hero">
      <div class="principal-hero-stagger">
        <?php include __DIR__ . '/includes/breadcrumb.php'; ?>
        <div class="eyebrow">Academic Leadership</div>
        <h1 class="page-hero__title">From the Principal's Desk</h1>
        <p class="page-hero__lead">
          <?= esc($principal['designation'] ?? '') ?>
        </p>
        <div style="display:flex;flex-wrap:wrap;gap:0.75rem;">
          <span class="placeholder-tag"><?= esc($principal['name'] ?? '') ?></span>
          <span class="placeholder-tag"><?= esc($principal['qualification_placeholder'] ?? '') ?></span>
        </div>
      </div>

      <div class="scene-3d-stage">
        <div class="media-frame media-frame--lined card-3d-layer" data-tilt-principal style="aspect-ratio:4/3;">
          <img src="<?= esc(asset($principal['portrait'] ?? 'assets/images/campus/nd-nakum-building-original.webp')) ?>" alt="N.D. Nakum Institute of Nursing &amp; B.C.A. College main academic building" loading="eager">
        </div>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     2. HIGHLIGHTED QUOTE & PERSONAL MESSAGE LETTER
     ========================================================= -->
<section class="section">
  <div class="container container--narrow">
    <blockquote class="principal-quote-card card--inner-lined card-3d-layer" data-tilt-principal data-animate="fade-up" style="margin-bottom:2.75rem;">
      <svg class="principal-quote-svg" viewBox="0 0 48 48" fill="currentColor" aria-hidden="true">
        <path d="M14 26H6v-8c0-6.6 4.4-11 11-12v5c-3.8.8-5.6 3-5.8 6H14v9zm22 0h-8v-8c0-6.6 4.4-11 11-12v5c-3.8.8-5.6 3-5.8 6H36v9z"/>
      </svg>
      <p style="font-family:var(--font-display);font-size:clamp(1.3rem,2.4vw,1.85rem);line-height:1.45;color:#FFFFFF;">
        &ldquo;<?= esc($principal['highlight_quote'] ?? '') ?>&rdquo;
      </p>
    </blockquote>

    <article class="card card--inner-lined principal-letter-body">
      <p class="font-display" style="font-size:1.25rem;color:var(--clr-royal-blue);margin-bottom:1.25rem;">
        <?= esc($principal['salutation'] ?? '') ?>
      </p>

      <div style="display:grid;gap:1.15rem;color:var(--text-secondary);font-size:1.02rem;line-height:1.8;">
        <?php foreach (($principal['paragraphs'] ?? []) as $para): ?>
          <p><?= esc($para) ?></p>
        <?php endforeach; ?>
      </div>

      <div class="principal-signature">
        <div>
          <p class="font-display" style="font-size:1.2rem;color:var(--text-primary);"><?= esc($principal['signature_note'] ?? '') ?></p>
          <p style="font-size:0.86rem;color:var(--text-muted);"><?= esc($principal['designation'] ?? '') ?></p>
        </div>
        <a href="<?= esc(page_url('faculty.php')) ?>" class="btn btn--navy btn--sm" data-magnetic>Meet Faculty Directory</a>
      </div>
    </article>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
