<?php
header('Content-Type: application/json');
require 'db.php';

$data = json_decode(file_get_contents('php://input'), true);

if ($data) {
    $amount = (float)$data['amount'];
    $currency = $data['currency'] ?? 'USD';
    $location = $data['location'];
    $customer_name = $data['customer_name'];
    
    // Simple AI Simulation (Heuristics)
    $ai_score = 0.1; // Base score
    
    if ($amount > 1000) $ai_score += 0.4;
    $highRiskCountries = ['RU', 'NG', 'KP', 'IR', 'IN'];
    foreach ($highRiskCountries as $country) {
        if (strpos($location, $country) !== false) {
            $ai_score += 0.4;
        }
    }
    
    // Add some random noise to simulate AI model confidence
    $ai_score += (mt_rand(-10, 10) / 100);
    if ($ai_score > 0.99) $ai_score = 0.99;
    if ($ai_score < 0.01) $ai_score = 0.01;
    
    $status = 'Approved';
    if ($ai_score > 0.75) {
        $status = 'Fraudulent';
    } elseif ($ai_score > 0.5) {
        $status = 'Manual Review';
    }
    
    $stmt = $db->prepare("INSERT INTO transactions (customer_name, amount, currency, location, ai_score, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$customer_name, $amount, $currency, $location, $ai_score, $status]);
    
    $id = $db->lastInsertId();
    $newTx = $db->query("SELECT * FROM transactions WHERE id = $id")->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'transaction' => $newTx]);
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid data']);
}
?>
