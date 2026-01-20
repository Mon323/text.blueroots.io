<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nexus SMS - Queue Monitor</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f8f9fa;
            margin: 0;
            padding: 20px;
        }
        .header {
            background: white;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h1 {
            margin: 0;
            color: #333;
        }
        .refresh-info {
            color: #666;
            font-size: 14px;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
        }
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .stat-label {
            color: #666;
            font-size: 14px;
        }
        .pending { color: #ffc107; }
        .processing { color: #17a2b8; }
        .sent { color: #007bff; }
        .delivered { color: #28a745; }
        .failed { color: #dc3545; }
        .total { color: #6c757d; }

        .section {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .section h3 {
            margin-top: 0;
            color: #333;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }
        .performance-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
        }
        .performance-item {
            text-align: center;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 4px;
        }
        .worker-details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 15px;
        }
        .worker-detail {
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .worker-label {
            font-weight: bold;
            color: #666;
        }
        .worker-value {
            color: #333;
            font-family: monospace;
        }
        .health-indicator {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            margin-right: 6px;
        }
        .health-excellent { background-color: #28a745; }
        .health-warning { background-color: #ffc107; }
        .health-critical { background-color: #dc3545; }
        .health-unknown { background-color: #6c757d; }
        .activity-list {
            max-height: 300px;
            overflow-y: auto;
        }
        .activity-item {
            padding: 8px 0;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
        }
        .customer-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
        }
        .customer-item {
            padding: 10px;
            background: #f8f9fa;
            border-radius: 4px;
            display: flex;
            justify-content: space-between;
        }
        .logout-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }
        .logout-btn:hover {
            background: #c82333;
        }
        .timestamp {
            color: #999;
            font-size: 12px;
            text-align: center;
            margin-top: 20px;
        }
        .status-indicator {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 8px;
        }
        .status-active { background: #28a745; }
        .status-idle { background: #ffc107; }
        .status-error { background: #dc3545; }

        /* Duplicate Alert Styles */
        .duplicate-alert {
            background: white;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            overflow: hidden;
            display: none;
        }
        .duplicate-alert.show {
            display: block;
        }
        .alert-header {
            padding: 15px 20px;
            font-weight: bold;
            display: flex;
            justify-content: between;
            align-items: center;
        }
        .alert-header.warning {
            background: #fff3cd;
            color: #856404;
            border-left: 4px solid #ffc107;
        }
        .alert-header.critical {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        .alert-body {
            padding: 0 20px 20px;
            max-height: 300px;
            overflow-y: auto;
        }
        .duplicate-item {
            padding: 12px;
            border: 1px solid #e9ecef;
            border-radius: 4px;
            margin-bottom: 10px;
            background: #f8f9fa;
        }
        .duplicate-item.critical {
            border-left: 4px solid #dc3545;
            background: #fff5f5;
        }
        .duplicate-item.warning {
            border-left: 4px solid #ffc107;
            background: #fffbf0;
        }
        .duplicate-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }
        .duplicate-phone {
            font-weight: bold;
            color: #333;
        }
        .duplicate-count {
            background: #dc3545;
            color: white;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: bold;
        }
        .duplicate-count.warning {
            background: #ffc107;
            color: #333;
        }
        .duplicate-message {
            font-style: italic;
            color: #666;
            margin-bottom: 5px;
            font-size: 14px;
        }
        .duplicate-details {
            font-size: 12px;
            color: #999;
            display: flex;
            gap: 15px;
        }
        .alert-summary {
            font-size: 14px;
            margin-left: auto;
        }
        .queue-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .queue-table th,
        .queue-table td {
            padding: 10px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }
        .queue-table th {
            background: #f8f9fa;
            position: sticky;
            top: 0;
        }
        .queue-note {
            margin-top: 10px;
            padding: 8px 10px;
            background: #eef5ff;
            border-radius: 4px;
            font-size: 13px;
            color: #355070;
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .performance-grid {
                grid-template-columns: 1fr;
            }
            .customer-list {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>📊 Nexus SMS Queue Monitor</h1>
        <div style="display: flex; align-items: center; gap: 15px;">
            <div class="refresh-info">
                Auto-refresh: <span id="countdown">30</span>s
            </div>
            <form method="POST" action="{{ route('queue.logout') }}" style="margin: 0;">
                @csrf
                <button type="submit" class="logout-btn">Logout</button>
            </form>
        </div>
    </div>

    <!-- Queue Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-value pending" id="pending-count">-</div>
            <div class="stat-label">Pending</div>
        </div>
        <div class="stat-card">
            <div class="stat-value processing" id="processing-count">-</div>
            <div class="stat-label">Processing</div>
        </div>
        <div class="stat-card">
            <div class="stat-value sent" id="sent-count">-</div>
            <div class="stat-label">Sent</div>
        </div>
        <div class="stat-card">
            <div class="stat-value delivered" id="delivered-count">-</div>
            <div class="stat-label">Delivered</div>
        </div>
        <div class="stat-card">
            <div class="stat-value failed" id="failed-count">-</div>
            <div class="stat-label">Failed</div>
        </div>
        <div class="stat-card">
            <div class="stat-value total" id="total-count">-</div>
            <div class="stat-label">Total</div>
        </div>
    </div>

    <!-- Customer Filter -->
    <div class="section">
        <h3>🔍 Customer Filter</h3>
        <div style="display: flex; align-items: center; gap: 15px;">
            <label for="customer-select" style="font-weight: bold;">View data for:</label>
            <select id="customer-select" style="padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; background: white; min-width: 200px;">
                <option value="">All Customers</option>
                <option disabled>Loading customers...</option>
            </select>
            <div id="current-filter-info" style="color: #666; font-size: 14px;">
                Showing: All Customers
            </div>
        </div>
    </div>

    <!-- Duplicate Message Alerts -->
    <div id="duplicate-alert" class="duplicate-alert">
        <div id="alert-header" class="alert-header">
            <span>🚨 Duplicate Messages Detected</span>
            <div id="alert-summary" class="alert-summary"></div>
        </div>
        <div id="alert-body" class="alert-body">
            <div id="duplicate-list"></div>
        </div>
    </div>

    <!-- Performance Metrics -->
    <div class="section">
        <h3>⚡ Performance Metrics</h3>
        <div class="performance-grid">
            <div class="performance-item">
                <div><strong id="messages-hour">-</strong></div>
                <div>Last Hour</div>
            </div>
            <div class="performance-item">
                <div><strong id="messages-today">-</strong></div>
                <div>Today</div>
            </div>
            <div class="performance-item">
                <div><strong id="success-rate">-</strong>%</div>
                <div>Success Rate</div>
            </div>
            <div class="performance-item">
                <div>
                    <span class="status-indicator" id="worker-indicator"></span>
                    <strong id="worker-status">-</strong>
                </div>
                <div>Queue Worker</div>
            </div>
        </div>
    </div>

    <!-- Queue Worker Details -->
    <div class="section">
        <h3>🔧 Queue Worker Status</h3>
        <div class="worker-details-grid">
            <div class="worker-detail">
                <div class="worker-label">Process ID</div>
                <div class="worker-value" id="worker-pid">-</div>
            </div>
            <div class="worker-detail">
                <div class="worker-label">Uptime</div>
                <div class="worker-value" id="worker-uptime">-</div>
            </div>
            <div class="worker-detail">
                <div class="worker-label">Started At</div>
                <div class="worker-value" id="worker-started">-</div>
            </div>
            <div class="worker-detail">
                <div class="worker-label">Last Restart</div>
                <div class="worker-value" id="worker-restart">-</div>
            </div>
            <div class="worker-detail">
                <div class="worker-label">Restarts (24h)</div>
                <div class="worker-value" id="worker-restart-count">-</div>
            </div>
            <div class="worker-detail">
                <div class="worker-label">Health</div>
                <div class="worker-value">
                    <span class="health-indicator" id="worker-health-indicator"></span>
                    <span id="worker-health">-</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Per-Customer Queues (Fair Queue Mode) -->
    <div class="section" id="per-customer-queues-section" style="display: none;">
        <h3>Per-Customer Queues</h3>
        <div style="overflow: auto;">
            <table class="queue-table">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Queue</th>
                        <th>Pending</th>
                        <th>Ready</th>
                        <th>Delayed</th>
                        <th>Reserved</th>
                        <th>Last Activity</th>
                    </tr>
                </thead>
                <tbody id="per-customer-queue-list">
                    <tr>
                        <td colspan="7" style="text-align: center; color: #999;">Loading...</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="queue-note">Fair queue mode is active. Each customer has its own queue and is processed round-robin.</div>
    </div>

    <!-- Recent Activity -->
    <div class="section">
        <h3>🔍 Recent Activity</h3>
        <div class="activity-list" id="activity-list">
            <div style="text-align: center; color: #999;">Loading...</div>
        </div>
    </div>

    <!-- Top Customers Today -->
    <div class="section">
        <h3>🏢 Top Customers Today</h3>
        <div class="customer-list" id="customer-list">
            <div style="text-align: center; color: #999;">Loading...</div>
        </div>
    </div>

    <div class="timestamp" id="last-updated">
        Last updated: -
    </div>

    <script>
        let countdown = 30;
        let countdownTimer;
        let currentCustomerId = null;
        let customers = [];

        function updateDashboard() {
            const apiUrl = currentCustomerId ?
                '{{ route("queue.api.customer-stats") }}?customer_id=' + currentCustomerId :
                '{{ route("queue.api.stats") }}';

            fetch(apiUrl)
                .then(response => response.json())
                .then(data => {
                    // Update queue counts
                    document.getElementById('pending-count').textContent = data.queue_counts.pending;
                    document.getElementById('processing-count').textContent = data.queue_counts.processing;
                    document.getElementById('sent-count').textContent = data.queue_counts.sent;
                    document.getElementById('delivered-count').textContent = data.queue_counts.delivered;
                    document.getElementById('failed-count').textContent = data.queue_counts.failed;
                    document.getElementById('total-count').textContent = data.queue_counts.total;

                    // Update performance metrics
                    document.getElementById('messages-hour').textContent = data.performance.messages_last_hour;
                    document.getElementById('messages-today').textContent = data.performance.messages_today;
                    document.getElementById('success-rate').textContent = data.performance.success_rate;

                    // Handle enhanced queue worker status
                    const workerStatus = data.performance.queue_worker_status;
                    if (typeof workerStatus === 'object') {
                        // New enhanced format
                        document.getElementById('worker-status').textContent = workerStatus.status;

                        // Update worker details
                        document.getElementById('worker-pid').textContent = workerStatus.process_id;
                        document.getElementById('worker-uptime').textContent = workerStatus.uptime;
                        document.getElementById('worker-started').textContent = workerStatus.started_at;
                        document.getElementById('worker-restart').textContent = workerStatus.last_restart;
                        document.getElementById('worker-restart-count').textContent = workerStatus.restart_count_24h;
                        document.getElementById('worker-health').textContent = workerStatus.health;

                        // Update health indicator
                        const healthIndicator = document.getElementById('worker-health-indicator');
                        healthIndicator.className = 'health-indicator health-' + workerStatus.health;

                        // Update worker status indicator
                        const indicator = document.getElementById('worker-indicator');
                        indicator.className = 'status-indicator status-' +
                            (workerStatus.status === 'Active' ? 'active' : 'idle');
                    } else {
                        // Legacy format fallback
                        document.getElementById('worker-status').textContent = workerStatus;
                        const indicator = document.getElementById('worker-indicator');
                        indicator.className = 'status-indicator status-' +
                            (workerStatus === 'Active' ? 'active' : 'idle');
                    }

                    // Update recent activity
                    const activityList = document.getElementById('activity-list');
                    if (data.recent_activity.length > 0) {
                        activityList.innerHTML = data.recent_activity.map(item =>
                            `<div class="activity-item">
                                <span>Message to ${item.to} - ${item.status}</span>
                                <span>${item.time}</span>
                            </div>`
                        ).join('');
                    } else {
                        activityList.innerHTML = '<div style="text-align: center; color: #999;">No recent activity</div>';
                    }

                    // Update customer stats
                    const customerList = document.getElementById('customer-list');
                    if (data.customer_stats.length > 0) {
                        customerList.innerHTML = data.customer_stats.map(customer =>
                            `<div class="customer-item">
                                <span>${customer.name}</span>
                                <strong>${customer.count} messages</strong>
                            </div>`
                        ).join('');
                    } else {
                        customerList.innerHTML = '<div style="text-align: center; color: #999;">No messages today</div>';
                    }

                    // Update duplicate alerts
                    updateDuplicateAlerts(data.duplicate_alerts);

                    // Update timestamp
                    document.getElementById('last-updated').textContent = 'Last updated: ' + data.timestamp;

                    // Reset countdown
                    countdown = 30;

                    // Update per-customer queues (fair queue mode)
                    updatePerCustomerQueues();
                })
                .catch(error => {
                    console.error('Error updating dashboard:', error);
                    document.getElementById('last-updated').textContent = 'Last updated: Error - ' + new Date().toLocaleTimeString();
                });
        }

        function startCountdown() {
            countdownTimer = setInterval(() => {
                countdown--;
                document.getElementById('countdown').textContent = countdown;

                if (countdown <= 0) {
                    updateDashboard();
                }
            }, 1000);
        }

        function updateDuplicateAlerts(duplicateData) {
            const alertContainer = document.getElementById('duplicate-alert');
            const alertHeader = document.getElementById('alert-header');
            const alertSummary = document.getElementById('alert-summary');
            const duplicateList = document.getElementById('duplicate-list');

            if (!duplicateData.has_duplicates) {
                alertContainer.classList.remove('show');
                return;
            }

            // Show alert container
            alertContainer.classList.add('show');

            // Update alert level styling
            alertHeader.className = 'alert-header ' + duplicateData.alert_level;

            // Update summary
            const summaryText = duplicateData.alert_level === 'critical'
                ? `${duplicateData.critical_count} Critical, ${duplicateData.warning_count} Warning (${duplicateData.total_duplicate_messages} extra messages)`
                : `${duplicateData.warning_count} Warning duplicates (${duplicateData.total_duplicate_messages} extra messages)`;
            alertSummary.textContent = summaryText;

            // Update duplicate list
            if (duplicateData.duplicates.length > 0) {
                duplicateList.innerHTML = duplicateData.duplicates.map(dup => `
                    <div class="duplicate-item ${dup.alert_type}">
                        <div class="duplicate-meta">
                            <span class="duplicate-phone">${dup.phone_number}</span>
                            <span class="duplicate-count ${dup.alert_type}">${dup.duplicate_count}x</span>
                        </div>
                        <div class="duplicate-message">"${dup.message_preview}"</div>
                        <div class="duplicate-details">
                            <span>First: ${dup.first_sent}</span>
                            <span>Last: ${dup.last_sent}</span>
                            <span>Gap: ${dup.time_difference_minutes}min</span>
                            ${dup.customer_count > 1 ? `<span>${dup.customer_count} customers</span>` : ''}
                            ${dup.can_cancel_pending ? '<span style="color: #ffc107;">⚠️ Has pending</span>' : ''}
                        </div>
                    </div>
                `).join('');
            } else {
                duplicateList.innerHTML = '<div style="text-align: center; color: #999;">No duplicates found</div>';
            }
        }

        function loadCustomers() {
            fetch('{{ route("queue.api.customers") }}')
                .then(response => response.json())
                .then(data => {
                    customers = data;
                    const select = document.getElementById('customer-select');

                    // Clear existing options except "All Customers"
                    select.innerHTML = '<option value="">All Customers</option>';

                    // Add customer options
                    customers.forEach(customer => {
                        const option = document.createElement('option');
                        option.value = customer.id;
                        option.textContent = `${customer.name} (${customer.message_count} messages)`;
                        select.appendChild(option);
                    });

                    // Add change event listener
                    select.addEventListener('change', function() {
                        currentCustomerId = this.value || null;
                        updateFilterInfo();
                        updateDashboard();
                    });
                })
                .catch(error => {
                    console.error('Error loading customers:', error);
                    document.getElementById('customer-select').innerHTML =
                        '<option value="">All Customers</option><option disabled>Error loading customers</option>';
                });
        }

        function updateFilterInfo() {
            const info = document.getElementById('current-filter-info');
            if (currentCustomerId) {
                const customer = customers.find(c => c.id == currentCustomerId);
                info.textContent = `Showing: ${customer ? customer.name : 'Selected Customer'}`;
            } else {
                info.textContent = 'Showing: All Customers';
            }
        }

        function updatePerCustomerQueues() {
            fetch('{{ route("queue.api.per-customer-queues") }}')
                .then(response => response.json())
                .then(data => {
                    const section = document.getElementById('per-customer-queues-section');
                    const tbody = document.getElementById('per-customer-queue-list');

                    if (!data || data.mode !== 'fair_queue') {
                        section.style.display = 'none';
                        return;
                    }

                    section.style.display = 'block';

                    const queues = data.queues || {};
                    const keys = Object.keys(queues);

                    if (keys.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="7" style="text-align: center; color: #999;">No active customer queues</td></tr>';
                        return;
                    }

                    let rows = '';
                    for (let i = 0; i < keys.length; i++) {
                        const stat = queues[keys[i]];
                        const name = stat.customer_name || ('Customer #' + stat.customer_id);
                        const email = stat.customer_email ? `<br><small style="color:#666;">${stat.customer_email}</small>` : '';
                        rows += `
                            <tr>
                                <td><strong>${name}</strong>${email}</td>
                                <td style="font-family: monospace;">${stat.queue_name}</td>
                                <td style="text-align: center;"><strong>${stat.pending_jobs}</strong></td>
                                <td style="text-align: center;">${stat.ready_jobs}</td>
                                <td style="text-align: center;">${stat.delayed_jobs}</td>
                                <td style="text-align: center;">${stat.reserved_jobs}</td>
                                <td style="text-align: center; font-size: 12px; color: #666;">${stat.last_activity || 'N/A'}</td>
                            </tr>
                        `;
                    }

                    tbody.innerHTML = rows;
                })
                .catch(error => {
                    console.error('Error loading per-customer queues:', error);
                });
        }

        // Initial load
        updateDashboard();
        loadCustomers();
        startCountdown();

        // Update every 30 seconds
        setInterval(updateDashboard, 30000);
    </script>
</body>
</html>
