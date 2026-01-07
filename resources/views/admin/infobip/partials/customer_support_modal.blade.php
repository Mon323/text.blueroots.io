<!-- Customer Support Modal -->
<div class="modal fade" id="customerSupportModal" tabindex="-1" role="dialog" aria-labelledby="customerSupportModalLabel">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="customerSupportModalLabel">
                    <i class="fas fa-headset"></i> Customer Support Dashboard
                </h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <!-- Customer Selection -->
                <div class="form-group">
                    <label for="supportCustomerSelect">Select Customer</label>
                    <select class="form-control" id="supportCustomerSelect">
                        <option value="">Choose a customer...</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}">
                                {{ $customer->name }} {{ $customer->company ? "({$customer->company})" : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Loading Indicator -->
                <div id="supportLoading" class="text-center py-4" style="display: none;">
                    <div class="spinner-border text-primary" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    <p class="mt-2 text-muted">Loading customer information...</p>
                </div>

                <!-- Customer Support Content -->
                <div id="supportContent" style="display: none;">
                    <!-- Customer Info Header -->
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <h6 class="mb-0">Customer Information</h6>
                        </div>
                        <div class="card-body">
                            <div class="row" id="customerInfoRow">
                                <!-- Customer info will be populated here -->
                            </div>
                        </div>
                    </div>

                    <!-- Support Dashboard Tabs -->
                    <ul class="nav nav-tabs" id="supportTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="portfolio-tab" data-toggle="tab" href="#portfolio" 
                               role="tab" aria-controls="portfolio" aria-selected="true">
                                <i class="fas fa-phone-alt"></i> Number Portfolio
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="usage-tab" data-toggle="tab" href="#usage" 
                               role="tab" aria-controls="usage" aria-selected="false">
                                <i class="fas fa-chart-bar"></i> Usage Summary
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="billing-tab" data-toggle="tab" href="#billing" 
                               role="tab" aria-controls="billing" aria-selected="false">
                                <i class="fas fa-dollar-sign"></i> Billing
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="issues-tab" data-toggle="tab" href="#issues" 
                               role="tab" aria-controls="issues" aria-selected="false">
                                <i class="fas fa-exclamation-triangle"></i> Issues
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="recommendations-tab" data-toggle="tab" href="#recommendations" 
                               role="tab" aria-controls="recommendations" aria-selected="false">
                                <i class="fas fa-lightbulb"></i> Recommendations
                            </a>
                        </li>
                    </ul>

                    <div class="tab-content mt-3" id="supportTabContent">
                        <!-- Number Portfolio Tab -->
                        <div class="tab-pane fade show active" id="portfolio" role="tabpanel" aria-labelledby="portfolio-tab">
                            <div class="row mb-3">
                                <div class="col-md-2">
                                    <div class="card text-center">
                                        <div class="card-body">
                                            <h4 class="card-title" id="totalNumbers">-</h4>
                                            <p class="card-text text-muted">Total Numbers</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="card text-center">
                                        <div class="card-body">
                                            <h4 class="card-title" id="activeNumbers">-</h4>
                                            <p class="card-text text-muted">Active</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="card text-center">
                                        <div class="card-body">
                                            <h4 class="card-title" id="monthlyCost">-</h4>
                                            <p class="card-text text-muted">Monthly Cost</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card text-center">
                                        <div class="card-body">
                                            <h4 class="card-title" id="avgUtilization">-</h4>
                                            <p class="card-text text-muted">Avg Utilization</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <button class="btn btn-outline-primary btn-block" onclick="generateCustomerReport()">
                                        <i class="fas fa-file-alt"></i> Generate Report
                                    </button>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-sm" id="portfolioTable">
                                    <thead>
                                        <tr>
                                            <th>Phone Number</th>
                                            <th>Country</th>
                                            <th>Status</th>
                                            <th>Monthly Cost</th>
                                            <th>Utilization</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <!-- Numbers will be populated here -->
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Usage Summary Tab -->
                        <div class="tab-pane fade" id="usage" role="tabpanel" aria-labelledby="usage-tab">
                            <div id="usageContent">
                                <!-- Usage charts and statistics will be populated here -->
                            </div>
                        </div>

                        <!-- Billing Tab -->
                        <div class="tab-pane fade" id="billing" role="tabpanel" aria-labelledby="billing-tab">
                            <div id="billingContent">
                                <!-- Billing information will be populated here -->
                            </div>
                        </div>

                        <!-- Issues Tab -->
                        <div class="tab-pane fade" id="issues" role="tabpanel" aria-labelledby="issues-tab">
                            <div id="issuesContent">
                                <!-- Recent issues will be populated here -->
                            </div>
                        </div>

                        <!-- Recommendations Tab -->
                        <div class="tab-pane fade" id="recommendations" role="tabpanel" aria-labelledby="recommendations-tab">
                            <div id="recommendationsContent">
                                <!-- Recommendations will be populated here -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="exportCustomerData()" style="display: none;" id="exportCustomerBtn">
                    <i class="fas fa-download"></i> Export Customer Data
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Customer Report Generation Modal -->
<div class="modal fade" id="customerReportModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Generate Customer Report</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="customerReportForm">
                <div class="modal-body">
                    <input type="hidden" id="reportCustomerId" name="customer_id">
                    
                    <div class="form-group">
                        <label for="reportFormat">Report Format</label>
                        <select class="form-control" id="reportFormat" name="format" required>
                            <option value="pdf">PDF Report</option>
                            <option value="excel">Excel Spreadsheet</option>
                            <option value="json">JSON Data</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="reportPeriod">Time Period</label>
                        <select class="form-control" id="reportPeriod" name="period" required>
                            <option value="7d">Last 7 days</option>
                            <option value="30d" selected>Last 30 days</option>
                            <option value="90d">Last 90 days</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Include Sections</label>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="includeUsage" 
                                   name="include_usage" value="1" checked>
                            <label class="form-check-label" for="includeUsage">
                                Usage Analytics
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="includeCosts" 
                                   name="include_costs" value="1" checked>
                            <label class="form-check-label" for="includeCosts">
                                Cost Analysis
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="includeRecommendations" 
                                   name="include_recommendations" value="1" checked>
                            <label class="form-check-label" for="includeRecommendations">
                                Recommendations
                            </label>
                        </div>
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

<script>
let currentCustomerId = null;

$(document).ready(function() {
    // Customer selection change
    $('#supportCustomerSelect').change(function() {
        const customerId = $(this).val();
        if (customerId) {
            loadCustomerSupport(customerId);
        } else {
            $('#supportContent').hide();
        }
    });

    // Customer report form submission
    $('#customerReportForm').submit(function(e) {
        e.preventDefault();
        submitCustomerReport();
    });
});

async function loadCustomerSupport(customerId) {
    currentCustomerId = customerId;
    
    $('#supportLoading').show();
    $('#supportContent').hide();
    
    try {
        const response = await fetch(`/admin/numbers/customer-support?customer_id=${customerId}`);
        const data = await response.json();
        
        if (data.success) {
            populateCustomerSupport(data.data);
            $('#supportContent').show();
            $('#exportCustomerBtn').show();
        } else {
            window.numberManagement.showNotification(data.error, 'error');
        }
    } catch (error) {
        console.error('Failed to load customer support data:', error);
        window.numberManagement.showNotification('Failed to load customer data', 'error');
    } finally {
        $('#supportLoading').hide();
    }
}

function populateCustomerSupport(data) {
    // Populate customer info
    const customerInfo = data.customer_info;
    $('#customerInfoRow').html(`
        <div class="col-md-3">
            <strong>Name:</strong><br>
            ${customerInfo.name}
        </div>
        <div class="col-md-3">
            <strong>Company:</strong><br>
            ${customerInfo.company || 'N/A'}
        </div>
        <div class="col-md-3">
            <strong>Email:</strong><br>
            <a href="mailto:${customerInfo.email}">${customerInfo.email}</a>
        </div>
        <div class="col-md-3">
            <strong>Phone:</strong><br>
            ${customerInfo.phone || 'N/A'}
        </div>
    `);

    // Populate portfolio overview
    const portfolio = data.number_portfolio;
    $('#totalNumbers').text(portfolio.total_numbers);
    $('#activeNumbers').text(portfolio.by_status.ASSIGNED || 0);
    $('#monthlyCost').text('$' + (portfolio.total_monthly_cost || 0).toFixed(2));
    $('#avgUtilization').text((portfolio.avg_utilization || 0).toFixed(1) + '%');

    // Populate portfolio table
    const portfolioTableBody = $('#portfolioTable tbody');
    portfolioTableBody.empty();
    
    portfolio.numbers.forEach(function(number) {
        const utilizationClass = number.utilization_score >= 80 ? 'text-success' : 
                                number.utilization_score >= 40 ? 'text-warning' : 'text-danger';
        
        portfolioTableBody.append(`
            <tr>
                <td><strong>${number.phone_number}</strong></td>
                <td><span class="badge badge-secondary">${number.country_code}</span></td>
                <td><span class="badge badge-${getStatusBadgeClass(number.status)}">${number.status}</span></td>
                <td>$${number.monthly_cost.toFixed(2)}</td>
                <td><span class="${utilizationClass}">${number.utilization_score.toFixed(1)}%</span></td>
                <td>
                    <button class="btn btn-sm btn-outline-info" onclick="viewAnalytics(${number.id})" title="View Analytics">
                        <i class="fas fa-chart-line"></i>
                    </button>
                </td>
            </tr>
        `);
    });

    // Populate other tabs (placeholder content)
    $('#usageContent').html('<div class="text-center py-4"><i class="fas fa-chart-bar fa-3x text-muted mb-3"></i><h5>Usage Analytics</h5><p class="text-muted">Detailed usage analytics would be displayed here</p></div>');
    
    // Populate billing content with reconciliation data
    const billingData = data.billing_reconciliation || {};
    const billingHtml = `
        <div class="row">
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h4 class="card-title text-${billingData.variance_percentage >= 0 ? 'success' : 'danger'}">
                            ${billingData.variance_percentage ? billingData.variance_percentage.toFixed(1) : '0.0'}%
                        </h4>
                        <p class="card-text">Cost Variance</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h4 class="card-title">$${Math.abs(billingData.total_variance || 0).toFixed(2)}</h4>
                        <p class="card-text">${billingData.total_variance >= 0 ? 'Savings' : 'Overrun'}</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h4 class="card-title">${(billingData.anomalies || []).length}</h4>
                        <p class="card-text">Anomalies</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="mt-3">
            <a href="/admin/numbers/billing-reconciliation?customer_id=${currentCustomerId}" 
               class="btn btn-outline-primary btn-sm" target="_blank">
                <i class="fas fa-external-link-alt"></i> View Detailed Analysis
            </a>
        </div>
    `;
    $('#billingContent').html(billingHtml);
    
    $('#issuesContent').html('<div class="text-center py-4"><i class="fas fa-check-circle fa-3x text-success mb-3"></i><h5>No Recent Issues</h5><p class="text-muted">No reported issues for this customer</p></div>');
    $('#recommendationsContent').html('<div class="text-center py-4"><i class="fas fa-lightbulb fa-3x text-muted mb-3"></i><h5>Recommendations</h5><p class="text-muted">Optimization recommendations would be displayed here</p></div>');
}

function getStatusBadgeClass(status) {
    switch (status) {
        case 'ASSIGNED': return 'success';
        case 'RELEASED': return 'danger';
        case 'SUSPENDED': return 'warning';
        default: return 'secondary';
    }
}

function generateCustomerReport() {
    if (!currentCustomerId) return;
    
    $('#reportCustomerId').val(currentCustomerId);
    $('#customerReportModal').modal('show');
}

async function submitCustomerReport() {
    const formData = new FormData(document.getElementById('customerReportForm'));
    
    try {
        const response = await fetch('/admin/numbers/customer-report', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            $('#customerReportModal').modal('hide');
            window.numberManagement.showNotification('Report generated successfully', 'success');
            
            // In a real implementation, this would trigger a file download
            console.log('Report data:', result.data);
        } else {
            window.numberManagement.showNotification(result.error, 'error');
        }
    } catch (error) {
        console.error('Report generation failed:', error);
        window.numberManagement.showNotification('Report generation failed', 'error');
    }
}

function exportCustomerData() {
    generateCustomerReport();
}
</script>