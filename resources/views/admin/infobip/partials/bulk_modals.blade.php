<!-- Bulk Webhook Update Modal -->
<div class="modal fade" id="bulkWebhookModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-link"></i> Bulk Webhook Update
                </h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="bulkWebhookForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="webhook_url">Webhook URL</label>
                        <input type="url" class="form-control" id="webhook_url" name="webhook_url" 
                               placeholder="https://yoursite.com/webhook" required>
                        <small class="form-text text-muted">
                            This URL will be configured for both inbound SMS and delivery reports.
                        </small>
                    </div>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        <strong>Selected Numbers:</strong> <span id="webhookSelectedCount">0</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Webhooks
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bulk Status Change Modal -->
<div class="modal fade" id="bulkStatusModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-toggle-on"></i> Bulk Status Change
                </h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="bulkStatusForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="new_status">New Status</label>
                        <select class="form-control" id="new_status" name="new_status" required>
                            <option value="">Select Status...</option>
                            <option value="ASSIGNED">Assigned (Active)</option>
                            <option value="SUSPENDED">Suspended</option>
                            <option value="RELEASED">Released</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="status_reason">Reason (Optional)</label>
                        <textarea class="form-control" id="status_reason" name="reason" rows="3"
                                  placeholder="Reason for status change..."></textarea>
                    </div>
                    <div class="alert alert-warning" id="releaseWarning" style="display: none;">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Warning:</strong> Releasing numbers will permanently remove them from the system and cannot be undone.
                    </div>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        <strong>Selected Numbers:</strong> <span id="statusSelectedCount">0</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-exchange-alt"></i> Change Status
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bulk Billing Update Modal -->
<div class="modal fade" id="bulkBillingModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-dollar-sign"></i> Bulk Billing Update
                </h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="bulkBillingForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="billing_status">Billing Status</label>
                        <select class="form-control" id="billing_status" name="billing_status" required>
                            <option value="">Select Status...</option>
                            <option value="current">Current</option>
                            <option value="overdue">Overdue</option>
                            <option value="disputed">Disputed</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="billing_notes">Admin Notes</label>
                        <textarea class="form-control" id="billing_notes" name="notes" rows="3"
                                  placeholder="Notes about billing status change..."></textarea>
                    </div>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        <strong>Selected Numbers:</strong> <span id="billingSelectedCount">0</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Update Billing
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Export Modal -->
<div class="modal fade" id="exportModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-download"></i> Export Numbers
                </h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="exportForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="export_format">Export Format</label>
                        <select class="form-control" id="export_format" name="format" required>
                            <option value="csv">CSV</option>
                            <option value="excel">Excel (XLSX)</option>
                            <option value="json">JSON</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Include Additional Data</label>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="include_usage" 
                                   name="include_usage" value="1" checked>
                            <label class="form-check-label" for="include_usage">
                                Usage Statistics (30 days)
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="include_billing" 
                                   name="include_billing" value="1">
                            <label class="form-check-label" for="include_billing">
                                Billing Information & Notes
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="date_range">Date Range</label>
                        <select class="form-control" id="date_range" name="date_range">
                            <option value="7d">Last 7 days</option>
                            <option value="30d" selected>Last 30 days</option>
                            <option value="90d">Last 90 days</option>
                            <option value="all">All time</option>
                        </select>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        <strong>Numbers to Export:</strong> <span id="exportSelectedCount">0</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-download"></i> Generate Export
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Bulk operation form handlers
$(document).ready(function() {
    // Update selected counts when modals are shown
    $('#bulkWebhookModal, #bulkStatusModal, #bulkBillingModal, #exportModal').on('show.bs.modal', function() {
        const count = window.numberManagement.selectedNumbers.size;
        $(this).find('[id$="SelectedCount"]').text(count);
    });

    // Show/hide release warning
    $('#new_status').change(function() {
        if ($(this).val() === 'RELEASED') {
            $('#releaseWarning').show();
        } else {
            $('#releaseWarning').hide();
        }
    });

    // Bulk webhook form submission
    $('#bulkWebhookForm').submit(function(e) {
        e.preventDefault();
        performBulkOperation('update_webhook', {
            webhook_url: $('#webhook_url').val()
        });
    });

    // Bulk status form submission  
    $('#bulkStatusForm').submit(function(e) {
        e.preventDefault();
        
        const status = $('#new_status').val();
        if (status === 'RELEASED' && !confirm('Are you sure you want to release these numbers? This cannot be undone.')) {
            return;
        }

        performBulkOperation('update_status', {
            new_status: status,
            reason: $('#status_reason').val()
        });
    });

    // Bulk billing form submission
    $('#bulkBillingForm').submit(function(e) {
        e.preventDefault();
        performBulkBillingUpdate();
    });

    // Export form submission
    $('#exportForm').submit(function(e) {
        e.preventDefault();
        performBulkExport();
    });
});

async function performBulkOperation(action, additionalData = {}) {
    const selectedIds = Array.from(window.numberManagement.selectedNumbers);
    
    try {
        const requestData = {
            number_ids: selectedIds,
            action: action,
            ...additionalData
        };

        const response = await fetch('/admin/numbers/bulk-configure', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify(requestData)
        });

        const result = await response.json();

        if (result.success) {
            $('.modal').modal('hide');
            window.numberManagement.showNotification(result.message, 'success');
            window.numberManagement.updateTable();
            window.numberManagement.selectedNumbers.clear();
            window.numberManagement.updateBulkActions();
        } else {
            window.numberManagement.showNotification(result.error, 'error');
        }
    } catch (error) {
        console.error('Bulk operation failed:', error);
        window.numberManagement.showNotification('Bulk operation failed', 'error');
    }
}

async function performBulkBillingUpdate() {
    const selectedIds = Array.from(window.numberManagement.selectedNumbers);
    
    try {
        const response = await fetch('/admin/numbers/bulk-billing', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                number_ids: selectedIds,
                billing_status: $('#billing_status').val(),
                notes: $('#billing_notes').val()
            })
        });

        const result = await response.json();

        if (result.success) {
            $('#bulkBillingModal').modal('hide');
            window.numberManagement.showNotification(result.message, 'success');
            window.numberManagement.updateTable();
            window.numberManagement.selectedNumbers.clear();
            window.numberManagement.updateBulkActions();
        } else {
            window.numberManagement.showNotification(result.error, 'error');
        }
    } catch (error) {
        console.error('Billing update failed:', error);
        window.numberManagement.showNotification('Billing update failed', 'error');
    }
}

async function performBulkExport() {
    const selectedIds = Array.from(window.numberManagement.selectedNumbers);
    
    try {
        const params = new URLSearchParams({
            format: $('#export_format').val(),
            include_usage: $('#include_usage').is(':checked') ? '1' : '0',
            include_billing: $('#include_billing').is(':checked') ? '1' : '0',
            date_range: $('#date_range').val()
        });

        const response = await fetch('/admin/numbers/export?' + params, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                number_ids: selectedIds
            })
        });

        const result = await response.json();

        if (result.success) {
            $('#exportModal').modal('hide');
            window.numberManagement.showNotification('Export generated successfully', 'success');
            
            // In a real implementation, this would trigger a file download
            console.log('Export data:', result.data);
        } else {
            window.numberManagement.showNotification(result.error, 'error');
        }
    } catch (error) {
        console.error('Export failed:', error);
        window.numberManagement.showNotification('Export failed', 'error');
    }
}
</script>