<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';

$user = require_student();
$profile = student_profile((int) $user['id']) ?? [];
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_valid()) {
        flash('error', 'That form expired. Please submit it again.');
    } else {
        $result = update_own_profile($user, $_POST);
        if ($result['ok']) {
            flash('success', 'Profile updated.');
            redirect('frontend/student/profile.php');
        }
        $errors = $result['errors'];
    }
}

$pageTitle = 'Profile';
$activeNav = 'profile';
$internal = (int) $user['is_internal'] === 1;
require dirname(__DIR__, 2) . '/backend/includes/dashboard_top.php';
?>
<section class="profile-layout">
    <article class="panel identity-card">
        <span class="avatar avatar-lg"><?= e(initials($user['full_name'])) ?></span>
        <h2><?= e($user['full_name']) ?></h2>
        <p><?= e($user['email']) ?></p>
        <ul class="meta-list">
            <li><span>Role</span><strong><?= e($user['role_name']) ?></strong></li>
            <li><span>College</span><strong><?= e((string) ($profile['college_name'] ?? COLLEGE_NAME)) ?></strong></li>
            <li><span>Department</span><strong><?= e((string) ($profile['department_name'] ?? 'Not set')) ?></strong></li>
            <li><span>Course</span><strong><?= e((string) ($profile['course'] ?? 'Not set')) ?></strong></li>
            <li><span>Year</span><strong><?= e((string) ($profile['year_of_study'] ?? 'Not set')) ?></strong></li>
            <li><span>Phone</span><strong><?= e((string) ($user['phone'] ?? 'Not set')) ?></strong></li>
            <li><span>Status</span><strong><?= e(ucfirst((string) $user['account_status'])) ?></strong></li>
        </ul>
    </article>
    <article class="panel">
        <header class="panel-head"><h3>Update profile</h3></header>
        <?php if ($internal): ?>
            <p class="lede">Your name and academic record come from the AJCE account list. You can update the phone number used by this portal.</p>
        <?php endif; ?>
        <form class="stack-form" method="post" action="<?= e(url('frontend/student/profile.php')) ?>">
            <?= csrf_field() ?>
            <?php if (!$internal): ?>
                <label class="field" for="full_name"><span>Full name</span>
                    <input id="full_name" name="full_name" required maxlength="120" value="<?= old('full_name', (string) $user['full_name']) ?>">
                    <?= field_error($errors, 'full_name') ?>
                </label>
                <label class="field" for="college_name"><span>College</span>
                    <input id="college_name" name="college_name" required maxlength="180" value="<?= old('college_name', (string) ($profile['college_name'] ?? '')) ?>">
                    <?= field_error($errors, 'college_name') ?>
                </label>
                <label class="field" for="department_name"><span>Department</span>
                    <input id="department_name" name="department_name" required maxlength="120" value="<?= old('department_name', (string) ($profile['department_name'] ?? '')) ?>">
                    <?= field_error($errors, 'department_name') ?>
                </label>
                <label class="field" for="course"><span>Course</span>
                    <input id="course" name="course" required maxlength="120" value="<?= old('course', (string) ($profile['course'] ?? '')) ?>">
                    <?= field_error($errors, 'course') ?>
                </label>
                <label class="field" for="year_of_study"><span>Year of study</span>
                    <select id="year_of_study" name="year_of_study">
                        <?php foreach (study_years() as $year): ?>
                            <?php $current = (string) ($_POST['year_of_study'] ?? ($profile['year_of_study'] ?? '')); ?>
                            <option value="<?= e($year) ?>" <?= $current === $year ? 'selected' : '' ?>><?= e($year) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error($errors, 'year_of_study') ?>
                </label>
            <?php endif; ?>
            <label class="field" for="phone"><span>Phone number</span>
                <input id="phone" name="phone" required maxlength="16" value="<?= old('phone', (string) ($user['phone'] ?? '')) ?>">
                <?= field_error($errors, 'phone') ?>
            </label>
            <button class="btn btn-brand" type="submit">Save changes</button>
        </form>
    </article>
</section>
<?php require dirname(__DIR__, 2) . '/backend/includes/dashboard_bottom.php'; ?>
