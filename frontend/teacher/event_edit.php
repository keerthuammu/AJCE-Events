<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';
require_once dirname(__DIR__, 2) . '/backend/includes/event_editor.php';

$user = require_teacher();
if (!teacher_is_approved($user)) {
    $pageTitle = 'Edit Event';
    $activeNav = 'manage';
    require dirname(__DIR__, 2) . '/backend/includes/dashboard_top.php';
    render_approval_wall();
    require dirname(__DIR__, 2) . '/backend/includes/dashboard_bottom.php';
    return;
}

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$event = event_editor_record($id);
if ($event === null) {
    flash('error', 'That event could not be found.');
    redirect('frontend/teacher/manage_events.php');
}

if (isset($_GET['report'])) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="event-' . $id . '.csv"');
    $out = fopen('php://output', 'wb');
    fputcsv($out, ['Title', 'Type', 'SDG Goal', 'From', 'To', 'Location', 'Mode', 'Published']);
    fputcsv($out, [
        $event['title'],
        $event['category'],
        (string) ($event['sdg_goal'] ?? ''),
        $event['starts_on'] . ' ' . $event['start_time'],
        ($event['ends_on'] ?? '') . ' ' . ($event['end_time'] ?? ''),
        $event['venue'],
        (string) ($event['event_mode'] ?? 'Offline'),
        (int) $event['is_published'] === 1 ? 'Published' : 'Unpublished',
    ]);
    fclose($out);
    exit;
}

$errors = [];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_valid()) {
        flash('error', 'That form expired. Please submit it again.');
    } else {
        $action = (string) ($_POST['action'] ?? 'save');
        if ($action === 'save') {
            $saved = save_event_editor($id, $_POST, $_FILES);
            if ($saved['ok']) {
                flash('success', 'Event details saved.');
            } else {
                $errors = $saved['errors'];
                $event = array_merge($event, [
                    'title' => (string) ($_POST['title'] ?? ''),
                    'category' => (string) ($_POST['event_type'] ?? ''),
                    'sdg_goal' => (string) ($_POST['sdg_goal'] ?? ''),
                    'about' => (string) ($_POST['description'] ?? ''),
                    'organized_by' => (string) ($_POST['organized_by'] ?? ''),
                    'sponsors' => (string) ($_POST['sponsors'] ?? ''),
                    'partners' => (string) ($_POST['partners'] ?? ''),
                    'venue' => (string) ($_POST['location'] ?? ''),
                    'expected_outcome' => (string) ($_POST['expected_outcome'] ?? ''),
                    'event_mode' => (string) ($_POST['event_mode'] ?? 'Offline'),
                    'registration_open' => (string) ($_POST['registration_open'] ?? '1'),
                    'participant_limit' => (string) ($_POST['participant_limit'] ?? ''),
                    'participant_type' => (string) ($_POST['participant_type'] ?? 'Both'),
                ]);
            }
        } elseif ($action === 'publish') {
            toggle_event_publish($id);
            flash('success', (int) $event['is_published'] === 1 ? 'Event unpublished.' : 'Event published.');
        } elseif ($action === 'remove') {
            remove_managed_event($id);
            flash('success', 'Event removed.');
            redirect('frontend/teacher/manage_events.php');
        } elseif (str_starts_with($action, 'delete_')) {
            editor_delete_row($id, $action, (int) ($_POST['row_id'] ?? 0));
            flash('success', 'Removed.');
        } else {
            $problem = editor_add_row($id, $action, $_POST, $_FILES);
            if ($problem !== null) {
                flash('error', $problem);
            }
        }
    }
    if (!$errors) {
        redirect('frontend/teacher/event_edit.php?id=' . $id);
    }
} else {
    $event = event_editor_record($id) ?? $event;
}
$lists = event_editor_lists($id);
$templateAdded = !empty($_SESSION['template_added']);
unset($_SESSION['template_added']);
$types = event_type_options();
if (!in_array((string) $event['category'], $types, true)) {
    array_unshift($types, (string) $event['category']);
}
$goals = sdg_goal_options();
$pageTitle = 'Edit Event';
$activeNav = 'manage';

require dirname(__DIR__, 2) . '/backend/includes/dashboard_top.php';
render_flashes();

$deleteForm = static function (string $action, int $rowId) use ($id): void {
    echo '<form method="post">';
    echo csrf_field();
    echo '<input type="hidden" name="id" value="' . $id . '">';
    echo '<input type="hidden" name="action" value="' . e($action) . '">';
    echo '<input type="hidden" name="row_id" value="' . $rowId . '">';
    echo '<button class="editor-x" type="submit" aria-label="Remove"><i class="bi bi-x-lg"></i></button>';
    echo '</form>';
};
?>
<section class="event-editor">
    <header class="editor-top">
        <div>
            <a class="text-link" href="<?= e(url('frontend/teacher/manage_events.php')) ?>"><i class="bi bi-arrow-left"></i> Add / Manage</a>
            <p>Events/<?= (int) $event['id'] ?></p>
            <h2>Manage: <?= e((string) $event['title']) ?></h2>
        </div>
        <div class="editor-top-actions">
            <button class="btn editor-save" type="submit" form="event-details"><i class="bi bi-floppy"></i> Save</button>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
                <input type="hidden" name="action" value="publish">
                <button class="btn editor-publish" type="submit"><i class="bi bi-upload"></i> <?= (int) $event['is_published'] === 1 ? 'Unpublish' : 'Publish' ?></button>
            </form>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
                <input type="hidden" name="action" value="remove">
                <button class="btn editor-remove" type="submit"><i class="bi bi-x-lg"></i> Remove</button>
            </form>
            <a class="btn editor-report" href="<?= e(url('frontend/teacher/event_edit.php?id=' . (int) $event['id'] . '&report=1')) ?>"><i class="bi bi-download"></i> Report</a>
        </div>
    </header>

    <form class="editor-card" id="event-details" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
        <input type="hidden" name="action" value="save">
        <h3>Event Information</h3>
        <?php if ($errors): ?><p class="editor-error"><?= e(implode(' ', $errors)) ?></p><?php endif; ?>
        <div class="editor-grid editor-grid-3">
            <label>Event Title<input name="title" value="<?= e((string) $event['title']) ?>" required maxlength="180"></label>
            <label>Event Type
                <select name="event_type" required>
                    <?php foreach ($types as $type): ?>
                        <option value="<?= e($type) ?>" <?= (string) $event['category'] === $type ? 'selected' : '' ?>><?= e($type) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>SDG Goal
                <select name="sdg_goal">
                    <option value="">Select SDG Goal</option>
                    <?php foreach ($goals as $goal): ?>
                        <option value="<?= e($goal) ?>" <?= (string) ($event['sdg_goal'] ?? '') === $goal ? 'selected' : '' ?>><?= e($goal) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Event From<input type="datetime-local" name="event_from" value="<?= e($errors ? (string) ($_POST['event_from'] ?? '') : event_datetime_local((string) $event['starts_on'], (string) $event['start_time'])) ?>" required></label>
            <label>Event To<input type="datetime-local" name="event_to" value="<?= e($errors ? (string) ($_POST['event_to'] ?? '') : event_datetime_local((string) ($event['ends_on'] ?? $event['starts_on']), (string) ($event['end_time'] ?? $event['start_time']))) ?>" required></label>
        </div>
        <div class="editor-split">
            <label>Description
                <div class="rich-editor" data-rich-editor>
                    <div class="rich-toolbar" role="toolbar" aria-label="Description formatting">
                        <button type="button" data-cmd="bold" aria-label="Bold"><i class="bi bi-type-bold"></i></button>
                        <button type="button" data-cmd="italic" aria-label="Italic"><i class="bi bi-type-italic"></i></button>
                        <button type="button" data-cmd="underline" aria-label="Underline"><i class="bi bi-type-underline"></i></button>
                        <button type="button" data-cmd="insertUnorderedList" aria-label="Bulleted list"><i class="bi bi-list-ul"></i></button>
                        <button type="button" data-cmd="insertOrderedList" aria-label="Numbered list"><i class="bi bi-list-ol"></i></button>
                        <button type="button" data-cmd="h3" aria-label="Heading"><i class="bi bi-type-h3"></i></button>
                        <button type="button" data-cmd="link" aria-label="Link"><i class="bi bi-link-45deg"></i></button>
                    </div>
                    <div class="rich-area" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Description"><?= description_for_editor((string) $event['about']) ?></div>
                    <textarea name="description" hidden></textarea>
                </div>
            </label>
            <div class="editor-stack">
                <label>Organized by<input name="organized_by" value="<?= e((string) ($event['organized_by'] ?? '')) ?>" maxlength="180"></label>
                <label>Sponsors<input name="sponsors" value="<?= e((string) ($event['sponsors'] ?? '')) ?>" maxlength="180"></label>
                <label>Partners<input name="partners" value="<?= e((string) ($event['partners'] ?? '')) ?>" maxlength="180"></label>
            </div>
        </div>
        <div class="editor-grid editor-grid-4">
            <label>No of Participants<input name="participant_limit" inputmode="numeric" value="<?= e((string) ($event['participant_limit'] ?? '')) ?>"></label>
            <label>Participants type
                <select name="participant_type">
                    <?php foreach (['Internal participants', 'External participants', 'Both'] as $participantType): ?>
                        <option value="<?= e($participantType) ?>" <?= (string) ($event['participant_type'] ?? 'Both') === $participantType ? 'selected' : '' ?>><?= e($participantType) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Registration
                <select name="registration_open">
                    <option value="1" <?= (int) ($event['registration_open'] ?? 1) === 1 ? 'selected' : '' ?>>Open Registration</option>
                    <option value="0" <?= (int) ($event['registration_open'] ?? 1) === 0 ? 'selected' : '' ?>>Closed</option>
                </select>
            </label>
            <label>Mode
                <select name="event_mode">
                    <?php foreach (['Offline', 'Online'] as $mode): ?>
                        <option value="<?= e($mode) ?>" <?= (string) ($event['event_mode'] ?? 'Offline') === $mode ? 'selected' : '' ?>><?= e($mode) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Location<input name="location" value="<?= e((string) $event['venue']) ?>" required maxlength="180"></label>
        </div>
        <div class="editor-split">
            <label>Expected outcome<input name="expected_outcome" value="<?= e((string) ($event['expected_outcome'] ?? '')) ?>" maxlength="500"></label>
            <div class="cover-field">
                <span>Event image</span>
                <div class="cover-preview tone-<?= e((string) ($event['tone'] ?? 'navy')) ?>" id="cover-preview">
                    <?php if (!empty($event['poster_path'])): ?>
                        <img src="<?= e(url((string) $event['poster_path'])) ?>" alt="Event image">
                    <?php endif; ?>
                    <label class="cover-add">
                        <i class="bi bi-image"></i> Add image
                        <input type="file" name="poster" id="event-cover" accept="image/jpeg,image/png,image/webp">
                    </label>
                </div>
                <p class="cover-note" id="cover-file-name"><?= !empty($errors['poster']) ? e($errors['poster']) : 'JPG, PNG, or WebP. This image shows on the event card.' ?></p>
            </div>
        </div>
    </form>

    <section class="editor-card">
        <div class="editor-card-head">
            <h3>Event Co-owners</h3>
            <button class="doc-btn doc-btn-file" type="button" data-open-modal="owner-modal"><i class="bi bi-plus-lg"></i> Add Co-owner</button>
        </div>
        <table class="editor-table">
            <thead><tr><th>#</th><th>Name</th><th>Contacts</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($lists['coordinators'] as $index => $row): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= e((string) $row['full_name']) ?></td>
                        <td><?= e((string) $row['email']) ?><?php if ($row['phone'] !== ''): ?><br><?= e((string) $row['phone']) ?><?php endif; ?></td>
                        <td><?php $deleteForm('delete_coordinator', (int) $row['id']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$lists['coordinators']): ?><tr><td colspan="4"></td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>

    <section class="editor-card">
        <div class="editor-card-head">
            <h3>Certificate Designs (Templates)</h3>
            <button class="doc-btn doc-btn-file" type="button" data-create-template><i class="bi bi-plus-lg"></i> Create Template</button>
        </div>
        <table class="editor-table">
            <thead><tr><th>#</th><th>Certificate Templates</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($lists['templates'] as $index => $row): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= e((string) $row['template_name']) ?></td>
                        <td>
                            <div class="template-actions">
                                <button class="template-act template-act-edit" type="button" data-edit-template data-id="<?= (int) $row['id'] ?>" data-name="<?= e((string) $row['template_name']) ?>" aria-label="Edit template"><i class="bi bi-pencil"></i></button>
                                <a class="template-act template-act-design" href="<?= e(url('frontend/teacher/certificate_design.php?id=' . (int) $event['id'] . '&template=' . (int) $row['id'])) ?>" aria-label="Design certificate"><i class="bi bi-brush"></i></a>
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
                                    <input type="hidden" name="action" value="delete_template">
                                    <input type="hidden" name="row_id" value="<?= (int) $row['id'] ?>">
                                    <button class="template-act template-act-delete" type="submit" aria-label="Delete template"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$lists['templates']): ?><tr><td colspan="3">No templates yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>

    <section class="editor-card">
        <div class="editor-card-head">
            <h3>Participation Categories</h3>
            <button class="doc-btn doc-btn-file" type="button" data-open-modal="category-modal"><i class="bi bi-plus-lg"></i> Add New Category</button>
        </div>
        <table class="editor-table">
            <thead><tr><th>#</th><th>Category</th><th>Registration fee</th><th>Capacity</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($lists['categories'] as $index => $row): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= e((string) $row['category_name']) ?></td>
                        <td>
                            <?= e(participation_fee_amount($row)) ?>
                            <?php if ((string) ($row['fee_type'] ?? 'Free') !== 'Free'): ?><br><?= e((string) $row['fee_type']) ?><?php endif; ?>
                        </td>
                        <td><?= (int) $row['capacity'] ?></td>
                        <td><?php $deleteForm('delete_category', (int) $row['id']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$lists['categories']): ?><tr><td colspan="5">No categories yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>

    <section class="editor-card">
        <div class="editor-card-head">
            <div>
                <h3>Additional Registration Fields</h3>
                <p class="editor-note">Basic details collected on user registration will be available.</p>
            </div>
            <button class="doc-btn doc-btn-file" type="button" data-open-modal="field-modal"><i class="bi bi-plus-lg"></i> Add New Field</button>
        </div>
        <table class="editor-table">
            <thead><tr><th>#</th><th>Field</th><th>Type</th><th>Options</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($lists['fields'] as $index => $row): ?>
                    <tr>
                        <td><?= $index + 1 ?><?php if ((int) $row['is_required'] === 1): ?><br><span class="editor-required">Required</span><?php endif; ?></td>
                        <td><?= e((string) $row['field_label']) ?></td>
                        <td><?= e((string) $row['field_type']) ?></td>
                        <td><?= e((string) ($row['field_options'] ?? '')) ?></td>
                        <td><?php $deleteForm('delete_field', (int) $row['id']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$lists['fields']): ?><tr><td colspan="5">No extra fields yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>

    <section class="editor-card">
        <div class="editor-card-head">
            <h3>Resource Persons</h3>
            <button class="doc-btn doc-btn-file" type="button" data-open-modal="person-modal"><i class="bi bi-plus-lg"></i> Add Resource Person</button>
        </div>
        <table class="editor-table">
            <thead><tr><th>#</th><th>Name</th><th>Role</th><th>Organization</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($lists['persons'] as $index => $row): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= e((string) $row['full_name']) ?></td>
                        <td><?= e((string) $row['role_name']) ?></td>
                        <td><?= e((string) $row['organization']) ?></td>
                        <td><?php $deleteForm('delete_person', (int) $row['id']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$lists['persons']): ?><tr><td colspan="5">No resource persons yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>

    <section class="editor-card">
        <div class="editor-card-head">
            <h3>Public Documents/Links (Visible in Registration Page)</h3>
            <div class="editor-top-actions">
                <button class="doc-btn doc-btn-file" type="button" data-open-doc="document" data-doc-scope="public"><i class="bi bi-upload"></i> Document</button>
                <button class="doc-btn doc-btn-link" type="button" data-open-doc="link" data-doc-scope="public"><i class="bi bi-link-45deg"></i> Link</button>
            </div>
        </div>
        <table class="editor-table">
            <thead><tr><th>#</th><th>Type</th><th>Info</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($lists['public_files'] as $index => $row): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= e((string) $row['title']) ?></td>
                        <td>
                            <?php if (($row['caption'] ?? '') !== ''): ?><?= e((string) $row['caption']) ?><br><?php endif; ?>
                            <?php if (($row['doc_description'] ?? '') !== ''): ?><?= e((string) $row['doc_description']) ?><br><?php endif; ?>
                            <?php if ($row['kind'] === 'link'): ?>
                                <a href="<?= e((string) $row['target']) ?>" target="_blank" rel="noopener"><?= e((string) $row['target']) ?></a>
                            <?php else: ?>
                                <a href="<?= e(url((string) $row['target'])) ?>" target="_blank" rel="noopener">Open file</a>
                            <?php endif; ?>
                        </td>
                        <td><?php $deleteForm('delete_file', (int) $row['id']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$lists['public_files']): ?><tr><td colspan="4">Nothing added yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>

    <section class="editor-card">
        <div class="editor-card-head">
            <h3>Event - Uploads (Documentation Purpose)</h3>
            <div class="editor-top-actions">
                <button class="doc-btn doc-btn-file" type="button" data-open-doc="document" data-doc-scope="documentation"><i class="bi bi-upload"></i> Document</button>
                <button class="doc-btn doc-btn-link" type="button" data-open-doc="link" data-doc-scope="documentation"><i class="bi bi-link-45deg"></i> Link</button>
            </div>
        </div>
        <table class="editor-table">
            <thead><tr><th>#</th><th>Type</th><th>Info</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($lists['uploads'] as $index => $row): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= e((string) $row['title']) ?></td>
                        <td>
                            <?php if (($row['caption'] ?? '') !== ''): ?><?= e((string) $row['caption']) ?><br><?php endif; ?>
                            <?php if (($row['doc_description'] ?? '') !== ''): ?><?= e((string) $row['doc_description']) ?><br><?php endif; ?>
                            <?php if ($row['kind'] === 'link'): ?>
                                <a href="<?= e((string) $row['target']) ?>" target="_blank" rel="noopener"><?= e((string) $row['target']) ?></a>
                            <?php else: ?>
                                <a href="<?= e(url((string) $row['target'])) ?>" target="_blank" rel="noopener">Open file</a>
                            <?php endif; ?>
                        </td>
                        <td><?php $deleteForm('delete_file', (int) $row['id']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$lists['uploads']): ?><tr><td colspan="4">Nothing added yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>
</section>

<div class="event-modal doc-modal" id="owner-modal" hidden>
    <div class="event-modal-backdrop" data-close-doc></div>
    <section class="create-event doc-dialog" role="dialog" aria-modal="true" aria-labelledby="owner-modal-title">
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
            <input type="hidden" name="action" value="add_coordinator">
            <header class="create-event-head">
                <h2 id="owner-modal-title">Add Co-owner</h2>
                <button type="button" data-close-doc aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </header>
            <div class="doc-grid">
                <label class="doc-field">Name
                    <span class="doc-control"><i class="bi bi-person"></i><input name="full_name" placeholder="Name" required maxlength="120"></span>
                </label>
                <label class="doc-field">Email
                    <span class="doc-control"><i class="bi bi-envelope"></i><input type="email" name="email" placeholder="Email" required maxlength="180"></span>
                </label>
                <label class="doc-field">Phone
                    <span class="doc-control"><i class="bi bi-telephone"></i><input name="phone" placeholder="Phone" maxlength="30"></span>
                </label>
            </div>
            <div class="doc-save"><button class="btn btn-brand" type="submit">Save</button></div>
        </form>
    </section>
</div>
<div class="event-modal doc-modal" id="template-modal" hidden>
    <div class="event-modal-backdrop" data-close-doc></div>
    <section class="create-event doc-dialog" role="dialog" aria-modal="true" aria-labelledby="template-modal-title">
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
            <input type="hidden" name="action" value="add_template">
            <input type="hidden" name="row_id" value="">
            <header class="create-event-head">
                <h2 id="template-modal-title">Certificate Type (Template)</h2>
                <button type="button" data-close-doc aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </header>
            <label class="doc-field">Template
                <span class="doc-control"><i class="bi bi-check-circle"></i><input name="template_name" placeholder="Template Title" required maxlength="160"></span>
            </label>
            <div class="template-caption-row">
                <p>Caption : <span data-template-caption></span></p>
                <button class="btn btn-brand" type="submit">Save</button>
            </div>
        </form>
    </section>
</div>
<div class="event-modal doc-modal" id="template-added-modal" <?= $templateAdded ? '' : 'hidden' ?>>
    <div class="event-modal-backdrop" data-close-doc></div>
    <section class="create-event template-added" role="dialog" aria-modal="true" aria-labelledby="template-added-title">
        <div class="template-added-mark" aria-hidden="true"><i class="bi bi-check-lg"></i></div>
        <h2 id="template-added-title">Template added!</h2>
        <p>Certificate template added successfully</p>
        <button class="btn btn-brand" type="button" data-close-doc>OK</button>
    </section>
</div>
<div class="event-modal doc-modal" id="category-modal" hidden>
    <div class="event-modal-backdrop" data-close-doc></div>
    <section class="create-event doc-dialog" role="dialog" aria-modal="true" aria-labelledby="category-modal-title">
        <form method="post" data-category-form>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
            <input type="hidden" name="action" value="add_category">
            <header class="create-event-head">
                <h2 id="category-modal-title">Add New Category</h2>
                <button type="button" data-close-doc aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </header>
            <div class="doc-grid">
                <label class="doc-field">Category
                    <span class="doc-control"><i class="bi bi-tag"></i><input name="category_name" placeholder="Category" required maxlength="80"></span>
                </label>
                <label class="doc-field">Registration fee type
                    <span class="doc-control"><i class="bi bi-cash"></i>
                        <select name="fee_type" data-fee-type aria-label="Registration fee type">
                            <?php foreach (participation_fee_types() as $feeType): ?>
                                <option value="<?= e($feeType) ?>"><?= e($feeType) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </span>
                </label>
                <label class="doc-field">Registration fee
                    <span class="doc-control"><i class="bi bi-currency-rupee"></i><input name="fee" data-fee-amount placeholder="Registration fee" inputmode="numeric" value="0" disabled></span>
                </label>
                <label class="doc-field">Capacity
                    <span class="doc-control"><i class="bi bi-people"></i><input name="capacity" placeholder="Capacity" inputmode="numeric" required></span>
                </label>
            </div>
            <div class="doc-save"><button class="btn btn-brand" type="submit">Save</button></div>
        </form>
    </section>
</div>

<div class="event-modal doc-modal" id="field-modal" hidden>
    <div class="event-modal-backdrop" data-close-doc></div>
    <section class="create-event doc-dialog" role="dialog" aria-modal="true" aria-labelledby="field-modal-title">
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
            <input type="hidden" name="action" value="add_field">
            <header class="create-event-head">
                <h2 id="field-modal-title">Add New Field</h2>
                <button type="button" data-close-doc aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </header>
            <div class="doc-grid">
                <label class="doc-field">Field
                    <span class="doc-control"><i class="bi bi-input-cursor-text"></i><input name="field_label" placeholder="Field" required maxlength="80"></span>
                </label>
                <label class="doc-field">Type
                    <span class="doc-control"><i class="bi bi-list-ul"></i>
                        <select name="field_type" aria-label="Type">
                            <option value="select">select</option>
                            <option value="input">input</option>
                        </select>
                    </span>
                </label>
                <label class="doc-field">Options
                    <span class="doc-control"><i class="bi bi-list-check"></i><input name="field_options" placeholder="Options, separated by commas"></span>
                </label>
                <label class="doc-check"><input type="checkbox" name="is_required" value="1"> Required</label>
            </div>
            <div class="doc-save"><button class="btn btn-brand" type="submit">Save</button></div>
        </form>
    </section>
</div>

<div class="event-modal doc-modal" id="person-modal" hidden>
    <div class="event-modal-backdrop" data-close-doc></div>
    <section class="create-event doc-dialog" role="dialog" aria-modal="true" aria-labelledby="person-modal-title">
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
            <input type="hidden" name="action" value="add_person">
            <header class="create-event-head">
                <h2 id="person-modal-title">Add Resource Person</h2>
                <button type="button" data-close-doc aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </header>
            <div class="doc-grid">
                <label class="doc-field">Name
                    <span class="doc-control"><i class="bi bi-person"></i><input name="full_name" placeholder="Name" required maxlength="120"></span>
                </label>
                <label class="doc-field">Role
                    <span class="doc-control"><i class="bi bi-briefcase"></i><input name="role_name" placeholder="Role" maxlength="80"></span>
                </label>
                <label class="doc-field">Organization
                    <span class="doc-control"><i class="bi bi-building"></i><input name="organization" placeholder="Organization" maxlength="160"></span>
                </label>
            </div>
            <div class="doc-save"><button class="btn btn-brand" type="submit">Save</button></div>
        </form>
    </section>
</div>

<div class="event-modal doc-modal" id="doc-file-modal" hidden>
    <div class="event-modal-backdrop" data-close-doc></div>
    <section class="create-event doc-dialog" role="dialog" aria-modal="true" aria-labelledby="doc-file-title">
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
            <input type="hidden" name="action" value="add_file">
            <input type="hidden" name="scope" value="public">
            <input type="hidden" name="kind" value="document">
            <header class="create-event-head">
                <h2 id="doc-file-title">Upload Document</h2>
                <button type="button" data-close-doc aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </header>
            <div class="doc-grid">
                <label class="doc-field">Type
                    <span class="doc-control"><i class="bi bi-list-ul"></i><input name="doc_title" placeholder="Document Type" required maxlength="160"></span>
                </label>
                <label class="doc-field">Caption
                    <span class="doc-control"><i class="bi bi-tag"></i><input name="doc_caption" placeholder="Category Caption" maxlength="160"></span>
                </label>
                <label class="doc-field">Description
                    <span class="doc-control"><i class="bi bi-text-left"></i><input name="doc_description" placeholder="Description" maxlength="500"></span>
                </label>
                <label class="doc-field">Upload Document (Max 15MB)
                    <span class="doc-control"><i class="bi bi-file-earmark-arrow-up"></i><input type="file" name="doc_file" accept="image/jpeg,image/png,image/webp,application/pdf" required></span>
                </label>
            </div>
            <div class="doc-save"><button class="btn btn-brand" type="submit">Save</button></div>
        </form>
    </section>
</div>

<div class="event-modal doc-modal" id="doc-link-modal" hidden>
    <div class="event-modal-backdrop" data-close-doc></div>
    <section class="create-event doc-dialog" role="dialog" aria-modal="true" aria-labelledby="doc-link-title">
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
            <input type="hidden" name="action" value="add_file">
            <input type="hidden" name="scope" value="public">
            <input type="hidden" name="kind" value="link">
            <header class="create-event-head">
                <h2 id="doc-link-title">Upload Link</h2>
                <button type="button" data-close-doc aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </header>
            <div class="doc-grid">
                <label class="doc-field">Type
                    <span class="doc-control"><i class="bi bi-list-ul"></i><input name="doc_title" placeholder="Document Type" required maxlength="160"></span>
                </label>
                <label class="doc-field">Caption
                    <span class="doc-control"><i class="bi bi-tag"></i><input name="doc_caption" placeholder="Category Caption" maxlength="160"></span>
                </label>
                <label class="doc-field">Description
                    <span class="doc-control"><i class="bi bi-text-left"></i><input name="doc_description" placeholder="Description" maxlength="500"></span>
                </label>
                <label class="doc-field">Document Link
                    <span class="doc-control"><i class="bi bi-link-45deg"></i><input name="doc_url" type="url" placeholder="Document Link" required maxlength="255"></span>
                </label>
            </div>
            <div class="doc-save"><button class="btn btn-brand" type="submit">Save</button></div>
        </form>
    </section>
</div>
<script>
(function () {
    var coverInput = document.getElementById('event-cover');
    var coverPreview = document.getElementById('cover-preview');
    var coverName = document.getElementById('cover-file-name');
    if (coverInput && coverPreview) {
        coverInput.addEventListener('change', function () {
            var file = coverInput.files && coverInput.files[0];
            if (!file) {
                return;
            }
            var image = coverPreview.querySelector('img');
            if (!image) {
                image = document.createElement('img');
                image.alt = 'Event image';
                coverPreview.insertBefore(image, coverPreview.firstChild);
            }
            image.src = URL.createObjectURL(file);
            if (coverName) {
                coverName.textContent = file.name;
            }
        });
    }
    var templateModal = document.getElementById('template-modal');
    var templateTitle = templateModal.querySelector('[name="template_name"]');
    var templateRow = templateModal.querySelector('[name="row_id"]');
    var templateCaption = templateModal.querySelector('[data-template-caption]');
    function showTemplateCaption() {
        var value = templateTitle.value.trim();
        templateCaption.textContent = value === '' ? '' : 'CERTIFICATE OF ' + value.toUpperCase();
    }
    templateTitle.addEventListener('input', showTemplateCaption);
    document.querySelector('[data-create-template]').addEventListener('click', function () {
        templateRow.value = '';
        templateTitle.value = '';
        showTemplateCaption();
        templateModal.hidden = false;
        templateTitle.focus();
    });
    document.querySelectorAll('[data-edit-template]').forEach(function (button) {
        button.addEventListener('click', function () {
            templateRow.value = button.getAttribute('data-id') || '';
            templateTitle.value = button.getAttribute('data-name') || '';
            showTemplateCaption();
            templateModal.hidden = false;
            templateTitle.focus();
        });
    });
    document.querySelectorAll('[data-open-modal]').forEach(function (button) {
        button.addEventListener('click', function () {
            var modal = document.getElementById(button.getAttribute('data-open-modal'));
            if (modal) {
                modal.hidden = false;
            }
        });
    });
    document.querySelectorAll('[data-open-doc]').forEach(function (button) {
        button.addEventListener('click', function () {
            var modal = document.getElementById(button.getAttribute('data-open-doc') === 'link' ? 'doc-link-modal' : 'doc-file-modal');
            if (!modal) {
                return;
            }
            var scope = modal.querySelector('input[name="scope"]');
            if (scope) {
                scope.value = button.getAttribute('data-doc-scope') || 'public';
            }
            modal.hidden = false;
        });
    });
    document.querySelectorAll('[data-close-doc]').forEach(function (button) {
        button.addEventListener('click', function () {
            var modal = button.closest('.doc-modal');
            if (modal) {
                modal.hidden = true;
            }
        });
    });
    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') {
            return;
        }
        document.querySelectorAll('.doc-modal').forEach(function (modal) {
            modal.hidden = true;
        });
    });
    var categoryForm = document.querySelector('[data-category-form]');
    if (categoryForm) {
        var feeType = categoryForm.querySelector('[data-fee-type]');
        var feeAmount = categoryForm.querySelector('[data-fee-amount]');
        function syncFee() {
            var free = feeType.value === 'Free';
            feeAmount.disabled = free;
            feeAmount.required = !free;
            if (free) {
                feeAmount.value = '0';
            } else if (feeAmount.value === '0') {
                feeAmount.value = '';
            }
        }
        feeType.addEventListener('change', syncFee);
        syncFee();
    }
    var root = document.querySelector('[data-rich-editor]');
    if (!root) {
        return;
    }
    var area = root.querySelector('.rich-area');
    var field = root.querySelector('textarea');
    var form = root.closest('form');
    function sync() {
        field.value = area.innerHTML;
    }
    sync();
    area.addEventListener('input', sync);
    if (form) {
        form.addEventListener('submit', sync);
    }
    root.querySelectorAll('[data-cmd]').forEach(function (button) {
        button.addEventListener('mousedown', function (event) {
            event.preventDefault();
        });
        button.addEventListener('click', function (event) {
            event.preventDefault();
            area.focus();
            var cmd = button.getAttribute('data-cmd');
            if (cmd === 'link') {
                var url = window.prompt('Link address (https://...)');
                if (!url) {
                    return;
                }
                if (!/^https?:\/\//i.test(url) && !/^mailto:/i.test(url)) {
                    url = 'https://' + url;
                }
                document.execCommand('createLink', false, url);
            } else if (cmd === 'h3') {
                document.execCommand('formatBlock', false, 'h3');
            } else {
                document.execCommand(cmd, false, null);
            }
            sync();
        });
    });
})();
</script>
<?php require dirname(__DIR__, 2) . '/backend/includes/dashboard_bottom.php'; ?>
