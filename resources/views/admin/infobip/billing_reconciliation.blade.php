@extends('admin.layout.app')

@section('title')
    {{ $page_title }}
@endsection

@push('css')
<style>
    .reconciliation-card {
        background: white;
        border-radius: 12px;
        padding: 25px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        margin-bottom: 20px;
        border-left: 4px solid #007bff;
    }
    .metric-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 8px;
        padding: 20px;
        text-align: center;
        margin-bottom: 20px;
    }
    .metric-value {
        font-size: 1.8rem;
        font-weight: bold;
        margin-bottom: 5px;
    }
    .metric-label {
        font-size: 0.9rem;
        opacity: 0.9;
    }
    .variance-positive { color: #28a745; }
    .variance-negative { color: #dc3545; }
    .anomaly-item {
        background: #fff3cd;
        border: 1px solid #ffeaa7;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 10px;
    }
    .optimization-item {
        background: #d4edda;
        border: 1px solid #c3e6cb;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 10px;
    }
    .period-selector {
        background: #f8f9fa;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 20px;
    }
    .chart-container {
        background: white;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        margin-bottom: 20px;
    }
    .billing-summary {
        background: #e3f2fd;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-calculator"></i> Billing Reconciliation & Analysis
        </h1>
        <div class="d-flex gap-2">
            <button class="btn btn-primary btn-sm" onclick="exportReconciliation()">
                <i class="fas fa-download"></i> Export Report
            </button>
            <button class="btn btn-info btn-sm" onclick="refreshData()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
        </div>
    </div>

    <!-- Period and Customer Selection -->
    <div class="period-selector">
        <form id="reconciliationForm" method="GET">
            <div class="row align-items-end">
                <div class="col-md-4">
                    <label for="period">Analysis Period</label>
                    <select name="period" id="period" class="form-control">
                        <option value="7d" {{ $period === '7d' ? 'selected' : '' }}>Last 7 days</option>
                        <option value="30d" {{ $period === '30d' ? 'selected' : '' }}>Last 30 days</option>
                        <option value="90d" {{ $period === '90d' ? 'selected' : '' }}>Last 90 days</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="customer_id">Customer (Optional)</label>
                    <select name="customer_id" id="customer_id" class="form-control">
                        <option value="">All Customers</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" {{ $selected_customer == $customer->id ? 'selected' : '' }}>
                                {{ $customer->name }} {{ $customer->company ? "({$customer->company})" : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Analyze
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Key Metrics Overview -->
    <div class="row">
        <div class="col-xl-3 col-md-6">
            <div class="metric-card" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);">
                <div class="metric-value">{{ number_format($data['variance_analysis']['variance_percentage'] ?? 0, 1) }}%</div>
                <div class="metric-label">Overall Variance</div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="metric-card" style="background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%);">
                <div class="metric-value">${{ number_format(abs($data['variance_analysis']['total_variance'] ?? 0), 2) }}</div>
                <div class="metric-label">Total Impact</div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="metric-card" style="background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%);">
                <div class="metric-value">{{ count($data['anomaly_detection']['anomalies'] ?? []) }}</div>
                <div class="metric-label">Anomalies Detected</div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="metric-card" style="background: linear-gradient(135deg, #e74a3b 0%, #c0392b 100%);">
                <div class="metric-value">${{ number_format($data['cost_optimization']['potential_monthly_savings'] ?? 0, 2) }}</div>
                <div class="metric-label">Potential Savings</div>
            </div>
        </div>
    </div>

    <!-- Billing Summary -->
    @if(isset($data['billing_reports']))
    <div class="billing-summary">
        <h5><i class="fas fa-file-invoice-dollar"></i> Billing Summary ({{ $data['period_info']['start_date'] }} to {{ $data['period_info']['end_date'] }})</h5>
        <div class="row">
            <div class="col-md-3">
                <strong>Estimated Total:</strong><br>
                ${{ number_format($data['billing_reports']['estimated_total'] ?? 0, 2) }}
            </div>
            <div class="col-md-3">
                <strong>Actual Total:</strong><br>
                ${{ number_format($data['billing_reports']['actual_total'] ?? 0, 2) }}
            </div>
            <div class="col-md-3">
                <strong>Messages Processed:</strong><br>
                {{ number_format($data['billing_reports']['total_messages'] ?? 0) }}
            </div>
            <div class="col-md-3">
                <strong>Avg Cost per Message:</strong><br>
                ${{ number_format($data['billing_reports']['avg_cost_per_message'] ?? 0, 4) }}
            </div>
        </div>
    </div>
    @endif

    <div class="row">
        <!-- Variance Analysis -->
        <div class="col-lg-6">
            <div class="reconciliation-card">
                <h5><i class="fas fa-balance-scale"></i> Variance Analysis</h5>
                @if(isset($data['variance_analysis']['customer_variances']))
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th>Estimated</th>
                                    <th>Actual</th>
                                    <th>Variance</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($data['variance_analysis']['customer_variances'] as $variance)
                                <tr>
                                    <td>{{ $variance['customer_name'] }}</td>
                                    <td>${{ number_format($variance['estimated_cost'], 2) }}</td>
                                    <td>${{ number_format($variance['actual_cost'], 2) }}</td>
                                    <td class="{{ $variance['variance_amount'] >= 0 ? 'variance-negative' : 'variance-positive' }}">
                                        ${{ number_format(abs($variance['variance_amount']), 2) }}
                                        ({{ number_format($variance['variance_percentage'], 1) }}%)
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted">No variance data available for the selected period.</p>
                @endif
            </div>
        </div>

        <!-- Anomaly Detection -->
        <div class="col-lg-6">
            <div class="reconciliation-card">
                <h5><i class="fas fa-exclamation-triangle"></i> Billing Anomalies</h5>
                @if(!empty($data['anomaly_detection']['anomalies']))
                    @foreach($data['anomaly_detection']['anomalies'] as $anomaly)
                    <div class="anomaly-item">
                        <div class="d-flex justify-content-between">
                            <strong>{{ $anomaly['type'] }}</strong>
                            <span class="badge badge-warning">{{ $anomaly['severity'] }}</span>
                        </div>
                        <p class="mb-1">{{ $anomaly['description'] }}</p>
                        <small class="text-muted">
                            Customer: {{ $anomaly['customer_name'] ?? 'System-wide' }} | 
                            Impact: ${{ number_format($anomaly['financial_impact'], 2) }}
                        </small>
                    </div>
                    @endforeach
                @else
                    <div class="text-center py-3">
                        <i class="fas fa-check-circle fa-3x text-success mb-2"></i>
                        <p class="text-muted">No anomalies detected for the selected period.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Cost Optimization Recommendations -->
    <div class="reconciliation-card">
        <h5><i class="fas fa-lightbulb"></i> Cost Optimization Recommendations</h5>
        @if(!empty($data['cost_optimization']['recommendations']))
            <div class="row">
                @foreach($data['cost_optimization']['recommendations'] as $recommendation)
                <div class="col-md-6">
                    <div class="optimization-item">
                        <div class="d-flex justify-content-between">
                            <strong>{{ $recommendation['title'] }}</strong>
                            <span class="badge badge-success">
                                ${{ number_format($recommendation['potential_savings'], 2) }}/month
                            </span>
                        </div>
                        <p class="mb-1">{{ $recommendation['description'] }}</p>
                        <small class="text-muted">
                            Priority: {{ $recommendation['priority'] }} | 
                            Impact: {{ $recommendation['impact_level'] }}
                        </small>
                    </div>
                </div>
                @endforeach
            </div>
        @else
            <p class="text-muted">No optimization recommendations available at this time.</p>
        @endif
    </div>
</div>

<script>
document.getElementById('reconciliationForm').addEventListener('submit', function(e) {
    e.preventDefault();
    window.location.href = '{{ route("admin.numbers.billing.reconciliation") }}?' + 
                          new URLSearchParams(new FormData(this)).toString();
});

function refreshData() {
    location.reload();
}

function exportReconciliation() {
    const params = new URLSearchParams(window.location.search);
    params.set('export', 'true');
    window.open('{{ route("admin.numbers.billing.reconciliation") }}?' + params.toString());
}
</script>
@endsection