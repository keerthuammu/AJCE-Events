<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/includes/auth_check.php';
require_once dirname(__DIR__, 2) . '/backend/includes/sample_events.php';

$counts = event_counts(sample_events());
$pageTitle = APP_NAME;
$navActive = 'home';
$isLanding = true;
$bodyClass = 'site-body landing-body';
require dirname(__DIR__, 2) . '/backend/includes/header.php';
?>
<section class="hero hero-solo landing-hero">
    <div class="hero-copy">
        <h1 class="landing-title"><?= e(COLLEGE_NAME) ?></h1>
        <p class="landing-brand">AJCE EVENTS</p>
        <p class="landing-tagline">Where Excellence Meets Innovation</p>
    </div>
</section>
<section class="landing-stats-band">
    <div class="landing-stats">
        <article>
            <i class="bi bi-calendar-event" aria-hidden="true"></i>
            <div>
                <strong><?= (int) $counts['total'] ?></strong>
                <span>Total events</span>
            </div>
        </article>
        <article>
            <i class="bi bi-star-fill" aria-hidden="true"></i>
            <div>
                <strong><?= (int) $counts['active'] ?></strong>
                <span>Active events</span>
            </div>
        </article>
        <article>
            <i class="bi bi-people-fill" aria-hidden="true"></i>
            <div>
                <strong><?= (int) $counts['upcoming'] ?></strong>
                <span>Upcoming events</span>
            </div>
        </article>
        <article>
            <i class="bi bi-clock-history" aria-hidden="true"></i>
            <div>
                <strong><?= (int) $counts['past'] ?></strong>
                <span>Past events</span>
            </div>
        </article>
    </div>
</section>
<?php require dirname(__DIR__, 2) . '/backend/includes/footer.php'; ?>
