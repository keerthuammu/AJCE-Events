<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';
require_login();
require_once dirname(__DIR__, 2) . '/backend/includes/sample_events.php';
require_once dirname(__DIR__, 2) . '/backend/includes/event_editor.php';

$event = event_by_slug((string) ($_GET['slug'] ?? ''));
if ($event === null) {
    $event = public_event_record((string) ($_GET['slug'] ?? ''));
}
$viewer = current_user();
$explorePath = ($viewer['audience'] ?? '') === 'teacher'
    ? 'frontend/teacher/explore.php'
    : 'frontend/student/explore.php';
$record = $event ? event_registration_by_slug((string) $event['slug']) : null;
$eventId = $record ? (int) $record['id'] : 0;
$registrationOpen = $record !== null && (int) $record['registration_open'] === 1;
$categories = $eventId > 0 ? event_fee_categories($eventId) : [];
$selected = (int) ($_POST['category_id'] ?? $_GET['category'] ?? ($categories[0]['id'] ?? 0));
$price = $eventId > 0 ? registration_price($eventId, $categories ? $selected : null) : null;
$blocked = $event !== null && is_other_college_student($viewer) && !event_open_to_other_colleges($event);

if ($event !== null && !$blocked && $record !== null) {
    if (student_is_registered($eventId, (int) $viewer['id']) || !registration_requires_payment($eventId)) {
        redirect('frontend/public/event_details.php?slug=' . rawurlencode((string) $event['slug']));
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $registrationOpen) {
        $back = 'frontend/public/event_payment.php?slug=' . rawurlencode((string) $event['slug']);
        if ($categories) {
            $back .= '&category=' . $selected;
        }
        if (!csrf_valid()) {
            flash('error', 'That form expired. Please submit it again.');
            redirect($back);
        }
        $problem = pay_and_register($eventId, (int) $viewer['id'], $categories ? $selected : null);
        if ($problem === null) {
            flash('success', 'Registered successfully.');
            redirect(registration_list_path($viewer));
        }
        flash('error', $problem);
        redirect($back);
    }
}

$pageTitle = $event ? 'Payment · ' . $event['title'] : 'Payment';
$navActive = 'events';
require dirname(__DIR__, 2) . '/backend/includes/header.php';

if ($event === null || $record === null) {
    echo '<section class="page-intro"><h1>Event not found</h1><p>That event is not on the public programme.</p>';
    echo '<a class="btn btn-brand" href="' . e(url($explorePath)) . '">Back to events</a></section>';
    require dirname(__DIR__, 2) . '/backend/includes/footer.php';
    return;
}
if ($blocked) {
    echo '<section class="page-intro"><h1>Event not available</h1><p>This event is open to AJCE students only.</p>';
    echo '<a class="btn btn-brand" href="' . e(url($explorePath)) . '">Back to events</a></section>';
    require dirname(__DIR__, 2) . '/backend/includes/footer.php';
    return;
}
?>
<article class="detail">
    <?php render_flashes(); ?>
    <a class="text-link back-link" href="<?= e(url('frontend/public/event_details.php?slug=' . rawurlencode((string) $event['slug']))) ?>"><i class="bi bi-arrow-left"></i> Back to event</a>
    <header class="detail-hero tone-<?= e($event['tone']) ?>">
        <p class="eyebrow">Payment</p>
        <h1><?= e($event['title']) ?></h1>
        <p>Registration is saved after this payment is completed.</p>
    </header>
    <div class="detail-card pay-card">
        <?php if (!$registrationOpen): ?>
            <p>Registration is closed for this event.</p>
            <a class="btn btn-quiet" href="<?= e(url('frontend/public/event_details.php?slug=' . rawurlencode((string) $event['slug']))) ?>">Back to event</a>
        <?php elseif ($price === null): ?>
            <p>Choose a participation category before paying.</p>
        <?php else: ?>
            <form method="post">
                <?= csrf_field() ?>
                <?php if (count($categories) > 1): ?>
                    <label class="field">Category
                        <select name="category_id" id="pay-category">
                            <?php foreach ($categories as $category): ?>
                                <?php $option = registration_price($eventId, (int) $category['id']); ?>
                                <option
                                    value="<?= (int) $category['id'] ?>"
                                    data-type="<?= e((string) ($option['fee_type'] ?? '')) ?>"
                                    data-show-type="<?= !empty($option['show_type']) ? '1' : '0' ?>"
                                    data-base="<?= (int) ($option['base'] ?? 0) ?>"
                                    data-gst="<?= (int) ($option['gst'] ?? 0) ?>"
                                    data-total="<?= (int) ($option['total'] ?? 0) ?>"
                                    <?= (int) $category['id'] === $selected ? 'selected' : '' ?>
                                ><?= e((string) $category['category_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                <?php elseif (count($categories) === 1): ?>
                    <input type="hidden" name="category_id" value="<?= (int) $categories[0]['id'] ?>">
                <?php endif; ?>
                <ul>
                    <?php if ($price['category_name']): ?>
                        <li id="pay-category-row"><span>Category</span><strong id="pay-category-name"><?= e((string) $price['category_name']) ?></strong></li>
                    <?php endif; ?>
                    <li id="pay-type-row"<?= $price['show_type'] ? '' : ' hidden' ?>><span>Fee type</span><strong id="pay-type"><?= e((string) $price['fee_type']) ?></strong></li>
                    <li id="pay-base-row"<?= $price['gst'] > 0 ? '' : ' hidden' ?>><span>Registration fee</span><strong id="pay-base">₹<?= e(number_format((int) $price['base'])) ?></strong></li>
                    <li id="pay-gst-row"<?= $price['gst'] > 0 ? '' : ' hidden' ?>><span>GST (18%)</span><strong id="pay-gst">₹<?= e(number_format((int) $price['gst'])) ?></strong></li>
                    <li><span>Amount to pay</span><strong class="pay-total" id="pay-total">₹<?= e(number_format((int) $price['total'])) ?></strong></li>
                </ul>
                <button class="btn btn-brand btn-block" type="submit" id="pay-button"><?= (int) $price['total'] > 0 ? 'Pay ₹' . number_format((int) $price['total']) : 'Register' ?></button>
            </form>
        <?php endif; ?>
    </div>
</article>
<?php if (count($categories) > 1 && $registrationOpen && $price !== null): ?>
<script>
(function () {
    var select = document.getElementById('pay-category');
    if (!select) return;
    var money = function (value) { return '₹' + Number(value).toLocaleString('en-IN'); };
    var paint = function () {
        var option = select.options[select.selectedIndex];
        var gst = Number(option.getAttribute('data-gst') || 0);
        var total = Number(option.getAttribute('data-total') || 0);
        document.getElementById('pay-category-name').textContent = option.text;
        document.getElementById('pay-type').textContent = option.getAttribute('data-type') || '';
        document.getElementById('pay-type-row').hidden = option.getAttribute('data-show-type') !== '1';
        document.getElementById('pay-base').textContent = money(option.getAttribute('data-base') || 0);
        document.getElementById('pay-gst').textContent = money(gst);
        document.getElementById('pay-base-row').hidden = gst <= 0;
        document.getElementById('pay-gst-row').hidden = gst <= 0;
        document.getElementById('pay-total').textContent = money(total);
        document.getElementById('pay-button').textContent = total > 0 ? 'Pay ' + money(total) : 'Register';
    };
    select.addEventListener('change', paint);
})();
</script>
<?php endif; ?>
<?php require dirname(__DIR__, 2) . '/backend/includes/footer.php'; ?>
