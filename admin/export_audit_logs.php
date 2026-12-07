<?php
/**
 * Streams a formula-safe CSV export of administrator-visible audit records.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['Administrator']);
$search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 120);
$whereSql = '';
$parameters = [];
if ($search !== '') {
    $whereSql = ' WHERE al.action LIKE ? OR al.module LIKE ? OR u.full_name LIKE ? OR u.email LIKE ? OR al.ip_address LIKE ?';
    $pattern = '%' . $search . '%';
    $parameters = [$pattern, $pattern, $pattern, $pattern, $pattern];
}
$statement = $pdo->prepare(
    'SELECT al.created_at, u.full_name, u.email, al.module, al.action,
            al.ip_address, al.user_agent
     FROM audit_logs al LEFT JOIN users u ON u.id = al.user_id' . $whereSql .
    ' ORDER BY al.created_at DESC'
);
$statement->execute($parameters);
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="poblacion-audit-logs-' . date('Y-m-d') . '.csv"');
header('Cache-Control: private, no-store');
$output = fopen('php://output', 'wb');
if ($output === false) {
    throw new RuntimeException('Unable to open the CSV output stream.');
}
fputcsv($output, ['Timestamp', 'User', 'Email', 'Module', 'Action', 'IP address', 'User agent'], ',', '"', '\\');
while ($row = $statement->fetch()) {
    fputcsv($output, array_map('csv_safe_value', array_values($row)), ',', '"', '\\');
}
fclose($output);
