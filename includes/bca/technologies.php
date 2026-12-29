<?php
/**
 * B.C.A. Interactive Technology Orbit & Emerging Exposure Showcase
 */
$eco = $bcaData['ecosystem'] ?? [];
$taught = $eco['taught'] ?? [];
$emerging = $eco['emerging'] ?? [];
$allNodes = [];
foreach ($taught as $t) {
    $t['is_emerging'] = false;
    $allNodes[] = $t;
}
foreach ($emerging as $e) {
    $e['is_emerging'] = true;
    $allNodes[] = $e;
}
$firstNode = $allNodes[0] ?? ['name' => 'C & C++', 'category' => 'Core Logic', 'desc' => ''];
?>
<section class="section bca-section-dark" id="technologies">
  <div class="container">
    <?php render_section_heading(
      $eco['eyebrow'] ?? 'Technology Ecosystem',
      $eco['title'] ?? 'Core Computing Foundations & Emerging Exposure',
      $eco['description'] ?? ''
    ); ?>

    <div class="bca-orbit-layout">
      <!-- Accessible Interactive Orbit Stage -->
      <div class="bca-orbit-stage" data-bca-orbit-stage data-bca-animation="scale-reveal">
        <div class="bca-orbit-ring bca-orbit-ring--outer" aria-hidden="true"></div>
        <div class="bca-orbit-ring bca-orbit-ring--inner" aria-hidden="true"></div>

        <div class="bca-orbit-core">
          <strong>B.C.A.</strong>
          <span>TECH CORE</span>
        </div>

        <div class="bca-orbit-nodes">
          <?php $total = max(1, count($allNodes)); ?>
          <?php foreach ($allNodes as $idx => $node): ?>
            <?php $angle = round((360 / $total) * $idx, 1); ?>
            <button
              type="button"
              class="bca-orbit-node <?= !empty($node['is_emerging']) ? 'bca-orbit-node--emerging' : '' ?> <?= $idx === 0 ? 'is-active' : '' ?>"
              style="--node-angle: <?= $angle ?>deg; --node-radius: 178px;"
              data-bca-tech-id="<?= esc($node['id']) ?>"
              data-tech-name="<?= esc($node['name']) ?>"
              data-tech-cat="<?= esc($node['category']) ?>"
              data-tech-desc="<?= esc($node['desc']) ?>"
              aria-pressed="<?= $idx === 0 ? 'true' : 'false' ?>"
            >
              <span class="bca-orbit-node-label"><?= esc($node['short']) ?></span>
            </button>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Keyboard-Friendly Pills + Live Inspector Card -->
      <div data-bca-animation="fade-up">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:0.75rem;margin-bottom:1rem;flex-wrap:wrap;">
          <span class="bca-tech-group-label" style="margin:0;"><?= esc($eco['taught_group_label'] ?? 'Indicative Core Computing Topics') ?></span>
          <button type="button" class="bca-stage-btn" data-bca-orbit-toggle aria-pressed="false">Pause Orbit</button>
        </div>

        <div class="bca-tech-pill-list" role="group" aria-label="Core computing topics">
          <?php foreach ($taught as $idx => $item): ?>
            <button
              type="button"
              class="bca-tech-pill-btn <?= $idx === 0 ? 'is-active' : '' ?>"
              data-bca-tech-id="<?= esc($item['id']) ?>"
              data-tech-name="<?= esc($item['name']) ?>"
              data-tech-cat="<?= esc($item['category']) ?>"
              data-tech-desc="<?= esc($item['desc']) ?>"
              aria-pressed="<?= $idx === 0 ? 'true' : 'false' ?>"
            >
              <?= esc($item['name']) ?>
            </button>
          <?php endforeach; ?>
        </div>

        <div class="bca-tech-group-label"><?= esc($eco['emerging_group_label'] ?? 'Emerging Technology Exposure') ?></div>
        <div class="bca-tech-pill-list" role="group" aria-label="Emerging technology exposure">
          <?php foreach ($emerging as $item): ?>
            <button
              type="button"
              class="bca-tech-pill-btn bca-tech-pill-btn--emerging"
              data-bca-tech-id="<?= esc($item['id']) ?>"
              data-tech-name="<?= esc($item['name']) ?>"
              data-tech-cat="<?= esc($item['category']) ?>"
              data-tech-desc="<?= esc($item['desc']) ?>"
              aria-pressed="false"
            >
              <?= esc($item['name']) ?>
            </button>
          <?php endforeach; ?>
        </div>

        <!-- Inspector Panel -->
        <article class="bca-card-3d" aria-live="polite">
          <div class="bca-card-3d__layer">
            <span class="eyebrow" data-bca-tech-cat style="margin-bottom:0.45rem;"><?= esc($firstNode['category']) ?></span>
            <h3 data-bca-tech-title style="font-size:1.45rem;margin-bottom:0.45rem;"><?= esc($firstNode['name']) ?></h3>
            <p data-bca-tech-desc style="font-size:0.95rem;"><?= esc($firstNode['desc']) ?></p>
          </div>
        </article>
      </div>
    </div>

    <!-- Emerging AI & Neural Exposure Visual -->
    <div class="bca-neural-panel" style="margin-top:3rem;" data-bca-animation="fade-up">
      <div class="editorial-grid" style="align-items:center;">
        <div>
          <span class="eyebrow">Emerging Technology Exposure</span>
          <h3 style="font-size:1.5rem;margin-bottom:0.65rem;">Artificial Intelligence, Cloud &amp; Security Awareness</h3>
          <p style="font-size:0.94rem;">
            Beyond core programming and database subjects, students gain conceptual awareness of modern AI workflows, cloud hosting, and secure engineering practices through seminars and self-directed projects. Exact elective availability depends on the affiliated university syllabus.
          </p>
        </div>
        <svg viewBox="0 0 380 140" fill="none" role="img" aria-label="Conceptual neural network nodes diagram">
          <g stroke="#38BDF8" stroke-opacity="0.4" stroke-width="1.4">
            <line x1="50" y1="35" x2="170" y2="28"/><line x1="50" y1="35" x2="170" y2="70"/><line x1="50" y1="35" x2="170" y2="112"/>
            <line x1="50" y1="105" x2="170" y2="28"/><line x1="50" y1="105" x2="170" y2="70"/><line x1="50" y1="105" x2="170" y2="112"/>
            <line x1="170" y1="28" x2="290" y2="52"/><line x1="170" y1="70" x2="290" y2="52"/><line x1="170" y1="70" x2="290" y2="92"/><line x1="170" y1="112" x2="290" y2="92"/>
          </g>
          <g fill="#D8B56A">
            <circle class="bca-neural-node" cx="50" cy="35" r="8"/><circle class="bca-neural-node" cx="50" cy="105" r="8"/>
            <circle class="bca-neural-node" cx="170" cy="28" r="8"/><circle class="bca-neural-node" cx="170" cy="70" r="8"/><circle class="bca-neural-node" cx="170" cy="112" r="8"/>
            <circle class="bca-neural-node" cx="290" cy="52" r="9"/><circle class="bca-neural-node" cx="290" cy="92" r="9"/>
          </g>
        </svg>
      </div>
    </div>
  </div>
</section>
