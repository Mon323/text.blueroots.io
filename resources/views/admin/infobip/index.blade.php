@extends('admin.layout.app')

@section('title')
    {{ $page_title }}
@endsection

@push('css')
<style>
    .stats-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 12px;
        padding: 20px;
        text-align: center;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        transition: transform 0.3s ease;
    }
    .stats-card:hover {
        transform: translateY(-3px);
    }
    .stats-value {
        font-size: 2rem;
        font-weight: bold;
        margin-bottom: 5px;
    }
    .stats-label {
        font-size: 0.9rem;
        opacity: 0.9;
    }
    .filter-section {
        background: #f8f9fa;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
    }
    .table-actions {
        background: white;
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    .number-status {
        padding: 4px 8px;
        border-radius: 15px;
        font-size: 0.8rem;
        font-weight: 500;
    }
    .status-ASSIGNED { background: #d4edda; color: #155724; }
    .status-RELEASED { background: #f8d7da; color: #721c24; }
    .status-SUSPENDED { background: #fff3cd; color: #856404; }
    .utilization-high { color: #28a745; font-weight: 600; }
    .utilization-medium { color: #ffc107; font-weight: 600; }
    .utilization-low { color: #dc3545; font-weight: 600; }
    .bulk-actions {
        display: none;
        padding: 10px;
        background: #e3f2fd;
        border-radius: 5px;
        margin-bottom: 10px;
    }
    .bulk-actions.show {
        display: block;
    }
    .selected-count {
        font-weight: 600;
        color: #1976d2;
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-phone-alt"></i> Customer Number Management
        </h1>
        <div>
            <button class="btn btn-info btn-sm" id="exportBtn">
                <i class="fas fa-download"></i> Export Inventory
            </button>
            <button class="btn btn-success btn-sm" onclick="openCustomerSupport()">
                <i class="fas fa-headset"></i> Customer Support
            </button>
            <button class="btn btn-primary btn-sm" onclick="refreshData()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
        </div>
    </div>

    <!-- Statistics Overview -->
    <div class="row mb-4">
        <div class="col-xl-2 col-md-4 col-sm-6 mb-4">
            <div class="stats-card">
                <div class="stats-value">{{ number_format($stats['total_numbers']) }}</div>
                <div class="stats-label">Total Numbers</div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6 mb-4">
            <div class="stats-card" style="background: linear-gradient(135deg, #1cc88a 0%, #13855c 100%);">
                <div class="stats-value">{{ number_format($stats['active_numbers']) }}</div>
                <div class="stats-label">Active Numbers</div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6 mb-4">
            <div class="stats-card" style="background: linear-gradient(135deg, #f6c23e 0%, #dda20a 100%);">
                <div class="stats-value">${{ number_format($stats['total_monthly_cost'], 2) }}</div>
                <div class="stats-label">Monthly Cost</div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6 mb-4">
            <div class="stats-card" style="background: linear-gradient(135deg, #e74a3b 0%, #c0392b 100%);">
                <div class="stats-value">{{ $stats['underutilized_numbers'] }}</div>
                <div class="stats-label">Underutilized</div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6 mb-4">
            <div class="stats-card" style="background: linear-gradient(135deg, #36b9cc 0%, #258391 100%);">
                <div class="stats-value">{{ number_format($stats['avg_utilization'], 1) }}%</div>
                <div class="stats-label">Avg Utilization</div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6 mb-4">
            <div class="stats-card" style="background: linear-gradient(135deg, #5a5c69 0%, #3a3b45 100%);">
                <div class="stats-value">{{ $stats['high_cost_numbers'] }}</div>
                <div class="stats-label">High Cost (>$50)</div>
            </div>
        </div>
    </div>

    <!-- Billing Reconciliation Statistics -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0"><i class="fas fa-calculator"></i> Billing Reconciliation</h5>
                <a href="{{ route('admin.numbers.billing.reconciliation') }}" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-chart-line"></i> View Detailed Analysis
                </a>
            </div>
        </div>
    </div>
    <div class="row mb-4">
        <div class="col-xl-4 col-md-6 mb-3">
            <div class="stats-card" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);">
                <div class="stats-value">{{ number_format($stats['billing_variance'] ?? 0, 1) }}%</div>
                <div class="stats-label">Cost Variance</div>
                <small style="opacity: 0.8;">Estimated vs Actual</small>
            </div>
        </div>
        <div class="col-xl-4 col-md-6 mb-3">
            <div class="stats-card" style="background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%);">
                <div class="stats-value">${{ number_format(abs($stats['cost_savings_potential'] ?? 0), 2) }}</div>
                <div class="stats-label">
                    {{ ($stats['cost_savings_potential'] ?? 0) >= 0 ? 'Savings Potential' : 'Cost Overrun' }}
                </div>
                <small style="opacity: 0.8;">Last 30 days</small>
            </div>
        </div>
        <div class="col-xl-4 col-md-6 mb-3">
            <div class="stats-card" style="background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%);">
                <div class="stats-value">{{ $stats['billing_anomalies'] ?? 0 }}</div>
                <div class="stats-label">Billing Anomalies</div>
                <small style="opacity: 0.8;">Requiring attention</small>
            </div>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="filter-section">
        <form id="filterForm" method="GET">
            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label for="customer_id">Customer</label>
                        <select name="customer_id" id="customer_id" class="form-control">
                            <option value="">All Customers</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}" 
                                        {{ request('customer_id') == $customer->id ? 'selected' : '' }}>
                                    {{ $customer->name }} {{ $customer->company ? "({$customer->company})" : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label for="country">Country</label>
                        <select name="country" id="country" class="form-control">
                            <option value="">All Countries</option>
                            @foreach($countries as $country)
                                <option value="{{ $country }}" 
                                        {{ request('country') == $country ? 'selected' : '' }}>
                                    {{ $country }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select name="status" id="status" class="form-control">
                            <option value="">All Statuses</option>
                            @foreach($statuses as $status)
                                <option value="{{ $status }}" 
                                        {{ request('status') == $status ? 'selected' : '' }}>
                                    {{ $status }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label for="utilization">Utilization</label>
                        <select name="utilization" id="utilization" class="form-control">
                            <option value="">All Levels</option>
                            <option value="high" {{ request('utilization') == 'high' ? 'selected' : '' }}>High (80%+)</option>
                            <option value="medium" {{ request('utilization') == 'medium' ? 'selected' : '' }}>Medium (40-79%)</option>
                            <option value="low" {{ request('utilization') == 'low' ? 'selected' : '' }}>Low (<40%)</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label for="search">Search</label>
                        <div class="input-group">
                            <input type="text" name="search" id="search" class="form-control" 
                                   placeholder="Number, customer..." value="{{ request('search') }}">
                            <div class="input-group-append">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <button type="button" class="btn btn-secondary btn-sm" onclick="clearFilters()">
                        <i class="fas fa-times"></i> Clear Filters
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Table Actions -->
    <div class="table-actions">
        <div class="row align-items-center">
            <div class="col-md-6">
                <div class="bulk-actions" id="bulkActions">
                    <span class="selected-count" id="selectedCount">0</span> number(s) selected
                    <div class="btn-group ml-3" role="group">
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="showBulkModal('webhook')">
                            <i class="fas fa-link"></i> Update Webhook
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-warning" onclick="showBulkModal('status')">
                            <i class="fas fa-toggle-on"></i> Change Status
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-info" onclick="showBulkModal('billing')">
                            <i class="fas fa-dollar-sign"></i> Update Billing
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-success" onclick="bulkExport()">
                            <i class="fas fa-download"></i> Export Selected
                        </button>
                    </div>
                </div>
            </div>
            <div class="col-md-6 text-right">
                <div class="form-inline">
                    <label class="mr-2">Sort by:</label>
                    <select id="sortBy" class="form-control form-control-sm mr-2">
                        <option value="created_at">Date Created</option>
                        <option value="phone_number">Phone Number</option>
                        <option value="country_code">Country</option>
                        <option value="monthly_cost">Monthly Cost</option>
                        <option value="utilization_score">Utilization</option>
                    </select>
                    <select id="sortDirection" class="form-control form-control-sm">
                        <option value="desc">Descending</option>
                        <option value="asc">Ascending</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Numbers Table -->
    <div class="card shadow">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Customer Numbers</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive" id="numbersTableContainer">
                @include('admin.infobip.partials.numbers_table', ['numbers' => $numbers])
            </div>
        </div>
    </div>
</div>

<!-- Bulk Operation Modals -->
@include('admin.infobip.partials.bulk_modals')

<!-- Customer Support Modal -->
@include('admin.infobip.partials.customer_support_modal')
@endsection

@push('js')
<script>
class NumberManagement {
    constructor() {
        this.selectedNumbers = new Set();
        this.bindEvents();
        this.restoreFilters();
    }

    bindEvents() {
        // Individual checkbox selection
        document.addEventListener('change', (e) => {
            if (e.target.matches('.number-checkbox')) {
                this.handleNumberSelection(e.target);
            }
        });

        // Select all checkbox
        document.addEventListener('change', (e) => {
            if (e.target.matches('#selectAll')) {
                this.handleSelectAll(e.target.checked);
            }
        });

        // Sort change
        document.getElementById('sortBy').addEventListener('change', () => {
            this.updateTable();
        });

        document.getElementById('sortDirection').addEventListener('change', () => {
            this.updateTable();
        });

        // Filter form submission
        document.getElementById('filterForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.updateTable();
        });
    }

    handleNumberSelection(checkbox) {
        const numberId = checkbox.value;
        
        if (checkbox.checked) {
            this.selectedNumbers.add(numberId);
        } else {
            this.selectedNumbers.delete(numberId);
        }

        this.updateBulkActions();
    }

    handleSelectAll(checked) {
        const checkboxes = document.querySelectorAll('.number-checkbox');
        
        checkboxes.forEach(checkbox => {
            checkbox.checked = checked;
            this.handleNumberSelection(checkbox);
        });
    }

    updateBulkActions() {
        const count = this.selectedNumbers.size;
        const bulkActions = document.getElementById('bulkActions');
        const selectedCount = document.getElementById('selectedCount');
        
        selectedCount.textContent = count;
        
        if (count > 0) {
            bulkActions.classList.add('show');
        } else {
            bulkActions.classList.remove('show');
        }
    }

    async updateTable() {
        try {
            const form = document.getElementById('filterForm');
            const formData = new FormData(form);
            
            // Add sorting parameters
            formData.append('sort', document.getElementById('sortBy').value);
            formData.append('direction', document.getElementById('sortDirection').value);

            const params = new URLSearchParams(formData);
            
            const response = await fetch(`/admin/numbers?${params}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                document.getElementById('numbersTableContainer').innerHTML = data.html;
                this.updateStats(data.stats);
                this.selectedNumbers.clear();
                this.updateBulkActions();
            }
        } catch (error) {
            console.error('Failed to update table:', error);
            this.showNotification('Failed to update table', 'error');
        }
    }

    updateStats(stats) {
        // Update statistics cards with new data
        const statsCards = document.querySelectorAll('.stats-value');
        if (stats) {
            statsCards[0].textContent = stats.total_numbers.toLocaleString();
            statsCards[1].textContent = stats.active_numbers.toLocaleString();
            statsCards[2].textContent = '$' + stats.total_monthly_cost.toLocaleString(undefined, {minimumFractionDigits: 2});
            statsCards[3].textContent = stats.underutilized_numbers.toLocaleString();
            statsCards[4].textContent = stats.avg_utilization.toFixed(1) + '%';
            statsCards[5].textContent = stats.high_cost_numbers.toLocaleString();
        }
    }

    restoreFilters() {
        // Restore sort values from URL params
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('sort')) {
            document.getElementById('sortBy').value = urlParams.get('sort');
        }
        if (urlParams.get('direction')) {
            document.getElementById('sortDirection').value = urlParams.get('direction');
        }
    }

    showNotification(message, type = 'info') {
        // Simple notification system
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
        
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 5000);
    }
}

// Global functions
function refreshData() {
    window.numberManagement.updateTable();
}

function clearFilters() {
    document.getElementById('filterForm').reset();
    window.location.href = '/admin/numbers';
}

function showBulkModal(action) {
    const selectedIds = Array.from(window.numberManagement.selectedNumbers);
    
    if (selectedIds.length === 0) {
        alert('Please select at least one number');
        return;
    }

    switch (action) {
        case 'webhook':
            $('#bulkWebhookModal').modal('show');
            break;
        case 'status':
            $('#bulkStatusModal').modal('show');
            break;
        case 'billing':
            $('#bulkBillingModal').modal('show');
            break;
    }
}

function bulkExport() {
    const selectedIds = Array.from(window.numberManagement.selectedNumbers);
    
    if (selectedIds.length === 0) {
        alert('Please select at least one number');
        return;
    }

    $('#exportModal').modal('show');
}

function openCustomerSupport() {
    $('#customerSupportModal').modal('show');
}

function viewAnalytics(numberId) {
    window.open(`/admin/numbers/${numberId}/analytics`, '_blank');
}

// Initialize when page loads
document.addEventListener('DOMContentLoaded', function() {
    window.numberManagement = new NumberManagement();
});
</script>
@endpush