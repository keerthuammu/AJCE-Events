<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';
require_once dirname(__DIR__, 2) . '/backend/includes/event_editor.php';
require_once dirname(__DIR__, 2) . '/backend/includes/event_repository.php';

$user = require_teacher();
if (!teacher_is_approved($user)) {
    redirect('frontend/teacher/certificates.php');
}

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$event = $id > 0 ? event_editor_record($id) : null;
if ($event === null) {
    flash('error', 'Choose an event before designing its certificate.');
    redirect('frontend/teacher/certificates.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_valid()) {
        flash('error', 'That form expired. Please submit it again.');
    } else {
        $problem = save_certificate_design($id, $_POST, $_FILES);
        flash($problem === null ? 'success' : 'error', $problem ?? 'Certificate design saved.');
    }
    redirect('frontend/teacher/certificate_design.php?id=' . $id);
}

$design = certificate_design($id);
$templateId = (int) ($_GET['template'] ?? 0);
$templateLabel = '';
if ($templateId > 0) {
    $templateRow = db()->prepare('SELECT template_name, caption FROM event_certificate_templates WHERE id = ? AND event_id = ?');
    $templateRow->execute([$templateId, $id]);
    $template = $templateRow->fetch();
    if ($template) {
        $templateLabel = (string) ($template['caption'] !== '' ? $template['caption'] : $template['template_name']);
    }
}
$layout = certificate_layout((string) ($design['layout_json'] ?? '{}'));
$targets = certificate_design_targets();
$profile = teacher_profile((int) $user['id']);
$department = trim((string) ($profile['department_name'] ?? ''));
$choices = [];
foreach (['owner' => 'Owner', 'coordinator' => 'Co-owner'] as $tab => $role) {
    $found = managed_events($tab, (int) $user['id'], $department, '', 50, 1);
    foreach ($found['rows'] as $row) {
        $choices[(int) $row['id']] = (string) $row['title'] . ' · ' . $role;
    }
}
if (!isset($choices[$id])) {
    $choices[$id] = (string) $event['title'];
}

$pageTitle = 'Certificate Design';
$activeNav = 'certificates';
require dirname(__DIR__, 2) . '/backend/includes/dashboard_top.php';
render_flashes();
?>
<section class="cert-design">
    <header class="cert-design-head">
        <a class="text-link" href="<?= e(url('frontend/teacher/certificates.php')) ?>"><i class="bi bi-arrow-left"></i> Certificates</a>
        <h2>Certificate Design</h2>
        <p><?= $templateLabel !== '' ? e($templateLabel) : 'Design your certificates' ?></p>
    </header>
    <form method="post" enctype="multipart/form-data" action="<?= e(url('frontend/teacher/certificate_design.php?id=' . $id)) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="layout_json" id="cert-layout-input" value="<?= e($layout === [] ? '{}' : (json_encode($layout, JSON_UNESCAPED_SLASHES) ?: '{}')) ?>">
        <div class="cert-design-grid">
            <div class="cert-tools">
                <h3>Certificate Frame (.png or .jpg)</h3>
                <label class="cert-upload doc-btn doc-btn-file">
                    <i class="bi bi-upload"></i> Upload Frame
                    <input type="file" name="frame" accept="image/png,image/jpeg" id="cert-frame">
                </label>
                <p class="cert-file-name" id="cert-file-name"><?= !empty($design['frame_path']) ? 'Frame uploaded' : 'No frame yet' ?></p>
                <p class="cert-note">You can use the dimension 3500×2475 for your certificates.</p>
                <label>
                    Event
                    <select id="cert-event">
                        <?php foreach ($choices as $eventId => $label): ?>
                            <option value="<?= (int) $eventId ?>" <?= (int) $eventId === $id ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Target Element
                    <select id="cert-target">
                        <option value="">SELECT OBJECT</option>
                        <?php foreach ($targets as $key => $label): ?>
                            <option value="<?= e($key) ?>"><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button class="cert-save" type="submit">Save</button>
            </div>
            <div class="cert-stage-wrap">
                <div class="cert-stage" id="cert-stage">
                    <?php if (!empty($design['frame_path'])): ?>
                        <img src="<?= e(url((string) $design['frame_path'])) ?>" alt="Certificate frame">
                    <?php else: ?>
                        <p class="cert-stage-empty">Upload a frame, choose a target, then click here to place it.</p>
                    <?php endif; ?>
                    <div class="cert-pins" id="cert-pins" role="application" aria-label="Certificate canvas"></div>
                </div>
            </div>
        </div>
    </form>
</section>
<script type="application/json" id="cert-layout-data"><?= json_encode($layout === [] ? new stdClass() : $layout, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script type="application/json" id="cert-target-names"><?= json_encode($targets, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script>
const storedLayout = JSON.parse(document.querySelector("#cert-layout-data").textContent || "{}");
const layout = storedLayout && !Array.isArray(storedLayout) ? storedLayout : {};
const names = JSON.parse(document.querySelector("#cert-target-names").textContent || "{}");
const stage = document.querySelector("#cert-stage");
const pins = document.querySelector("#cert-pins");
const target = document.querySelector("#cert-target");
const layoutInput = document.querySelector("#cert-layout-input");
const frameInput = document.querySelector("#cert-frame");
const fileName = document.querySelector("#cert-file-name");
let drag = null;

const sync = () => {
    layoutInput.value = JSON.stringify(layout);
};

const render = () => {
    pins.replaceChildren();
    Object.keys(layout).forEach((key) => {
        if (!names[key]) {
            return;
        }
        const pin = document.createElement("span");
        pin.className = "cert-pin" + (key === "qrcode" ? " is-qr" : "");
        pin.dataset.key = key;
        pin.textContent = names[key];
        pin.style.left = layout[key].x + "%";
        pin.style.top = layout[key].y + "%";
        pins.appendChild(pin);
    });
};

const pointFrom = (event) => {
    const rect = stage.getBoundingClientRect();
    return {
        x: Math.min(100, Math.max(0, ((event.clientX - rect.left) / rect.width) * 100)),
        y: Math.min(100, Math.max(0, ((event.clientY - rect.top) / rect.height) * 100))
    };
};

pins.addEventListener("pointerdown", (event) => {
    const pin = event.target.closest(".cert-pin");
    if (pin) {
        drag = pin;
        pin.setPointerCapture(event.pointerId);
        return;
    }
    const key = target.value;
    if (!key || !names[key]) {
        return;
    }
    const point = pointFrom(event);
    layout[key] = { x: Math.round(point.x * 100) / 100, y: Math.round(point.y * 100) / 100 };
    sync();
    render();
});
pins.addEventListener("pointermove", (event) => {
    if (!drag) {
        return;
    }
    const point = pointFrom(event);
    layout[drag.dataset.key] = { x: Math.round(point.x * 100) / 100, y: Math.round(point.y * 100) / 100 };
    drag.style.left = layout[drag.dataset.key].x + "%";
    drag.style.top = layout[drag.dataset.key].y + "%";
    sync();
});
pins.addEventListener("pointerup", () => {
    drag = null;
});
frameInput.addEventListener("change", () => {
    const file = frameInput.files && frameInput.files[0];
    fileName.textContent = file ? file.name : fileName.textContent;
});
document.querySelector("#cert-event").addEventListener("change", (event) => {
    const next = event.target.value;
    if (next) {
        window.location.href = "certificate_design.php?id=" + encodeURIComponent(next);
    }
});
render();
</script>
<?php require dirname(__DIR__, 2) . '/backend/includes/dashboard_bottom.php'; ?>
