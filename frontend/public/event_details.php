<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';
require_login();
require_once dirname(__DIR__, 2) . '/backend/includes/sample_events.php';
require_once dirname(__DIR__, 2) . '/backend/includes/event_editor.php';

$event = event_by_slug((string) ($_GET['slug'] ?? ''));
if ($event === null) {
    $event = public_event_record((string) ($_GET['slug'] ?? ''));
}
$viewer = current_user();
$explorePath = ($viewer['audience'] ?? '') === 'teacher'
    ? 'frontend/teacher/explore.php'
    : 'frontend/student/explore.php';
$applyRecord = $event ? event_registration_by_slug((string) $event['slug']) : null;
$registrationOpen = $applyRecord !== null && (int) $applyRecord['registration_open'] === 1;
$needsPayment = $applyRecord !== null && registration_requires_payment((int) $applyRecord['id']);
$blocked = $event !== null && is_other_college_student($viewer) && !event_open_to_other_colleges($event);
if (!$blocked && $event !== null && $applyRecord !== null && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {
    $slug = rawurlencode((string) $event['slug']);
    if (!csrf_valid()) {
        flash('error', 'That form expired. Please submit it again.');
    } elseif (!$registrationOpen) {
        flash('error', 'Registration is closed.');
    } elseif ($needsPayment) {
        redirect('frontend/public/event_payment.php?slug=' . $slug);
    } else {
        $problem = apply_for_event((int) $applyRecord['id'], (int) $viewer['id']);
        flash($problem === null ? 'success' : 'error', $problem ?? 'Registered successfully.');
    }
    redirect('frontend/public/event_details.php?slug=' . rawurlencode((string) $event['slug']));
}
$alreadyRegistered = $applyRecord !== null && student_is_registered((int) $applyRecord['id'], (int) $viewer['id']);
$pageTitle = $event['title'] ?? 'Event';
$navActive = 'events';
require dirname(__DIR__, 2) . '/backend/includes/header.php';

if ($event === null) {
    echo '<section class="page-intro"><h1>Event not found</h1><p>That event is not on the public programme.</p>';
    echo '<a class="btn btn-brand" href="' . e(url($explorePath)) . '">Back to events</a></section>';
    require dirname(__DIR__, 2) . '/backend/includes/footer.php';
    return;
}

if (is_other_college_student($viewer) && !event_open_to_other_colleges($event)) {
    echo '<section class="page-intro"><h1>Event not available</h1><p>This event is open to AJCE students only.</p>';
    echo '<a class="btn btn-brand" href="' . e(url($explorePath)) . '">Back to events</a></section>';
    require dirname(__DIR__, 2) . '/backend/includes/footer.php';
    return;
}
$related = array_slice(array_filter(
    events_for_viewer(sample_events(), $viewer),
    static fn (array $item): bool => $item['slug'] !== $event['slug'] && $item['department'] === $event['department']
), 0, 3);
?>
<article class="detail">
    <?php render_flashes(); ?>
    <a class="text-link back-link" href="<?= e(url($explorePath)) ?>"><i class="bi bi-arrow-left"></i> All events</a>
    <header class="detail-hero tone-<?= e($event['tone']) ?>">
        <p class="eyebrow"><?= e($event['category']) ?></p>
        <h1><?= e($event['title']) ?></h1>
        <p><?= e($event['summary']) ?></p>
    </header>
    <div class="detail-layout">
        <div class="detail-copy">
            <h2>About this event</h2>
            <p><?= e($event['about']) ?></p>
            <h2>More from this department</h2>
            <?php if ($related): ?>
                <div class="mini-list plain">
                    <?php foreach ($related as $item): ?>
                        <a href="<?= e(url('frontend/public/event_details.php?slug=' . rawurlencode($item['slug']))) ?>">
                            <span class="dot tone-<?= e($item['tone']) ?>"></span>
                            <span><strong><?= e($item['title']) ?></strong><small><?= e($item['date_label']) ?></small></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p>No other preview events from this department yet.</p>
            <?php endif; ?>
        </div>
        <aside class="detail-card">
            <ul>
                <li><span>Date</span><strong><?= e($event['date_label']) ?></strong></li>
                <li><span>Time</span><strong><?= e($event['time']) ?></strong></li>
                <li><span>Venue</span><strong><?= e($event['venue']) ?></strong></li>
                <li><span>Department</span><strong><?= e($event['department']) ?></strong></li>
                <li><span>Registration fee</span><strong><?= e($applyRecord ? registration_fee_label((int) $applyRecord['id'], $event) : event_fee_label($event)) ?></strong></li>
                <?php if ($applyRecord): ?>
                    <li><span>Registration</span><strong><?= $registrationOpen ? 'Open Registration' : 'Closed' ?></strong></li>
                <?php endif; ?>
            </ul>
            <?php if (!$applyRecord): ?>
                <button class="btn btn-brand btn-block" type="button" disabled>Registration opens soon</button>
            <?php elseif (!$registrationOpen): ?>
                <button class="btn btn-brand btn-block" type="button" disabled>Registration closed</button>
            <?php elseif ($alreadyRegistered): ?>
                <button class="btn btn-brand btn-block" type="button" disabled>Registered</button>
                <p class="fine">You are registered for this event.</p>
            <?php elseif ($needsPayment): ?>
                <a class="btn btn-brand btn-block" href="<?= e(url('frontend/public/event_payment.php?slug=' . rawurlencode((string) $event['slug']))) ?>">Click to Register</a>
            <?php else: ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <button class="btn btn-brand btn-block" type="submit">Click to Register</button>
                </form>
            <?php endif; ?>
        </aside>
    </div>
</article>
<?php require dirname(__DIR__, 2) . '/backend/includes/footer.php'; ?>
