<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? APP_NAME;
$documentTitle = $pageTitle === APP_NAME ? APP_NAME . ' · ' . COLLEGE_NAME : $pageTitle . ' · ' . APP_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Event portal for Amal Jyothi College of Engineering and visiting colleges.">
    <title><?= e($documentTitle) ?></title>
    <link rel="icon" href="<?= e(url('frontend/assets/images/ajce-logo.png')) ?>" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('frontend/assets/vendor/bootstrap/css/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('frontend/assets/vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('frontend/assets/css/app.css?v=47')) ?>">
    <?php if (!empty($isLanding)): ?>
        <link rel="stylesheet" href="<?= e(url('frontend/assets/css/home.css?v=9')) ?>">
    <?php endif; ?>
</head>
