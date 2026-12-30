<?php
declare(strict_types=1);

$facultySidebarStats = function_exists('nd_faculty_stats') ? nd_faculty_stats() : ['total' => 0, 'draft' => 0, 'trashed' => 0];
$facultyPageIds = ['faculty-index', 'faculty-create', 'faculty-edit', 'faculty-list', 'faculty-bca', 'faculty-nursing', 'faculty-drafts', 'faculty-inactive', 'faculty-trash', 'faculty-view', 'faculty-preview'];
$isFacultyMenuActive = in_array($adminPageId, $facultyPageIds, true);

$admNavItems = [
    ['id' => 'dashboard', 'label' => 'Dashboard', 'href' => nd_admin_url('dashboard.php'), 'icon' => 'grid', 'show' => true],
    ['id' => 'bca-syllabus', 'label' => 'BCA', 'href' => nd_admin_url('bca-syllabus.php'), 'icon' => 'code', 'show' => nd_admin_can('view_department', 'BCA')],
    ['id' => 'nursing-syllabus', 'label' => 'Nursing', 'href' => nd_admin_url('nursing-syllabus.php'), 'icon' => 'heart', 'show' => nd_admin_can('view_department', 'Nursing')],
    ['id' => 'principal-desk', 'label' => "Principal's Desk", 'href' => nd_admin_url('principal-desk.php'), 'icon' => 'principal', 'show' => true],
    ['id' => 'activities', 'label' => 'Activities', 'href' => nd_admin_url('activities.php'), 'icon' => 'image', 'show' => true],
    ['id' => 'reports', 'label' => 'Report', 'href' => nd_admin_url('reports.php'), 'icon' => 'chart', 'show' => nd_admin_can('view_reports')],
    ['id' => 'users', 'label' => 'User', 'href' => nd_admin_url('users.php'), 'icon' => 'users', 'show' => nd_admin_can('manage_users')],
    ['id' => 'settings', 'label' => 'Settings', 'href' => nd_admin_url('settings.php'), 'icon' => 'shield', 'show' => nd_admin_can('manage_settings')],
];

if (!function_exists('nd_admin_svg_icon')) {
    function nd_admin_svg_icon(string $name): string
    {
        switch ($name) {
            case 'grid':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>';
            case 'building':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01M16 6h.01M12 6h.01M12 10h.01M12 14h.01M16 10h.01M16 14h.01M8 10h.01M8 14h.01"/></svg>';
            case 'layers':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>';
            case 'book':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>';
            case 'folder':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>';
            case 'code':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>';
            case 'heart':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>';
            case 'principal':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 20a8 8 0 0 1 16 0"/><path d="m16 11 1.5 1.5L21 9"/></svg>';
            case 'calendar':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>';
            case 'image':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>';
            case 'file':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>';
            case 'chart':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>';
            case 'users':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
            case 'lock':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>';
            case 'shield':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>';
            case 'bell':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>';
            case 'search':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>';
            case 'plus':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>';
            case 'download':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>';
            case 'maximize':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/></svg>';
            case 'sun':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>';
            case 'moon':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>';
            case 'external':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>';
            case 'printer':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>';
            case 'cap':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5"/><path d="M22 10v6"/></svg>';
            default:
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>';
        }
    }
}
?>
<div class="adm-sidebar-backdrop" id="adm-sidebar-backdrop" aria-hidden="true"></div>
<aside class="adm-sidebar" id="adm-sidebar" aria-label="Admin Navigation">
  <div class="adm-sidebar__brand">
    <a href="<?= esc(nd_admin_url('dashboard.php')) ?>" class="adm-sidebar__brand-link" title="N. D. Nakum Admin">
      <picture class="adm-sidebar__logo">
        <source srcset="<?= esc(asset('assets/images/logo/nd-nakum-logo.webp')) ?>" type="image/webp">
        <img src="<?= esc(asset('assets/images/logo/nd-nakum-logo.png')) ?>" alt="N.D. Nakum College Logo" width="40" height="40">
      </picture>
      <div class="adm-sidebar__brand-text">
        <strong>N. D. Nakum</strong>
        <span>Admin Panel</span>
      </div>
    </a>
    <button type="button" class="adm-sidebar__close" id="adm-sidebar-close" aria-label="Close sidebar">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
    </button>
  </div>

  <nav class="adm-sidebar__nav">
    <?php foreach ($admNavItems as $item): ?>
      <?php if (empty($item['show'])) { continue; } ?>
      <?php
        $isNavActive = ($adminPageId === $item['id'])
          || ($item['id'] === 'bca-syllabus' && in_array($adminPageId, ['bca-syllabus', 'bca-repository', 'sync-dashboard'], true));
      ?>
      <a href="<?= esc($item['href']) ?>"
         class="adm-nav-item <?= $isNavActive ? 'is-active' : '' ?>"
         data-tooltip="<?= esc($item['label']) ?>"
         aria-current="<?= $isNavActive ? 'page' : 'false' ?>">
        <span class="adm-nav-item__icon" aria-hidden="true"><?= nd_admin_svg_icon($item['icon']) ?></span>
        <span class="adm-nav-item__label"><?= esc($item['label']) ?></span>
      </a>
    <?php endforeach; ?>

    <!-- Expandable Faculty Submenu (Only Add Faculty & View Faculty) -->
    <div class="adm-nav-group <?= $isFacultyMenuActive ? 'is-open' : '' ?>" id="adm-faculty-nav-group">
      <button type="button"
              class="adm-nav-item adm-nav-group__toggle <?= $isFacultyMenuActive ? 'is-active' : '' ?>"
              id="adm-faculty-menu-btn"
              aria-expanded="<?= $isFacultyMenuActive ? 'true' : 'false' ?>"
              aria-controls="adm-faculty-submenu"
              data-tooltip="Faculty">
        <span class="adm-nav-item__icon" aria-hidden="true"><?= nd_admin_svg_icon('cap') ?></span>
        <span class="adm-nav-item__label">Faculty</span>
        <span class="adm-nav-badge" aria-label="<?= (int) $facultySidebarStats['total'] ?> faculty"><?= (int) $facultySidebarStats['total'] ?></span>
        <svg class="adm-nav-chevron" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
      </button>
      <div class="adm-nav-submenu" id="adm-faculty-submenu" <?= $isFacultyMenuActive ? '' : 'hidden' ?>>
        <div class="adm-nav-submenu__inner">
          <?php if (nd_admin_can('manage_faculty')): ?>
            <a href="<?= esc(nd_admin_url('faculty/create.php')) ?>" class="adm-sub-item <?= $adminPageId === 'faculty-create' ? 'is-active' : '' ?>">Add Faculty</a>
          <?php endif; ?>
          <a href="<?= esc(nd_admin_url('faculty/list.php')) ?>" class="adm-sub-item <?= in_array($adminPageId, ['faculty-list', 'faculty-bca', 'faculty-nursing', 'faculty-drafts', 'faculty-inactive', 'faculty-trash', 'faculty-view', 'faculty-preview', 'faculty-edit', 'faculty-index'], true) ? 'is-active' : '' ?>">View Faculty</a>
        </div>
      </div>
    </div>
  </nav>
  <script>
    (function () {
      var btn = document.getElementById('adm-faculty-menu-btn');
      var grp = document.getElementById('adm-faculty-nav-group');
      var sub = document.getElementById('adm-faculty-submenu');
      if (!btn || !grp || !sub) return;
      btn.addEventListener('click', function () {
        var open = grp.classList.toggle('is-open');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) { sub.removeAttribute('hidden'); } else { sub.setAttribute('hidden', ''); }
      });
    })();
  </script>

  <div class="adm-sidebar__footer">
    <button type="button" class="adm-nav-item adm-nav-item--logout" data-open-logout-modal data-tooltip="Sign out">
      <span class="adm-nav-item__icon" aria-hidden="true"><?= nd_admin_svg_icon('logout') ?></span>
      <span class="adm-nav-item__label">Sign out</span>
    </button>
    <noscript>
      <form method="post" action="<?= esc(nd_admin_url('logout.php')) ?>">
        <?= nd_admin_csrf_field() ?>
        <button type="submit" class="adm-nav-item adm-nav-item--logout">
          <span class="adm-nav-item__icon" aria-hidden="true"><?= nd_admin_svg_icon('logout') ?></span>
          <span class="adm-nav-item__label">Sign out</span>
        </button>
      </form>
    </noscript>
  </div>
</aside>
