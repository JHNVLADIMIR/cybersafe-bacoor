<?php
/**
 * Streams a CSV summary limited to cases handled by the signed-in staff member.
 */
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['Cyber Desk Officer', 'Administrator']);
$statement = $pdo->prepare(
    'SELECT ir.reference_no, ir.title, ir.status, MAX(cu.updated_at) AS last_handled,
            COUNT(cu.id) AS update_count
     FROM case_updates cu JOIN incident_reports ir ON ir.id = cu.report_id
     WHERE cu.officer_id = ?
     GROUP BY ir.id, ir.reference_no, ir.title, ir.status
     ORDER BY last_handled DESC'
);
$statement->execute([$user['id']]);
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="poblacion-case-summary-' . date('Y-m-d') . '.csv"');
header('Cache-Control: private, no-store');
$output = fopen('php://output', 'wb');
if ($output === false) {
    throw new RuntimeException('Unable to open the CSV output stream.');
}
fputcsv($output, ['Reference', 'Title', 'Current status', 'Last handled', 'Case updates'], ',', '"', '\\');
while ($row = $statement->fetch()) {
    fputcsv($output, array_map('csv_safe_value', array_values($row)), ',', '"', '\\');
}
fclose($output);
