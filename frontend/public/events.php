<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';
require_login();
require_once dirname(__DIR__, 2) . '/backend/includes/sample_events.php';

$catalogue = events_for_viewer(sample_events(), current_user());
$events = filter_events($catalogue, $_GET);
$pageTitle = 'Events';
$navActive = 'events';
require dirname(__DIR__, 2) . '/backend/includes/header.php';
?>
<section class="page-intro">
    <p class="eyebrow">Public programme</p>
    <h1>Upcoming events</h1>
    <p>Search by name, or narrow the list by department, category, and date.</p>
</section>
<?php render_event_filters($catalogue, url('frontend/public/events.php')); ?>
<p class="result-count"><?= count($events) ?> event<?= count($events) === 1 ? '' : 's' ?></p>
<?php render_event_cards($events); ?>
<?php require dirname(__DIR__, 2) . '/backend/includes/footer.php'; ?>
