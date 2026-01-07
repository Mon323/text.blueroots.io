@extends('layouts.customer')

@section('title', 'Campaign Responses')

@section('extra-css')
    <link rel="stylesheet" href="{{asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css')}}">
    <link rel="stylesheet" href="{{asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css')}}">
    <link rel="stylesheet" href="{{asset('plugins/select2/css/select2.min.css')}}">
    <style>
        .response-stats {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .message-preview {
            max-width: 300px;
            word-wrap: break-word;
        }
        
        .filter-panel {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .bulk-actions {
            background: #fff;
            padding: 10px 15px;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            margin-bottom: 15px;
            display: none;
        }
        
        .bulk-actions.show {
            display: block;
        }
        
        .priority-high { color: #dc3545; }
        .priority-medium { color: #ffc107; }
        .priority-low { color: #17a2b8; }
        
        .conversation-panel {
            max-height: 500px;
            overflow-y: auto;
        }
        
        .message-bubble {
            max-width: 80%;
            margin-bottom: 10px;
            padding: 10px 15px;
            border-radius: 15px;
        }
        
        .message-inbound {
            background: #e3f2fd;
            margin-left: auto;
            text-align: right;
        }
        
        .message-outbound {
            background: #f3e5f5;
            margin-right: auto;
            text-align: left;
        }
        
        .quick-reply-templates {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-bottom: 10px;
        }
        
        .quick-reply-btn {
            font-size: 12px;
            padding: 4px 8px;
        }
    </style>
@endsection

@section('content')
    <section class="content">
        <div class="container-fluid">
            
            <!-- Response Statistics -->
            <div class="row">
                <div class="col-md-3">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3>{{$totalResponses}}</h3>
                            <p>Total Responses</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-comments"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3>{{$unreadResponses}}</h3>
                            <p>Unread Responses</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3>{{$avgResponseRate}}%</h3>
                            <p>Avg Response Rate</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="small-box bg-primary">
                        <div class="inner">
                            <h3>{{$campaigns->count()}}</h3>
                            <p>Active Campaigns</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-bullhorn"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Filter Panel -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-filter"></i> Response Filters</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-tool" data-card-widget="collapse">
                            <i class="fas fa-minus"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <form id="filter-form">
                        <div class="row">
                            <div class="col-md-3">
                                <label>Campaign</label>
                                <select class="form-control" id="campaign-filter">
                                    <option value="">All Campaigns</option>
                                    @foreach($allCampaigns as $campaign)
                                        <option value="{{$campaign->id}}" {{$filters['campaign_id'] == $campaign->id ? 'selected' : ''}}>
                                            {{$campaign->title}}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label>Date Range</label>
                                <select class="form-control" id="date-range-filter">
                                    <option value="7" {{$filters['date_range'] == '7' ? 'selected' : ''}}>Last 7 days</option>
                                    <option value="30" {{$filters['date_range'] == '30' ? 'selected' : ''}}>Last 30 days</option>
                                    <option value="90" {{$filters['date_range'] == '90' ? 'selected' : ''}}>Last 90 days</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label>Engagement Level</label>
                                <select class="form-control" id="engagement-filter">
                                    <option value="">All Levels</option>
                                    <option value="high" {{$filters['engagement_level'] == 'high' ? 'selected' : ''}}>High</option>
                                    <option value="medium" {{$filters['engagement_level'] == 'medium' ? 'selected' : ''}}>Medium</option>
                                    <option value="low" {{$filters['engagement_level'] == 'low' ? 'selected' : ''}}>Low</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label>Search Keyword</label>
                                <input type="text" class="form-control" id="keyword-filter" placeholder="Search in messages..." value="{{$filters['keyword']}}">
                            </div>
                            <div class="col-md-2">
                                <label>&nbsp;</label>
                                <div>
                                    <button type="button" class="btn btn-primary btn-block" onclick="applyFilters()">
                                        <i class="fas fa-search"></i> Apply Filters
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Bulk Actions Panel -->
            <div class="bulk-actions" id="bulk-actions">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <span id="selected-count">0</span> responses selected
                    </div>
                    <div class="col-md-6 text-right">
                        <button type="button" class="btn btn-sm btn-success mr-2" onclick="bulkAction('mark_read')">
                            <i class="fas fa-check"></i> Mark Read
                        </button>
                        <button type="button" class="btn btn-sm btn-warning mr-2" onclick="bulkAction('mark_unread')">
                            <i class="fas fa-eye-slash"></i> Mark Unread
                        </button>
                        <button type="button" class="btn btn-sm btn-info mr-2" onclick="bulkAction('export')">
                            <i class="fas fa-download"></i> Export
                        </button>
                        <button type="button" class="btn btn-sm btn-secondary" onclick="clearSelection()">
                            <i class="fas fa-times"></i> Clear
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Responses Table -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-list"></i>
                        Campaign Responses
                    </h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-primary btn-sm" onclick="refreshResponses()">
                            <i class="fas fa-sync"></i> Refresh
                        </button>
                        <button type="button" class="btn btn-success btn-sm" onclick="showAnalytics()">
                            <i class="fas fa-chart-bar"></i> Analytics
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <table id="responses-table" class="table table-striped table-bordered dt-responsive nowrap">
                        <thead>
                            <tr>
                                <th><input type="checkbox" id="select-all"></th>
                                <th>Campaign</th>
                                <th>Phone Number</th>
                                <th>Message Preview</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Received</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <!-- Response Detail Modal -->
    <div class="modal fade" id="response-detail-modal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Response Details</h4>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div id="response-details">
                        <!-- Response details will be loaded here -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-success" onclick="showReplyForm()">
                        <i class="fas fa-reply"></i> Reply
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Reply Modal -->
    <div class="modal fade" id="reply-modal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Reply to Response</h4>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <form id="reply-form">
                    <div class="modal-body">
                        <input type="hidden" id="reply-phone-number">
                        
                        <div class="quick-reply-templates">
                            <button type="button" class="btn btn-sm btn-outline-primary quick-reply-btn" onclick="insertQuickReply('Thank you for your response!')">
                                Thank you
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary quick-reply-btn" onclick="insertQuickReply('We will get back to you soon.')">
                                Will respond
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary quick-reply-btn" onclick="insertQuickReply('Please provide more details.')">
                                More details
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary quick-reply-btn" onclick="insertQuickReply('Reply STOP to unsubscribe.')">
                                Unsubscribe info
                            </button>
                        </div>
                        
                        <div class="form-group">
                            <label>Reply Message</label>
                            <textarea class="form-control" id="reply-message" rows="4" maxlength="1600" 
                                      placeholder="Type your reply message..."></textarea>
                            <small class="text-muted">
                                <span id="char-count">0</span>/1600 characters
                            </small>
                        </div>
                        
                        <div class="form-group">
                            <label>Attach Media (Optional)</label>
                            <input type="file" class="form-control-file" id="reply-media" accept="image/*,video/*">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-paper-plane"></i> Send Reply
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Analytics Modal -->
    <div class="modal fade" id="analytics-modal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Response Analytics</h4>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div id="analytics-content">
                        <div class="text-center py-3">
                            <i class="fas fa-spinner fa-spin fa-2x"></i>
                            <p class="mt-2">Loading analytics...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('extra-scripts')
    <script src="{{asset('plugins/datatables/jquery.dataTables.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-responsive/js/dataTables.responsive.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-responsive/js/responsive.bootstrap4.min.js')}}"></script>
    <script src="{{asset('plugins/select2/js/select2.full.min.js')}}"></script>

    <script>
        let responsesTable;
        let selectedResponses = [];
        
        $(document).ready(function() {
            // Initialize DataTable
            initializeDataTable();
            
            // Initialize Select2
            $('#campaign-filter, #engagement-filter').select2();
            
            // Character counter for reply
            $('#reply-message').on('input', function() {
                $('#char-count').text($(this).val().length);
            });
            
            // Reply form submission
            $('#reply-form').on('submit', function(e) {
                e.preventDefault();
                sendReply();
            });
            
            // Initialize tooltips
            $('[data-toggle="tooltip"]').tooltip();
        });
        
        function initializeDataTable() {
            responsesTable = $('#responses-table').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                ajax: {
                    url: '{{route("customer.campaign.responses.data")}}',
                    data: function(d) {
                        d.campaign_id = $('#campaign-filter').val();
                        d.date_range = $('#date-range-filter').val();
                        d.engagement_level = $('#engagement-filter').val();
                        d.keyword = $('#keyword-filter').val();
                    }
                },
                columns: [
                    { 
                        data: 'checkbox',
                        name: 'checkbox',
                        orderable: false,
                        searchable: false,
                        width: '30px'
                    },
                    { data: 'campaign_title', name: 'campaign.title' },
                    { data: 'phone_formatted', name: 'phone_number' },
                    { data: 'message_preview', name: 'message_text' },
                    { data: 'priority', name: 'priority', orderable: false },
                    { data: 'status_badge', name: 'is_read' },
                    { data: 'received_time', name: 'created_at' },
                    { 
                        data: 'actions',
                        name: 'actions',
                        orderable: false,
                        searchable: false
                    }
                ],
                order: [[6, 'desc']],
                drawCallback: function() {
                    // Initialize tooltips for new rows
                    $('[data-toggle="tooltip"]').tooltip();
                    
                    // Update selection
                    updateBulkActions();
                }
            });
        }
        
        function applyFilters() {
            responsesTable.ajax.reload();
        }
        
        function refreshResponses() {
            responsesTable.ajax.reload();
            toastr.info('Responses refreshed');
        }
        
        // Selection handling
        $(document).on('change', '#select-all', function() {
            const isChecked = $(this).is(':checked');
            $('.response-checkbox').prop('checked', isChecked);
            updateBulkActions();
        });
        
        $(document).on('change', '.response-checkbox', function() {
            updateBulkActions();
        });
        
        function updateBulkActions() {
            const selected = $('.response-checkbox:checked').length;
            
            if (selected > 0) {
                $('#bulk-actions').addClass('show');
                $('#selected-count').text(selected);
                selectedResponses = $('.response-checkbox:checked').map(function() {
                    return parseInt($(this).val());
                }).get();
            } else {
                $('#bulk-actions').removeClass('show');
                selectedResponses = [];
            }
            
            // Update select-all checkbox state
            const total = $('.response-checkbox').length;
            $('#select-all').prop('indeterminate', selected > 0 && selected < total);
            $('#select-all').prop('checked', selected === total && total > 0);
        }
        
        function clearSelection() {
            $('.response-checkbox, #select-all').prop('checked', false);
            updateBulkActions();
        }
        
        function bulkAction(action) {
            if (selectedResponses.length === 0) {
                toastr.warning('Please select responses first');
                return;
            }
            
            const actionLabels = {
                'mark_read': 'mark as read',
                'mark_unread': 'mark as unread',
                'export': 'export'
            };
            
            if (action === 'export') {
                exportResponses();
                return;
            }
            
            if (confirm(`Are you sure you want to ${actionLabels[action]} ${selectedResponses.length} responses?`)) {
                $.post('{{route("customer.campaign.responses.bulk")}}', {
                    action: action,
                    response_ids: selectedResponses,
                    _token: '{{csrf_token()}}'
                })
                .done(function(response) {
                    if (response.success) {
                        toastr.success(response.message);
                        refreshResponses();
                        clearSelection();
                    } else {
                        toastr.error(response.message);
                    }
                })
                .fail(function() {
                    toastr.error('Bulk action failed');
                });
            }
        }
        
        function exportResponses() {
            const params = new URLSearchParams({
                campaign_id: $('#campaign-filter').val(),
                date_range: $('#date-range-filter').val(),
                engagement_level: $('#engagement-filter').val(),
                keyword: $('#keyword-filter').val()
            });
            
            window.location.href = '{{route("customer.campaign.responses.export")}}?' + params.toString();
            toastr.info('Export started...');
        }
        
        function viewResponse(id) {
            $.get(`/customer/campaign/responses/${id}`)
                .done(function(response) {
                    if (response.success) {
                        displayResponseDetails(response);
                        $('#response-detail-modal').modal('show');
                    } else {
                        toastr.error('Failed to load response details');
                    }
                })
                .fail(function() {
                    toastr.error('Failed to load response details');
                });
        }
        
        function displayResponseDetails(data) {
            const response = data.response;
            const conversation = data.conversation;
            const campaignContext = data.campaign_context;
            
            let html = `
                <div class="row">
                    <div class="col-md-6">
                        <h6>Response Information</h6>
                        <table class="table table-sm">
                            <tr><td><strong>Phone:</strong></td><td>${response.phone_number}</td></tr>
                            <tr><td><strong>Received:</strong></td><td>${new Date(response.created_at).toLocaleString()}</td></tr>
                            <tr><td><strong>Status:</strong></td><td><span class="badge badge-${response.is_read ? 'success' : 'warning'}">${response.is_read ? 'Read' : 'Unread'}</span></td></tr>
                        </table>
                        
                        ${campaignContext ? `
                        <h6>Campaign Context</h6>
                        <table class="table table-sm">
                            <tr><td><strong>Campaign:</strong></td><td>${campaignContext.campaign_title}</td></tr>
                            <tr><td><strong>Status:</strong></td><td><span class="badge badge-primary">${campaignContext.campaign_status}</span></td></tr>
                        </table>
                        ` : ''}
                    </div>
                    <div class="col-md-6">
                        <h6>Message</h6>
                        <div class="border rounded p-3" style="background: #f8f9fa;">
                            ${response.message_text}
                        </div>
                    </div>
                </div>
                
                <hr>
                
                <div class="conversation-panel">
                    <h6>Conversation History</h6>
            `;
            
            if (conversation.conversation && conversation.conversation.length > 0) {
                conversation.conversation.forEach(function(msg) {
                    const isInbound = msg.direction === 'inbound';
                    html += `
                        <div class="message-bubble message-${msg.direction}">
                            <div class="message-content">${msg.message_text}</div>
                            <small class="text-muted">${new Date(msg.timestamp).toLocaleString()}</small>
                        </div>
                    `;
                });
            } else {
                html += '<p class="text-muted">No conversation history available.</p>';
            }
            
            html += '</div>';
            
            $('#response-details').html(html);
        }
        
        function replyToResponse(phoneNumber) {
            $('#reply-phone-number').val(phoneNumber);
            $('#reply-message').val('').trigger('input');
            $('#reply-media').val('');
            $('#reply-modal').modal('show');
        }
        
        function showReplyForm() {
            const phoneNumber = $('#response-details').find('td:contains("Phone:")').next().text();
            replyToResponse(phoneNumber);
            $('#response-detail-modal').modal('hide');
        }
        
        function insertQuickReply(text) {
            $('#reply-message').val(text).trigger('input');
        }
        
        function sendReply() {
            const phoneNumber = $('#reply-phone-number').val();
            const message = $('#reply-message').val();
            
            if (!message.trim()) {
                toastr.warning('Please enter a reply message');
                return;
            }
            
            // Disable form while sending
            $('#reply-form button[type="submit"]').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Sending...');
            
            $.post('{{route("customer.campaign.responses.reply")}}', {
                phone_number: phoneNumber,
                message: message,
                _token: '{{csrf_token()}}'
            })
            .done(function(response) {
                if (response.success) {
                    toastr.success('Reply sent successfully');
                    $('#reply-modal').modal('hide');
                    refreshResponses();
                } else {
                    toastr.error(response.message);
                }
            })
            .fail(function() {
                toastr.error('Failed to send reply');
            })
            .always(function() {
                $('#reply-form button[type="submit"]').prop('disabled', false).html('<i class="fas fa-paper-plane"></i> Send Reply');
            });
        }
        
        function showAnalytics() {
            $('#analytics-modal').modal('show');
            
            const campaignId = $('#campaign-filter').val();
            const url = campaignId ? 
                `/customer/campaign/responses/analytics?campaign_id=${campaignId}` : 
                '/customer/campaign/responses/analytics';
            
            $.get(url)
                .done(function(response) {
                    if (response.success) {
                        displayAnalytics(response.data);
                    } else {
                        $('#analytics-content').html('<div class="alert alert-danger">Failed to load analytics</div>');
                    }
                })
                .fail(function() {
                    $('#analytics-content').html('<div class="alert alert-danger">Failed to load analytics</div>');
                });
        }
        
        function displayAnalytics(data) {
            let html = '<div class="row">';
            
            if (data.overview) {
                html += `
                    <div class="col-md-12">
                        <h5>Top Performing Campaigns</h5>
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Campaign</th>
                                    <th>Response Rate</th>
                                    <th>Responses</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                `;
                
                data.overview.campaigns.forEach(function(campaign) {
                    html += `
                        <tr>
                            <td>${campaign.title}</td>
                            <td>${campaign.response_rate}%</td>
                            <td>${campaign.response_count}</td>
                            <td><span class="badge badge-primary">${campaign.status}</span></td>
                        </tr>
                    `;
                });
                
                html += '</tbody></table></div>';
            }
            
            html += '</div>';
            
            $('#analytics-content').html(html);
        }
        
        function markRead(id) {
            updateResponseStatus(id, 'read');
        }
        
        function markUnread(id) {
            updateResponseStatus(id, 'unread');
        }
        
        function updateResponseStatus(id, action) {
            const url = action === 'read' ? 
                `/customer/campaign/responses/${id}/mark-read` : 
                `/customer/campaign/responses/${id}/mark-unread`;
            
            $.post(url, { _token: '{{csrf_token()}}' })
                .done(function(response) {
                    if (response.success) {
                        toastr.success(response.message);
                        refreshResponses();
                    } else {
                        toastr.error(response.message);
                    }
                })
                .fail(function() {
                    toastr.error('Failed to update status');
                });
        }
        
        function viewConversation(phoneNumber) {
            // This would open a full conversation view
            // For now, we'll just show a simple alert
            toastr.info(`Opening conversation with ${phoneNumber}...`);
        }
    </script>
@endsection