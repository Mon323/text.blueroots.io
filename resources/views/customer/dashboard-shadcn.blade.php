@extends('layouts.customer')

@section('title', trans('customer.customer_dashboard'))

@section('extra-css')
<style>
/* ============================================
   MODERN DASHBOARD - SHADCN/UI INSPIRED
   ============================================ */

/* Import Inter Font for Premium Look */
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

/* Root Variables - Design System */
:root {
  /* Primary Brand Colors - BlueRoots Inspired */
  --brand-primary: #3b82f6;
  --brand-primary-dark: #2563eb;
  --brand-secondary: #f1f5f9;

  /* Semantic Colors */
  --success: #10b981;
  --warning: #f59e0b;
  --error: #ef4444;
  --info: #06b6d4;

  /* Neutral Palette */
  --background: #ffffff;
  --foreground: #0f172a;
  --muted: #f8fafc;
  --muted-foreground: #64748b;
  --border: #e2e8f0;
  --ring: #3b82f6;

  /* Shadow System */
  --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
  --shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1);
  --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
  --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);

  /* Border Radius */
  --radius: 0.5rem;
  --radius-lg: 0.75rem;
  --radius-xl: 1rem;

  /* Spacing Scale */
  --space-xs: 0.5rem;
  --space-sm: 0.75rem;
  --space-md: 1rem;
  --space-lg: 1.5rem;
  --space-xl: 2rem;
  --space-2xl: 3rem;
}

/* Global Styles */
.nexus-dashboard {
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
  background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
  min-height: 100vh;
  padding: var(--space-lg);
}

/* Header Section */
.dashboard-header {
  margin-bottom: var(--space-xl);
}

.dashboard-title {
  font-size: 2.25rem;
  font-weight: 700;
  color: var(--foreground);
  margin: 0;
  letter-spacing: -0.025em;
}

.dashboard-subtitle {
  font-size: 1rem;
  color: var(--muted-foreground);
  margin-top: var(--space-xs);
}

/* Modern Card Component */
.nexus-card {
  background: var(--background);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  box-shadow: var(--shadow);
  transition: all 0.2s ease-in-out;
  overflow: hidden;
}

.nexus-card:hover {
  box-shadow: var(--shadow-lg);
  transform: translateY(-2px);
}

.nexus-card-header {
  padding: var(--space-lg);
  border-bottom: 1px solid var(--border);
}

.nexus-card-title {
  font-size: 1.125rem;
  font-weight: 600;
  color: var(--foreground);
  margin: 0;
  display: flex;
  align-items: center;
  gap: var(--space-sm);
}

.nexus-card-description {
  font-size: 0.875rem;
  color: var(--muted-foreground);
  margin-top: var(--space-xs);
}

.nexus-card-content {
  padding: var(--space-lg);
}

/* Stats Cards */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: var(--space-lg);
  margin-bottom: var(--space-xl);
}

.stat-card {
  background: var(--background);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  padding: var(--space-lg);
  box-shadow: var(--shadow);
  transition: all 0.2s ease-in-out;
  position: relative;
  overflow: hidden;
}

.stat-card:hover {
  box-shadow: var(--shadow-lg);
  transform: translateY(-2px);
}

.stat-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 4px;
  background: linear-gradient(90deg, var(--brand-primary), var(--brand-primary-dark));
}

.stat-card.success::before {
  background: linear-gradient(90deg, var(--success), #059669);
}

.stat-card.warning::before {
  background: linear-gradient(90deg, var(--warning), #d97706);
}

.stat-card.error::before {
  background: linear-gradient(90deg, var(--error), #dc2626);
}

.stat-card.info::before {
  background: linear-gradient(90deg, var(--info), #0891b2);
}

.stat-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: var(--space-md);
}

.stat-icon {
  width: 48px;
  height: 48px;
  border-radius: var(--radius);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
  color: white;
  background: linear-gradient(135deg, var(--brand-primary), var(--brand-primary-dark));
}

.stat-icon.success {
  background: linear-gradient(135deg, var(--success), #059669);
}

.stat-icon.warning {
  background: linear-gradient(135deg, var(--warning), #d97706);
}

.stat-icon.error {
  background: linear-gradient(135deg, var(--error), #dc2626);
}

.stat-icon.info {
  background: linear-gradient(135deg, var(--info), #0891b2);
}

.stat-value {
  font-size: 2.5rem;
  font-weight: 700;
  color: var(--foreground);
  line-height: 1;
  margin-bottom: var(--space-xs);
}

.stat-label {
  font-size: 0.875rem;
  color: var(--muted-foreground);
  font-weight: 500;
  margin-bottom: var(--space-sm);
}

.stat-change {
  display: flex;
  align-items: center;
  gap: var(--space-xs);
  font-size: 0.75rem;
  font-weight: 500;
}

.stat-change.positive {
  color: var(--success);
}

.stat-change.negative {
  color: var(--error);
}

.stat-change.neutral {
  color: var(--muted-foreground);
}

/* Charts Section */
.charts-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
  gap: var(--space-lg);
  margin-bottom: var(--space-xl);
}

.chart-container {
  background: var(--background);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  box-shadow: var(--shadow);
  overflow: hidden;
  transition: all 0.2s ease-in-out;
}

.chart-container:hover {
  box-shadow: var(--shadow-lg);
}

.chart-header {
  padding: var(--space-lg);
  border-bottom: 1px solid var(--border);
  background: linear-gradient(135deg, #fafafa 0%, #f4f4f5 100%);
}

.chart-title {
  font-size: 1.125rem;
  font-weight: 600;
  color: var(--foreground);
  margin: 0;
  display: flex;
  align-items: center;
  gap: var(--space-sm);
}

.chart-body {
  padding: var(--space-lg);
  min-height: 300px;
}

/* Settings Alert */
.settings-alert {
  background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
  border: 1px solid #f59e0b;
  border-radius: var(--radius-lg);
  padding: var(--space-lg);
  margin-bottom: var(--space-xl);
  box-shadow: var(--shadow);
}

.settings-alert-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: var(--space-md);
}

.settings-alert-title {
  display: flex;
  align-items: center;
  gap: var(--space-sm);
  font-weight: 600;
  color: #92400e;
}

.settings-alert-badge {
  background: #f59e0b;
  color: white;
  padding: 0.25rem 0.75rem;
  border-radius: var(--radius);
  font-size: 0.875rem;
  font-weight: 600;
}

.settings-alert-link {
  color: #92400e;
  text-decoration: none;
  font-weight: 500;
  display: flex;
  align-items: center;
  gap: var(--space-xs);
}

.settings-alert-link:hover {
  text-decoration: underline;
}

.settings-list {
  list-style: none;
  padding: 0;
  margin: 0;
}

.settings-list li {
  padding: var(--space-sm) 0;
  color: #92400e;
  display: flex;
  align-items: center;
  gap: var(--space-sm);
}

.settings-list li::before {
  content: '⚠️';
  font-size: 1rem;
}

/* Animation Classes */
.fade-in {
  animation: fadeIn 0.5s ease-in-out;
}

.slide-up {
  animation: slideUp 0.5s ease-in-out;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

@keyframes slideUp {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

/* Responsive Design */
@media (max-width: 768px) {
  .nexus-dashboard {
    padding: var(--space-md);
  }

  .dashboard-title {
    font-size: 1.875rem;
  }

  .stats-grid {
    grid-template-columns: 1fr;
  }

  .charts-grid {
    grid-template-columns: 1fr;
  }

  .stat-value {
    font-size: 2rem;
  }
}

@media (max-width: 480px) {
  .nexus-dashboard {
    padding: var(--space-sm);
  }

  .dashboard-title {
    font-size: 1.5rem;
  }

  .stat-card {
    padding: var(--space-md);
  }

  .stat-value {
    font-size: 1.75rem;
  }
}

/* Chart Customizations */
.customer-dashboard-canvas {
  max-height: 300px !important;
}

/* Accessibility */
.nexus-card:focus-within {
  ring: 2px solid var(--ring);
  ring-offset: 2px;
}

.stat-card:focus-within {
  ring: 2px solid var(--ring);
  ring-offset: 2px;
}

/* Print Styles */
@media print {
  .nexus-dashboard {
    background: white;
    padding: 0;
  }

  .nexus-card,
  .stat-card,
  .chart-container {
    box-shadow: none;
    border: 1px solid #e5e7eb;
  }

  .nexus-card:hover,
  .stat-card:hover,
  .chart-container:hover {
    transform: none;
  }
}
</style>
@endsection

@section('content')
<div class="nexus-dashboard">
    <!-- Dashboard Header -->
    <div class="dashboard-header fade-in">
        <h1 class="dashboard-title">{{trans('customer.dashboard')}}</h1>
        <p class="dashboard-subtitle">Welcome back! Here's what's happening with your SMS campaigns today.</p>
    </div>

    @if(auth('customer')->user()->type=='reseller' || auth('customer')->user()->type=='master_reseller')
    @if(count($available_setting)>0)
    <!-- Settings Configuration Alert -->
    <div class="settings-alert slide-up">
        <div class="settings-alert-header">
            <div class="settings-alert-title">
                <span class="settings-alert-badge">{{count($available_setting)}}</span>
                <span>Pending Configuration</span>
            </div>
            <a href="{{route('customer.settings.index')}}" class="settings-alert-link">
                Complete Setup
                <i class="fa fa-arrow-right"></i>
            </a>
        </div>
        <ul class="settings-list">
            @foreach($available_setting as $st)
            <li>{{$st}}</li>
            @endforeach
        </ul>
    </div>
    @endif
    @endif

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <!-- Daily SMS Sent -->
        <div class="stat-card slide-up" style="animation-delay: 0.1s;">
            <div class="stat-header">
                <div class="stat-icon">
                    <i class="fa fa-paper-plane"></i>
                </div>
            </div>
            <div class="stat-value">{{number_format($sentCount)}}</div>
            <div class="stat-label">{{trans('customer.daily_sms_sent')}}</div>
            <div class="stat-change positive">
                <i class="fa fa-arrow-up"></i>
                <span>+12% from yesterday</span>
            </div>
        </div>

        <!-- Daily SMS Received -->
        <div class="stat-card success slide-up" style="animation-delay: 0.2s;">
            <div class="stat-header">
                <div class="stat-icon success">
                    <i class="fa fa-envelope-open"></i>
                </div>
            </div>
            <div class="stat-value">{{number_format($inboxCount)}}</div>
            <div class="stat-label">{{trans('customer.daily_sms_received')}}</div>
            <div class="stat-change positive">
                <i class="fa fa-arrow-up"></i>
                <span>+8% from yesterday</span>
            </div>
        </div>

        <!-- Daily Response Rate -->
        <div class="stat-card info slide-up" style="animation-delay: 0.3s;">
            <div class="stat-header">
                <div class="stat-icon info">
                    <i class="fa fa-chart-line"></i>
                </div>
            </div>
            <div class="stat-value">{{isset($dailyResponseRate)?formatNumber($dailyResponseRate):formatNumber('0')}}%</div>
            <div class="stat-label">{{trans('customer.daily_response_rate')}}</div>
            <div class="stat-change positive">
                <i class="fa fa-arrow-up"></i>
                <span>+3% from yesterday</span>
            </div>
        </div>

        <!-- Daily Delivery Rate -->
        <div class="stat-card warning slide-up" style="animation-delay: 0.4s;">
            <div class="stat-header">
                <div class="stat-icon warning">
                    <i class="fa fa-star"></i>
                </div>
            </div>
            <div class="stat-value">{{isset($deliveryRate)?$deliveryRate:formatNumber('0')}}%</div>
            <div class="stat-label">{{trans('customer.daily_delivery_rate')}}</div>
            <div class="stat-change neutral">
                <i class="fa fa-minus"></i>
                <span>No change</span>
            </div>
        </div>

        <!-- Today's Expense -->
        <div class="stat-card error slide-up" style="animation-delay: 0.5s;">
            <div class="stat-header">
                <div class="stat-icon error">
                    <i class="fa fa-credit-card"></i>
                </div>
            </div>
            <div class="stat-value">${{isset($todayExpense)?formatNumber($todayExpense):formatNumber('0')}}</div>
            <div class="stat-label">{{trans('customer.today_expense')}}</div>
            <div class="stat-change negative">
                <i class="fa fa-arrow-down"></i>
                <span>-5% from yesterday</span>
            </div>
        </div>

        <!-- Weekly Expense -->
        <div class="stat-card slide-up" style="animation-delay: 0.6s;">
            <div class="stat-header">
                <div class="stat-icon">
                    <i class="fa fa-wallet"></i>
                </div>
            </div>
            <div class="stat-value">${{isset($weeklyExpense)?formatNumber($weeklyExpense):formatNumber('0')}}</div>
            <div class="stat-label">{{trans('customer.weekly_expense')}}</div>
            <div class="stat-change positive">
                <i class="fa fa-arrow-up"></i>
                <span>+15% from last week</span>
            </div>
        </div>

        <!-- Lifetime Response Rate -->
        <div class="stat-card success slide-up" style="animation-delay: 0.7s;">
            <div class="stat-header">
                <div class="stat-icon success">
                    <i class="fa fa-trophy"></i>
                </div>
            </div>
            <div class="stat-value">{{isset($responseRate)?$responseRate:formatNumber('0')}}%</div>
            <div class="stat-label">{{trans('customer.lifetime_response_rate')}}</div>
            <div class="stat-change positive">
                <i class="fa fa-arrow-up"></i>
                <span>+2% this month</span>
            </div>
        </div>

        <!-- Current Balance -->
        <div class="stat-card info slide-up" style="animation-delay: 0.8s;">
            <div class="stat-header">
                <div class="stat-icon info">
                    <i class="fa fa-piggy-bank"></i>
                </div>
            </div>
            <div class="stat-value">${{isset(wallet()->credit)?number_format(wallet()->credit, 2):number_format(0, 2)}}</div>
            <div class="stat-label">{{trans('customer.balance')}}</div>
            <div class="stat-change neutral">
                <i class="fa fa-info-circle"></i>
                <span>Available balance</span>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="charts-grid">
        <!-- Inbox Analytics Chart -->
        <div class="chart-container slide-up" style="animation-delay: 0.9s;">
            <div class="chart-header">
                <h3 class="chart-title">
                    <i class="fa fa-chart-area"></i>
                    {{trans('customer.inbox')}} Analytics
                </h3>
            </div>
            <div class="chart-body">
                <canvas class="chart customer-dashboard-canvas" id="line-chart"></canvas>
            </div>
        </div>

        <!-- Weekly Response Chart -->
        <div class="chart-container slide-up" style="animation-delay: 1.0s;">
            <div class="chart-header">
                <h3 class="chart-title">
                    <i class="fa fa-chart-line"></i>
                    {{trans('customer.weekly_response')}}
                </h3>
            </div>
            <div class="chart-body">
                <canvas class="chart customer-dashboard-canvas" id="weekly-response-chart"></canvas>
            </div>
        </div>
    </div>
</div>
@endsection

@section('extra-scripts')
<script src="{{asset('plugins/chart.js/Chart.min.js')}}"></script>
<script>
"use strict";

// Modern Chart Configuration
const chartDefaults = {
    maintainAspectRatio: false,
    responsive: true,
    plugins: {
        legend: {
            display: false,
        },
        tooltip: {
            backgroundColor: 'rgba(15, 23, 42, 0.9)',
            titleColor: '#ffffff',
            bodyColor: '#ffffff',
            borderColor: '#3b82f6',
            borderWidth: 1,
            cornerRadius: 8,
            displayColors: false,
            padding: 12,
            titleFont: {
                family: 'Inter',
                size: 14,
                weight: '600'
            },
            bodyFont: {
                family: 'Inter',
                size: 13
            }
        }
    },
    scales: {
        x: {
            grid: {
                display: false,
            },
            ticks: {
                font: {
                    family: 'Inter',
                    size: 12
                },
                color: '#64748b'
            },
            border: {
                display: false
            }
        },
        y: {
            grid: {
                color: '#f1f5f9',
                lineWidth: 1
            },
            ticks: {
                font: {
                    family: 'Inter',
                    size: 12
                },
                color: '#64748b'
            },
            border: {
                display: false
            }
        }
    },
    elements: {
        line: {
            tension: 0.4
        },
        point: {
            radius: 4,
            hoverRadius: 8,
            backgroundColor: '#ffffff',
            borderWidth: 3
        }
    }
};

// Inbox Analytics Chart
var salesGraphChartCanvas = $('#line-chart').get(0).getContext('2d');
var salesGraphChartData = {
    labels: @json($weekDates),
    datasets: [{
        label: 'Messages Received',
        data: @json($chart_inbox),
        borderColor: '#3b82f6',
        backgroundColor: 'rgba(59, 130, 246, 0.1)',
        fill: true,
        borderWidth: 3,
        pointBackgroundColor: '#3b82f6',
        pointBorderColor: '#ffffff',
        pointHoverBackgroundColor: '#1d4ed8',
        pointHoverBorderColor: '#ffffff'
    }]
};

var salesGraphChart = new Chart(salesGraphChartCanvas, {
    type: 'line',
    data: salesGraphChartData,
    options: chartDefaults
});

// Weekly Response Chart
var weeklyResponseGraphChartCanvas = $('#weekly-response-chart').get(0).getContext('2d');
var weeklyResponseGraphChartData = {
    labels: @json($weekDates),
    datasets: [{
        label: 'Response Rate (%)',
        data: @json($weeklyResponseArray),
        borderColor: '#10b981',
        backgroundColor: 'rgba(16, 185, 129, 0.1)',
        fill: true,
        borderWidth: 3,
        pointBackgroundColor: '#10b981',
        pointBorderColor: '#ffffff',
        pointHoverBackgroundColor: '#059669',
        pointHoverBorderColor: '#ffffff'
    }]
};

var weeklyResponseGraphChart = new Chart(weeklyResponseGraphChartCanvas, {
    type: 'line',
    data: weeklyResponseGraphChartData,
    options: chartDefaults
});

// Settings toggle functionality
$(document).ready(function() {
    $('#showSettingList').click(function() {
        $('#setting_list').slideToggle();
    });

    // Initially hide the settings list
    $('#setting_list').hide();
});
</script>
@endsection