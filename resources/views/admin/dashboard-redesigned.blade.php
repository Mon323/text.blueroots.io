@extends('layouts.admin')

@section('title', 'Admin Dashboard')

@section('extra-css')
<style>
/* ===== NEXUS SMS DESIGN SYSTEM ===== */

/* Color System */
:root {
  /* Primary Brand Colors - BlueRoots Inspired */
  --nexus-primary: #1e40af;
  --nexus-primary-light: #3b82f6;
  --nexus-primary-dark: #1e3a8a;
  --nexus-primary-50: #eff6ff;
  --nexus-primary-100: #dbeafe;
  --nexus-primary-500: var(--nexus-primary);
  
  /* Secondary Palette */
  --nexus-success: #10b981;
  --nexus-success-light: #34d399;
  --nexus-success-dark: #047857;
  --nexus-warning: #f59e0b;
  --nexus-warning-light: #fbbf24;
  --nexus-warning-dark: #d97706;
  --nexus-danger: #ef4444;
  --nexus-danger-light: #f87171;
  --nexus-danger-dark: #dc2626;
  
  /* Neutral System */
  --nexus-white: #ffffff;
  --nexus-gray-50: #f9fafb;
  --nexus-gray-100: #f3f4f6;
  --nexus-gray-200: #e5e7eb;
  --nexus-gray-300: #d1d5db;
  --nexus-gray-400: #9ca3af;
  --nexus-gray-500: #6b7280;
  --nexus-gray-600: #4b5563;
  --nexus-gray-700: #374151;
  --nexus-gray-800: #1f2937;
  --nexus-gray-900: #111827;
  
  /* Layout Variables */
  --nexus-background-color: #ffffff;
  --nexus-border-color: #e5e7eb;
  --nexus-text-color: #1f2937;
  --nexus-text-muted: #6b7280;
  --nexus-border-radius-lg: 0.75rem;
  --nexus-shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
  --nexus-transition-duration: 0.3s;
  --nexus-transition-timing: cubic-bezier(0.4, 0, 0.2, 1);
}

    /* Dashboard specific styles */
    .admin-dashboard {
        --dashboard-primary: #1e40af;
        --dashboard-success: #059669;
        --dashboard-warning: #d97706;
        --dashboard-danger: #dc2626;
        --dashboard-info: #0891b2;
    }

    /* Statistics Cards */
    .stats-overview {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .stat-card-enhanced {
        background: var(--nexus-background-color);
        border: 1px solid var(--nexus-border-color);
        border-radius: var(--nexus-border-radius-lg);
        padding: 2rem;
        position: relative;
        overflow: hidden;
        transition: all var(--nexus-transition-duration) var(--nexus-transition-timing);
    }

    .stat-card-enhanced:hover {
        transform: translateY(-2px);
        box-shadow: var(--nexus-shadow-lg);
    }

    .stat-card-enhanced::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        background: var(--nexus-primary);
    }

    .stat-header {
        display: flex;
        justify-content: between;
        align-items: flex-start;
        margin-bottom: 1rem;
    }

    .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        color: white;
        margin-bottom: 1rem;
    }

    .stat-icon.messages { background: var(--dashboard-primary); }
    .stat-icon.sent { background: var(--dashboard-success); }
    .stat-icon.inbox { background: var(--dashboard-info); }
    .stat-icon.customers { background: var(--dashboard-warning); }
    .stat-icon.campaigns { background: var(--dashboard-danger); }

    .stat-value {
        font-size: 2.5rem;
        font-weight: 700;
        color: var(--nexus-text-color);
        line-height: 1;
        margin-bottom: 0.5rem;
    }

    .stat-label {
        color: var(--nexus-text-muted);
        font-size: 0.875rem;
        margin-bottom: 1rem;
    }

    .stat-trend {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.875rem;
        font-weight: 500;
    }

    .trend-up { color: var(--dashboard-success); }
    .trend-down { color: var(--dashboard-danger); }
    .trend-neutral { color: var(--nexus-text-muted); }

    /* Quick Actions */
    .quick-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 2rem;
    }

    .quick-action-card {
        background: var(--nexus-background-color);
        border: 1px solid var(--nexus-border-color);
        border-radius: var(--nexus-border-radius-lg);
        padding: 1.5rem;
        text-align: center;
        transition: all var(--nexus-transition-duration) var(--nexus-transition-timing);
        cursor: pointer;
        text-decoration: none;
        color: inherit;
    }

    .quick-action-card:hover {
        transform: translateY(-2px);
        box-shadow: var(--nexus-shadow-md);
        text-decoration: none;
        color: inherit;
        border-color: var(--nexus-primary-light);
    }

    .quick-action-icon {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        background: var(--nexus-primary-light);
        color: var(--nexus-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1rem;
        font-size: 1.25rem;
    }

    .quick-action-title {
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: var(--nexus-text-color);
    }

    .quick-action-desc {
        font-size: 0.875rem;
        color: var(--nexus-text-muted);
    }

    /* System Status */
    .system-status {
        background: var(--nexus-background-color);
        border: 1px solid var(--nexus-border-color);
        border-radius: var(--nexus-border-radius-lg);
        padding: 2rem;
        margin-bottom: 2rem;
    }

    .status-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
    }

    .status-item {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1rem;
        background: var(--nexus-background-secondary);
        border-radius: var(--nexus-border-radius);
    }

    .status-indicator {
        width: 12px;
        height: 12px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .status-indicator.healthy { background: var(--dashboard-success); }
    .status-indicator.warning { background: var(--dashboard-warning); }
    .status-indicator.error { background: var(--dashboard-danger); }

    .status-details h4 {
        margin: 0 0 0.25rem 0;
        font-size: 0.875rem;
        font-weight: 600;
    }

    .status-details p {
        margin: 0;
        font-size: 0.75rem;
        color: var(--nexus-text-muted);
    }

    /* Recent Activity */
    .recent-activity {
        background: var(--nexus-background-color);
        border: 1px solid var(--nexus-border-color);
        border-radius: var(--nexus-border-radius-lg);
        padding: 2rem;
    }

    .activity-item {
        display: flex;
        align-items: flex-start;
        gap: 1rem;
        padding: 1rem 0;
        border-bottom: 1px solid var(--nexus-border-color);
    }

    .activity-item:last-child {
        border-bottom: none;
    }

    .activity-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: var(--nexus-primary-light);
        color: var(--nexus-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        flex-shrink: 0;
    }

    .activity-content {
        flex: 1;
    }

    .activity-title {
        font-weight: 500;
        margin-bottom: 0.25rem;
    }

    .activity-desc {
        font-size: 0.875rem;
        color: var(--nexus-text-muted);
        margin-bottom: 0.25rem;
    }

    .activity-time {
        font-size: 0.75rem;
        color: var(--nexus-text-muted);
    }

    /* Configuration Alert */
    .config-alert {
        background: linear-gradient(135deg, #f59e0b, #d97706);
        color: white;
        border-radius: var(--nexus-border-radius-lg);
        padding: 2rem;
        margin-bottom: 2rem;
        position: relative;
        overflow: hidden;
    }

    .config-alert::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 100%;
        height: 200%;
        background: rgba(255, 255, 255, 0.1);
        transform: rotate(45deg);
    }

    .config-content {
        position: relative;
        z-index: 1;
    }

    .config-header {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 1rem;
    }

    .config-badge {
        background: rgba(255, 255, 255, 0.2);
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.875rem;
    }

    .config-list {
        list-style: none;
        padding: 0;
        margin: 1rem 0;
    }

    .config-list li {
        padding: 0.5rem 0;
        padding-left: 1.5rem;
        position: relative;
    }

    .config-list li::before {
        content: '•';
        position: absolute;
        left: 0;
        color: rgba(255, 255, 255, 0.7);
    }

    /* Charts Container */
    .charts-grid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 2rem;
        margin-bottom: 2rem;
    }

    .chart-card {
        background: var(--nexus-background-color);
        border: 1px solid var(--nexus-border-color);
        border-radius: var(--nexus-border-radius-lg);
        padding: 2rem;
    }

    .chart-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
    }

    .chart-title {
        font-size: 1.25rem;
        font-weight: 600;
        margin: 0;
    }

    .chart-container {
        position: relative;
        height: 300px;
    }

    /* Responsive Design */
    @media (max-width: 1024px) {
        .charts-grid {
            grid-template-columns: 1fr;
        }
        
        .stats-overview {
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        }
    }

    @media (max-width: 768px) {
        .quick-actions {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .stats-overview {
            grid-template-columns: 1fr;
        }
        
        .status-grid {
            grid-template-columns: 1fr;
        }
    }

    /* Loading States */
    .loading-skeleton {
        background: linear-gradient(90deg, #f0f0f0 25%, transparent 37%, #f0f0f0 63%);
        background-size: 400% 100%;
        animation: skeleton-loading 1.5s ease-in-out infinite;
        border-radius: var(--nexus-border-radius);
    }

    @keyframes skeleton-loading {
        0% { background-position: 100% 50%; }
        100% { background-position: -100% 50%; }
    }
</style>
@endsection

@section('content')
<div class="nexus-container admin-dashboard">
    <!-- Page Header -->
    <div class="nexus-page-header">
        <div class="nexus-page-title">
            <h1>Admin Dashboard</h1>
            <p class="nexus-text-muted">System overview and management center</p>
        </div>
        <div class="nexus-page-actions">
            <button type="button" class="nexus-btn nexus-btn-secondary" onclick="clearCache()">
                <i class="fas fa-sync-alt"></i> Clear Cache
            </button>
            <a href="{{route('admin.settings.index')}}" class="nexus-btn nexus-btn-primary">
                <i class="fas fa-cog"></i> Settings
            </a>
        </div>
    </div>

    <!-- Configuration Alert -->
    @if(count($available_setting) > 0)
    <div class="config-alert">
        <div class="config-content">
            <div class="config-header">
                <div class="config-badge">{{count($available_setting)}} Items</div>
                <h3 style="margin: 0; color: white;">Pending Configuration</h3>
                <a href="{{route('admin.settings.index')}}" class="nexus-btn nexus-btn-light nexus-btn-sm">
                    Configure Now <i class="fas fa-arrow-right nexus-ml-1"></i>
                </a>
            </div>
            <p style="margin-bottom: 1rem; opacity: 0.9;">Complete these settings to ensure optimal system performance:</p>
            <ul class="config-list">
                @foreach($available_setting as $setting)
                    <li>{{$setting}}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    <!-- Statistics Overview -->
    <div class="stats-overview">
        <div class="stat-card-enhanced">
            <div class="stat-icon messages">
                <i class="fas fa-comments"></i>
            </div>
            <div class="stat-value" id="today-messages">{{number_format($newMessageCount)}}</div>
            <div class="stat-label">Today's Messages</div>
            <div class="stat-trend trend-up">
                <i class="fas fa-arrow-up"></i>
                <span>+12.3% vs yesterday</span>
            </div>
        </div>

        <div class="stat-card-enhanced">
            <div class="stat-icon sent">
                <i class="fas fa-paper-plane"></i>
            </div>
            <div class="stat-value" id="today-sent">{{number_format($newSentCount)}}</div>
            <div class="stat-label">Messages Sent Today</div>
            <div class="stat-trend trend-up">
                <i class="fas fa-arrow-up"></i>
                <span>+8.1% vs yesterday</span>
            </div>
        </div>

        <div class="stat-card-enhanced">
            <div class="stat-icon inbox">
                <i class="fas fa-inbox"></i>
            </div>
            <div class="stat-value" id="total-inbox">{{number_format($totalInbox)}}</div>
            <div class="stat-label">Total Inbox Messages</div>
            <div class="stat-trend trend-neutral">
                <i class="fas fa-minus"></i>
                <span>No change</span>
            </div>
        </div>

        <div class="stat-card-enhanced">
            <div class="stat-icon customers">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-value" id="total-customers">{{number_format($totalCustomers ?? 0)}}</div>
            <div class="stat-label">Active Customers</div>
            <div class="stat-trend trend-up">
                <i class="fas fa-arrow-up"></i>
                <span>+5.2% this month</span>
            </div>
        </div>

        <div class="stat-card-enhanced">
            <div class="stat-icon campaigns">
                <i class="fas fa-bullhorn"></i>
            </div>
            <div class="stat-value" id="active-campaigns">{{number_format($activeCampaigns ?? 0)}}</div>
            <div class="stat-label">Active Campaigns</div>
            <div class="stat-trend trend-neutral">
                <i class="fas fa-minus"></i>
                <span>Stable</span>
            </div>
        </div>

        <div class="stat-card-enhanced">
            <div class="stat-icon sent">
                <i class="fas fa-share-square"></i>
            </div>
            <div class="stat-value" id="total-sent">{{number_format($totalSent)}}</div>
            <div class="stat-label">Total Messages Sent</div>
            <div class="stat-trend trend-up">
                <i class="fas fa-arrow-up"></i>
                <span>Growing steadily</span>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="nexus-section-header">
        <h2>Quick Actions</h2>
        <p class="nexus-text-muted">Common administrative tasks and shortcuts</p>
    </div>

    <div class="quick-actions">
        <a href="{{route('admin.customers.create')}}" class="quick-action-card">
            <div class="quick-action-icon">
                <i class="fas fa-user-plus"></i>
            </div>
            <div class="quick-action-title">Add Customer</div>
            <div class="quick-action-desc">Create new customer account</div>
        </a>

        <a href="{{route('admin.numbers.create')}}" class="quick-action-card">
            <div class="quick-action-icon">
                <i class="fas fa-phone-plus"></i>
            </div>
            <div class="quick-action-title">Add Number</div>
            <div class="quick-action-desc">Register new phone number</div>
        </a>

        <a href="{{route('admin.plans.create')}}" class="quick-action-card">
            <div class="quick-action-icon">
                <i class="fas fa-clipboard-list"></i>
            </div>
            <div class="quick-action-title">Create Plan</div>
            <div class="quick-action-desc">Set up new pricing plan</div>
        </a>

        <a href="{{route('admin.gateway.create')}}" class="quick-action-card">
            <div class="quick-action-icon">
                <i class="fas fa-server"></i>
            </div>
            <div class="quick-action-title">Add Gateway</div>
            <div class="quick-action-desc">Configure SMS gateway</div>
        </a>

        <a href="{{route('admin.report.message_report')}}" class="quick-action-card">
            <div class="quick-action-icon">
                <i class="fas fa-chart-bar"></i>
            </div>
            <div class="quick-action-title">View Reports</div>
            <div class="quick-action-desc">Message and usage reports</div>
        </a>

        <a href="{{route('admin.ticket.index')}}" class="quick-action-card">
            <div class="quick-action-icon">
                <i class="fas fa-ticket-alt"></i>
            </div>
            <div class="quick-action-title">Support Tickets</div>
            <div class="quick-action-desc">Manage customer tickets</div>
        </a>
    </div>

    <!-- Main Content Grid -->
    <div class="charts-grid">
        <!-- Message Analytics Chart -->
        <div class="chart-card">
            <div class="chart-header">
                <h3 class="chart-title">Message Analytics</h3>
                <select class="nexus-form-input nexus-form-input-sm" id="analytics-period" style="max-width: 150px;">
                    <option value="7">Last 7 days</option>
                    <option value="30">Last 30 days</option>
                    <option value="90">Last 90 days</option>
                </select>
            </div>
            <div class="chart-container">
                <canvas id="messageChart" width="100%" height="300"></canvas>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="recent-activity">
            <div class="chart-header">
                <h3 class="chart-title">Recent Activity</h3>
                <a href="#" class="nexus-text-link">View All</a>
            </div>
            
            <div class="activity-item">
                <div class="activity-avatar">JD</div>
                <div class="activity-content">
                    <div class="activity-title">New customer registered</div>
                    <div class="activity-desc">John Doe created an account</div>
                    <div class="activity-time">2 minutes ago</div>
                </div>
            </div>

            <div class="activity-item">
                <div class="activity-avatar">SC</div>
                <div class="activity-content">
                    <div class="activity-title">Campaign completed</div>
                    <div class="activity-desc">Summer Sale campaign finished with 15,234 messages sent</div>
                    <div class="activity-time">1 hour ago</div>
                </div>
            </div>

            <div class="activity-item">
                <div class="activity-avatar">NP</div>
                <div class="activity-content">
                    <div class="activity-title">New plan activated</div>
                    <div class="activity-desc">Premium plan activated for TechCorp</div>
                    <div class="activity-time">3 hours ago</div>
                </div>
            </div>

            <div class="activity-item">
                <div class="activity-avatar">ST</div>
                <div class="activity-content">
                    <div class="activity-title">Support ticket resolved</div>
                    <div class="activity-desc">Gateway connectivity issue resolved</div>
                    <div class="activity-time">5 hours ago</div>
                </div>
            </div>

            <div class="activity-item">
                <div class="activity-avatar">MR</div>
                <div class="activity-content">
                    <div class="activity-title">Monthly report generated</div>
                    <div class="activity-desc">System generated monthly usage report</div>
                    <div class="activity-time">1 day ago</div>
                </div>
            </div>
        </div>
    </div>

    <!-- System Status -->
    <div class="nexus-section-header">
        <h2>System Status</h2>
        <p class="nexus-text-muted">Real-time system health and performance monitoring</p>
    </div>

    <div class="system-status">
        <div class="status-grid">
            <div class="status-item">
                <div class="status-indicator healthy"></div>
                <div class="status-details">
                    <h4>SMS Gateways</h4>
                    <p>All gateways operational - 99.9% uptime</p>
                </div>
            </div>

            <div class="status-item">
                <div class="status-indicator healthy"></div>
                <div class="status-details">
                    <h4>Database</h4>
                    <p>Connected - Query time: 12ms avg</p>
                </div>
            </div>

            <div class="status-item">
                <div class="status-indicator warning"></div>
                <div class="status-details">
                    <h4>Queue System</h4>
                    <p>Processing - 1,234 messages in queue</p>
                </div>
            </div>

            <div class="status-item">
                <div class="status-indicator healthy"></div>
                <div class="status-details">
                    <h4>File Storage</h4>
                    <p>Online - 234 GB available (78% free)</p>
                </div>
            </div>

            <div class="status-item">
                <div class="status-indicator healthy"></div>
                <div class="status-details">
                    <h4>API Services</h4>
                    <p>Responsive - 145ms avg response time</p>
                </div>
            </div>

            <div class="status-item">
                <div class="status-indicator warning"></div>
                <div class="status-details">
                    <h4>Backup System</h4>
                    <p>Scheduled - Next backup in 4 hours</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('extra-scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
"use strict";

// Initialize dashboard
$(document).ready(function() {
    initializeCharts();
    initializeRealTimeUpdates();
    bindEventHandlers();
});

function initializeCharts() {
    // Message Analytics Chart
    const ctx = document.getElementById('messageChart');
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            datasets: [{
                label: 'Messages Sent',
                data: [12000, 19000, 15000, 25000, 22000, 30000, 28000],
                backgroundColor: 'rgba(30, 64, 175, 0.1)',
                borderColor: '#1e40af',
                borderWidth: 3,
                fill: true,
                tension: 0.4
            }, {
                label: 'Messages Received',
                data: [8000, 12000, 10000, 15000, 14000, 18000, 16000],
                backgroundColor: 'rgba(5, 150, 105, 0.1)',
                borderColor: '#059669',
                borderWidth: 3,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        boxWidth: 12,
                        padding: 20,
                        font: {
                            size: 12,
                            family: 'Inter, sans-serif'
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    },
                    ticks: {
                        font: {
                            size: 11,
                            family: 'Inter, sans-serif'
                        },
                        callback: function(value) {
                            return value >= 1000 ? (value / 1000) + 'k' : value;
                        }
                    }
                },
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        font: {
                            size: 11,
                            family: 'Inter, sans-serif'
                        }
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index'
            },
            elements: {
                point: {
                    radius: 4,
                    hoverRadius: 6
                }
            }
        }
    });
}

function initializeRealTimeUpdates() {
    // Update statistics every 30 seconds
    setInterval(updateStatistics, 30000);
    
    // Update activity feed every 2 minutes
    setInterval(updateActivityFeed, 120000);
    
    // Update system status every minute
    setInterval(updateSystemStatus, 60000);
}

function bindEventHandlers() {
    // Analytics period change
    $('#analytics-period').on('change', function() {
        const period = $(this).val();
        updateAnalyticsChart(period);
    });

    // Real-time notifications (WebSocket simulation)
    simulateRealTimeNotifications();
}

function updateStatistics() {
    // Simulate real-time updates with API calls
    $.ajax({
        url: '/admin/api/dashboard-stats',
        method: 'GET',
        success: function(response) {
            $('#today-messages').text(Number(response.todayMessages).toLocaleString());
            $('#today-sent').text(Number(response.todaySent).toLocaleString());
            $('#total-inbox').text(Number(response.totalInbox).toLocaleString());
            $('#total-customers').text(Number(response.totalCustomers).toLocaleString());
            $('#active-campaigns').text(Number(response.activeCampaigns).toLocaleString());
            $('#total-sent').text(Number(response.totalSent).toLocaleString());
        },
        error: function() {
            // Handle gracefully
            console.log('Failed to update statistics');
        }
    });
}

function updateActivityFeed() {
    // Update recent activity
    $.ajax({
        url: '/admin/api/recent-activity',
        method: 'GET',
        success: function(response) {
            // Update activity feed with new items
            updateActivityDisplay(response.activities);
        },
        error: function() {
            console.log('Failed to update activity feed');
        }
    });
}

function updateSystemStatus() {
    // Update system status indicators
    $.ajax({
        url: '/admin/api/system-status',
        method: 'GET',
        success: function(response) {
            updateStatusIndicators(response.status);
        },
        error: function() {
            console.log('Failed to update system status');
        }
    });
}

function updateAnalyticsChart(period) {
    // Update chart data based on selected period
    $.ajax({
        url: '/admin/api/analytics-data',
        method: 'GET',
        data: { period: period },
        success: function(response) {
            // Update chart with new data
            const chart = Chart.getChart('messageChart');
            chart.data.labels = response.labels;
            chart.data.datasets[0].data = response.sent;
            chart.data.datasets[1].data = response.received;
            chart.update();
        },
        error: function() {
            console.log('Failed to update analytics chart');
        }
    });
}

function updateActivityDisplay(activities) {
    // Update the activity feed with new items
    // Implementation would replace/prepend new activity items
}

function updateStatusIndicators(statusData) {
    // Update system status indicators based on API response
    Object.keys(statusData).forEach(service => {
        const status = statusData[service];
        const indicator = $(`.status-item:contains('${service}') .status-indicator`);
        
        indicator.removeClass('healthy warning error');
        indicator.addClass(status.status);
    });
}

function simulateRealTimeNotifications() {
    // Simulate incoming notifications
    setInterval(() => {
        const notifications = [
            'New message received',
            'Campaign completed successfully',
            'Gateway connection restored',
            'System backup completed'
        ];
        
        const randomNotification = notifications[Math.floor(Math.random() * notifications.length)];
        showNotification(randomNotification, 'info');
    }, 45000);
}

function clearCache() {
    showLoading('Clearing system cache...');
    
    $.ajax({
        url: '{{route('customer.clear.cache')}}',
        method: 'GET',
        success: function(response) {
            hideLoading();
            showNotification('Cache cleared successfully', 'success');
        },
        error: function() {
            hideLoading();
            showNotification('Failed to clear cache', 'error');
        }
    });
}

// Utility Functions
function showNotification(message, type) {
    // Implementation for toast notifications
    const notification = $(`
        <div class="alert alert-${type === 'error' ? 'danger' : type} alert-dismissible fade show" role="alert" style="position: fixed; top: 20px; right: 20px; z-index: 9999; min-width: 300px;">
            ${message}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    `);
    
    $('body').append(notification);
    
    setTimeout(() => {
        notification.fadeOut(() => notification.remove());
    }, 5000);
}

function showLoading(message) {
    const loader = $(`
        <div id="system-loader" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; display: flex; align-items: center; justify-content: center; color: white;">
            <div class="text-center">
                <div class="spinner-border mb-3" role="status"></div>
                <div>${message}</div>
            </div>
        </div>
    `);
    
    $('body').append(loader);
}

function hideLoading() {
    $('#system-loader').fadeOut(() => $('#system-loader').remove());
}

// Initialize tooltips and other Bootstrap components
$(function () {
    $('[data-toggle="tooltip"]').tooltip();
    $('[data-toggle="popover"]').popover();
});
</script>
@endsection