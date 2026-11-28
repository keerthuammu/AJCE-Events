<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';
require_once dirname(__DIR__, 2) . '/backend/includes/event_repository.php';

$user = require_teacher();
$pageTitle = 'Certificates';
$activeNav = 'certificates';
require dirname(__DIR__, 2) . '/backend/includes/dashboard_top.php';
if (!teacher_is_approved($user)) {
    render_approval_wall();
    require dirname(__DIR__, 2) . '/backend/includes/dashboard_bottom.php';
    return;
}

$profile = teacher_profile((int) $user['id']);
$department = trim((string) ($profile['department_name'] ?? ''));
$events = [];
foreach (['owner' => 'Owner', 'coordinator' => 'Co-owner'] as $tab => $role) {
    $found = managed_events($tab, (int) $user['id'], $department, '', 50, 1);
    foreach ($found['rows'] as $row) {
        $events[(int) $row['id']] = ['title' => (string) $row['title'], 'role' => $role];
    }
}
render_flashes();
?>
<section class="panel manage-board">
    <div class="manage-head">
        <div>
            <h2>Certificate Design</h2>
            <p>Design a certificate for an event you own, or one where you are a co-owner.</p>
        </div>
    </div>
    <div class="manage-table-wrap">
        <table class="manage-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Event</th>
                    <th>Your role</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$events): ?>
                    <tr><td colspan="4">Create an event, then design its certificate here.</td></tr>
                <?php endif; ?>
                <?php $number = 0; ?>
                <?php foreach ($events as $eventId => $row): ?>
                    <?php $number++; ?>
                    <tr>
                        <td><?= $number ?></td>
                        <td><?= e($row['title']) ?></td>
                        <td><?= e($row['role']) ?></td>
                        <td><a class="doc-btn doc-btn-file" href="<?= e(url('frontend/teacher/certificate_design.php?id=' . $eventId)) ?>">Design</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require dirname(__DIR__, 2) . '/backend/includes/dashboard_bottom.php'; ?>
