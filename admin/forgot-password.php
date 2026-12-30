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
$localDevCode = '';
$enteredUsername = '';
$enteredEmail = '';
$activeTab = (($_GET['tab'] ?? '') === 'email') ? 'email' : 'key';
$emailStep = (($_GET['step'] ?? '') === 'verify') ? 'verify' : 'request';
$isSecureTransport = nd_is_https();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $csrf = (string) ($_POST['csrf_token'] ?? '');
    $action = trim((string) ($_POST['recovery_action'] ?? ''));
    $enteredUsername = trim((string) ($_POST['username'] ?? ''));
    $enteredEmail = trim((string) ($_POST['email'] ?? ''));

    if (!nd_admin_verify_csrf($csrf)) {
        $errorMsg = 'Security token validation failed. Please refresh the page and try again.';
        if ($action === 'request_email_code' || $action === 'verify_email_code') {
            $activeTab = 'email';
            $emailStep = ($action === 'verify_email_code') ? 'verify' : 'request';
        }
    } elseif ($action === 'reset_via_key') {
        $activeTab = 'key';
        $recoveryKey = trim((string) ($_POST['recovery_key'] ?? ''));
        // Never trim passwords: spaces are allowed in admin passwords.
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if ($enteredUsername === '' || $recoveryKey === '' || $newPassword === '' || $confirmPassword === '') {
            $errorMsg = 'Please fill in username, recovery key, new password, and confirmation.';
        } elseif (strcmp($newPassword, $confirmPassword) !== 0) {
            $errorMsg = 'New password and confirmation do not match.';
        } else {
            $res = nd_admin_reset_password_with_recovery_key($enteredUsername, $recoveryKey, $newPassword);
            if (!empty($res['ok'])) {
                header('Location: ' . nd_admin_url('login.php?reset=1'));
                exit;
            }
            $errorMsg = (string) ($res['error'] ?? 'Unable to verify recovery key.');
        }
    } elseif ($action === 'request_email_code') {
        $activeTab = 'email';
        $emailStep = 'request';
        $res = nd_admin_request_email_reset_code($enteredUsername, $enteredEmail);
        if (!empty($res['ok'])) {
            $infoMsg = (string) ($res['message'] ?? 'If the account matches, a 6-digit verification code has been issued.');
            if (!empty($res['local_dev_code']) && nd_admin_is_local_loopback()) {
                $localDevCode = (string) $res['local_dev_code'];
            }
            $emailStep = 'verify';
        } else {
            $errorMsg = (string) ($res['error'] ?? 'Unable to process reset request.');
        }
    } elseif ($action === 'verify_email_code') {
        $activeTab = 'email';
        $emailStep = 'verify';
        $code = trim((string) ($_POST['reset_code'] ?? ''));
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if ($enteredUsername === '' || $code === '' || $newPassword === '' || $confirmPassword === '') {
            $errorMsg = 'Please enter username, 6-digit verification code, new password, and confirmation.';
        } elseif (strcmp($newPassword, $confirmPassword) !== 0) {
            $errorMsg = 'New password and confirmation do not match.';
        } else {
            $res = nd_admin_reset_password_with_email_code($enteredUsername, $code, $newPassword);
            if (!empty($res['ok'])) {
                header('Location: ' . nd_admin_url('login.php?reset=1'));
                exit;
            }
            $errorMsg = (string) ($res['error'] ?? 'Invalid or expired verification code.');
        }
    } else {
        $errorMsg = 'Unsupported recovery action.';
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
  <title>Reset Password | Nakum Admin Pro</title>
  <link rel="icon" type="image/png" href="<?= esc(asset('assets/images/logo/favicon.png')) ?>">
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
    <section class="adm-glass-login adm-glass-login--compact" aria-labelledby="recovery-heading">
      <div class="adm-login-status-row">
        <span class="adm-login-pill">
          <span class="adm-status-dot adm-status-dot--ok" aria-hidden="true"></span>
          <span>Account Recovery</span>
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
          <h1 id="recovery-heading">Reset Password</h1>
          <p class="adm-login-sub">Recover access using a Backup Key or Email Code</p>
        </div>
      </div>

      <div class="adm-recovery-tabs" role="tablist" aria-label="Recovery Method">
        <a href="<?= esc(nd_admin_url('forgot-password.php?tab=key')) ?>" class="adm-recovery-tab <?= $activeTab === 'key' ? 'is-active' : '' ?>" role="tab" aria-selected="<?= $activeTab === 'key' ? 'true' : 'false' ?>" data-recovery-tab="key">Recovery Key</a>
        <a href="<?= esc(nd_admin_url('forgot-password.php?tab=email')) ?>" class="adm-recovery-tab <?= $activeTab === 'email' ? 'is-active' : '' ?>" role="tab" aria-selected="<?= $activeTab === 'email' ? 'true' : 'false' ?>" data-recovery-tab="email">Email Code</a>
      </div>

      <?php if ($errorMsg !== ''): ?>
        <div class="adm-alert adm-alert--error adm-login-alert" role="alert"><?= esc($errorMsg) ?></div>
      <?php endif; ?>

      <?php if ($infoMsg !== ''): ?>
        <div class="adm-alert adm-alert--info adm-login-alert" role="status"><?= esc($infoMsg) ?></div>
      <?php endif; ?>

      <?php if ($localDevCode !== ''): ?>
        <div class="adm-alert adm-alert--warning adm-login-alert" role="status">
          <strong>Local Dev Only:</strong> SMTP mail is not configured on localhost. Your 6-digit code is <code><?= esc($localDevCode) ?></code>.
        </div>
      <?php endif; ?>

      <div data-recovery-panel="key" <?= $activeTab === 'key' ? '' : 'hidden' ?>>
        <form method="post" action="<?= esc(nd_admin_url('forgot-password.php?tab=key')) ?>" class="adm-login-form" autocomplete="off" data-admin-lock-form>
          <?= nd_admin_csrf_field() ?>
          <input type="hidden" name="recovery_action" value="reset_via_key">

          <div class="adm-field">
            <label for="rk-username">Username</label>
            <div class="adm-input-box">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
              <input id="rk-username" name="username" type="text" autocapitalize="none" spellcheck="false" value="<?= esc($enteredUsername) ?>" placeholder="e.g. ND.NAKUM" required>
            </div>
          </div>

          <div class="adm-field">
            <label for="rk-code">One-Time Recovery Key</label>
            <div class="adm-input-box">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>
              <input id="rk-code" name="recovery_key" type="text" autocapitalize="characters" spellcheck="false" placeholder="NDK-XXXX-XXXX-XXXX" required>
            </div>
          </div>

          <div class="adm-field">
            <div class="adm-field-label-row">
              <label for="rk-new-pass">New Password (Min 8 characters)</label>
              <span class="adm-caps-warning" id="rk-caps-warning" hidden role="status">Caps Lock is ON</span>
            </div>
            <div class="adm-input-box">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              <input id="rk-new-pass" name="new_password" type="password" autocomplete="new-password" minlength="8" maxlength="128" placeholder="Enter new password" data-caps-target="rk-caps-warning" required>
              <button type="button" class="adm-eye-btn" data-toggle-password="rk-new-pass" aria-label="Show password">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
          </div>

          <div class="adm-field">
            <label for="rk-conf-pass">Confirm New Password</label>
            <div class="adm-input-box">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              <input id="rk-conf-pass" name="confirm_password" type="password" autocomplete="new-password" minlength="8" maxlength="128" placeholder="Re-enter new password" required>
              <button type="button" class="adm-eye-btn" data-toggle-password="rk-conf-pass" aria-label="Show password">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
          </div>

          <button type="submit" class="adm-btn adm-btn--gold adm-btn--full adm-login-submit">
            <span>Reset Password with Key</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
          </button>
        </form>
      </div>

      <div data-recovery-panel="email" <?= $activeTab === 'email' ? '' : 'hidden' ?>>
        <?php if ($emailStep === 'verify'): ?>
          <form method="post" action="<?= esc(nd_admin_url('forgot-password.php?tab=email&step=verify')) ?>" class="adm-login-form" autocomplete="off" data-admin-lock-form>
            <?= nd_admin_csrf_field() ?>
            <input type="hidden" name="recovery_action" value="verify_email_code">

            <div class="adm-field">
              <label for="ev-username">Username</label>
              <div class="adm-input-box">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <input id="ev-username" name="username" type="text" autocapitalize="none" spellcheck="false" value="<?= esc($enteredUsername) ?>" placeholder="e.g. ND.NAKUM" required>
              </div>
            </div>

            <div class="adm-field">
              <label for="ev-code">6-Digit Verification Code</label>
              <div class="adm-input-box">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                <input id="ev-code" name="reset_code" type="text" inputmode="numeric" pattern="\d{6}" maxlength="6" placeholder="Enter 6-digit code" required>
              </div>
            </div>

            <div class="adm-field">
              <div class="adm-field-label-row">
                <label for="ev-new-pass">New Password (Min 8 characters)</label>
                <span class="adm-caps-warning" id="ev-caps-warning" hidden role="status">Caps Lock is ON</span>
              </div>
              <div class="adm-input-box">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <input id="ev-new-pass" name="new_password" type="password" autocomplete="new-password" minlength="8" maxlength="128" placeholder="Enter new password" data-caps-target="ev-caps-warning" required>
                <button type="button" class="adm-eye-btn" data-toggle-password="ev-new-pass" aria-label="Show password">
                  <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
              </div>
            </div>

            <div class="adm-field">
              <label for="ev-conf-pass">Confirm New Password</label>
              <div class="adm-input-box">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <input id="ev-conf-pass" name="confirm_password" type="password" autocomplete="new-password" minlength="8" maxlength="128" placeholder="Re-enter new password" required>
                <button type="button" class="adm-eye-btn" data-toggle-password="ev-conf-pass" aria-label="Show password">
                  <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
              </div>
            </div>

            <button type="submit" class="adm-btn adm-btn--gold adm-btn--full adm-login-submit">
              <span>Verify Code &amp; Reset Password</span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
            </button>

            <a href="<?= esc(nd_admin_url('forgot-password.php?tab=email&step=request')) ?>" class="adm-recovery-sublink">&larr; Request a new verification code</a>
          </form>
        <?php else: ?>
          <form method="post" action="<?= esc(nd_admin_url('forgot-password.php?tab=email&step=request')) ?>" class="adm-login-form" autocomplete="on" data-admin-lock-form>
            <?= nd_admin_csrf_field() ?>
            <input type="hidden" name="recovery_action" value="request_email_code">

            <div class="adm-field">
              <label for="er-username">Username</label>
              <div class="adm-input-box">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <input id="er-username" name="username" type="text" autocomplete="username" autocapitalize="none" spellcheck="false" value="<?= esc($enteredUsername) ?>" placeholder="e.g. ND.NAKUM" required>
              </div>
            </div>

            <div class="adm-field">
              <label for="er-email">Registered Recovery Email</label>
              <div class="adm-input-box">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                <input id="er-email" name="email" type="email" autocomplete="email" value="<?= esc($enteredEmail) ?>" placeholder="admin@example.edu" required>
              </div>
            </div>

            <button type="submit" class="adm-btn adm-btn--gold adm-btn--full adm-login-submit">
              <span>Send 6-Digit Reset Code</span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
            </button>

            <a href="<?= esc(nd_admin_url('forgot-password.php?tab=email&step=verify')) ?>" class="adm-recovery-sublink">Already have a 6-digit code? Enter it here &rarr;</a>
          </form>
        <?php endif; ?>
      </div>

      <details class="adm-recovery-help">
        <summary>Need help recovering access?</summary>
        <p>
          Signed-in administrators can configure a recovery email and generate 6 one-time backup keys inside
          <strong>Settings &rarr; Account Recovery</strong>. If completely locked out as the server owner, run
          <code>php scripts/admin-recover.php --gen-recovery-keys ND.NAKUM</code> on the host machine.
        </p>
      </details>

      <div class="adm-login-foot">
        <a href="<?= esc(nd_admin_url('login.php')) ?>">&larr; Back to Sign In</a>
        <a href="<?= esc(page_url('index.php')) ?>">Public College Website</a>
      </div>
    </section>
  </main>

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

      document.querySelectorAll('[data-caps-target]').forEach(function (inp) {
        var warn = document.getElementById(inp.getAttribute('data-caps-target'));
        if (!warn) return;
        var checkCaps = function (ev) {
          if (typeof ev.getModifierState === 'function') {
            warn.hidden = !ev.getModifierState('CapsLock');
          }
        };
        inp.addEventListener('keydown', checkCaps);
        inp.addEventListener('keyup', checkCaps);
        inp.addEventListener('blur', function () { warn.hidden = true; });
      });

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
