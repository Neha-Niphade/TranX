<?php
$host = '127.0.0.1';
$dbname = 'tranx_db';
$user = 'root'; // Update if your MySQL uses a different username
$pass = '';     // Update if your MySQL has a password

try {
    // Connect to MySQL server first (without specifying a database)
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create database if it does not exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname`");
    
    // Select the database
    $pdo->exec("USE `$dbname`");

    // Check if table exists
    $tableExists = $pdo->query("SHOW TABLES LIKE 'transactions'")->rowCount() > 0;

    if (!$tableExists) {
        // Create table for our transactions
        $pdo->exec("CREATE TABLE transactions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            customer_name VARCHAR(255),
            amount DECIMAL(10, 2),
            currency VARCHAR(10) DEFAULT 'USD',
            location VARCHAR(255),
            time DATETIME DEFAULT CURRENT_TIMESTAMP,
            ai_score DECIMAL(5, 4),
            status VARCHAR(50)
        )");
        
        // Insert some dummy data to populate the dashboard initial view
        $stmt = $pdo->prepare("INSERT INTO transactions (customer_name, amount, location, ai_score, status, time) VALUES (?, ?, ?, ?, ?, ?)");
        
        $dummy = [
            ['John Doe', 120.50, 'New York, US', 0.12, 'Approved', date('Y-m-d H:i:s', strtotime('-5 hours'))],
            ['Jane Smith', 4500.00, 'Moscow, RU', 0.95, 'Fraudulent', date('Y-m-d H:i:s', strtotime('-4 hours'))],
            ['Alice Jones', 25.00, 'London, UK', 0.05, 'Approved', date('Y-m-d H:i:s', strtotime('-3 hours'))],
            ['Bob Brown', 850.00, 'Lagos, NG', 0.88, 'Fraudulent', date('Y-m-d H:i:s', strtotime('-2 hours'))],
            ['Charlie Day', 60.00, 'Paris, FR', 0.10, 'Approved', date('Y-m-d H:i:s', strtotime('-1 hours'))]
        ];
        
        foreach ($dummy as $d) {
            $stmt->execute($d);
        }
    } else {
        // Fallback for users who already generated the table before adding the currency feature
        try {
            $pdo->exec("ALTER TABLE transactions ADD COLUMN currency VARCHAR(10) DEFAULT 'USD'");
        } catch (PDOException $e) {
            // Column likely already exists, ignore
        }
    }

    // Export $db variable so other scripts can interact securely via PDO
    $db = $pdo;

} catch (PDOException $e) {
    // If connection fails, output a clean JSON error compatible with the frontend
    die(json_encode(["success" => false, "error" => "Database connection failed! Check if MySQL is running. Message: " . $e->getMessage()]));
}
?>
