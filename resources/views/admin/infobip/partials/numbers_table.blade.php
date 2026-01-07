<div class="table-responsive">
    <table class="table table-hover">
        <thead>
            <tr>
                <th width="40">
                    <input type="checkbox" id="selectAll" class="form-check-input">
                </th>
                <th>Phone Number</th>
                <th>Customer</th>
                <th>Country</th>
                <th>Status</th>
                <th>Monthly Cost</th>
                <th>Utilization</th>
                <th>Last Review</th>
                <th width="120">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($numbers as $number)
                <tr>
                    <td>
                        <input type="checkbox" class="number-checkbox form-check-input" 
                               value="{{ $number->id }}">
                    </td>
                    <td>
                        <div class="d-flex align-items-center">
                            <strong>{{ $number->phone_number }}</strong>
                            @if($number->webhook_url)
                                <i class="fas fa-link text-success ml-2" title="Webhook configured"></i>
                            @endif
                        </div>
                        <small class="text-muted">ID: {{ $number->infobip_number_id ?? 'N/A' }}</small>
                    </td>
                    <td>
                        @if($number->customer)
                            <div>
                                <strong>{{ $number->customer->name }}</strong>
                                @if($number->customer->company)
                                    <br><small class="text-muted">{{ $number->customer->company }}</small>
                                @endif
                            </div>
                        @else
                            <span class="text-muted">No Customer</span>
                        @endif
                    </td>
                    <td>
                        <span class="badge badge-secondary">{{ $number->country_code }}</span>
                    </td>
                    <td>
                        <span class="number-status status-{{ $number->status }}">
                            {{ $number->status }}
                        </span>
                        @if($number->billing_status && $number->billing_status !== 'current')
                            <br><small class="text-warning">{{ ucfirst($number->billing_status) }}</small>
                        @endif
                    </td>
                    <td>
                        <strong>${{ number_format($number->monthly_cost, 2) }}</strong>
                        @if($number->monthly_cost > 50)
                            <i class="fas fa-exclamation-triangle text-warning ml-1" title="High cost"></i>
                        @endif
                    </td>
                    <td>
                        @php
                            $utilizationClass = 'utilization-medium';
                            if ($number->utilization_score >= 80) $utilizationClass = 'utilization-high';
                            if ($number->utilization_score < 40) $utilizationClass = 'utilization-low';
                        @endphp
                        <span class="{{ $utilizationClass }}">
                            {{ number_format($number->utilization_score, 1) }}%
                        </span>
                        <div class="progress mt-1" style="height: 3px;">
                            <div class="progress-bar 
                                {{ $number->utilization_score >= 80 ? 'bg-success' : 
                                   ($number->utilization_score >= 40 ? 'bg-warning' : 'bg-danger') }}"
                                 style="width: {{ $number->utilization_score }}%"></div>
                        </div>
                    </td>
                    <td>
                        @if($number->last_admin_review)
                            <small class="text-muted">
                                {{ $number->last_admin_review->format('M j, Y') }}
                            </small>
                        @else
                            <small class="text-warning">Never</small>
                        @endif
                        @if($number->admin_notes)
                            <br><i class="fas fa-sticky-note text-info" 
                                   title="{{ Str::limit($number->admin_notes, 50) }}"></i>
                        @endif
                    </td>
                    <td>
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-sm btn-outline-info" 
                                    onclick="viewAnalytics({{ $number->id }})"
                                    title="View Analytics">
                                <i class="fas fa-chart-line"></i>
                            </button>
                            
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" 
                                        data-toggle="dropdown" title="More Actions">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <div class="dropdown-menu dropdown-menu-right">
                                    <a class="dropdown-item" href="javascript:void(0)" 
                                       onclick="editNumber({{ $number->id }})">
                                        <i class="fas fa-edit"></i> Edit Details
                                    </a>
                                    <a class="dropdown-item" href="javascript:void(0)" 
                                       onclick="configureWebhook({{ $number->id }})">
                                        <i class="fas fa-link"></i> Configure Webhook
                                    </a>
                                    <a class="dropdown-item" href="javascript:void(0)" 
                                       onclick="viewUsage({{ $number->id }})">
                                        <i class="fas fa-chart-bar"></i> Usage History
                                    </a>
                                    <div class="dropdown-divider"></div>
                                    @if($number->status === 'ASSIGNED')
                                        <a class="dropdown-item text-warning" href="javascript:void(0)" 
                                           onclick="suspendNumber({{ $number->id }})">
                                            <i class="fas fa-pause"></i> Suspend
                                        </a>
                                    @elseif($number->status === 'SUSPENDED')
                                        <a class="dropdown-item text-success" href="javascript:void(0)" 
                                           onclick="activateNumber({{ $number->id }})">
                                            <i class="fas fa-play"></i> Activate
                                        </a>
                                    @endif
                                    @if($number->status !== 'RELEASED')
                                        <a class="dropdown-item text-danger" href="javascript:void(0)" 
                                           onclick="releaseNumber({{ $number->id }})">
                                            <i class="fas fa-trash"></i> Release Number
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center py-4">
                        <div class="text-muted">
                            <i class="fas fa-inbox fa-3x mb-3"></i>
                            <h5>No Numbers Found</h5>
                            <p>No customer numbers match the current filters.</p>
                            <button type="button" class="btn btn-primary" onclick="clearFilters()">
                                Clear Filters
                            </button>
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- Pagination -->
@if($numbers->hasPages())
    <div class="d-flex justify-content-between align-items-center mt-3">
        <div>
            <small class="text-muted">
                Showing {{ $numbers->firstItem() }} to {{ $numbers->lastItem() }} 
                of {{ $numbers->total() }} results
            </small>
        </div>
        <div>
            {{ $numbers->appends(request()->query())->links() }}
        </div>
    </div>
@endif

<script>
// Additional JavaScript for number actions
function editNumber(numberId) {
    // Implement edit number functionality
    console.log('Edit number:', numberId);
}

function configureWebhook(numberId) {
    // Open webhook configuration modal
    console.log('Configure webhook for number:', numberId);
}

function viewUsage(numberId) {
    // Open usage history modal or page
    console.log('View usage for number:', numberId);
}

function suspendNumber(numberId) {
    if (confirm('Are you sure you want to suspend this number?')) {
        updateNumberStatus(numberId, 'SUSPENDED', 'Suspended by admin');
    }
}

function activateNumber(numberId) {
    if (confirm('Are you sure you want to activate this number?')) {
        updateNumberStatus(numberId, 'ASSIGNED', 'Activated by admin');
    }
}

function releaseNumber(numberId) {
    if (confirm('Are you sure you want to release this number? This action cannot be undone.')) {
        updateNumberStatus(numberId, 'RELEASED', 'Released by admin');
    }
}

async function updateNumberStatus(numberId, status, reason) {
    try {
        const response = await fetch('/admin/numbers/bulk-status', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                number_ids: [numberId],
                new_status: status,
                reason: reason
            })
        });

        const result = await response.json();

        if (result.success) {
            window.numberManagement.showNotification('Number status updated successfully', 'success');
            window.numberManagement.updateTable();
        } else {
            window.numberManagement.showNotification(result.error, 'error');
        }
    } catch (error) {
        console.error('Failed to update number status:', error);
        window.numberManagement.showNotification('Failed to update number status', 'error');
    }
}
</script>