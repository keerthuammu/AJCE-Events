<?php
declare(strict_types=1);

$items = [
    'dashboard' => ['Dashboard', 'bi-grid', 'frontend/teacher/dashboard.php'],
    'explore' => ['Participate / Explore', 'bi-compass', 'frontend/teacher/explore.php'],
    'manage' => ['Add / Manage Events', 'bi-plus-circle', 'frontend/teacher/manage_events.php'],
    'my_events' => ['My Events', 'bi-calendar-event', 'frontend/teacher/my_events.php'],
    'certificates' => ['Certificates', 'bi-award', 'frontend/teacher/certificates.php'],
    'payments' => ['Bills & Payments', 'bi-receipt', 'frontend/teacher/payments.php'],
];
?>
<aside class="sidebar" id="sidebar" data-sidebar>
    <a class="brand brand-light" href="<?= e(url('frontend/teacher/dashboard.php')) ?>">
        <img src="<?= e(url('frontend/assets/images/ajce-logo.png')) ?>" alt="<?= e(COLLEGE_NAME) ?>">
        <span><small>Teacher</small></span>
    </a>
    <nav class="side-nav">
        <?php foreach ($items as $key => [$label, $icon, $href]): ?>
            <a class="side-link<?= nav_class($activeNav ?? '', $key) ?>" href="<?= e(url($href)) ?>">
                <i class="bi <?= e($icon) ?>"></i><?= e($label) ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <form class="logout-form" method="post" action="<?= e(url('frontend/auth/logout.php')) ?>">
        <?= csrf_field() ?>
        <button type="submit"><i class="bi bi-box-arrow-right"></i> Logout</button>
    </form>
</aside>
