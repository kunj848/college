<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
$adminAuth = nd_require_admin();

$adminPageId = 'faculty-index';
$adminTitle = 'Faculty Management';
$adminBreadcrumbs = [['label' => 'Faculty Management']];

$stats = nd_faculty_stats();
$recentFaculty = array_slice(nd_faculty_all(['sort' => 'updated']), 0, 6);
$auditStore = nd_storage_read_json('audit_logs.json');
$facultyLogs = array_slice(array_values(array_filter(
    is_array($auditStore['logs'] ?? null) ? $auditStore['logs'] : [],
    static fn(array $l): bool => ($l['module'] ?? '') === 'faculty'
)), 0, 8);

$bcaPct = $stats['total'] > 0 ? round(($stats['bca'] / $stats['total']) * 100) : 50;
$nurPct = $stats['total'] > 0 ? (100 - $bcaPct) : 50;

include dirname(__DIR__) . '/includes/header.php';
?>

<section class="adm-card" style="margin-bottom:1.25rem;">
  <div class="adm-card__head">
    <div>
      <h2>Faculty Overview</h2>
      <p style="margin:0.2rem 0 0;font-size:0.84rem;color:var(--adm-text-muted);">
        Live dynamic faculty statistics synchronized directly with the public <strong>faculty.php</strong> directory.
      </p>
    </div>
    <div style="display:flex;gap:0.55rem;flex-wrap:wrap;">
      <?php if (nd_admin_can('manage_faculty')): ?>
        <a href="<?= esc(nd_admin_url('faculty/create.php')) ?>" class="adm-btn adm-btn--primary adm-btn--sm">+ Add Faculty</a>
      <?php endif; ?>
      <a href="<?= esc(nd_admin_url('faculty/list.php')) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">All Faculty</a>
      <a href="<?= esc(page_url('faculty.php')) ?>" target="_blank" rel="noopener" class="adm-btn adm-btn--ghost adm-btn--sm">View Public Page</a>
    </div>
  </div>

  <div class="fac-kpi-grid">
    <a href="<?= esc(nd_admin_url('faculty/list.php')) ?>" class="fac-kpi-card">
      <div class="fac-kpi-card__top">
        <span class="fac-kpi-card__icon"><?= nd_admin_svg_icon('cap') ?></span>
      </div>
      <div class="fac-kpi-card__num" data-count-target="<?= (int) $stats['total'] ?>"><?= (int) $stats['total'] ?></div>
      <div class="fac-kpi-card__label">Total Faculty</div>
    </a>

    <a href="<?= esc(nd_admin_url('faculty/list.php?dept=BCA')) ?>" class="fac-kpi-card fac-kpi-card--bca">
      <div class="fac-kpi-card__top">
        <span class="fac-kpi-card__icon"><?= nd_admin_svg_icon('code') ?></span>
      </div>
      <div class="fac-kpi-card__num" data-count-target="<?= (int) $stats['bca'] ?>"><?= (int) $stats['bca'] ?></div>
      <div class="fac-kpi-card__label">B.C.A. Faculty</div>
    </a>

    <a href="<?= esc(nd_admin_url('faculty/list.php?dept=Nursing')) ?>" class="fac-kpi-card fac-kpi-card--nursing">
      <div class="fac-kpi-card__top">
        <span class="fac-kpi-card__icon"><?= nd_admin_svg_icon('heart') ?></span>
      </div>
      <div class="fac-kpi-card__num" data-count-target="<?= (int) $stats['nursing'] ?>"><?= (int) $stats['nursing'] ?></div>
      <div class="fac-kpi-card__label">Nursing Faculty</div>
    </a>

    <a href="<?= esc(nd_admin_url('faculty/list.php?status=published')) ?>" class="fac-kpi-card fac-kpi-card--pub">
      <div class="fac-kpi-card__top">
        <span class="fac-kpi-card__icon"><?= nd_admin_svg_icon('principal') ?></span>
      </div>
      <div class="fac-kpi-card__num" data-count-target="<?= (int) $stats['published'] ?>"><?= (int) $stats['published'] ?></div>
      <div class="fac-kpi-card__label">Published Faculty</div>
    </a>

    <a href="<?= esc(nd_admin_url('faculty/drafts.php')) ?>" class="fac-kpi-card fac-kpi-card--draft">
      <div class="fac-kpi-card__top">
        <span class="fac-kpi-card__icon"><?= nd_admin_svg_icon('file') ?></span>
      </div>
      <div class="fac-kpi-card__num" data-count-target="<?= (int) $stats['draft'] ?>"><?= (int) $stats['draft'] ?></div>
      <div class="fac-kpi-card__label">Draft Faculty</div>
    </a>

    <a href="<?= esc(nd_admin_url('faculty/list.php?active=0')) ?>" class="fac-kpi-card fac-kpi-card--inactive">
      <div class="fac-kpi-card__top">
        <span class="fac-kpi-card__icon"><?= nd_admin_svg_icon('users') ?></span>
      </div>
      <div class="fac-kpi-card__num" data-count-target="<?= (int) $stats['inactive'] ?>"><?= (int) $stats['inactive'] ?></div>
      <div class="fac-kpi-card__label">Inactive Faculty</div>
    </a>
  </div>

  <div>
    <div style="display:flex;justify-content:space-between;font-size:0.8rem;font-weight:700;">
      <span>B.C.A. Distribution (<?= (int) $stats['bca'] ?>)</span>
      <span>Nursing Distribution (<?= (int) $stats['nursing'] ?>)</span>
    </div>
    <div class="fac-dist-bar">
      <div class="fac-dist-bar__bca" style="width:<?= $stats['total'] > 0 ? $bcaPct : 50 ?>%;"></div>
      <div class="fac-dist-bar__nursing" style="width:<?= $stats['total'] > 0 ? $nurPct : 50 ?>%;"></div>
    </div>
  </div>
</section>

<div style="display:grid;grid-template-columns:minmax(0,1.6fr) minmax(260px,1fr);gap:1.25rem;align-items:start;">
  <section class="adm-card">
    <div class="adm-card__head">
      <h2>Recently Added &amp; Updated Faculty</h2>
      <a href="<?= esc(nd_admin_url('faculty/list.php')) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">View All</a>
    </div>
    <?php if (empty($recentFaculty)): ?>
      <p style="color:var(--adm-text-muted);font-size:0.9rem;margin:0.5rem 0;">
        No faculty profiles added yet. Click <strong>+ Add Faculty</strong> to register your first B.C.A. or Nursing educator.
      </p>
    <?php else: ?>
      <div class="adm-table-wrap">
        <table class="adm-table">
          <thead>
            <tr>
              <th>Photo</th>
              <th>Faculty</th>
              <th>Department</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentFaculty as $rec): ?>
              <?php
                $pUrl = (is_array($rec['photo'] ?? null) && !empty($rec['photo']['stored_filename']))
                    ? nd_faculty_media_url((string) $rec['id'], (string) $rec['photo']['stored_filename'])
                    : '';
                $isPub = ($rec['publication_status'] ?? '') === 'published';
              ?>
              <tr>
                <td>
                  <?php if ($pUrl !== ''): ?>
                    <img src="<?= esc($pUrl) ?>" alt="" class="fac-avatar-sm">
                  <?php else: ?>
                    <span class="fac-avatar-initials"><?= esc(nd_faculty_initials((string) ($rec['display_name'] ?? ''))) ?></span>
                  <?php endif; ?>
                </td>
                <td>
                  <strong><?= esc($rec['display_name'] ?? '') ?></strong>
                  <div style="font-size:0.75rem;color:var(--adm-text-muted);"><?= esc(($rec['faculty_code'] ?? '') . ' · ' . ($rec['designation'] ?? '')) ?></div>
                </td>
                <td><span class="adm-badge"><?= esc($rec['department'] ?? '') ?></span></td>
                <td><span class="adm-badge <?= $isPub ? 'adm-badge--success' : 'adm-badge--warning' ?>"><?= $isPub ? 'Published' : 'Draft' ?></span></td>
                <td><a href="<?= esc(nd_admin_url('faculty/view.php?id=' . rawurlencode((string) $rec['id']))) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Open</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="adm-card">
    <div class="adm-card__head">
      <h2>Recent Faculty Activity</h2>
    </div>
    <?php if (empty($facultyLogs)): ?>
      <p style="color:var(--adm-text-muted);font-size:0.86rem;margin:0;">Faculty create, update, and publish actions will appear here.</p>
    <?php else: ?>
      <div style="display:grid;gap:0.65rem;">
        <?php foreach ($facultyLogs as $log): ?>
          <div style="padding:0.65rem 0.75rem;border-radius:10px;background:var(--adm-surface-subtle,rgba(16,29,53,0.03));border:1px solid var(--adm-border,rgba(16,29,53,0.08));">
            <strong style="font-size:0.82rem;display:block;"><?= esc(ucwords(str_replace('_', ' ', (string) ($log['action'] ?? '')))) ?></strong>
            <span style="font-size:0.76rem;color:var(--adm-text-muted);display:block;"><?= esc((string) ($log['record'] ?? '')) ?></span>
            <span style="font-size:0.7rem;color:var(--adm-text-muted);"><?= esc(nd_format_ist_timestamp((string) ($log['timestamp'] ?? ''))) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>

<script>
document.querySelectorAll('[data-count-target]').forEach(function (el) {
  var target = parseInt(el.getAttribute('data-count-target') || '0', 10);
  if (target <= 0) return;
  var cur = 0;
  var step = Math.max(1, Math.ceil(target / 18));
  var timer = setInterval(function () {
    cur += step;
    if (cur >= target) { el.textContent = String(target); clearInterval(timer); }
    else { el.textContent = String(cur); }
  }, 28);
});
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
