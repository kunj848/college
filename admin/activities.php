<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$adminAuth = nd_require_admin();

$adminPageId = 'activities';
$adminTitle = 'Activity Management';
$adminBreadcrumbs = [['label' => 'Activity Management']];

$depts = nd_activity_departments();
$categories = nd_activity_categories();
$nursingCatalog = nd_nursing_course_catalog();
$allActivities = nd_activity_records(null, null, false);

$editId = trim((string) ($_GET['edit'] ?? ''));
$editAct = $editId !== '' ? nd_activity_find($editId) : null;
$selDept = (string) ($editAct['department'] ?? 'College-wide');

include __DIR__ . '/includes/header.php';
?>

<section class="adm-card">
  <div class="adm-card__head">
    <h2><?= $editAct ? 'Edit Activity &amp; Photos' : 'Add New College Activity' ?></h2>
    <?php if ($editAct): ?>
      <a href="<?= esc(nd_admin_url('activities.php')) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Cancel Edit</a>
    <?php endif; ?>
  </div>

  <form method="post" action="<?= esc(nd_admin_url('actions/activity-actions.php')) ?>" enctype="multipart/form-data" data-admin-lock>
    <?= nd_admin_csrf_field() ?>
    <input type="hidden" name="action" value="save_activity">
    <?php if ($editAct): ?>
      <input type="hidden" name="id" value="<?= esc($editAct['id']) ?>">
    <?php endif; ?>

    <div class="adm-form-grid">
      <div class="adm-field adm-field--full">
        <label for="act-title">Activity Title <span class="adm-req">*</span></label>
        <div class="adm-input-box">
          <input id="act-title" name="title" type="text" maxlength="160" value="<?= esc($editAct['title'] ?? '') ?>" placeholder="e.g. Annual Tech Symposium or Community Health Camp" required>
        </div>
      </div>

      <div class="adm-field">
        <label for="act-dept">Department <span class="adm-req">*</span></label>
        <div class="adm-input-box">
          <select id="act-dept" name="department" required>
            <?php foreach ($depts as $d): ?>
              <option value="<?= esc($d) ?>" <?= ($selDept === $d) ? 'selected' : '' ?>><?= esc($d) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="adm-field" id="act-nursing-wrap" <?= ($selDept !== 'Nursing') ? 'hidden' : '' ?>>
        <label for="act-nursing-course">Nursing Course (Optional)</label>
        <div class="adm-input-box">
          <select id="act-nursing-course" name="nursing_course">
            <option value="">All Nursing Courses</option>
            <?php foreach ($nursingCatalog as $slug => $meta): ?>
              <option value="<?= esc($slug) ?>" <?= (($editAct['nursing_course'] ?? '') === $slug) ? 'selected' : '' ?>><?= esc($meta['label']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="adm-field">
        <label for="act-cat">Activity Category <span class="adm-req">*</span></label>
        <div class="adm-input-box">
          <select id="act-cat" name="category" required>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= esc($cat) ?>" <?= (($editAct['category'] ?? '') === $cat) ? 'selected' : '' ?>><?= esc($cat) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="adm-field">
        <label for="act-date">Activity Date <span class="adm-req">*</span></label>
        <div class="adm-input-box">
          <input id="act-date" name="activity_date" type="date" value="<?= esc($editAct['activity_date'] ?? date('Y-m-d')) ?>" required>
        </div>
      </div>

      <?php
        $actCurrentSession = nd_current_academic_session();
        $actEditSession = $editAct ? (string) ($editAct['academic_year'] ?? $actCurrentSession) : $actCurrentSession;
        if (trim($actEditSession) === '') {
            $actEditSession = $actCurrentSession;
        }
        $actSessionOptions = nd_academic_sessions($editAct ? $actEditSession : null);
      ?>
      <div class="adm-field">
        <label for="act-year" class="nd-autofill-label">
          <span>Academic Year <span class="adm-req">*</span></span>
          <span class="adm-current-badge" id="act-year-current-badge"<?= ($actEditSession !== $actCurrentSession) ? ' hidden' : '' ?>>Current</span>
        </label>
        <div class="adm-input-box">
          <select id="act-year" name="academic_year" required data-current-session="<?= esc($actCurrentSession) ?>">
            <?php foreach ($actSessionOptions as $ak => $al): ?>
              <option value="<?= esc($ak) ?>" <?= ($actEditSession === $ak) ? 'selected' : '' ?>><?= esc($al) ?><?= ($ak === $actCurrentSession) ? ' (Current)' : '' ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="adm-field">
        <label for="act-status">Publication Status</label>
        <div class="adm-input-box">
          <select id="act-status" name="status">
            <option value="published" <?= (($editAct['status'] ?? 'published') === 'published') ? 'selected' : '' ?>>Published (Visible on Website)</option>
            <option value="draft" <?= (($editAct['status'] ?? '') === 'draft') ? 'selected' : '' ?>>Draft / Unpublished</option>
          </select>
        </div>
      </div>

      <div class="adm-field">
        <label for="act-location">Location / Venue (Optional)</label>
        <div class="adm-input-box">
          <input id="act-location" name="location" type="text" maxlength="120" value="<?= esc($editAct['location'] ?? '') ?>" placeholder="e.g. Main Auditorium, Sihor Campus">
        </div>
      </div>

      <div class="adm-field adm-field--full">
        <label for="act-short">Short Description <span class="adm-req">*</span></label>
        <div class="adm-input-box">
          <input id="act-short" name="short_description" type="text" maxlength="320" value="<?= esc($editAct['short_description'] ?? '') ?>" placeholder="Brief one-line highlight shown on activity cards..." required>
        </div>
      </div>

      <div class="adm-field adm-field--full">
        <label for="act-detail">Detailed Description (Optional)</label>
        <textarea id="act-detail" name="detailed_description" class="adm-textarea" maxlength="2400" placeholder="Full activity overview, resource persons, and student takeaways..."><?= esc($editAct['detailed_description'] ?? '') ?></textarea>
      </div>

      <div class="adm-field adm-field--full">
        <label for="act-images">
          <?= $editAct ? 'Add More Activity Photographs (JPG, PNG, WebP — Max 5 MB each)' : 'Upload Activity Photographs (Multiple Supported — First image is cover unless changed later)' ?>
          <?= $editAct ? '' : '<span class="adm-req">*</span>' ?>
        </label>
        <div class="adm-input-box adm-dropzone-area" ondragover="this.classList.add('is-dragover')" ondragleave="this.classList.remove('is-dragover')" ondrop="this.classList.remove('is-dragover')">
          <input
            id="act-images"
            name="activity_images[]"
            type="file"
            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
            multiple
            data-max-mb="5"
            data-multi-preview="act-upload-preview"
            <?= $editAct ? '' : 'required' ?>
          >
        </div>
        <div id="act-upload-preview" class="adm-preview-grid" aria-live="polite"></div>
      </div>
    </div>

    <div style="margin-top:1.15rem;display:flex;gap:0.75rem;flex-wrap:wrap;">
      <button type="submit" class="adm-btn adm-btn--gold">
        <span data-btn-label><?= $editAct ? 'Update Activity' : 'Save &amp; Upload Activity' ?></span>
      </button>
    </div>
  </form>

  <?php if ($editAct && !empty($editAct['images'])): ?>
    <hr style="border:0;border-top:1px solid var(--adm-border);margin:1.75rem 0 1.25rem;">
    <h3 style="margin:0 0 0.75rem;font-family:var(--adm-font-display);font-size:1.12rem;color:var(--adm-navy);">
      Manage Uploaded Photos (<?= count($editAct['images']) ?>) — Set Cover &amp; Ordering
    </h3>
    <div class="adm-preview-grid" style="grid-template-columns:repeat(auto-fill, minmax(200px, 1fr));">
      <?php foreach ($editAct['images'] as $imgIdx => $img):
        $stored = (string) ($img['stored_filename'] ?? '');
        $isCover = (($editAct['cover_image'] ?? '') === $stored);
        $imgUrl = nd_activity_media_url((string) $editAct['id'], $stored);
      ?>
        <div class="adm-img-tile" style="<?= $isCover ? 'border-color:var(--adm-gold-dark);box-shadow:0 0 0 2px rgba(216,181,106,0.35);' : '' ?>">
          <a href="#" data-preview-img="<?= esc($imgUrl) ?>" data-preview-title="<?= esc($editAct['title'] ?? 'Photo') ?>">
            <img src="<?= esc($imgUrl) ?>" alt="<?= esc($img['original_filename'] ?? 'Activity photo') ?>">
          </a>
          <div class="adm-img-tile__bar" style="padding:0.55rem;gap:0.4rem;">
            <?php if ($isCover): ?>
              <span class="adm-badge adm-badge--gold">Cover Photo</span>
            <?php else: ?>
              <form method="post" action="<?= esc(nd_admin_url('actions/activity-actions.php')) ?>" style="display:inline;">
                <?= nd_admin_csrf_field() ?>
                <input type="hidden" name="action" value="set_cover">
                <input type="hidden" name="id" value="<?= esc($editAct['id']) ?>">
                <input type="hidden" name="stored_filename" value="<?= esc($stored) ?>">
                <button type="submit" class="adm-btn adm-btn--ghost adm-btn--xs">Set Cover</button>
              </form>
            <?php endif; ?>

            <div style="display:flex;gap:0.25rem;">
              <form method="post" action="<?= esc(nd_admin_url('actions/activity-actions.php')) ?>" style="display:inline;">
                <?= nd_admin_csrf_field() ?>
                <input type="hidden" name="action" value="move_image">
                <input type="hidden" name="id" value="<?= esc($editAct['id']) ?>">
                <input type="hidden" name="stored_filename" value="<?= esc($stored) ?>">
                <input type="hidden" name="direction" value="up">
                <button type="submit" class="adm-btn adm-btn--ghost adm-btn--xs" title="Move earlier" <?= ($imgIdx === 0) ? 'disabled' : '' ?>>&larr;</button>
              </form>
              <form method="post" action="<?= esc(nd_admin_url('actions/activity-actions.php')) ?>" style="display:inline;">
                <?= nd_admin_csrf_field() ?>
                <input type="hidden" name="action" value="move_image">
                <input type="hidden" name="id" value="<?= esc($editAct['id']) ?>">
                <input type="hidden" name="stored_filename" value="<?= esc($stored) ?>">
                <input type="hidden" name="direction" value="down">
                <button type="submit" class="adm-btn adm-btn--ghost adm-btn--xs" title="Move later" <?= ($imgIdx === count($editAct['images']) - 1) ? 'disabled' : '' ?>>&rarr;</button>
              </form>
              <?php if (count($editAct['images']) > 1): ?>
                <form id="del-img-<?= esc($imgIdx) ?>" method="post" action="<?= esc(nd_admin_url('actions/activity-actions.php')) ?>" style="display:inline;">
                  <?= nd_admin_csrf_field() ?>
                  <input type="hidden" name="action" value="remove_image">
                  <input type="hidden" name="id" value="<?= esc($editAct['id']) ?>">
                  <input type="hidden" name="stored_filename" value="<?= esc($stored) ?>">
                  <button type="button" class="adm-btn adm-btn--danger adm-btn--xs" data-confirm-submit="del-img-<?= esc($imgIdx) ?>" data-confirm-text="Remove this activity photograph permanently?">&times;</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<section class="adm-card">
  <div class="adm-card__head">
    <h2>College Activities Repository (<?= count($allActivities) ?>)</h2>
  </div>

  <div class="adm-toolbar" data-filter-table="#activities-table">
    <div class="adm-input-box">
      <input type="search" placeholder="Search activity title, description..." data-filter-key="q" aria-label="Search activities">
    </div>
    <div class="adm-input-box" style="max-width:170px;">
      <select data-filter-key="dept" aria-label="Filter by department">
        <option value="all">All Departments</option>
        <?php foreach ($depts as $d): ?>
          <option value="<?= esc(strtolower($d)) ?>"><?= esc($d) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="adm-input-box" style="max-width:190px;">
      <select data-filter-key="category" aria-label="Filter by category">
        <option value="all">All Categories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= esc(strtolower($cat)) ?>"><?= esc($cat) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="adm-input-box" style="max-width:170px;">
      <select data-filter-key="year" aria-label="Filter by academic year">
        <option value="all">All Academic Years</option>
        <?php foreach (nd_all_filter_academic_years() as $ay): ?>
          <option value="<?= esc(strtolower($ay)) ?>"><?= esc($ay) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="adm-input-box" style="max-width:155px;">
      <select data-filter-key="status" aria-label="Filter by status">
        <option value="all">All Status</option>
        <option value="published">Published</option>
        <option value="draft">Draft</option>
      </select>
    </div>
  </div>

  <?php if (empty($allActivities)): ?>
    <div class="adm-empty">No college activities recorded yet. Add your first event or gallery above.</div>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table" id="activities-table" data-paginate="10" data-sortable>
        <thead>
          <tr>
            <th>Cover</th>
            <th>Activity Details</th>
            <th>Department &amp; Category</th>
            <th>Date / Year</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($allActivities as $act):
            $cover = nd_activity_cover_image($act);
            $coverUrl = $cover ? nd_activity_media_url((string) $act['id'], (string) $cover['stored_filename']) : '';
          ?>
            <tr
              data-row
              data-dept="<?= esc(strtolower((string) ($act['department'] ?? ''))) ?>"
              data-category="<?= esc(strtolower((string) ($act['category'] ?? ''))) ?>"
              data-year="<?= esc(strtolower((string) ($act['academic_year'] ?? ''))) ?>"
              data-status="<?= esc((string) ($act['status'] ?? 'draft')) ?>"
              data-search="<?= esc(strtolower(($act['title'] ?? '') . ' ' . ($act['short_description'] ?? '') . ' ' . ($act['academic_year'] ?? ''))) ?>"
            >
              <td style="width:94px;">
                <?php if ($coverUrl !== ''): ?>
                  <a href="#" data-preview-img="<?= esc($coverUrl) ?>" data-preview-title="<?= esc($act['title'] ?? '') ?>">
                    <img src="<?= esc($coverUrl) ?>" alt="" style="width:82px;height:58px;object-fit:cover;border-radius:8px;border:1px solid var(--adm-border);">
                  </a>
                <?php endif; ?>
              </td>
              <td>
                <strong><?= esc($act['title'] ?? '') ?></strong><br>
                <small style="color:var(--adm-muted);"><?= esc($act['short_description'] ?? '') ?></small><br>
                <small style="color:var(--adm-royal);font-weight:600;"><?= count($act['images'] ?? []) ?> photo(s)</small>
              </td>
              <td>
                <span class="adm-badge adm-badge--gold"><?= esc($act['department'] ?? '') ?></span><br>
                <small><?= esc($act['category'] ?? '') ?></small>
                <?php if (!empty($act['nursing_course'])): ?>
                  <br><small style="color:var(--adm-muted);"><?= esc($nursingCatalog[$act['nursing_course']]['label'] ?? $act['nursing_course']) ?></small>
                <?php endif; ?>
              </td>
              <td>
                <?= esc($act['activity_date'] ?? '') ?><br>
                <small style="color:var(--adm-muted);"><?= esc($act['academic_year'] ?? '') ?></small>
              </td>
              <td>
                <span class="adm-badge <?= ($act['status'] ?? '') === 'published' ? 'adm-badge--published' : 'adm-badge--draft' ?>">
                  <?= esc(ucfirst((string) ($act['status'] ?? 'draft'))) ?>
                </span>
              </td>
              <td>
                <div class="adm-actions">
                  <a href="<?= esc(nd_admin_url('activities.php?edit=' . rawurlencode((string) $act['id']))) ?>" class="adm-btn adm-btn--navy adm-btn--xs">Edit / Photos</a>
                  <form method="post" action="<?= esc(nd_admin_url('actions/activity-actions.php')) ?>" style="display:inline;">
                    <?= nd_admin_csrf_field() ?>
                    <input type="hidden" name="action" value="toggle_publish">
                    <input type="hidden" name="id" value="<?= esc($act['id']) ?>">
                    <button type="submit" class="adm-btn adm-btn--xs <?= ($act['status'] ?? '') === 'published' ? 'adm-btn--ghost' : 'adm-btn--success' ?>">
                      <?= ($act['status'] ?? '') === 'published' ? 'Unpublish' : 'Publish' ?>
                    </button>
                  </form>
                  <form id="del-act-<?= esc($act['id']) ?>" method="post" action="<?= esc(nd_admin_url('actions/activity-actions.php')) ?>" style="display:inline;">
                    <?= nd_admin_csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= esc($act['id']) ?>">
                    <button type="button" class="adm-btn adm-btn--danger adm-btn--xs" data-confirm-submit="del-act-<?= esc($act['id']) ?>" data-confirm-text="Delete activity '<?= esc($act['title'] ?? '') ?>' and all its uploaded photos permanently?">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p id="activities-table-empty" class="adm-empty" hidden>No matching activities found.</p>
  <?php endif; ?>
</section>

<script>
(function () {
  const deptSel = document.getElementById('act-dept');
  const wrap = document.getElementById('act-nursing-wrap');
  const courseSel = document.getElementById('act-nursing-course');
  if (!deptSel || !wrap) return;
  function syncDept() {
    const isNurs = deptSel.value === 'Nursing';
    wrap.hidden = !isNurs;
    if (courseSel) courseSel.disabled = !isNurs;
  }
  deptSel.addEventListener('change', syncDept);
  syncDept();
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
