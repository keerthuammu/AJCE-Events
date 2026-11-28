<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';
require_once dirname(__DIR__, 2) . '/backend/includes/event_editor.php';

$user = require_teacher();
$pageTitle = 'My Events';
$activeNav = 'my_events';
$registrations = student_registrations((int) $user['id']);
require dirname(__DIR__, 2) . '/backend/includes/dashboard_top.php';
if (!teacher_is_approved($user)) {
    render_approval_wall();
    require dirname(__DIR__, 2) . '/backend/includes/dashboard_bottom.php';
    return;
}
render_flashes();
?>
<section class="panel manage-board">
    <div class="manage-head">
        <div>
            <h2>My Events</h2>
            <p>Events you have registered for.</p>
        </div>
    </div>
    <div class="manage-table-wrap">
        <table class="manage-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Event</th>
                    <th>Date</th>
                    <th>Venue</th>
                    <th>Registered</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$registrations): ?>
                    <tr><td colspan="5">No registered events yet. Open an event and choose Click to Register.</td></tr>
                <?php endif; ?>
                <?php foreach ($registrations as $index => $row): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><a href="<?= e(url('frontend/public/event_details.php?slug=' . rawurlencode((string) $row['slug']))) ?>"><?= e((string) $row['title']) ?></a></td>
                        <td><?= e((string) $row['date_label']) ?></td>
                        <td><?= e((string) $row['venue']) ?></td>
                        <td><?= e(format_when((string) $row['registered_at'], 'd M Y, h:i A')) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require dirname(__DIR__, 2) . '/backend/includes/dashboard_bottom.php'; ?>
