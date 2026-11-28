<?php
declare(strict_types=1);

function role_by_slug(string $slug): ?array
{
    $statement = db()->prepare('SELECT * FROM user_roles WHERE slug = ? LIMIT 1');
    $statement->execute([$slug]);
    $role = $statement->fetch();
    return $role ?: null;
}

function find_user_by_email(string $email): ?array
{
    $statement = db()->prepare(
        'SELECT u.*, r.slug AS role_slug, r.audience, r.is_internal, r.name AS role_name
         FROM users u
         INNER JOIN user_roles r ON r.id = u.role_id
         WHERE u.email = ?
         LIMIT 1'
    );
    $statement->execute([normalize_email($email)]);
    $user = $statement->fetch();
    return $user ?: null;
}

function find_user_by_id(int $userId): ?array
{
    $statement = db()->prepare(
        'SELECT u.*, r.slug AS role_slug, r.audience, r.is_internal, r.name AS role_name
         FROM users u
         INNER JOIN user_roles r ON r.id = u.role_id
         WHERE u.id = ?
         LIMIT 1'
    );
    $statement->execute([$userId]);
    $user = $statement->fetch();
    return $user ?: null;
}

function student_profile(int $userId): ?array
{
    $statement = db()->prepare('SELECT * FROM student_profiles WHERE user_id = ? LIMIT 1');
    $statement->execute([$userId]);
    $profile = $statement->fetch();
    return $profile ?: null;
}

function teacher_profile(int $userId): ?array
{
    $statement = db()->prepare('SELECT * FROM teacher_profiles WHERE user_id = ? LIMIT 1');
    $statement->execute([$userId]);
    $profile = $statement->fetch();
    return $profile ?: null;
}

function login_user(array $user, string $password): void
{
    if (!headers_sent()) {
        session_regenerate_id(true);
    }
    $_SESSION['user_id'] = (int) $user['id'];
    clear_login_failures();
    unset($_SESSION['dev_otp'], $_SESSION['dev_reset_link'], $_SESSION['reset_step']);

    if ($password !== '' && password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $rehash = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $rehash->execute([password_hash($password, PASSWORD_DEFAULT), (int) $user['id']]);
    }

    $touch = db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
    $touch->execute([(int) $user['id']]);
}

function verify_firebase_id_token(string $idToken): ?array
{
    $idToken = trim($idToken);
    if ($idToken === '') {
        return null;
    }

    $url = 'https://identitytoolkit.googleapis.com/v1/accounts:lookup?key=' . rawurlencode(FIREBASE_API_KEY);
    $payload = json_encode(['idToken' => $idToken], JSON_UNESCAPED_SLASHES);
    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\nAccept: application/json\r\n",
            'content' => $payload,
            'timeout' => 12,
            'ignore_errors' => true,
        ],
    ]);
    $raw = @file_get_contents($url, false, $context);
    if ($raw === false || $raw === '') {
        return null;
    }
    $data = json_decode($raw, true);
    if (!is_array($data) || empty($data['users'][0]) || !is_array($data['users'][0])) {
        return null;
    }
    $user = $data['users'][0];
    $email = normalize_email((string) ($user['email'] ?? ''));
    if ($email === '' || empty($user['emailVerified'])) {
        return null;
    }
    return [
        'email' => $email,
        'name' => (string) ($user['displayName'] ?? ''),
        'provider' => (string) ($user['providerUserInfo'][0]['providerId'] ?? ''),
    ];
}

function attempt_social_login(string $email, string $name, string $provider): array
{
    $email = normalize_email($email);
    $name = trim($name);
    $provider = strtolower(trim($provider));
    if (!is_valid_email($email) || !is_institutional_email($email)) {
        return ['ok' => false, 'error' => 'Google / Microsoft sign-in is for official AJCE emails only. Other colleges should register and use Other college login.'];
    }
    if (!in_array($provider, ['google', 'microsoft'], true)) {
        return ['ok' => false, 'error' => 'Unsupported sign-in provider.'];
    }
    if ($name === '') {
        $name = strtoupper(explode('@', $email)[0] ?? 'AJCE User');
    } else {
        $name = strtoupper($name);
    }

    $user = find_user_by_email($email);
    if ($user === null) {
        // Faculty commonly use @amaljyothi.ac.in; students use @*.ajce.in / @ajce.in.
        $roleSlug = str_ends_with($email, '@amaljyothi.ac.in') ? 'intra_teacher' : 'intra_student';
        $role = role_by_slug($roleSlug) ?? role_by_slug('intra_student');
        if ($role === null) {
            return ['ok' => false, 'error' => 'AJCE roles are missing. Import database/schema.sql.'];
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $statement = $pdo->prepare(
                "INSERT INTO users (role_id, full_name, email, phone, password_hash, account_status, approval_status, email_verified_at)
                 VALUES (?, ?, ?, NULL, ?, 'active', 'not_required', NOW())"
            );
            $statement->execute([
                (int) $role['id'],
                $name,
                $email,
                password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
            ]);
            $userId = (int) $pdo->lastInsertId();
            if (($role['audience'] ?? '') === 'teacher') {
                $profile = $pdo->prepare(
                    'INSERT INTO teacher_profiles (user_id, college_name, department_name, designation)
                     VALUES (?, ?, ?, ?)'
                );
                $profile->execute([$userId, COLLEGE_NAME, 'AJCE', 'Faculty']);
            } else {
                $profile = $pdo->prepare(
                    'INSERT INTO student_profiles (user_id, college_name, department_name, course, year_of_study)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $profile->execute([$userId, COLLEGE_NAME, 'AJCE', 'AJCE', '']);
            }
            $pdo->commit();
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $user = find_user_by_email($email);
            if ($user === null) {
                throw $exception;
            }
        }
        $user = find_user_by_email($email);
    }

    if ($user === null) {
        return ['ok' => false, 'error' => 'Unable to create or find your AJCE account.'];
    }
    if ($user['account_status'] === 'suspended') {
        return ['ok' => false, 'error' => 'This account is suspended. Contact the event office.'];
    }
    if ((int) $user['is_internal'] !== 1) {
        return ['ok' => false, 'error' => 'This email is registered as other-college. Use Other college login.'];
    }

    if ($user['email_verified_at'] === null || $user['account_status'] !== 'active') {
        $activate = db()->prepare("UPDATE users SET email_verified_at = COALESCE(email_verified_at, NOW()), account_status = 'active', full_name = COALESCE(NULLIF(full_name, ''), ?) WHERE id = ?");
        $activate->execute([$name, (int) $user['id']]);
        $user = find_user_by_email($email) ?? $user;
    }

    login_user($user, '');
    $target = $user['audience'] === 'teacher' ? 'frontend/teacher/dashboard.php' : 'frontend/student/dashboard.php';
    return ['ok' => true, 'redirect' => $target, 'provider' => $provider];
}

function attempt_login(string $email, string $password, string $origin): array
{
    $locked = login_locked_seconds();
    if ($locked > 0) {
        $minutes = (int) ceil($locked / 60);
        return [
            'ok' => false,
            'code' => 'locked',
            'error' => 'Too many sign-in attempts. Try again in ' . $minutes . ' minute' . ($minutes === 1 ? '' : 's') . '.',
        ];
    }

    $email = normalize_email($email);
    if (!is_valid_email($email) || $password === '') {
        register_login_failure();
        return ['ok' => false, 'code' => 'invalid', 'error' => 'Enter a valid email address and password.'];
    }

    $institutional = is_institutional_email($email);
    if ($origin === 'internal' && !$institutional) {
        return ['ok' => false, 'code' => 'wrong_portal', 'error' => 'AES login accepts only an official college email address.'];
    }
    if ($origin === 'external' && $institutional) {
        return ['ok' => false, 'code' => 'wrong_portal', 'error' => 'Official AJCE emails use AES login, not other-college login.'];
    }

    $user = find_user_by_email($email);
    if ($origin === 'internal' && $user === null) {
        register_login_failure();
        return [
            'ok' => false,
            'code' => 'not_authorized',
            'error' => 'This official email is not on the authorized AJCE list. Contact the event office to provision the account.',
        ];
    }

    if ($user === null || !password_verify($password, $user['password_hash'])) {
        register_login_failure();
        return ['ok' => false, 'code' => 'invalid', 'error' => 'The email or password is incorrect.'];
    }

    if ((int) $user['is_internal'] === 1 && $origin !== 'internal') {
        return ['ok' => false, 'code' => 'wrong_portal', 'error' => 'This is an AJCE account. Switch to AES login.'];
    }
    if ((int) $user['is_internal'] === 0 && $origin !== 'external') {
        return ['ok' => false, 'code' => 'wrong_portal', 'error' => 'This account belongs to another college. Switch to other-college login.'];
    }
    if ($user['account_status'] === 'suspended') {
        return ['ok' => false, 'code' => 'suspended', 'error' => 'This account is suspended. Contact the event office.'];
    }
    if ($user['email_verified_at'] === null || $user['account_status'] !== 'active') {
        $activate = db()->prepare("UPDATE users SET email_verified_at = COALESCE(email_verified_at, NOW()), account_status = 'active' WHERE id = ?");
        $activate->execute([(int) $user['id']]);
        $user = find_user_by_email($email) ?? $user;
    }

    login_user($user, $password);
    $target = $user['audience'] === 'teacher' ? 'frontend/teacher/dashboard.php' : 'frontend/student/dashboard.php';
    return ['ok' => true, 'redirect' => $target];
}

function issue_registration_code(int $userId, string $email): void
{
    $otp = make_otp();
    $delete = db()->prepare("DELETE FROM email_verifications WHERE user_id = ? AND purpose = 'registration' AND verified_at IS NULL");
    $delete->execute([$userId]);

    $minutes = (int) OTP_TTL_MINUTES;
    $insert = db()->prepare(
        "INSERT INTO email_verifications (user_id, email, otp_hash, purpose, expires_at)
         VALUES (?, ?, ?, 'registration', DATE_ADD(NOW(), INTERVAL {$minutes} MINUTE))"
    );
    $insert->execute([$userId, $email, password_hash($otp, PASSWORD_DEFAULT)]);

    $body = "Your AJCE Events verification code is {$otp}.\r\nIt expires in " . OTP_TTL_MINUTES . " minutes.\r\n\r\nIf you did not create an account, you can ignore this message.";
    send_app_mail($email, 'Your AJCE Events verification code', $body);
    remember_dev_code($email, $otp);
    mark_otp_sent();
    $_SESSION['pending_email'] = $email;
}

function register_external_student(array $input): array
{
    $name = trim((string) ($input['full_name'] ?? ''));
    $email = normalize_email((string) ($input['email'] ?? ''));
    $college = trim((string) ($input['college_name'] ?? ''));
    $department = trim((string) ($input['department_name'] ?? ''));
    $course = trim((string) ($input['course'] ?? ''));
    $year = trim((string) ($input['year_of_study'] ?? ''));
    $phone = clean_phone((string) ($input['phone'] ?? ''));
    $errors = validate_external_identity($name, $email, $college, $phone);

    if ($department === '' || strlen($department) > 120) {
        $errors['department_name'] = 'Enter your department.';
    }
    if ($course === '' || strlen($course) > 120) {
        $errors['course'] = 'Enter your course.';
    }
    if (!in_array($year, study_years(), true)) {
        $errors['year_of_study'] = 'Select your year of study.';
    }
    if ($errors) {
        return ['ok' => false, 'errors' => $errors];
    }

    $existing = find_user_by_email($email);
    if ($existing) {
        return ['ok' => false, 'errors' => ['email' => 'An account with this email already exists. Sign in instead.']];
    }

    $role = role_by_slug('inter_student');
    if ($role === null) {
        return ['ok' => false, 'errors' => ['form' => 'The database is missing student roles. Import database/schema.sql.']];
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();
        $statement = $pdo->prepare(
            "INSERT INTO users (role_id, full_name, email, phone, password_hash, account_status, approval_status, email_verified_at)
             VALUES (?, ?, ?, ?, ?, 'active', 'not_required', NOW())"
        );
        // Placeholder hash — user chooses a real password on the next step.
        $statement->execute([(int) $role['id'], $name, $email, $phone, password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]);
        $userId = (int) $pdo->lastInsertId();
        $profile = $pdo->prepare(
            'INSERT INTO student_profiles (user_id, college_name, department_name, course, year_of_study)
             VALUES (?, ?, ?, ?, ?)'
        );
        $profile->execute([$userId, $college, $department, $course, $year]);
        $pdo->commit();
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
            return ['ok' => false, 'errors' => ['email' => 'An account with this email already exists. Sign in instead.']];
        }
        throw $exception;
    }

    $token = issue_password_setup_token($userId, $email);
    return ['ok' => true, 'redirect' => 'frontend/auth/reset_password.php?token=' . urlencode($token) . '&setup=1'];
}

function register_external_teacher(array $input): array
{
    $name = trim((string) ($input['full_name'] ?? ''));
    $email = normalize_email((string) ($input['email'] ?? ''));
    $college = trim((string) ($input['college_name'] ?? ''));
    $department = trim((string) ($input['department_name'] ?? ''));
    $designation = trim((string) ($input['designation'] ?? ''));
    $phone = clean_phone((string) ($input['phone'] ?? ''));
    $errors = validate_external_identity($name, $email, $college, $phone);

    if ($department === '' || strlen($department) > 120) {
        $errors['department_name'] = 'Enter your department.';
    }
    if (!in_array($designation, teacher_designations(), true)) {
        $errors['designation'] = 'Select your designation.';
    }
    if ($errors) {
        return ['ok' => false, 'errors' => $errors];
    }

    $existing = find_user_by_email($email);
    if ($existing) {
        return ['ok' => false, 'errors' => ['email' => 'An account with this email already exists. Sign in instead.']];
    }

    $role = role_by_slug('external_teacher');
    if ($role === null) {
        return ['ok' => false, 'errors' => ['form' => 'The database is missing teacher roles. Import database/schema.sql.']];
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();
        $statement = $pdo->prepare(
            "INSERT INTO users (role_id, full_name, email, phone, password_hash, account_status, approval_status, email_verified_at)
             VALUES (?, ?, ?, ?, ?, 'active', 'pending', NOW())"
        );
        $statement->execute([(int) $role['id'], $name, $email, $phone, password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]);
        $userId = (int) $pdo->lastInsertId();
        $profile = $pdo->prepare(
            'INSERT INTO teacher_profiles (user_id, college_name, department_name, designation)
             VALUES (?, ?, ?, ?)'
        );
        $profile->execute([$userId, $college, $department, $designation]);
        $pdo->commit();
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
            return ['ok' => false, 'errors' => ['email' => 'An account with this email already exists. Sign in instead.']];
        }
        throw $exception;
    }

    $token = issue_password_setup_token($userId, $email);
    return ['ok' => true, 'redirect' => 'frontend/auth/reset_password.php?token=' . urlencode($token) . '&setup=1'];
}

function issue_password_setup_token(int $userId, string $email): string
{
    $token = bin2hex(random_bytes(32));
    $otp = make_otp();
    $delete = db()->prepare('DELETE FROM password_resets WHERE user_id = ? AND used_at IS NULL');
    $delete->execute([$userId]);
    $minutes = (int) RESET_TTL_MINUTES;
    $insert = db()->prepare(
        "INSERT INTO password_resets (user_id, email, token_hash, otp_hash, expires_at)
         VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL {$minutes} MINUTE))"
    );
    $insert->execute([
        $userId,
        normalize_email($email),
        hash('sha256', $token),
        password_hash($otp, PASSWORD_DEFAULT),
    ]);
    return $token;
}

function validate_external_identity(string $name, string $email, string $college, string $phone): array
{
    $errors = [];
    if (!is_valid_person_name($name)) {
        $errors['full_name'] = 'Enter your full name, using at least 3 characters.';
    }
    if (!is_valid_email($email)) {
        $errors['email'] = 'Enter a valid email address.';
    } elseif (is_institutional_email($email)) {
        $errors['email'] = 'Official AJCE emails cannot self-register. Use AJCE sign-in.';
    }
    if ($college === '' || strlen($college) > 180) {
        $errors['college_name'] = 'Enter your college name.';
    } elseif (looks_like_ajce($college)) {
        $errors['college_name'] = 'Amal Jyothi members use official AJCE sign-in and cannot self-register.';
    }
    if (!is_valid_phone($phone)) {
        $errors['phone'] = 'Enter a valid 10-digit phone number.';
    }
    return $errors;
}

function verify_email_otp(string $email, string $otp): array
{
    $email = normalize_email($email);
    $otp = preg_replace('/\D+/', '', $otp) ?? '';
    if (!is_valid_email($email) || strlen($otp) !== 6) {
        return ['ok' => false, 'error' => 'Enter the email address and the 6-digit code.'];
    }

    $user = find_user_by_email($email);
    if ($user === null) {
        return ['ok' => false, 'error' => 'No pending registration was found for that email.'];
    }
    if ($user['email_verified_at'] !== null && $user['account_status'] === 'active') {
        return ['ok' => true, 'already' => true, 'audience' => $user['audience']];
    }

    $statement = db()->prepare(
        "SELECT * FROM email_verifications
         WHERE user_id = ? AND purpose = 'registration' AND verified_at IS NULL
         ORDER BY id DESC
         LIMIT 1"
    );
    $statement->execute([(int) $user['id']]);
    $row = $statement->fetch();
    if (!$row) {
        return ['ok' => false, 'error' => 'Request a new verification code.'];
    }
    if (strtotime((string) $row['expires_at']) < time()) {
        return ['ok' => false, 'error' => 'That code has expired. Request a new one.'];
    }
    if ((int) $row['attempts'] >= OTP_MAX_ATTEMPTS) {
        return ['ok' => false, 'error' => 'Too many incorrect attempts. Request a new code.'];
    }
    if (!password_verify($otp, $row['otp_hash'])) {
        $attempts = db()->prepare('UPDATE email_verifications SET attempts = attempts + 1 WHERE id = ?');
        $attempts->execute([(int) $row['id']]);
        return ['ok' => false, 'error' => 'That code is incorrect.'];
    }

    $mark = db()->prepare('UPDATE email_verifications SET verified_at = NOW() WHERE id = ?');
    $mark->execute([(int) $row['id']]);
    $activate = db()->prepare("UPDATE users SET email_verified_at = NOW(), account_status = 'active' WHERE id = ?");
    $activate->execute([(int) $user['id']]);
    unset($_SESSION['dev_otp'], $_SESSION['pending_email']);
    return ['ok' => true, 'audience' => $user['audience']];
}

function resend_registration_code(string $email): string
{
    $email = normalize_email($email);
    $generic = 'If a pending registration exists for that email, a new code has been sent.';
    if (!is_valid_email($email)) {
        return 'Enter the email address used during registration.';
    }
    if (otp_resend_wait() > 0) {
        return 'Wait ' . otp_resend_wait() . ' seconds before requesting another code.';
    }

    $user = find_user_by_email($email);
    if ($user && $user['email_verified_at'] === null && (int) $user['is_internal'] === 0) {
        issue_registration_code((int) $user['id'], $email);
    }
    return $generic;
}

function request_password_reset(string $email): void
{
    $email = normalize_email($email);
    $user = is_valid_email($email) ? find_user_by_email($email) : null;
    if ($user === null || $user['account_status'] !== 'active' || $user['email_verified_at'] === null) {
        return;
    }

    $otp = make_otp();
    $token = bin2hex(random_bytes(32));
    $delete = db()->prepare('DELETE FROM password_resets WHERE user_id = ? AND used_at IS NULL');
    $delete->execute([(int) $user['id']]);
    $minutes = (int) RESET_TTL_MINUTES;
    $insert = db()->prepare(
        "INSERT INTO password_resets (user_id, email, token_hash, otp_hash, expires_at)
         VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL {$minutes} MINUTE))"
    );
    $insert->execute([
        (int) $user['id'],
        $email,
        hash('sha256', $token),
        password_hash($otp, PASSWORD_DEFAULT),
    ]);

    $link = absolute_url('frontend/auth/reset_password.php?token=' . $token);
    $body = "Your AJCE Events password reset code is {$otp}.\r\n"
        . 'It expires in ' . RESET_TTL_MINUTES . " minutes.\r\n\r\n"
        . "You can also open this link:\r\n{$link}\r\n\r\n"
        . "This changes the event portal password only. It does not change an AES college password.";
    send_app_mail($email, 'Reset your AJCE Events password', $body);
    remember_dev_code($email, $otp, $link);
    mark_otp_sent();
}

function reset_password_with_otp(string $email, string $otp, string $password, string $confirm): array
{
    $email = normalize_email($email);
    $otp = preg_replace('/\D+/', '', $otp) ?? '';
    if (!is_valid_email($email) || strlen($otp) !== 6) {
        return ['ok' => false, 'error' => 'Enter the 6-digit code from your email.'];
    }

    $user = find_user_by_email($email);
    $statement = db()->prepare(
        'SELECT * FROM password_resets WHERE email = ? AND used_at IS NULL ORDER BY id DESC LIMIT 1'
    );
    $statement->execute([$email]);
    $row = $statement->fetch();
    if ($user === null || !$row || strtotime((string) $row['expires_at']) < time()) {
        return ['ok' => false, 'error' => 'That reset code is invalid or has expired.'];
    }
    if ((int) $row['attempts'] >= OTP_MAX_ATTEMPTS) {
        return ['ok' => false, 'error' => 'Too many incorrect attempts. Request a new code.'];
    }
    if (!password_verify($otp, $row['otp_hash'])) {
        $attempts = db()->prepare('UPDATE password_resets SET attempts = attempts + 1 WHERE id = ?');
        $attempts->execute([(int) $row['id']]);
        return ['ok' => false, 'error' => 'That reset code is incorrect.'];
    }

    $updated = apply_new_password((int) $user['id'], $password, $confirm);
    if (!$updated['ok']) {
        return $updated;
    }
    $used = db()->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?');
    $used->execute([(int) $row['id']]);
    return ['ok' => true];
}

function find_reset_by_token(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    $statement = db()->prepare(
        'SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL ORDER BY id DESC LIMIT 1'
    );
    $statement->execute([hash('sha256', $token)]);
    $row = $statement->fetch();
    if (!$row || strtotime((string) $row['expires_at']) < time()) {
        return null;
    }
    return $row;
}

function reset_password_with_token(string $token, string $password, string $confirm): array
{
    $row = find_reset_by_token($token);
    if ($row === null) {
        return ['ok' => false, 'error' => 'This reset link is invalid or has expired.'];
    }
    $updated = apply_new_password((int) $row['user_id'], $password, $confirm);
    if (!$updated['ok']) {
        return $updated;
    }
    $used = db()->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL');
    $used->execute([(int) $row['user_id']]);
    return ['ok' => true];
}

function apply_new_password(int $userId, string $password, string $confirm): array
{
    $error = password_errors($password)[0] ?? null;
    if ($error !== null) {
        return ['ok' => false, 'error' => $error];
    }
    if ($password !== $confirm) {
        return ['ok' => false, 'error' => 'Passwords do not match.'];
    }
    $statement = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    $statement->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
    return ['ok' => true];
}

function update_own_profile(array $user, array $input): array
{
    $phone = clean_phone((string) ($input['phone'] ?? ''));
    $errors = [];
    if (!is_valid_phone($phone)) {
        $errors['phone'] = 'Enter a valid 10-digit phone number.';
    }

    $isInternal = (int) $user['is_internal'] === 1;
    $name = $isInternal ? (string) $user['full_name'] : trim((string) ($input['full_name'] ?? ''));
    if (!$isInternal && !is_valid_person_name($name)) {
        $errors['full_name'] = 'Enter your full name.';
    }

    $college = trim((string) ($input['college_name'] ?? ''));
    $department = trim((string) ($input['department_name'] ?? ''));
    $course = trim((string) ($input['course'] ?? ''));
    $year = trim((string) ($input['year_of_study'] ?? ''));
    $designation = trim((string) ($input['designation'] ?? ''));

    if (!$isInternal) {
        if ($college === '' || strlen($college) > 180 || looks_like_ajce($college)) {
            $errors['college_name'] = 'Enter the name of your college.';
        }
        if ($department === '' || strlen($department) > 120) {
            $errors['department_name'] = 'Enter your department.';
        }
        if ($user['audience'] === 'student') {
            if ($course === '' || strlen($course) > 120) {
                $errors['course'] = 'Enter your course.';
            }
            if (!in_array($year, study_years(), true)) {
                $errors['year_of_study'] = 'Select your year of study.';
            }
        } elseif (!in_array($designation, teacher_designations(), true)) {
            $errors['designation'] = 'Select your designation.';
        }
    }

    if ($errors) {
        return ['ok' => false, 'errors' => $errors];
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $statement = $pdo->prepare('UPDATE users SET full_name = ?, phone = ? WHERE id = ?');
        $statement->execute([$name, $phone, (int) $user['id']]);
        if ($user['audience'] === 'student' && !$isInternal) {
            $profile = $pdo->prepare(
                'UPDATE student_profiles
                 SET college_name = ?, department_name = ?, course = ?, year_of_study = ?
                 WHERE user_id = ?'
            );
            $profile->execute([$college, $department, $course, $year, (int) $user['id']]);
        } elseif ($user['audience'] === 'teacher' && !$isInternal) {
            $profile = $pdo->prepare(
                'UPDATE teacher_profiles
                 SET college_name = ?, department_name = ?, designation = ?
                 WHERE user_id = ?'
            );
            $profile->execute([$college, $department, $designation, (int) $user['id']]);
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    return ['ok' => true, 'errors' => []];
}
