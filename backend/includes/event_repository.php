<?php
declare(strict_types=1);

function event_stats(): array
{
    $pdo = db();
    $total = (int) $pdo->query('SELECT COUNT(*) FROM events WHERE is_published = 1')->fetchColumn();
    $active = (int) $pdo->query(
        'SELECT COUNT(*) FROM events
         WHERE is_published = 1
           AND starts_on <= CURDATE()
           AND COALESCE(ends_on, starts_on) >= CURDATE()'
    )->fetchColumn();
    $upcoming = (int) $pdo->query(
        'SELECT COUNT(*) FROM events
         WHERE is_published = 1 AND starts_on > CURDATE()'
    )->fetchColumn();
    $certificates = (int) $pdo->query('SELECT COUNT(*) FROM certificates')->fetchColumn();

    return [
        'total' => $total,
        'active' => $active,
        'upcoming' => $upcoming,
        'certificates' => $certificates,
    ];
}

function event_departments(): array
{
    $rows = db()->query(
        'SELECT DISTINCT department FROM events WHERE is_published = 1 ORDER BY department'
    )->fetchAll(PDO::FETCH_COLUMN);

    return array_values(array_filter($rows, static fn ($value): bool => is_string($value) && $value !== ''));
}

function event_categories(): array
{
    $rows = db()->query(
        'SELECT DISTINCT category FROM events WHERE is_published = 1 ORDER BY category'
    )->fetchAll(PDO::FETCH_COLUMN);

    return array_values(array_filter($rows, static fn ($value): bool => is_string($value) && $value !== ''));
}

function find_public_events(array $query, bool $showAll): array
{
    $sql = 'SELECT * FROM events WHERE is_published = 1 AND starts_on >= CURDATE()';
    $params = [];

    $term = trim((string) ($query['q'] ?? ''));
    $department = trim((string) ($query['department'] ?? ''));
    $category = trim((string) ($query['category'] ?? ''));
    $date = trim((string) ($query['date'] ?? ''));
    $track = trim((string) ($query['track'] ?? ''));

    if ($term !== '') {
        $sql .= ' AND title LIKE ?';
        $params[] = '%' . $term . '%';
    }
    if ($department !== '') {
        $sql .= ' AND department = ?';
        $params[] = $department;
    }
    if ($category !== '') {
        $sql .= ' AND category = ?';
        $params[] = $category;
    }
    if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $sql .= ' AND starts_on = ?';
        $params[] = $date;
    }
    $allowedTracks = ['technical', 'non_technical', 'workshop', 'seminar', 'cultural', 'sports'];
    if (in_array($track, $allowedTracks, true)) {
        $sql .= ' AND track = ?';
        $params[] = $track;
    }

    $sql .= ' ORDER BY starts_on ASC, title ASC';
    if (!$showAll) {
        $sql .= ' LIMIT 6';
    }

    $statement = db()->prepare($sql);
    $statement->execute($params);

    return $statement->fetchAll();
}

function ensure_event_management_schema(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    $ready = true;
    $pdo = db();
    $column = $pdo->query("SHOW COLUMNS FROM events LIKE 'created_by'")->fetch();
    if (!$column) {
        $pdo->exec('ALTER TABLE events ADD COLUMN created_by INT UNSIGNED NULL AFTER is_published');
    }
    foreach ([
        'sdg_goal' => 'ALTER TABLE events ADD COLUMN sdg_goal VARCHAR(80) NULL AFTER category',
        'end_time' => 'ALTER TABLE events ADD COLUMN end_time VARCHAR(40) NULL AFTER start_time',
    ] as $name => $sql) {
        $found = $pdo->query('SHOW COLUMNS FROM events LIKE ' . $pdo->quote($name))->fetch();
        if (!$found) {
            $pdo->exec($sql);
        }
    }
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS event_staff (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            event_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            role ENUM(\'owner\', \'coordinator\') NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_event_staff_role (event_id, user_id, role),
            KEY idx_event_staff_user (user_id, role)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
}

function event_span_days(string $start, ?string $end): int
{
    $startDate = date_create_immutable($start);
    $endDate = date_create_immutable(($end !== null && $end !== '') ? $end : $start);
    if (!$startDate || !$endDate) {
        return 1;
    }
    if ($endDate < $startDate) {
        return 1;
    }
    return (int) $startDate->diff($endDate)->days + 1;
}

function format_event_start(array $event): string
{
    $time = trim((string) ($event['start_time'] ?? ''));
    $date = (string) ($event['starts_on'] ?? '');
    return $time === '' ? $date : $date . ' @ ' . $time;
}

function public_event_record(string $slug): ?array
{
    ensure_event_management_schema();
    $statement = db()->prepare('SELECT * FROM events WHERE slug = ? AND is_published = 1 LIMIT 1');
    $statement->execute([$slug]);
    $event = $statement->fetch();
    if (!$event) {
        return null;
    }
    return [
        'slug' => $event['slug'],
        'title' => $event['title'],
        'category' => $event['category'],
        'department' => $event['department'],
        'date' => $event['starts_on'],
        'date_label' => $event['date_label'],
        'time' => $event['start_time'],
        'venue' => $event['venue'],
        'fee' => (int) $event['fee'],
        'tone' => $event['tone'] ?: 'navy',
        'summary' => $event['summary'],
        'about' => $event['about'],
    ];
}

function managed_event(int $id): ?array
{
    ensure_event_management_schema();
    $statement = db()->prepare('SELECT * FROM events WHERE id = ? LIMIT 1');
    $statement->execute([$id]);
    $event = $statement->fetch();
    return $event ?: null;
}

function managed_event_query(string $tab, int $userId, string $department, string $term): array
{
    $params = [];
    if ($tab === 'owner') {
        $where = "(e.created_by = ? OR EXISTS (SELECT 1 FROM event_staff s WHERE s.event_id = e.id AND s.user_id = ? AND s.role = 'owner'))";
        $params[] = $userId;
        $params[] = $userId;
    } elseif ($tab === 'coordinator') {
        $where = "EXISTS (SELECT 1 FROM event_staff s WHERE s.event_id = e.id AND s.user_id = ? AND s.role = 'coordinator')
            AND (e.created_by IS NULL OR e.created_by <> ?)
            AND NOT EXISTS (SELECT 1 FROM event_staff s WHERE s.event_id = e.id AND s.user_id = ? AND s.role = 'owner')";
        $params[] = $userId;
        $params[] = $userId;
        $params[] = $userId;
    } elseif ($tab === 'department') {
        $where = 'e.department = ?';
        $params[] = $department;
    } else {
        $where = "NOT EXISTS (SELECT 1 FROM event_staff s WHERE s.event_id = e.id AND s.user_id = ? AND s.role IN ('owner', 'coordinator'))";
        $params[] = $userId;
        if ($department !== '') {
            $where .= ' AND e.department <> ?';
            $params[] = $department;
        }
    }
    if ($term !== '') {
        $where .= ' AND e.title LIKE ?';
        $params[] = '%' . $term . '%';
    }
    return [$where, $params];
}

function managed_events(string $tab, int $userId, string $department, string $term, int $per, int $page): array
{
    ensure_event_management_schema();
    if ($tab === 'department' && $department === '') {
        return ['rows' => [], 'total' => 0];
    }
    [$where, $params] = managed_event_query($tab, $userId, $department, $term);
    $count = db()->prepare('SELECT COUNT(*) FROM events e WHERE ' . $where);
    $count->execute($params);
    $total = (int) $count->fetchColumn();
    $pages = max(1, (int) ceil($total / $per));
    $page = min($page, $pages);
    $offset = ($page - 1) * $per;
    $statement = db()->prepare(
        'SELECT e.* FROM events e WHERE ' . $where . ' ORDER BY e.starts_on DESC, e.title ASC LIMIT ' . $per . ' OFFSET ' . $offset
    );
    $statement->execute($params);
    return ['rows' => $statement->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
}

function event_type_options(): array
{
    return [
        'ACADEMIC PLANNING MEETING',
        'AITHRA - CLUB EVENTS (EXTERNAL)',
        'AITHRA - CLUB EVENTS (INTERNAL)',
        'AITHRA - DEPARTMENT EXTERNAL EVENTS',
        'AITHRA - DEPARTMENT INTERNAL EVENTS',
        'AITHRA - FUNZONE',
        'AITHRA - PROFESSIONAL SOCIETY EVENTS (EXTERNAL)',
        'AITHRA - PROFESSIONAL SOCIETY EVENTS (INTERNAL)',
        'AITHRA TECHFEST 2026 - EXTERNAL',
        'AITHRA TECHFEST 2026 - FUNZONE',
        'AITHRA TECHFEST 2026 - INTERNAL',
        'AITHRA TECHFEST 2026 - WORKSHOP',
        'ALUMNI ACTIVITIES',
        'AUDITS',
        'AWARENESS ACTIVITIES',
        'BUSINESS CONCLAVE',
        'CAMPUS ARCADE',
        'CAPACITY DEVELOPMENT ACTIVITIES',
        'CAREER COUNSELING SESSIONS',
        'CERTIFICATE COURSES',
        'CLUB ACTIVITIES',
        'CLUB REGISTRATION',
        'COMMUNITY ACTIVITIES',
        'COMMUNITY SERVICE PROJECTS',
        'CULTURAL PROGRAMS',
        'CURRICULUM ENRICHMENT ACTIVITIES',
        'ENROLLMENT PROGRAMS',
        'ENTREPRENEURSHIP INITIATIVES',
        'EXTENSION ACTIVITIES',
        'FACULTY DEVELOPMENT PROGRAMS (FDP)',
        'FIELD PROJECTS',
        'FIRST YEAR INDUCTION PROGRAM',
        'GUIDANCE FOR CAREER ENRICHMENT',
        'GUIDANCE FOR COMPETITIVE EXAMINATIONS',
        'HACKATHONS',
        'INDUSTRY VISITS',
        'INNOVATIVE TEACHING METHODS',
        'INTERNATIONAL CONFERENCE',
        'INTERNATIONAL SEMINAR',
        'INTERNSHIP',
        'MANAGEMENT DEVELOPMENT PROGRAMS (MDP)',
        'MENTORSHIP PROGRAMS',
        'MERIT DAY/AWARD DISTRIBUTION',
        'MOOC COURSES',
        'MOU COLLABORATION ACTIVITIES',
        'NATIONAL CADET CORPS (NCC)',
        'NATIONAL CONFERENCE',
        'NATIONAL SERVICE SCHEME(NSS)',
        'ONLINE WEBINARS',
        'OUTREACH PROGRAMS',
        'PROJECT CONTEST',
        'QUIZ COMPETITION',
        'RESEARCH COLLABORATIONS',
        'SCIENCE EXCURSION',
        'SEMINAR',
        'SKILL DEVELOPMENT PROGRAMS',
        'SKILLS ENHANCEMENT ACTIVITIES',
        'SOCIAL MEDIA CAMPAIGNS',
        'SPORTS PROGRAMS',
        'STUDENT DEVELOPMENT PROGRAMS (SDP)',
        'STUDENT EXCHANGE PROGRAMS',
        'STUDENTS\' COUNCIL',
        'SURVEYS',
        'TECH FEST',
        'TECHNICAL TALKS',
        'TRAINING PROGRAMS',
        'VALUE ADDED COURSES',
        'WORKSHOP',
    ];
}

function sdg_goal_options(): array
{
    return [
        'NO POVERTY',
        'ZERO HUNGER',
        'GOOD HEALTH AND WELL-BEING',
        'QUALITY EDUCATION',
        'GENDER EQUALITY',
        'CLEAN WATER AND SANITATION',
        'AFFORDABLE AND CLEAN ENERGY',
        'DECENT WORK AND ECONOMIC GROWTH',
        'INDUSTRY, INNOVATION AND INFRASTRUCTURE',
        'REDUCED INEQUALITY',
        'SUSTAINABLE CITIES AND COMMUNITIES',
        'RESPONSIBLE CONSUMPTION AND PRODUCTION',
        'CLIMATE ACTION',
        'LIFE BELOW WATER',
        'LIFE ON LAND',
        'PEACE, JUSTICE AND STRONG INSTITUTIONS',
        'PARTNERSHIPS FOR THE GOALS',
    ];
}

function track_for_event_type(string $type): string
{
    $name = strtoupper($type);
    if (str_contains($name, 'WORKSHOP')) {
        return 'workshop';
    }
    if (str_contains($name, 'SEMINAR') || str_contains($name, 'WEBINAR') || str_contains($name, 'CONFERENCE')) {
        return 'seminar';
    }
    if (str_contains($name, 'CULTURAL') || str_contains($name, 'FUNZONE')) {
        return 'cultural';
    }
    if (str_contains($name, 'SPORT')) {
        return 'sports';
    }
    if (str_contains($name, 'HACKATHON') || str_contains($name, 'TECHFEST') || str_contains($name, 'TECH FEST') || str_contains($name, 'TECHNICAL')) {
        return 'technical';
    }
    return 'non_technical';
}

function event_datetime_local(?string $date, ?string $time): string
{
    if ($date === null || $date === '') {
        return '';
    }
    $parsed = date_create_immutable(trim($date . ' ' . ($time ?? '')));
    return $parsed ? $parsed->format('Y-m-d\TH:i') : '';
}

function split_event_datetime(string $value): ?array
{
    $parsed = date_create_immutable($value);
    if (!$parsed) {
        return null;
    }
    return [
        'date' => $parsed->format('Y-m-d'),
        'time' => $parsed->format('g:i A'),
    ];
}

function save_managed_event(int $userId, array $input, ?int $id = null): array
{
    ensure_event_management_schema();
    if (isset($input['event_type']) || isset($input['event_from'])) {
        return save_console_event($userId, $input, $id);
    }
    $title = trim((string) ($input['title'] ?? ''));
    $category = trim((string) ($input['category'] ?? ''));
    $track = (string) ($input['track'] ?? '');
    $department = trim((string) ($input['department'] ?? ''));
    $starts = (string) ($input['starts_on'] ?? '');
    $ends = trim((string) ($input['ends_on'] ?? ''));
    $time = trim((string) ($input['start_time'] ?? ''));
    $venue = trim((string) ($input['venue'] ?? ''));
    $fee = trim((string) ($input['fee'] ?? '0'));
    $summary = trim((string) ($input['summary'] ?? ''));
    $about = trim((string) ($input['about'] ?? ''));
    $published = isset($input['is_published']) ? 1 : 0;
    $errors = [];
    $tracks = ['technical', 'non_technical', 'workshop', 'seminar', 'cultural', 'sports'];

    if ($title === '' || strlen($title) > 180) {
        $errors['title'] = 'Enter an event title.';
    }
    if ($category === '' || strlen($category) > 80) {
        $errors['category'] = 'Enter a category.';
    }
    if (!in_array($track, $tracks, true)) {
        $errors['track'] = 'Choose a track.';
    }
    if ($department === '' || strlen($department) > 160) {
        $errors['department'] = 'Choose a department.';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $starts)) {
        $errors['starts_on'] = 'Choose a start date.';
    }
    if ($ends !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ends)) {
        $errors['ends_on'] = 'Choose a valid end date.';
    } elseif ($ends !== '' && $starts !== '' && $ends < $starts) {
        $errors['ends_on'] = 'The end date cannot be before the start date.';
    }
    if ($time === '' || strlen($time) > 40) {
        $errors['start_time'] = 'Enter a start time.';
    }
    if ($venue === '' || strlen($venue) > 180) {
        $errors['venue'] = 'Enter a venue.';
    }
    if (!preg_match('/^\d+$/', $fee) || (int) $fee > 100000) {
        $errors['fee'] = 'Enter a fee of 0 or more.';
    }
    if ($summary === '' || strlen($summary) > 500) {
        $errors['summary'] = 'Enter a short summary.';
    }
    if ($about === '') {
        $errors['about'] = 'Describe the event.';
    }
    if ($errors) {
        return ['ok' => false, 'errors' => $errors];
    }

    $endsOn = $ends === '' ? $starts : $ends;
    $label = event_date_label($starts, $endsOn);
    $tone = 'navy';
    if ($id !== null) {
        $existing = managed_event($id);
        if ($existing === null) {
            return ['ok' => false, 'errors' => ['form' => 'That event could not be found.']];
        }
        $tone = (string) $existing['tone'];
        $statement = db()->prepare(
            'UPDATE events
             SET title = ?, category = ?, track = ?, department = ?, starts_on = ?, ends_on = ?, date_label = ?, start_time = ?, venue = ?, fee = ?, summary = ?, about = ?, is_published = ?
             WHERE id = ?'
        );
        $statement->execute([$title, $category, $track, $department, $starts, $endsOn, $label, $time, $venue, (int) $fee, $summary, $about, $published, $id]);
        return ['ok' => true, 'id' => $id];
    }

    $slug = unique_event_slug(event_slug($title));
    $statement = db()->prepare(
        'INSERT INTO events (slug, title, category, track, department, starts_on, ends_on, date_label, start_time, venue, fee, tone, summary, about, is_published, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $statement->execute([$slug, $title, $category, $track, $department, $starts, $endsOn, $label, $time, $venue, (int) $fee, $tone, $summary, $about, $published, $userId]);
    $newId = (int) db()->lastInsertId();
    $staff = db()->prepare("INSERT INTO event_staff (event_id, user_id, role) VALUES (?, ?, 'owner')");
    $staff->execute([$newId, $userId]);
    return ['ok' => true, 'id' => $newId];
}

function save_console_event(int $userId, array $input, ?int $id): array
{
    $title = trim((string) ($input['title'] ?? ''));
    $type = trim((string) ($input['event_type'] ?? ''));
    $goal = trim((string) ($input['sdg_goal'] ?? ''));
    $fromRaw = (string) ($input['event_from'] ?? '');
    $toRaw = (string) ($input['event_to'] ?? '');
    $from = split_event_datetime($fromRaw);
    $to = split_event_datetime($toRaw);
    $errors = [];

    if ($title === '' || strlen($title) > 180) {
        $errors['title'] = 'Enter an event title.';
    }
    if (!in_array($type, event_type_options(), true)) {
        $errors['event_type'] = 'Select an event type.';
    }
    if (!in_array($goal, sdg_goal_options(), true)) {
        $errors['sdg_goal'] = 'Select an SDG goal.';
    }
    if ($from === null) {
        $errors['event_from'] = 'Choose the event start.';
    }
    if ($to === null) {
        $errors['event_to'] = 'Choose the event end.';
    } elseif ($from !== null && $toRaw < $fromRaw) {
        $errors['event_to'] = 'The end cannot be before the start.';
    }
    if ($errors) {
        return ['ok' => false, 'errors' => $errors];
    }

    $profile = function_exists('teacher_profile') ? teacher_profile($userId) : null;
    $department = trim((string) ($profile['department_name'] ?? ''));
    if ($department === '') {
        $department = 'General';
    }
    $track = track_for_event_type($type);
    $label = event_date_label($from['date'], $to['date']);
    $summary = $type;
    $about = $type . '. SDG goal: ' . $goal . '.';

    if ($id !== null) {
        $existing = managed_event($id);
        if ($existing === null) {
            return ['ok' => false, 'errors' => ['form' => 'That event could not be found.']];
        }
        $statement = db()->prepare(
            'UPDATE events
             SET title = ?, category = ?, sdg_goal = ?, track = ?, starts_on = ?, ends_on = ?, date_label = ?, start_time = ?, end_time = ?
             WHERE id = ?'
        );
        $statement->execute([
            $title, $type, $goal, $track, $from['date'], $to['date'], $label, $from['time'], $to['time'], $id,
        ]);
        return ['ok' => true, 'id' => $id];
    }

    $slug = unique_event_slug(event_slug($title));
    $statement = db()->prepare(
        'INSERT INTO events (slug, title, category, sdg_goal, track, department, starts_on, ends_on, date_label, start_time, end_time, venue, fee, tone, summary, about, is_published, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, 1, ?)'
    );
    $statement->execute([
        $slug, $title, $type, $goal, $track, $department, $from['date'], $to['date'], $label,
        $from['time'], $to['time'], COLLEGE_NAME, 'navy', $summary, $about, $userId,
    ]);
    $newId = (int) db()->lastInsertId();
    $staff = db()->prepare("INSERT INTO event_staff (event_id, user_id, role) VALUES (?, ?, 'owner')");
    $staff->execute([$newId, $userId]);
    return ['ok' => true, 'id' => $newId];
}

function event_slug(string $title): string
{
    $slug = strtolower($title);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    $slug = trim($slug, '-');
    return substr($slug !== '' ? $slug : 'event', 0, 70);
}

function unique_event_slug(string $base): string
{
    $slug = $base;
    $number = 2;
    $statement = db()->prepare('SELECT id FROM events WHERE slug = ? LIMIT 1');
    while (true) {
        $statement->execute([$slug]);
        if (!$statement->fetch()) {
            return $slug;
        }
        $slug = substr($base, 0, 66) . '-' . $number;
        $number++;
    }
}

function event_date_label(string $start, string $end): string
{
    $startDate = date_create_immutable($start);
    $endDate = date_create_immutable($end);
    if (!$startDate || !$endDate || $start === $end) {
        return $startDate ? $startDate->format('j M Y') : $start;
    }
    if ($startDate->format('M Y') === $endDate->format('M Y')) {
        return $startDate->format('j') . '–' . $endDate->format('j M Y');
    }
    return $startDate->format('j M Y') . ' – ' . $endDate->format('j M Y');
}
