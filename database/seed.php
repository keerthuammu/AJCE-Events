<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__) . '/backend/includes/auth_service.php';

function ensure_demo_user(array $data): string
{
    if (find_user_by_email($data['email'])) {
        return 'exists';
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $statement = $pdo->prepare(
            "INSERT INTO users (role_id, full_name, email, phone, password_hash, account_status, approval_status, email_verified_at)
             VALUES (?, ?, ?, ?, ?, 'active', ?, NOW())"
        );
        $statement->execute([
            $data['role_id'],
            $data['full_name'],
            $data['email'],
            $data['phone'],
            password_hash(DEMO_PASSWORD, PASSWORD_DEFAULT),
            $data['approval_status'],
        ]);
        $userId = (int) $pdo->lastInsertId();

        if ($data['profile'] === 'student') {
            $profile = $pdo->prepare(
                'INSERT INTO student_profiles (user_id, college_name, department_id, department_name, course, year_of_study)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $profile->execute([
                $userId,
                $data['college_name'],
                $data['department_id'],
                $data['department_name'],
                $data['course'],
                $data['year_of_study'],
            ]);
        } else {
            $profile = $pdo->prepare(
                'INSERT INTO teacher_profiles (user_id, college_name, department_id, department_name, designation)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $profile->execute([
                $userId,
                $data['college_name'],
                $data['department_id'],
                $data['department_name'],
                $data['designation'],
            ]);
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    return 'created';
}

$studentRole = role_by_slug('intra_student');
$teacherRole = role_by_slug('intra_teacher');
if ($studentRole === null || $teacherRole === null) {
    fwrite(STDERR, "Import database/schema.sql before seeding accounts.\n");
    exit(1);
}

$department = db()->query("SELECT id FROM departments WHERE code = 'CSE' LIMIT 1")->fetch();
$departmentId = $department ? (int) $department['id'] : null;

$student = ensure_demo_user([
    'role_id' => (int) $studentRole['id'],
    'full_name' => 'Diya Mathew',
    'email' => DEMO_STUDENT_EMAIL,
    'phone' => '9847012345',
    'approval_status' => 'not_required',
    'profile' => 'student',
    'college_name' => COLLEGE_NAME,
    'department_id' => $departmentId,
    'department_name' => 'Computer Science and Engineering',
    'course' => 'B.Tech Computer Science and Engineering',
    'year_of_study' => '3',
]);

$teacher = ensure_demo_user([
    'role_id' => (int) $teacherRole['id'],
    'full_name' => 'Anil George',
    'email' => DEMO_TEACHER_EMAIL,
    'phone' => '9847098765',
    'approval_status' => 'not_required',
    'profile' => 'teacher',
    'college_name' => COLLEGE_NAME,
    'department_id' => $departmentId,
    'department_name' => 'Computer Science and Engineering',
    'designation' => 'Associate Professor',
]);

$seedDirect = strtolower(str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: ''))
    === strtolower(str_replace('\\', '/', realpath(__FILE__) ?: ''));
if ($seedDirect) {
    echo "Demo student {$student}: " . DEMO_STUDENT_EMAIL . PHP_EOL;
    echo "Demo teacher {$teacher}: " . DEMO_TEACHER_EMAIL . PHP_EOL;
    echo "Password: " . DEMO_PASSWORD . PHP_EOL;
}
