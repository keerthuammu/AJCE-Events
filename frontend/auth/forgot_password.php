<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';

if (current_user()) {
    redirect('frontend/public/index.php');
}

$step = (int) ($_SESSION['reset_step'] ?? 1);
$email = (string) ($_SESSION['reset_email'] ?? '');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_valid()) {
        flash('error', 'That form expired. Please submit it again.');
    } elseif (isset($_POST['request_code'])) {
        $email = normalize_email((string) ($_POST['email'] ?? ''));
        if (!is_valid_email($email)) {
            flash('error', 'Enter a valid email address.');
        } elseif (otp_resend_wait() > 0 && ($_SESSION['reset_email'] ?? '') === $email) {
            flash('error', 'Wait ' . otp_resend_wait() . ' seconds before requesting another code.');
        } else {
            request_password_reset($email);
            $_SESSION['reset_email'] = $email;
            $_SESSION['reset_step'] = 2;
            flash('success', 'If an active account exists for that email, a reset code is on its way.');
        }
        redirect('frontend/auth/forgot_password.php');
    } else {
        $email = normalize_email((string) ($_POST['email'] ?? $email));
        $result = reset_password_with_otp($email, (string) ($_POST['otp'] ?? ''), (string) ($_POST['password'] ?? ''), (string) ($_POST['confirm_password'] ?? ''));
        if ($result['ok']) {
            unset($_SESSION['reset_step'], $_SESSION['reset_email'], $_SESSION['dev_otp'], $_SESSION['dev_reset_link']);
            flash('success', 'Password updated. Sign in with the new password.');
            redirect('frontend/auth/login.php');
        }
        $step = 2;
        $_SESSION['reset_email'] = $email;
        flash('error', $result['error']);
    }
}

$pageTitle = 'Forgot password';
$pageLead = 'This resets the AJCE Events portal password. It does not change an AES college password.';
require dirname(__DIR__, 2) . '/backend/includes/auth_open.php';
render_dev_code($email);
?>
<?php if ($step !== 2): ?>
    <form class="stack-form" method="post" action="<?= e(url('frontend/auth/forgot_password.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="request_code" value="1">
        <label class="field" for="email">
            <span>Email address</span>
            <input id="email" name="email" type="email" required maxlength="190" autocomplete="username" value="<?= e($email) ?>">
        </label>
        <button class="btn btn-brand btn-block" type="submit">Send reset code</button>
    </form>
<?php else: ?>
    <form class="stack-form" method="post" action="<?= e(url('frontend/auth/forgot_password.php')) ?>">
        <?= csrf_field() ?>
        <label class="field" for="email">
            <span>Email address</span>
            <input id="email" name="email" type="email" required maxlength="190" value="<?= e($email) ?>">
        </label>
        <label class="field" for="otp">
            <span>Reset code</span>
            <input id="otp" name="otp" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required placeholder="6-digit code">
        </label>
        <label class="field" for="password">
            <span>New password</span>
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
        <button class="btn btn-brand btn-block" type="submit">Update password</button>
    </form>
    <form class="inline-form" method="post" action="<?= e(url('frontend/auth/forgot_password.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="request_code" value="1">
        <input type="hidden" name="email" value="<?= e($email) ?>">
        <button class="btn btn-quiet btn-block" type="submit">Send a new code</button>
    </form>
<?php endif; ?>
<p class="auth-switch"><a href="<?= e(url('frontend/auth/login.php')) ?>">Back to sign in</a></p>
<?php require dirname(__DIR__, 2) . '/backend/includes/auth_close.php'; ?>
