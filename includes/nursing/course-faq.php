<?php
/**
 * Accessible Animated Nursing FAQ Accordion
 * Expects: $faqs (array of ['q' => ..., 'a' => ...])
 */
$faqs = $faqs ?? ($nursingEn['faqs'] ?? []);
?>
<section class="section section--subtle" id="nursing-faq">
  <div class="container container--narrow">
    <?php render_section_heading(
      'Frequently Asked Questions',
      'Clarifying Eligibility, Pathways &amp; Verification',
      'Answers below reflect official Indian Nursing Council (INC) general guidelines alongside our transparent verification policy.',
      true
    ); ?>

    <div class="faq-list" data-faq-group>
      <?php foreach ($faqs as $idx => $faq): ?>
        <?php $panelId = 'faq-panel-' . $idx; ?>
        <article class="faq-item card--inner-lined <?= $idx === 0 ? 'is-open' : '' ?>">
          <h3 class="faq-item__head">
            <button
              type="button"
              class="faq-trigger"
              aria-expanded="<?= $idx === 0 ? 'true' : 'false' ?>"
              aria-controls="<?= esc($panelId) ?>"
            >
              <span><?= esc($faq['q']) ?></span>
              <span class="faq-trigger__icon" aria-hidden="true"></span>
            </button>
          </h3>
          <div id="<?= esc($panelId) ?>" class="faq-panel" <?= $idx === 0 ? '' : 'hidden' ?>>
            <div class="faq-panel__inner">
              <p><?= esc($faq['a']) ?></p>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
