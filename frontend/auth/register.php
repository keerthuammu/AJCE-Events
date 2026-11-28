<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';

$existing = current_user();
if ($existing) {
    redirect($existing['audience'] === 'teacher' ? 'frontend/teacher/dashboard.php' : 'frontend/student/dashboard.php');
}

$role = (($_POST['role'] ?? $_GET['role'] ?? '') === 'teacher') ? 'teacher' : ((isset($_POST['role']) || isset($_GET['role'])) ? 'student' : '');
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_valid()) {
        flash('error', 'That form expired. Please submit it again.');
    } else {
        $role = (($_POST['role'] ?? '') === 'teacher') ? 'teacher' : ((($_POST['role'] ?? '') === 'student') ? 'student' : '');
        if ($role === '') {
            $errors['role'] = 'Select whether you are a student or a teacher.';
        } else {
            $result = $role === 'teacher' ? register_external_teacher($_POST) : register_external_student($_POST);
            if ($result['ok']) {
                flash('success', 'Account created. Choose a password to finish signing up.');
                redirect($result['redirect']);
            }
            $errors = $result['errors'];
        }
    }
}

$pageTitle = 'Register';
$authHeading = 'Create an account';
$pageLead = 'Other-college students and teachers can register here';
require dirname(__DIR__, 2) . '/backend/includes/auth_open.php';
?>
<?php if (!empty($errors['form'])): ?>
    <div class="alert alert-danger"><?= e($errors['form']) ?></div>
<?php endif; ?>
<form class="stack-form" method="post" action="<?= e(url('frontend/auth/register.php')) ?>" data-register-form novalidate>
    <?= csrf_field() ?>

    <label class="field" for="role">
        <span>I am a</span>
        <select id="role" name="role" required data-role-select>
            <option value="">Select role</option>
            <option value="student" <?= $role === 'student' ? 'selected' : '' ?>>Student</option>
            <option value="teacher" <?= $role === 'teacher' ? 'selected' : '' ?>>Teacher / Faculty</option>
        </select>
        <?= field_error($errors, 'role') ?>
    </label>

    <div data-register-details <?= $role === '' ? 'hidden' : '' ?>>
        <label class="field" for="full_name">
            <span>Full name</span>
            <input id="full_name" name="full_name" required maxlength="120" autocomplete="name" value="<?= old('full_name') ?>">
            <?= field_error($errors, 'full_name') ?>
        </label>
        <label class="field" for="email">
            <span>Email address</span>
            <input id="email" name="email" type="email" required maxlength="190" autocomplete="email" value="<?= old('email') ?>" placeholder="you@college.edu">
            <?= field_error($errors, 'email') ?>
        </label>
        <label class="field" for="college_name">
            <span>College name</span>
            <input id="college_name" name="college_name" required maxlength="180" autocomplete="organization" value="<?= old('college_name') ?>">
            <?= field_error($errors, 'college_name') ?>
        </label>
        <label class="field" for="department_name">
            <span>Department</span>
            <input id="department_name" name="department_name" required maxlength="120" value="<?= old('department_name') ?>">
            <?= field_error($errors, 'department_name') ?>
        </label>

        <div data-role-fields="student" <?= $role === 'student' ? '' : 'hidden' ?>>
            <div class="split-fields">
                <label class="field" for="course">
                    <span>Course</span>
                    <input id="course" name="course" maxlength="120" value="<?= old('course') ?>" placeholder="B.Tech, BCA, M.Tech" <?= $role === 'student' ? '' : 'disabled' ?>>
                    <?= field_error($errors, 'course') ?>
                </label>
                <label class="field" for="year_of_study">
                    <span>Year of study</span>
                    <select id="year_of_study" name="year_of_study" <?= $role === 'student' ? '' : 'disabled' ?>>
                        <option value="">Select year</option>
                        <?php foreach (study_years() as $year): ?>
                            <option value="<?= e($year) ?>" <?= (($_POST['year_of_study'] ?? '') === $year) ? 'selected' : '' ?>><?= e($year) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error($errors, 'year_of_study') ?>
                </label>
            </div>
        </div>

        <div data-role-fields="teacher" <?= $role === 'teacher' ? '' : 'hidden' ?>>
            <label class="field" for="designation">
                <span>Designation</span>
                <select id="designation" name="designation" <?= $role === 'teacher' ? '' : 'disabled' ?>>
                    <option value="">Select designation</option>
                    <?php foreach (teacher_designations() as $designation): ?>
                        <option value="<?= e($designation) ?>" <?= (($_POST['designation'] ?? '') === $designation) ? 'selected' : '' ?>><?= e($designation) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'designation') ?>
            </label>
        </div>

        <label class="field" for="phone">
            <span>Phone number</span>
            <input id="phone" name="phone" type="tel" inputmode="numeric" required maxlength="16" autocomplete="tel" value="<?= old('phone') ?>" placeholder="10-digit mobile">
            <?= field_error($errors, 'phone') ?>
        </label>
        <button class="btn btn-brand btn-block" type="submit">Create account</button>
    </div>
</form>
<p class="auth-switch">Already registered? <a href="<?= e(url('frontend/auth/login.php')) ?>">Sign in</a></p>
<?php require dirname(__DIR__, 2) . '/backend/includes/auth_close.php'; ?>
