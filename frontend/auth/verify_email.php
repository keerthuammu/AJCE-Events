<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';

$existing = current_user();
if ($existing) {
    redirect($existing['audience'] === 'teacher' ? 'frontend/teacher/dashboard.php' : 'frontend/student/dashboard.php');
}

$email = normalize_email((string) ($_POST['email'] ?? ($_SESSION['pending_email'] ?? '')));

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_valid()) {
        flash('error', 'That form expired. Please submit it again.');
    } elseif (isset($_POST['resend'])) {
        flash('success', resend_registration_code($email));
        redirect('frontend/auth/verify_email.php');
    } else {
        $result = verify_email_otp($email, (string) ($_POST['otp'] ?? ''));
        if ($result['ok']) {
            flash('success', 'Email verified. You can sign in now.');
            redirect('frontend/auth/login.php');
        }
        flash('error', $result['error']);
    }
}

$pageTitle = 'Verify email';
$pageLead = 'Enter the 6-digit code sent to your email. It expires in ' . OTP_TTL_MINUTES . ' minutes.';
require dirname(__DIR__, 2) . '/backend/includes/auth_open.php';
render_dev_code($email);
?>
<form class="stack-form" method="post" action="<?= e(url('frontend/auth/verify_email.php')) ?>">
    <?= csrf_field() ?>
    <label class="field" for="email">
        <span>Email address</span>
        <input id="email" name="email" type="email" required maxlength="190" value="<?= e($email) ?>">
    </label>
    <label class="field" for="otp">
        <span>Verification code</span>
        <input id="otp" name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required placeholder="6-digit code">
    </label>
    <button class="btn btn-brand btn-block" type="submit">Verify and continue</button>
</form>
<form class="inline-form" method="post" action="<?= e(url('frontend/auth/verify_email.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="email" value="<?= e($email) ?>">
    <input type="hidden" name="resend" value="1">
    <button class="btn btn-quiet btn-block" type="submit">Resend code</button>
</form>
<p class="auth-switch"><a href="<?= e(url('frontend/auth/login.php')) ?>">Back to sign in</a></p>
<?php require dirname(__DIR__, 2) . '/backend/includes/auth_close.php'; ?>
