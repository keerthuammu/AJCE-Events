<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';
require_once dirname(__DIR__, 2) . '/backend/includes/event_editor.php';

$user = require_teacher();
$id = (int) ($_GET['id'] ?? 0);
$event = event_editor_record($id);
if ($event === null) {
    flash('error', 'That event could not be found.');
    redirect('frontend/teacher/manage_events.php');
}

$pageTitle = 'Registered Students';
$activeNav = 'manage';
$students = event_registered_students($id);
require dirname(__DIR__, 2) . '/backend/includes/dashboard_top.php';
if (!teacher_is_approved($user)) {
    render_approval_wall();
    require dirname(__DIR__, 2) . '/backend/includes/dashboard_bottom.php';
    return;
}
?>
<section class="event-editor">
    <header class="editor-top">
        <div>
            <a class="text-link" href="<?= e(url('frontend/teacher/manage_events.php')) ?>"><i class="bi bi-arrow-left"></i> Add / Manage</a>
            <p>Events/<?= (int) $event['id'] ?></p>
            <h2><?= e((string) $event['title']) ?></h2>
        </div>
    </header>
    <section class="editor-card">
        <h3>Registered Students</h3>
        <table class="editor-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>College</th>
                    <th>Department</th>
                    <th>Category</th>
                    <th>Registered</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $index => $student): ?>
                    <?php
                    $registered = date_create_immutable((string) $student['registered_at']);
                    ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= e((string) $student['full_name']) ?></td>
                        <td><?= e((string) $student['email']) ?></td>
                        <td><?= e(trim((string) ($student['phone'] ?? '')) !== '' ? (string) $student['phone'] : '—') ?></td>
                        <td><?= e(trim((string) ($student['college_name'] ?? '')) !== '' ? (string) $student['college_name'] : '—') ?></td>
                        <td><?= e(trim((string) ($student['department_name'] ?? '')) !== '' ? (string) $student['department_name'] : '—') ?></td>
                        <td><?= e(trim((string) ($student['category_name'] ?? '')) !== '' ? (string) $student['category_name'] : '—') ?></td>
                        <td><?= e($registered ? $registered->format('M j, Y g:i A') : '—') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$students): ?>
                    <tr><td colspan="8">No students have registered for this event.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</section>
<?php require dirname(__DIR__, 2) . '/backend/includes/dashboard_bottom.php'; ?>
