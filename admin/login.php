<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (nd_admin_is_authenticated()) {
    header('Location: ' . nd_admin_url(nd_admin_dashboard_route(nd_admin_current_role())));
    exit;
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');

$errorMsg = '';
$successMsg = '';
$infoMsg = '';
$selectedLoginRole = strtolower(trim((string) ($_GET['role'] ?? '')));
if (!in_array($selectedLoginRole, ['bca', 'nursing'], true)) {
    $selectedLoginRole = '';
}
$selectedAccountUsername = '';
if ($selectedLoginRole !== '') {
    $wantedRole = $selectedLoginRole === 'bca' ? 'BCA Administrator' : 'Nursing Administrator';
    $wantedDepartment = $selectedLoginRole === 'bca' ? 'bca' : 'nursing';
    $roleAccounts = [];
    foreach (nd_admin_users_all() as $account) {
        if (!empty($account['active'])
            && nd_normalize_role((string) ($account['role'] ?? '')) === $wantedRole
            && strtolower(trim((string) ($account['department'] ?? ''))) === $wantedDepartment) {
            $roleAccounts[] = (string) ($account['username'] ?? '');
        }
    }
    if (count($roleAccounts) === 1) {
        $selectedAccountUsername = $selectedLoginRole === 'bca' ? 'BCA' : 'Nursing';
    }
}
if ((!empty($_GET['reason']) && $_GET['reason'] === 'timeout') || !empty($_GET['expired'])) {
    $infoMsg = 'Your session expired. Please sign in again.';
} elseif (!empty($_GET['logged_out'])) {
    $infoMsg = 'You have been securely logged out.';
} elseif (!empty($_GET['auth'])) {
    $infoMsg = 'Please sign in with your administrative passphrase.';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $csrf = (string) ($_POST['csrf_token'] ?? '');
    $role = strtolower(trim((string) ($_POST['admin_role'] ?? '')));
    $selectedLoginRole = in_array($role, ['bca', 'nursing'], true) ? $role : '';
    $username = trim((string) ($_POST['username'] ?? ''));
    $selectedAccountUsername = $username;
    $passphrase = (string) ($_POST['passphrase'] ?? '');
    if (!nd_admin_verify_csrf($csrf)) {
        $errorMsg = 'Security validation failed. Please refresh and try again.';
    } else {
        $attempt = nd_admin_attempt_passphrase($passphrase, $role, $username);
        if (!empty($attempt['ok'])) {
            nd_admin_flash_set('success', 'Signed in to Nakum Admin Pro.');
            $redirectRole = (string) ($attempt['role'] ?? '');
            $redirect = nd_admin_dashboard_route($redirectRole);
            header('Location: ' . nd_admin_url($redirect));
            exit;
        }
        $errorMsg = (string) ($attempt['error'] ?? 'Unable to sign in. Please check your passphrase.');
    }
}

$isSecureTransport = nd_is_https();
$helpModalId = 'adm-passphrase-help';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#101D35">
  <title>Sign In | Nakum Admin Pro</title>
  <link rel="icon" type="image/png" href="<?= esc(asset('assets/images/logo/favicon.png')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= esc(nd_admin_url('assets/css/admin.css?v=' . @filemtime(__DIR__ . '/assets/css/admin.css'))) ?>">
  <link rel="stylesheet" href="<?= esc(nd_admin_url('assets/css/admin-passphrase.css?v=' . @filemtime(__DIR__ . '/assets/css/admin-passphrase.css'))) ?>">
</head>
<body class="adm-login-body adm-passphrase-body">
  <div class="adm-ambient-bg" aria-hidden="true" style="--adm-campus-bg: url('<?= esc(asset('assets/images/campus/nd-nakum-entrance-gate.webp')) ?>');">
    <div class="adm-campus-photo"></div>
    <div class="adm-twilight-scrim"></div>
    <div class="adm-bg-grid"></div>
    <span class="adm-ambient-orb adm-ambient-orb--gold"></span>
    <span class="adm-ambient-orb adm-ambient-orb--blue"></span>
  </div>

  <main class="adm-login-shell adm-passphrase-shell">
    <section class="adm-glass-login adm-passphrase-card" aria-labelledby="login-heading">
      <div class="adm-login-status-row">
        <span class="adm-login-pill">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
          Admin access
        </span>
        <span class="adm-login-pill adm-login-pill--muted">
          <?= $isSecureTransport ? 'Production' : 'Local environment' ?>
        </span>
      </div>

      <div class="adm-login-brand">
        <picture class="adm-login-crest">
          <source srcset="<?= esc(asset('assets/images/logo/nd-nakum-logo.webp')) ?>" type="image/webp">
          <img src="<?= esc(asset('assets/images/logo/nd-nakum-logo.png')) ?>" alt="N.D. Nakum College Official Logo" width="54" height="54">
        </picture>
        <div>
          <span class="adm-login-kicker">NAKUM ADMIN PRO</span>
          <h1 id="login-heading">N. D. Nakum College</h1>
          <p class="adm-login-sub">Nursing &amp; B.C.A. Administration Suite</p>
        </div>
      </div>

      <div class="adm-passphrase-divider"></div>

      <?php if ($errorMsg !== ''): ?>
        <div class="adm-alert adm-alert--error adm-login-alert adm-passphrase-alert" role="alert"><?= esc($errorMsg) ?></div>
      <?php elseif ($successMsg !== ''): ?>
        <div class="adm-alert adm-alert--success adm-login-alert adm-passphrase-alert" role="status"><?= esc($successMsg) ?></div>
      <?php elseif ($infoMsg !== ''): ?>
        <div class="adm-alert adm-alert--info adm-login-alert adm-passphrase-alert" role="status"><?= esc($infoMsg) ?></div>
      <?php endif; ?>

      <div class="adm-passphrase-key" aria-hidden="true">
        <span class="adm-passphrase-ring adm-passphrase-ring--outer"></span>
        <span class="adm-passphrase-ring adm-passphrase-ring--inner"></span>
        <svg viewBox="0 0 96 96" role="presentation">
          <circle cx="38" cy="38" r="15"></circle>
          <circle cx="38" cy="38" r="6"></circle>
          <path d="M50 50l31 31M69 69l8-8M77 77l8-8"></path>
        </svg>
      </div>

      <div class="adm-passphrase-heading">
        <h2>Sign in to your dashboard</h2>
        <p><?= $selectedLoginRole === '' ? 'Select your department to continue.' : 'Enter your ' . ($selectedLoginRole === 'bca' ? 'BCA' : 'Nursing') . ' account passphrase.' ?></p>
      </div>

      <form method="post" action="<?= esc(nd_admin_url('login.php')) ?>" class="adm-login-form adm-passphrase-form" autocomplete="on" novalidate data-passphrase-form>
        <?= nd_admin_csrf_field() ?>
        <fieldset class="adm-role-fieldset">
          <legend>Select Admin Role</legend>
          <div class="adm-role-grid">
            <label class="adm-role-card<?= $selectedLoginRole === 'bca' ? ' is-selected' : '' ?>">
              <input type="radio" name="admin_role" value="bca" autocomplete="off"<?= $selectedLoginRole === 'bca' ? ' checked' : '' ?>>
              <span class="adm-role-card__check" aria-hidden="true">✓</span>
              <span class="adm-role-card__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4M7 8l2 2-2 2M11 12h5"/></svg>
              </span>
              <strong>BCA</strong>
              <span>Computer Applications</span>
            </label>
            <label class="adm-role-card<?= $selectedLoginRole === 'nursing' ? ' is-selected' : '' ?>">
              <input type="radio" name="admin_role" value="nursing" autocomplete="off"<?= $selectedLoginRole === 'nursing' ? ' checked' : '' ?>>
              <span class="adm-role-card__check" aria-hidden="true">✓</span>
              <span class="adm-role-card__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-4.35-7-10a4 4 0 017-2.65A4 4 0 0119 11c0 5.65-7 10-7 10z"/><path d="M10 12h4M12 10v4"/></svg>
              </span>
              <strong>Nursing</strong>
              <span>Nursing Department</span>
            </label>
          </div>
        </fieldset>
        <div class="adm-field adm-account-field">
          <label for="username">Admin account</label>
          <input
            id="username"
            class="adm-account-input"
            name="username"
            type="text"
            value="<?= esc($selectedAccountUsername) ?>"
            data-account-username
            autocomplete="username"
            autocapitalize="none"
            spellcheck="false"
            required
          >
        </div>
        <div class="adm-field">
          <label for="passphrase" data-passphrase-label><?= $selectedLoginRole === 'bca' ? 'BCA Admin Passphrase' : ($selectedLoginRole === 'nursing' ? 'Nursing Admin Passphrase' : 'Admin Passphrase') ?></label>
          <div class="adm-input-box adm-passphrase-input">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
            <input
              id="passphrase"
              name="passphrase"
              type="password"
              autocomplete="current-password"
              maxlength="<?= ND_PASSPHRASE_MAX_LENGTH ?>"
              placeholder="<?= $selectedLoginRole === 'bca' ? 'Enter your BCA passphrase' : ($selectedLoginRole === 'nursing' ? 'Enter your Nursing passphrase' : 'Enter your passphrase') ?>"
              required
              autofocus
            >
            <button type="button" class="adm-eye-btn" data-toggle-password="passphrase" aria-label="Show passphrase">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
        </div>

        <button type="submit" class="adm-btn adm-btn--gold adm-btn--full adm-login-submit adm-passphrase-submit"<?= $selectedLoginRole === '' ? ' hidden' : '' ?>>
          <span class="adm-passphrase-submit-label"><?= $selectedLoginRole === 'bca' ? 'Save &amp; Login' : ($selectedLoginRole === 'nursing' ? 'Save &amp; Login' : 'Save &amp; Login') ?></span>
          <span class="adm-passphrase-spinner" aria-hidden="true"></span>
          <svg class="adm-passphrase-arrow" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
        </button>
      </form>

      <div class="adm-passphrase-session">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        Signs out after 15 minutes of inactivity.
      </div>

      <div class="adm-login-foot adm-passphrase-foot">
        <a href="<?= esc(page_url('index.php')) ?>">&larr; Public college website</a>
        <button type="button" class="adm-text-link-btn" data-open-modal="<?= esc($helpModalId) ?>">Need help?</button>
      </div>
    </section>
  </main>

  <div class="adm-modal adm-passphrase-modal" id="<?= esc($helpModalId) ?>" role="dialog" aria-modal="true" aria-labelledby="passphrase-help-title" hidden>
    <div class="adm-modal__backdrop" data-close-modal="<?= esc($helpModalId) ?>"></div>
    <div class="adm-modal__panel" role="document">
      <button type="button" class="adm-modal__close" data-close-modal="<?= esc($helpModalId) ?>" aria-label="Close help">&times;</button>
      <h2 id="passphrase-help-title">Passphrase help</h2>
      <p>For a passphrase replacement or account access issue, contact the authorized system developer. Account identity and permissions are verified securely on the server.</p>
    </div>
  </div>

  <script src="<?= esc(nd_admin_url('assets/js/admin-passphrase.js?v=' . @filemtime(__DIR__ . '/assets/js/admin-passphrase.js'))) ?>" defer></script>
</body>
</html>
