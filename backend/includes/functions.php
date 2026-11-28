<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    $base = rtrim(BASE_URL, '/');
    $path = ltrim($path, '/');
    if ($base === '') {
        return '/' . $path;
    }
    return $path === '' ? $base . '/' : $base . '/' . $path;
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function absolute_url(string $path): string
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return ($https ? 'https' : 'http') . '://' . $host . url($path);
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function pull_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($items) ? $items : [];
}

function render_flashes(): void
{
    foreach (pull_flashes() as $item) {
        $type = $item['type'] ?? 'info';
        $class = match ($type) {
            'success' => 'alert-success',
            'error' => 'alert-danger',
            default => 'alert-info',
        };
        echo '<div class="alert ' . $class . ' alert-dismissible fade show" role="alert">';
        echo e($item['message'] ?? '');
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Dismiss"></button>';
        echo '</div>';
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['csrf_token'] ?? '';
    $known = $_SESSION['csrf_token'] ?? '';
    return is_string($sent) && is_string($known) && $known !== '' && hash_equals($known, $sent);
}

function require_csrf(): void
{
    if (!csrf_valid()) {
        flash('error', 'That form expired. Please submit it again.');
        $target = $_SERVER['REQUEST_URI'] ?? url('frontend/public/index.php');
        header('Location: ' . $target);
        exit;
    }
}

function old(string $key, string $fallback = ''): string
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST[$key]) && is_string($_POST[$key])) {
        return e($_POST[$key]);
    }
    return e($fallback);
}

function field_error(array $errors, string $key): string
{
    if (empty($errors[$key])) {
        return '';
    }
    return '<p class="field-error" id="' . e($key) . '-error">' . e((string) $errors[$key]) . '</p>';
}

function invalid_class(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' is-invalid' : '';
}

function greeting(): string
{
    $hour = (int) date('G');
    if ($hour < 12) {
        return 'Good morning';
    }
    if ($hour < 17) {
        return 'Good afternoon';
    }
    return 'Good evening';
}

function first_name(string $fullName): string
{
    $parts = preg_split('/\s+/u', trim($fullName)) ?: [];
    return $parts[0] !== '' ? $parts[0] : 'there';
}

function initials(string $fullName): string
{
    $parts = preg_split('/\s+/u', trim($fullName)) ?: [];
    $letters = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $letters .= function_exists('mb_substr') ? mb_substr($part, 0, 1) : substr($part, 0, 1);
    }
    if ($letters === '' ) {
        return 'AJ';
    }
    return function_exists('mb_strtoupper') ? mb_strtoupper($letters) : strtoupper($letters);
}

function format_when(?string $value, string $pattern = 'd M Y'): string
{
    if ($value === null || $value === '') {
        return 'Not yet';
    }
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return 'Not yet';
    }
    return date($pattern, $timestamp);
}

function login_locked_seconds(): int
{
    $until = (int) ($_SESSION['login_lock_until'] ?? 0);
    return max(0, $until - time());
}

function register_login_failure(): void
{
    $count = (int) ($_SESSION['login_failures'] ?? 0) + 1;
    $_SESSION['login_failures'] = $count;
    if ($count >= LOGIN_MAX_ATTEMPTS) {
        $_SESSION['login_lock_until'] = time() + (LOGIN_LOCK_MINUTES * 60);
        $_SESSION['login_failures'] = 0;
    }
}

function clear_login_failures(): void
{
    unset($_SESSION['login_failures'], $_SESSION['login_lock_until']);
}

function normalize_email(string $email): string
{
    return strtolower(trim($email));
}

function email_domain(string $email): string
{
    $parts = explode('@', normalize_email($email));
    return $parts[1] ?? '';
}

function is_institutional_email(string $email): bool
{
    $domain = email_domain($email);
    if (in_array($domain, INSTITUTIONAL_DOMAINS, true)) {
        return true;
    }
    // Student/dept mailboxes are often name@cse.ajce.in, name@ajce.in, etc.
    return (bool) preg_match('/(^|\.)ajce\.in$/i', $domain)
        || (bool) preg_match('/(^|\.)amaljyothi\.(ac\.in|in)$/i', $domain);
}

function is_valid_email(string $email): bool
{
    return strlen($email) <= 190 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function is_valid_person_name(string $name): bool
{
    return (bool) preg_match("/^[\\p{L}\\p{M} .'\\-]{3,120}$/u", trim($name));
}

function clean_phone(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
        return substr($digits, 2);
    }
    return $digits;
}

function is_valid_phone(string $phone): bool
{
    return (bool) preg_match('/^\d{10}$/', clean_phone($phone));
}

function password_errors(string $password): array
{
    $errors = [];
    if (strlen($password) < 8) {
        $errors[] = 'Use at least 8 characters.';
    }
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Include a lowercase letter.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Include an uppercase letter.';
    }
    if (!preg_match('/\d/', $password)) {
        $errors[] = 'Include a number.';
    }
    return $errors;
}

function study_years(): array
{
    return ['1', '2', '3', '4', '5'];
}

function teacher_designations(): array
{
    return [
        'Professor',
        'Associate Professor',
        'Assistant Professor',
        'Lecturer',
        'Head of Department',
        'Guest Faculty',
        'Other',
    ];
}

function looks_like_ajce(string $college): bool
{
    return (bool) preg_match('/amal\s*jyothi|\bajce\b/i', $college);
}

function make_otp(): string
{
    return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

function mark_otp_sent(): void
{
    $_SESSION['otp_sent_at'] = time();
}

function otp_resend_wait(): int
{
    $last = (int) ($_SESSION['otp_sent_at'] ?? 0);
    return max(0, OTP_RESEND_SECONDS - (time() - $last));
}

function remember_dev_code(string $email, string $otp, ?string $link = null): void
{
    if (!APP_DEBUG) {
        return;
    }
    $_SESSION['dev_otp'] = $otp;
    $_SESSION['dev_otp_email'] = $email;
    if ($link !== null) {
        $_SESSION['dev_reset_link'] = $link;
    }
}

function render_dev_code(string $email): void
{
}

function render_upcoming_module(string $title, string $message): void
{
    echo '<section class="module-empty">';
    echo '<span class="empty-mark"><i class="bi bi-layers"></i></span>';
    echo '<h2>' . e($title) . '</h2>';
    echo '<p>' . e($message) . '</p>';
    echo '</section>';
}

function render_approval_wall(): void
{
    echo '<section class="module-empty">';
    echo '<span class="empty-mark"><i class="bi bi-lock"></i></span>';
    echo '<h2>Waiting for AJCE approval</h2>';
    echo '<p>Your email is verified. Event management, student registrations, certificates, and reports stay closed until an administrator approves this external faculty account.</p>';
    echo '</section>';
}

function nav_class(string $active, string $item): string
{
    return $active === $item ? ' is-active' : '';
}
