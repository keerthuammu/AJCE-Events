<?php
declare(strict_types=1);

function sample_events(): array
{
    return [
        [
            'slug' => 'codesprint-2026',
            'title' => 'CodeSprint 2026',
            'category' => 'Hackathon',
            'department' => 'Computer Science and Engineering',
            'date' => '2026-12-18',
            'date_label' => '18–19 Dec 2026',
            'time' => '9:00 AM',
            'ends_on' => '2026-12-19',
            'end_time' => '6:00 PM',
            'venue' => 'CSE Block, Innovation Lab',
            'fee' => 150,
            'tone' => 'clay',
            'featured' => true,
            'summary' => 'A 24-hour build sprint for web, AI, and campus-problem teams. Open to AJCE and visiting students.',
            'about' => 'CodeSprint brings student teams together for a day and a night of building. Mentors from the department will be in the lab, and the closing review is open to visiting faculty. Teams of three or four can hold a place once registration opens.',
        ],
        [
            'slug' => 'research-colloquium',
            'title' => 'Winter Research Colloquium',
            'category' => 'Seminar',
            'department' => 'Master of Business Administration',
            'date' => '2026-12-16',
            'date_label' => '16 Dec 2026',
            'time' => '10:00 AM',
            'ends_on' => '2026-12-16',
            'end_time' => '1:00 PM',
            'venue' => 'MBA Seminar Hall',
            'fee' => 0,
            'tone' => 'navy',
            'featured' => false,
            'summary' => 'Short research talks by students and invited faculty, followed by an open discussion.',
            'about' => 'The colloquium is a public academic morning. Speakers have twelve minutes each, with time kept for questions. Visiting teachers are welcome to attend and, in a later release, to propose a talk.',
        ],
        [
            'slug' => 'circuit-studio',
            'title' => 'Circuit Studio Workshop',
            'category' => 'Workshop',
            'department' => 'Electronics and Communication Engineering',
            'date' => '2027-01-08',
            'date_label' => '8 Jan 2027',
            'time' => '9:30 AM',
            'ends_on' => '2027-01-08',
            'end_time' => '4:30 PM',
            'venue' => 'ECE Circuits Lab',
            'fee' => 100,
            'tone' => 'teal',
            'featured' => true,
            'summary' => 'A hands-on studio on sensors, prototyping boards, and clean lab practice.',
            'about' => 'Participants work in pairs through three guided builds. The lab provides boards and components for the day. Bring a notebook. Seats are limited once registration opens.',
        ],
        [
            'slug' => 'green-campus',
            'title' => 'Green Campus Seminar',
            'category' => 'Seminar',
            'department' => 'Civil Engineering',
            'date' => '2027-01-22',
            'date_label' => '22 Jan 2027',
            'time' => '2:00 PM',
            'ends_on' => '2027-01-22',
            'end_time' => '5:00 PM',
            'venue' => 'Civil Conference Room',
            'fee' => 0,
            'tone' => 'forest',
            'featured' => false,
            'summary' => 'An afternoon on water, waste, and low-energy campus design.',
            'about' => 'Faculty and final-year students share current campus projects. The seminar is free to attend and does not require a team.',
        ],
        [
            'slug' => 'energy-audit',
            'title' => 'Energy Audit Studio',
            'category' => 'Workshop',
            'department' => 'Electrical and Electronics Engineering',
            'date' => '2027-01-28',
            'date_label' => '28 Jan 2027',
            'time' => '9:30 AM',
            'ends_on' => '2027-01-28',
            'end_time' => '4:00 PM',
            'venue' => 'EEE Machines Lab',
            'fee' => 80,
            'tone' => 'gold',
            'featured' => false,
            'summary' => 'Learn to read a small building the way an energy auditor does.',
            'about' => 'The studio walks through measurement, a simple audit sheet, and how to present a finding. It is aimed at undergraduate students and visiting faculty who want the method, not a product pitch.',
        ],
        [
            'slug' => 'roboarena',
            'title' => 'RoboArena',
            'category' => 'Competition',
            'department' => 'Mechanical Engineering',
            'date' => '2027-02-05',
            'date_label' => '5 Feb 2027',
            'time' => '8:30 AM',
            'ends_on' => '2027-02-05',
            'end_time' => '5:00 PM',
            'venue' => 'Mechanical Workshop Yard',
            'fee' => 250,
            'tone' => 'wine',
            'featured' => true,
            'summary' => 'A one-day robot challenge with a published arena and a strict safety check.',
            'about' => 'Teams arrive with their own machine, pass a safety inspection, and run the published course. Rules will be attached to the event record when event management opens. Spectators can attend without a team fee.',
        ],
        [
            'slug' => 'nakshatra-2027',
            'title' => 'Nakshatra 2027',
            'category' => 'Cultural Fest',
            'department' => 'Student Affairs',
            'date' => '2027-02-12',
            'date_label' => '12–14 Feb 2027',
            'time' => '4:00 PM',
            'ends_on' => '2027-02-14',
            'end_time' => '10:00 PM',
            'venue' => 'Main Auditorium and campus grounds',
            'fee' => 200,
            'tone' => 'clay',
            'featured' => true,
            'summary' => 'The college arts fest, with stage events, off-stage events, and guest nights.',
            'about' => 'Nakshatra is the public cultural weekend of the college. Event cards here are a preview of the public site. Schedules, passes, and registration will be managed in the event module.',
        ],
        [
            'slug' => 'bridge-challenge',
            'title' => 'Bridge Design Challenge',
            'category' => 'Competition',
            'department' => 'Civil Engineering',
            'date' => '2027-03-19',
            'date_label' => '19 Mar 2027',
            'time' => '10:00 AM',
            'ends_on' => '2027-03-19',
            'end_time' => '4:00 PM',
            'venue' => 'Civil Structures Lab',
            'fee' => 120,
            'tone' => 'navy',
            'featured' => false,
            'summary' => 'Design, build, and load-test a span with a shared material kit.',
            'about' => 'Each team receives the same kit and the same span. The score combines the load carried and the clarity of the design note. Visiting college teams will be able to enter when registration opens.',
        ],
    ];
}

function event_counts(array $events, ?string $today = null): array
{
    $today = $today ?? date('Y-m-d');
    $active = 0;
    $upcoming = 0;
    $past = 0;
    foreach ($events as $event) {
        $date = (string) $event['date'];
        if ($date < $today) {
            $past++;
        } elseif ($date > $today) {
            $upcoming++;
        } else {
            $active++;
        }
    }

    return [
        'total' => count($events),
        'active' => $active,
        'upcoming' => $upcoming,
        'past' => $past,
    ];
}

function event_by_slug(string $slug): ?array
{
    foreach (sample_events() as $event) {
        if ($event['slug'] === $slug) {
            return $event;
        }
    }
    return null;
}

function filter_events(array $events, array $query): array
{
    $term = strtolower(trim((string) ($query['q'] ?? '')));
    $department = trim((string) ($query['department'] ?? ''));
    $category = trim((string) ($query['category'] ?? ''));
    $date = trim((string) ($query['date'] ?? ''));

    $filtered = array_values(array_filter($events, static function (array $event) use ($term, $department, $category, $date): bool {
        if ($term !== '' && !str_contains(strtolower($event['title'] . ' ' . $event['venue']), $term)) {
            return false;
        }
        if ($department !== '' && $event['department'] !== $department) {
            return false;
        }
        if ($category !== '' && $event['category'] !== $category) {
            return false;
        }
        if ($date !== '' && $event['date'] < $date) {
            return false;
        }
        return true;
    }));

    usort($filtered, static function (array $left, array $right): int {
        return strcmp($left['date'], $right['date']);
    });
    return $filtered;
}

function event_fee_label(array $event): string
{
    return (int) $event['fee'] === 0 ? 'Free' : '₹' . number_format((int) $event['fee']);
}

function event_choices(array $events, string $key): array
{
    $values = [];
    foreach ($events as $event) {
        $values[$event[$key]] = $event[$key];
    }
    $values = array_values($values);
    sort($values);
    return $values;
}

function render_event_filters(array $events, string $action): void
{
    $q = (string) ($_GET['q'] ?? '');
    $department = (string) ($_GET['department'] ?? '');
    $category = (string) ($_GET['category'] ?? '');
    $date = (string) ($_GET['date'] ?? '');

    echo '<form class="filter-bar" method="get" action="' . e($action) . '">';
    echo '<label class="filter-search"><span class="visually-hidden">Search by event name</span>';
    echo '<i class="bi bi-search"></i>';
    echo '<input type="search" name="q" value="' . e($q) . '" placeholder="Search by event name" maxlength="120">';
    echo '</label>';
    echo '<label><span>Department</span><select name="department">';
    echo '<option value="">All departments</option>';
    foreach (event_choices($events, 'department') as $option) {
        $selected = $department === $option ? ' selected' : '';
        echo '<option value="' . e($option) . '"' . $selected . '>' . e($option) . '</option>';
    }
    echo '</select></label>';
    echo '<label><span>Category</span><select name="category">';
    echo '<option value="">All categories</option>';
    foreach (event_choices($events, 'category') as $option) {
        $selected = $category === $option ? ' selected' : '';
        echo '<option value="' . e($option) . '"' . $selected . '>' . e($option) . '</option>';
    }
    echo '</select></label>';
    echo '<label><span>On or after</span><input type="date" name="date" value="' . e($date) . '"></label>';
    echo '<button class="btn btn-brand" type="submit">Apply</button>';
    echo '<a class="btn btn-quiet" href="' . e($action) . '">Reset</a>';
    echo '</form>';
}

function event_posters(): array
{
    static $posters = null;
    if ($posters !== null) {
        return $posters;
    }
    $posters = [];
    try {
        require_once __DIR__ . '/event_editor.php';
        ensure_event_editor_schema();
        $rows = db()->query('SELECT slug, poster_path FROM events WHERE poster_path IS NOT NULL AND poster_path <> ""')->fetchAll();
        foreach ($rows as $row) {
            $posters[(string) $row['slug']] = (string) $row['poster_path'];
        }
    } catch (Throwable $exception) {
        $posters = [];
    }
    return $posters;
}

function render_poster_card(array $event): void
{
    $slug = (string) $event['slug'];
    $href = url('frontend/public/event_details.php?slug=' . rawurlencode($slug));
    $share = absolute_url('frontend/public/event_details.php?slug=' . rawurlencode($slug));
    $poster = event_posters()[$slug] ?? '';
    $start = event_moment((string) $event['date'], '00:00:00', '00:00:00');
    echo '<article class="poster-card">';
    echo '<a class="poster-media tone-' . e((string) $event['tone']) . '" href="' . e($href) . '">';
    if ($poster !== '') {
        echo '<img src="' . e(url($poster)) . '" alt="">';
    }
    echo '<span class="poster-fee">' . e(event_fee_label($event)) . '</span>';
    echo '</a>';
    echo '<div class="poster-tools">';
    echo '<button type="button" data-event-share="' . e($share) . '" data-share-title="' . e((string) $event['title']) . '" aria-label="Share ' . e((string) $event['title']) . '"><i class="bi bi-box-arrow-up"></i></button>';
    echo '<button type="button" data-event-save="' . e($slug) . '" aria-pressed="false" aria-label="Save ' . e((string) $event['title']) . '"><i class="bi bi-heart"></i></button>';
    echo '</div>';
    echo '<a class="poster-meta" href="' . e($href) . '">';
    echo '<span class="poster-date"><small>' . e(strtoupper($start->format('M'))) . '</small><strong>' . e($start->format('j')) . '</strong></span>';
    echo '<span class="poster-text"><strong>' . e((string) $event['title']) . '</strong><em>' . e((string) $event['venue']) . '</em></span>';
    echo '</a></article>';
}

function render_poster_card_script(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    echo '<script>';
    echo 'document.querySelectorAll("[data-event-share]").forEach(function (button) {';
    echo 'button.addEventListener("click", function (event) {';
    echo 'event.preventDefault(); event.stopPropagation();';
    echo 'var link = button.getAttribute("data-event-share") || "";';
    echo 'var title = button.getAttribute("data-share-title") || "Event";';
    echo 'if (navigator.share) { navigator.share({ title: title, url: link }).catch(function () {}); return; }';
    echo 'if (navigator.clipboard) { navigator.clipboard.writeText(link).then(function () { button.setAttribute("title", "Link copied"); }); }';
    echo '});});';
    echo 'var savedKey = "ajce-saved-events";';
    echo 'function savedEvents() { try { return JSON.parse(localStorage.getItem(savedKey) || "[]"); } catch (error) { return []; } }';
    echo 'document.querySelectorAll("[data-event-save]").forEach(function (button) {';
    echo 'var slug = button.getAttribute("data-event-save") || "";';
    echo 'var icon = button.querySelector("i");';
    echo 'function paint(on) { button.classList.toggle("is-saved", on); button.setAttribute("aria-pressed", on ? "true" : "false"); if (icon) { icon.className = on ? "bi bi-heart-fill" : "bi bi-heart"; } }';
    echo 'paint(savedEvents().indexOf(slug) !== -1);';
    echo 'button.addEventListener("click", function (event) {';
    echo 'event.preventDefault(); event.stopPropagation();';
    echo 'var list = savedEvents().filter(function (item) { return item !== slug; });';
    echo 'if (button.getAttribute("aria-pressed") !== "true") { list.push(slug); }';
    echo 'localStorage.setItem(savedKey, JSON.stringify(list));';
    echo 'paint(list.indexOf(slug) !== -1);';
    echo '});});';
    echo '</script>';
}

function render_event_cards(array $events): void
{
    if (!$events) {
        echo '<section class="module-empty"><span class="empty-mark"><i class="bi bi-search"></i></span>';
        echo '<h2>No events match</h2><p>Try another name, department, category, or date.</p></section>';
        return;
    }

    echo '<div class="event-grid">';
    foreach ($events as $event) {
        render_poster_card($event);
    }
    echo '</div>';
    render_poster_card_script();
}

function event_moment(string $date, string $time, string $fallback): DateTimeImmutable
{
    $time = trim($time);
    $moment = date_create_immutable(trim($date . ' ' . ($time !== '' ? $time : $fallback)));
    return $moment instanceof DateTimeImmutable ? $moment : new DateTimeImmutable('now');
}

function event_bounds(array $event): array
{
    $start = event_moment((string) $event['date'], (string) ($event['time'] ?? ''), '00:00:00');
    $endDate = trim((string) ($event['ends_on'] ?? ''));
    if ($endDate === '') {
        $endDate = (string) $event['date'];
    }
    $end = event_moment($endDate, (string) ($event['end_time'] ?? ''), '23:59:59');
    if ($end < $start) {
        $end = $start->setTime(23, 59, 59);
    }
    return [$start, $end];
}

function event_timing_group(array $event, ?DateTimeImmutable $now = null): string
{
    $now = $now ?? new DateTimeImmutable('now');
    [$start, $end] = event_bounds($event);
    if ($now > $end) {
        return 'past';
    }
    if ($now < $start) {
        return 'active';
    }
    return 'present';
}

function event_track_mark(array $event): string
{
    $category = strtolower((string) $event['category']);
    if (str_contains($category, 'cultural') || str_contains($category, 'sport') || str_contains($category, 'fest')) {
        return 'NT';
    }
    return 'T';
}

function event_when_label(array $event): string
{
    [$start, $end] = event_bounds($event);
    $startLabel = $start->format('M j, Y g:i A');
    $endTime = trim((string) ($event['end_time'] ?? ''));
    if ($endTime === '' && trim((string) ($event['ends_on'] ?? '')) === '') {
        return $startLabel;
    }
    return $startLabel . ' to ' . $end->format('M j, Y g:i A');
}

function is_other_college_student(?array $user): bool
{
    return $user !== null && ($user['role_slug'] ?? '') === 'inter_student';
}

function event_audience_types(): array
{
    static $types = null;
    if ($types !== null) {
        return $types;
    }
    $types = [];
    try {
        require_once __DIR__ . '/event_editor.php';
        ensure_event_editor_schema();
        $rows = db()->query('SELECT slug, participant_type FROM events')->fetchAll();
        foreach ($rows as $row) {
            $types[(string) $row['slug']] = (string) ($row['participant_type'] ?: 'Both');
        }
    } catch (Throwable $exception) {
        $types = [];
    }

    return $types;
}

function event_open_to_other_colleges(array $event): bool
{
    $type = event_audience_types()[(string) ($event['slug'] ?? '')] ?? 'Both';

    return $type === 'Both' || $type === 'External participants';
}

function events_for_viewer(array $events, ?array $user): array
{
    if (!is_other_college_student($user)) {
        return $events;
    }

    return array_values(array_filter($events, 'event_open_to_other_colleges'));
}

function render_participate_board(array $events, string $action, string $mineHref, string $mineLabel): void
{
    $now = new DateTimeImmutable('now');
    $requested = (string) ($_GET['group'] ?? '');
    $groups = ['active' => 'Active Events', 'present' => 'Present Events', 'past' => 'Past Events'];
    if (!isset($groups[$requested])) {
        $requested = 'past';
        foreach (['active', 'present', 'past'] as $key) {
            foreach ($events as $event) {
                if (event_timing_group($event, $now) === $key) {
                    $requested = $key;
                    break 2;
                }
            }
        }
    }

    $visible = array_values(array_filter($events, static function (array $event) use ($requested, $now): bool {
        return event_timing_group($event, $now) === $requested;
    }));
    usort($visible, static function (array $left, array $right) use ($requested): int {
        [$leftStart] = event_bounds($left);
        [$rightStart] = event_bounds($right);
        $order = $leftStart <=> $rightStart;
        return $requested === 'past' ? -$order : $order;
    });

    echo '<section class="participate">';
    echo '<header class="participate-head">';
    echo '<h2>View &amp; Enrol Events</h2>';
    echo '<a class="btn btn-create" href="' . e($mineHref) . '">' . e($mineLabel) . '</a>';
    echo '</header>';
    echo '<nav class="participate-tabs" aria-label="Event timing">';
    foreach ($groups as $key => $label) {
        $class = $key === $requested ? ' class="is-active"' : '';
        echo '<a' . $class . ' href="' . e($action . '?group=' . $key) . '">' . e($label) . '</a>';
    }
    echo '</nav>';

    if (!$visible) {
        echo '<p class="participate-empty">No events in this list.</p></section>';
        return;
    }

    echo '<div class="participate-grid">';
    foreach ($visible as $event) {
        render_poster_card($event);
    }
    echo '</div></section>';
    render_poster_card_script();
}
