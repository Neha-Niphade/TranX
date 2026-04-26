let fraudChartInstance = null;

document.addEventListener('DOMContentLoaded', () => {
    // Initial fetch
    fetchTransactions();
    
    // Set up auto-refresh every 30 seconds
    setInterval(fetchTransactions, 30000);
});

// Modal Logic
const modal = document.getElementById('simulateModal');

function openSimulateModal() {
    modal.classList.add('show');
}

function closeSimulateModal() {
    modal.classList.remove('show');
}

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target == modal) {
        closeSimulateModal();
    }
}

// Format Currency Dynamically
const formatCurrency = (amount, currencyCode = 'USD') => {
    return new Intl.NumberFormat('en-US', { style: 'currency', currency: currencyCode }).format(amount);
};

// Map status to badge
const getStatusBadge = (status) => {
    switch(status) {
        case 'Approved': return '<span class="badge badge-success">Approved</span>';
        case 'Fraudulent': return '<span class="badge badge-danger">Fraudulent</span>';
        case 'Manual Review': return '<span class="badge badge-warning">Review</span>';
        default: return `<span class="badge">${status}</span>`;
    }
};

// Map score to color class
const getScoreClass = (score) => {
    if (score > 0.75) return 'score-high';
    if (score > 0.5) return 'score-med';
    return 'score-low';
}

async function fetchTransactions() {
    try {
        const response = await fetch('api/get_transactions.php');
        const data = await response.json();
        
        updateKPIs(data.stats);
        updateTable(data.transactions);
        updateChart(data.transactions);
        
        if (data.transactions && data.transactions.length > 0) {
            updateLatestTransaction(data.transactions[0]);
        }
    } catch (error) {
        console.error('Error fetching transactions:', error);
    }
}

function updateKPIs(stats) {
    document.getElementById('kpi-total-tx').innerText = stats.total_count;
    document.getElementById('kpi-fraud-tx').innerText = stats.fraud_count;
    document.getElementById('kpi-total-vol').innerText = formatCurrency(stats.total_amount);
    document.getElementById('kpi-fraud-vol').innerText = formatCurrency(stats.fraud_amount);
    
    // Update Advanced Stat
    const statRulesEl = document.getElementById('stat-rules');
    if (statRulesEl) {
        // Mocking rules triggered based on fraud count for demonstration
        const rulesTriggered = (stats.fraud_count * 3) + Math.floor(Math.random() * 5);
        statRulesEl.innerText = rulesTriggered;
    }
}

function updateLatestTransaction(tx) {
    const box = document.getElementById('latest-transaction-box');
    if (!box) return;
    
    box.style.display = 'block';
    
    document.getElementById('lt-customer').innerText = tx.customer_name;
    document.getElementById('lt-amount').innerText = formatCurrency(tx.amount, tx.currency || 'USD');
    document.getElementById('lt-location').innerText = tx.location;
    
    const riskEl = document.getElementById('lt-risk');
    riskEl.innerText = (tx.ai_score * 100).toFixed(1) + '%';
    riskEl.className = getScoreClass(tx.ai_score);
    
    document.getElementById('lt-status').innerHTML = getStatusBadge(tx.status);
    document.getElementById('lt-time-badge').innerText = getRelativeTime(tx.time);
}

function updateTable(transactions) {
    const tbody = document.getElementById('transactionsBody');
    tbody.innerHTML = '';
    
    transactions.forEach(tx => {
        const scoreClass = getScoreClass(tx.ai_score);
        const relativeTime = getRelativeTime(tx.time);
        
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>#${tx.id.toString().padStart(4, '0')}</td>
            <td>${tx.customer_name}</td>
            <td>${formatCurrency(tx.amount, tx.currency || 'USD')}</td>
            <td>${tx.location}</td>
            <td class="${scoreClass}">${(tx.ai_score * 100).toFixed(1)}%</td>
            <td>${getStatusBadge(tx.status)}</td>
            <td style="color:var(--text-muted);font-size:0.85rem">${relativeTime}</td>
        `;
        tbody.appendChild(row);
    });
}

async function submitTransaction(e) {
    e.preventDefault();
    
    const customer = document.getElementById('customer_name').value;
    const amount = document.getElementById('amount').value;
    const currency = document.getElementById('currency').value;
    const location = document.getElementById('location').value;
    
    const btn = document.getElementById('submitBtn');
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing...';
    btn.disabled = true;
    
    try {
        const response = await fetch('api/add_transaction.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ customer_name: customer, amount, currency, location })
        });
        
        const result = await response.json();
        if (result.success) {
            // Close modal, clear form, refresh data
            closeSimulateModal();
            document.getElementById('simulateForm').reset();
            fetchTransactions();
        } else {
            alert('Simulation failed.');
        }
    } catch (error) {
        console.error('Error submitting:', error);
        alert('An error occurred.');
    } finally {
        btn.innerHTML = 'Process Transaction';
        btn.disabled = false;
    }
}

function updateChart(transactions) {
    // Reverse to show oldest to newest on left-to-right
    const canvas = document.getElementById('fraudChart');
    if (!canvas) return;
    
    const ctx = canvas.getContext('2d');
    
    // Sort transactions by time ascending for the chart
    const sorted = [...transactions].sort((a,b) => new Date(a.time) - new Date(b.time));
    
    const labels = sorted.map(t => new Date(t.time).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}));
    const amounts = sorted.map(t => t.amount);
    
    // Create point colors based on fraud status
    const pointColors = sorted.map(t => {
        if (t.status === 'Fraudulent') return '#ff4444';
        if (t.status === 'Manual Review') return '#ffcc00';
        return '#00ffaa';
    });
    
    const pointRadii = sorted.map(t => {
        if (t.status === 'Fraudulent') return 8;
        return 4;
    });

    if (fraudChartInstance) {
        fraudChartInstance.destroy();
    }
    
    Chart.defaults.color = '#888';
    Chart.defaults.font.family = "'Outfit', sans-serif";
    
    fraudChartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Transaction Amount ($)',
                data: amounts,
                borderColor: 'rgba(0, 187, 255, 0.5)',
                backgroundColor: 'rgba(0, 187, 255, 0.1)',
                borderWidth: 2,
                pointBackgroundColor: pointColors,
                pointBorderColor: '#111',
                pointBorderWidth: 1,
                pointRadius: pointRadii,
                pointHoverRadius: 10,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(0,0,0,0.8)',
                    titleColor: '#fff',
                    bodyColor: '#bbb',
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label) label += ': ';
                            if (context.parsed.y !== null) {
                                label += new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(context.parsed.y);
                            }
                            
                            const tx = sorted[context.dataIndex];
                            let statusArr = [`${label}`, `Status: ${tx.status}`, `AI Risk: ${(tx.ai_score*100).toFixed(1)}%`];
                            return statusArr;
                        }
                    }
                }
            },
            scales: {
                y: {
                    grid: { color: 'rgba(255,255,255,0.05)' },
                    beginAtZero: true
                },
                x: {
                    grid: { display: false }
                }
            }
        }
    });
}

function getRelativeTime(dateString) {
    const date = new Date(dateString);
    
    // SQLite might store in UTC, JS date parsing handles this if 'Z' is appended. 
    // Since we used datetime('now') in SQLite, it returns UTC. Let's append Z
    const isUTC = dateString.indexOf('Z') > -1 || dateString.indexOf('+') > -1;
    const utcDate = isUTC ? date : new Date(dateString + 'Z');
    
    const now = new Date();
    const diffMs = now - utcDate;
    const diffMins = Math.round(diffMs / 60000);
    
    if (diffMins < 1) return 'Just now';
    if (diffMins < 60) return `${diffMins} min ago`;
    const diffHrs = Math.floor(diffMins / 60);
    if (diffHrs < 24) return `${diffHrs} hours ago`;
    return utcDate.toLocaleDateString();
}
