<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';
require_once dirname(__DIR__, 2) . '/backend/includes/event_editor.php';

$user = require_teacher();
$id = (int) ($_GET['id'] ?? 0);
$event = event_editor_record($id);
if ($event === null) {
    flash('error', 'That event could not be found.');
    redirect('frontend/teacher/manage_events.php');
}

$pageTitle = (string) $event['title'];
$activeNav = 'manage';
$lists = event_editor_lists($id);
require dirname(__DIR__, 2) . '/backend/includes/dashboard_top.php';
if (!teacher_is_approved($user)) {
    render_approval_wall();
    require dirname(__DIR__, 2) . '/backend/includes/dashboard_bottom.php';
    return;
}

$blank = static function (?string $value): string {
    $value = trim((string) $value);
    return $value === '' ? '—' : $value;
};
?>
<section class="event-editor">
    <header class="editor-top">
        <div>
            <a class="text-link" href="<?= e(url('frontend/teacher/manage_events.php')) ?>"><i class="bi bi-arrow-left"></i> Add / Manage</a>
            <p>Events/<?= (int) $event['id'] ?></p>
            <h2><?= e((string) $event['title']) ?></h2>
        </div>
        <a class="btn btn-create" href="<?= e(url('frontend/teacher/event_edit.php?id=' . (int) $event['id'])) ?>">Edit</a>
    </header>

    <section class="editor-card">
        <h3>Event Information</h3>
        <div class="editor-grid editor-grid-3">
            <label>Event Title<input value="<?= e((string) $event['title']) ?>" readonly></label>
            <label>Event Type<input value="<?= e((string) $event['category']) ?>" readonly></label>
            <label>SDG Goal<input value="<?= e($blank($event['sdg_goal'] ?? '')) ?>" readonly></label>
            <label>Event From<input type="datetime-local" value="<?= e(event_datetime_local((string) $event['starts_on'], (string) $event['start_time'])) ?>" readonly></label>
            <label>Event To<input type="datetime-local" value="<?= e(event_datetime_local((string) ($event['ends_on'] ?? $event['starts_on']), (string) ($event['end_time'] ?? $event['start_time']))) ?>" readonly></label>
        </div>
        <div class="editor-split">
            <label>Description<div class="rich-read"><?= description_for_editor((string) $event['about']) ?></div></label>
            <div class="editor-stack">
                <label>Organized by<input value="<?= e((string) ($event['organized_by'] ?? '')) ?>" readonly></label>
                <label>Sponsors<input value="<?= e((string) ($event['sponsors'] ?? '')) ?>" readonly></label>
                <label>Partners<input value="<?= e((string) ($event['partners'] ?? '')) ?>" readonly></label>
            </div>
        </div>
        <div class="editor-grid editor-grid-4">
            <label>No of Participants<input value="<?= e((string) ($event['participant_limit'] ?? '')) ?>" readonly></label>
            <label>Participants type<input value="<?= e((string) ($event['participant_type'] ?? 'Both')) ?>" readonly></label>
            <label>Registration<input value="<?= (int) ($event['registration_open'] ?? 1) === 1 ? 'Open Registration' : 'Closed' ?>" readonly></label>
            <label>Mode<input value="<?= e((string) ($event['event_mode'] ?? 'Offline')) ?>" readonly></label>
            <label>Location<input value="<?= e((string) $event['venue']) ?>" readonly></label>
        </div>
        <div class="editor-split">
            <label>Expected outcome<input value="<?= e((string) ($event['expected_outcome'] ?? '')) ?>" readonly></label>
            <div class="cover-field">
                <span>Event image</span>
                <div class="cover-preview tone-<?= e((string) ($event['tone'] ?? 'navy')) ?>">
                    <?php if (!empty($event['poster_path'])): ?>
                        <img src="<?= e(url((string) $event['poster_path'])) ?>" alt="Event image">
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="editor-card">
        <h3>Event Co-owners</h3>
        <table class="editor-table">
            <thead><tr><th>#</th><th>Name</th><th>Contacts</th></tr></thead>
            <tbody>
                <?php foreach ($lists['coordinators'] as $index => $row): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= e((string) $row['full_name']) ?></td>
                        <td><?= e((string) $row['email']) ?><?php if ($row['phone'] !== ''): ?><br><?= e((string) $row['phone']) ?><?php endif; ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$lists['coordinators']): ?><tr><td colspan="3"></td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>

    <section class="editor-card">
        <h3>Certificate Designs (Templates)</h3>
        <table class="editor-table">
            <thead><tr><th>#</th><th>Certificate Templates</th></tr></thead>
            <tbody>
                <?php foreach ($lists['templates'] as $index => $row): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td>
                            <?= e((string) $row['template_name']) ?>
                            <?php if (($row['caption'] ?? '') !== ''): ?><br><?= e((string) $row['caption']) ?><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$lists['templates']): ?><tr><td colspan="2">No templates yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>

    <section class="editor-card">
        <h3>Participation Categories</h3>
        <table class="editor-table">
            <thead><tr><th>#</th><th>Category</th><th>Registration fee</th><th>Capacity</th></tr></thead>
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
                    </tr>
                <?php endforeach; ?>
                <?php if (!$lists['categories']): ?><tr><td colspan="4">No categories yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>

    <section class="editor-card">
        <h3>Additional Registration Fields</h3>
        <p class="editor-note">Basic details collected on user registration will be available.</p>
        <table class="editor-table">
            <thead><tr><th>#</th><th>Field</th><th>Type</th><th>Options</th></tr></thead>
            <tbody>
                <?php foreach ($lists['fields'] as $index => $row): ?>
                    <tr>
                        <td><?= $index + 1 ?><?php if ((int) $row['is_required'] === 1): ?><br><span class="editor-required">Required</span><?php endif; ?></td>
                        <td><?= e((string) $row['field_label']) ?></td>
                        <td><?= e((string) $row['field_type']) ?></td>
                        <td><?= e($blank($row['field_options'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$lists['fields']): ?><tr><td colspan="4">No extra fields yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>

    <section class="editor-card">
        <h3>Resource Persons</h3>
        <table class="editor-table">
            <thead><tr><th>#</th><th>Name</th><th>Role</th><th>Organization</th></tr></thead>
            <tbody>
                <?php foreach ($lists['persons'] as $index => $row): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= e((string) $row['full_name']) ?></td>
                        <td><?= e($blank($row['role_name'] ?? '')) ?></td>
                        <td><?= e($blank($row['organization'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$lists['persons']): ?><tr><td colspan="4">No resource persons yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>

        <section class="editor-card">
            <h3>Public Documents/Links (Visible in Registration Page)</h3>
            <table class="editor-table">
                <thead><tr><th>#</th><th>Type</th><th>Caption</th><th>Description</th><th>Info</th></tr></thead>
                <tbody>
                    <?php foreach ($lists['public_files'] as $index => $row): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= e((string) $row['title']) ?></td>
                            <td><?= e($blank($row['caption'] ?? '')) ?></td>
                            <td><?= e($blank($row['doc_description'] ?? '')) ?></td>
                            <td>
                                <?php if ($row['kind'] === 'link'): ?>
                                    <a href="<?= e((string) $row['target']) ?>" target="_blank" rel="noopener"><?= e((string) $row['target']) ?></a>
                                <?php else: ?>
                                    <a href="<?= e(url((string) $row['target'])) ?>" target="_blank" rel="noopener">Open file</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$lists['public_files']): ?><tr><td colspan="5">Nothing added yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </section>
        <section class="editor-card">
            <h3>Event - Uploads (Documentation Purpose)</h3>
            <table class="editor-table">
                <thead><tr><th>#</th><th>Type</th><th>Caption</th><th>Description</th><th>Info</th></tr></thead>
                <tbody>
                    <?php foreach ($lists['uploads'] as $index => $row): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= e((string) $row['title']) ?></td>
                            <td><?= e($blank($row['caption'] ?? '')) ?></td>
                            <td><?= e($blank($row['doc_description'] ?? '')) ?></td>
                            <td>
                                <?php if ($row['kind'] === 'link'): ?>
                                    <a href="<?= e((string) $row['target']) ?>" target="_blank" rel="noopener"><?= e((string) $row['target']) ?></a>
                                <?php else: ?>
                                    <a href="<?= e(url((string) $row['target'])) ?>" target="_blank" rel="noopener">Open file</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$lists['uploads']): ?><tr><td colspan="5">Nothing added yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </section>
</section>
<?php require dirname(__DIR__, 2) . '/backend/includes/dashboard_bottom.php'; ?>
