<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (nd_admin_is_authenticated()) {
    header('Location: ' . nd_admin_url('dashboard.php'));
    exit;
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');

$errorMsg = '';
$infoMsg = '';
$enteredUsername = '';
$rememberChecked = false;
$isSecureTransport = nd_is_https();
$isDesktopClient = stripos((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 'NakumCampusAdmin') !== false;

if (!empty($_GET['expired'])) {
    $infoMsg = 'Your administrative session timed out due to inactivity. Please sign in again.';
} elseif (!empty($_GET['logged_out'])) {
    $infoMsg = 'You have been securely logged out.';
} elseif (!empty($_GET['auth'])) {
    $infoMsg = 'Please sign in with administrative credentials to access Nakum Admin Pro.';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $csrf = (string) ($_POST['csrf_token'] ?? '');
    // Trim accidental outer whitespace on username ONLY; never alter password characters.
    $enteredUsername = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $rememberChecked = !empty($_POST['remember_me']);

    if (!nd_admin_verify_csrf($csrf)) {
        $errorMsg = 'Security token validation failed. Please refresh the page and try again.';
    } else {
        $attempt = nd_admin_attempt_login($enteredUsername, $password, $rememberChecked);
        if ($attempt['ok']) {
            if (!empty($attempt['must_change_password'])) {
                nd_admin_flash_set('warning', 'Welcome back. Please update your password in Settings before production deployment.');
            } else {
                nd_admin_flash_set('success', 'Signed in to Nakum Admin Pro.');
            }
            header('Location: ' . nd_admin_url('dashboard.php'));
            exit;
        }
        $errorMsg = (string) ($attempt['error'] ?? 'Unable to verify credentials.');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#101D35">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="Nakum Admin">
  <title>Sign In | Nakum Admin Pro</title>
  <link rel="icon" type="image/png" href="<?= esc(asset('assets/images/logo/favicon.png')) ?>">
  <link rel="apple-touch-icon" href="<?= esc(nd_admin_url('assets/icons/apple-touch-icon.png')) ?>">
  <link rel="manifest" href="<?= esc(nd_admin_url('manifest.webmanifest')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= esc(nd_admin_url('assets/css/admin.css?v=' . @filemtime(__DIR__ . '/assets/css/admin.css'))) ?>">
</head>
<body class="adm-login-body">
  <div class="adm-ambient-bg" aria-hidden="true" style="--adm-campus-bg: url('<?= esc(asset('assets/images/campus/nd-nakum-entrance-gate.webp')) ?>');">
    <div class="adm-campus-photo"></div>
    <div class="adm-twilight-scrim"></div>
    <div class="adm-bg-grid"></div>
    <span class="adm-ambient-orb adm-ambient-orb--gold"></span>
    <span class="adm-ambient-orb adm-ambient-orb--blue"></span>
  </div>

  <main class="adm-login-shell">
    <section class="adm-glass-login adm-glass-login--compact" aria-labelledby="login-heading">
      <div class="adm-login-status-row">
        <span class="adm-login-pill" id="login-conn-pill">
          <span class="adm-status-dot adm-status-dot--ok" aria-hidden="true"></span>
          <span id="login-conn-text">Online</span>
        </span>
        <span class="adm-login-pill adm-login-pill--muted">
          <?= $isSecureTransport ? 'HTTPS Protected' : 'Local / Private Session' ?>
        </span>
      </div>

      <div class="adm-login-brand">
        <picture class="adm-login-crest">
          <source srcset="<?= esc(asset('assets/images/logo/nd-nakum-logo.webp')) ?>" type="image/webp">
          <img src="<?= esc(asset('assets/images/logo/nd-nakum-logo.png')) ?>" alt="N.D. Nakum College Official Logo" width="48" height="48">
        </picture>
        <div>
          <span class="adm-login-kicker">Nakum Admin Pro</span>
          <h1 id="login-heading">N. D. Nakum College</h1>
          <p class="adm-login-sub">Nursing &amp; B.C.A. Administration Suite</p>
        </div>
      </div>

      <?php if ($errorMsg !== ''): ?>
        <div class="adm-alert adm-alert--error adm-login-alert" role="alert"><?= esc($errorMsg) ?></div>
      <?php elseif ($infoMsg !== ''): ?>
        <div class="adm-alert adm-alert--info adm-login-alert" role="status"><?= esc($infoMsg) ?></div>
      <?php endif; ?>

      <form method="post" action="<?= esc(nd_admin_url('login.php')) ?>" class="adm-login-form" autocomplete="<?= $isDesktopClient ? 'off' : 'on' ?>" novalidate data-admin-lock-form>
        <?= nd_admin_csrf_field() ?>

        <div class="adm-field">
          <label for="username">Username</label>
          <div class="adm-input-box">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <input
              id="username"
              name="username"
              type="text"
              autocomplete="<?= $isDesktopClient ? 'off' : 'username' ?>"
              autocapitalize="none"
              spellcheck="false"
              <?= $isDesktopClient ? 'data-lpignore="true"' : '' ?>
              value="<?= esc($enteredUsername) ?>"
              placeholder="Enter administrative username"
              required
              autofocus
            >
          </div>
        </div>

        <div class="adm-field">
          <div class="adm-field-label-row">
            <label for="password">Password</label>
            <span class="adm-caps-warning" id="login-caps-warning" hidden role="status">Caps Lock is ON</span>
          </div>
          <div class="adm-input-box">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <input
              id="password"
              name="password"
              type="password"
              autocomplete="<?= $isDesktopClient ? 'new-password' : 'current-password' ?>"
              <?= $isDesktopClient ? 'data-lpignore="true"' : '' ?>
              value=""
              placeholder="Enter password"
              required
            >
            <button type="button" class="adm-eye-btn" data-toggle-password="password" aria-label="Show password">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
        </div>

        <div class="adm-login-options">
          <label class="adm-remember-check">
            <input type="checkbox" name="remember_me" value="1" <?= $rememberChecked ? 'checked' : '' ?>>
            <span>Remember this device (30 days)</span>
          </label>
          <button type="button" class="adm-text-link-btn" id="adm-open-recovery">Forgot password?</button>
        </div>

        <button type="submit" class="adm-btn adm-btn--gold adm-btn--full adm-login-submit">
          <span>Sign In to Dashboard</span>
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
        </button>
      </form>

      <div class="adm-login-foot">
        <a href="<?= esc(page_url('index.php')) ?>">&larr; Public College Website</a>
        <span>Case-sensitive &bull; Browser password manager supported</span>
      </div>
    </section>
  </main>

  <div class="adm-modal" id="adm-recovery-modal" hidden role="dialog" aria-modal="true" aria-labelledby="adm-recovery-title">
    <div class="adm-modal__backdrop" data-close-recovery></div>
    <div class="adm-modal__dialog adm-modal__dialog--sm glass-card">
      <div class="adm-modal__head">
        <h2 id="adm-recovery-title">Account Recovery</h2>
        <button type="button" class="adm-modal__close" data-close-recovery aria-label="Close modal">&times;</button>
      </div>
      <div class="adm-modal__body">
        <p class="adm-modal__desc">
          For institutional security, passwords cannot be reset through a public web page.
          Contact your <strong>Super Administrator</strong> to reset your account inside <em>Users &amp; Roles</em>.
        </p>
        <p class="adm-modal__desc adm-modal__desc--subtle">
          If you are locked out as the sole server owner, run the CLI recovery utility on the host server
          (see <code>docs/ADMIN_SYSTEM_GUIDE.md</code>) to inspect account status, clear rate-limit locks, or assign a new password.
        </p>
        <div class="adm-modal__foot">
          <button type="button" class="adm-btn adm-btn--gold adm-btn--sm" data-close-recovery>Understood</button>
        </div>
      </div>
    </div>
  </div>

  <script>
    (function () {
      document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var inp = document.getElementById(btn.getAttribute('data-toggle-password'));
          if (!inp) return;
          var isPass = inp.type === 'password';
          inp.type = isPass ? 'text' : 'password';
          btn.setAttribute('aria-label', isPass ? 'Hide password' : 'Show password');
        });
      });

      var passInput = document.getElementById('password');
      var capsWarn = document.getElementById('login-caps-warning');
      if (passInput && capsWarn) {
        var checkCaps = function (ev) {
          if (typeof ev.getModifierState === 'function') {
            capsWarn.hidden = !ev.getModifierState('CapsLock');
          }
        };
        passInput.addEventListener('keydown', checkCaps);
        passInput.addEventListener('keyup', checkCaps);
        passInput.addEventListener('blur', function () { capsWarn.hidden = true; });
      }

      var connPill = document.getElementById('login-conn-pill');
      var connText = document.getElementById('login-conn-text');
      var updateConn = function () {
        if (!connPill || !connText) return;
        var dot = connPill.querySelector('.adm-status-dot');
        if (navigator.onLine) {
          connText.textContent = 'Online';
          if (dot) { dot.className = 'adm-status-dot adm-status-dot--ok'; }
        } else {
          connText.textContent = 'Offline';
          if (dot) { dot.className = 'adm-status-dot adm-status-dot--warn'; }
        }
      };
      updateConn();
      window.addEventListener('online', updateConn);
      window.addEventListener('offline', updateConn);

      var modal = document.getElementById('adm-recovery-modal');
      var openBtn = document.getElementById('adm-open-recovery');
      if (modal && openBtn) {
        var closeModal = function () { modal.hidden = true; openBtn.focus(); };
        openBtn.addEventListener('click', function () {
          modal.hidden = false;
          var c = modal.querySelector('[data-close-recovery]');
          if (c) c.focus();
        });
        modal.querySelectorAll('[data-close-recovery]').forEach(function (el) {
          el.addEventListener('click', closeModal);
        });
        document.addEventListener('keydown', function (ev) {
          if (ev.key === 'Escape' && !modal.hidden) closeModal();
        });
      }

      document.querySelectorAll('[data-admin-lock-form]').forEach(function (form) {
        form.addEventListener('submit', function () {
          var btn = form.querySelector('button[type="submit"]');
          if (btn && !btn.disabled) {
            btn.disabled = true;
            btn.classList.add('is-loading');
          }
        });
      });

      window.addEventListener('pageshow', function () {
        document.querySelectorAll('[data-admin-lock-form] button[type="submit"]').forEach(function (btn) {
          btn.disabled = false;
          btn.classList.remove('is-loading');
        });
      });
    })();
  </script>
</body>
</html>
