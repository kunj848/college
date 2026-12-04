<?php
/**
 * Reusable Editorial Section Heading Helper
 */
function render_section_heading(string $eyebrow, string $title, string $description = '', bool $center = false): void
{
    $alignClass = $center ? 'section-head section-head--center' : 'section-head';
    ?>
    <header class="<?= $alignClass ?>" data-animate="fade-up">
      <div class="eyebrow"><?= esc($eyebrow) ?></div>
      <h2 class="section-head__title"><?= esc($title) ?></h2>
      <?php if ($description !== ''): ?>
        <p class="section-head__desc"><?= esc($description) ?></p>
      <?php endif; ?>
    </header>
    <?php
}
