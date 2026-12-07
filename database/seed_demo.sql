-- Optional, rerunnable sample cases for local screenshots and demonstrations.
USE cirs_db;

INSERT IGNORE INTO incident_reports
    (reference_no, reporter_id, type_id, title, description, platform_used,
     date_occurred, suspect_details, status, submitted_at)
VALUES
    ('CIRS-20261201-D001', (SELECT id FROM users WHERE email = 'resident@cirs.local'), (SELECT id FROM incident_types WHERE type_name = 'Phishing'), 'Fake delivery fee message', 'A text message requested a small delivery fee through a suspicious link.', 'SMS', '2026-11-30', 'Unknown sender using a shortened URL', 'Submitted', '2026-12-01 09:10:00'),
    ('CIRS-20261201-D002', (SELECT id FROM users WHERE email = 'resident@cirs.local'), (SELECT id FROM incident_types WHERE type_name = 'Online Selling Scam'), 'Marketplace seller stopped responding', 'Payment was sent for a household item but no tracking details were provided.', 'Facebook Marketplace', '2026-11-29', 'Seller profile name supplied to officer', 'Under Review', '2026-12-01 10:30:00'),
    ('CIRS-20261201-D003', (SELECT id FROM users WHERE email = 'resident@cirs.local'), (SELECT id FROM incident_types WHERE type_name = 'Account Hacking'), 'Email account access alert', 'An account recovery notification arrived for an action the reporter did not request.', 'Email', '2026-11-28', NULL, 'Referred', '2026-12-01 11:45:00'),
    ('CIRS-20261201-D004', (SELECT id FROM users WHERE email = 'resident@cirs.local'), (SELECT id FROM incident_types WHERE type_name = 'Cyberbullying'), 'Repeated unwanted group messages', 'The reporter received repeated unwanted messages in a community group.', 'Messenger', '2026-11-27', NULL, 'Resolved', '2026-12-01 13:15:00'),
    ('CIRS-20261201-D005', (SELECT id FROM users WHERE email = 'resident@cirs.local'), (SELECT id FROM incident_types WHERE type_name = 'Data Privacy Violation'), 'Personal details posted publicly', 'A screenshot of personal contact information was posted without permission.', 'Public social media page', '2026-11-26', NULL, 'Closed', '2026-12-01 14:25:00'),
    ('CIRS-20261202-D006', (SELECT id FROM users WHERE email = 'resident@cirs.local'), (SELECT id FROM incident_types WHERE type_name = 'Phishing'), 'Bank impersonation email', 'An email copied the visual style of a bank and asked the recipient to sign in.', 'Email', '2026-12-01', 'Sender address appears unrelated to the bank', 'Under Review', '2026-12-02 08:40:00'),
    ('CIRS-20261202-D007', (SELECT id FROM users WHERE email = 'resident@cirs.local'), (SELECT id FROM incident_types WHERE type_name = 'Online Selling Scam'), 'Advance payment for event tickets', 'The seller requested an advance transfer and then removed the listing.', 'Online classifieds', '2026-11-30', NULL, 'Referred', '2026-12-02 09:20:00'),
    ('CIRS-20261202-D008', (SELECT id FROM users WHERE email = 'resident@cirs.local'), (SELECT id FROM incident_types WHERE type_name = 'Account Hacking'), 'Social account password changed', 'The reporter noticed an unexpected password change and recovered the account.', 'Social media', '2026-11-30', NULL, 'Resolved', '2026-12-02 10:05:00'),
    ('CIRS-20261203-D009', (SELECT id FROM users WHERE email = 'resident@cirs.local'), (SELECT id FROM incident_types WHERE type_name = 'Cyberbullying'), 'Abusive direct messages', 'An account sent abusive messages after a disagreement in a public discussion.', 'Social media direct messages', '2026-12-02', NULL, 'Submitted', '2026-12-03 12:00:00'),
    ('CIRS-20261203-D010', (SELECT id FROM users WHERE email = 'resident@cirs.local'), (SELECT id FROM incident_types WHERE type_name = 'Data Privacy Violation'), 'Unknown app using contact list', 'A mobile app appeared to share contact details without a clear explanation.', 'Mobile application', '2026-12-02', NULL, 'Under Review', '2026-12-03 13:45:00'),
    ('CIRS-20261204-D011', (SELECT id FROM users WHERE email = 'resident@cirs.local'), (SELECT id FROM incident_types WHERE type_name = 'Phishing'), 'Fake account verification page', 'A message directed the reporter to a login page that appeared unrelated to the service.', 'SMS and web browser', '2026-12-03', NULL, 'Closed', '2026-12-04 08:15:00'),
    ('CIRS-20261204-D012', (SELECT id FROM users WHERE email = 'resident@cirs.local'), (SELECT id FROM incident_types WHERE type_name = 'Online Selling Scam'), 'Payment confirmation screenshot dispute', 'A buyer presented a payment confirmation that did not match the receiving account.', 'Online marketplace', '2026-12-03', NULL, 'Submitted', '2026-12-04 11:35:00');

INSERT IGNORE INTO case_updates (report_id, officer_id, status, remarks, updated_at)
SELECT ir.id, (SELECT id FROM users WHERE email = 'officer@cirs.local'), ir.status,
       CASE ir.status
           WHEN 'Submitted' THEN 'The report is in the intake queue.'
           WHEN 'Under Review' THEN 'Initial review is in progress.'
           WHEN 'Referred' THEN 'The report was referred to the appropriate agency.'
           WHEN 'Resolved' THEN 'Follow-up guidance was provided and the case was resolved.'
           ELSE 'The case record was reviewed and closed.'
       END,
       DATE_ADD(ir.submitted_at, INTERVAL 1 HOUR)
FROM incident_reports ir
WHERE ir.reference_no LIKE 'CIRS-2026120_-D%'
  AND ir.status <> 'Submitted'
  AND NOT EXISTS (
      SELECT 1 FROM case_updates cu WHERE cu.report_id = ir.id
  );

INSERT IGNORE INTO referrals (report_id, referred_by, agency_name, reference_no, referred_at)
SELECT ir.id, (SELECT id FROM users WHERE email = 'officer@cirs.local'), 'PNP-ACG',
       CONCAT('DEMO-ACG-', RIGHT(ir.reference_no, 4)), DATE_ADD(ir.submitted_at, INTERVAL 2 HOUR)
FROM incident_reports ir
WHERE ir.reference_no IN ('CIRS-20261201-D003', 'CIRS-20261202-D007')
  AND NOT EXISTS (SELECT 1 FROM referrals r WHERE r.report_id = ir.id);
