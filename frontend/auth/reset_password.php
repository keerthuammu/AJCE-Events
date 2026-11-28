<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';

if (current_user()) {
    redirect('frontend/public/index.php');
}

$token = (string) ($_POST['token'] ?? ($_GET['token'] ?? ''));
$valid = find_reset_by_token($token) !== null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_valid()) {
        flash('error', 'That form expired. Please submit it again.');
    } else {
        $result = reset_password_with_token($token, (string) ($_POST['password'] ?? ''), (string) ($_POST['confirm_password'] ?? ''));
        if ($result['ok']) {
            unset($_SESSION['dev_otp'], $_SESSION['dev_reset_link'], $_SESSION['reset_step'], $_SESSION['reset_email']);
            $fromSetup = (($_POST['setup'] ?? '') === '1');
            flash('success', $fromSetup ? 'Password saved. Sign in to continue.' : 'Password updated. Sign in with the new password.');
            redirect('frontend/auth/login.php');
        }
        flash('error', $result['error']);
        $valid = find_reset_by_token($token) !== null;
    }
}

$isSetup = (($_GET['setup'] ?? '') === '1') || (($_POST['setup'] ?? '') === '1');
$pageTitle = $isSetup ? 'Create your password' : 'Choose a new password';
$pageLead = $isSetup
    ? 'Choose a password for your new account. You will use it to sign in.'
    : 'This link expires after ' . RESET_TTL_MINUTES . ' minutes and works once.';
require dirname(__DIR__, 2) . '/backend/includes/auth_open.php';
?>
<?php if (!$valid): ?>
    <div class="alert alert-danger">This reset link is invalid or has expired.</div>
    <a class="btn btn-brand btn-block" href="<?= e(url('frontend/auth/forgot_password.php')) ?>">Request a new code</a>
<?php else: ?>
    <form class="stack-form" method="post" action="<?= e(url('frontend/auth/reset_password.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <?php if ($isSetup): ?>
            <input type="hidden" name="setup" value="1">
        <?php endif; ?>
        <label class="field" for="password">
            <span><?= $isSetup ? 'Password' : 'New password' ?></span>
            <span class="password-wrap">
                <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" data-password>
                <button class="ghost-btn" type="button" data-toggle-password="password" aria-label="Show password"><i class="bi bi-eye"></i></button>
            </span>
        </label>
        <label class="field" for="confirm_password">
            <span>Confirm new password</span>
            <span class="password-wrap">
                <input id="confirm_password" name="confirm_password" type="password" required minlength="8" autocomplete="new-password" data-confirm-password>
                <button class="ghost-btn" type="button" data-toggle-password="confirm_password" aria-label="Show password"><i class="bi bi-eye"></i></button>
            </span>
            <p class="match-hint" data-match-hint></p>
        </label>
        <button class="btn btn-brand btn-block" type="submit">Save password</button>
    </form>
<?php endif; ?>
<p class="auth-switch"><a href="<?= e(url('frontend/auth/login.php')) ?>">Back to sign in</a></p>
<?php require dirname(__DIR__, 2) . '/backend/includes/auth_close.php'; ?>
