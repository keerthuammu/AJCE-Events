<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    flash('error', 'Use the logout button to end your session.');
    $user = current_user();
    if ($user) {
        redirect($user['audience'] === 'teacher' ? 'frontend/teacher/dashboard.php' : 'frontend/student/dashboard.php');
    }
    redirect('frontend/auth/login.php');
}

logout_user();
flash('success', 'You have signed out.');
redirect('frontend/auth/login.php');
