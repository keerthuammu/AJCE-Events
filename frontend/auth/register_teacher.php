<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';

redirect('frontend/auth/register.php?role=teacher');
