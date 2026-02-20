@extends('layouts.customer')

@section('title', trans('customer.campaigns'))

@section('extra-css')
    <link rel="stylesheet" href="{{asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css')}}">
    <link rel="stylesheet" href="{{asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css')}}">
    <style>
        /* ============================================
           MODERN CAMPAIGN LIST - SHADCN/UI INSPIRED
           ============================================ */

        :root {
            --campaign-primary: #3b82f6;
            --campaign-primary-light: #dbeafe;
            --campaign-success: #10b981;
            --campaign-success-light: #d1fae5;
            --campaign-warning: #f59e0b;
            --campaign-warning-light: #fef3c7;
            --campaign-danger: #ef4444;
            --campaign-danger-light: #fee2e2;
            --campaign-muted: #6b7280;
            --campaign-border: #e5e7eb;
            --campaign-background: #f9fafb;
            --campaign-card-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            --campaign-card-shadow-hover: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        .campaign-container {
            background: var(--campaign-background);
            min-height: 100vh;
            padding: 2rem 0;
        }

        .campaign-header {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--campaign-card-shadow);
            border: 1px solid var(--campaign-border);
        }

        .campaign-header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1.5rem;
        }

        .campaign-title-section {
            flex: 1;
            min-width: 300px;
        }

        .campaign-main-title {
            font-size: 2rem;
            font-weight: 700;
            color: #1f2937;
            margin: 0 0 0.5rem 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .campaign-subtitle {
            color: var(--campaign-muted);
            font-size: 1rem;
            margin: 0;
            line-height: 1.5;
        }

        .campaign-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .campaign-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.875rem;
            text-decoration: none;
            transition: all 0.2s ease;
            border: none;
            cursor: pointer;
        }

        .campaign-btn-primary {
            background: var(--campaign-primary);
            color: white;
        }

        .campaign-btn-primary:hover {
            background: #2563eb;
            color: white;
            text-decoration: none;
            transform: translateY(-1px);
            box-shadow: var(--campaign-card-shadow-hover);
        }

        .campaign-btn-secondary {
            background: white;
            color: var(--campaign-primary);
            border: 1px solid var(--campaign-border);
        }

        .campaign-btn-secondary:hover {
            background: var(--campaign-primary-light);
            color: var(--campaign-primary);
            text-decoration: none;
            border-color: var(--campaign-primary);
        }

        /* Filters Section */
        .campaign-filters {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--campaign-card-shadow);
            border: 1px solid var(--campaign-border);
        }

        .campaign-filters-header {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .campaign-filters-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: #1f2937;
            margin: 0;
        }

        .campaign-filters-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            align-items: end;
        }

        .campaign-filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .campaign-filter-label {
            font-size: 0.875rem;
            font-weight: 500;
            color: #374151;
        }

        .campaign-filter-input {
            padding: 0.75rem;
            border: 1px solid var(--campaign-border);
            border-radius: 6px;
            font-size: 0.875rem;
            transition: all 0.2s ease;
            background: white;
        }

        .campaign-filter-input:focus {
            outline: none;
            border-color: var(--campaign-primary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        /* Campaign Grid */
        .campaign-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 1.5rem;
        }

        .campaign-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            border: 1px solid var(--campaign-border);
            box-shadow: var(--campaign-card-shadow);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .campaign-card:hover {
            box-shadow: var(--campaign-card-shadow-hover);
            transform: translateY(-2px);
        }

        .campaign-card-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 1rem;
        }

        .campaign-card-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1f2937;
            margin: 0 0 0.5rem 0;
            line-height: 1.4;
        }

        .campaign-card-status {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .campaign-status-active {
            background: var(--campaign-success-light);
            color: var(--campaign-success);
        }

        .campaign-status-pending {
            background: var(--campaign-warning-light);
            color: var(--campaign-warning);
        }

        .campaign-status-completed {
            background: var(--campaign-primary-light);
            color: var(--campaign-primary);
        }

        .campaign-status-cancelled {
            background: var(--campaign-danger-light);
            color: var(--campaign-danger);
        }

        .campaign-card-meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .campaign-meta-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .campaign-meta-label {
            font-size: 0.75rem;
            color: var(--campaign-muted);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .campaign-meta-value {
            font-size: 0.875rem;
            color: #1f2937;
            font-weight: 600;
        }

        .campaign-card-actions {
            display: flex;
            gap: 0.5rem;
            padding-top: 1rem;
            border-top: 1px solid var(--campaign-border);
        }

        .campaign-action-btn {
            flex: 0 0 calc(50% - 0.25rem);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
            border: 1px solid var(--campaign-border);
            background: white;
            color: #374151;
        }

        .campaign-action-btn:hover {
            background: var(--campaign-background);
            color: #1f2937;
            text-decoration: none;
            border-color: var(--campaign-muted);
        }

        .campaign-action-btn-primary {
            background: var(--campaign-primary);
            color: white;
            border-color: var(--campaign-primary);
        }

        .campaign-action-btn-primary:hover {
            background: #2563eb;
            color: white;
            border-color: #2563eb;
        }

        /* Empty State */
        .campaign-empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 12px;
            border: 1px solid var(--campaign-border);
            box-shadow: var(--campaign-card-shadow);
        }

        .campaign-empty-icon {
            font-size: 4rem;
            color: var(--campaign-muted);
            margin-bottom: 1rem;
        }

        .campaign-empty-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .campaign-empty-text {
            color: var(--campaign-muted);
            margin-bottom: 2rem;
        }

        /* Loading Animation */
        .campaign-loading {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 4rem;
        }

        .campaign-spinner {
            width: 40px;
            height: 40px;
            border: 3px solid var(--campaign-border);
            border-top: 3px solid var(--campaign-primary);
            border-radius: 50%;
            animation: campaign-spin 1s linear infinite;
        }

        @keyframes campaign-spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .campaign-container {
                padding: 1rem 0;
            }

            .campaign-header {
                padding: 1.5rem;
                margin-bottom: 1.5rem;
            }

            .campaign-header-content {
                flex-direction: column;
                align-items: stretch;
            }

            .campaign-title-section {
                min-width: auto;
            }

            .campaign-main-title {
                font-size: 1.5rem;
            }

            .campaign-actions {
                width: 100%;
                justify-content: stretch;
            }

            .campaign-btn {
                flex: 1;
                justify-content: center;
            }

            .campaign-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .campaign-filters-content {
                grid-template-columns: 1fr;
            }
        }

        /* Campaign Selection & Bulk Actions */
        .campaign-bulk-actions {
            background: white;
            border-radius: 12px;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--campaign-card-shadow);
            border: 1px solid var(--campaign-border);
            display: none;
            align-items: center;
            gap: 1rem;
            transition: all 0.3s ease;
        }

        .campaign-bulk-actions.active {
            display: flex;
            animation: slideDown 0.3s ease-out;
        }

        .campaign-selection-info {
            flex: 1;
            font-size: 0.875rem;
            color: #374151;
            font-weight: 500;
        }

        .campaign-selection-info .count {
            color: var(--campaign-primary);
            font-weight: 600;
        }

        .campaign-bulk-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
            border: 1px solid var(--campaign-border);
            background: white;
            color: #374151;
            cursor: pointer;
        }

        .campaign-bulk-btn:hover {
            background: var(--campaign-background);
            color: #1f2937;
            text-decoration: none;
            border-color: var(--campaign-muted);
        }

        .campaign-bulk-btn.danger {
            background: var(--campaign-danger);
            color: white;
            border-color: var(--campaign-danger);
        }

        .campaign-bulk-btn.danger:hover {
            background: #dc2626;
            color: white;
            border-color: #dc2626;
        }

        /* Campaign Card Selection */
        .campaign-card {
            animation: campaignFadeInUp 0.5s ease-out forwards;
            opacity: 0;
            transform: translateY(20px);
            cursor: pointer;
            user-select: none;
        }

        .campaign-card.selected {
            border-color: var(--campaign-primary);
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2), var(--campaign-card-shadow-hover);
            background: rgba(59, 130, 246, 0.02);
        }

        .campaign-card-checkbox {
            position: absolute;
            top: 1rem;
            right: 1rem;
            width: 20px;
            height: 20px;
            background: white;
            border: 2px solid var(--campaign-border);
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .campaign-card-checkbox:hover {
            border-color: var(--campaign-primary);
            background: var(--campaign-primary-light);
        }

        .campaign-card-checkbox.checked {
            background: var(--campaign-primary);
            border-color: var(--campaign-primary);
        }

        .campaign-card-checkbox.checked::after {
            content: '✓';
            color: white;
            font-size: 12px;
            font-weight: bold;
        }

        /* Modal/Dialog Styles */
        .modal-backdrop {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .modal-backdrop.active {
            opacity: 1;
            visibility: visible;
        }

        .modal-content {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            max-width: 500px;
            width: 90%;
            margin: 1rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            transform: scale(0.95) translateY(20px);
            transition: all 0.3s ease;
        }

        .modal-backdrop.active .modal-content {
            transform: scale(1) translateY(0);
        }

        .modal-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }

        .modal-icon {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: var(--campaign-danger-light);
            color: var(--campaign-danger);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .modal-title {
            font-size: 1rem;
            font-weight: 600;
            color: #1f2937;
            margin: 0;
        }

        .modal-description {
            color: var(--campaign-muted);
            font-size: 0.875rem;
            line-height: 1.5;
            margin-bottom: 2rem;
        }

        .modal-actions {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
            padding-top: 0.5rem;
            margin-top: 0.5rem;
            border-top: 1px solid var(--campaign-border);
        }

        .modal-actions .campaign-btn {
            padding: 0.5rem 1rem;
            font-size: 0.8125rem;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(100%);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .campaign-card:nth-child(1) { animation-delay: 0.1s; }
        .campaign-card:nth-child(2) { animation-delay: 0.2s; }
        .campaign-card:nth-child(3) { animation-delay: 0.3s; }
        .campaign-card:nth-child(4) { animation-delay: 0.4s; }
        .campaign-card:nth-child(5) { animation-delay: 0.5s; }
        .campaign-card:nth-child(6) { animation-delay: 0.6s; }

        @keyframes campaignFadeInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Hide the old DataTable */
        #contacts_wrapper {
            display: none;
        }

        /* Statistics Modal Styles - Compact & Sleek */
        .statistics-modal-content {
            max-width: 700px;
            max-height: 85vh;
            overflow-y: auto;
        }

        .modal-header-stats {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid var(--campaign-border);
        }

        .stats-header-left {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .modal-icon-stats {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background: var(--campaign-primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.125rem;
        }

        .stats-subtitle {
            font-size: 0.75rem;
            color: var(--campaign-muted);
            margin: 0.125rem 0 0 0;
        }

        .stats-close-btn {
            background: transparent;
            border: none;
            font-size: 1.25rem;
            color: var(--campaign-muted);
            cursor: pointer;
            padding: 0.375rem;
            border-radius: 6px;
            transition: all 0.2s ease;
            line-height: 1;
        }

        .stats-close-btn:hover {
            background: var(--campaign-background);
            color: #1f2937;
        }

        .stats-loading {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            gap: 0.75rem;
        }

        .stats-spinner {
            width: 32px;
            height: 32px;
            border: 3px solid var(--campaign-border);
            border-top-color: var(--campaign-primary);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .stats-content {
            animation: fadeIn 0.3s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.75rem;
            margin-bottom: 1rem;
        }

        .stat-card {
            background: white;
            border-radius: 8px;
            padding: 0.875rem;
            border: 1px solid var(--campaign-border);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.2s ease;
        }

        .stat-card:hover {
            border-color: var(--campaign-primary);
            transform: translateY(-1px);
        }

        .stat-card-primary { border-left: 3px solid var(--campaign-primary); }
        .stat-card-success { border-left: 3px solid var(--campaign-success); }
        .stat-card-danger { border-left: 3px solid var(--campaign-danger); }
        .stat-card-warning { border-left: 3px solid var(--campaign-warning); }

        .stat-icon {
            width: 36px;
            height: 36px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }

        .stat-card-primary .stat-icon { background: var(--campaign-primary-light); color: var(--campaign-primary); }
        .stat-card-success .stat-icon { background: var(--campaign-success-light); color: var(--campaign-success); }
        .stat-card-danger .stat-icon { background: var(--campaign-danger-light); color: var(--campaign-danger); }
        .stat-card-warning .stat-icon { background: var(--campaign-warning-light); color: var(--campaign-warning); }

        .stat-details {
            flex: 1;
        }

        .stat-label {
            font-size: 0.75rem;
            color: var(--campaign-muted);
            margin: 0 0 0.125rem 0;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0;
            color: #1f2937;
            line-height: 1;
        }

        .stat-percentage {
            display: inline-block;
            font-size: 0.6875rem;
            font-weight: 600;
            margin-left: 0.375rem;
            padding: 0.125rem 0.375rem;
            border-radius: 4px;
            background: rgba(0,0,0,0.05);
        }

        .stats-section {
            background: var(--campaign-background);
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
        }

        .section-header {
            margin-bottom: 0.75rem;
        }

        .section-title {
            font-size: 0.875rem;
            font-weight: 600;
            color: #1f2937;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.375rem;
        }

        .link-stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.75rem;
            margin-bottom: 0.75rem;
        }

        .link-stat-card {
            background: white;
            border-radius: 6px;
            padding: 0.75rem;
            text-align: center;
            border: 1px solid var(--campaign-border);
        }

        .link-stat-label {
            font-size: 0.6875rem;
            color: var(--campaign-muted);
            margin: 0 0 0.25rem 0;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .link-stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--campaign-primary);
            margin: 0;
        }

        .links-list {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .link-item {
            background: white;
            border-radius: 6px;
            padding: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            border: 1px solid var(--campaign-border);
            transition: all 0.2s ease;
        }

        .link-item:hover {
            border-color: var(--campaign-primary);
            transform: translateX(2px);
        }

        .link-url {
            flex: 1;
            font-size: 0.8125rem;
            color: var(--campaign-primary);
            text-decoration: none;
            word-break: break-all;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
        }

        .link-url:hover {
            text-decoration: underline;
        }

        .link-clicks {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--campaign-primary);
            background: var(--campaign-primary-light);
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            white-space: nowrap;
        }
    </style>
@endsection

@section('content')
    <div class="campaign-container">
        <div class="container-fluid">
            <!-- Modern Header -->
            <div class="campaign-header">
                <div class="campaign-header-content">
                    <div class="campaign-title-section">
                        <h1 class="campaign-main-title">
                            <i class="fas fa-bullhorn" style="color: var(--campaign-primary);"></i>
                            Campaigns
                        </h1>
                        <p class="campaign-subtitle">
                            Manage and monitor your SMS campaigns. Create templates and contact groups before starting new campaigns.
                        </p>
                    </div>
                    <div class="campaign-actions">
                        <a href="{{route('customer.campaign.report')}}" class="campaign-btn campaign-btn-secondary" target="_blank">
                            <i class="fas fa-chart-bar"></i>
                            Reports
                        </a>
                        <a href="{{route('customer.campaign.create.beta')}}" class="campaign-btn campaign-btn-primary">
                            <i class="fas fa-plus"></i>
                            New Campaign
                        </a>
                    </div>
                </div>
            </div>

            <!-- Filters Section -->
            <div class="campaign-filters">
                <div class="campaign-filters-header">
                    <i class="fas fa-filter" style="color: var(--campaign-muted);"></i>
                    <h3 class="campaign-filters-title">Filter Campaigns</h3>
                </div>
                <div class="campaign-filters-content">
                    <div class="campaign-filter-group">
                        <label class="campaign-filter-label">Search</label>
                        <input type="text" id="campaign-search" class="campaign-filter-input" placeholder="Search by campaign title...">
                    </div>
                    <div class="campaign-filter-group">
                        <label class="campaign-filter-label">Status</label>
                        <select id="campaign-status-filter" class="campaign-filter-input">
                            <option value="">All Statuses</option>
                            <option value="active">Active</option>
                            <option value="pending">Pending</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="campaign-filter-group">
                        <label class="campaign-filter-label">Date Range</label>
                        <input type="date" id="campaign-date-filter" class="campaign-filter-input">
                    </div>
                    <div class="campaign-filter-group">
                        <label class="campaign-filter-label">&nbsp;</label>
                        <button type="button" id="clear-filters" class="campaign-btn campaign-btn-secondary">
                            <i class="fas fa-times"></i>
                            Clear Filters
                        </button>
                    </div>
                </div>
            </div>

            <!-- Bulk Actions Bar -->
            <div id="campaign-bulk-actions" class="campaign-bulk-actions">
                <div class="campaign-selection-info">
                    <span class="count" id="selected-count">0</span> campaigns selected
                </div>
                <button type="button" id="select-all-btn" class="campaign-bulk-btn">
                    <i class="fas fa-check-square"></i>
                    Select All
                </button>
                <button type="button" id="deselect-all-btn" class="campaign-bulk-btn">
                    <i class="fas fa-square"></i>
                    Deselect All
                </button>
                <button type="button" id="bulk-delete-btn" class="campaign-bulk-btn danger">
                    <i class="fas fa-trash"></i>
                    Delete Selected
                </button>
            </div>

            <!-- Campaign Grid -->
            <div id="campaign-grid" class="campaign-grid">
                <!-- Loading State -->
                <div class="campaign-loading">
                    <div class="campaign-spinner"></div>
                </div>
            </div>

            <!-- Empty State (hidden by default) -->
            <div id="campaign-empty" class="campaign-empty-state" style="display: none;">
                <div class="campaign-empty-icon">
                    <i class="fas fa-bullhorn"></i>
                </div>
                <h3 class="campaign-empty-title">No Campaigns Found</h3>
                <p class="campaign-empty-text">You haven't created any campaigns yet. Start by creating your first campaign to reach your audience.</p>
                <a href="{{route('customer.campaign.create')}}" class="campaign-btn campaign-btn-primary">
                    <i class="fas fa-plus"></i>
                    Create Your First Campaign
                </a>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div id="delete-confirmation-modal" class="modal-backdrop">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="modal-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h3 class="modal-title">Delete Campaigns</h3>
                </div>
                <p class="modal-description" id="delete-modal-description">
                    Are you sure you want to delete these campaigns? This action cannot be undone and all campaign data will be permanently removed.
                </p>
                <div class="modal-actions">
                    <button type="button" id="cancel-delete" class="campaign-btn campaign-btn-secondary">
                        Cancel
                    </button>
                    <button type="button" id="confirm-delete" class="campaign-btn campaign-btn-primary danger">
                        <i class="fas fa-trash"></i>
                        Delete Campaigns
                    </button>
                </div>
            </div>
        </div>

        <!-- Campaign Statistics Modal -->
        <div id="statistics-modal" class="modal-backdrop">
            <div class="modal-content statistics-modal-content">
                <div class="modal-header-stats">
                    <div class="stats-header-left">
                        <div class="modal-icon-stats">
                            <i class="fas fa-chart-bar"></i>
                        </div>
                        <div>
                            <h3 class="modal-title" id="stats-campaign-title">Campaign Statistics</h3>
                            <p class="stats-subtitle" id="stats-campaign-subtitle">Loading campaign details...</p>
                        </div>
                    </div>
                    <button type="button" id="close-stats-modal" class="stats-close-btn">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <!-- Loading State -->
                <div id="stats-loading" class="stats-loading">
                    <div class="stats-spinner"></div>
                    <p>Loading statistics...</p>
                </div>

                <!-- Statistics Content -->
                <div id="stats-content" class="stats-content" style="display: none;">
                    <!-- Stats Grid -->
                    <div class="stats-grid">
                        <div class="stat-card stat-card-primary">
                            <div class="stat-icon">
                                <i class="fas fa-paper-plane"></i>
                            </div>
                            <div class="stat-details">
                                <p class="stat-label">Total Messages</p>
                                <h4 class="stat-value" id="stat-total">0</h4>
                            </div>
                        </div>
                        <div class="stat-card stat-card-success">
                            <div class="stat-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="stat-details">
                                <p class="stat-label">Delivered</p>
                                <h4 class="stat-value" id="stat-delivered">0</h4>
                                <span class="stat-percentage" id="stat-delivered-percent">0%</span>
                            </div>
                        </div>
                        <div class="stat-card stat-card-danger">
                            <div class="stat-icon">
                                <i class="fas fa-exclamation-circle"></i>
                            </div>
                            <div class="stat-details">
                                <p class="stat-label">Failed</p>
                                <h4 class="stat-value" id="stat-failed">0</h4>
                                <span class="stat-percentage" id="stat-failed-percent">0%</span>
                            </div>
                        </div>
                        <div class="stat-card stat-card-warning">
                            <div class="stat-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="stat-details">
                                <p class="stat-label">Running/Paused</p>
                                <h4 class="stat-value" id="stat-running">0</h4>
                            </div>
                        </div>
                    </div>

                    <!-- Link Tracking Section -->
                    <div class="stats-section" id="link-tracking-section" style="display: none;">
                        <div class="section-header">
                            <h4 class="section-title">
                                <i class="fas fa-link"></i>
                                Link Click Tracking
                            </h4>
                        </div>
                        <div class="link-stats-grid">
                            <div class="link-stat-card">
                                <p class="link-stat-label">Total Clicks</p>
                                <h3 class="link-stat-value" id="link-total-clicks">0</h3>
                            </div>
                            <div class="link-stat-card">
                                <p class="link-stat-label">Unique Contacts</p>
                                <h3 class="link-stat-value" id="link-unique-contacts">0</h3>
                            </div>
                        </div>
                        <div class="links-list" id="links-list">
                            <!-- Links will be populated here -->
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="modal-actions">
                        <a href="#" id="view-full-report-btn" class="campaign-btn campaign-btn-primary" target="_blank">
                            <i class="fas fa-external-link-alt"></i>
                            View Full Report
                        </a>
                        <button type="button" id="close-stats-modal-btn" class="campaign-btn campaign-btn-secondary">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Keep original table hidden for DataTable functionality -->
    <div style="display: none;">
        <table id="contacts" class="table table-striped table-bordered dt-responsive nowrap">
            <thead>
            <tr>
                <th>Title</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Start Time</th>
                <th>End Time</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
            </thead>
        </table>
    </div>
@endsection

@section('extra-scripts')
    <script src="{{asset('plugins/datatables/jquery.dataTables.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-responsive/js/dataTables.responsive.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-responsive/js/responsive.bootstrap4.min.js')}}"></script>

    <script>
        "use strict";

        // Modern Campaign Management System
        class CampaignManager {
            constructor() {
                this.campaigns = [];
                this.filteredCampaigns = [];
                this.selectedCampaigns = new Set();
                this.interval = null;
                this.init();
            }

            init() {
                this.initDataTable();
                this.bindEvents();
                this.loadCampaigns();
                this.startImportStatusCheck();
            }

            // Initialize hidden DataTable for backend compatibility
            initDataTable() {
                this.dataTable = $('#contacts').DataTable({
                    processing: true,
                    serverSide: true,
                    responsive: true,
                    ajax: '{{route('customer.get.campaings')}}',
                    columns: [
                        { "data": "title", "name": "campaigns.title" },
                        { "data": "start_date" },
                        { "data": "end_date" },
                        { "data": "start_time" },
                        { "data": "end_time" },
                        { "data": "status" },
                        { "data": "action" }
                    ],
                    fnInitComplete: (oSettings, json) => {
                        this.processCampaignData(json);
                    },
                    fnDrawCallback: (oSettings) => {
                        const json = oSettings.json;
                        if (json) {
                            this.processCampaignData(json);
                        }
                    }
                });
            }

            // Process DataTable data and convert to card format
            processCampaignData(json) {
                if (json && json.data) {
                    console.log('Processing campaign data:', json.data.slice(0, 2)); // Debug: show first 2 campaigns
                    this.campaigns = json.data.map(campaign => ({
                        id: campaign.id || Math.random().toString(36).substr(2, 9),
                        title: campaign.title || 'Untitled Campaign',
                        start_date: campaign.start_date || '',
                        end_date: campaign.end_date || '',
                        start_time: campaign.start_time || '',
                        end_time: campaign.end_time || '',
                        updated_at: campaign.updated_at || '',
                        sent_count: campaign.sent_count || 0,
                        responses_count: campaign.responses_count || 0,
                        status: this.parseStatus(campaign.status),
                        action: campaign.action || '',
                        created_at: campaign.created_at || new Date().toISOString()
                    }));

                    this.filteredCampaigns = [...this.campaigns];
                    this.renderCampaigns();
                }
            }

            // Parse status from HTML content
            parseStatus(statusHtml) {
                if (!statusHtml) return 'pending';

                const statusText = $(statusHtml).text().toLowerCase().trim();

                if (statusText.includes('active') || statusText.includes('running')) return 'active';
                if (statusText.includes('completed') || statusText.includes('finished')) return 'completed';
                if (statusText.includes('failed') || statusText.includes('import failed')) return 'failed';
                if (statusText.includes('cancelled') || statusText.includes('stopped')) return 'cancelled';
                if (statusText.includes('importing')) return 'importing';

                return 'pending';
            }

            // Load campaigns initially
            loadCampaigns() {
                const grid = document.getElementById('campaign-grid');
                grid.innerHTML = `
                    <div class="campaign-loading">
                        <div class="campaign-spinner"></div>
                    </div>
                `;
            }

            // Render campaigns as cards
            renderCampaigns() {
                const grid = document.getElementById('campaign-grid');
                const emptyState = document.getElementById('campaign-empty');

                if (this.filteredCampaigns.length === 0) {
                    grid.style.display = 'none';
                    emptyState.style.display = 'block';
                    return;
                }

                grid.style.display = 'grid';
                emptyState.style.display = 'none';

                grid.innerHTML = this.filteredCampaigns.map((campaign, index) => `
                    <div class="campaign-card" data-campaign-id="${campaign.id}" style="animation-delay: ${index * 0.1}s">
                        <div class="campaign-card-checkbox" data-campaign-id="${campaign.id}"></div>
                        <div class="campaign-card-header">
                            <div>
                                <h3 class="campaign-card-title">${campaign.title}</h3>
                            </div>
                            <span class="campaign-card-status campaign-status-${campaign.status}">
                                ${campaign.status}
                            </span>
                        </div>

                        <div class="campaign-card-meta">
                            <div class="campaign-meta-item">
                                <span class="campaign-meta-label">Start Date</span>
                                <span class="campaign-meta-value">${this.formatDate(campaign.start_date)}</span>
                            </div>
                            <div class="campaign-meta-item">
                                <span class="campaign-meta-label">End Date</span>
                                <span class="campaign-meta-value">${campaign.status === 'running' || campaign.status === 'active' ? '--' : this.formatDate(campaign.end_date)}</span>
                            </div>
                            <div class="campaign-meta-item">
                                <span class="campaign-meta-label">Start Time</span>
                                <span class="campaign-meta-value">${this.formatStartTime(campaign.start_date, campaign.start_time)}</span>
                            </div>
                            <div class="campaign-meta-item">
                                <span class="campaign-meta-label">${campaign.status === 'completed' ? 'Completed At' : 'End Time'}</span>
                                <span class="campaign-meta-value">${campaign.status === 'running' || campaign.status === 'active' ? '--' : (campaign.status === 'completed' && campaign.updated_at ? this.formatTimeFromDateTime(campaign.updated_at) : (campaign.end_time || 'Not set'))}</span>
                            </div>
                            <div class="campaign-meta-item">
                                <span class="campaign-meta-label">SMS Sent</span>
                                <span class="campaign-meta-value">${this.formatNumber(campaign.sent_count)}</span>
                            </div>
                            <div class="campaign-meta-item">
                                <span class="campaign-meta-label">Responses</span>
                                <span class="campaign-meta-value">${this.formatNumber(campaign.responses_count)}</span>
                            </div>
                        </div>

                        <div class="campaign-card-actions">
                            ${this.renderActionButtons(campaign)}
                        </div>
                    </div>
                `).join('');

                // Add selection event listeners after rendering
                this.addSelectionListeners();
            }

            // Format date for display
            formatDate(dateStr) {
                if (!dateStr) return 'Not set';
                try {
                    const date = new Date(dateStr);
                    return date.toLocaleDateString('en-US', {
                        year: 'numeric',
                        month: 'short',
                        day: 'numeric'
                    });
                } catch (e) {
                    return dateStr;
                }
            }

            // Format datetime for display (shows time only)
            formatDateTime(dateTimeStr) {
                if (!dateTimeStr) return 'Not set';
                try {
                    const date = new Date(dateTimeStr);
                    return date.toLocaleTimeString('en-US', {
                        hour: '2-digit',
                        minute: '2-digit',
                        hour12: false
                    });
                } catch (e) {
                    return dateTimeStr;
                }
            }

            // Format datetime to time only in user's local timezone (for completed_at)
            formatTimeFromDateTime(dateTimeStr) {
                if (!dateTimeStr) return 'Not set';
                try {
                    // updated_at comes as ISO format: "2026-02-04T17:19:39.000000Z"
                    var date = new Date(dateTimeStr);
                    if (isNaN(date.getTime())) return 'Not set';
                    return date.toLocaleTimeString('en-US', {
                        hour: '2-digit',
                        minute: '2-digit',
                        hour12: false
                    });
                } catch (e) {
                    return 'Not set';
                }
            }

            // Format start time to user's local timezone using date + time
            formatStartTime(startDate, startTime) {
                if (!startDate || !startTime) return startTime || 'Not set';
                try {
                    // Combine date (2026-02-04) and time (17:03) into ISO format
                    var isoStr = startDate + 'T' + startTime + ':00Z';
                    var date = new Date(isoStr);
                    if (isNaN(date.getTime())) return startTime;
                    return date.toLocaleTimeString('en-US', {
                        hour: '2-digit',
                        minute: '2-digit',
                        hour12: false
                    });
                } catch (e) {
                    return startTime;
                }
            }

            // Format number with commas
            formatNumber(num) {
                if (num === null || num === undefined) return '0';
                return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            }

            // Render action buttons from original action HTML
            renderActionButtons(campaign) {
                // Always show View and Export buttons
                return `
                    <a href="#" class="campaign-action-btn campaign-view-stats" data-campaign-id="${campaign.id}" data-campaign-title="${campaign.title}">
                        <i class="fas fa-eye"></i>
                        View
                    </a>
                    <a href="/campaign/export/${campaign.id}" class="campaign-action-btn campaign-action-btn-primary">
                        <i class="fas fa-download"></i>
                        Export
                    </a>
                `;
            }

            // Add selection event listeners
            addSelectionListeners() {
                // Campaign card checkboxes
                document.querySelectorAll('.campaign-card-checkbox').forEach(checkbox => {
                    checkbox.addEventListener('click', (e) => {
                        e.stopPropagation();
                        const campaignId = checkbox.dataset.campaignId;
                        this.toggleCampaignSelection(campaignId);
                    });
                });

                // View statistics buttons
                document.querySelectorAll('.campaign-view-stats').forEach(button => {
                    button.addEventListener('click', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        const campaignId = button.dataset.campaignId;
                        const campaignTitle = button.dataset.campaignTitle;
                        this.showCampaignStatistics(campaignId, campaignTitle);
                    });
                });

                // Campaign card click (but not checkbox)
                document.querySelectorAll('.campaign-card').forEach(card => {
                    card.addEventListener('click', (e) => {
                        // Don't trigger if clicking actions or checkbox
                        if (e.target.closest('.campaign-card-actions') || e.target.closest('.campaign-card-checkbox')) {
                            return;
                        }

                        const campaignId = card.dataset.campaignId;
                        this.toggleCampaignSelection(campaignId);
                    });
                });
            }

            // Toggle individual campaign selection
            toggleCampaignSelection(campaignId) {
                if (this.selectedCampaigns.has(campaignId)) {
                    this.selectedCampaigns.delete(campaignId);
                } else {
                    this.selectedCampaigns.add(campaignId);
                }
                this.updateSelectionUI();
            }

            // Update selection UI
            updateSelectionUI() {
                const count = this.selectedCampaigns.size;
                const bulkActions = document.getElementById('campaign-bulk-actions');
                const selectedCount = document.getElementById('selected-count');

                // Update selected count
                if (selectedCount) {
                    selectedCount.textContent = count;
                }

                // Show/hide bulk actions
                if (count > 0) {
                    bulkActions?.classList.add('active');
                } else {
                    bulkActions?.classList.remove('active');
                }

                // Update card and checkbox states
                document.querySelectorAll('.campaign-card').forEach(card => {
                    const campaignId = card.dataset.campaignId;
                    const checkbox = card.querySelector('.campaign-card-checkbox');

                    if (this.selectedCampaigns.has(campaignId)) {
                        card.classList.add('selected');
                        checkbox?.classList.add('checked');
                    } else {
                        card.classList.remove('selected');
                        checkbox?.classList.remove('checked');
                    }
                });
            }

            // Select all visible campaigns
            selectAllCampaigns() {
                this.filteredCampaigns.forEach(campaign => {
                    this.selectedCampaigns.add(campaign.id);
                });
                this.updateSelectionUI();
            }

            // Deselect all campaigns
            deselectAllCampaigns() {
                this.selectedCampaigns.clear();
                this.updateSelectionUI();
            }

            // Show delete confirmation modal
            showDeleteConfirmation() {
                const count = this.selectedCampaigns.size;
                const modal = document.getElementById('delete-confirmation-modal');
                const description = document.getElementById('delete-modal-description');

                if (description) {
                    description.textContent = `Are you sure you want to delete ${count} campaign${count > 1 ? 's' : ''}? This action cannot be undone and all campaign data will be permanently removed.`;
                }

                modal?.classList.add('active');
            }

            // Hide delete confirmation modal
            hideDeleteConfirmation() {
                const modal = document.getElementById('delete-confirmation-modal');
                modal?.classList.remove('active');
            }

            // Delete selected campaigns
            async deleteSelectedCampaigns() {
                const selectedIds = Array.from(this.selectedCampaigns);

                if (selectedIds.length === 0) {
                    return;
                }

                // Debug logging
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                console.log('Attempting to delete campaigns:', selectedIds);
                console.log('Route URL:', '{{route("customer.campaign.bulk-delete")}}');
                console.log('CSRF Token:', csrfToken);

                try {
                    const response = await fetch('{{route("customer.campaign.bulk-delete")}}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            campaign_ids: selectedIds
                        })
                    });

                    console.log('Response status:', response.status);
                    console.log('Response headers:', response.headers);

                    if (!response.ok) {
                        const errorText = await response.text();
                        console.error('Response error:', errorText);
                        throw new Error(`HTTP ${response.status}: ${errorText}`);
                    }

                    const result = await response.json();
                    console.log('Response result:', result);

                    if (result.success) {
                        // Show success message
                        this.showNotification(`Successfully deleted ${selectedIds.length} campaign${selectedIds.length > 1 ? 's' : ''}`, 'success');

                        // Refresh the page after a brief delay
                        setTimeout(() => {
                            window.location.reload();
                        }, 1000);
                    } else {
                        throw new Error(result.message || 'Failed to delete campaigns');
                    }
                } catch (error) {
                    console.error('Error deleting campaigns:', error);
                    this.showNotification('Failed to delete campaigns. Please try again.', 'error');
                }

                this.hideDeleteConfirmation();
            }

            // Show notification
            showNotification(message, type = 'info') {
                // Simple notification - you could enhance this with a proper notification system
                const notification = document.createElement('div');
                notification.className = `notification notification-${type}`;
                notification.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: ${type === 'success' ? 'var(--campaign-success)' : 'var(--campaign-danger)'};
                    color: white;
                    padding: 1rem 1.5rem;
                    border-radius: 8px;
                    box-shadow: var(--campaign-card-shadow-hover);
                    z-index: 10000;
                    animation: slideInRight 0.3s ease-out;
                `;
                notification.textContent = message;

                document.body.appendChild(notification);

                setTimeout(() => {
                    notification.remove();
                }, 5000);
            }

            // Show campaign statistics modal
            async showCampaignStatistics(campaignId, campaignTitle) {
                const modal = document.getElementById('statistics-modal');
                const loading = document.getElementById('stats-loading');
                const content = document.getElementById('stats-content');
                const titleEl = document.getElementById('stats-campaign-title');
                const subtitleEl = document.getElementById('stats-campaign-subtitle');
                const fullReportBtn = document.getElementById('view-full-report-btn');

                // Show modal and loading state
                modal?.classList.add('active');
                loading.style.display = 'flex';
                content.style.display = 'none';

                // Update title
                if (titleEl) titleEl.textContent = campaignTitle || 'Campaign Statistics';
                if (subtitleEl) subtitleEl.textContent = `Campaign ID: ${campaignId}`;
                if (fullReportBtn) fullReportBtn.href = `/campaign/statistic/${campaignId}`;

                try {
                    // Fetch statistics directly from queue data
                    const statsResponse = await $.ajax({
                        url: '{{route("customer.get.campaings")}}',
                        type: 'GET',
                        dataType: 'json'
                    });

                    // Find this campaign in the data
                    const campaign = statsResponse.data.find(c => c.id == campaignId);

                    if (campaign) {
                        // Fetch detailed queue statistics
                        await this.fetchQueueStatistics(campaignId);

                        // Fetch link tracking data
                        await this.fetchLinkTracking(campaignId);

                        // Hide loading, show content
                        loading.style.display = 'none';
                        content.style.display = 'block';
                    } else {
                        throw new Error('Campaign not found');
                    }

                } catch (error) {
                    console.error('Error fetching statistics:', error);
                    loading.innerHTML = `
                        <div style="text-align: center; color: var(--campaign-danger);">
                            <i class="fas fa-exclamation-circle" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                            <p>Failed to load statistics. Please try again.</p>
                            <p style="font-size: 0.875rem; margin-top: 0.5rem;">${error.message}</p>
                        </div>
                    `;
                }
            }

            // Fetch campaign statistics from database (works for both old and new campaigns)
            async fetchQueueStatistics(campaignId) {
                try {
                    const response = await $.ajax({
                        url: '/campaign/stats/' + campaignId,
                        type: 'GET',
                        dataType: 'json'
                    });

                    if (response.status === 'success' && response.data) {
                        const stats = response.data;

                        // Calculate percentages
                        const deliveredPercent = stats.total > 0 ? ((stats.delivered / stats.total) * 100).toFixed(1) : 0;
                        const failedPercent = stats.total > 0 ? ((stats.failed / stats.total) * 100).toFixed(1) : 0;

                        // Update statistics display
                        document.getElementById('stat-total').textContent = stats.total.toLocaleString();
                        document.getElementById('stat-delivered').textContent = stats.delivered.toLocaleString();
                        document.getElementById('stat-failed').textContent = stats.failed.toLocaleString();
                        document.getElementById('stat-running').textContent = stats.running.toLocaleString();
                        document.getElementById('stat-delivered-percent').textContent = `${deliveredPercent}%`;
                        document.getElementById('stat-failed-percent').textContent = `${failedPercent}%`;
                    } else {
                        throw new Error('Invalid response from server');
                    }

                } catch (error) {
                    console.error('Error fetching campaign statistics:', error);
                    // Set default values
                    document.getElementById('stat-total').textContent = '0';
                    document.getElementById('stat-delivered').textContent = '0';
                    document.getElementById('stat-failed').textContent = '0';
                    document.getElementById('stat-running').textContent = '0';
                    document.getElementById('stat-delivered-percent').textContent = '0%';
                    document.getElementById('stat-failed-percent').textContent = '0%';
                }
            }


            // Fetch link tracking data
            async fetchLinkTracking(campaignId) {
                try {
                    const response = await $.ajax({
                        url: '/campaign/overview/' + campaignId,
                        type: 'GET',
                        dataType: 'html'
                    });

                    // Parse HTML to extract link data
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(response, 'text/html');

                    // Get total clicked from dashboard counter
                    const dashboardCounters = doc.querySelectorAll('.dashboard_counter');
                    const totalClicked = dashboardCounters[0]?.textContent?.trim() || '0';

                    // Get link select dropdown
                    const linkSelect = doc.querySelector('select[name="short_url"]');

                    if (linkSelect && linkSelect.options.length > 1) {
                        // Show link tracking section
                        const section = document.getElementById('link-tracking-section');
                        section.style.display = 'block';

                        // Update total clicks
                        document.getElementById('link-total-clicks').textContent = totalClicked;

                        // Get unique contacts count from table
                        const tableRows = doc.querySelectorAll('table tbody tr');
                        const uniqueContacts = new Set();
                        tableRows.forEach(row => {
                            const cells = row.querySelectorAll('td');
                            if (cells.length >= 3) {
                                const number = cells[2]?.textContent?.trim();
                                if (number && number !== 'No Data Available') {
                                    uniqueContacts.add(number);
                                }
                            }
                        });
                        document.getElementById('link-unique-contacts').textContent = uniqueContacts.size;

                        // Display links
                        const linksList = document.getElementById('links-list');
                        linksList.innerHTML = '';

                        // Loop through all link options (skip first "Select URL" option)
                        for (let i = 1; i < linkSelect.options.length; i++) {
                            const option = linkSelect.options[i];
                            const url = option.textContent.trim();
                            const linkId = option.value;

                            const linkItem = document.createElement('div');
                            linkItem.className = 'link-item';
                            linkItem.innerHTML = `
                                <a href="${url}" target="_blank" class="link-url" title="${url}">${url}</a>
                                <span class="link-clicks" data-link-id="${linkId}">
                                    <i class="fas fa-spinner fa-spin"></i>
                                </span>
                            `;
                            linksList.appendChild(linkItem);

                            // Fetch individual link clicks
                            this.fetchLinkClicks(campaignId, linkId, linkItem.querySelector('.link-clicks'));
                        }
                    } else {
                        // No links found, hide section
                        document.getElementById('link-tracking-section').style.display = 'none';
                    }
                } catch (error) {
                    console.error('Error fetching link tracking:', error);
                    document.getElementById('link-tracking-section').style.display = 'none';
                }
            }

            // Fetch individual link click count
            async fetchLinkClicks(campaignId, linkId, element) {
                try {
                    const data = await $.ajax({
                        url: '{{route("customer.shortlink.url.statistic")}}',
                        type: 'GET',
                        data: {
                            id: linkId,
                            campaign_id: campaignId
                        },
                        dataType: 'json'
                    });

                    if (data.status === 'success') {
                        const clicks = data.clicked || 0;
                        element.innerHTML = `<strong>${clicks}</strong> click${clicks !== 1 ? 's' : ''}`;
                    } else {
                        element.textContent = '0 clicks';
                    }
                } catch (error) {
                    console.error('Error fetching link clicks:', error);
                    element.textContent = '0 clicks';
                }
            }

            // Hide statistics modal
            hideStatisticsModal() {
                const modal = document.getElementById('statistics-modal');
                modal?.classList.remove('active');
            }

            // Bind filter events
            bindEvents() {
                const searchInput = document.getElementById('campaign-search');
                const statusFilter = document.getElementById('campaign-status-filter');
                const dateFilter = document.getElementById('campaign-date-filter');
                const clearFilters = document.getElementById('clear-filters');

                searchInput?.addEventListener('input', () => this.applyFilters());
                statusFilter?.addEventListener('change', () => this.applyFilters());
                dateFilter?.addEventListener('change', () => this.applyFilters());
                clearFilters?.addEventListener('click', () => this.clearFilters());

                // Bulk action buttons
                const selectAllBtn = document.getElementById('select-all-btn');
                const deselectAllBtn = document.getElementById('deselect-all-btn');
                const bulkDeleteBtn = document.getElementById('bulk-delete-btn');

                selectAllBtn?.addEventListener('click', () => this.selectAllCampaigns());
                deselectAllBtn?.addEventListener('click', () => this.deselectAllCampaigns());
                bulkDeleteBtn?.addEventListener('click', () => this.showDeleteConfirmation());

                // Delete modal controls
                const cancelDeleteBtn = document.getElementById('cancel-delete');
                const confirmDeleteBtn = document.getElementById('confirm-delete');
                const deleteModal = document.getElementById('delete-confirmation-modal');

                cancelDeleteBtn?.addEventListener('click', () => this.hideDeleteConfirmation());
                confirmDeleteBtn?.addEventListener('click', () => this.deleteSelectedCampaigns());

                // Statistics modal controls
                const closeStatsBtn = document.getElementById('close-stats-modal');
                const closeStatsBtn2 = document.getElementById('close-stats-modal-btn');
                const statsModal = document.getElementById('statistics-modal');

                closeStatsBtn?.addEventListener('click', () => this.hideStatisticsModal());
                closeStatsBtn2?.addEventListener('click', () => this.hideStatisticsModal());

                // Close modals when clicking backdrop
                deleteModal?.addEventListener('click', (e) => {
                    if (e.target === deleteModal) {
                        this.hideDeleteConfirmation();
                    }
                });

                statsModal?.addEventListener('click', (e) => {
                    if (e.target === statsModal) {
                        this.hideStatisticsModal();
                    }
                });

                // Close modals with Escape key
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') {
                        this.hideDeleteConfirmation();
                        this.hideStatisticsModal();
                    }
                });
            }

            // Apply filters to campaigns
            applyFilters() {
                const searchTerm = document.getElementById('campaign-search')?.value.toLowerCase() || '';
                const statusFilter = document.getElementById('campaign-status-filter')?.value || '';
                const dateFilter = document.getElementById('campaign-date-filter')?.value || '';

                this.filteredCampaigns = this.campaigns.filter(campaign => {
                    const matchesSearch = campaign.title.toLowerCase().includes(searchTerm);
                    const matchesStatus = !statusFilter || campaign.status === statusFilter;
                    const matchesDate = !dateFilter || campaign.start_date.includes(dateFilter);

                    return matchesSearch && matchesStatus && matchesDate;
                });

                this.renderCampaigns();
            }

            // Clear all filters
            clearFilters() {
                document.getElementById('campaign-search').value = '';
                document.getElementById('campaign-status-filter').value = '';
                document.getElementById('campaign-date-filter').value = '';
                this.filteredCampaigns = [...this.campaigns];
                this.renderCampaigns();
            }

            // Start import status checking
            startImportStatusCheck() {
                this.interval = setInterval(() => this.checkImportingStatus(), 5000);
            }

            // Check importing status
            checkImportingStatus() {
                const importingCampaigns = this.campaigns.filter(c => c.status === 'importing');

                if (importingCampaigns.length > 0) {
                    const ids = importingCampaigns.map(c => c.id);

                    $.ajax({
                        type: 'GET',
                        url: '{{route('customer.campaign.check.import.status')}}',
                        data: { ids: JSON.stringify(ids) },
                        success: (res) => {
                            if (res.status === 'success' && res.data > 0) {
                                this.dataTable.ajax.reload(null, false);
                            }
                        }
                    });
                } else if (this.interval) {
                    clearInterval(this.interval);
                }
            }

            // Refresh campaigns
            refresh() {
                this.dataTable.ajax.reload(null, false);
            }
        }

        // Initialize campaign manager when DOM is ready
        $(document).ready(() => {
            window.campaignManager = new CampaignManager();
        });
    </script>
@endsection
