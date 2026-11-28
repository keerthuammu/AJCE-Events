<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__) . '/backend/includes/auth_check.php';

$failures = 0;

function check(bool $condition, string $label): void
{
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL') . '  ' . $label . PHP_EOL;
    if (!$condition) {
        $failures++;
    }
}

$version = db()->query('SELECT VERSION()')->fetchColumn();
check(is_string($version) && str_contains($version, 'MariaDB'), 'Connected to MariaDB (' . $version . ')');

$tables = db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
foreach (['user_roles', 'users', 'student_profiles', 'teacher_profiles', 'email_verifications', 'password_resets', 'departments'] as $table) {
    check(in_array($table, $tables, true), 'Table ' . $table . ' exists');
}

require __DIR__ . '/seed.php';

$student = find_user_by_email(DEMO_STUDENT_EMAIL);
$teacher = find_user_by_email(DEMO_TEACHER_EMAIL);
check($student !== null && password_verify(DEMO_PASSWORD, $student['password_hash']), 'Demo student password verifies');
check($teacher !== null && $teacher['role_slug'] === 'intra_teacher', 'Demo teacher is an AJCE teacher');
check($student !== null && $student['role_slug'] === 'intra_student' && (int) $student['is_internal'] === 1, 'Demo student is internal');

$blocked = register_external_student([
    'full_name' => 'College Student',
    'email' => 'student@amaljyothi.ac.in',
    'password' => 'Secret@123',
    'confirm_password' => 'Secret@123',
    'college_name' => 'Some Other College',
    'department_name' => 'Physics',
    'course' => 'BSc',
    'year_of_study' => '2',
    'phone' => '9847000000',
]);
check(!$blocked['ok'] && isset($blocked['errors']['email']), 'Official AJCE email cannot self-register');

$wrongPortal = attempt_login(DEMO_STUDENT_EMAIL, DEMO_PASSWORD, 'external');
check(!$wrongPortal['ok'] && $wrongPortal['code'] === 'wrong_portal', 'AJCE account cannot use other-college login');

$badPassword = attempt_login(DEMO_STUDENT_EMAIL, 'WrongPass1', 'internal');
check(!$badPassword['ok'] && $badPassword['code'] === 'invalid', 'Wrong password is rejected');
clear_login_failures();

$goodLogin = attempt_login(DEMO_STUDENT_EMAIL, DEMO_PASSWORD, 'internal');
check($goodLogin['ok'] && $goodLogin['redirect'] === 'frontend/student/dashboard.php', 'AES login sends an AJCE student to the student dashboard');
check((int) ($_SESSION['user_id'] ?? 0) === (int) $student['id'], 'Session stores the student id');
$teacherLogin = attempt_login(DEMO_TEACHER_EMAIL, DEMO_PASSWORD, 'internal');
check($teacherLogin['ok'] && $teacherLogin['redirect'] === 'frontend/teacher/dashboard.php', 'AES login sends an AJCE teacher to the teacher dashboard');

$stamp = date('YmdHis');
$externalEmail = 'phase1.' . $stamp . '@example.edu';
$registered = register_external_student([
    'full_name' => 'Neha Varma',
    'email' => $externalEmail,
    'password' => 'Visit@2026',
    'confirm_password' => 'Visit@2026',
    'college_name' => 'Sample Institute of Technology',
    'department_name' => 'Computer Applications',
    'course' => 'MCA',
    'year_of_study' => '1',
    'phone' => '9847011122',
]);
check($registered['ok'] === true && ($registered['redirect'] ?? '') === 'frontend/auth/login.php', 'External student registration goes to the login page');
$externalLogin = attempt_login($externalEmail, 'Visit@2026', 'external');
check($externalLogin['ok'] === true, 'A new external student can sign in without email verification');

$teacherEmail = 'faculty.' . $stamp . '@example.edu';
$teacherRegistered = register_external_teacher([
    'full_name' => 'Rahul Menon',
    'email' => $teacherEmail,
    'password' => 'Faculty@2026',
    'confirm_password' => 'Faculty@2026',
    'college_name' => 'Sample Institute of Technology',
    'department_name' => 'Mechanical Engineering',
    'designation' => 'Assistant Professor',
    'phone' => '9847033344',
]);
check($teacherRegistered['ok'] === true && ($teacherRegistered['redirect'] ?? '') === 'frontend/auth/login.php', 'External teacher registration goes to the login page');
$externalTeacher = find_user_by_email($teacherEmail);
check($externalTeacher !== null && $externalTeacher['approval_status'] === 'pending', 'External teacher waits for approval');
check($externalTeacher !== null && !teacher_is_approved($externalTeacher), 'Restricted teacher tools stay locked');

$cleanup = db()->prepare('DELETE FROM users WHERE email IN (?, ?)');
$cleanup->execute([$externalEmail, $teacherEmail]);
check(find_user_by_email($externalEmail) === null, 'Test accounts were removed');

$hash = db()->query('SELECT password_hash FROM users WHERE email = ' . db()->quote(DEMO_STUDENT_EMAIL))->fetchColumn();
check(is_string($hash) && !str_contains($hash, DEMO_PASSWORD), 'Passwords are stored as hashes');

echo $failures === 0 ? "Phase 1 checks passed.\n" : $failures . " check(s) failed.\n";
exit($failures === 0 ? 0 : 1);
