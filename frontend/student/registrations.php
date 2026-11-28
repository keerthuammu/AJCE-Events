<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';
require_once dirname(__DIR__, 2) . '/backend/includes/event_editor.php';

$user = require_student();
$pageTitle = 'My Registrations';
$activeNav = 'registrations';
$registrations = student_registrations((int) $user['id']);
require dirname(__DIR__, 2) . '/backend/includes/dashboard_top.php';
render_flashes();
if (!$registrations) {
    render_upcoming_module('No registrations yet', 'Apply from an event page while registration is open. The events you join will be listed here.');
} else {
    echo '<section class="manage-board"><h2>My Registrations</h2><div class="manage-table-wrap"><table class="manage-table"><thead><tr><th>Event</th><th>Date</th><th>Venue</th></tr></thead><tbody>';
    foreach ($registrations as $row) {
        echo '<tr><td><a href="' . e(url('frontend/public/event_details.php?slug=' . rawurlencode((string) $row['slug']))) . '">' . e((string) $row['title']) . '</a></td>';
        echo '<td>' . e((string) $row['date_label']) . '</td><td>' . e((string) $row['venue']) . '</td></tr>';
    }
    echo '</tbody></table></div></section>';
}
require dirname(__DIR__, 2) . '/backend/includes/dashboard_bottom.php';
