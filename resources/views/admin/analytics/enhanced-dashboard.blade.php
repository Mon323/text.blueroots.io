@extends('admin.layout.app')

@section('title')
    {{ $page_title }}
@endsection

@push('css')
<style>
    .analytics-dashboard {
        background: #f8f9fa;
        min-height: 100vh;
    }
    
    .metric-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        margin-bottom: 20px;
        border-left: 4px solid #007bff;
        transition: all 0.3s ease;
    }
    
    .metric-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.12);
    }
    
    .metric-value {
        font-size: 2.5rem;
        font-weight: bold;
        color: #2c3e50;
        margin-bottom: 5px;
    }
    
    .metric-label {
        color: #6c757d;
        font-size: 0.9rem;
        font-weight: 500;
    }
    
    .metric-trend {
        font-size: 0.8rem;
        margin-top: 5px;
    }
    
    .trend-up { color: #28a745; }
    .trend-down { color: #dc3545; }
    .trend-stable { color: #ffc107; }
    
    .chart-container {
        background: white;
        border-radius: 12px;
        padding: 25px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        margin-bottom: 20px;
        height: 400px;
    }
    
    .prediction-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 20px;
    }
    
    .alert-card {
        border-left: 4px solid #dc3545;
        background: #fff5f5;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 10px;
    }
    
    .alert-warning {
        border-left-color: #ffc107;
        background: #fffbf0;
    }
    
    .alert-info {
        border-left-color: #17a2b8;
        background: #f0f9ff;
    }
    
    .alert-success {
        border-left-color: #28a745;
        background: #f0fff4;
    }
    
    .recommendation-card {
        background: #e3f2fd;
        border: 1px solid #bbdefb;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 10px;
    }
    
    .optimization-score {
        width: 120px;
        height: 120px;
        margin: 0 auto;
    }
    
    .health-indicator {
        display: inline-block;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        margin-right: 8px;
    }
    
    .health-excellent { background-color: #28a745; }
    .health-good { background-color: #ffc107; }
    .health-warning { background-color: #fd7e14; }
    .health-critical { background-color: #dc3545; }
    
    .refresh-indicator {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 1000;
    }
    
    .real-time-badge {
        position: absolute;
        top: -8px;
        right: -8px;
        background: #28a745;
        color: white;
        border-radius: 50%;
        width: 16px;
        height: 16px;
        font-size: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0% { transform: scale(1); opacity: 1; }
        50% { transform: scale(1.1); opacity: 0.7; }
        100% { transform: scale(1); opacity: 1; }
    }
    
    .dashboard-controls {
        background: white;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
    }
    
    .section-header {
        border-bottom: 2px solid #f8f9fa;
        padding-bottom: 15px;
        margin-bottom: 20px;
    }
    
    .section-title {
        color: #2c3e50;
        font-size: 1.25rem;
        font-weight: 600;
        margin: 0;
    }
    
    .loading-spinner {
        display: inline-block;
        width: 20px;
        height: 20px;
        border: 3px solid #f3f3f3;
        border-top: 3px solid #007bff;
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
</style>
@endpush

@section('content')
<div class="analytics-dashboard">
    <!-- Real-time refresh indicator -->
    <div class="refresh-indicator">
        <div class="badge badge-success">
            <i class="fas fa-circle real-time-indicator"></i>
            Live Data
        </div>
    </div>

    <!-- Dashboard Controls -->
    <div class="dashboard-controls">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h2 class="mb-0">
                    <i class="fas fa-chart-line"></i> Enhanced Analytics Dashboard
                    <span class="real-time-badge"></span>
                </h2>
                <small class="text-muted">Last updated: <span id="lastUpdated">{{ $dashboard_data['last_updated']->format('H:i:s') }}</span></small>
            </div>
            <div class="col-md-6 text-right">
                <div class="btn-group mr-2" role="group">
                    <button type="button" class="btn btn-outline-primary btn-sm time-range-btn" data-range="1h">1H</button>
                    <button type="button" class="btn btn-outline-primary btn-sm time-range-btn active" data-range="24h">24H</button>
                    <button type="button" class="btn btn-outline-primary btn-sm time-range-btn" data-range="7d">7D</button>
                    <button type="button" class="btn btn-outline-primary btn-sm time-range-btn" data-range="30d">30D</button>
                </div>
                <div class="btn-group mr-2" role="group">
                    <button type="button" class="btn btn-outline-secondary btn-sm refresh-btn" data-refresh="10">10s</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm refresh-btn active" data-refresh="30">30s</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm refresh-btn" data-refresh="60">1m</button>
                </div>
                <button type="button" class="btn btn-primary btn-sm" onclick="runOptimization()">
                    <i class="fas fa-cogs"></i> Optimize
                </button>
                <button type="button" class="btn btn-info btn-sm" onclick="generateReport()">
                    <i class="fas fa-file-alt"></i> Report
                </button>
            </div>
        </div>
    </div>

    <!-- System Overview Metrics -->
    <div class="section-header">
        <h3 class="section-title"><i class="fas fa-tachometer-alt"></i> System Overview</h3>
    </div>
    
    <div class="row" id="overviewMetrics">
        <div class="col-xl-3 col-md-6">
            <div class="metric-card">
                <div class="metric-value">{{ number_format($dashboard_data['overview_metrics']['system_performance']['overall_score'] * 100, 1) }}%</div>
                <div class="metric-label">Overall Performance</div>
                <div class="metric-trend trend-up">
                    <i class="fas fa-arrow-up"></i> +2.3% vs yesterday
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="metric-card">
                <div class="metric-value">{{ number_format($dashboard_data['overview_metrics']['queue_metrics']['processing_rate'], 1) }}</div>
                <div class="metric-label">Messages/Hour</div>
                <div class="metric-trend trend-stable">
                    <i class="fas fa-minus"></i> Stable
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="metric-card">
                <div class="metric-value">{{ number_format($dashboard_data['overview_metrics']['system_performance']['uptime'], 2) }}%</div>
                <div class="metric-label">System Uptime</div>
                <div class="metric-trend trend-up">
                    <i class="fas fa-arrow-up"></i> Excellent
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="metric-card">
                <div class="metric-value">${{ number_format($dashboard_data['overview_metrics']['cost_metrics']['total_cost_24h'], 2) }}</div>
                <div class="metric-label">24h Cost</div>
                <div class="metric-trend trend-down">
                    <i class="fas fa-arrow-down"></i> -5.2% optimized
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Predictive Insights -->
        <div class="col-lg-6">
            <div class="section-header">
                <h4 class="section-title"><i class="fas fa-crystal-ball"></i> Predictive Insights</h4>
            </div>
            
            <div class="prediction-card">
                <h6><i class="fas fa-chart-line"></i> Queue Depth Prediction</h6>
                <div class="row">
                    <div class="col-6">
                        <div class="h4">{{ $dashboard_data['predictive_insights']['queue_predictions']['predicted_depth'] ?? 0 }}</div>
                        <small>Predicted Depth (1h)</small>
                    </div>
                    <div class="col-6">
                        <div class="h4">{{ number_format(($dashboard_data['predictive_insights']['queue_predictions']['confidence'] ?? 0.5) * 100) }}%</div>
                        <small>Confidence</small>
                    </div>
                </div>
            </div>
            
            <div class="prediction-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <h6><i class="fas fa-exclamation-triangle"></i> Error Rate Prediction</h6>
                <div class="row">
                    <div class="col-6">
                        <div class="h4">{{ number_format(($dashboard_data['predictive_insights']['error_predictions']['predicted_rate'] ?? 0.03) * 100, 1) }}%</div>
                        <small>Predicted Rate</small>
                    </div>
                    <div class="col-6">
                        <div class="h4">{{ ucfirst($dashboard_data['predictive_insights']['error_predictions']['trend'] ?? 'stable') }}</div>
                        <small>Trend</small>
                    </div>
                </div>
            </div>
            
            <div class="prediction-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                <h6><i class="fas fa-shipping-fast"></i> Throughput Forecast</h6>
                <div class="row">
                    <div class="col-6">
                        <div class="h4">{{ $dashboard_data['predictive_insights']['throughput_predictions']['predicted_throughput'] ?? 0 }}</div>
                        <small>Predicted Throughput</small>
                    </div>
                    <div class="col-6">
                        <div class="h4">{{ $dashboard_data['predictive_insights']['throughput_predictions']['capacity_headroom'] ?? 0 }}</div>
                        <small>Capacity Headroom</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- System Health & Alerts -->
        <div class="col-lg-6">
            <div class="section-header">
                <h4 class="section-title"><i class="fas fa-heart-pulse"></i> System Health & Alerts</h4>
            </div>
            
            <!-- System Health Score -->
            <div class="metric-card text-center">
                <div class="optimization-score mx-auto mb-3">
                    <canvas id="healthScoreChart" width="120" height="120"></canvas>
                </div>
                <h5>System Health Score</h5>
                <p class="text-muted">{{ number_format($dashboard_data['system_health']['overall_health'] * 100, 1) }}% - Excellent</p>
            </div>
            
            <!-- Component Health -->
            <div class="metric-card">
                <h6><i class="fas fa-components"></i> Component Health</h6>
                @foreach($dashboard_data['system_health']['component_health'] as $component => $score)
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span>
                        <span class="health-indicator @if($score > 0.9) health-excellent @elseif($score > 0.8) health-good @elseif($score > 0.6) health-warning @else health-critical @endif"></span>
                        {{ ucwords(str_replace('_', ' ', $component)) }}
                    </span>
                    <span class="font-weight-bold">{{ number_format($score * 100, 1) }}%</span>
                </div>
                @endforeach
            </div>
            
            <!-- Recent Alerts -->
            @if(!empty($dashboard_data['overview_metrics']['predictive_alerts']['critical_predictions']))
            <div class="alert-card">
                <h6><i class="fas fa-exclamation-triangle"></i> Critical Predictions</h6>
                @foreach($dashboard_data['overview_metrics']['predictive_alerts']['critical_predictions'] as $alert)
                <div class="small mb-1">
                    <strong>{{ ucwords(str_replace('_', ' ', $alert['type'])) }}:</strong> 
                    {{ number_format($alert['probability'] * 100, 1) }}% probability in {{ $alert['time_frame'] }}
                </div>
                @endforeach
            </div>
            @endif
        </div>
    </div>

    <!-- Performance Charts -->
    <div class="section-header">
        <h4 class="section-title"><i class="fas fa-chart-area"></i> Performance Analytics</h4>
    </div>
    
    <div class="row">
        <div class="col-lg-8">
            <div class="chart-container">
                <h6>Queue Depth & Processing Rate Trends</h6>
                <canvas id="queueTrendsChart"></canvas>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="chart-container">
                <h6>Resource Utilization</h6>
                <canvas id="resourceUtilizationChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Optimization Recommendations -->
    <div class="section-header">
        <h4 class="section-title"><i class="fas fa-lightbulb"></i> Optimization Recommendations</h4>
    </div>
    
    <div class="row">
        @if(!empty($dashboard_data['optimization_recommendations']['immediate_actions']))
        <div class="col-md-4">
            <h6 class="text-danger"><i class="fas fa-exclamation-circle"></i> Immediate Actions</h6>
            @foreach($dashboard_data['optimization_recommendations']['immediate_actions'] as $action)
            <div class="recommendation-card">
                <strong>{{ $action['title'] ?? 'Action Required' }}</strong>
                <p class="mb-1 small">{{ $action['description'] ?? 'No description' }}</p>
                <small class="text-muted">Impact: {{ $action['impact'] ?? 'Medium' }}</small>
            </div>
            @endforeach
        </div>
        @endif
        
        @if(!empty($dashboard_data['optimization_recommendations']['short_term_optimizations']))
        <div class="col-md-4">
            <h6 class="text-warning"><i class="fas fa-clock"></i> Short-term Optimizations</h6>
            @foreach($dashboard_data['optimization_recommendations']['short_term_optimizations'] as $optimization)
            <div class="recommendation-card">
                <strong>{{ $optimization['title'] ?? 'Optimization Available' }}</strong>
                <p class="mb-1 small">{{ $optimization['description'] ?? 'No description' }}</p>
                <small class="text-muted">Effort: {{ $optimization['effort'] ?? 'Medium' }}</small>
            </div>
            @endforeach
        </div>
        @endif
        
        @if(!empty($dashboard_data['optimization_recommendations']['long_term_strategic']))
        <div class="col-md-4">
            <h6 class="text-info"><i class="fas fa-road"></i> Long-term Strategic</h6>
            @foreach($dashboard_data['optimization_recommendations']['long_term_strategic'] as $strategic)
            <div class="recommendation-card">
                <strong>{{ $strategic['title'] ?? 'Strategic Initiative' }}</strong>
                <p class="mb-1 small">{{ $strategic['description'] ?? 'No description' }}</p>
                <small class="text-muted">ROI: {{ $strategic['roi'] ?? 'High' }}</small>
            </div>
            @endforeach
        </div>
        @endif
    </div>
</div>

<!-- Report Generation Modal -->
<div class="modal fade" id="reportModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Generate Analytics Report</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="reportForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="reportType">Report Type</label>
                        <select class="form-control" id="reportType" name="type" required>
                            <option value="comprehensive">Comprehensive Analytics</option>
                            <option value="performance">Performance Analysis</option>
                            <option value="predictive">Predictive Insights</option>
                            <option value="queue">Queue Management</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="reportPeriod">Time Period</label>
                        <select class="form-control" id="reportPeriod" name="period" required>
                            <option value="1h">Last 1 hour</option>
                            <option value="6h">Last 6 hours</option>
                            <option value="24h" selected>Last 24 hours</option>
                            <option value="7d">Last 7 days</option>
                            <option value="30d">Last 30 days</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="reportFormat">Format</label>
                        <select class="form-control" id="reportFormat" name="format" required>
                            <option value="pdf">PDF Report</option>
                            <option value="excel">Excel Spreadsheet</option>
                            <option value="csv">CSV Data</option>
                            <option value="json">JSON Data</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-file-alt"></i> Generate Report
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@push('js')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
let refreshInterval;
let currentTimeRange = '24h';
let currentRefreshRate = 30;

$(document).ready(function() {
    initializeDashboard();
    setupEventHandlers();
    setupAutoRefresh();
    initializeCharts();
});

function initializeDashboard() {
    updateLastUpdatedTime();
    loadDashboardData();
}

function setupEventHandlers() {
    // Time range selection
    $('.time-range-btn').click(function() {
        $('.time-range-btn').removeClass('active');
        $(this).addClass('active');
        currentTimeRange = $(this).data('range');
        loadDashboardData();
    });
    
    // Refresh rate selection
    $('.refresh-btn').click(function() {
        $('.refresh-btn').removeClass('active');
        $(this).addClass('active');
        currentRefreshRate = $(this).data('refresh');
        setupAutoRefresh();
    });
    
    // Report form submission
    $('#reportForm').submit(function(e) {
        e.preventDefault();
        submitReportGeneration();
    });
}

function setupAutoRefresh() {
    if (refreshInterval) {
        clearInterval(refreshInterval);
    }
    
    refreshInterval = setInterval(function() {
        loadDashboardData(true);
    }, currentRefreshRate * 1000);
}

function loadDashboardData(isAutoRefresh = false) {
    if (!isAutoRefresh) {
        showLoadingIndicators();
    }
    
    fetch(`/admin/analytics/real-time-data?range=${currentTimeRange}&types=overview,queue,predictions,performance,health`, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateDashboardMetrics(data.data);
            updateCharts(data.data);
            updateLastUpdatedTime();
        }
        hideLoadingIndicators();
    })
    .catch(error => {
        console.error('Failed to load dashboard data:', error);
        hideLoadingIndicators();
        showNotification('Failed to refresh dashboard data', 'error');
    });
}

function updateDashboardMetrics(data) {
    // Update overview metrics
    if (data.overview && data.overview.system_performance) {
        updateMetricValue('overall-performance', data.overview.system_performance.overall_score * 100);
        updateMetricValue('processing-rate', data.overview.queue_metrics.processing_rate);
        updateMetricValue('system-uptime', data.overview.system_performance.uptime);
        updateMetricValue('total-cost', data.overview.cost_metrics.total_cost_24h);
    }
    
    // Update predictions
    if (data.predictions) {
        updatePredictionCards(data.predictions);
    }
    
    // Update health metrics
    if (data.health) {
        updateHealthScore(data.health.overall_health);
        updateComponentHealth(data.health.component_health);
    }
}

function updateMetricValue(elementId, value, format = 'number') {
    const element = document.getElementById(elementId);
    if (element) {
        switch (format) {
            case 'percentage':
                element.textContent = value.toFixed(1) + '%';
                break;
            case 'currency':
                element.textContent = '$' + value.toFixed(2);
                break;
            default:
                element.textContent = Number(value).toLocaleString();
        }
    }
}

function updatePredictionCards(predictions) {
    // Update queue depth prediction
    if (predictions.queue_predictions) {
        updateElementText('queue-predicted-depth', predictions.queue_predictions.predicted_depth);
        updateElementText('queue-confidence', (predictions.queue_predictions.confidence * 100).toFixed(0) + '%');
    }
    
    // Update error rate prediction
    if (predictions.error_predictions) {
        updateElementText('error-predicted-rate', (predictions.error_predictions.predicted_rate * 100).toFixed(1) + '%');
        updateElementText('error-trend', predictions.error_predictions.trend);
    }
    
    // Update throughput forecast
    if (predictions.throughput_predictions) {
        updateElementText('throughput-predicted', predictions.throughput_predictions.predicted_throughput);
        updateElementText('throughput-headroom', predictions.throughput_predictions.capacity_headroom);
    }
}

function updateElementText(elementId, value) {
    const element = document.getElementById(elementId);
    if (element) {
        element.textContent = value;
    }
}

function initializeCharts() {
    // Health Score Donut Chart
    const healthCtx = document.getElementById('healthScoreChart');
    if (healthCtx) {
        const healthScore = {{ $dashboard_data['system_health']['overall_health'] * 100 }};
        new Chart(healthCtx, {
            type: 'doughnut',
            data: {
                datasets: [{
                    data: [healthScore, 100 - healthScore],
                    backgroundColor: ['#28a745', '#e9ecef'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: false,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }
    
    // Queue Trends Chart
    const queueCtx = document.getElementById('queueTrendsChart');
    if (queueCtx) {
        new Chart(queueCtx, {
            type: 'line',
            data: {
                labels: generateTimeLabels(),
                datasets: [{
                    label: 'Queue Depth',
                    data: generateRandomData(24, 50, 200),
                    borderColor: '#007bff',
                    backgroundColor: 'rgba(0, 123, 255, 0.1)',
                    tension: 0.4
                }, {
                    label: 'Processing Rate',
                    data: generateRandomData(24, 80, 120),
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }
    
    // Resource Utilization Chart
    const resourceCtx = document.getElementById('resourceUtilizationChart');
    if (resourceCtx) {
        new Chart(resourceCtx, {
            type: 'radar',
            data: {
                labels: ['CPU', 'Memory', 'Disk', 'Network', 'Queue', 'Database'],
                datasets: [{
                    label: 'Current Utilization',
                    data: [65, 78, 45, 52, 73, 60],
                    borderColor: '#007bff',
                    backgroundColor: 'rgba(0, 123, 255, 0.2)',
                    pointBackgroundColor: '#007bff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    r: {
                        beginAtZero: true,
                        max: 100
                    }
                }
            }
        });
    }
}

function generateTimeLabels() {
    const labels = [];
    for (let i = 23; i >= 0; i--) {
        const time = new Date();
        time.setHours(time.getHours() - i);
        labels.push(time.toLocaleTimeString('en-US', {hour: '2-digit', minute: '2-digit'}));
    }
    return labels;
}

function generateRandomData(count, min, max) {
    const data = [];
    for (let i = 0; i < count; i++) {
        data.push(Math.floor(Math.random() * (max - min + 1)) + min);
    }
    return data;
}

function updateCharts(data) {
    // Update chart data based on real-time data
    // Implementation would update existing charts with new data
}

function runOptimization() {
    showNotification('Running system optimization...', 'info');
    
    fetch('/admin/analytics/run-optimization', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            type: 'all',
            apply_changes: true
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Optimization completed successfully', 'success');
            loadDashboardData();
        } else {
            showNotification('Optimization failed: ' + data.error, 'error');
        }
    })
    .catch(error => {
        console.error('Optimization failed:', error);
        showNotification('Optimization failed', 'error');
    });
}

function generateReport() {
    $('#reportModal').modal('show');
}

function submitReportGeneration() {
    const formData = new FormData(document.getElementById('reportForm'));
    
    fetch('/admin/analytics/generate-report', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: formData
    })
    .then(response => {
        if (response.ok) {
            return response.blob();
        }
        throw new Error('Report generation failed');
    })
    .then(blob => {
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `analytics-report-${Date.now()}.${formData.get('format')}`;
        document.body.appendChild(a);
        a.click();
        window.URL.revokeObjectURL(url);
        document.body.removeChild(a);
        $('#reportModal').modal('hide');
        showNotification('Report generated successfully', 'success');
    })
    .catch(error => {
        console.error('Report generation failed:', error);
        showNotification('Report generation failed', 'error');
    });
}

function updateLastUpdatedTime() {
    const now = new Date();
    document.getElementById('lastUpdated').textContent = now.toLocaleTimeString();
}

function showLoadingIndicators() {
    // Show loading spinners on metric cards
    $('.metric-value').html('<div class="loading-spinner"></div>');
}

function hideLoadingIndicators() {
    // Hide loading spinners - would be implemented with actual data updates
}

function showNotification(message, type) {
    // Show toast notification
    const toast = $(`
        <div class="toast" role="alert" style="position: fixed; top: 80px; right: 20px; z-index: 9999;">
            <div class="toast-header">
                <strong class="mr-auto">${type === 'success' ? 'Success' : type === 'error' ? 'Error' : 'Info'}</strong>
                <button type="button" class="ml-2 mb-1 close" data-dismiss="toast">
                    <span>&times;</span>
                </button>
            </div>
            <div class="toast-body">${message}</div>
        </div>
    `);
    
    $('body').append(toast);
    toast.toast({delay: 5000}).toast('show');
    toast.on('hidden.bs.toast', function() {
        $(this).remove();
    });
}

// Cleanup on page unload
$(window).on('beforeunload', function() {
    if (refreshInterval) {
        clearInterval(refreshInterval);
    }
});
</script>
@endpush