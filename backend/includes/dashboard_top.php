<?php
declare(strict_types=1);

require __DIR__ . '/head.php';
$home = $user['audience'] === 'teacher' ? 'frontend/teacher/dashboard.php' : 'frontend/student/dashboard.php';
$profile = $user['audience'] === 'teacher' ? 'frontend/teacher/profile.php' : 'frontend/student/profile.php';
?>
<body class="app-body">
<div class="app-shell">
    <?php
    if ($user['audience'] === 'teacher') {
        require __DIR__ . '/teacher_sidebar.php';
    } else {
        require __DIR__ . '/student_sidebar.php';
    }
    ?>
    <div class="sidebar-backdrop" data-sidebar-close></div>
    <div class="app-main">
        <header class="topbar">
            <div class="topbar-title">
                <button class="icon-btn sidebar-toggle" type="button" data-sidebar-toggle aria-label="Open menu">
                    <i class="bi bi-list"></i>
                </button>
                <div>
                    <p class="eyebrow"><?= e($user['role_name']) ?></p>
                    <h1><?= e($pageTitle ?? 'Dashboard') ?></h1>
                </div>
            </div>
            <div class="topbar-tools">
                <div class="dropdown">
                    <button class="icon-btn" type="button" data-bs-toggle="dropdown" aria-label="Notifications">
                        <i class="bi bi-bell"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end notify-menu">
                        <strong>Notifications</strong>
                        <p>Nothing new yet. Event updates will arrive here.</p>
                    </div>
                </div>
                <div class="dropdown">
                    <button class="who" type="button" data-bs-toggle="dropdown" aria-label="Account menu">
                        <span class="avatar"><?= e(initials($user['full_name'])) ?></span>
                        <span class="who-copy">
                            <strong><?= e($user['full_name']) ?></strong>
                            <small><?= e($user['email']) ?></small>
                        </span>
                        <i class="bi bi-chevron-down"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="<?= e(url($profile)) ?>">Profile</a></li>
                        <li><a class="dropdown-item" href="<?= e(url('frontend/public/events.php')) ?>">Public events</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="post" action="<?= e(url('frontend/auth/logout.php')) ?>">
                                <?= csrf_field() ?>
                                <button class="dropdown-item" type="submit">Logout</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>
        <main class="content" id="content">
            <?php if ($user['audience'] === 'teacher' && !teacher_is_approved($user)): ?>
                <aside class="approval-banner">
                    <i class="bi bi-hourglass-split"></i>
                    <p>Your faculty account is verified. Administrator approval is still pending, so event management and reports stay locked. You can use the dashboard, explore events, and update your profile.</p>
                </aside>
            <?php endif; ?>
