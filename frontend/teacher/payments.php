<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';

$user = require_teacher();
$pageTitle = 'Bills & Payments';
$activeNav = 'payments';
require dirname(__DIR__, 2) . '/backend/includes/dashboard_top.php';
if (!teacher_is_approved($user)) {
    render_approval_wall();
} else {
    render_upcoming_module('Bills and payments', 'Fee records, payment status, and receipts will be kept here.');
}
require dirname(__DIR__, 2) . '/backend/includes/dashboard_bottom.php';
