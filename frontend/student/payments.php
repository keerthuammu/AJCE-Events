<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';

$user = require_student();
$pageTitle = 'Bills & Payments';
$activeNav = 'payments';
require dirname(__DIR__, 2) . '/backend/includes/dashboard_top.php';
render_upcoming_module('Bills and payments', 'Registration fees, payment status, and receipts will be kept here.');
require dirname(__DIR__, 2) . '/backend/includes/dashboard_bottom.php';
