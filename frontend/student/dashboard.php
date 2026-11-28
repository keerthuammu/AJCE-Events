<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';
require_once dirname(__DIR__, 2) . '/backend/includes/sample_events.php';
require_once dirname(__DIR__, 2) . '/backend/includes/event_editor.php';

$user = require_student();
$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
$upcoming = filter_events(events_for_viewer(sample_events(), $user), ['date' => date('Y-m-d')]);
$preview = array_slice($upcoming, 0, 3);

require dirname(__DIR__, 2) . '/backend/includes/dashboard_top.php';
?>
<section class="welcome">
    <div>
        <p class="eyebrow">Student portal</p>
        <h2><?= e(greeting()) ?>, <?= e(first_name($user['full_name'])) ?>.</h2>
        <p>Your registrations, certificates, and payments will collect here. This release opens a secure account and a first look at campus events.</p>
    </div>
    <a class="btn btn-brand" href="<?= e(url('frontend/student/explore.php')) ?>">Explore events</a>
</section>

<section class="stat-grid">
    <article class="stat-card">
        <i class="bi bi-calendar2-week"></i>
        <strong>0</strong>
        <span>Total events</span>
        <small>Published records arrive with event management.</small>
    </article>
    <article class="stat-card">
        <i class="bi bi-sunrise"></i>
        <strong><?= count($upcoming) ?></strong>
        <span>Upcoming events</span>
        <small>Preview listings on the public site.</small>
    </article>
    <article class="stat-card">
        <i class="bi bi-journal-check"></i>
        <strong><?= count(student_registrations((int) $user['id'])) ?></strong>
        <span>Registered events</span>
        <small>Events you have applied for.</small>
    </article>
    <article class="stat-card">
        <i class="bi bi-award"></i>
        <strong>0</strong>
        <span>Certificates issued</span>
        <small>Certificate files are part of a later release.</small>
    </article>
</section>

<section class="dash-grid">
    <article class="panel">
        <header class="panel-head">
            <h3>Recent activity</h3>
        </header>
        <ul class="activity">
            <li><i class="bi bi-person-check"></i><span>Account ready <small><?= e(format_when($user['created_at'], 'd M Y, h:i A')) ?></small></span></li>
            <li><i class="bi bi-envelope-check"></i><span>Email verified <small><?= e(format_when($user['email_verified_at'], 'd M Y, h:i A')) ?></small></span></li>
            <li><i class="bi bi-box-arrow-in-right"></i><span>Latest sign-in <small><?= e(format_when($user['last_login_at'], 'd M Y, h:i A')) ?></small></span></li>
        </ul>
    </article>
    <article class="panel">
        <header class="panel-head">
            <h3>Coming up</h3>
            <a href="<?= e(url('frontend/public/events.php')) ?>">View all</a>
        </header>
        <div class="mini-list">
            <?php foreach ($preview as $event): ?>
                <a href="<?= e(url('frontend/public/event_details.php?slug=' . rawurlencode($event['slug']))) ?>">
                    <span class="dot tone-<?= e($event['tone']) ?>"></span>
                    <span>
                        <strong><?= e($event['title']) ?></strong>
                        <small><?= e($event['date_label']) ?> · <?= e($event['venue']) ?></small>
                    </span>
                    <em><?= e(event_fee_label($event)) ?></em>
                </a>
            <?php endforeach; ?>
        </div>
    </article>
    <article class="panel panel-wide">
        <header class="panel-head">
            <h3>Department snapshot</h3>
        </header>
        <div class="analytics-empty">
            <p>Department-wise event analytics will use live registrations. There is nothing to chart until events are published.</p>
            <div class="fake-bars" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></div>
        </div>
    </article>
</section>
<?php require dirname(__DIR__, 2) . '/backend/includes/dashboard_bottom.php'; ?>
