<?php
declare(strict_types=1);

$items = [
    'dashboard' => ['Dashboard', 'bi-grid', 'frontend/student/dashboard.php'],
    'explore' => ['Explore Events', 'bi-compass', 'frontend/student/explore.php'],
    'registrations' => ['My Registrations', 'bi-journal-check', 'frontend/student/registrations.php'],
    'certificates' => ['Certificates', 'bi-award', 'frontend/student/certificates.php'],
    'payments' => ['Bills & Payments', 'bi-receipt', 'frontend/student/payments.php'],
    'profile' => ['Profile', 'bi-person', 'frontend/student/profile.php'],
];
?>
<aside class="sidebar" id="sidebar" data-sidebar>
    <a class="brand brand-light" href="<?= e(url('frontend/student/dashboard.php')) ?>">
        <img src="<?= e(url('frontend/assets/images/ajce-logo.png')) ?>" alt="<?= e(COLLEGE_NAME) ?>">
        <span><small>Student</small></span>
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
