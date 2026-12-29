<?php
// Reuse the same amounts as the course assistant. No inferred totals or payment frequencies.
$ndFeeKey = ['pb-bsc-nursing'=>'pb','bsc-nursing'=>'bsc','msc-nursing'=>'msc'][$pageId] ?? $pageId;
$ndFee = $ndCourseFees[$ndFeeKey] ?? null;
if (!empty($ndFee['amounts'])):
    $ndFirstTerm = $ndFee['period'] === 'first_term';
?>
<div class="nd-fee-list">
  <strong><?= $ndFirstTerm ? 'First-term fees by class year' : 'Fees by class year' ?></strong>
  <dl>
    <?php foreach ($ndFee['amounts'] as $ndIndex => $ndAmount): ?>
      <div><dt><?= esc(['FY', 'SY', 'TY', '4th year'][$ndIndex] ?? 'Year ' . ($ndIndex + 1)) ?></dt>
      <dd>₹<?= number_format((int) $ndAmount) ?></dd></div>
    <?php endforeach; ?>
  </dl>
  <small><?= $ndFirstTerm ? 'First term only. ' : 'Confirm the payment period with the office. ' ?>Check the amount for your batch before paying.</small>
</div>
<?php else: ?>
<p>Please contact the admissions desk (+91 9512688910) for the fee schedule.</p>
<?php endif; ?>
