<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Frame-Options: SAMEORIGIN');

$authenticated = nd_admin_is_authenticated();
$currentUsername = $authenticated ? (string) ($_SESSION['nd_admin_auth']['username'] ?? '') : '';
$errorMsg = '';
$enteredUsername = '';
$enteredKey = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!nd_admin_verify_csrf((string) ($_POST['csrf_token'] ?? ''))) {
        $errorMsg = 'Security token validation failed. Please refresh and try again.';
    } else {
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
        $len = function_exists('mb_strlen') ? mb_strlen($newPassword, 'UTF-8') : strlen($newPassword);

        if ($len < 8 || $len > 128) {
            $errorMsg = 'New password must be between 8 and 128 characters.';
        } elseif (strcmp($newPassword, $confirmPassword) !== 0) {
            $errorMsg = 'New password and confirmation do not match.';
        } elseif ($authenticated) {
            $currentPassword = (string) ($_POST['current_password'] ?? '');
            $userRec = nd_admin_find_user_by_username($currentUsername);
            $curHash = $userRec ? (string) ($userRec['password_hash'] ?? '') : '';
            if ($currentPassword === '' || $curHash === '' || !password_verify($currentPassword, $curHash)) {
                $errorMsg = 'Current password is incorrect.';
            } elseif (strcmp($currentPassword, $newPassword) === 0) {
                $errorMsg = 'Please choose a password different from the current password.';
            } else {
                $res = nd_admin_update_user_password($currentUsername, $newPassword, false);
                if (!empty($res['ok'])) {
                    nd_admin_revoke_all_devices($currentUsername, false);
                    nd_admin_destroy_session(true);
                    header('Location: ' . nd_admin_url('login.php?reset=1'));
                    exit;
                }
                $errorMsg = (string) ($res['error'] ?? 'Unable to update password.');
            }
        } else {
            $enteredUsername = trim((string) ($_POST['username'] ?? ''));
            $enteredKey = trim((string) ($_POST['recovery_key'] ?? ''));
            $res = nd_admin_reset_password_with_recovery_key($enteredUsername, $enteredKey, $newPassword);
            if (!empty($res['ok'])) {
                header('Location: ' . nd_admin_url('login.php?reset=1'));
                exit;
            }
            $errorMsg = (string) ($res['error'] ?? 'Unable to reset password.');
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#101D35">
  <title><?= $authenticated ? 'Change Password' : 'Forgot Password' ?> | Nakum Admin Pro</title>
  <link rel="stylesheet" href="<?= esc(nd_admin_url('assets/css/admin.css')) ?>">
</head>
<body class="adm-login-body">
  <main class="adm-login-shell">
    <section class="adm-glass-login adm-glass-login--compact" aria-labelledby="recovery-heading">
      <div class="adm-login-brand">
        <div>
          <span class="adm-login-kicker">Nakum Admin Pro</span>
          <h1 id="recovery-heading"><?= $authenticated ? 'Change Password' : 'Forgot Password' ?></h1>
          <p class="adm-login-sub"><?= $authenticated ? 'Set a new password and sign in again.' : 'Use an unused one-time recovery key.' ?></p>
        </div>
      </div>

      <?php if ($errorMsg !== ''): ?>
        <div class="adm-alert adm-alert--error adm-login-alert" role="alert"><?= esc($errorMsg) ?></div>
      <?php endif; ?>

      <form method="post" class="adm-login-form" autocomplete="off">
        <?= nd_admin_csrf_field() ?>
        <?php if (!$authenticated): ?>
          <div class="adm-field">
            <label for="username">Username</label>
            <div class="adm-input-box">
              <input id="username" name="username" type="text" value="<?= esc($enteredUsername) ?>" autocomplete="username" autocapitalize="none" required>
            </div>
          </div>
          <div class="adm-field">
            <label for="recovery-key">Recovery Key</label>
            <div class="adm-input-box">
              <input id="recovery-key" name="recovery_key" type="text" value="<?= esc($enteredKey) ?>" autocomplete="off" autocapitalize="characters" placeholder="NDK-XXXX-XXXX-XXXX" required>
            </div>
          </div>
        <?php else: ?>
          <div class="adm-field">
            <label for="current-password">Current Password</label>
            <div class="adm-input-box">
              <input id="current-password" name="current_password" type="password" autocomplete="current-password" required>
            </div>
          </div>
        <?php endif; ?>
        <div class="adm-field">
          <label for="new-password">New Password</label>
          <div class="adm-input-box">
            <input id="new-password" name="new_password" type="password" autocomplete="new-password" minlength="8" maxlength="128" required>
          </div>
        </div>
        <div class="adm-field">
          <label for="confirm-password">Confirm New Password</label>
          <div class="adm-input-box">
            <input id="confirm-password" name="confirm_password" type="password" autocomplete="new-password" minlength="8" maxlength="128" required>
          </div>
        </div>
        <button type="submit" class="adm-btn adm-btn--gold adm-btn--full">
          <?= $authenticated ? 'Update Password & Sign Out' : 'Reset Password' ?>
        </button>
      </form>
      <div class="adm-login-foot">
        <?php if ($authenticated): ?>
          <a href="<?= esc(nd_admin_url('dashboard.php')) ?>">&larr; Back to Dashboard</a>
        <?php else: ?>
          <a href="<?= esc(nd_admin_url('login.php')) ?>">&larr; Back to Login</a>
        <?php endif; ?>
      </div>
    </section>
  </main>
</body>
</html>
