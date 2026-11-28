<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';
require_once dirname(__DIR__, 2) . '/backend/includes/event_repository.php';

$user = require_teacher();
if (!teacher_is_approved($user)) {
    redirect('frontend/teacher/manage_events.php');
}

$tabs = ['owner', 'coordinator', 'department', 'other'];
$tab = (string) ($_GET['tab'] ?? 'department');
if (!in_array($tab, $tabs, true)) {
    $tab = 'department';
}
$term = trim((string) ($_GET['q'] ?? ''));
$profile = teacher_profile((int) $user['id']);
$department = trim((string) ($profile['department_name'] ?? ''));
$result = managed_events($tab, (int) $user['id'], $department, $term, 500, 1);

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="ajce-event-report.csv"');
$out = fopen('php://output', 'wb');
if ($out === false) {
    exit;
}
fputcsv($out, ['#', 'Title', 'Starting Date', 'Days']);
foreach ($result['rows'] as $index => $event) {
    $days = event_span_days((string) $event['starts_on'], $event['ends_on'] !== null ? (string) $event['ends_on'] : null);
    fputcsv($out, [
        $index + 1,
        $event['title'],
        format_event_start($event),
        $days . ($days === 1 ? ' Day' : ' Days'),
    ]);
}
fclose($out);
