<?php
declare(strict_types=1);

define('APP_NAME', 'AJCE Events');
define('COLLEGE_NAME', 'Amal Jyothi College of Engineering');
define('COLLEGE_PLACE', 'Kanjirappally, Kerala');
// Local when database.local.php exists; otherwise production (live).
$isLocal = is_file(__DIR__ . '/database.local.php');
define('APP_ENV', $isLocal ? 'local' : 'production');

// While APP_DEBUG is true, verification codes are shown on screen because
// local XAMPP usually has no mail server. Codes are still stored only as hashes.
define('APP_DEBUG', $isLocal);

define('INSTITUTIONAL_DOMAINS', [
    'amaljyothi.ac.in',
    'ajce.in',
]);

define('OTP_TTL_MINUTES', 10);
define('OTP_MAX_ATTEMPTS', 5);
define('RESET_TTL_MINUTES', 30);
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCK_MINUTES', 10);
define('OTP_RESEND_SECONDS', 60);

define('DEMO_STUDENT_EMAIL', 'demo.student@amaljyothi.ac.in');
define('DEMO_TEACHER_EMAIL', 'demo.faculty@amaljyothi.ac.in');
define('DEMO_PASSWORD', 'Ajce@2026');

define('FIREBASE_API_KEY', 'AIzaSyDQM5QkMsQ59017uaBz7aNKBQPYaiYOWCA');
define('FIREBASE_AUTH_DOMAIN', 'auth.ajce.in');

/**
 * Web path of this project under the Apache document root.
 * Falls back to /ajce-event-management when the path cannot be detected,
 * including command-line scripts.
 */
function detect_base_url(): string
{
    $fallback = '/ajce-event-management';
    $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    if ($documentRoot === '') {
        return $fallback;
    }

    $doc = str_replace('\\', '/', realpath($documentRoot) ?: '');
    $app = str_replace('\\', '/', realpath(dirname(__DIR__, 2)) ?: '');
    if ($doc === '' || $app === '' || !str_starts_with(strtolower($app), strtolower($doc))) {
        return $fallback;
    }

    $relative = '/' . trim(substr($app, strlen($doc)), '/');
    return $relative === '/' ? '' : $relative;
}

define('BASE_URL', detect_base_url());
