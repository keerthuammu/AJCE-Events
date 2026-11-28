<?php
declare(strict_types=1);

$pageLead = $pageLead ?? '';
require __DIR__ . '/head.php';
?>
<body class="auth-body">
<div class="auth-shell">
    <aside class="auth-panel">
        <span class="auth-badge">AJCE EVENTS</span>
        <h1>Where Ideas Meet Experiences.</h1>
        <p class="auth-kicker">Discover. Participate. Celebrate.</p>
        <div class="auth-photo">
            <img src="<?= e(url('frontend/assets/images/auth-crowd.jpg')) ?>" alt="">
        </div>
    </aside>
    <div class="auth-stage">
    <section class="auth-card">
        <a class="auth-home" href="<?= e(url('frontend/public/index.php')) ?>"><i class="bi bi-arrow-left"></i> Event site</a>
        <h2><?= e($authHeading ?? $pageTitle ?? 'Sign in') ?></h2>
        <?php if ($pageLead !== ''): ?>
            <p class="auth-lead"><?= e($pageLead) ?></p>
        <?php endif; ?>
        <?php render_flashes(); ?>
