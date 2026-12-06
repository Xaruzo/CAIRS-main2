<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

if ($u = syncActiveUser()) {
    redirectTo(homeFor($u['role']));
}

$sent = false;
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfVerify($_POST['csrf'] ?? null)) {
        http_response_code(419);
        $error = 'Session expired. Refresh the page and try again.';
    } else {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter the email address used on your account.';
        } elseif (!empty($_SESSION['pw_reset_request_at']) && time() - (int) $_SESSION['pw_reset_request_at'] < 60) {
            $error = 'Please wait a minute before sending another request.';
        } else {
            $stmt = pdo()->prepare("SELECT id FROM users WHERE LOWER(email) = ? AND status = 'active' LIMIT 1");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $msg = 'Password reset requested for ' . $email . '. Verify their identity, then set a temporary password from Residents or Volunteers.';
                $dup = pdo()->prepare(
                    "SELECT COUNT(*) FROM notifications n
                     JOIN users u ON u.id = n.user_id
                     WHERE u.role = 'admin' AND n.message = ? AND n.created_at > (NOW() - INTERVAL 10 MINUTE)"
                );
                $dup->execute([$msg]);
                if ((int) $dup->fetchColumn() === 0) {
                    $admins = pdo()->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'")->fetchAll();
                    foreach ($admins as $a) {
                        notify((int) $a['id'], null, $msg);
                    }
                }
            }
            $_SESSION['pw_reset_request_at'] = time();
            $sent = true;
        }
    }
}

$title = 'Forgot password';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-page">
  <header class="auth-topbar">
    <div class="auth-topbar-inner">
      <a class="brand" href="<?= BASE_URL ?>/index.php">
        <span class="brand-mark"><?= icon('shield', 20) ?></span>
        <span class="brand-name"><?= e(setting('site_name', 'CAIRS')) ?></span>
      </a>
      <div class="auth-topbar-actions">
        <button type="button" class="icon-btn theme-toggle" data-theme-toggle aria-label="Switch color theme" title="Switch color theme">
          <span class="theme-ic-sun" aria-hidden="true"><?= icon('sun', 18) ?></span>
          <span class="theme-ic-moon" aria-hidden="true"><?= icon('moon', 18) ?></span>
        </button>
        <a class="auth-back" href="<?= BASE_URL ?>/login.php" aria-label="Back to log in">
          <span class="auth-back-ic" aria-hidden="true"><?= icon('arrow-left', 16) ?></span>
          <span>Back to log in</span>
        </a>
      </div>
    </div>
  </header>
  <div class="auth-shell auth-shell-single">
    <section class="auth-panel">
      <div class="auth-panel-body">
        <div class="auth-card">
          <div class="auth-card-head">
            <p class="auth-kicker"><?= e(setting('barangay_name', 'Barangay Victoria, Tago, Surigao del Sur')) ?></p>
            <h1>Forgot your password?</h1>
            <p class="muted">Enter the email on your account and the barangay admin will be alerted to help you regain access.</p>
          </div>
          <?php if ($error): ?><div class="flash error" role="alert"><?= icon('alert', 17) ?><span><?= e($error) ?></span></div><?php endif; ?>
          <?php if ($sent): ?>
            <div class="flash success" role="status"><?= icon('check', 17) ?><span>Request sent. If that email belongs to an account, an administrator will see it in their notifications and verify your identity in person or by phone.</span></div>
            <p class="auth-switch" style="margin-top:18px"><a href="<?= BASE_URL ?>/login.php">Return to log in</a></p>
          <?php else: ?>
            <form method="post" class="auth-form">
              <?= csrfField() ?>
              <div class="auth-field">
                <div class="auth-label-row"><label for="email">Account email</label></div>
                <div class="pm-input-ic">
                  <?= icon('mail', 16) ?>
                  <input type="email" id="email" name="email" placeholder="name@example.com" required autofocus autocomplete="email" value="<?= e($email) ?>">
                </div>
              </div>
              <button class="btn auth-submit" type="submit">Notify an administrator</button>
            </form>
            <p class="auth-switch">Remembered it? <a href="<?= BASE_URL ?>/login.php">Log in</a></p>
          <?php endif; ?>
          <p class="secure-note"><?= icon('shield', 15) ?><span>No email is sent. The request appears in the admin notification feed.</span></p>
        </div>
      </div>
    </section>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
