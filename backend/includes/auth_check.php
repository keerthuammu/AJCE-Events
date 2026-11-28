<?php
declare(strict_types=1);

require_once __DIR__ . '/auth_service.php';

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    static $loaded = false;
    static $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;

    $found = find_user_by_id((int) $_SESSION['user_id']);
    if ($found === null) {
        unset($_SESSION['user_id']);
        $user = null;
        return null;
    }
    if ($found['account_status'] !== 'active' || $found['email_verified_at'] === null) {
        unset($_SESSION['user_id']);
        flash('error', 'This account cannot be used until it is verified and active.');
        $user = null;
        return null;
    }

    $user = $found;
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        if (empty($_SESSION['flash'])) {
            flash('error', 'Sign in to continue.');
        }
        redirect('frontend/auth/login.php');
    }
    return $user;
}

function require_student(): array
{
    $user = require_login();
    if ($user['audience'] !== 'student') {
        render_forbidden('Student pages are available only to student accounts.');
    }
    return $user;
}

function require_teacher(): array
{
    $user = require_login();
    if ($user['audience'] !== 'teacher') {
        render_forbidden('Teacher pages are available only to teacher accounts.');
    }
    return $user;
}

function teacher_is_approved(array $user): bool
{
    if ($user['role_slug'] !== 'external_teacher') {
        return true;
    }
    return $user['approval_status'] === 'approved';
}

function render_forbidden(string $message): void
{
    http_response_code(403);
    $pageTitle = 'Not available';
    require __DIR__ . '/head.php';
    echo '<body class="plain-body"><main class="forbidden">';
    echo '<a class="brand" href="' . e(url('frontend/public/index.php')) . '"><img src="' . e(url('frontend/assets/images/ajce-logo.png')) . '" alt="' . e(COLLEGE_NAME) . '"></a>';
    echo '<h1>This page is outside your account</h1>';
    echo '<p>' . e($message) . '</p>';
    $account = current_user();
    if ($account) {
        $home = $account['audience'] === 'teacher' ? 'frontend/teacher/dashboard.php' : 'frontend/student/dashboard.php';
        echo '<a class="btn btn-brand" href="' . e(url($home)) . '">Back to your dashboard</a>';
    } else {
        echo '<a class="btn btn-brand" href="' . e(url('frontend/auth/login.php')) . '">Sign in</a>';
    }
    echo '</main></body></html>';
    exit;
}

function logout_user(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}
