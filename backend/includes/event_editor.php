<?php
declare(strict_types=1);

require_once __DIR__ . '/event_repository.php';

function ensure_event_editor_schema(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    ensure_event_management_schema();
    $ready = true;
    $pdo = db();
    $columns = [
        'reg_from' => 'ALTER TABLE events ADD COLUMN reg_from DATETIME NULL AFTER end_time',
        'reg_to' => 'ALTER TABLE events ADD COLUMN reg_to DATETIME NULL AFTER reg_from',
        'organized_by' => 'ALTER TABLE events ADD COLUMN organized_by VARCHAR(180) NULL AFTER venue',
        'sponsors' => 'ALTER TABLE events ADD COLUMN sponsors VARCHAR(180) NULL AFTER organized_by',
        'partners' => 'ALTER TABLE events ADD COLUMN partners VARCHAR(180) NULL AFTER sponsors',
        'participant_limit' => 'ALTER TABLE events ADD COLUMN participant_limit INT UNSIGNED NULL AFTER fee',
        'participant_type' => "ALTER TABLE events ADD COLUMN participant_type VARCHAR(40) NOT NULL DEFAULT 'Both' AFTER participant_limit",
        'registration_open' => 'ALTER TABLE events ADD COLUMN registration_open TINYINT(1) NOT NULL DEFAULT 1 AFTER participant_limit',
        'event_mode' => "ALTER TABLE events ADD COLUMN event_mode VARCHAR(20) NOT NULL DEFAULT 'Offline' AFTER registration_open",
        'verification_required' => 'ALTER TABLE events ADD COLUMN verification_required TINYINT(1) NOT NULL DEFAULT 0 AFTER event_mode',
        'feedback_rule' => "ALTER TABLE events ADD COLUMN feedback_rule VARCHAR(40) NOT NULL DEFAULT 'Not Mandatory' AFTER verification_required",
        'attendance_rule' => "ALTER TABLE events ADD COLUMN attendance_rule VARCHAR(40) NOT NULL DEFAULT 'Not Mandatory' AFTER feedback_rule",
        'expected_outcome' => 'ALTER TABLE events ADD COLUMN expected_outcome VARCHAR(500) NULL AFTER attendance_rule',
        'poster_path' => 'ALTER TABLE events ADD COLUMN poster_path VARCHAR(255) NULL AFTER expected_outcome',
    ];
    foreach ($columns as $name => $sql) {
        $found = $pdo->query('SHOW COLUMNS FROM events LIKE ' . $pdo->quote($name))->fetch();
        if (!$found) {
            $pdo->exec($sql);
        }
    }
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS event_coordinators (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            event_id INT UNSIGNED NOT NULL,
            full_name VARCHAR(120) NOT NULL,
            email VARCHAR(180) NOT NULL,
            phone VARCHAR(30) NOT NULL DEFAULT "",
            PRIMARY KEY (id),
            KEY idx_event_coordinators_event (event_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    sync_event_coowner_access();
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS event_certificate_templates (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            event_id INT UNSIGNED NOT NULL,
            template_name VARCHAR(160) NOT NULL,
            PRIMARY KEY (id),
            KEY idx_event_templates_event (event_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $templateFile = $pdo->query("SHOW COLUMNS FROM event_certificate_templates LIKE 'template_path'")->fetch();
    if (!$templateFile) {
        $pdo->exec('ALTER TABLE event_certificate_templates ADD COLUMN template_path VARCHAR(255) NULL AFTER template_name');
    }
    $templateCaption = $pdo->query("SHOW COLUMNS FROM event_certificate_templates LIKE 'caption'")->fetch();
    if (!$templateCaption) {
        $pdo->exec("ALTER TABLE event_certificate_templates ADD COLUMN caption VARCHAR(200) NOT NULL DEFAULT '' AFTER template_name");
        $pdo->exec("UPDATE event_certificate_templates SET caption = CONCAT('CERTIFICATE OF ', UPPER(template_name)) WHERE caption = ''");
    }
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS event_certificate_designs (
            event_id INT UNSIGNED NOT NULL,
            frame_path VARCHAR(255) NULL,
            layout_json TEXT NULL,
            PRIMARY KEY (event_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS event_participation_categories (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            event_id INT UNSIGNED NOT NULL,
            category_name VARCHAR(80) NOT NULL,
            fee INT UNSIGNED NOT NULL DEFAULT 0,
            capacity INT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            KEY idx_event_categories_event (event_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $feeType = $pdo->query("SHOW COLUMNS FROM event_participation_categories LIKE 'fee_type'")->fetch();
    if (!$feeType) {
        $pdo->exec("ALTER TABLE event_participation_categories ADD COLUMN fee_type VARCHAR(20) NOT NULL DEFAULT 'Free' AFTER fee");
        $pdo->exec("UPDATE event_participation_categories SET fee_type = 'Without GST' WHERE fee > 0");
    }
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS event_registration_fields (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            event_id INT UNSIGNED NOT NULL,
            field_label VARCHAR(80) NOT NULL,
            field_type VARCHAR(20) NOT NULL,
            field_options TEXT NULL,
            is_required TINYINT(1) NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            KEY idx_event_fields_event (event_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS event_resource_persons (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            event_id INT UNSIGNED NOT NULL,
            full_name VARCHAR(120) NOT NULL,
            role_name VARCHAR(80) NOT NULL DEFAULT "",
            organization VARCHAR(160) NOT NULL DEFAULT "",
            PRIMARY KEY (id),
            KEY idx_event_persons_event (event_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS event_documents (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            event_id INT UNSIGNED NOT NULL,
            scope ENUM("public", "documentation") NOT NULL,
            kind ENUM("document", "link") NOT NULL,
            title VARCHAR(160) NOT NULL,
            info VARCHAR(255) NOT NULL DEFAULT "",
            target VARCHAR(255) NOT NULL,
            PRIMARY KEY (id),
            KEY idx_event_documents_event (event_id, scope)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $caption = $pdo->query("SHOW COLUMNS FROM event_documents LIKE 'caption'")->fetch();
    if (!$caption) {
        $pdo->exec('ALTER TABLE event_documents ADD COLUMN caption VARCHAR(160) NOT NULL DEFAULT "" AFTER title');
    }
    $description = $pdo->query("SHOW COLUMNS FROM event_documents LIKE 'doc_description'")->fetch();
    if (!$description) {
        $pdo->exec('ALTER TABLE event_documents ADD COLUMN doc_description VARCHAR(500) NOT NULL DEFAULT "" AFTER info');
    }
}

function ensure_event_registrations(): void
{
    ensure_event_editor_schema();
    db()->exec(
        'CREATE TABLE IF NOT EXISTS event_registrations (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            event_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            category_name VARCHAR(80) NULL,
            registered_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_event_registration (event_id, user_id),
            KEY idx_event_registrations_event (event_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
}

function event_registration_by_slug(string $slug): ?array
{
    ensure_event_editor_schema();
    $statement = db()->prepare('SELECT id, registration_open FROM events WHERE slug = ? LIMIT 1');
    $statement->execute([$slug]);
    $row = $statement->fetch();
    return $row ?: null;
}

function student_is_registered(int $eventId, int $userId): bool
{
    ensure_event_registrations();
    $statement = db()->prepare('SELECT id FROM event_registrations WHERE event_id = ? AND user_id = ? LIMIT 1');
    $statement->execute([$eventId, $userId]);
    return (bool) $statement->fetch();
}

function ensure_event_payments(): void
{
    ensure_event_registrations();
    db()->exec(
        'CREATE TABLE IF NOT EXISTS event_payments (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            event_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            category_name VARCHAR(80) NULL,
            fee_type VARCHAR(20) NOT NULL,
            base_amount INT UNSIGNED NOT NULL,
            gst_amount INT UNSIGNED NOT NULL DEFAULT 0,
            total_amount INT UNSIGNED NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT "paid",
            paid_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_event_payments_event (event_id),
            KEY idx_event_payments_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
}

function event_fee_categories(int $eventId): array
{
    ensure_event_editor_schema();
    $statement = db()->prepare('SELECT id, category_name, fee, fee_type FROM event_participation_categories WHERE event_id = ? ORDER BY id');
    $statement->execute([$eventId]);
    return $statement->fetchAll();
}

function category_is_paid(array $category): bool
{
    return (string) ($category['fee_type'] ?? 'Free') !== 'Free' && (int) ($category['fee'] ?? 0) >= 1;
}

function registration_list_path(array $user): string
{
    return ($user['audience'] ?? '') === 'teacher'
        ? 'frontend/teacher/my_events.php'
        : 'frontend/student/registrations.php';
}

function registration_block_reason(int $eventId, int $userId): ?string
{
    ensure_event_registrations();
    $event = db()->prepare('SELECT registration_open FROM events WHERE id = ?');
    $event->execute([$eventId]);
    $open = $event->fetchColumn();
    if ($open === false) {
        return 'That event could not be found.';
    }
    if ((int) $open !== 1) {
        return 'Registration is closed.';
    }
    if (student_is_registered($eventId, $userId)) {
        return 'You are already registered for this event.';
    }
    return null;
}

function registration_requires_payment(int $eventId): bool
{
    $categories = event_fee_categories($eventId);
    if ($categories) {
        foreach ($categories as $category) {
            if (category_is_paid($category)) {
                return true;
            }
        }
        return false;
    }
    $statement = db()->prepare('SELECT fee FROM events WHERE id = ?');
    $statement->execute([$eventId]);
    return (int) $statement->fetchColumn() > 0;
}

function registration_price(int $eventId, ?int $categoryId): ?array
{
    $categories = event_fee_categories($eventId);
    if ($categories) {
        $chosen = null;
        foreach ($categories as $category) {
            if ($categoryId !== null && (int) $category['id'] === $categoryId) {
                $chosen = $category;
                break;
            }
        }
        if ($chosen === null && count($categories) === 1) {
            $chosen = $categories[0];
        }
        if ($chosen === null) {
            return null;
        }
        $paid = category_is_paid($chosen);
        $base = $paid ? (int) $chosen['fee'] : 0;
        $type = (string) ($chosen['fee_type'] ?? 'Free');
        $gst = $type === 'With GST' ? (int) round($base * 18 / 100) : 0;
        return [
            'category_name' => (string) $chosen['category_name'],
            'fee_type' => $type,
            'show_type' => true,
            'base' => $base,
            'gst' => $gst,
            'total' => $base + $gst,
            'requires_payment' => $paid,
        ];
    }
    if ($categoryId) {
        return null;
    }
    $statement = db()->prepare('SELECT fee FROM events WHERE id = ?');
    $statement->execute([$eventId]);
    $fee = $statement->fetchColumn();
    if ($fee === false) {
        return null;
    }
    $base = max(0, (int) $fee);
    return [
        'category_name' => null,
        'fee_type' => 'Free',
        'show_type' => false,
        'base' => $base,
        'gst' => 0,
        'total' => $base,
        'requires_payment' => $base > 0,
    ];
}

function registration_fee_label(int $eventId, array $event): string
{
    $categories = event_fee_categories($eventId);
    if (!$categories) {
        return event_fee_label($event);
    }
    $totals = [];
    foreach ($categories as $category) {
        $price = registration_price($eventId, (int) $category['id']);
        if ($price !== null) {
            $totals[] = (int) $price['total'];
        }
    }
    if (!$totals || max($totals) === 0) {
        return 'Free';
    }
    $low = min($totals);
    $high = max($totals);
    if ($low === $high) {
        return '₹' . number_format($low);
    }
    return '₹' . number_format($low) . '–₹' . number_format($high);
}

function apply_for_event(int $eventId, int $userId, ?string $categoryName = null): ?string
{
    $problem = registration_block_reason($eventId, $userId);
    if ($problem !== null) {
        return $problem;
    }
    $name = trim((string) $categoryName);
    $statement = db()->prepare('INSERT INTO event_registrations (event_id, user_id, category_name) VALUES (?, ?, ?)');
    $statement->execute([$eventId, $userId, $name === '' ? null : $name]);
    return null;
}

function pay_and_register(int $eventId, int $userId, ?int $categoryId): ?string
{
    ensure_event_payments();
    $price = registration_price($eventId, $categoryId);
    if ($price === null) {
        return 'Choose a participation category.';
    }
    $problem = registration_block_reason($eventId, $userId);
    if ($problem !== null) {
        return $problem;
    }
    if (!$price['requires_payment']) {
        return apply_for_event($eventId, $userId, $price['category_name']);
    }
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $registration = $pdo->prepare('INSERT INTO event_registrations (event_id, user_id, category_name) VALUES (?, ?, ?)');
        $registration->execute([$eventId, $userId, $price['category_name']]);
        $payment = $pdo->prepare(
            'INSERT INTO event_payments (event_id, user_id, category_name, fee_type, base_amount, gst_amount, total_amount, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $payment->execute([
            $eventId,
            $userId,
            $price['category_name'],
            $price['show_type'] ? $price['fee_type'] : 'Without GST',
            $price['base'],
            $price['gst'],
            $price['total'],
            'paid',
        ]);
        $pdo->commit();
        return null;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if (student_is_registered($eventId, $userId)) {
            return 'You are already registered for this event.';
        }
        return 'Payment could not be completed.';
    }
}

function student_registrations(int $userId): array
{
    ensure_event_registrations();
    $statement = db()->prepare(
        'SELECT e.title, e.slug, e.date_label, e.venue, r.registered_at
         FROM event_registrations r
         INNER JOIN events e ON e.id = r.event_id
         WHERE r.user_id = ?
         ORDER BY r.registered_at DESC'
    );
    $statement->execute([$userId]);
    return $statement->fetchAll();
}

function event_registered_students(int $eventId): array
{
    ensure_event_registrations();
    $statement = db()->prepare(
        'SELECT u.full_name, u.email, u.phone, sp.college_name, sp.department_name, r.category_name, r.registered_at
         FROM event_registrations r
         INNER JOIN users u ON u.id = r.user_id
         LEFT JOIN student_profiles sp ON sp.user_id = u.id
         WHERE r.event_id = ?
         ORDER BY r.registered_at, u.full_name'
    );
    $statement->execute([$eventId]);
    return $statement->fetchAll();
}

function event_editor_record(int $id): ?array
{
    ensure_event_editor_schema();
    $statement = db()->prepare('SELECT * FROM events WHERE id = ? LIMIT 1');
    $statement->execute([$id]);
    $event = $statement->fetch();
    return $event ?: null;
}

function event_editor_lists(int $eventId): array
{
    ensure_event_editor_schema();
    $load = static function (string $sql) use ($eventId): array {
        $statement = db()->prepare($sql);
        $statement->execute([$eventId]);
        return $statement->fetchAll();
    };
    return [
        'coordinators' => $load('SELECT * FROM event_coordinators WHERE event_id = ? ORDER BY id'),
        'templates' => $load('SELECT * FROM event_certificate_templates WHERE event_id = ? ORDER BY id'),
        'categories' => $load('SELECT * FROM event_participation_categories WHERE event_id = ? ORDER BY id'),
        'fields' => $load('SELECT * FROM event_registration_fields WHERE event_id = ? ORDER BY id'),
        'persons' => $load('SELECT * FROM event_resource_persons WHERE event_id = ? ORDER BY id'),
        'public_files' => $load('SELECT * FROM event_documents WHERE event_id = ? AND scope = "public" ORDER BY id'),
        'uploads' => $load('SELECT * FROM event_documents WHERE event_id = ? AND scope = "documentation" ORDER BY id'),
    ];
}

function editor_sql_datetime(string $value): ?string
{
    $value = trim($value);
    if ($value === '') {
        return null;
    }
    $parsed = date_create_immutable($value);
    return $parsed ? $parsed->format('Y-m-d H:i:s') : null;
}

function participation_fee_types(): array
{
    return ['Free', 'With GST', 'Without GST'];
}

function participation_fee_amount(array $row): string
{
    $type = (string) ($row['fee_type'] ?? 'Free');
    if ($type === 'Free') {
        return 'FREE';
    }
    return '₹' . number_format((int) ($row['fee'] ?? 0));
}

function description_for_editor(string $stored): string
{
    return sanitize_event_description($stored);
}

function sanitize_event_description(string $html): string
{
    $html = trim($html);
    if ($html === '') {
        return '';
    }
    if (strip_tags($html) === $html) {
        $lines = preg_split("/\r\n|\n|\r/", $html) ?: [];
        $parts = [];
        foreach ($lines as $line) {
            $parts[] = '<p>' . htmlspecialchars($line, ENT_QUOTES, 'UTF-8') . '</p>';
        }
        return implode('', $parts);
    }

    $previous = libxml_use_internal_errors(true);
    $document = new DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8"><body>' . $html . '</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $body = $document->getElementsByTagName('body')->item(0);
    if (!$body instanceof DOMElement) {
        return '';
    }
    $clean = sanitize_description_children($body);
    $text = trim(str_replace("\u{00A0}", '', html_entity_decode(strip_tags($clean), ENT_QUOTES, 'UTF-8')));
    return $text === '' ? '' : $clean;
}

function sanitize_description_children(DOMNode $node): string
{
    $html = '';
    foreach ($node->childNodes as $child) {
        if ($child instanceof DOMText) {
            $html .= htmlspecialchars($child->textContent, ENT_QUOTES, 'UTF-8');
            continue;
        }
        if (!$child instanceof DOMElement) {
            continue;
        }
        $tag = strtolower($child->tagName);
        if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'noscript'], true)) {
            continue;
        }
        if ($tag === 'div') {
            $html .= '<p>' . sanitize_description_children($child) . '</p>';
            continue;
        }
        if ($tag === 'span' || $tag === 'font') {
            $html .= sanitize_description_children($child);
            continue;
        }
        if ($tag === 'br') {
            $html .= '<br>';
            continue;
        }
        $allowed = ['p', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'h2', 'h3', 'blockquote'];
        if ($tag === 'a') {
            $href = trim($child->getAttribute('href'));
            if (!preg_match('#^(https?://|mailto:)#i', $href)) {
                $html .= sanitize_description_children($child);
                continue;
            }
            $html .= '<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '" rel="noopener noreferrer" target="_blank">' . sanitize_description_children($child) . '</a>';
            continue;
        }
        if (!in_array($tag, $allowed, true)) {
            $html .= sanitize_description_children($child);
            continue;
        }
        $html .= '<' . $tag . '>' . sanitize_description_children($child) . '</' . $tag . '>';
    }
    return $html;
}

function editor_input_datetime(?string $value): string
{
    if ($value === null || $value === '') {
        return '';
    }
    $parsed = date_create_immutable($value);
    return $parsed ? $parsed->format('Y-m-d\TH:i') : '';
}

function save_event_editor(int $id, array $input, array $files): array
{
    $existing = event_editor_record($id);
    if ($existing === null) {
        return ['ok' => false, 'errors' => ['form' => 'That event could not be found.']];
    }

    $title = trim((string) ($input['title'] ?? ''));
    $type = trim((string) ($input['event_type'] ?? ''));
    $goal = trim((string) ($input['sdg_goal'] ?? ''));
    $from = split_event_datetime((string) ($input['event_from'] ?? ''));
    $to = split_event_datetime((string) ($input['event_to'] ?? ''));
    $regFrom = $existing['reg_from'] ?? null;
    $regTo = $existing['reg_to'] ?? null;
    $description = sanitize_event_description((string) ($input['description'] ?? ''));
    $organized = trim((string) ($input['organized_by'] ?? ''));
    $sponsors = trim((string) ($input['sponsors'] ?? ''));
    $partners = trim((string) ($input['partners'] ?? ''));
    $limitRaw = trim((string) ($input['participant_limit'] ?? ''));
    $participantType = (string) ($input['participant_type'] ?? 'Both');
    $registration = (string) ($input['registration_open'] ?? '1') === '1' ? 1 : 0;
    $mode = (string) ($input['event_mode'] ?? 'Offline');
    $location = trim((string) ($input['location'] ?? ''));
    $verification = (int) ($existing['verification_required'] ?? 0) === 1 ? 1 : 0;
    $feedback = (string) ($existing['feedback_rule'] ?? 'Not Mandatory');
    $attendance = (string) ($existing['attendance_rule'] ?? 'Not Mandatory');
    $outcome = trim((string) ($input['expected_outcome'] ?? ''));
    $errors = [];

    $types = event_type_options();
    if (!in_array((string) $existing['category'], $types, true)) {
        $types[] = (string) $existing['category'];
    }
    if ($title === '' || strlen($title) > 180) {
        $errors['title'] = 'Enter an event title.';
    }
    if (!in_array($type, $types, true)) {
        $errors['event_type'] = 'Select an event type.';
    }
    if ($goal !== '' && !in_array($goal, sdg_goal_options(), true)) {
        $errors['sdg_goal'] = 'Select an SDG goal.';
    }
    if ($from === null) {
        $errors['event_from'] = 'Choose the event start.';
    }
    if ($to === null) {
        $errors['event_to'] = 'Choose the event end.';
    } elseif ($from !== null && (string) ($input['event_to'] ?? '') < (string) ($input['event_from'] ?? '')) {
        $errors['event_to'] = 'The end cannot be before the start.';
    }
    if ($limitRaw !== '' && !preg_match('/^\d+$/', $limitRaw)) {
        $errors['participant_limit'] = 'Enter the number of participants.';
    }
    if (!in_array($participantType, ['Internal participants', 'External participants', 'Both'], true)) {
        $errors['participant_type'] = 'Choose a participants type.';
    }
    if (!in_array($mode, ['Offline', 'Online'], true)) {
        $errors['event_mode'] = 'Choose a mode.';
    }
    if ($location === '' || strlen($location) > 180) {
        $errors['location'] = 'Enter a location.';
    }
    if (strlen($description) > 12000) {
        $errors['description'] = 'Shorten the description.';
    }
    if (strlen($outcome) > 500) {
        $errors['expected_outcome'] = 'Shorten the expected outcome.';
    }

    $poster = (string) ($existing['poster_path'] ?? '');
    $upload = $files['poster'] ?? null;
    if (is_array($upload) && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $stored = store_event_upload($upload, 'poster', ['image/jpeg', 'image/png', 'image/webp']);
        if ($stored === null) {
            $errors['poster'] = 'Use a JPG, PNG, or WebP image under 5 MB.';
        } else {
            if ($poster !== '') {
                remove_event_upload($poster);
            }
            $poster = $stored;
        }
    }
    if ($errors) {
        return ['ok' => false, 'errors' => $errors];
    }

    $label = event_date_label($from['date'], $to['date']);
    $track = track_for_event_type($type);
    $statement = db()->prepare(
        'UPDATE events
         SET title = ?, category = ?, sdg_goal = ?, track = ?, starts_on = ?, ends_on = ?, date_label = ?, start_time = ?, end_time = ?,
             reg_from = ?, reg_to = ?, about = ?, organized_by = ?, sponsors = ?, partners = ?, participant_limit = ?, participant_type = ?,
             registration_open = ?, event_mode = ?, venue = ?, verification_required = ?, feedback_rule = ?, attendance_rule = ?,
             expected_outcome = ?, poster_path = ?
         WHERE id = ?'
    );
    $statement->execute([
        $title,
        $type,
        $goal === '' ? null : $goal,
        $track,
        $from['date'],
        $to['date'],
        $label,
        $from['time'],
        $to['time'],
        $regFrom,
        $regTo,
        $description,
        $organized === '' ? null : $organized,
        $sponsors === '' ? null : $sponsors,
        $partners === '' ? null : $partners,
        $limitRaw === '' ? null : (int) $limitRaw,
        $participantType,
        $registration,
        $mode,
        $location,
        $verification,
        $feedback,
        $attendance,
        $outcome === '' ? null : $outcome,
        $poster === '' ? null : $poster,
        $id,
    ]);
    return ['ok' => true];
}

function store_event_upload(array $file, string $prefix, array $allowed, int $maxBytes = 5242880): ?string
{
    if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    if ((int) ($file['size'] ?? 0) > $maxBytes) {
        return null;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
    $map = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];
    if (!is_string($mime) || !isset($map[$mime]) || !in_array($mime, $allowed, true)) {
        return null;
    }
    $directory = dirname(__DIR__, 2) . '/frontend/assets/uploads/events';
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        return null;
    }
    $name = $prefix . '-' . bin2hex(random_bytes(8)) . '.' . $map[$mime];
    if (!move_uploaded_file((string) $file['tmp_name'], $directory . '/' . $name)) {
        return null;
    }
    return 'frontend/assets/uploads/events/' . $name;
}

function remove_event_upload(string $path): void
{
    if (!str_starts_with($path, 'frontend/assets/uploads/events/')) {
        return;
    }
    $full = dirname(__DIR__, 2) . '/' . $path;
    if (is_file($full)) {
        unlink($full);
    }
}

function sync_event_coowner_access(): void
{
    $rows = db()->query(
        "SELECT c.event_id, u.id AS user_id
         FROM event_coordinators c
         INNER JOIN users u ON LOWER(u.email) = LOWER(c.email)
         INNER JOIN user_roles r ON r.id = u.role_id AND r.audience = 'teacher'
         INNER JOIN events e ON e.id = c.event_id
         WHERE (e.created_by IS NULL OR e.created_by <> u.id)
           AND NOT EXISTS (
                SELECT 1 FROM event_staff s
                WHERE s.event_id = c.event_id AND s.user_id = u.id AND s.role = 'owner'
           )"
    )->fetchAll();
    $insert = db()->prepare("INSERT IGNORE INTO event_staff (event_id, user_id, role) VALUES (?, ?, 'coordinator')");
    foreach ($rows as $row) {
        $insert->execute([(int) $row['event_id'], (int) $row['user_id']]);
    }
}

function certificate_template_caption(string $name): string
{
    $upper = function_exists('mb_strtoupper') ? mb_strtoupper($name, 'UTF-8') : strtoupper($name);
    return 'CERTIFICATE OF ' . $upper;
}

function certificate_design_targets(): array
{
    return [
        'salutation' => 'SALUTATION',
        'user_name' => 'USER-NAME',
        'organization_block' => 'ORGANIZATION BLOCK',
        'organization_name' => 'ORGANIZATION-NAME',
        'qrcode' => 'QRCODE',
        'qrcode_text' => 'QRCODE-TEXT',
    ];
}

function certificate_layout(string $json): array
{
    $decoded = json_decode($json, true);
    if (!is_array($decoded)) {
        return [];
    }
    $targets = certificate_design_targets();
    $layout = [];
    foreach ($decoded as $key => $point) {
        if (!is_string($key) || !isset($targets[$key]) || !is_array($point)) {
            continue;
        }
        $x = $point['x'] ?? null;
        $y = $point['y'] ?? null;
        if (!is_numeric($x) || !is_numeric($y)) {
            continue;
        }
        $layout[$key] = [
            'x' => round(max(0, min(100, (float) $x)), 2),
            'y' => round(max(0, min(100, (float) $y)), 2),
        ];
    }
    return $layout;
}

function certificate_design(int $eventId): array
{
    ensure_event_editor_schema();
    $statement = db()->prepare('SELECT event_id, frame_path, layout_json FROM event_certificate_designs WHERE event_id = ?');
    $statement->execute([$eventId]);
    $row = $statement->fetch();
    if (!$row) {
        return ['event_id' => $eventId, 'frame_path' => null, 'layout_json' => '{}'];
    }
    return $row;
}

function save_certificate_design(int $eventId, array $input, array $files): ?string
{
    ensure_event_editor_schema();
    $current = certificate_design($eventId);
    $layout = certificate_layout((string) ($input['layout_json'] ?? ''));
    $frame = is_string($current['frame_path'] ?? null) ? $current['frame_path'] : null;
    $upload = $files['frame'] ?? null;
    if (is_array($upload) && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $stored = store_event_upload($upload, 'frame', ['image/jpeg', 'image/png'], 15 * 1024 * 1024);
        if ($stored === null) {
            return 'Upload a JPG or PNG frame under 15 MB.';
        }
        if ($frame !== null && $frame !== '') {
            remove_event_upload($frame);
        }
        $frame = $stored;
    }
    $json = json_encode($layout === [] ? new stdClass() : $layout, JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return 'The certificate layout could not be saved.';
    }
    $statement = db()->prepare(
        'INSERT INTO event_certificate_designs (event_id, frame_path, layout_json) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE frame_path = VALUES(frame_path), layout_json = VALUES(layout_json)'
    );
    $statement->execute([$eventId, $frame, $json]);
    return null;
}

function grant_event_coowner(int $eventId, int $userId): void
{
    $statement = db()->prepare("INSERT IGNORE INTO event_staff (event_id, user_id, role) VALUES (?, ?, 'coordinator')");
    $statement->execute([$eventId, $userId]);
}

function revoke_event_coowner(int $eventId, string $email): void
{
    $account = find_user_by_email($email);
    if ($account === null) {
        return;
    }
    $statement = db()->prepare("DELETE FROM event_staff WHERE event_id = ? AND user_id = ? AND role = 'coordinator'");
    $statement->execute([$eventId, (int) $account['id']]);
}

function editor_add_row(int $eventId, string $action, array $input, array $files): ?string
{
    ensure_event_editor_schema();
    if ($action === 'add_coordinator') {
        $name = trim((string) ($input['full_name'] ?? ''));
        $email = normalize_email((string) ($input['email'] ?? ''));
        $phone = trim((string) ($input['phone'] ?? ''));
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Enter the co-owner name and email.';
        }
        $account = find_user_by_email($email);
        if ($account === null || ($account['audience'] ?? '') !== 'teacher') {
            return 'Add another teacher account as the co-owner.';
        }
        $event = db()->prepare('SELECT created_by FROM events WHERE id = ?');
        $event->execute([$eventId]);
        $createdBy = (int) $event->fetchColumn();
        if ($createdBy === (int) $account['id']) {
            return 'The person who created this event is already the owner.';
        }
        $duplicate = db()->prepare('SELECT id FROM event_coordinators WHERE event_id = ? AND LOWER(email) = ?');
        $duplicate->execute([$eventId, $email]);
        if ($duplicate->fetch()) {
            return 'That co-owner is already added.';
        }
        $statement = db()->prepare('INSERT INTO event_coordinators (event_id, full_name, email, phone) VALUES (?, ?, ?, ?)');
        $statement->execute([$eventId, $name, $email, $phone]);
        grant_event_coowner($eventId, (int) $account['id']);
        return null;
    }
    if ($action === 'add_template') {
        $name = trim((string) ($input['template_name'] ?? ''));
        $rowId = (int) ($input['row_id'] ?? 0);
        if ($name === '' || strlen($name) > 160) {
            return 'Enter a certificate template name.';
        }
        $caption = certificate_template_caption($name);
        if (strlen($caption) > 200) {
            return 'Shorten the template title.';
        }
        if ($rowId > 0) {
            $statement = db()->prepare('UPDATE event_certificate_templates SET template_name = ?, caption = ? WHERE id = ? AND event_id = ?');
            $statement->execute([$name, $caption, $rowId, $eventId]);
            return null;
        }
        $statement = db()->prepare('INSERT INTO event_certificate_templates (event_id, template_name, caption) VALUES (?, ?, ?)');
        $statement->execute([$eventId, $name, $caption]);
        $_SESSION['template_added'] = 1;
        return null;
    }
    if ($action === 'add_category') {
        $name = trim((string) ($input['category_name'] ?? ''));
        $feeType = (string) ($input['fee_type'] ?? '');
        $fee = trim((string) ($input['fee'] ?? '0'));
        $capacity = trim((string) ($input['capacity'] ?? '0'));
        if ($feeType === 'Free') {
            $fee = '0';
        }
        if ($name === '' || !in_array($feeType, participation_fee_types(), true) || !preg_match('/^\d+$/', $fee) || !preg_match('/^\d+$/', $capacity)) {
            return 'Enter the category, fee type, fee, and capacity.';
        }
        if ($feeType !== 'Free' && (int) $fee < 1) {
            return 'Enter the registration fee for this category.';
        }
        $statement = db()->prepare('INSERT INTO event_participation_categories (event_id, category_name, fee, fee_type, capacity) VALUES (?, ?, ?, ?, ?)');
        $statement->execute([$eventId, $name, (int) $fee, $feeType, (int) $capacity]);
        return null;
    }
    if ($action === 'add_field') {
        $label = trim((string) ($input['field_label'] ?? ''));
        $type = (string) ($input['field_type'] ?? '');
        $options = trim((string) ($input['field_options'] ?? ''));
        $required = isset($input['is_required']) ? 1 : 0;
        if ($label === '' || !in_array($type, ['select', 'input'], true)) {
            return 'Enter the field name and type.';
        }
        $statement = db()->prepare('INSERT INTO event_registration_fields (event_id, field_label, field_type, field_options, is_required) VALUES (?, ?, ?, ?, ?)');
        $statement->execute([$eventId, $label, $type, $options === '' ? null : $options, $required]);
        return null;
    }
    if ($action === 'add_person') {
        $name = trim((string) ($input['full_name'] ?? ''));
        $role = trim((string) ($input['role_name'] ?? ''));
        $organization = trim((string) ($input['organization'] ?? ''));
        if ($name === '') {
            return 'Enter the resource person name.';
        }
        $statement = db()->prepare('INSERT INTO event_resource_persons (event_id, full_name, role_name, organization) VALUES (?, ?, ?, ?)');
        $statement->execute([$eventId, $name, $role, $organization]);
        return null;
    }
    if ($action === 'add_file') {
        $scope = (string) ($input['scope'] ?? '');
        $kind = (string) ($input['kind'] ?? '');
        $title = trim((string) ($input['doc_title'] ?? ''));
        $caption = trim((string) ($input['doc_caption'] ?? ''));
        $description = trim((string) ($input['doc_description'] ?? ''));
        $info = trim((string) ($input['doc_info'] ?? ''));
        if ($caption !== '') {
            $info = $caption;
        }
        if (!in_array($scope, ['public', 'documentation'], true) || !in_array($kind, ['document', 'link'], true) || $title === '' || strlen($title) > 160) {
            return 'Enter a document type.';
        }
        if (strlen($caption) > 160 || strlen($description) > 500 || strlen($info) > 255) {
            return 'Shorten the caption or description.';
        }
        if ($kind === 'link') {
            $target = trim((string) ($input['doc_url'] ?? ''));
            if (!filter_var($target, FILTER_VALIDATE_URL)) {
                return 'Enter a valid document link.';
            }
        } else {
            $maxBytes = 15 * 1024 * 1024;
            $stored = store_event_upload($files['doc_file'] ?? [], 'doc', ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], $maxBytes);
            if ($stored === null) {
                return 'Upload a PDF or image under 15 MB.';
            }
            $target = $stored;
        }
        $statement = db()->prepare('INSERT INTO event_documents (event_id, scope, kind, title, caption, info, doc_description, target) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $statement->execute([$eventId, $scope, $kind, $title, $caption, $info, $description, $target]);
        return null;
    }
    return 'That action is not available.';
}

function editor_delete_row(int $eventId, string $action, int $rowId): void
{
    ensure_event_editor_schema();
    $tables = [
        'delete_coordinator' => 'event_coordinators',
        'delete_template' => 'event_certificate_templates',
        'delete_category' => 'event_participation_categories',
        'delete_field' => 'event_registration_fields',
        'delete_person' => 'event_resource_persons',
        'delete_file' => 'event_documents',
    ];
    if (!isset($tables[$action]) || $rowId < 1) {
        return;
    }
    if ($action === 'delete_coordinator') {
        $existing = db()->prepare('SELECT email FROM event_coordinators WHERE id = ? AND event_id = ?');
        $existing->execute([$rowId, $eventId]);
        $email = $existing->fetchColumn();
        if (is_string($email)) {
            revoke_event_coowner($eventId, $email);
        }
    }
    if ($action === 'delete_file') {
        $existing = db()->prepare('SELECT kind, target FROM event_documents WHERE id = ? AND event_id = ?');
        $existing->execute([$rowId, $eventId]);
        $file = $existing->fetch();
        if ($file && $file['kind'] === 'document') {
            remove_event_upload((string) $file['target']);
        }
    }
    if ($action === 'delete_template') {
        $existing = db()->prepare('SELECT template_path FROM event_certificate_templates WHERE id = ? AND event_id = ?');
        $existing->execute([$rowId, $eventId]);
        $path = $existing->fetchColumn();
        if (is_string($path)) {
            remove_event_upload($path);
        }
    }
    $statement = db()->prepare('DELETE FROM ' . $tables[$action] . ' WHERE id = ? AND event_id = ?');
    $statement->execute([$rowId, $eventId]);
}

function remove_managed_event(int $id): void
{
    ensure_event_editor_schema();
    ensure_event_payments();
    $event = event_editor_record($id);
    if ($event === null) {
        return;
    }
    $paths = [];
    if (!empty($event['poster_path'])) {
        $paths[] = (string) $event['poster_path'];
    }
    $templates = db()->prepare('SELECT template_path FROM event_certificate_templates WHERE event_id = ? AND template_path IS NOT NULL');
    $templates->execute([$id]);
    foreach ($templates->fetchAll(PDO::FETCH_COLUMN) as $path) {
        $paths[] = (string) $path;
    }
    $frame = db()->prepare('SELECT frame_path FROM event_certificate_designs WHERE event_id = ?');
    $frame->execute([$id]);
    $framePath = $frame->fetchColumn();
    if (is_string($framePath) && $framePath !== '') {
        $paths[] = $framePath;
    }
    $documents = db()->prepare('SELECT target FROM event_documents WHERE event_id = ? AND kind = ?');
    $documents->execute([$id, 'document']);
    foreach ($documents->fetchAll(PDO::FETCH_COLUMN) as $path) {
        $paths[] = (string) $path;
    }
    foreach ([
        'event_coordinators',
        'event_certificate_templates',
        'event_certificate_designs',
        'event_participation_categories',
        'event_registration_fields',
        'event_resource_persons',
        'event_documents',
        'event_registrations',
        'event_payments',
        'event_staff',
    ] as $table) {
        $statement = db()->prepare('DELETE FROM ' . $table . ' WHERE event_id = ?');
        $statement->execute([$id]);
    }
    $statement = db()->prepare('DELETE FROM events WHERE id = ?');
    $statement->execute([$id]);
    foreach ($paths as $path) {
        remove_event_upload($path);
    }
}

function toggle_event_publish(int $id): void
{
    $event = event_editor_record($id);
    if ($event === null) {
        return;
    }
    $statement = db()->prepare('UPDATE events SET is_published = ? WHERE id = ?');
    $statement->execute([(int) $event['is_published'] === 1 ? 0 : 1, $id]);
}
