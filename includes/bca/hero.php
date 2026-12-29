<?php
/**
 * B.C.A. Cinematic 3D Hero Section
 */
$heroData = $bcaData['hero'] ?? [];
$badges = $heroData['badges'] ?? ['C / C++ & Java', 'Python & Logic', 'HTML5 / JS / PHP', 'RDBMS & SQL', 'Cloud & Security'];
?>
<section class="bca-hero-section">
  <canvas class="bca-ambient-canvas" data-bca-ambient-canvas aria-hidden="true"></canvas>

  <div class="container">
    <div class="bca-hero-grid">
      <div class="bca-hero-copy">
        <?php include __DIR__ . '/../breadcrumb.php'; ?>
        <div class="eyebrow"><?= esc($heroData['eyebrow'] ?? 'Technology & Software Wing') ?></div>
        <h1 class="bca-hero-title"><?= esc($heroData['title'] ?? 'Bachelor of Computer Applications (B.C.A.)') ?></h1>
        <p class="bca-hero-lead">
          <?= esc($bca['summary'] ?? '') ?>
        </p>

        <div class="bca-hero-chip-row" aria-label="Core computing domains">
          <?php foreach ($badges as $badge): ?>
            <span class="bca-hero-chip bca-float-item"><?= esc($badge) ?></span>
          <?php endforeach; ?>
        </div>

        <div class="bca-hero-cta">
          <a href="#curriculum" class="btn btn--gold" data-magnetic>Explore Syllabus</a>
          <a href="<?= esc(page_url('index.php#admissions-inquiry')) ?>" class="btn btn--outline-gold" data-magnetic>Admission Information</a>
        </div>
      </div>

      <div class="bca-hero-stage" data-bca-hero-stage data-bca-glb-url="<?= esc(asset('assets/models/bca-workstation.glb')) ?>">
        <div class="bca-hero-stage__hud">
          <span class="bca-hero-stage__pill">
            <span class="bca-hero-stage__dot" aria-hidden="true"></span>
            <span data-bca-stage-status>Computing Lab Preview</span>
          </span>
          <div class="bca-hero-stage__controls">
            <button type="button" class="bca-stage-btn" data-bca-3d-pause aria-pressed="false">Pause 3D</button>
            <button type="button" class="bca-stage-btn" data-bca-3d-reset>Reset View</button>
          </div>
        </div>

        <div class="bca-hero-viewport">
          <div class="bca-hero-fallback">
            <picture>
              <source srcset="<?= esc(asset('assets/images/departments/bca-department.webp')) ?>" type="image/webp">
              <img
                src="<?= esc(asset('assets/images/departments/bca-department.jpg')) ?>"
                alt="<?= esc($heroData['fallback_alt'] ?? 'B.C.A. software engineering and coding workstation') ?>"
                loading="eager"
              >
            </picture>
          </div>
          <canvas class="bca-hero-3d-canvas" data-bca-3d-canvas aria-hidden="true"></canvas>
        </div>

        <div class="bca-hero-stage__footer">
          <div class="bca-hotspot-row" role="group" aria-label="3D View Presets">
            <button type="button" class="bca-hotspot-btn is-active" data-bca-hotspot="0" data-bca-caption="PBR GLB B.C.A. workstation with coding laptop, schema monitor, database server &amp; CPU.">Studio Overview</button>
            <button type="button" class="bca-hotspot-btn" data-bca-hotspot="1" data-bca-caption="Laptop code workstation &amp; widescreen relational architecture display.">Laptop &amp; Monitor</button>
            <button type="button" class="bca-hotspot-btn" data-bca-hotspot="2" data-bca-caption="Database server blades &amp; network switching hardware unit.">Server &amp; Network</button>
            <button type="button" class="bca-hotspot-btn" data-bca-hotspot="3" data-bca-caption="Silicon microchip pedestal &amp; cloud computing lattice core.">Processor &amp; AI</button>
          </div>
          <p class="bca-hotspot-caption" data-bca-hotspot-caption>PBR GLB B.C.A. workstation with coding laptop, schema monitor, database server &amp; CPU.</p>
        </div>
      </div>
    </div>
  </div>
</section>
