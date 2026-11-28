<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';

$user = require_student();
$pageTitle = 'Certificates';
$activeNav = 'certificates';
require dirname(__DIR__, 2) . '/backend/includes/dashboard_top.php';
render_upcoming_module('Certificates', 'Issued certificates, unique IDs, and downloads will appear in this section.');
require dirname(__DIR__, 2) . '/backend/includes/dashboard_bottom.php';
