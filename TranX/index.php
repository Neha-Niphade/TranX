<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

// Handle Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TranX - AI-Based Retail Transaction Fraud Detection</title>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar glass">
            <div class="sidebar-header">
                <i class="fa-solid fa-shield-halved brand-icon"></i>
                <h2>TranX</h2>
                <div class="glow-dot"></div>
            </div>
            
            <ul class="nav-links">
                <li class="active"><a href="#"><i class="fa-solid fa-chart-line"></i> Dashboard</a></li>
                <li><a href="#transactions-section"><i class="fa-solid fa-list-ul"></i> Transactions</a></li>
                <li><a href="#stats-section"><i class="fa-solid fa-microchip"></i> System Stats</a></li>
                <li style="margin-top: 2rem;"><a href="?logout=1" style="color: var(--danger);"><i class="fa-solid fa-right-from-bracket"></i> Secure Logout</a></li>
            </ul>

            <div class="sidebar-footer">
                <div class="system-status">
                    <i class="fa-solid fa-circle-check"></i> System Online
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header>
                <div class="header-left">
                    <h1>Overview</h1>
                    <p>Real-time retail transaction monitoring</p>
                </div>
                <div class="header-right">
                    <button class="btn btn-primary glow-btn" id="btn-simulate" onclick="openSimulateModal()">
                        <i class="fa-solid fa-bolt"></i> Simulate Transaction
                    </button>
                    <div class="user-profile">
                        <img src="https://i.pravatar.cc/150?img=11" alt="Admin" />
                        <span><?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></span>
                    </div>
                </div>
            </header>

            <!-- KPI Summary Cards -->
            <section class="kpi-cards">
                <div class="card kpi-card glass">
                    <div class="kpi-icon blue"><i class="fa-solid fa-money-bill-transfer"></i></div>
                    <div class="kpi-content">
                        <h3>Total Transactions</h3>
                        <p class="kpi-value" id="kpi-total-tx">0</p>
                    </div>
                </div>
                <div class="card kpi-card glass warning">
                    <div class="kpi-icon yellow"><i class="fa-solid fa-triangle-exclamation"></i></div>
                    <div class="kpi-content">
                        <h3>Fraud Detected</h3>
                        <p class="kpi-value" id="kpi-fraud-tx">0</p>
                    </div>
                </div>
                <div class="card kpi-card glass success">
                    <div class="kpi-icon green"><i class="fa-solid fa-sack-dollar"></i></div>
                    <div class="kpi-content">
                        <h3>Total Volume</h3>
                        <p class="kpi-value" id="kpi-total-vol">$0.00</p>
                    </div>
                </div>
                <div class="card kpi-card glass danger">
                    <div class="kpi-icon red"><i class="fa-solid fa-fire"></i></div>
                    <div class="kpi-content">
                        <h3>Fraud Volume</h3>
                        <p class="kpi-value" id="kpi-fraud-vol">$0.00</p>
                    </div>
                </div>
            </section>

            <!-- Chart Section -->
            <section class="chart-section glass">
                <div class="chart-header">
                    <h3>Live Transaction Feeds & AI Anomalies</h3>
                </div>
                <div class="chart-container">
                    <canvas id="fraudChart"></canvas>
                </div>
            </section>

            <!-- Transactions Table & Recent Highlight Section -->
            <section id="transactions-section" class="table-section glass mt-4">
                <div class="table-header">
                    <h3>Recent Transactions Log</h3>
                    <button class="btn btn-outline" onclick="fetchTransactions()"><i class="fa-solid fa-rotate-right"></i> Refresh</button>
                </div>
                
                <!-- NEW FEATURE: Latest Transaction Highlight -->
                <div class="latest-tx-wrapper" id="latest-transaction-box" style="display: none;">
                    <div class="latest-tx-glass">
                        <div class="lt-header">
                            <i class="fa-solid fa-bell lt-icon"></i> 
                            <span>Most Recent Transaction Captured</span>
                            <span id="lt-time-badge" class="lt-time">Just now</span>
                        </div>
                        <div class="lt-grid">
                            <div class="lt-col">
                                <small>Customer</small>
                                <strong id="lt-customer">-</strong>
                            </div>
                            <div class="lt-col">
                                <small>Amount</small>
                                <strong id="lt-amount">-</strong>
                            </div>
                            <div class="lt-col">
                                <small>Location</small>
                                <strong id="lt-location">-</strong>
                            </div>
                            <div class="lt-col">
                                <small>AI Risk Score</small>
                                <strong id="lt-risk">-</strong>
                            </div>
                            <div class="lt-col">
                                <small>Verdict</small>
                                <div id="lt-status">-</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="transactionsTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Location</th>
                                <th>AI Risk Score</th>
                                <th>Status</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody id="transactionsBody">
                            <!-- Dynamic Content -->
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- NEW FEATURE: Statistics at the end of the Dashboard -->
            <section id="stats-section" class="advanced-stats mt-4 mb-4">
                <div class="stats-header" style="margin-bottom: 1.5rem;">
                    <h2><i class="fa-solid fa-server"></i> Deep AI Engine Statistics</h2>
                    <p style="color: var(--text-muted);">Real-time performance metrics of the TranX predictive neural net.</p>
                </div>
                
                <div class="stats-grid">
                    <!-- Stat Card 1 -->
                    <div class="stat-card glass">
                        <div class="stat-icon"><i class="fa-solid fa-microchip"></i></div>
                        <div class="stat-info">
                            <h4>Active AI Model</h4>
                            <p>TranX-Boost v4.2</p>
                        </div>
                    </div>
                    <!-- Stat Card 2 -->
                    <div class="stat-card glass">
                        <div class="stat-icon" style="color: var(--success);"><i class="fa-solid fa-bullseye"></i></div>
                        <div class="stat-info">
                            <h4>Model Accuracy</h4>
                            <p class="text-success">99.84% <i class="fa-solid fa-arrow-trend-up"></i></p>
                        </div>
                    </div>
                    <!-- Stat Card 3 -->
                    <div class="stat-card glass">
                        <div class="stat-icon" style="color: var(--primary);"><i class="fa-solid fa-stopwatch"></i></div>
                        <div class="stat-info">
                            <h4>Inference Latency</h4>
                            <p>42ms / Transact</p>
                        </div>
                    </div>
                    <!-- Stat Card 4 -->
                    <div class="stat-card glass">
                        <div class="stat-icon" style="color: var(--warning);"><i class="fa-solid fa-shield-cat"></i></div>
                        <div class="stat-info">
                            <h4>Rules Triggered</h4>
                            <p id="stat-rules" class="text-warning">Calculating...</p>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <!-- Modal for Simulating Transaction -->
    <div id="simulateModal" class="modal glass-modal">
        <div class="modal-content glass">
            <span class="close-btn" onclick="closeSimulateModal()">&times;</span>
            <div class="modal-header">
                <h2><i class="fa-solid fa-robot"></i> New Transaction Simulation</h2>
                <p>Run transaction data through the AI scoring engine.</p>
            </div>
            <form id="simulateForm" onsubmit="submitTransaction(event)">
                <div class="form-group">
                    <label>Customer Name</label>
                    <input type="text" id="customer_name" required placeholder="e.g. John Doe">
                </div>
                <div class="form-group">
                    <label>Amount & Currency</label>
                    <div style="display: flex; gap: 0.5rem;">
                        <select id="currency" required style="background: rgba(0, 0, 0, 0.2); border: 1px solid var(--glass-border); border-radius: 8px; color: var(--text-main); padding: 0.8rem; width: 100px; font-family: inherit;">
                            <option value="USD">USD ($)</option>
                            <option value="EUR">EUR (€)</option>
                            <option value="GBP">GBP (£)</option>
                            <option value="INR">INR (₹)</option>
                            <option value="AUD">AUD ($)</option>
                            <option value="CAD">CAD ($)</option>
                        </select>
                        <input type="number" id="amount" step="0.01" required placeholder="150.00" style="flex-grow: 1;">
                    </div>
                </div>
                <div class="form-group">
                    <label>Location</label>
                    <input type="text" id="location" required placeholder="New York, US">
                    <small>High risk keywords (Simulation): RU, NG, KP, IR</small>
                </div>
                <button type="submit" class="btn btn-primary w-100 glow-btn" id="submitBtn">
                    Process Transaction
                </button>
            </form>
        </div>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>
