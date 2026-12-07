<?php
/**
 * Displays aggregate report statistics by type, month, and current status.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['Administrator']);
$typeRows = $pdo->query('SELECT it.type_name, COUNT(ir.id) AS total FROM incident_types it LEFT JOIN incident_reports ir ON ir.type_id = it.id GROUP BY it.id, it.type_name ORDER BY total DESC, it.type_name')->fetchAll();
$statusRows = $pdo->query('SELECT status, COUNT(*) AS total FROM incident_reports GROUP BY status ORDER BY FIELD(status, \'Submitted\', \'Under Review\', \'Referred\', \'Resolved\', \'Closed\')')->fetchAll();
$monthRows = $pdo->query("SELECT DATE_FORMAT(submitted_at, '%Y-%m') AS month, COUNT(*) AS total FROM incident_reports WHERE submitted_at >= DATE_SUB(CURDATE(), INTERVAL 11 MONTH) GROUP BY DATE_FORMAT(submitted_at, '%Y-%m') ORDER BY month")->fetchAll();
$allStatuses = ['Submitted', 'Under Review', 'Referred', 'Resolved', 'Closed'];
$statusMap = array_column($statusRows, 'total', 'status');
$pageTitle = 'Report statistics';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">SYSTEM INSIGHTS</span><h1>Report statistics</h1><p>Case volume and outcomes across the incident reporting system.</p></div></div>
<div class="row g-4"><div class="col-lg-6"><section class="surface-card"><h2>Reports by incident type</h2><div style="height:300px" class="mt-3"><canvas id="typeChart" aria-label="Reports by incident type"></canvas></div></section></div><div class="col-lg-6"><section class="surface-card"><h2>Reports by status</h2><div style="height:300px" class="mt-3"><canvas id="statusChart" aria-label="Reports by current status"></canvas></div></section></div><div class="col-12"><section class="surface-card"><h2>Reports per month</h2><div style="height:300px" class="mt-3"><canvas id="monthChart" aria-label="Reports submitted per month"></canvas></div></section></div></div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script nonce="<?= e(csp_nonce()) ?>">
document.addEventListener('DOMContentLoaded', () => {
    const palette = ['#4F46E5', '#06B6D4', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#14B8A6'];
    const baseOptions = { responsive: true, maintainAspectRatio: false, plugins: { legend: { labels: { usePointStyle: true, padding: 18 } } } };
    new Chart(document.getElementById('typeChart'), { type: 'bar', data: { labels: <?= json_encode(array_column($typeRows, 'type_name'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, datasets: [{ label: 'Reports', data: <?= json_encode(array_map('intval', array_column($typeRows, 'total'))) ?>, backgroundColor: palette, borderRadius: 7 }] }, options: { ...baseOptions, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
    new Chart(document.getElementById('statusChart'), { type: 'doughnut', data: { labels: <?= json_encode($allStatuses) ?>, datasets: [{ data: <?= json_encode(array_map(static fn(string $status): int => (int) ($statusMap[$status] ?? 0), $allStatuses)) ?>, backgroundColor: ['#94A3B8', '#F59E0B', '#3B82F6', '#10B981', '#334155'], borderWidth: 0 }] }, options: { ...baseOptions, cutout: '67%' } });
    new Chart(document.getElementById('monthChart'), { type: 'line', data: { labels: <?= json_encode(array_map(static fn(array $row): string => date('M Y', strtotime($row['month'] . '-01')), $monthRows)) ?>, datasets: [{ label: 'Reports', data: <?= json_encode(array_map('intval', array_column($monthRows, 'total'))) ?>, borderColor: '#4F46E5', backgroundColor: 'rgba(79,70,229,.12)', fill: true, tension: .35 }] }, options: { ...baseOptions, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
