<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$adminAuth = nd_require_admin();

$adminPageId = 'departments';
$adminTitle = 'Departments';
$adminBreadcrumbs = [['label' => 'Departments']];

$allSyllabi = nd_syllabus_records();
$allActivities = nd_activity_records();
$coursesAll = getDepartmentCourses(null);

$depts = [
    [
        'key' => 'BCA',
        'name' => 'Bachelor of Computer Applications (BCA)',
        'authority' => 'Maharaja Krishnakumarsinhji Bhavnagar University (MKBU)',
        'structure' => 'Semester-wise (6 Semesters • 3 Years)',
        'manage_url' => nd_admin_url('bca-syllabus.php'),
        'public_url' => page_url('bca.php'),
        'image' => asset('assets/images/departments/bca-department.webp'),
    ],
    [
        'key' => 'Nursing',
        'name' => 'Nursing Sciences Wing',
        'authority' => 'Gujarat Nursing Council (GNC) & MKBU',
        'structure' => 'Year-wise (ANM, GNM, B.Sc., P.B.B.Sc., M.Sc.)',
        'manage_url' => nd_admin_url('nursing-syllabus.php'),
        'public_url' => page_url('nursing.php'),
        'image' => asset('assets/images/departments/nursing-department.webp'),
    ],
];

include __DIR__ . '/includes/header.php';
?>

<section class="adm-saas-grid" aria-label="College Departments">
  <?php foreach ($depts as $d):
    $deptKey = $d['key'];
    $deptCourses = array_filter($coursesAll, static fn(array $c): bool => strcasecmp((string) ($c['department'] ?? ''), $deptKey) === 0);
    $deptSyl = array_filter($allSyllabi, static fn(array $r): bool => strcasecmp((string) ($r['department'] ?? ''), $deptKey) === 0);
    $deptPub = count(array_filter($deptSyl, static fn(array $r): bool => ($r['status'] ?? '') === 'published'));
    $deptActs = count(array_filter($allActivities, static fn(array $a): bool => strcasecmp((string) ($a['department'] ?? ''), $deptKey) === 0));
  ?>
    <article class="adm-card adm-saas-card glass-card">
      <div class="adm-media-tile__thumb" style="margin-bottom:0.4rem;">
        <img src="<?= esc($d['image']) ?>" alt="<?= esc($d['name']) ?>" loading="lazy">
      </div>
      <div class="adm-saas-card__head">
        <div>
          <span class="adm-badge adm-badge--gold"><?= esc($deptKey) ?> Wing</span>
          <h3 style="margin-top:0.4rem;"><?= esc($d['name']) ?></h3>
        </div>
      </div>
      <div class="adm-meta-list">
        <div><strong>Authority:</strong> <?= esc($d['authority']) ?></div>
        <div><strong>Structure:</strong> <?= esc($d['structure']) ?></div>
        <div><strong>Courses:</strong> <?= count($deptCourses) ?> registered programs</div>
        <div><strong>Syllabi:</strong> <?= count($deptSyl) ?> total (<?= $deptPub ?> published)</div>
        <div><strong>Activities:</strong> <?= $deptActs ?> departmental events</div>
      </div>
      <div style="display:flex;gap:0.55rem;flex-wrap:wrap;margin-top:auto;padding-top:0.5rem;">
        <a href="<?= esc($d['manage_url']) ?>" class="adm-btn adm-btn--gold adm-btn--sm">Manage Syllabus</a>
        <a href="<?= esc(nd_admin_url('activities.php')) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Activities</a>
        <a href="<?= esc($d['public_url']) ?>" target="_blank" rel="noopener noreferrer" class="adm-btn adm-btn--navy adm-btn--sm">View Public Page</a>
      </div>
    </article>
  <?php endforeach; ?>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
