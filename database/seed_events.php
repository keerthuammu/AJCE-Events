<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli' && !defined('ALLOW_WEB_INSTALL')) {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__) . '/backend/includes/sample_events.php';

$ranges = [
    'codesprint-2026' => '2026-12-19',
    'nakshatra-2027' => '2027-02-14',
];
$tracks = [
    'codesprint-2026' => 'technical',
    'research-colloquium' => 'seminar',
    'circuit-studio' => 'workshop',
    'green-campus' => 'seminar',
    'energy-audit' => 'workshop',
    'roboarena' => 'technical',
    'nakshatra-2027' => 'cultural',
    'bridge-challenge' => 'technical',
];

$insert = db()->prepare(
    'INSERT INTO events (slug, title, category, track, department, starts_on, ends_on, date_label, start_time, venue, fee, tone, summary, about, is_published)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
     ON DUPLICATE KEY UPDATE
        title = VALUES(title),
        category = VALUES(category),
        track = VALUES(track),
        department = VALUES(department),
        starts_on = VALUES(starts_on),
        ends_on = VALUES(ends_on),
        date_label = VALUES(date_label),
        start_time = VALUES(start_time),
        venue = VALUES(venue),
        fee = VALUES(fee),
        tone = VALUES(tone),
        summary = VALUES(summary),
        about = VALUES(about)'
);

foreach (sample_events() as $event) {
    $slug = $event['slug'];
    $insert->execute([
        $slug,
        $event['title'],
        $event['category'],
        $tracks[$slug] ?? 'non_technical',
        $event['department'],
        $event['date'],
        $ranges[$slug] ?? $event['date'],
        $event['date_label'],
        $event['time'],
        $event['venue'],
        (int) $event['fee'],
        $event['tone'],
        $event['summary'],
        $event['about'],
    ]);
    echo "Saved {$slug}\n";
}

echo "Event catalogue is ready.\n";
