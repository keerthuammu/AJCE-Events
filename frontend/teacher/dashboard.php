<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';
require_once dirname(__DIR__, 2) . '/backend/includes/sample_events.php';

$user = require_teacher();
$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
$upcoming = filter_events(sample_events(), ['date' => date('Y-m-d')]);
$preview = array_slice($upcoming, 0, 3);

require dirname(__DIR__, 2) . '/backend/includes/dashboard_top.php';
?>
<section class="welcome">
    <div>
        <p class="eyebrow">Teacher portal</p>
        <h2><?= e(greeting()) ?>, <?= e(first_name($user['full_name'])) ?>.</h2>
        <p>Event publishing, student registrations, certificates, and reports will live in this workspace. This release secures the account and shows the layout.</p>
    </div>
    <a class="btn btn-brand" href="<?= e(url('frontend/teacher/explore.php')) ?>">Explore events</a>
</section>

<section class="stat-grid">
    <article class="stat-card">
        <i class="bi bi-calendar2-week"></i>
        <strong>0</strong>
        <span>Total events</span>
        <small>Your published events will be counted here.</small>
    </article>
    <article class="stat-card">
        <i class="bi bi-sunrise"></i>
        <strong><?= count($upcoming) ?></strong>
        <span>Upcoming events</span>
        <small>Preview listings currently shown to visitors.</small>
    </article>
    <article class="stat-card">
        <i class="bi bi-people"></i>
        <strong>0</strong>
        <span>Student registrations</span>
        <small>Registration records open in the next module.</small>
    </article>
    <article class="stat-card">
        <i class="bi bi-award"></i>
        <strong>0</strong>
        <span>Certificates issued</span>
        <small>Certificate generation comes later.</small>
    </article>
</section>

<section class="dash-grid">
    <article class="panel">
        <header class="panel-head"><h3>Recent activity</h3></header>
        <ul class="activity">
            <li><i class="bi bi-person-check"></i><span>Account ready <small><?= e(format_when($user['created_at'], 'd M Y, h:i A')) ?></small></span></li>
            <li><i class="bi bi-envelope-check"></i><span>Email verified <small><?= e(format_when($user['email_verified_at'], 'd M Y, h:i A')) ?></small></span></li>
            <li><i class="bi bi-patch-check"></i><span>Approval <small><?= e(ucwords(str_replace('_', ' ', $user['approval_status']))) ?></small></span></li>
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
                        <small><?= e($event['date_label']) ?> · <?= e($event['department']) ?></small>
                    </span>
                    <em><?= e(event_fee_label($event)) ?></em>
                </a>
            <?php endforeach; ?>
        </div>
    </article>
    <article class="panel panel-wide">
        <header class="panel-head"><h3>Department snapshot</h3></header>
        <div class="analytics-empty">
            <p>Department reports will compare events, participation, and certificates. The chart stays empty until those records exist.</p>
            <div class="fake-bars" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></div>
        </div>
    </article>
</section>
<?php require dirname(__DIR__, 2) . '/backend/includes/dashboard_bottom.php'; ?>
