<?php
header('Content-Type: application/json');
require 'db.php';

$stmt = $db->query("SELECT * FROM transactions ORDER BY time DESC LIMIT 20");
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate stats
$totalStmt = $db->query("SELECT COUNT(*) as count, SUM(amount) as total FROM transactions");
$stats = $totalStmt->fetch(PDO::FETCH_ASSOC);

$fraudStmt = $db->query("SELECT COUNT(*) as count, SUM(amount) as total FROM transactions WHERE status = 'Fraudulent'");
$fraudStats = $fraudStmt->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    'transactions' => $transactions,
    'stats' => [
        'total_count' => $stats['count'] ?? 0,
        'total_amount' => $stats['total'] ?? 0,
        'fraud_count' => $fraudStats['count'] ?? 0,
        'fraud_amount' => $fraudStats['total'] ?? 0
    ]
]);
?>
