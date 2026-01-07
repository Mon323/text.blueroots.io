@extends('admin.layout.app')

@section('title')
    {{ $page_title }}
@endsection

@push('css')
<style>
    .alert-config-card {
        border: 1px solid #e3e6f0;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 20px;
        background: white;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        transition: all 0.3s ease;
    }
    .alert-config-card:hover {
        border-color: #5a5c69;
        box-shadow: 0 6px 20px rgba(0,0,0,0.1);
    }
    .alert-config-card.inactive {
        opacity: 0.6;
        background: #f8f9fa;
    }
    .threshold-input {
        width: 120px;
        display: inline-block;
    }
    .notification-badges {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        margin-top: 10px;
    }
    .notification-badge {
        padding: 4px 8px;
        border-radius: 15px;
        font-size: 0.75rem;
        font-weight: 500;
    }
    .form-section {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        border: 1px solid #dee2e6;
    }
    .section-title {
        color: #495057;
        font-weight: 600;
        margin-bottom: 15px;
        padding-bottom: 8px;
        border-bottom: 2px solid #e9ecef;
    }
    .metric-preview {
        background: #e3f2fd;
        padding: 10px;
        border-radius: 5px;
        margin-top: 10px;
        border-left: 4px solid #2196f3;
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-bell"></i> Configure System Alerts
        </h1>
        <div>
            <a href="{{ route('admin.system.health.dashboard') }}" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
            <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#newAlertModal">
                <i class="fas fa-plus"></i> New Alert
            </button>
        </div>
    </div>

    <!-- Alert Configuration Cards -->
    <div class="row">
        <div class="col-12">
            @if(count($alert_configurations) === 0)
                <div class="card shadow">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-bell-slash fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">No Alert Configurations</h4>
                        <p class="text-muted">Get started by creating your first alert configuration to monitor system health.</p>
                        <button class="btn btn-primary" data-toggle="modal" data-target="#newAlertModal">
                            <i class="fas fa-plus"></i> Create First Alert
                        </button>
                    </div>
                </div>
            @else
                @foreach($alert_configurations as $config)
                    <div class="alert-config-card {{ $config->is_active ? '' : 'inactive' }}">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="d-flex align-items-center mb-2">
                                    <h5 class="mb-0 mr-3">{{ $config->alert_name }}</h5>
                                    <span class="badge badge-{{ $config->is_active ? 'success' : 'secondary' }}">
                                        {{ $config->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </div>
                                
                                <div class="mb-2">
                                    <strong>Metric:</strong> {{ $metric_types[$config->metric_type] ?? $config->metric_type }}
                                    @if($config->component)
                                        <small class="text-muted">({{ $config->component }})</small>
                                    @endif
                                </div>
                                
                                <div class="mb-2">
                                    <strong>Thresholds:</strong>
                                    <span class="text-warning">Warning: {{ $config->warning_threshold }}</span> |
                                    <span class="text-danger">Critical: {{ $config->critical_threshold }}</span>
                                </div>

                                <div class="mb-2">
                                    <strong>Check Interval:</strong> {{ $config->check_interval }}s
                                    @if($config->escalation_delay)
                                        | <strong>Escalation:</strong> {{ $config->escalation_delay }}s
                                    @endif
                                </div>
                                
                                @if($config->description)
                                    <p class="text-muted mb-2">{{ $config->description }}</p>
                                @endif
                                
                                <div class="notification-badges">
                                    @foreach($config->notification_channels as $channel)
                                        <span class="notification-badge badge-primary">{{ $notification_channels[$channel] ?? $channel }}</span>
                                    @endforeach
                                </div>
                            </div>
                            
                            <div class="col-md-4 text-right">
                                <div class="mb-2">
                                    <small class="text-muted">Unresolved Alerts</small><br>
                                    <strong class="text-danger">{{ $config->getUnresolvedAlertsCount() }}</strong>
                                </div>
                                
                                <div class="btn-group" role="group">
                                    <button class="btn btn-sm btn-outline-primary edit-alert-btn" 
                                            data-config="{{ json_encode($config) }}">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-{{ $config->is_active ? 'warning' : 'success' }} toggle-alert-btn"
                                            data-id="{{ $config->id }}"
                                            data-active="{{ $config->is_active }}">
                                        <i class="fas fa-{{ $config->is_active ? 'pause' : 'play' }}"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger delete-alert-btn"
                                            data-id="{{ $config->id }}"
                                            data-name="{{ $config->alert_name }}">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</div>

<!-- New Alert Modal -->
<div class="modal fade" id="newAlertModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create New Alert Configuration</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="newAlertForm">
                <div class="modal-body">
                    <!-- Basic Configuration -->
                    <div class="form-section">
                        <h6 class="section-title">Basic Configuration</h6>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="alert_name">Alert Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="alert_name" name="alert_name" 
                                           placeholder="e.g., High CPU Usage Alert" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="metric_type">Metric Type <span class="text-danger">*</span></label>
                                    <select class="form-control" id="metric_type" name="metric_type" required>
                                        <option value="">Select metric type...</option>
                                        @foreach($metric_types as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="component">Component (optional)</label>
                                    <input type="text" class="form-control" id="component" name="component"
                                           placeholder="e.g., response_time, usage, depth">
                                    <small class="form-text text-muted">Specific component to monitor within the metric type</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="check_interval">Check Interval (seconds) <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="check_interval" name="check_interval"
                                           value="30" min="10" max="3600" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Thresholds -->
                    <div class="form-section">
                        <h6 class="section-title">Alert Thresholds</h6>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="warning_threshold">Warning Threshold <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="warning_threshold" name="warning_threshold"
                                           step="0.01" min="0" required>
                                    <small class="form-text text-muted">Value that triggers a warning alert</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="critical_threshold">Critical Threshold <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="critical_threshold" name="critical_threshold"
                                           step="0.01" min="0" required>
                                    <small class="form-text text-muted">Value that triggers a critical alert</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="metric-preview" id="thresholdPreview" style="display: none;">
                            <strong>Preview:</strong> <span id="previewText"></span>
                        </div>
                    </div>

                    <!-- Notification Settings -->
                    <div class="form-section">
                        <h6 class="section-title">Notification Settings</h6>
                        
                        <div class="form-group">
                            <label>Notification Channels <span class="text-danger">*</span></label>
                            <div class="row">
                                @foreach($notification_channels as $key => $label)
                                    <div class="col-md-3">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input" 
                                                   id="channel_{{ $key }}" name="notification_channels[]" value="{{ $key }}">
                                            <label class="custom-control-label" for="channel_{{ $key }}">{{ $label }}</label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="escalation_delay">Escalation Delay (minutes)</label>
                                    <input type="number" class="form-control" id="escalation_delay" name="escalation_delay"
                                           placeholder="15" min="1" max="1440">
                                    <small class="form-text text-muted">Minutes before escalating unacknowledged alerts</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Escalation Channels</label>
                                    <div class="row">
                                        @foreach($notification_channels as $key => $label)
                                            <div class="col-md-6">
                                                <div class="custom-control custom-checkbox">
                                                    <input type="checkbox" class="custom-control-input" 
                                                           id="escalation_{{ $key }}" name="escalation_channels[]" value="{{ $key }}">
                                                    <label class="custom-control-label" for="escalation_{{ $key }}">{{ $label }}</label>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"
                                  placeholder="Describe what this alert monitors and why it's important..."></textarea>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Create Alert
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Alert Modal -->
<div class="modal fade" id="editAlertModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Alert Configuration</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editAlertForm">
                <input type="hidden" id="edit_alert_id" name="alert_id">
                <div class="modal-body">
                    <!-- Same form structure as new alert, but pre-populated -->
                    <div class="form-section">
                        <h6 class="section-title">Threshold Configuration</h6>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="edit_warning_threshold">Warning Threshold <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="edit_warning_threshold" 
                                           name="warning_threshold" step="0.01" min="0" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="edit_critical_threshold">Critical Threshold <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="edit_critical_threshold" 
                                           name="critical_threshold" step="0.01" min="0" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h6 class="section-title">Notification Settings</h6>
                        
                        <div class="form-group">
                            <label>Notification Channels <span class="text-danger">*</span></label>
                            <div class="row" id="editNotificationChannels">
                                <!-- Will be populated dynamically -->
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="edit_check_interval">Check Interval (seconds) <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="edit_check_interval" 
                                           name="check_interval" min="10" max="3600" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="edit_escalation_delay">Escalation Delay (minutes)</label>
                                    <input type="number" class="form-control" id="edit_escalation_delay" 
                                           name="escalation_delay" min="1" max="1440">
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="edit_is_active" name="is_active" value="1">
                                <label class="custom-control-label" for="edit_is_active">Active</label>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="edit_description">Description</label>
                        <textarea class="form-control" id="edit_description" name="description" rows="3"></textarea>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Alert
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
class AlertConfigurationManager {
    constructor() {
        this.bindEvents();
        this.setupThresholdPreview();
    }

    bindEvents() {
        // New alert form submission
        document.getElementById('newAlertForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.createAlert();
        });

        // Edit alert form submission
        document.getElementById('editAlertForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.updateAlert();
        });

        // Edit alert buttons
        document.querySelectorAll('.edit-alert-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const config = JSON.parse(e.target.closest('.edit-alert-btn').dataset.config);
                this.showEditModal(config);
            });
        });

        // Toggle alert buttons
        document.querySelectorAll('.toggle-alert-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const id = e.target.closest('.toggle-alert-btn').dataset.id;
                const isActive = e.target.closest('.toggle-alert-btn').dataset.active === '1';
                this.toggleAlert(id, !isActive);
            });
        });

        // Delete alert buttons
        document.querySelectorAll('.delete-alert-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const id = e.target.closest('.delete-alert-btn').dataset.id;
                const name = e.target.closest('.delete-alert-btn').dataset.name;
                this.confirmDeleteAlert(id, name);
            });
        });
    }

    setupThresholdPreview() {
        const metricSelect = document.getElementById('metric_type');
        const warningInput = document.getElementById('warning_threshold');
        const criticalInput = document.getElementById('critical_threshold');

        const updatePreview = () => {
            const metric = metricSelect.value;
            const warning = warningInput.value;
            const critical = criticalInput.value;

            if (metric && (warning || critical)) {
                document.getElementById('thresholdPreview').style.display = 'block';
                document.getElementById('previewText').textContent = 
                    `${metric} - Warning at ${warning || 'N/A'}, Critical at ${critical || 'N/A'}`;
            } else {
                document.getElementById('thresholdPreview').style.display = 'none';
            }
        };

        metricSelect.addEventListener('change', updatePreview);
        warningInput.addEventListener('input', updatePreview);
        criticalInput.addEventListener('input', updatePreview);
    }

    async createAlert() {
        try {
            const formData = new FormData(document.getElementById('newAlertForm'));
            
            // Convert FormData to regular object for JSON
            const data = {};
            for (let [key, value] of formData.entries()) {
                if (key.endsWith('[]')) {
                    const arrayKey = key.slice(0, -2);
                    data[arrayKey] = data[arrayKey] || [];
                    data[arrayKey].push(value);
                } else {
                    data[key] = value;
                }
            }

            // Convert escalation_delay to seconds
            if (data.escalation_delay) {
                data.escalation_delay = data.escalation_delay * 60;
            }

            const response = await fetch('/admin/system/alerts/configure', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (result.success) {
                $('#newAlertModal').modal('hide');
                this.showNotification(result.message, 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                this.showNotification(result.error, 'error');
            }
        } catch (error) {
            console.error('Failed to create alert:', error);
            this.showNotification('Failed to create alert', 'error');
        }
    }

    showEditModal(config) {
        // Populate form fields
        document.getElementById('edit_alert_id').value = config.id;
        document.getElementById('edit_warning_threshold').value = config.warning_threshold;
        document.getElementById('edit_critical_threshold').value = config.critical_threshold;
        document.getElementById('edit_check_interval').value = config.check_interval;
        document.getElementById('edit_escalation_delay').value = config.escalation_delay ? config.escalation_delay / 60 : '';
        document.getElementById('edit_description').value = config.description || '';
        document.getElementById('edit_is_active').checked = config.is_active;

        // Populate notification channels
        const channelsContainer = document.getElementById('editNotificationChannels');
        channelsContainer.innerHTML = '';

        @foreach($notification_channels as $key => $label)
            const isChecked = config.notification_channels.includes('{{ $key }}') ? 'checked' : '';
            channelsContainer.innerHTML += `
                <div class="col-md-3">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" 
                               id="edit_channel_{{ $key }}" name="notification_channels[]" value="{{ $key }}" ${isChecked}>
                        <label class="custom-control-label" for="edit_channel_{{ $key }}">{{ $label }}</label>
                    </div>
                </div>
            `;
        @endforeach

        $('#editAlertModal').modal('show');
    }

    async updateAlert() {
        try {
            const formData = new FormData(document.getElementById('editAlertForm'));
            const alertId = formData.get('alert_id');
            
            // Convert FormData to regular object for JSON
            const data = {};
            for (let [key, value] of formData.entries()) {
                if (key === 'alert_id') continue; // Skip alert_id from data
                
                if (key.endsWith('[]')) {
                    const arrayKey = key.slice(0, -2);
                    data[arrayKey] = data[arrayKey] || [];
                    data[arrayKey].push(value);
                } else {
                    data[key] = value === 'on' ? true : value; // Handle checkbox values
                }
            }

            // Convert escalation_delay to seconds
            if (data.escalation_delay) {
                data.escalation_delay = data.escalation_delay * 60;
            }

            const response = await fetch(`/admin/system/alerts/${alertId}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (result.success) {
                $('#editAlertModal').modal('hide');
                this.showNotification(result.message, 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                this.showNotification(result.error, 'error');
            }
        } catch (error) {
            console.error('Failed to update alert:', error);
            this.showNotification('Failed to update alert', 'error');
        }
    }

    async toggleAlert(id, activate) {
        try {
            const response = await fetch(`/admin/system/alerts/${id}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ is_active: activate })
            });

            const result = await response.json();

            if (result.success) {
                this.showNotification(
                    `Alert ${activate ? 'activated' : 'deactivated'} successfully`, 
                    'success'
                );
                setTimeout(() => location.reload(), 1000);
            } else {
                this.showNotification(result.error, 'error');
            }
        } catch (error) {
            console.error('Failed to toggle alert:', error);
            this.showNotification('Failed to toggle alert', 'error');
        }
    }

    confirmDeleteAlert(id, name) {
        if (confirm(`Are you sure you want to delete the alert "${name}"? This action cannot be undone.`)) {
            this.deleteAlert(id);
        }
    }

    async deleteAlert(id) {
        try {
            const response = await fetch(`/admin/system/alerts/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const result = await response.json();

            if (result.success) {
                this.showNotification(result.message, 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                this.showNotification(result.error, 'error');
            }
        } catch (error) {
            console.error('Failed to delete alert:', error);
            this.showNotification('Failed to delete alert', 'error');
        }
    }

    showNotification(message, type = 'info') {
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

// Initialize when page loads
document.addEventListener('DOMContentLoaded', function() {
    new AlertConfigurationManager();
});
</script>
@endpush