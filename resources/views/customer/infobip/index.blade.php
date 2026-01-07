@extends('layouts.customer')

@section('title', 'My Infobip Numbers')

@section('extra-css')
    <link rel="stylesheet" href="{{asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css')}}">
    <link rel="stylesheet" href="{{asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css')}}">
    <link rel="stylesheet" href="{{asset('plugins/select2/css/select2.min.css')}}">
    <style>
        .capability-badge {
            font-size: 11px !important;
            font-weight: 400;
            padding: 3px 6px !important;
        }
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .stats-number {
            font-size: 2rem;
            font-weight: bold;
        }
        .number-card {
            transition: transform 0.2s;
        }
        .number-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
    </style>
@endsection

@section('content')
    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            
            <!-- Stats Overview -->
            <div class="row mb-4">
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3>{{$totalNumbers}}</h3>
                            <p>Total Numbers</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-phone"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3>{{$activeNumbers}}</h3>
                            <p>Active Numbers</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3>{{$currency}}{{number_format($monthlycost, 2)}}</h3>
                            <p>Monthly Cost</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-euro-sign"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-danger">
                        <div class="inner">
                            <h3>
                                <a href="{{route('customer.infobip.browse')}}" class="text-white">
                                    <i class="fas fa-plus"></i>
                                </a>
                            </h3>
                            <p>Add New Number</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <a href="{{route('customer.infobip.browse')}}" class="small-box-footer">
                            Browse Numbers <i class="fas fa-arrow-circle-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Numbers Table -->
            <div class="row">
                <div class="col-12">
                    <div class="card number-card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-list"></i>
                                My Infobip Numbers
                            </h3>
                            <div class="card-tools">
                                <button type="button" class="btn btn-primary btn-sm" onclick="refreshNumbers()">
                                    <i class="fas fa-sync"></i> Refresh
                                </button>
                                <a href="{{route('customer.infobip.browse')}}" class="btn btn-success btn-sm">
                                    <i class="fas fa-plus"></i> Add New Number
                                </a>
                            </div>
                        </div>
                        <div class="card-body">
                            @if($totalNumbers > 0)
                                <table id="numbersTable" class="table table-striped table-bordered dt-responsive nowrap">
                                    <thead>
                                        <tr>
                                            <th>Number</th>
                                            <th>Country</th>
                                            <th>Type</th>
                                            <th>Capabilities</th>
                                            <th>Cost</th>
                                            <th>Status</th>
                                            <th>Usage (30d)</th>
                                            <th>Purchased</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                </table>
                            @else
                                <div class="text-center py-5">
                                    <i class="fas fa-phone fa-3x text-muted mb-3"></i>
                                    <h4 class="text-muted">No Numbers Yet</h4>
                                    <p class="text-muted">You haven't purchased any Infobip numbers yet.</p>
                                    <a href="{{route('customer.infobip.browse')}}" class="btn btn-primary">
                                        <i class="fas fa-search"></i> Browse Available Numbers
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Number Configuration Modal -->
    <div class="modal fade" id="configureModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Configure Number</h4>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <form id="configureForm">
                    <div class="modal-body">
                        <input type="hidden" id="configure-number-id">
                        
                        <div class="form-group">
                            <label for="webhook_url">Webhook URL</label>
                            <input type="url" class="form-control" id="webhook_url" 
                                   placeholder="https://yourdomain.com/webhook">
                            <small class="form-text text-muted">
                                URL to receive delivery reports and inbound messages
                            </small>
                        </div>
                        
                        <div class="form-group">
                            <label for="forward_to">Forward To Number</label>
                            <input type="text" class="form-control" id="forward_to" 
                                   placeholder="+1234567890">
                            <small class="form-text text-muted">
                                Forward inbound messages to this number
                            </small>
                        </div>
                        
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="auto_reply">
                            <label class="form-check-label" for="auto_reply">
                                Enable Auto-Reply
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Configuration</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Analytics Modal -->
    <div class="modal fade" id="analyticsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Number Analytics</h4>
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
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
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

    <script>
        let numbersTable;

        $(document).ready(function() {
            @if($totalNumbers > 0)
            // Initialize DataTable
            numbersTable = $('#numbersTable').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                ajax: '{{route("customer.infobip.get-numbers")}}',
                columns: [
                    { data: 'number', name: 'number' },
                    { data: 'country', name: 'country' },
                    { data: 'type', name: 'type' },
                    { data: 'capabilities_formatted', name: 'capabilities', orderable: false },
                    { data: 'cost_formatted', name: 'monthly_cost' },
                    { data: 'status_badge', name: 'status' },
                    { data: 'usage_stats', name: 'usage_stats', orderable: false },
                    { data: 'purchased_date', name: 'created_at' },
                    { data: 'action', name: 'action', orderable: false, searchable: false }
                ],
                order: [[7, 'desc']]
            });
            @endif

            // Configure form submission
            $('#configureForm').on('submit', function(e) {
                e.preventDefault();
                
                const numberId = $('#configure-number-id').val();
                const formData = {
                    webhook_url: $('#webhook_url').val(),
                    forward_to: $('#forward_to').val(),
                    auto_reply: $('#auto_reply').is(':checked')
                };

                $.post(`/customer/infobip/numbers/${numberId}/configure`, formData)
                    .done(function(response) {
                        if (response.success) {
                            $('#configureModal').modal('hide');
                            toastr.success(response.message);
                            if (numbersTable) numbersTable.ajax.reload();
                        } else {
                            toastr.error(response.message);
                        }
                    })
                    .fail(function() {
                        toastr.error('Configuration failed. Please try again.');
                    });
            });
        });

        function configureNumber(id) {
            $('#configure-number-id').val(id);
            $('#configureModal').modal('show');
        }

        function viewAnalytics(id) {
            $('#analyticsModal').modal('show');
            
            $.get(`/customer/infobip/numbers/${id}/analytics`)
                .done(function(response) {
                    if (response.success) {
                        const data = response.data;
                        let content = `
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="info-box">
                                        <span class="info-box-icon bg-info"><i class="fas fa-envelope"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Messages Sent</span>
                                            <span class="info-box-number">${data.sent_count || 0}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="info-box">
                                        <span class="info-box-icon bg-success"><i class="fas fa-check"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Delivered</span>
                                            <span class="info-box-number">${data.delivered_count || 0}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="info-box">
                                        <span class="info-box-icon bg-warning"><i class="fas fa-euro-sign"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Total Cost</span>
                                            <span class="info-box-number">€${data.total_cost || '0.00'}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                        $('#analytics-content').html(content);
                    } else {
                        $('#analytics-content').html('<div class="alert alert-danger">Failed to load analytics</div>');
                    }
                })
                .fail(function() {
                    $('#analytics-content').html('<div class="alert alert-danger">Failed to load analytics</div>');
                });
        }

        function releaseNumber(id) {
            if (confirm('Are you sure you want to release this number? This action cannot be undone.')) {
                $.post(`/customer/infobip/numbers/${id}/release`)
                    .done(function(response) {
                        if (response.success) {
                            toastr.success(response.message);
                            if (numbersTable) numbersTable.ajax.reload();
                            setTimeout(() => location.reload(), 2000);
                        } else {
                            toastr.error(response.message);
                        }
                    })
                    .fail(function() {
                        toastr.error('Failed to release number. Please try again.');
                    });
            }
        }

        function refreshNumbers() {
            if (numbersTable) {
                numbersTable.ajax.reload();
                toastr.info('Numbers refreshed');
            } else {
                location.reload();
            }
        }
    </script>
@endsection