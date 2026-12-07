<?php
/**
 * Public landing page with reporting steps and latest scam advisories.
 */
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Cyber safety starts here';
$advisories = $pdo->query('SELECT title, body, category, posted_at FROM advisories ORDER BY posted_at DESC LIMIT 3')->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<section class="landing-hero">
    <div class="hero-copy">
        <span class="eyebrow"><i class="bi bi-shield-check me-2"></i>BARANGAY POBLACION · BACOOR</span>
        <h1>A safer digital community starts with <span>speaking up.</span></h1>
        <p class="hero-tagline">Report cyber incidents. Track cases. Stay safe online.</p>
        <p>Report cyber incidents securely, follow your case, and get timely alerts to help protect your neighbors.</p>
        <div class="d-flex flex-wrap gap-3 mt-4">
            <a class="btn btn-primary btn-lg" href="/cirs/register.php">Create resident account <i class="bi bi-arrow-up-right ms-2"></i></a>
            <a class="btn btn-outline-secondary btn-lg" href="/cirs/registration_status.php">Check application status</a>
        </div>
        <div class="hero-proof"><span class="proof-icon"><i class="bi bi-lock-fill"></i></span><span><strong>Private by design</strong><small>Your reports are only shared with authorized case staff.</small></span></div>
    </div>
    <div class="hero-visual" aria-label="Cyber safety illustration">
        <div class="orbit orbit-one"></div><div class="orbit orbit-two"></div>
        <div class="hero-shield"><i class="bi bi-shield-fill-check"></i></div>
        <div class="floating-card card-report"><span class="mini-icon purple"><i class="bi bi-file-earmark-text"></i></span><span><strong>Report received</strong><small>Case securely recorded</small></span><i class="bi bi-check-circle-fill text-success ms-auto"></i></div>
        <div class="floating-card card-alert"><span class="mini-icon cyan"><i class="bi bi-bell"></i></span><span><strong>Stay informed</strong><small>Community scam alerts</small></span></div>
        <div class="hero-grid"></div>
    </div>
</section>
<section class="trust-strip"><span>SECURE REPORTING</span><i class="bi bi-dot"></i><span>CASE FOLLOW-UP</span><i class="bi bi-dot"></i><span>COMMUNITY AWARENESS</span></section>
<section class="section-block" id="how-to-report">
    <div class="section-heading"><span class="eyebrow">HOW IT WORKS</span><h2>Getting help is three steps away.</h2><p>A clear path from report to response.</p></div>
    <div class="row g-4 mt-2">
        <?php foreach ([['1', 'Create your account', 'Register with your resident details. An administrator reviews new applications.'], ['2', 'Tell us what happened', 'Submit an incident report and attach relevant screenshots or documents.'], ['3', 'Follow your case', 'Track case updates and agency referrals from your private dashboard.']] as [$number, $title, $copy]): ?>
            <div class="col-md-4"><article class="step-card"><span class="step-number"><?= e($number) ?></span><h3><?= e($title) ?></h3><p><?= e($copy) ?></p></article></div>
        <?php endforeach; ?>
    </div>
</section>
<section class="section-block alerts-preview" id="safety">
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 section-heading"><div><span class="eyebrow">COMMUNITY ALERTS</span><h2>Scam signals worth knowing.</h2><p>Recent advisories from the Cyber Desk.</p></div><a href="/cirs/login.php" class="text-link">View all advisories <i class="bi bi-arrow-right"></i></a></div>
    <div class="row g-3">
        <?php if (!$advisories): ?><div class="col-12"><div class="empty-state">New community advisories will appear here.</div></div><?php endif; ?>
        <?php foreach ($advisories as $advisory): ?><div class="col-md-4"><article class="alert-card"><span class="category-pill"><?= e($advisory['category']) ?></span><h3><?= e($advisory['title']) ?></h3><p><?= e(mb_strimwidth($advisory['body'], 0, 130, '...')) ?></p><small><?= e(date('M j, Y', strtotime($advisory['posted_at']))) ?></small></article></div><?php endforeach; ?>
    </div>
</section>
<footer class="public-footer"><div class="brand-lockup"><span class="brand-mark"><i class="bi bi-shield-lock-fill"></i></span><span><strong>Poblacion Cyber Safety</strong><small>Incident Reporting Portal</small></span></div><p>Need to escalate a cybercrime? Contact <strong>PNP-ACG</strong>, the <strong>NBI</strong>, or <strong>DICT</strong> through their official channels.</p><span>© <?= e(date('Y')) ?> Poblacion Cyber Safety Portal</span></footer>
<?php require __DIR__ . '/includes/footer.php'; ?>
