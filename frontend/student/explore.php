<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';
require_once dirname(__DIR__, 2) . '/backend/includes/sample_events.php';

$user = require_student();
$pageTitle = 'Events - Participation';
$activeNav = 'explore';
$contentClass = 'content-light';

require dirname(__DIR__, 2) . '/backend/includes/dashboard_top.php';
render_participate_board(
    events_for_viewer(sample_events(), $user),
    url('frontend/student/explore.php'),
    url('frontend/student/registrations.php'),
    'View My/Our Events'
);
require dirname(__DIR__, 2) . '/backend/includes/dashboard_bottom.php';
