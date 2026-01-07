@extends('layouts.customer')

@section('title', trans('customer.purchase_numbers'))

@section('extra-css')
    <link rel="stylesheet" href="{{asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css')}}">
    <link rel="stylesheet" href="{{asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css')}}">
    <link rel="stylesheet" href="{{asset('plugins/select2/css/select2.min.css')}}">
    <style>
        /* Modern Shadcn Design System */
        .content {
            background: #f8fafc;
            padding: 0.75rem;
        }

        /* Header Section */
        .page-header {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 1rem 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
        }

        .page-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1f2937;
            margin: 0 0 0.25rem 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .page-subtitle {
            color: #6b7280;
            font-size: 1rem;
            margin: 0;
            line-height: 1.5;
        }

        .header-actions {
            display: flex;
            gap: 0.75rem;
            align-items: center;
        }

        /* Stats Grid */
        .stats-container {
            margin-bottom: 1rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1rem;
        }

        .stat-card {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 1rem;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            transition: all 0.2s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--accent-color);
        }

        .stat-content {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .stat-info h3 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1f2937;
            margin: 0 0 0.125rem 0;
            line-height: 1;
        }

        .stat-info p {
            color: #6b7280;
            font-size: 0.8125rem;
            margin: 0;
            font-weight: 500;
        }

        .stat-icon {
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }

        /* Table Container */
        .table-container {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            overflow: hidden;
        }

        .table-header {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            background: #fafafa;
        }

        .table-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: #1f2937;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .table-actions {
            display: flex;
            gap: 0.75rem;
            align-items: center;
        }

        /* Enhanced DataTable Styling */
        .table-wrapper {
            padding: 0;
        }

        #numbers {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }

        #numbers thead th {
            background: #f8fafc;
            color: #374151;
            font-weight: 600;
            font-size: 0.875rem;
            padding: 0.75rem 1rem;
            text-align: left;
            border-bottom: 2px solid #e2e8f0;
            border-right: 1px solid #e2e8f0;
            white-space: nowrap;
        }

        #numbers thead th:last-child {
            border-right: none;
        }

        #numbers tbody td {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #f1f5f9;
            border-right: 1px solid #f1f5f9;
            color: #374151;
            font-size: 0.875rem;
            vertical-align: middle;
        }

        #numbers tbody td:last-child {
            border-right: none;
        }

        #numbers tbody tr:hover {
            background: #f8fafc;
        }

        #numbers tbody tr:last-child td {
            border-bottom: none;
        }

        /* DataTable Custom Elements */
        .dataTables_wrapper {
            padding: 0;
            margin: 0;
        }

        /* Ensure no double footers */
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_paginate {
            display: none !important;
        }

        /* Remove any DataTables highlighting or borders */
        .dataTables_wrapper {
            border: none !important;
            background: transparent !important;
        }

        .dataTables_wrapper .row {
            margin: 0 !important;
        }

        .dataTables_wrapper .col-sm-12 {
            padding: 0 !important;
        }

        .dataTables_length,
        .dataTables_filter {
            padding: 1rem 1.5rem;
            background: #fafafa;
            border-bottom: 1px solid #e2e8f0;
        }

        .dataTables_length {
            float: left;
        }

        .dataTables_filter {
            float: right;
            text-align: right;
        }

        .dataTables_info,
        .dataTables_paginate {
            padding: 1rem 1.5rem;
            background: #fafafa;
            border-top: 1px solid #e2e8f0;
        }

        .dataTables_info {
            float: left;
            color: #6b7280;
            font-size: 0.875rem;
        }

        .dataTables_paginate {
            float: right;
        }

        /* Modern DataTables Override Styling */
        .dataTables_filter {
            margin-bottom: 0 !important;
        }

        .dataTables_filter label {
            display: flex !important;
            align-items: center;
            gap: 0.75rem;
            font-weight: 500 !important;
            color: #374151 !important;
            font-size: 0.875rem !important;
            margin: 0 !important;
        }

        .dataTables_filter input {
            margin-left: 0 !important;
            padding: 0.625rem 1rem !important;
            border: 1px solid #d1d5db !important;
            border-radius: 8px !important;
            font-size: 0.875rem !important;
            background: white !important;
            transition: all 0.2s ease !important;
            width: 280px !important;
        }

        .dataTables_filter input:focus {
            outline: none !important;
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1) !important;
        }

        .dataTables_length label {
            display: flex !important;
            align-items: center;
            gap: 0.75rem;
            font-weight: 500 !important;
            color: #374151 !important;
            font-size: 0.875rem !important;
            margin: 0 !important;
        }

        .dataTables_length select {
            margin-left: 0 !important;
            margin-right: 0 !important;
            padding: 0.5rem 2rem 0.5rem 0.75rem !important;
            border: 1px solid #d1d5db !important;
            border-radius: 8px !important;
            font-size: 0.875rem !important;
            background: white url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e") no-repeat right 0.5rem center/1.5em 1.5em !important;
            appearance: none !important;
            cursor: pointer !important;
        }

        .dataTables_length select:focus {
            outline: none !important;
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1) !important;
        }

        /* Pagination Styling */
        .dataTables_paginate .paginate_button {
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            padding: 0.5rem 0.75rem !important;
            margin: 0 0.125rem !important;
            font-size: 0.875rem !important;
            font-weight: 500 !important;
            color: #374151 !important;
            background: white !important;
            border: 1px solid #d1d5db !important;
            border-radius: 6px !important;
            text-decoration: none !important;
            transition: all 0.2s ease !important;
            cursor: pointer !important;
            min-width: 2.5rem;
            height: 2.5rem;
        }

        .dataTables_paginate .paginate_button:hover {
            background: #f9fafb !important;
            border-color: #9ca3af !important;
            color: #374151 !important;
        }

        .dataTables_paginate .paginate_button.current {
            background: #3b82f6 !important;
            border-color: #3b82f6 !important;
            color: white !important;
        }

        .dataTables_paginate .paginate_button.current:hover {
            background: #2563eb !important;
            border-color: #2563eb !important;
            color: white !important;
        }

        .dataTables_paginate .paginate_button.disabled {
            background: #f9fafb !important;
            border-color: #e5e7eb !important;
            color: #9ca3af !important;
            cursor: not-allowed !important;
        }

        .dataTables_paginate .paginate_button.disabled:hover {
            background: #f9fafb !important;
            border-color: #e5e7eb !important;
            color: #9ca3af !important;
        }

        /* Info Text Styling */
        .dataTables_info {
            color: #6b7280 !important;
            font-size: 0.875rem !important;
            font-weight: 500 !important;
        }

        /* Processing Indicator */
        .dataTables_processing {
            position: absolute !important;
            top: 50% !important;
            left: 50% !important;
            transform: translate(-50%, -50%) !important;
            background: white !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 8px !important;
            padding: 1rem 1.5rem !important;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1) !important;
            color: #374151 !important;
            font-weight: 500 !important;
            z-index: 1000 !important;
        }

        /* Custom table controls */
        .table-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 1.5rem;
            background: #fafafa;
            border-bottom: 1px solid #e2e8f0;
            gap: 1rem;
        }

        .table-controls-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .table-controls-right {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        /* Hide default DataTables elements - Enhanced */
        .dataTables_length,
        .dataTables_filter,
        .dataTables_info,
        .dataTables_paginate,
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter,
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_paginate,
        .table-container .dataTables_length,
        .table-container .dataTables_filter,
        .table-container .dataTables_info,
        .table-container .dataTables_paginate {
            display: none !important;
            visibility: hidden !important;
            opacity: 0 !important;
            height: 0 !important;
            overflow: hidden !important;
        }

        /* Custom search and entries styling */
        .custom-search {
            position: relative;
        }

        .custom-search input {
            padding: 0.625rem 1rem 0.625rem 2.5rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 0.875rem;
            background: white;
            transition: all 0.2s ease;
            width: 300px;
        }

        .custom-search input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .custom-search .search-icon {
            position: absolute;
            left: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 0.875rem;
        }

        .custom-entries {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #374151;
            font-size: 0.875rem;
            font-weight: 500;
        }

        .custom-entries select {
            padding: 0.375rem 1.5rem 0.375rem 0.5rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 0.875rem;
            background: white url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e") no-repeat right 0.25rem center/1em 1em;
            appearance: none;
            cursor: pointer;
        }

        .custom-entries select:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        /* Custom Table Footer */
        .table-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 1.5rem;
            background: #fafafa;
            border-top: 1px solid #e2e8f0;
            gap: 1rem;
        }

        .table-info {
            color: #6b7280;
            font-size: 0.875rem;
            font-weight: 500;
        }

        .table-pagination {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .pagination-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.5rem 0.75rem;
            font-size: 0.875rem;
            font-weight: 500;
            color: #374151;
            background: white;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            text-decoration: none;
            transition: all 0.2s ease;
            cursor: pointer;
            min-width: 2.5rem;
            height: 2.5rem;
        }

        .pagination-btn:hover:not(.disabled) {
            background: #f9fafb;
            border-color: #9ca3af;
            color: #374151;
            text-decoration: none;
        }

        .pagination-btn.active {
            background: #3b82f6;
            border-color: #3b82f6;
            color: white;
        }

        .pagination-btn.active:hover {
            background: #2563eb;
            border-color: #2563eb;
            color: white;
        }

        .pagination-btn.disabled {
            background: #f9fafb;
            border-color: #e5e7eb;
            color: #9ca3af;
            cursor: not-allowed;
        }

        .pagination-btn.disabled:hover {
            background: #f9fafb;
            border-color: #e5e7eb;
            color: #9ca3af;
        }

        .pagination-dots {
            color: #9ca3af;
            font-weight: 500;
            padding: 0 0.5rem;
        }

        @media (max-width: 768px) {
            .table-footer {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .table-pagination {
                width: 100%;
                justify-content: center;
            }
        }

        /* Buttons */
        .btn-shadcn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
            font-weight: 500;
            border-radius: 8px;
            border: 1px solid transparent;
            transition: all 0.2s ease;
            cursor: pointer;
            text-decoration: none;
            gap: 0.5rem;
        }

        .btn-primary {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }

        .btn-primary:hover {
            background: #2563eb;
            border-color: #2563eb;
            color: white;
            text-decoration: none;
        }

        .btn-secondary {
            background: white;
            color: #374151;
            border-color: #d1d5db;
        }

        .btn-secondary:hover {
            background: #f9fafb;
            border-color: #9ca3af;
            color: #374151;
            text-decoration: none;
        }

        .btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.8125rem;
        }

        /* Modal Enhancements */
        .modal-content {
            border: none;
            border-radius: 12px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        .modal-header {
            padding: 1.5rem 1.5rem 1rem 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            background: #fafafa;
            border-radius: 12px 12px 0 0;
        }

        .modal-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: #1f2937;
        }

        .modal-body {
            padding: 1.5rem;
        }

        .modal-footer {
            padding: 1rem 1.5rem 1.5rem 1.5rem;
            border-top: 1px solid #e2e8f0;
            background: #fafafa;
            border-radius: 0 0 12px 12px;
        }

        /* Form Elements */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            color: #374151;
            margin-bottom: 0.5rem;
        }

        .form-control-shadcn {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 0.875rem;
            transition: all 0.2s ease;
        }

        .form-control-shadcn:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .input-group-shadcn {
            display: flex;
            border-radius: 8px;
            overflow: hidden;
        }

        .input-group-shadcn select {
            border-radius: 0;
            border-right: 0;
            min-width: 120px;
        }

        .input-group-shadcn input {
            border-radius: 0;
            border-left: 0;
            flex: 1;
        }

        /* Loading States */
        .loading-spinner {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: #6b7280;
            font-size: 0.875rem;
        }

        .loading-spinner i {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .content {
                padding: 0.5rem;
            }

            .page-header {
                padding: 0.75rem 1rem;
                flex-direction: column;
                align-items: flex-start;
                gap: 0.75rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
                gap: 0.75rem;
            }

            .table-header {
                padding: 0.75rem 1rem;
                flex-direction: column;
                align-items: flex-start;
                gap: 0.75rem;
            }

            #numbers thead th,
            #numbers tbody td {
                padding: 0.5rem 0.75rem;
            }

            .table-controls {
                padding: 0.5rem 1rem;
                flex-direction: column;
                align-items: flex-start;
                gap: 0.75rem;
            }

            .table-footer {
                padding: 0.5rem 1rem;
                flex-direction: column;
                align-items: flex-start;
                gap: 0.75rem;
            }
        }
    </style>
@endsection

@section('content')
    <!-- Main content -->
    <section class="content">
        <div class="row">
            <div class="col-12">
                <!-- Page Header -->
                <div class="page-header" style="display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <h1 class="page-title">
                            <i class="fas fa-phone" style="color: #3b82f6;"></i>
                            {{trans('customer.numbers_list')}}
                        </h1>
                        <p class="page-subtitle">Manage your phone numbers and configure forwarding settings</p>
                    </div>
                    <div class="header-actions">
                        <a href="{{route('customer.numbers.purchase')}}" class="btn-shadcn btn-primary">
                            <i class="fas fa-plus"></i>
                            {{trans('customer.purchase')}}
                        </a>
                    </div>
                </div>

                <!-- Stats Overview -->
                <div class="stats-container">
                    <div class="stats-grid">
            <div class="stat-card" style="--accent-color: #3b82f6;">
                <div class="stat-content">
                    <div class="stat-info">
                        <h3 id="total-numbers-count">-</h3>
                        <p>Total Numbers</p>
                    </div>
                    <div class="stat-icon" style="background: #eff6ff; color: #3b82f6;">
                        <i class="fas fa-phone"></i>
                    </div>
                </div>
            </div>
            <div class="stat-card" style="--accent-color: #10b981;">
                <div class="stat-content">
                    <div class="stat-info">
                        <h3 id="active-numbers-count">-</h3>
                        <p>Active Numbers</p>
                    </div>
                    <div class="stat-icon" style="background: #ecfdf5; color: #10b981;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
            </div>
            <div class="stat-card" style="--accent-color: #f59e0b;">
                <div class="stat-content">
                    <div class="stat-info">
                        <h3 id="expiring-soon-count">-</h3>
                        <p>Expiring Soon</p>
                    </div>
                    <div class="stat-icon" style="background: #fffbeb; color: #f59e0b;">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
            </div>
            <div class="stat-card" style="--accent-color: #8b5cf6;">
                <div class="stat-content">
                    <div class="stat-info">
                        <h3 id="monthly-cost-amount">-</h3>
                        <p>Monthly Cost</p>
                    </div>
                    <div class="stat-icon" style="background: #f5f3ff; color: #8b5cf6;">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                </div>
            </div>
                    </div>
                </div>

                <!-- Numbers Table -->
                <div class="table-container">
                    <div class="table-header" style="display: flex; justify-content: space-between; align-items: center;">
                        <h3 class="table-title">
                            <i class="fas fa-list"></i>
                            Phone Numbers
                        </h3>
                        <div class="table-actions">
                            <button class="btn-shadcn btn-secondary btn-sm" onclick="refreshTable()">
                                <i class="fas fa-sync-alt"></i>
                                Refresh
                            </button>
                        </div>
                    </div>

                    <!-- Custom Table Controls -->
                    <div class="table-controls">
                        <div class="table-controls-left">
                            <div class="custom-entries">
                                <span>Show</span>
                                <select id="custom-entries-select">
                                    <option value="10">10</option>
                                    <option value="25" selected>25</option>
                                    <option value="50">50</option>
                                    <option value="100">100</option>
                                </select>
                                <span>entries</span>
                            </div>
                        </div>
                        <div class="table-controls-right">
                            <div class="custom-search">
                                <i class="fas fa-search search-icon"></i>
                                <input type="text" id="custom-search-input" placeholder="Search phone numbers...">
                            </div>
                        </div>
                    </div>

                    <div class="table-wrapper">
                        <table id="numbers" class="table">
                            <thead>
                            <tr>
                                <th><i class="fas fa-phone" style="margin-right: 0.5rem; opacity: 0.7;"></i>{{trans('customer.number')}}</th>
                                <th><i class="fas fa-cogs" style="margin-right: 0.5rem; opacity: 0.7;"></i>Capability</th>
                                <th><i class="fas fa-dollar-sign" style="margin-right: 0.5rem; opacity: 0.7;"></i>{{trans('customer.cost')}}</th>
                                <th><i class="fas fa-share" style="margin-right: 0.5rem; opacity: 0.7;"></i>{{trans('customer.forward_to')}}</th>
                                <th><i class="fas fa-calendar" style="margin-right: 0.5rem; opacity: 0.7;"></i>{{trans('customer.purchase_date')}}</th>
                                <th><i class="fas fa-calendar-times" style="margin-right: 0.5rem; opacity: 0.7;"></i>{{trans('customer.expire_date')}}</th>
                                <th><i class="fas fa-ellipsis-h" style="margin-right: 0.5rem; opacity: 0.7;"></i>{{trans('customer.action')}}</th>
                            </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>

                    <!-- Custom Table Footer -->
                    <div class="table-footer">
                        <div class="table-info" id="custom-table-info">
                            Showing 0 to 0 of 0 numbers
                        </div>
                        <div class="table-pagination" id="custom-pagination">
                            <!-- Pagination buttons will be generated by JavaScript -->
                        </div>
                    </div>
                </div>
</div>

<!-- Forward Edit Modal -->
<div class="modal fade" id="modal-forward-edit" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form method="post" action="{{route('customer.numbers.update-forward')}}">
            @csrf
            <input type="hidden" id="customer_number_id" name="customer_number_id" value="">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-edit" style="margin-right: 0.5rem; color: #3b82f6;"></i>
                        {{trans('customer.change_forward_to')}}
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">{{trans('customer.forward_to')}}</label>
                        <div class="input-group-shadcn">
                            <select class="form-control-shadcn" id="forward_to_dial_code" name="forward_to_dial_code">
                                @foreach(getCountryCode() as $key=>$code)
                                    <option value="+{{$code['code']}}">+{{$code['code']}} {{$code['name']}}</option>
                                @endforeach
                            </select>
                            <input type="tel" class="form-control-shadcn" id="forward_to" name="forward_to"
                                   placeholder="Enter phone number">
                        </div>
                    </div>

                    <div style="background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px; padding: 1rem; margin-top: 1rem;">
                        <div style="display: flex; align-items: center; gap: 0.5rem; color: #0369a1; font-size: 0.875rem; margin-bottom: 0.5rem;">
                            <i class="fas fa-info-circle"></i>
                            <span style="font-weight: 500;">Forwarding Information</span>
                        </div>
                        <p style="color: #0369a1; font-size: 0.8125rem; margin: 0; line-height: 1.4;">
                            All incoming calls to this number will be forwarded to the specified destination number.
                        </p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-shadcn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times"></i>
                        {{trans('customer.cancel')}}
                    </button>
                    <button type="submit" class="btn-shadcn btn-primary">
                        <i class="fas fa-check"></i>
                        {{trans('customer.update')}}
                    </button>
                </div>
            </div>
        </form>
    </div>
            </div>
        </div>
    </section>
@endsection

@section('extra-scripts')
    <script src="{{asset('plugins/datatables/jquery.dataTables.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-responsive/js/dataTables.responsive.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-responsive/js/responsive.bootstrap4.min.js')}}"></script>
    <script src="{{asset('plugins/select2/js/select2.full.min.js')}}"></script>

    <script>
        "use strict";

        let numbersTable;

        $(document).ready(function() {
            console.log('Initializing DataTable...');

            // Initialize DataTable with basic configuration first
            numbersTable = $('#numbers').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                pageLength: 25,
                ajax: '{{route('customer.numbers.get.numbers')}}',
                columns: [
                    { "data": "number", "name": "number" },
                    { "data": "capability" },
                    { "data": "cost" },
                    { "data": "forward_to" },
                    { "data": "purchased_at" },
                    { "data": "expire_date" },
                    { "data": "action", "orderable": false }
                ],
                language: {
                    processing: '<div style="text-align: center; padding: 2rem;"><i class="fas fa-spinner fa-spin"></i> Loading...</div>',
                    emptyTable: 'No phone numbers found',
                    zeroRecords: 'No matching records found'
                },
                drawCallback: function(settings) {
                    console.log('DataTable draw callback triggered');
                    if (settings.json) {
                        updateStatsCards(settings.json);
                    }
                    // Update custom footer after table draws
                    setTimeout(function() {
                        updateCustomFooter();
                    }, 100);
                },
                initComplete: function(settings, json) {
                    console.log('DataTable initialized successfully', json);
                    // Force hide any DataTables elements that might appear
                    hideDataTablesElements();
                }
            });

            // Setup custom table controls
            setupCustomControls();

            // Initialize Select2 for modal
            $('#forward_to_dial_code').select2({
                theme: 'bootstrap4',
                dropdownParent: $('#modal-forward-edit'),
                placeholder: 'Select country code',
                allowClear: false
            });

            // Animate stats cards on load
            animateStatsCards();

            // Periodic cleanup to ensure DataTables elements stay hidden
            setInterval(hideDataTablesElements, 1000);
        });

        // Update stats cards with real data
        function updateStatsCards(data) {
            console.log('Updating stats with data:', data);
            if (data && data.recordsTotal !== undefined) {
                $('#total-numbers-count').text(data.recordsTotal || 0);
                $('#active-numbers-count').text(data.recordsTotal || 0);
                $('#expiring-soon-count').text('0');
                $('#monthly-cost-amount').text('$0.00');
            } else {
                console.log('No valid data for stats update');
                $('#total-numbers-count').text('0');
                $('#active-numbers-count').text('0');
                $('#expiring-soon-count').text('0');
                $('#monthly-cost-amount').text('$0.00');
            }
        }

        // Animate stats cards entrance
        function animateStatsCards() {
            $('.stat-card').each(function(index) {
                $(this).css({
                    'opacity': '0',
                    'transform': 'translateY(20px)'
                }).delay(index * 100).animate({
                    'opacity': '1'
                }, 600, function() {
                    $(this).css('transform', 'translateY(0)');
                });
            });
        }

        // Forward-to modal functionality
        $(document).on('click', '.change-forward-to', function (e) {
            e.preventDefault();
            const id = $(this).data('id');
            const forwardTo = $(this).data('forward-to');
            const dialCode = $(this).data('forward-to-code');

            $('#forward_to').val(forwardTo || '');
            $('#forward_to_dial_code').val(dialCode || '').trigger('change');
            $('#customer_number_id').val(id);

            $('#modal-forward-edit').modal('show');
        });

        // Refresh table function
        function refreshTable() {
            if (numbersTable) {
                numbersTable.ajax.reload(null, false);
                showNotification('Data refreshed successfully', 'success');
            }
        }

        // Enhanced form validation
        $('#forward_to').on('input', function() {
            const value = $(this).val().replace(/\D/g, '');
            const isValid = value.length >= 10 && value.length <= 15;

            if (isValid || value === '') {
                $(this).css({
                    'border-color': '#d1d5db',
                    'box-shadow': 'none'
                });
            } else {
                $(this).css({
                    'border-color': '#ef4444',
                    'box-shadow': '0 0 0 3px rgba(239, 68, 68, 0.1)'
                });
            }
        });

        // Force hide DataTables elements
        function hideDataTablesElements() {
            // Hide all DataTables default elements with multiple methods
            const elementsToHide = [
                '.dataTables_length',
                '.dataTables_filter',
                '.dataTables_info',
                '.dataTables_paginate'
            ];

            elementsToHide.forEach(selector => {
                $(selector).hide().css({
                    'display': 'none !important',
                    'visibility': 'hidden',
                    'opacity': '0',
                    'height': '0',
                    'overflow': 'hidden'
                });
            });

            // Also remove any highlighting classes
            $('.dataTables_wrapper').removeClass('table-responsive');
            $('.dataTables_info').remove();
            $('.dataTables_paginate').remove();
        }

        // Setup custom table controls
        function setupCustomControls() {
            // Hide default DataTables controls
            hideDataTablesElements();

            // Custom entries per page
            $('#custom-entries-select').on('change', function() {
                const value = $(this).val();
                numbersTable.page.len(parseInt(value)).draw();
            });

            // Custom search
            let searchTimeout;
            $('#custom-search-input').on('input', function() {
                const searchValue = $(this).val();
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(function() {
                    numbersTable.search(searchValue).draw();
                }, 300); // Debounce search
            });

            // Clear search on escape
            $('#custom-search-input').on('keydown', function(e) {
                if (e.key === 'Escape') {
                    $(this).val('');
                    numbersTable.search('').draw();
                }
            });
        }

        // Update custom table footer
        function updateCustomFooter() {
            try {
                const info = numbersTable.page.info();

                // Update info text
                const start = info.recordsDisplay === 0 ? 0 : info.start + 1;
                const end = info.end;
                const total = info.recordsDisplay;
                const filtered = info.recordsTotal;

                let infoText = `Showing ${start} to ${end} of ${total} numbers`;
                if (total !== filtered) {
                    infoText += ` (filtered from ${filtered} total)`;
                }

                $('#custom-table-info').text(infoText);

                // Update pagination
                updateCustomPagination(info);
            } catch (error) {
                console.log('Error updating custom footer:', error);
            }
        }

        // Update custom pagination
        function updateCustomPagination(info) {
            const pagination = $('#custom-pagination');
            pagination.empty();

            const currentPage = info.page + 1;
            const totalPages = info.pages;

            if (totalPages <= 1) {
                return; // No pagination needed
            }

            // Previous button
            const prevDisabled = currentPage === 1 ? 'disabled' : '';
            pagination.append(`
                <button class="pagination-btn ${prevDisabled}" data-page="${currentPage - 2}">
                    <i class="fas fa-chevron-left"></i>
                </button>
            `);

            // Page numbers
            let startPage = Math.max(1, currentPage - 2);
            let endPage = Math.min(totalPages, currentPage + 2);

            // Adjust range if we're near the beginning or end
            if (endPage - startPage < 4) {
                if (startPage === 1) {
                    endPage = Math.min(totalPages, startPage + 4);
                } else if (endPage === totalPages) {
                    startPage = Math.max(1, endPage - 4);
                }
            }

            // First page and dots if needed
            if (startPage > 1) {
                pagination.append(`<button class="pagination-btn" data-page="0">1</button>`);
                if (startPage > 2) {
                    pagination.append(`<span class="pagination-dots">...</span>`);
                }
            }

            // Page number buttons
            for (let i = startPage; i <= endPage; i++) {
                const active = i === currentPage ? 'active' : '';
                pagination.append(`
                    <button class="pagination-btn ${active}" data-page="${i - 1}">${i}</button>
                `);
            }

            // Last page and dots if needed
            if (endPage < totalPages) {
                if (endPage < totalPages - 1) {
                    pagination.append(`<span class="pagination-dots">...</span>`);
                }
                pagination.append(`<button class="pagination-btn" data-page="${totalPages - 1}">${totalPages}</button>`);
            }

            // Next button
            const nextDisabled = currentPage === totalPages ? 'disabled' : '';
            pagination.append(`
                <button class="pagination-btn ${nextDisabled}" data-page="${currentPage}">
                    <i class="fas fa-chevron-right"></i>
                </button>
            `);

            // Add click handlers
            pagination.find('.pagination-btn:not(.disabled)').on('click', function() {
                const page = parseInt($(this).data('page'));
                if (!isNaN(page)) {
                    numbersTable.page(page).draw(false);
                }
            });
        }

        // Notification function
        function showNotification(message, type = 'info') {
            // You can integrate with your existing notification system
            console.log(`${type.toUpperCase()}: ${message}`);
        }
    </script>
@endsection