@extends('admin.layout.app')

@section('title')
    {{ $page_title }}
@endsection

@push('css')
<style>
    .health-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 15px;
        padding: 20px;
        box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        transition: all 0.3s ease;
    }
    .health-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 35px rgba(0,0,0,0.2);
    }
    .metric-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        border: 1px solid #e3e6f0;
        transition: all 0.3s ease;
    }
    .metric-card:hover {
        border-color: #5a5c69;
        box-shadow: 0 6px 20px rgba(0,0,0,0.15);
    }
    .status-healthy { color: #28a745; }
    .status-warning { color: #ffc107; }
    .status-critical { color: #dc3545; }
    .alert-card {
        border-left: 4px solid #dc3545;
        background: #f8f9fa;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 10px;
    }
    .alert-card.warning {
        border-left-color: #ffc107;
    }
    .health-score {
        font-size: 3rem;
        font-weight: bold;
        text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
    }
    .metric-value {
        font-size: 2rem;
        font-weight: 600;
        margin-bottom: 5px;
    }
    .trend-chart {
        height: 300px;
    }
    .refresh-indicator {
        color: #28a745;
        font-size: 0.8rem;
        display: none;
    }
    .refresh-indicator.active {
        display: inline-block;
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-heartbeat"></i> System Health Dashboard
        </h1>
        <div>
            <span class="refresh-indicator" id="refreshIndicator">
                <i class="fas fa-sync-alt fa-spin"></i> Refreshing...
            </span>
            <button class="btn btn-primary btn-sm" id="refreshBtn">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
            <a href="{{ route('admin.system.health.report') }}" class="btn btn-success btn-sm">
                <i class="fas fa-chart-line"></i> Generate Report
            </a>
        </div>
    </div>

    <!-- System Status Overview -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="health-card text-center">
                <div class="health-score" id="healthScore">{{ $current_metrics['health_score'] ?? 0 }}</div>
                <h5>Overall Health Score</h5>
                <small class="opacity-75">Last updated: <span id="lastUpdated">{{ now()->format('H:i:s') }}</span></small>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value status-{{ $system_status['overall'] }}" id="systemStatus">
                    {{ ucfirst($system_status['overall']) }}
                </div>
                <h6 class="text-muted">System Status</h6>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value" id="activeAlerts">{{ $system_status['active_alerts'] }}</div>
                <h6 class="text-muted">Active Alerts</h6>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="metric-card text-center">
                <div class="metric-value status-critical" id="criticalAlerts">{{ $system_status['critical_alerts'] }}</div>
                <h6 class="text-muted">Critical Alerts</h6>
            </div>
        </div>
    </div>

    <!-- Real-time Metrics -->
    <div class="row">
        <!-- System Resources -->
        <div class="col-xl-8 col-lg-7">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">System Resources</h6>
                    <div class="dropdown no-arrow">
                        <select class="form-control form-control-sm" id="timeRangeSelect" style="width: 120px;">
                            <option value="1h">Last Hour</option>
                            <option value="6h">Last 6 Hours</option>
                            <option value="24h" selected>Last 24 Hours</option>
                            <option value="7d">Last 7 Days</option>
                        </select>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-area">
                        <canvas id="resourceChart" class="trend-chart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Current Metrics -->
        <div class="col-xl-4 col-lg-5">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Current Metrics</h6>
                </div>
                <div class="card-body" id="currentMetricsPanel">
                    <!-- Metrics will be populated by JavaScript -->
                    <div class="d-flex justify-content-center">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Alerts & API Status -->
    <div class="row">
        <!-- Active Alerts -->
        <div class="col-xl-6 col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">Active Alerts</h6>
                    <a href="{{ route('admin.system.alerts.configure') }}" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-cog"></i> Configure
                    </a>
                </div>
                <div class="card-body" id="activeAlertsPanel">
                    @if(count($active_alerts) === 0)
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-check-circle fa-3x mb-3 text-success"></i>
                            <p>No active alerts - all systems healthy!</p>
                        </div>
                    @else
                        @foreach($active_alerts as $alert)
                            <div class="alert-card {{ $alert['severity'] === 'critical' ? 'critical' : 'warning' }}">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1">{{ $alert['name'] }}</h6>
                                        <small class="text-muted">
                                            {{ $alert['metric_type'] }}
                                            @if($alert['component'])
                                                ({{ $alert['component'] }})
                                            @endif
                                            : {{ $alert['trigger_value'] }}
                                        </small>
                                        <p class="mb-1">{{ $alert['description'] }}</p>
                                        <small class="text-muted">
                                            Triggered: {{ \Carbon\Carbon::parse($alert['triggered_at'])->diffForHumans() }}
                                        </small>
                                    </div>
                                    <button class="btn btn-sm btn-outline-success acknowledge-btn" 
                                            data-alert-id="{{ $alert['id'] }}">
                                        <i class="fas fa-check"></i> Acknowledge
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>

        <!-- API Status -->
        <div class="col-xl-6 col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">External APIs Status</h6>
                </div>
                <div class="card-body" id="apiStatusPanel">
                    <div class="d-flex justify-content-center">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Performance Summary -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">24-Hour Performance Summary</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-3">
                            <h4 class="text-success">{{ $alert_stats['total'] }}</h4>
                            <p class="text-muted">Total Alerts</p>
                        </div>
                        <div class="col-md-3">
                            <h4 class="text-danger">{{ $alert_stats['critical'] }}</h4>
                            <p class="text-muted">Critical Alerts</p>
                        </div>
                        <div class="col-md-3">
                            <h4 class="text-warning">{{ $alert_stats['warning'] }}</h4>
                            <p class="text-muted">Warning Alerts</p>
                        </div>
                        <div class="col-md-3">
                            <h4 class="text-info">{{ $alert_stats['avg_response_time'] ? round($alert_stats['avg_response_time']) : 0 }}m</h4>
                            <p class="text-muted">Avg Response Time</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Alert Acknowledgment Modal -->
<div class="modal fade" id="acknowledgeModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Acknowledge Alert</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="acknowledgeForm">
                    <div class="form-group">
                        <label for="acknowledgeNotes">Notes (optional)</label>
                        <textarea class="form-control" id="acknowledgeNotes" rows="3" 
                                  placeholder="Add any notes about this alert resolution..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" id="confirmAcknowledge">
                    <i class="fas fa-check"></i> Acknowledge Alert
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
class SystemHealthDashboard {
    constructor() {
        this.refreshInterval = {{ $refresh_interval }} * 1000; // Convert to milliseconds
        this.charts = {};
        this.alertId = null;
        
        this.initializeCharts();
        this.bindEvents();
        this.startAutoRefresh();
        this.loadInitialData();
    }

    initializeCharts() {
        // System Resources Chart
        const ctx = document.getElementById('resourceChart').getContext('2d');
        this.charts.resources = new Chart(ctx, {
            type: 'line',
            data: {
                datasets: [
                    {
                        label: 'CPU Usage (%)',
                        borderColor: '#e74a3b',
                        backgroundColor: 'rgba(231, 74, 59, 0.1)',
                        data: [],
                        tension: 0.4
                    },
                    {
                        label: 'Memory Usage (%)',
                        borderColor: '#f6c23e',
                        backgroundColor: 'rgba(246, 194, 62, 0.1)',
                        data: [],
                        tension: 0.4
                    },
                    {
                        label: 'Disk Usage (%)',
                        borderColor: '#1cc88a',
                        backgroundColor: 'rgba(28, 200, 138, 0.1)',
                        data: [],
                        tension: 0.4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        type: 'time',
                        time: {
                            displayFormats: {
                                hour: 'HH:mm',
                                day: 'MMM DD'
                            }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: {
                            callback: function(value) {
                                return value + '%';
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top'
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false
                    }
                },
                interaction: {
                    mode: 'nearest',
                    axis: 'x',
                    intersect: false
                }
            }
        });
    }

    bindEvents() {
        // Refresh button
        document.getElementById('refreshBtn').addEventListener('click', () => {
            this.refreshData();
        });

        // Time range selector
        document.getElementById('timeRangeSelect').addEventListener('change', (e) => {
            this.loadTrendData(e.target.value);
        });

        // Alert acknowledgment
        document.querySelectorAll('.acknowledge-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                this.alertId = e.target.dataset.alertId;
                $('#acknowledgeModal').modal('show');
            });
        });

        // Confirm acknowledgment
        document.getElementById('confirmAcknowledge').addEventListener('click', () => {
            this.acknowledgeAlert();
        });
    }

    startAutoRefresh() {
        setInterval(() => {
            this.refreshData();
        }, this.refreshInterval);
    }

    loadInitialData() {
        this.refreshData();
        this.loadTrendData('24h');
        this.loadApiStatus();
    }

    async refreshData() {
        try {
            document.getElementById('refreshIndicator').classList.add('active');
            
            const response = await fetch('/admin/system/health/metrics');
            const data = await response.json();

            if (data.success) {
                this.updateMetrics(data.data);
                this.updateLastUpdated();
            }
        } catch (error) {
            console.error('Failed to refresh data:', error);
            this.showNotification('Failed to refresh dashboard data', 'error');
        } finally {
            document.getElementById('refreshIndicator').classList.remove('active');
        }
    }

    async loadTrendData(timeRange) {
        try {
            const response = await fetch(`/admin/system/health/metrics?range=${timeRange}`);
            const data = await response.json();

            if (data.success && data.data.trends) {
                this.updateCharts(data.data.trends);
            }
        } catch (error) {
            console.error('Failed to load trend data:', error);
        }
    }

    async loadApiStatus() {
        try {
            const response = await fetch('/admin/system/health/api-status');
            const data = await response.json();

            if (data.success) {
                this.updateApiStatus(data.data);
            }
        } catch (error) {
            console.error('Failed to load API status:', error);
            document.getElementById('apiStatusPanel').innerHTML = 
                '<div class="text-center text-danger">Failed to load API status</div>';
        }
    }

    updateMetrics(data) {
        // Update health score
        document.getElementById('healthScore').textContent = Math.round(data.current.health_score || 0);
        
        // Update current metrics panel
        const panel = document.getElementById('currentMetricsPanel');
        panel.innerHTML = this.buildCurrentMetricsHTML(data.current);

        // Update system status if available
        if (data.system_health) {
            const healthScore = Math.round(data.system_health.overall_health_score || 0);
            document.getElementById('healthScore').textContent = healthScore;
        }
    }

    buildCurrentMetricsHTML(metrics) {
        let html = '';
        
        if (metrics.resources) {
            html += `
                <div class="metric-item mb-3">
                    <h6 class="text-muted mb-2">System Resources</h6>
                    <div class="row">
                        <div class="col-4 text-center">
                            <div class="metric-value small">${Math.round(metrics.resources.cpu_usage?.percentage || 0)}%</div>
                            <small class="text-muted">CPU</small>
                        </div>
                        <div class="col-4 text-center">
                            <div class="metric-value small">${Math.round(metrics.resources.memory_usage?.percentage || 0)}%</div>
                            <small class="text-muted">Memory</small>
                        </div>
                        <div class="col-4 text-center">
                            <div class="metric-value small">${Math.round(metrics.resources.disk_usage?.percentage || 0)}%</div>
                            <small class="text-muted">Disk</small>
                        </div>
                    </div>
                </div>
            `;
        }

        if (metrics.database) {
            html += `
                <div class="metric-item mb-3">
                    <h6 class="text-muted mb-2">Database</h6>
                    <div class="row">
                        <div class="col-6 text-center">
                            <div class="metric-value small">${Math.round(metrics.database.query_response_time || 0)}ms</div>
                            <small class="text-muted">Query Time</small>
                        </div>
                        <div class="col-6 text-center">
                            <div class="metric-value small">${Math.round(metrics.database.connection_usage || 0)}%</div>
                            <small class="text-muted">Connections</small>
                        </div>
                    </div>
                </div>
            `;
        }

        if (metrics.queue) {
            html += `
                <div class="metric-item mb-3">
                    <h6 class="text-muted mb-2">Message Queue</h6>
                    <div class="row">
                        <div class="col-6 text-center">
                            <div class="metric-value small">${metrics.queue.pending_messages || 0}</div>
                            <small class="text-muted">Pending</small>
                        </div>
                        <div class="col-6 text-center">
                            <div class="metric-value small">${metrics.queue.failed_jobs_count || 0}</div>
                            <small class="text-muted">Failed</small>
                        </div>
                    </div>
                </div>
            `;
        }

        return html || '<div class="text-center text-muted">No metrics available</div>';
    }

    updateCharts(trendData) {
        if (!trendData) return;

        // Update resource chart
        if (trendData.cpu || trendData.memory || trendData.disk) {
            const chart = this.charts.resources;
            
            chart.data.datasets[0].data = (trendData.cpu || []).map(point => ({
                x: point.timestamp,
                y: point.value
            }));
            
            chart.data.datasets[1].data = (trendData.memory || []).map(point => ({
                x: point.timestamp,
                y: point.value
            }));
            
            chart.data.datasets[2].data = (trendData.disk || []).map(point => ({
                x: point.timestamp,
                y: point.value
            }));
            
            chart.update('none');
        }
    }

    updateApiStatus(apiData) {
        const panel = document.getElementById('apiStatusPanel');
        
        let html = '';
        
        if (apiData.infobip) {
            const status = this.getStatusColor(apiData.infobip.status || 'unknown');
            html += `
                <div class="d-flex justify-content-between align-items-center mb-3 p-2 border-left border-${status}">
                    <div>
                        <h6 class="mb-0">Infobip API</h6>
                        <small class="text-muted">Response: ${Math.round(apiData.infobip.avg_response_time || 0)}ms</small>
                    </div>
                    <span class="badge badge-${status}">${apiData.infobip.status || 'Unknown'}</span>
                </div>
            `;
        }

        if (apiData.database) {
            const status = this.getStatusColor(apiData.database.status || 'healthy');
            html += `
                <div class="d-flex justify-content-between align-items-center mb-3 p-2 border-left border-${status}">
                    <div>
                        <h6 class="mb-0">Database</h6>
                        <small class="text-muted">Queries: ${Math.round(apiData.database.query_response_time || 0)}ms avg</small>
                    </div>
                    <span class="badge badge-${status}">Healthy</span>
                </div>
            `;
        }

        if (apiData.webhooks) {
            const status = this.getStatusColor('healthy');
            html += `
                <div class="d-flex justify-content-between align-items-center mb-3 p-2 border-left border-${status}">
                    <div>
                        <h6 class="mb-0">Webhooks</h6>
                        <small class="text-muted">Response: ${Math.round(apiData.webhooks.avg_response_time || 0)}ms</small>
                    </div>
                    <span class="badge badge-${status}">Healthy</span>
                </div>
            `;
        }

        panel.innerHTML = html || '<div class="text-center text-muted">No API status available</div>';
    }

    getStatusColor(status) {
        switch (status.toLowerCase()) {
            case 'healthy':
            case 'active':
                return 'success';
            case 'warning':
                return 'warning';
            case 'critical':
            case 'failed':
                return 'danger';
            default:
                return 'secondary';
        }
    }

    async acknowledgeAlert() {
        if (!this.alertId) return;

        try {
            const notes = document.getElementById('acknowledgeNotes').value;
            
            const response = await fetch(`/admin/system/alerts/${this.alertId}/acknowledge`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ notes })
            });

            const data = await response.json();

            if (data.success) {
                $('#acknowledgeModal').modal('hide');
                this.showNotification(data.message, 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                this.showNotification(data.error, 'error');
            }
        } catch (error) {
            console.error('Failed to acknowledge alert:', error);
            this.showNotification('Failed to acknowledge alert', 'error');
        }
    }

    updateLastUpdated() {
        document.getElementById('lastUpdated').textContent = new Date().toLocaleTimeString();
    }

    showNotification(message, type = 'info') {
        // Simple notification system - can be enhanced with toast library
        const alertClass = type === 'error' ? 'alert-danger' : 
                          type === 'success' ? 'alert-success' : 'alert-info';
        
        const notification = document.createElement('div');
        notification.className = `alert ${alertClass} alert-dismissible fade show position-fixed`;
        notification.style.top = '20px';
        notification.style.right = '20px';
        notification.style.zIndex = '9999';
        notification.innerHTML = `
            ${message}
            <button type="button" class="close" data-dismiss="alert">
                <span aria-hidden="true">&times;</span>
            </button>
        `;
        
        document.body.appendChild(notification);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 5000);
    }
}

// Initialize dashboard when page loads
document.addEventListener('DOMContentLoaded', function() {
    new SystemHealthDashboard();
});
</script>
@endpush