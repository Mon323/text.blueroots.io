@extends('layouts.customer')

@section('title', 'Contacts')

@section('extra-css')
    <link rel="stylesheet" href="{{asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css')}}">
    <link rel="stylesheet" href="{{asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css')}}">
    <style>
        /* ============================================
           MODERN CONTACTS PAGE - SHADCN/UI INSPIRED
           ============================================ */

        :root {
            --contacts-primary: #0ea5e9;
            --contacts-primary-light: #e0f2fe;
            --contacts-success: #10b981;
            --contacts-success-light: #d1fae5;
            --contacts-warning: #f59e0b;
            --contacts-warning-light: #fef3c7;
            --contacts-danger: #ef4444;
            --contacts-danger-light: #fee2e2;
            --contacts-muted: #6b7280;
            --contacts-border: #e5e7eb;
            --contacts-background: #f8fafc;
            --contacts-card-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            --contacts-card-shadow-hover: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        body {
            background: var(--contacts-background) !important;
        }

        .contacts-container {
            background: var(--contacts-background);
            min-height: 100vh;
            padding: 2rem 0;
        }

        /* Modern Header */
        .contacts-header {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--contacts-card-shadow);
            border: 1px solid var(--contacts-border);
        }

        .contacts-header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 2rem;
        }

        .contacts-title-section {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .contacts-icon {
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, var(--contacts-primary) 0%, #0284c7 100%);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.75rem;
            box-shadow: 0 8px 25px rgba(14, 165, 233, 0.3);
        }

        .contacts-main-title {
            font-size: 2.25rem;
            font-weight: 700;
            color: #111827;
            margin: 0;
            line-height: 1.2;
        }

        .contacts-subtitle {
            font-size: 1.125rem;
            color: var(--contacts-muted);
            margin: 0.5rem 0 0 0;
            line-height: 1.5;
        }

        .contacts-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .contacts-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.875rem;
            transition: all 0.2s ease;
            border: none;
            cursor: pointer;
            text-decoration: none;
            line-height: 1;
            white-space: nowrap;
        }

        .contacts-btn-primary {
            background: linear-gradient(135deg, var(--contacts-primary) 0%, #0284c7 100%);
            color: white;
            box-shadow: 0 4px 14px 0 rgba(14, 165, 233, 0.4);
        }

        .contacts-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px 0 rgba(14, 165, 233, 0.6);
            color: white;
            text-decoration: none;
        }

        .contacts-btn-secondary {
            background: #f3f4f6;
            color: #374151;
            border: 1px solid #d1d5db;
        }

        .contacts-btn-secondary:hover {
            background: #e5e7eb;
            color: #374151;
            text-decoration: none;
        }

        .contacts-btn-danger {
            background: linear-gradient(135deg, var(--contacts-danger) 0%, #dc2626 100%);
            color: white;
            box-shadow: 0 4px 14px 0 rgba(239, 68, 68, 0.4);
        }

        .contacts-btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px 0 rgba(239, 68, 68, 0.6);
            color: white;
            text-decoration: none;
        }

        /* Hide delete selected button by default, only show when items are selected */
        #delete-selected {
            display: none;
        }

        #delete-selected.show {
            display: inline-flex;
        }

        /* Statistics Dashboard */
        .contacts-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .contacts-stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--contacts-card-shadow);
            border: 1px solid var(--contacts-border);
            transition: all 0.2s ease;
        }

        .contacts-stat-card:hover {
            box-shadow: var(--contacts-card-shadow-hover);
            transform: translateY(-2px);
        }

        .contacts-stat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
        }

        .contacts-stat-title {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--contacts-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .contacts-stat-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
        }

        .contacts-stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #111827;
            line-height: 1;
        }

        .contacts-stat-change {
            font-size: 0.75rem;
            margin-top: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .contacts-stat-change.positive {
            color: var(--contacts-success);
        }

        .contacts-stat-change.negative {
            color: var(--contacts-danger);
        }

        /* Filters */
        .contacts-filters {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--contacts-card-shadow);
            border: 1px solid var(--contacts-border);
        }

        .contacts-filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            align-items: end;
        }

        .contacts-filter-group {
            display: flex;
            flex-direction: column;
        }

        .contacts-filter-label {
            font-size: 0.875rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
        }

        .contacts-filter-input {
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
            background: white;
            transition: all 0.2s ease;
            width: 100%;
        }

        .contacts-filter-input:focus {
            outline: none;
            border-color: var(--contacts-primary);
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1);
        }

        /* Contacts Table (shadcn-style) */
        .contacts-table-wrapper {
            border-radius: 0.5rem;
            border: 1px solid var(--contacts-border);
            overflow: hidden;
            background: white;
        }

        .contacts-table {
            width: 100%;
            caption-side: bottom;
            font-size: 0.875rem;
        }

        .contacts-table thead {
            border-bottom: 1px solid var(--contacts-border);
        }

        .contacts-table th {
            height: 3rem;
            padding: 0.75rem 1rem;
            text-align: left;
            font-weight: 600;
            color: #374151;
            background: linear-gradient(to bottom, #f9fafb, #f3f4f6);
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            white-space: nowrap;
        }

        .contacts-table tbody tr {
            border-bottom: 1px solid var(--contacts-border);
            transition: all 0.15s ease;
        }

        .contacts-table tbody tr:nth-child(even) {
            background: #fafafa;
        }

        .contacts-table tbody tr:hover {
            background: #f0f9ff !important;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
        }

        .contacts-table tbody tr.selected {
            background: rgba(14, 165, 233, 0.08) !important;
            border-color: rgba(14, 165, 233, 0.3);
        }

        .contacts-table tbody tr:last-child {
            border-bottom: none;
        }

        .contacts-table td {
            padding: 0.75rem 1rem;
            vertical-align: middle;
            color: #111827;
        }

        .contact-checkbox-cell {
            width: 3rem;
        }

        #prev-page:hover:not(:disabled),
        #next-page:hover:not(:disabled) {
            background: #f9fafb;
            border-color: #9ca3af;
        }

        #prev-page:disabled,
        #next-page:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        #per-page-select:hover {
            border-color: #9ca3af;
        }

        #per-page-select:focus {
            outline: 2px solid var(--contacts-primary);
            outline-offset: 2px;
        }

        .contact-checkbox {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .contact-header {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 1rem;
            padding-right: 2rem;
        }

        .contact-avatar {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--contacts-primary) 0%, #0284c7 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1.125rem;
            flex-shrink: 0;
        }

        .contact-info {
            flex: 1;
            min-width: 0;
        }

        .contact-name {
            font-size: 1.125rem;
            font-weight: 600;
            color: #111827;
            margin: 0 0 0.25rem 0;
            line-height: 1.4;
        }

        .contact-phone {
            font-size: 0.875rem;
            color: var(--contacts-primary);
            font-weight: 500;
            margin: 0;
        }

        .contact-details {
            display: grid;
            gap: 0.75rem;
        }

        .contact-detail {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.8125rem;
        }

        .contact-detail-icon {
            color: var(--contacts-muted);
            width: 16px;
            text-align: center;
            flex-shrink: 0;
        }

        .contact-detail-text {
            color: #374151;
            min-width: 0;
            word-break: break-word;
        }

        .contact-actions {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #f3f4f6;
            display: flex;
            gap: 0.5rem;
        }

        .contact-action-btn {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 0.8125rem;
            font-weight: 500;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .contact-action-edit {
            background: var(--contacts-primary-light);
            color: var(--contacts-primary);
        }

        .contact-action-edit:hover {
            background: #bae6fd;
            color: var(--contacts-primary);
            text-decoration: none;
        }

        .contact-action-delete {
            background: var(--contacts-danger-light);
            color: var(--contacts-danger);
        }

        .contact-action-delete:hover {
            background: #fecaca;
            color: var(--contacts-danger);
            text-decoration: none;
        }

        /* Loading and Empty States */
        .contacts-loading {
            text-align: center;
            padding: 3rem;
            color: var(--contacts-muted);
        }

        .contacts-empty {
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: 12px;
            box-shadow: var(--contacts-card-shadow);
            border: 1px solid var(--contacts-border);
        }

        .contacts-empty-icon {
            font-size: 3rem;
            color: var(--contacts-muted);
            margin-bottom: 1rem;
        }

        .contacts-empty-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #111827;
            margin-bottom: 0.5rem;
        }

        .contacts-empty-text {
            color: var(--contacts-muted);
            margin-bottom: 1.5rem;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .contacts-container {
                padding: 1rem 0;
            }

            .contacts-header {
                padding: 1.5rem;
                margin-bottom: 1.5rem;
            }

            .contacts-header-content {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .contacts-actions {
                width: 100%;
                justify-content: flex-start;
            }

            .contacts-btn {
                flex: 1;
                justify-content: center;
                min-width: 0;
            }

            .contacts-stats {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }

            .contacts-filters-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .contacts-table-wrapper {
                overflow-x: auto;
            }

            .contacts-table {
                min-width: 600px;
            }

            .contacts-table th,
            .contacts-table td {
                padding: 0.5rem;
                font-size: 0.8rem;
            }

            /* Mobile pagination controls */
            #prev-page, #next-page {
                padding: 0.4rem 0.75rem;
                font-size: 0.8rem;
            }

            #prev-page i, #next-page i {
                display: none;
            }

            .contact-header {
                flex-direction: row;
                align-items: center;
            }

            .contact-actions {
                flex-direction: column;
            }

            .contact-action-btn {
                text-align: center;
            }
        }

        /* Hide original DataTable */
        .table-body {
            display: none;
        }
    </style>
@endsection

@section('content')
    <div class="contacts-container">
        <div class="container-fluid">
            <!-- Modern Header -->
            <div class="contacts-header">
                <div class="contacts-header-content">
                    <div class="contacts-title-section">
                        <div class="contacts-icon">
                            <i class="fas fa-address-book"></i>
                        </div>
                        <div>
                            <h1 class="contacts-main-title">Contacts</h1>
                            <p class="contacts-subtitle">Manage your contact database and customer information</p>
                        </div>
                    </div>
                    <div class="contacts-actions">
                        <button class="contacts-btn contacts-btn-danger" id="delete-selected">
                            <i class="fas fa-trash"></i>
                            Delete Selected
                        </button>
                        <button class="contacts-btn contacts-btn-danger" id="delete-all-contacts">
                            <i class="fas fa-trash-alt"></i>
                            Delete All Contacts
                        </button>
                        <a href="{{route('customer.contact.import.contacts')}}" class="contacts-btn contacts-btn-secondary">
                            <i class="fas fa-file-import"></i>
                            Import
                        </a>
                        <a href="{{route('customer.contacts.create')}}" class="contacts-btn contacts-btn-primary">
                            <i class="fas fa-plus"></i>
                            New Contact
                        </a>
                    </div>
                </div>
            </div>

            <!-- Statistics Dashboard -->
            <div class="contacts-stats">
                <div class="contacts-stat-card">
                    <div class="contacts-stat-header">
                        <span class="contacts-stat-title">Total Contacts</span>
                        <div class="contacts-stat-icon" style="background: var(--contacts-primary-light); color: var(--contacts-primary);">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <div class="contacts-stat-value" id="total-contacts">-</div>
                    <div class="contacts-stat-change positive">
                        <i class="fas fa-arrow-up"></i>
                        <span>All contacts in database</span>
                    </div>
                </div>

                <div class="contacts-stat-card">
                    <div class="contacts-stat-header">
                        <span class="contacts-stat-title">With Email</span>
                        <div class="contacts-stat-icon" style="background: var(--contacts-success-light); color: var(--contacts-success);">
                            <i class="fas fa-envelope"></i>
                        </div>
                    </div>
                    <div class="contacts-stat-value" id="contacts-with-email">-</div>
                    <div class="contacts-stat-change positive">
                        <i class="fas fa-check"></i>
                        <span>Email addresses available</span>
                    </div>
                </div>

                <div class="contacts-stat-card">
                    <div class="contacts-stat-header">
                        <span class="contacts-stat-title">With Company</span>
                        <div class="contacts-stat-icon" style="background: var(--contacts-warning-light); color: var(--contacts-warning);">
                            <i class="fas fa-building"></i>
                        </div>
                    </div>
                    <div class="contacts-stat-value" id="contacts-with-company">-</div>
                    <div class="contacts-stat-change positive">
                        <i class="fas fa-briefcase"></i>
                        <span>Business contacts</span>
                    </div>
                </div>

                <div class="contacts-stat-card">
                    <div class="contacts-stat-header">
                        <span class="contacts-stat-title">Selected</span>
                        <div class="contacts-stat-icon" style="background: var(--contacts-danger-light); color: var(--contacts-danger);">
                            <i class="fas fa-check-square"></i>
                        </div>
                    </div>
                    <div class="contacts-stat-value" id="selected-contacts">0</div>
                    <div class="contacts-stat-change">
                        <i class="fas fa-mouse-pointer"></i>
                        <span>Currently selected</span>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="contacts-filters">
                <div class="contacts-filters-grid">
                    <div class="contacts-filter-group">
                        <label class="contacts-filter-label">Search Contacts</label>
                        <input type="text" class="contacts-filter-input" id="search-input" placeholder="Search by name, phone, or email...">
                    </div>
                    <div class="contacts-filter-group">
                        <label class="contacts-filter-label">Filter by Company</label>
                        <input type="text" class="contacts-filter-input" id="company-filter" placeholder="Filter by company name...">
                    </div>
                    <div class="contacts-filter-group">
                        <label class="contacts-filter-label">Filter by City</label>
                        <input type="text" class="contacts-filter-input" id="city-filter" placeholder="Filter by city...">
                    </div>
                    <div class="contacts-filter-group">
                        <label class="contacts-filter-label">Filter by Unique ID</label>
                        <input type="text" class="contacts-filter-input" id="unique-id-filter" placeholder="Filter by unique ID...">
                    </div>
                </div>
            </div>

            <!-- Contacts Table -->
            <div class="contacts-table-wrapper">
                <table class="contacts-table">
                    <thead>
                        <tr>
                            <th class="contact-checkbox-cell">
                                <input type="checkbox" id="table-select-all" style="cursor: pointer;">
                            </th>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Company</th>
                            <th>City</th>
                            <th>Unique ID</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="contacts-tbody">
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 2rem;">
                                <i class="fas fa-spinner fa-spin fa-2x"></i>
                                <p style="margin-top: 1rem;">Loading contacts...</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Controls (shadcn-style) -->
            <div style="display: flex; align-items: center; justify-content: space-between; padding: 1rem; background: white; border: 1px solid var(--contacts-border); border-top: none; border-bottom-left-radius: 0.5rem; border-bottom-right-radius: 0.5rem;">
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <div style="font-size: 0.875rem; color: #6b7280;">
                        <span id="pagination-info">-</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <label style="font-size: 0.875rem; color: #6b7280;">Rows per page:</label>
                        <select id="per-page-select" style="padding: 0.25rem 0.5rem; border: 1px solid var(--contacts-border); border-radius: 0.375rem; font-size: 0.875rem; cursor: pointer; background: white;">
                            <option value="10" selected>10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>
                </div>
                <div style="display: flex; gap: 0.5rem;">
                    <button id="prev-page" style="padding: 0.5rem 1rem; border: 1px solid var(--contacts-border); border-radius: 0.375rem; background: white; color: #374151; font-size: 0.875rem; cursor: pointer; transition: all 0.15s ease; display: inline-flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-chevron-left"></i>
                        Previous
                    </button>
                    <button id="next-page" style="padding: 0.5rem 1rem; border: 1px solid var(--contacts-border); border-radius: 0.375rem; background: white; color: #374151; font-size: 0.875rem; cursor: pointer; transition: all 0.15s ease; display: inline-flex; align-items: center; gap: 0.5rem;">
                        Next
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>

            <!-- Hidden DataTable for Backend Compatibility -->
            <div style="display: none;">
                <table id="contacts" class="table table-striped table-bordered dt-responsive nowrap">
                    <thead>
                    <tr>
                        <th><input type="checkbox" id="select-all-hidden"> Select All</th>
                        <th>Number</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Address</th>
                        <th>City</th>
                        <th>State</th>
                        <th>Zip Code</th>
                        <th>Company</th>
                        <th>Note</th>
                        <th>Unique ID</th>
                        <th>Action</th>
                    </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

    <!-- Delete All Contacts Modal -->
    <div id="delete-all-modal" style="display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.5);">
        <div style="background-color: white; margin: 10% auto; padding: 0; border-radius: 0.5rem; max-width: 500px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
            <!-- Confirmation View -->
            <div id="delete-all-confirm-view">
                <!-- Modal Header -->
                <div style="padding: 1.5rem; border-bottom: 1px solid #e5e7eb;">
                    <h2 style="margin: 0; font-size: 1.25rem; font-weight: 600; color: #111827; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-exclamation-triangle" style="color: #dc2626;"></i>
                        Delete All Contacts
                    </h2>
                </div>

                <!-- Modal Body -->
                <div style="padding: 1.5rem;">
                    <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 0.375rem; padding: 1rem; margin-bottom: 1.5rem;">
                        <p style="margin: 0; color: #991b1b; font-size: 0.875rem; line-height: 1.5;">
                            <i class="fas fa-exclamation-circle"></i>
                            <strong>Warning:</strong> This action cannot be undone! All your contacts will be permanently deleted.
                        </p>
                    </div>

                    <p style="margin-bottom: 1rem; color: #374151; font-size: 0.875rem;">
                        To confirm deletion of <strong>ALL</strong> your contacts, please type <code style="background: #f3f4f6; padding: 0.125rem 0.375rem; border-radius: 0.25rem; font-family: monospace; color: #dc2626;">delete-all</code> below:
                    </p>

                    <input
                        type="text"
                        id="delete-all-confirmation"
                        placeholder="Type delete-all to confirm"
                        style="width: 100%; padding: 0.75rem; border: 1px solid #d1d5db; border-radius: 0.375rem; font-size: 0.875rem; font-family: monospace;"
                        autocomplete="off"
                    >

                    <div id="delete-all-error" style="display: none; margin-top: 0.75rem; padding: 0.75rem; background: #fef2f2; border: 1px solid #fecaca; border-radius: 0.375rem; color: #991b1b; font-size: 0.875rem;">
                        <i class="fas fa-times-circle"></i>
                        <span id="delete-all-error-text"></span>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div style="padding: 1.5rem; border-top: 1px solid #e5e7eb; display: flex; gap: 0.75rem; justify-content: flex-end;">
                    <button
                        id="cancel-delete-all"
                        style="padding: 0.5rem 1rem; border: 1px solid #d1d5db; border-radius: 0.375rem; background: white; color: #374151; font-size: 0.875rem; cursor: pointer; transition: all 0.15s ease;"
                        onmouseover="this.style.background='#f3f4f6'"
                        onmouseout="this.style.background='white'"
                    >
                        Cancel
                    </button>
                    <button
                        id="confirm-delete-all"
                        style="padding: 0.5rem 1rem; border: 1px solid #dc2626; border-radius: 0.375rem; background: #dc2626; color: white; font-size: 0.875rem; cursor: pointer; transition: all 0.15s ease;"
                        onmouseover="this.style.background='#b91c1c'"
                        onmouseout="this.style.background='#dc2626'"
                    >
                        <i class="fas fa-trash-alt"></i>
                        Delete All Contacts
                    </button>
                </div>
            </div>

            <!-- Success View -->
            <div id="delete-all-success-view" style="display: none;">
                <!-- Modal Header -->
                <div style="padding: 1.5rem; border-bottom: 1px solid #e5e7eb;">
                    <h2 style="margin: 0; font-size: 1.25rem; font-weight: 600; color: #059669; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-check-circle" style="color: #059669;"></i>
                        Success!
                    </h2>
                </div>

                <!-- Modal Body -->
                <div style="padding: 2rem; text-align: center;">
                    <!-- Animated Checkmark -->
                    <div style="margin-bottom: 1.5rem;">
                        <div class="success-checkmark" style="width: 80px; height: 80px; margin: 0 auto;">
                            <div class="check-icon" style="width: 80px; height: 80px; position: relative; border-radius: 50%; box-sizing: content-box; border: 4px solid #10b981;">
                                <span class="icon-line line-tip" style="height: 5px; background-color: #10b981; display: block; border-radius: 2px; position: absolute; z-index: 10; width: 25px; top: 46px; left: 14px; transform: rotate(45deg); animation: icon-line-tip 0.75s;"></span>
                                <span class="icon-line line-long" style="height: 5px; background-color: #10b981; display: block; border-radius: 2px; position: absolute; z-index: 10; width: 47px; top: 38px; right: 8px; transform: rotate(-45deg); animation: icon-line-long 0.75s;"></span>
                                <div class="icon-circle" style="top: -4px; left: -4px; z-index: 10; width: 80px; height: 80px; border-radius: 50%; position: absolute; box-sizing: content-box; border: 4px solid rgba(16, 185, 129, 0.5);"></div>
                                <div class="icon-fix" style="top: 8px; width: 5px; left: 26px; z-index: 1; height: 85px; position: absolute; transform: rotate(-45deg); background-color: #fff;"></div>
                            </div>
                        </div>
                    </div>

                    <p style="font-size: 1rem; font-weight: 600; color: #111827; margin-bottom: 0.5rem;" id="delete-all-success-message">
                        All contacts deleted successfully!
                    </p>
                    <p style="font-size: 0.875rem; color: #6b7280; margin-bottom: 1.5rem;">
                        Your contact list has been cleared.
                    </p>

                    <button
                        id="close-success-modal"
                        style="padding: 0.5rem 1.5rem; border: 1px solid #10b981; border-radius: 0.375rem; background: #10b981; color: white; font-size: 0.875rem; cursor: pointer; transition: all 0.15s ease; font-weight: 500;"
                        onmouseover="this.style.background='#059669'"
                        onmouseout="this.style.background='#10b981'"
                    >
                        Done
                    </button>
                </div>
            </div>
        </div>
    </div>

    <style>
        @keyframes icon-line-tip {
            0% { width: 0; left: 1px; top: 19px; }
            54% { width: 0; left: 1px; top: 19px; }
            70% { width: 50px; left: -8px; top: 37px; }
            84% { width: 17px; left: 21px; top: 48px; }
            100% { width: 25px; left: 14px; top: 45px; }
        }

        @keyframes icon-line-long {
            0% { width: 0; right: 46px; top: 54px; }
            65% { width: 0; right: 46px; top: 54px; }
            84% { width: 55px; right: 0px; top: 35px; }
            100% { width: 47px; right: 8px; top: 38px; }
        }
    </style>
@endsection

@section('extra-scripts')
    <script src="{{asset('plugins/datatables/jquery.dataTables.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-responsive/js/dataTables.responsive.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-responsive/js/responsive.bootstrap4.min.js')}}"></script>

    <script>
        "use strict";

        class ContactManager {
            constructor() {
                this.contacts = [];
                this.filteredContacts = [];
                this.selectedContacts = new Set();
                this.searchTerm = '';
                this.companyFilter = '';
                this.cityFilter = '';
                this.uniqueIdFilter = '';
                this.table = null;
                this.perPage = 10; // Default rows per page

                this.init();
            }

            init() {
                this.initDataTable();
                this.setupEventListeners();
            }

            initDataTable() {
                this.table = $('#contacts').DataTable({
                    processing: true,
                    serverSide: true,
                    responsive: true,
                    ajax: '{{route('customer.contact.get.all')}}',
                    columns: [
                        { "data": "checkbox", "orderable": false, "searchable": false },
                        { "data": "number" },
                        { "data": "name" },
                        { "data": "email" },
                        { "data": "address" },
                        { "data": "city" },
                        { "data": "state" },
                        { "data": "zip_code" },
                        { "data": "company" },
                        { "data": "note" },
                        { "data": "unique_id" },
                        { "data": "action" }
                    ],
                    drawCallback: () => {
                        this.processDataTableData();
                    }
                });
            }

            processDataTableData() {
                const tableData = this.table.data().toArray();

                this.contacts = tableData.map((row, index) => {
                    const checkboxMatch = row.checkbox.match(/value="(\d+)"/);
                    const id = checkboxMatch ? parseInt(checkboxMatch[1]) : index;
                    const editMatch = row.action.match(/href="([^"]*edit[^"]*)"/);
                    const deleteMatch = row.action.match(/data-id="(\d+)"/);

                    return {
                        id: id,
                        number: this.stripHtml(row.number),
                        name: this.stripHtml(row.name) || 'No Name',
                        email: this.stripHtml(row.email) || '',
                        address: this.stripHtml(row.address) || '',
                        city: this.stripHtml(row.city) || '',
                        state: this.stripHtml(row.state) || '',
                        zip_code: this.stripHtml(row.zip_code) || '',
                        company: this.stripHtml(row.company) || '',
                        note: this.stripHtml(row.note) || '',
                        unique_id: row.unique_id || '',
                        editUrl: editMatch ? editMatch[1] : '#',
                        deleteId: deleteMatch ? deleteMatch[1] : id
                    };
                });

                this.filterAndRenderContacts();
                this.updateStatistics();
            }

            setupEventListeners() {
                // Search functionality
                $('#search-input').on('input', this.debounce((e) => {
                    this.searchTerm = e.target.value.toLowerCase();
                    this.filterAndRenderContacts();
                }, 300));

                $('#company-filter').on('input', this.debounce((e) => {
                    this.companyFilter = e.target.value.toLowerCase();
                    this.filterAndRenderContacts();
                }, 300));

                $('#city-filter').on('input', this.debounce((e) => {
                    this.cityFilter = e.target.value.toLowerCase();
                    this.filterAndRenderContacts();
                }, 300));

                $('#unique-id-filter').on('input', this.debounce((e) => {
                    this.uniqueIdFilter = e.target.value.toLowerCase();
                    this.filterAndRenderContacts();
                }, 300));

                // Table select all functionality
                $('#table-select-all').on('change', (e) => {
                    const isChecked = e.target.checked;
                    if (isChecked) {
                        this.filteredContacts.forEach(contact => {
                            this.selectedContacts.add(contact.id);
                        });
                    } else {
                        this.selectedContacts.clear();
                    }
                    this.renderContacts();
                    this.updateUI();
                });

                // Pagination controls
                $('#per-page-select').val(this.perPage); // Set initial value
                $('#per-page-select').on('change', (e) => {
                    this.perPage = parseInt(e.target.value);

                    // Tell DataTable to load this many records from server and reset to page 1
                    this.table.page.len(this.perPage).draw();
                });

                $('#prev-page').on('click', () => {
                    // Tell DataTable to go to previous page
                    if (this.table.page.info().page > 0) {
                        this.table.page('previous').draw('page');
                    }
                });

                $('#next-page').on('click', () => {
                    // Tell DataTable to go to next page
                    const pageInfo = this.table.page.info();
                    if (pageInfo.page < pageInfo.pages - 1) {
                        this.table.page('next').draw('page');
                    }
                });

                // Delete selected functionality
                $('#delete-selected').on('click', () => {
                    this.deleteSelectedContacts();
                });

                // Delete all contacts functionality
                $('#delete-all-contacts').on('click', () => {
                    this.openDeleteAllModal();
                });

                $('#cancel-delete-all').on('click', () => {
                    this.closeDeleteAllModal();
                });

                $('#confirm-delete-all').on('click', () => {
                    this.confirmDeleteAll();
                });

                // Close modal when clicking outside
                $('#delete-all-modal').on('click', (e) => {
                    if (e.target.id === 'delete-all-modal') {
                        this.closeDeleteAllModal();
                    }
                });

                // Reset error when typing
                $('#delete-all-confirmation').on('input', () => {
                    $('#delete-all-error').hide();
                });

                // Close success modal
                $('#close-success-modal').on('click', () => {
                    this.closeDeleteAllModal();
                });

                // Individual contact checkboxes (delegated)
                $(document).on('change', '.contact-checkbox', (e) => {
                    const contactId = parseInt(e.target.value);
                    if (e.target.checked) {
                        this.selectedContacts.add(contactId);
                    } else {
                        this.selectedContacts.delete(contactId);
                    }
                    // Update row selected state
                    const row = $(e.target).closest('tr');
                    if (row.length) {
                        if (e.target.checked) {
                            row.addClass('selected');
                        } else {
                            row.removeClass('selected');
                        }
                    }
                    this.updateUI();
                });

                // Contact action buttons (delegated)
                $(document).on('click', '.contact-action-delete', (e) => {
                    e.preventDefault();
                    const contactId = $(e.target).closest('.contact-action-delete').data('id');
                    this.deleteContact(contactId);
                });
            }

            stripHtml(html) {
                const tmp = document.createElement('div');
                tmp.innerHTML = html;
                return tmp.textContent || tmp.innerText || '';
            }

            filterAndRenderContacts() {
                this.filteredContacts = this.contacts.filter(contact => {
                    const matchesSearch = !this.searchTerm ||
                        contact.name.toLowerCase().includes(this.searchTerm) ||
                        contact.number.toLowerCase().includes(this.searchTerm) ||
                        contact.email.toLowerCase().includes(this.searchTerm);

                    const matchesCompany = !this.companyFilter ||
                        contact.company.toLowerCase().includes(this.companyFilter);

                    const matchesCity = !this.cityFilter ||
                        contact.city.toLowerCase().includes(this.cityFilter);

                    const matchesUniqueId = !this.uniqueIdFilter ||
                        (contact.unique_id && contact.unique_id.toLowerCase().includes(this.uniqueIdFilter));

                    return matchesSearch && matchesCompany && matchesCity && matchesUniqueId;
                });

                this.renderContacts();
                this.updateUI();
            }

            renderContacts() {
                const tbody = document.getElementById('contacts-tbody');

                if (this.filteredContacts.length === 0) {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 3rem;">
                                <div class="contacts-empty-icon" style="font-size: 3rem; color: #9ca3af; margin-bottom: 1rem;">
                                    <i class="fas fa-address-book"></i>
                                </div>
                                <h3 style="font-size: 1.25rem; font-weight: 600; color: #374151; margin-bottom: 0.5rem;">No contacts found</h3>
                                <p style="color: #6b7280; margin-bottom: 1.5rem;">
                                    ${this.contacts.length === 0 ?
                                        'Start building your contact database by adding new contacts.' :
                                        'Try adjusting your search or filter criteria.'}
                                </p>
                                ${this.contacts.length === 0 ? `
                                    <a href="{{route('customer.contacts.create')}}" class="contacts-btn contacts-btn-primary">
                                        <i class="fas fa-plus"></i>
                                        Add Your First Contact
                                    </a>
                                ` : ''}
                            </td>
                        </tr>
                    `;
                    return;
                }

                // Display all contacts from current DataTable page (no client-side pagination)
                const contactsHtml = this.filteredContacts.map(contact => `
                    <tr class="${this.selectedContacts.has(contact.id) ? 'selected' : ''}" data-contact-id="${contact.id}">
                        <td class="contact-checkbox-cell">
                            <input type="checkbox" class="contact-checkbox" value="${contact.id}"
                                   ${this.selectedContacts.has(contact.id) ? 'checked' : ''}
                                   style="cursor: pointer;">
                        </td>
                        <td>
                            <div style="font-weight: 500; color: #111827;">${this.escapeHtml(contact.name)}</div>
                        </td>
                        <td>
                            <div style="font-family: monospace; color: #374151;">${this.formatPhoneNumber(contact.number)}</div>
                        </td>
                        <td>
                            <div style="color: #6b7280;">${contact.email ? this.escapeHtml(contact.email) : '-'}</div>
                        </td>
                        <td>
                            <div style="color: #6b7280;">${contact.company ? this.escapeHtml(contact.company) : '-'}</div>
                        </td>
                        <td>
                            <div style="color: #6b7280;">${contact.city ? this.escapeHtml(contact.city) : '-'}</div>
                        </td>
                        <td>
                            <div style="color: #6b7280; font-family: monospace;">${contact.unique_id ? this.escapeHtml(contact.unique_id) : '-'}</div>
                        </td>
                        <td>
                            <div style="display: flex; gap: 0.5rem;">
                                <a href="${contact.editUrl}"
                                   style="color: #0ea5e9; text-decoration: none; font-size: 0.875rem; display: inline-flex; align-items: center; gap: 0.25rem;"
                                   title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button class="contact-action-delete" data-id="${contact.deleteId}"
                                        style="background: none; border: none; color: #ef4444; cursor: pointer; font-size: 0.875rem; padding: 0; display: inline-flex; align-items: center; gap: 0.25rem;"
                                        title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `).join('');

                tbody.innerHTML = contactsHtml;
            }

            updateUI() {
                // Update statistics
                document.getElementById('selected-contacts').textContent = this.selectedContacts.size;

                // Update table select all checkbox
                const tableSelectAllCheckbox = document.getElementById('table-select-all');
                const totalFiltered = this.filteredContacts.length;
                const selectedFiltered = this.filteredContacts.filter(c => this.selectedContacts.has(c.id)).length;

                if (tableSelectAllCheckbox) {
                    tableSelectAllCheckbox.checked = totalFiltered > 0 && selectedFiltered === totalFiltered;
                    tableSelectAllCheckbox.indeterminate = selectedFiltered > 0 && selectedFiltered < totalFiltered;
                }

                // Update delete button
                const deleteButton = document.getElementById('delete-selected');
                if (this.selectedContacts.size > 0) {
                    deleteButton.classList.add('show');
                    deleteButton.innerHTML = `
                        <i class="fas fa-trash"></i>
                        Delete Selected (${this.selectedContacts.size})
                    `;
                } else {
                    deleteButton.classList.remove('show');
                }

                // Update pagination info and controls using DataTable's page info
                const pageInfo = this.table.page.info();
                const paginationInfo = document.getElementById('pagination-info');

                if (pageInfo.recordsDisplay === 0) {
                    paginationInfo.textContent = 'Showing 0 of 0 contacts';
                } else {
                    paginationInfo.textContent = `Showing ${pageInfo.start + 1}-${pageInfo.end} of ${pageInfo.recordsTotal} contacts`;
                }

                // Update pagination buttons
                const prevButton = document.getElementById('prev-page');
                const nextButton = document.getElementById('next-page');

                prevButton.disabled = pageInfo.page === 0;
                nextButton.disabled = pageInfo.page >= pageInfo.pages - 1;
            }

            updateStatistics() {
                // Use DataTable's total count, not just current page
                const pageInfo = this.table.page.info();
                const totalContacts = pageInfo.recordsTotal;

                // For current page stats
                const withEmail = this.contacts.filter(c => c.email && c.email.trim()).length;
                const withCompany = this.contacts.filter(c => c.company && c.company.trim()).length;

                document.getElementById('total-contacts').textContent = totalContacts.toLocaleString();
                document.getElementById('contacts-with-email').textContent = withEmail.toLocaleString();
                document.getElementById('contacts-with-company').textContent = withCompany.toLocaleString();
            }

            deleteSelectedContacts() {
                if (this.selectedContacts.size === 0) {
                    alert('Please select at least one contact to delete.');
                    return;
                }

                if (confirm(`Are you sure you want to delete ${this.selectedContacts.size} selected contact(s)? This action cannot be undone.`)) {
                    const selectedIds = Array.from(this.selectedContacts);

                    $.ajax({
                        url: '{{route("customer.contacts.bulk.delete")}}',
                        method: 'POST',
                        data: {
                            _token: '{{csrf_token()}}',
                            contact_ids: selectedIds
                        },
                        success: (response) => {
                            if (response.success) {
                                this.selectedContacts.clear();
                                this.table.ajax.reload();
                                alert('Selected contacts have been deleted successfully.');
                            } else {
                                alert('Error: ' + (response.message || 'Failed to delete contacts.'));
                            }
                        },
                        error: () => {
                            alert('An error occurred while deleting contacts.');
                        }
                    });
                }
            }

            deleteContact(contactId) {
                if (confirm('Are you sure you want to delete this contact? This action cannot be undone.')) {
                    $.ajax({
                        url: '{{route("customer.contacts.bulk.delete")}}',
                        method: 'POST',
                        data: {
                            _token: '{{csrf_token()}}',
                            contact_ids: [contactId]
                        },
                        success: (response) => {
                            if (response.success) {
                                this.selectedContacts.delete(parseInt(contactId));
                                this.table.ajax.reload();
                                alert('Contact has been deleted successfully.');
                            } else {
                                alert('Error: ' + (response.message || 'Failed to delete contact.'));
                            }
                        },
                        error: () => {
                            alert('An error occurred while deleting the contact.');
                        }
                    });
                }
            }

            openDeleteAllModal() {
                // Reset to confirmation view
                $('#delete-all-confirm-view').show();
                $('#delete-all-success-view').hide();
                $('#delete-all-confirmation').val('');
                $('#delete-all-error').hide();

                $('#delete-all-modal').fadeIn(200);
                setTimeout(() => $('#delete-all-confirmation').focus(), 250);
            }

            closeDeleteAllModal() {
                $('#delete-all-modal').fadeOut(200);
                // Reset views
                setTimeout(() => {
                    $('#delete-all-confirm-view').show();
                    $('#delete-all-success-view').hide();
                    $('#delete-all-confirmation').val('');
                    $('#delete-all-error').hide();
                }, 200);
            }

            showSuccessView(message) {
                // Hide confirmation view
                $('#delete-all-confirm-view').fadeOut(200, () => {
                    // Update success message
                    $('#delete-all-success-message').text(message);
                    // Show success view with animation
                    $('#delete-all-success-view').fadeIn(200);
                });
            }

            confirmDeleteAll() {
                const confirmation = $('#delete-all-confirmation').val().trim();

                if (confirmation !== 'delete-all') {
                    $('#delete-all-error-text').text('Please type "delete-all" exactly to confirm.');
                    $('#delete-all-error').fadeIn(200);
                    return;
                }

                // Disable the confirm button to prevent double-clicks
                const confirmBtn = $('#confirm-delete-all');
                confirmBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Deleting...');

                $.ajax({
                    url: '{{route("customer.contacts.delete.all")}}',
                    method: 'POST',
                    data: {
                        _token: '{{csrf_token()}}'
                    },
                    success: (response) => {
                        if (response.success) {
                            // Show success view in the modal
                            this.showSuccessView(response.message || 'All contacts have been deleted successfully!');

                            // Clear selections and reload table
                            this.selectedContacts.clear();
                            this.table.ajax.reload();
                        } else {
                            $('#delete-all-error-text').text(response.message || 'Failed to delete contacts.');
                            $('#delete-all-error').fadeIn(200);
                        }
                    },
                    error: (xhr) => {
                        let errorMsg = 'An error occurred while deleting contacts.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMsg = xhr.responseJSON.message;
                        }
                        $('#delete-all-error-text').text(errorMsg);
                        $('#delete-all-error').fadeIn(200);
                    },
                    complete: () => {
                        // Re-enable the button
                        confirmBtn.prop('disabled', false).html('<i class="fas fa-trash-alt"></i> Delete All Contacts');
                    }
                });
            }

            // Utility functions
            debounce(func, wait) {
                let timeout;
                return function executedFunction(...args) {
                    const later = () => {
                        clearTimeout(timeout);
                        func(...args);
                    };
                    clearTimeout(timeout);
                    timeout = setTimeout(later, wait);
                };
            }

            getInitials(name) {
                if (!name || name === 'No Name') return '?';
                return name.split(' ')
                    .map(word => word.charAt(0))
                    .join('')
                    .substring(0, 2)
                    .toUpperCase();
            }

            formatPhoneNumber(number) {
                if (!number) return '';
                // Format as (XXX) XXX-XXXX if 10 digits
                const cleaned = number.replace(/\D/g, '');
                if (cleaned.length === 10) {
                    return `(${cleaned.substring(0, 3)}) ${cleaned.substring(3, 6)}-${cleaned.substring(6)}`;
                }
                return number;
            }

            escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }
        }

        // Initialize the contact manager when document is ready
        $(document).ready(() => {
            window.contactManager = new ContactManager();
        });
    </script>
@endsection

