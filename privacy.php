<?php
/**
 * Provides the registration privacy notice and data-handling summary.
 */
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Privacy notice';
require __DIR__ . '/includes/header.php';
?>
<section class="section-block privacy-page">
    <span class="eyebrow">PERSONAL DATA NOTICE · VERSION 2026-12-01</span>
    <h1>How the Poblacion Cyber Safety Portal uses your information</h1>
    <p class="lead text-muted">This notice explains the information collected when you apply for an account or submit a cyber incident report.</p>
    <div class="surface-card mt-4">
        <h2>Information and purposes</h2>
        <p>We collect your name, barangay address, email address, and contact number to review resident accounts and communicate about cases. A report may include incident details, platform and date information, optional suspect details, and evidence files you choose to attach. Security logs may record your IP address and browser user-agent when you use the portal.</p>
        <p>Information is used to verify account access, receive and assess reports, maintain a case history, contact you about a report, and protect the portal from misuse. Only authorized administrators and Cyber Desk Officers may access the data needed for their duties.</p>
        <h2 class="mt-4">Sharing and safeguarding</h2>
        <p>Case information may be shared with the relevant law-enforcement or government agency when a referral is made or otherwise lawfully required. Evidence is stored with randomized filenames and is available only through an authorized download check. Do not include passwords, financial authentication codes, or unrelated sensitive information in a report.</p>
        <h2 class="mt-4">Retention and your rights</h2>
        <p>Reports and related audit records are retained for case handling and accountability. The barangay data protection officer should set and publish the approved retention schedule before production use; this demonstration does not automatically delete records. You may request access, correction, or other assistance from the barangay office using your registered email address.</p>
        <div class="alert alert-warning small mt-4 mb-0">This project notice is a practical summary, not a substitute for review and approval by the Barangay’s Data Protection Officer under Republic Act No. 10173.</div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
