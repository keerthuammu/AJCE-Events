<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';

$user = require_teacher();
$pageTitle = 'Student Registrations';
$activeNav = 'registrations';
require dirname(__DIR__, 2) . '/backend/includes/dashboard_top.php';
if (!teacher_is_approved($user)) {
    render_approval_wall();
} else {
    render_upcoming_module('Student registrations', 'Participant lists and registration status will be managed here.');
}
require dirname(__DIR__, 2) . '/backend/includes/dashboard_bottom.php';
