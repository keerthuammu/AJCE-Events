<?php
declare(strict_types=1);

require_once __DIR__ . '/auth_check.php';

$navActive = $navActive ?? '';
$viewer = current_user();
?>
<?php require __DIR__ . '/head.php'; ?>
<body class="<?= e($bodyClass ?? 'site-body') ?>">
<a class="skip-link" href="#content">Skip to content</a>
<?php if (!empty($isLanding)): ?>
<div class="landing-topline">
    <span><i class="bi bi-geo-alt-fill" aria-hidden="true"></i> <?= e(COLLEGE_PLACE) ?></span>
</div>
<?php endif; ?>
<header class="site-nav">
    <a class="brand" href="<?= e(url('frontend/public/index.php')) ?>">
        <img src="<?= e(url('frontend/assets/images/ajce-logo.png')) ?>" alt="<?= e(COLLEGE_NAME) ?>">
    </a>
    <button class="icon-btn nav-toggle" type="button" data-nav-toggle aria-label="Open menu">
        <i class="bi bi-list"></i>
    </button>
    <nav class="site-links" data-site-links>
        <?php if (empty($isLanding)): ?>
            <a class="<?= $navActive === 'home' ? 'is-active' : '' ?>" href="<?= e(url('frontend/public/index.php')) ?>">Home</a>
        <?php endif; ?>
        <?php if ($viewer && empty($isLanding)): ?>
            <a class="<?= $navActive === 'events' ? 'is-active' : '' ?>" href="<?= e(url($viewer['audience'] === 'teacher' ? 'frontend/teacher/explore.php' : 'frontend/student/explore.php')) ?>">Events</a>
        <?php endif; ?>
        <?php if (!empty($isLanding) && !$viewer): ?>
            <button class="btn btn-brand" type="button" data-bs-toggle="modal" data-bs-target="#loginAccessModal"><i class="bi bi-person" aria-hidden="true"></i> Login</button>
        <?php endif; ?>
        <?php if ($viewer && empty($isLanding)): ?>
            <a class="btn btn-brand" href="<?= e(url($viewer['audience'] === 'teacher' ? 'frontend/teacher/dashboard.php' : 'frontend/student/dashboard.php')) ?>">Dashboard</a>
        <?php elseif (!$viewer && empty($isLanding)): ?>
            <a class="btn btn-brand" href="<?= e(url('frontend/auth/login.php')) ?>">Login</a>
            <a class="btn btn-quiet" href="<?= e(url('frontend/auth/register.php')) ?>">Register</a>
        <?php endif; ?>
    </nav>
</header>
<main id="content">
