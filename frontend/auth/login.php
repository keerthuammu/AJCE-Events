<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';

$existing = current_user();
if ($existing) {
    redirect($existing['audience'] === 'teacher' ? 'frontend/teacher/dashboard.php' : 'frontend/student/dashboard.php');
}

$origin = 'internal';
$emailValue = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_valid()) {
        flash('error', 'That form expired. Please submit it again.');
    } else {
        $origin = (string) ($_POST['origin'] ?? '');
        $emailValue = normalize_email((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $fromLanding = (($_POST['from'] ?? '') === 'landing');
        if (!in_array($origin, ['internal', 'external'], true)) {
            flash('error', 'Choose AES login or other-college login.');
            if ($fromLanding) {
                redirect('frontend/public/index.php?login=1');
            }
        } else {
            $result = attempt_login($emailValue, $password, $origin);
            if ($result['ok']) {
                redirect($result['redirect']);
            }
            flash('error', $result['error']);
            if ($fromLanding) {
                redirect('frontend/public/index.php?login=1');
            }
        }
    }
}

$pageTitle = 'Sign in';
$authHeading = 'Welcome back!';
$pageLead = 'Sign in to your account';
require dirname(__DIR__, 2) . '/backend/includes/auth_open.php';
?>
<form class="stack-form" method="post" action="<?= e(url('frontend/auth/login.php')) ?>" data-auth-form>
    <?= csrf_field() ?>
    <input type="hidden" name="origin" value="<?= e($origin) ?>">

    <div class="choice-row choice-row-quiet" role="tablist" aria-label="Sign-in type">
        <button class="<?= $origin === 'internal' ? 'is-active' : '' ?>" type="button" data-set-origin="internal">AES login</button>
        <button class="<?= $origin === 'external' ? 'is-active' : '' ?>" type="button" data-set-origin="external">Other college login</button>
    </div>
    <label class="field" for="email">
        <span>Email address</span>
        <input id="email" name="email" type="email" inputmode="email" autocomplete="username" required maxlength="190" value="<?= e($emailValue) ?>" placeholder="Enter your email">
    </label>
    <label class="field" for="password">
        <span>Password</span>
        <span class="password-wrap">
            <input id="password" name="password" type="password" autocomplete="current-password" required minlength="8" placeholder="Enter password">
            <button class="ghost-btn" type="button" data-toggle-password="password" aria-label="Show password"><i class="bi bi-eye"></i></button>
        </span>
    </label>

    <div class="form-row">
        <a href="<?= e(url('frontend/auth/forgot_password.php')) ?>">Forgot password</a>
    </div>
    <button class="btn btn-brand btn-block" type="submit">Sign in</button>

    <div class="auth-sso" data-show-for="internal" <?= $origin === 'external' ? 'hidden' : '' ?>>
        <p class="auth-sso-label">Or continue with</p>
        <div class="login-access-sso">
            <button type="button" class="sso-btn sso-google" data-sso-provider="google">
                <span class="sso-icon" aria-hidden="true">G</span>
                <span>google</span>
            </button>
            <button type="button" class="sso-btn sso-microsoft" data-sso-provider="microsoft">
                <span class="sso-icon sso-ms" aria-hidden="true"></span>
                <span>microsoft</span>
            </button>
        </div>
    </div>
</form>

<p class="auth-switch" data-show-for="external" <?= $origin === 'external' ? '' : 'hidden' ?>>
    <a href="<?= e(url('frontend/auth/register.php')) ?>">Create an account</a>
</p>

<?php if (APP_DEBUG): ?>
    <aside class="dev-note">
        <strong>Demo AJCE accounts</strong>
        <p>Student: <?= e(DEMO_STUDENT_EMAIL) ?><br>Teacher: <?= e(DEMO_TEACHER_EMAIL) ?><br>Password: <?= e(DEMO_PASSWORD) ?></p>
    </aside>
<?php endif; ?>
<?php require dirname(__DIR__, 2) . '/backend/includes/auth_close.php'; ?>
