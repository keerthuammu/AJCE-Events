<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';
require_once dirname(__DIR__, 2) . '/backend/includes/event_repository.php';

$user = require_teacher();
$pageTitle = 'Add / Manage Events';
$activeNav = 'manage';
$profile = teacher_profile((int) $user['id']);
$department = trim((string) ($profile['department_name'] ?? ''));
$tabs = [
    'owner' => 'Owner Events',
    'coordinator' => 'Co-owner Events',
    'department' => 'Department Events',
    'other' => 'Other Events',
];
$tabNotes = [
    'owner' => 'Events you created.',
    'coordinator' => 'Events another teacher created, where you are a co-owner.',
    'department' => 'Events in your department.',
    'other' => 'Other events you do not own.',
];
$tab = (string) ($_GET['tab'] ?? 'department');
if (!isset($tabs[$tab])) {
    $tab = 'department';
}
$term = trim((string) ($_GET['q'] ?? ''));
$per = (int) ($_GET['per'] ?? 10);
if (!in_array($per, [10, 25, 50], true)) {
    $per = 10;
}
$page = max(1, (int) ($_GET['page'] ?? 1));
$errors = [];
$openModal = false;
$formHeading = 'Create Event';
$formId = 0;
$formTitle = '';
$formType = '';
$formGoal = '';
$formFrom = '';
$formTo = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && teacher_is_approved($user)) {
    $formId = (int) ($_POST['id'] ?? 0);
    $formHeading = $formId > 0 ? 'Edit Event' : 'Create Event';
    $formTitle = (string) ($_POST['title'] ?? '');
    $formType = (string) ($_POST['event_type'] ?? '');
    $formGoal = (string) ($_POST['sdg_goal'] ?? '');
    $formFrom = (string) ($_POST['event_from'] ?? '');
    $formTo = (string) ($_POST['event_to'] ?? '');
    if (!csrf_valid()) {
        flash('error', 'That form expired. Please submit it again.');
    } else {
        $existing = $formId > 0 ? managed_event($formId) : null;
        if ($formId > 0 && $existing === null) {
            flash('error', 'That event could not be found.');
        } else {
            $saved = save_managed_event((int) $user['id'], $_POST, $existing ? (int) $existing['id'] : null);
            if ($saved['ok']) {
                flash('success', $existing ? 'Event updated.' : 'Event created.');
                redirect('frontend/teacher/manage_events.php?tab=' . ($existing ? $tab : 'owner'));
            }
            $errors = $saved['errors'];
            $openModal = true;
        }
    }
}

require dirname(__DIR__, 2) . '/backend/includes/dashboard_top.php';
if (!teacher_is_approved($user)) {
    render_approval_wall();
    require dirname(__DIR__, 2) . '/backend/includes/dashboard_bottom.php';
    return;
}

$result = managed_events($tab, (int) $user['id'], $department, $term, $per, $page);
$page = (int) $result['page'];
$pages = (int) $result['pages'];

$link = static function (array $extra = []) use ($tab, $term, $per, $page): string {
    $query = array_merge([
        'tab' => $tab,
        'q' => $term,
        'per' => $per,
        'page' => $page,
    ], $extra);
    $query = array_filter($query, static fn ($value): bool => $value !== '' && $value !== null);
    return url('frontend/teacher/manage_events.php?' . http_build_query($query));
};
?>
<?php render_flashes(); ?>
<section class="panel manage-board">
    <div class="manage-head">
        <div>
            <h2>View / Manage Events</h2>
            <p><?= e($tabNotes[$tab]) ?></p>
        </div>
        <div class="manage-actions">
            <button class="btn btn-create" type="button" data-open-event><i class="bi bi-plus-lg"></i> Create New Event</button>
            <a class="btn btn-report" href="<?= e(url('frontend/teacher/event_report.php?' . http_build_query(['tab' => $tab, 'q' => $term]))) ?>"><i class="bi bi-download"></i> Event Report</a>
        </div>
    </div>

    <nav class="manage-tabs" aria-label="Event groups">
        <?php foreach ($tabs as $key => $label): ?>
            <a class="<?= $tab === $key ? 'is-active' : '' ?>" href="<?= e($link(['tab' => $key, 'page' => 1])) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <form class="manage-tools" method="get" action="<?= e(url('frontend/teacher/manage_events.php')) ?>">
        <input type="hidden" name="tab" value="<?= e($tab) ?>">
        <label>
            Show
            <select name="per" onchange="this.form.submit()">
                <?php foreach ([10, 25, 50] as $size): ?>
                    <option value="<?= $size ?>" <?= $per === $size ? 'selected' : '' ?>><?= $size ?></option>
                <?php endforeach; ?>
            </select>
            entries
        </label>
        <label>
            Search
            <input type="search" name="q" value="<?= e($term) ?>" placeholder="Event title">
        </label>
    </form>

    <div class="manage-table-wrap">
        <table class="manage-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Title</th>
                    <th>Starting Date</th>
                    <th>Days</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$result['rows']): ?>
                    <tr>
                        <td colspan="5">No events in this list.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($result['rows'] as $index => $event): ?>
                    <?php
                    $number = (($page - 1) * $per) + $index + 1;
                    $days = event_span_days((string) $event['starts_on'], $event['ends_on'] !== null ? (string) $event['ends_on'] : null);
                    $viewPath = 'frontend/teacher/event_view.php?id=' . (int) $event['id'];
                    $publicUrl = absolute_url($viewPath);
                    ?>
                    <tr>
                        <td><?= $number ?></td>
                        <td><?= e((string) $event['title']) ?></td>
                        <td><?= e(format_event_start($event)) ?></td>
                        <td><?= $days ?> <?= $days === 1 ? 'Day' : 'Days' ?></td>
                        <td>
                            <div class="row-actions">
                                <a class="act act-view" href="<?= e(url($viewPath)) ?>" title="View" aria-label="View <?= e((string) $event['title']) ?>"><i class="bi bi-eye"></i></a>
                                <button class="act act-link" type="button" data-copy="<?= e($publicUrl) ?>" title="Copy link" aria-label="Copy event link"><i class="bi bi-link-45deg"></i></button>
                                <button class="act act-share" type="button" data-share="<?= e($publicUrl) ?>" data-share-title="<?= e((string) $event['title']) ?>" title="Share" aria-label="Share event"><i class="bi bi-share"></i></button>
                                <a class="act act-people" href="<?= e(url('frontend/teacher/event_registrations.php?id=' . (int) $event['id'])) ?>" title="Registrations" aria-label="Registered students"><i class="bi bi-people"></i></a>
                                <a class="act act-edit" href="<?= e(url('frontend/teacher/event_edit.php?id=' . (int) $event['id'])) ?>" title="Edit" aria-label="Edit <?= e((string) $event['title']) ?>"><i class="bi bi-pencil"></i></a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
        <nav class="manage-pages" aria-label="Pages">
            <?php for ($i = 1; $i <= $pages; $i++): ?>
                <a class="<?= $i === $page ? 'is-active' : '' ?>" href="<?= e($link(['page' => $i])) ?>"><?= $i ?></a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
</section>
<div class="event-modal" id="event-modal" <?= $openModal ? '' : 'hidden' ?>>
    <div class="event-modal-backdrop" data-close-event></div>
    <section class="create-event" role="dialog" aria-modal="true" aria-labelledby="event-modal-title">
        <header class="create-event-head">
            <h2 id="event-modal-title"><?= e($formHeading) ?></h2>
            <button type="button" data-close-event aria-label="Close"><i class="bi bi-x-lg"></i></button>
        </header>
        <?php if (!empty($errors['form'])): ?>
            <div class="alert alert-danger"><?= e($errors['form']) ?></div>
        <?php endif; ?>
        <form method="post" action="<?= e($link()) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $formId > 0 ? $formId : '' ?>">
            <div class="create-grid">
                <label class="create-field create-field-title" for="title">
                    <span>Event Title</span>
                    <span class="create-control">
                        <i class="bi bi-bar-chart" aria-hidden="true"></i>
                        <input id="title" name="title" required maxlength="180" placeholder="Event Title" value="<?= e($formTitle) ?>">
                    </span>
                    <?= field_error($errors, 'title') ?>
                </label>
                <label class="create-field" for="event_type">
                    <span>Event Type</span>
                    <span class="create-control">
                        <i class="bi bi-geo-alt" aria-hidden="true"></i>
                        <select id="event_type" name="event_type" required>
                            <option value="">Select Event Type</option>
                            <?php foreach (event_type_options() as $option): ?>
                                <option value="<?= e($option) ?>" <?= $formType === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </span>
                    <?= field_error($errors, 'event_type') ?>
                </label>
                <label class="create-field create-field-sdg" for="sdg_goal">
                    <span>SDG Goal</span>
                    <span class="create-control">
                        <i class="bi bi-geo-alt" aria-hidden="true"></i>
                        <select id="sdg_goal" name="sdg_goal" required>
                            <option value="">Select SDG Goal</option>
                            <?php foreach (sdg_goal_options() as $option): ?>
                                <option value="<?= e($option) ?>" <?= $formGoal === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </span>
                    <?= field_error($errors, 'sdg_goal') ?>
                </label>
                <label class="create-field" for="event_from">
                    <span>Event From</span>
                    <input id="event_from" name="event_from" type="datetime-local" required value="<?= e($formFrom) ?>">
                    <?= field_error($errors, 'event_from') ?>
                </label>
                <label class="create-field" for="event_to">
                    <span>Event To</span>
                    <input id="event_to" name="event_to" type="datetime-local" required value="<?= e($formTo) ?>">
                    <?= field_error($errors, 'event_to') ?>
                </label>
            </div>
            <div class="create-save">
                <button class="btn btn-save" type="submit">Save</button>
            </div>
        </form>
    </section>
</div>
<script>
const copyToast = document.createElement("p");
copyToast.className = "copy-toast";
copyToast.hidden = true;
copyToast.setAttribute("role", "status");
document.body.appendChild(copyToast);
let copyTimer = 0;
const showCopied = (ok) => {
    copyToast.textContent = ok ? "Link copied" : "Could not copy the link";
    copyToast.hidden = false;
    window.clearTimeout(copyTimer);
    copyTimer = window.setTimeout(() => {
        copyToast.hidden = true;
    }, 1800);
};
const copyText = (value) => {
    const area = document.createElement("textarea");
    area.value = value;
    area.setAttribute("readonly", "");
    area.style.position = "fixed";
    area.style.top = "0";
    area.style.left = "0";
    document.body.appendChild(area);
    area.focus();
    area.select();
    area.setSelectionRange(0, value.length);
    let copied = false;
    try {
        copied = document.execCommand("copy");
    } catch (error) {
        copied = false;
    }
    area.remove();
    if (copied) {
        return Promise.resolve(true);
    }
    if (navigator.clipboard && window.isSecureContext) {
        return navigator.clipboard.writeText(value).then(() => true).catch(() => false);
    }
    return Promise.resolve(false);
};
const showLink = (value) => {
    let box = document.querySelector(".copy-box");
    if (!box) {
        box = document.createElement("div");
        box.className = "copy-box";
        box.innerHTML = '<p>Select the link and press Ctrl+C</p><input readonly>';
        document.body.appendChild(box);
    }
    const input = box.querySelector("input");
    input.value = value;
    box.hidden = false;
    input.focus();
    input.select();
};
document.querySelectorAll("[data-copy]").forEach((button) => {
    button.addEventListener("click", () => {
        const value = button.getAttribute("data-copy") || "";
        copyText(value).then((ok) => {
            button.title = ok ? "Copied" : "Copy link";
            if (ok) {
                showCopied(true);
                return;
            }
            showCopied(false);
            showLink(value);
        });
    });
});
document.querySelectorAll("[data-share]").forEach((button) => {
    button.addEventListener("click", async () => {
        const url = button.getAttribute("data-share") || "";
        const title = button.getAttribute("data-share-title") || "Event";
        if (navigator.share) {
            try {
                await navigator.share({ title, url });
                return;
            } catch (error) {
                if (error && error.name === "AbortError") {
                    return;
                }
            }
        }
        const ok = await copyText(url);
        button.title = ok ? "Link copied" : "Share";
        showCopied(ok);
    });
});

const eventModal = document.querySelector("#event-modal");
const eventForm = eventModal.querySelector("form");
const eventHeading = document.querySelector("#event-modal-title");
const pickerSync = new Map();

document.querySelectorAll(".create-control select").forEach((select) => {
    const wrap = select.closest(".create-control");
    wrap.classList.add("create-picker");
    const button = document.createElement("button");
    button.type = "button";
    button.className = "create-picker-button";
    const menu = document.createElement("div");
    menu.className = "create-picker-menu";
    menu.hidden = true;
    const sync = () => {
        const current = select.options[select.selectedIndex];
        button.textContent = current ? current.textContent : "";
        button.classList.toggle("is-empty", select.value === "");
        menu.querySelectorAll("button").forEach((item) => {
            item.classList.toggle("is-active", item.dataset.value === select.value);
        });
    };
    pickerSync.set(select, sync);
    [...select.options].forEach((option) => {
        if (option.value === "") {
            return;
        }
        const item = document.createElement("button");
        item.type = "button";
        item.dataset.value = option.value;
        item.textContent = option.textContent;
        item.addEventListener("click", () => {
            select.value = option.value;
            menu.hidden = true;
            sync();
        });
        menu.appendChild(item);
    });
    button.addEventListener("click", () => {
        const willOpen = menu.hidden;
        document.querySelectorAll(".create-picker-menu").forEach((other) => {
            other.hidden = true;
        });
        menu.hidden = !willOpen;
    });
    select.addEventListener("invalid", (event) => {
        event.preventDefault();
        button.focus();
        menu.hidden = false;
    });
    wrap.append(button, menu);
    sync();
});
document.addEventListener("click", (event) => {
    if (!event.target.closest(".create-picker")) {
        document.querySelectorAll(".create-picker-menu").forEach((menu) => {
            menu.hidden = true;
        });
    }
});

const fillEventForm = (data) => {
    eventHeading.textContent = data.id ? "Edit Event" : "Create Event";
    eventForm.querySelector("[name=id]").value = data.id || "";
    eventForm.querySelector("[name=title]").value = data.title || "";
    eventForm.querySelector("[name=event_type]").value = data.type || "";
    eventForm.querySelector("[name=sdg_goal]").value = data.goal || "";
    eventForm.querySelector("[name=event_from]").value = data.from || "";
    eventForm.querySelector("[name=event_to]").value = data.to || "";
    pickerSync.forEach((sync) => sync());
    eventModal.hidden = false;
    eventForm.querySelector("[name=title]").focus();
};
document.querySelector("[data-open-event]").addEventListener("click", () => fillEventForm({}));
document.querySelectorAll("[data-close-event]").forEach((control) => {
    control.addEventListener("click", () => {
        eventModal.hidden = true;
    });
});
document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
        eventModal.hidden = true;
    }
});
</script>
<?php require dirname(__DIR__, 2) . '/backend/includes/dashboard_bottom.php'; ?>
