@extends('layouts.customer')

@section('title', 'Groups')

@section('extra-css')
    <link rel="stylesheet" href="{{asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css')}}">
    <link rel="stylesheet" href="{{asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css')}}">
    <style>
        /* ============================================
           MODERN GROUPS PAGE - SHADCN/UI INSPIRED
           ============================================ */

        :root {
            --groups-primary: #3b82f6;
            --groups-primary-light: #dbeafe;
            --groups-success: #10b981;
            --groups-success-light: #d1fae5;
            --groups-warning: #f59e0b;
            --groups-warning-light: #fef3c7;
            --groups-danger: #ef4444;
            --groups-danger-light: #fee2e2;
            --groups-muted: #6b7280;
            --groups-border: #e5e7eb;
            --groups-background: #f8fafc;
            --groups-card-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            --groups-card-shadow-hover: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        body {
            background: var(--groups-background) !important;
        }

        .groups-container {
            background: var(--groups-background);
            min-height: 100vh;
            padding: 2rem 0;
        }

        /* Modern Header */
        .groups-header {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--groups-card-shadow);
            border: 1px solid var(--groups-border);
        }

        .groups-header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 2rem;
        }

        .groups-title-section {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .groups-icon {
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, var(--groups-primary) 0%, #2563eb 100%);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.75rem;
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.3);
        }

        .groups-main-title {
            font-size: 2.25rem;
            font-weight: 700;
            color: #111827;
            margin: 0;
            line-height: 1.2;
        }

        .groups-subtitle {
            font-size: 1.125rem;
            color: var(--groups-muted);
            margin: 0.5rem 0 0 0;
            line-height: 1.5;
        }

        .groups-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .groups-btn {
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

        .groups-btn-primary {
            background: linear-gradient(135deg, var(--groups-primary) 0%, #2563eb 100%);
            color: white;
            box-shadow: 0 4px 14px 0 rgba(59, 130, 246, 0.4);
        }

        .groups-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px 0 rgba(59, 130, 246, 0.6);
            color: white;
            text-decoration: none;
        }

        .groups-btn-danger {
            background: linear-gradient(135deg, var(--groups-danger) 0%, #dc2626 100%);
            color: white;
            box-shadow: 0 4px 14px 0 rgba(239, 68, 68, 0.4);
            display: none;
        }

        .groups-btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px 0 rgba(239, 68, 68, 0.6);
            color: white;
            text-decoration: none;
        }

        .groups-btn-danger.show {
            display: inline-flex;
        }

        /* Statistics Dashboard */
        .groups-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .groups-stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--groups-card-shadow);
            border: 1px solid var(--groups-border);
            transition: all 0.2s ease;
        }

        .groups-stat-card:hover {
            box-shadow: var(--groups-card-shadow-hover);
            transform: translateY(-2px);
        }

        .groups-stat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
        }

        .groups-stat-title {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--groups-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .groups-stat-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
        }

        .groups-stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #111827;
            line-height: 1;
        }

        .groups-stat-change {
            font-size: 0.75rem;
            margin-top: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .groups-stat-change.positive {
            color: var(--groups-success);
        }

        /* Filters */
        .groups-filters {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--groups-card-shadow);
            border: 1px solid var(--groups-border);
        }

        .groups-filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            align-items: end;
        }

        .groups-filter-group {
            display: flex;
            flex-direction: column;
        }

        .groups-filter-label {
            font-size: 0.875rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
        }

        .groups-filter-input {
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
            background: white;
            transition: all 0.2s ease;
            width: 100%;
        }

        .groups-filter-input:focus {
            outline: none;
            border-color: var(--groups-primary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .groups-filter-select {
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
            background: white;
            cursor: pointer;
        }

        /* Groups Grid */
        .groups-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 1.5rem;
        }

        .nexus-group-card,
        .group-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--groups-card-shadow);
            border: 1px solid var(--groups-border);
            transition: all 0.2s ease;
            position: relative;
            min-height: 280px;
            display: flex;
            flex-direction: column;
        }

        .nexus-group-card:hover,
        .group-card:hover {
            box-shadow: var(--groups-card-shadow-hover);
            transform: translateY(-2px);
        }

        .nexus-group-card.selected,
        .group-card.selected {
            border-color: var(--groups-primary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .group-checkbox {
            position: absolute;
            top: 1rem;
            right: 1rem;
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .nexus-group-header,
        .group-header {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 1rem;
            padding-right: 2rem;
            transition: all 0.2s ease;
        }

        .group-header:hover {
            transform: translateX(4px);
        }

        .group-header:hover .group-name {
            color: var(--groups-primary);
        }

        .nexus-group-avatar,
        .group-avatar {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--groups-primary) 0%, #2563eb 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1.125rem;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }

        .nexus-group-info,
        .group-info {
            flex: 1;
            min-width: 0;
        }

        .nexus-group-name,
        .group-name {
            font-size: 1.125rem;
            font-weight: 600;
            color: #111827;
            margin: 0 0 0.25rem 0;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .nexus-group-contact-count,
        .group-contact-count {
            font-size: 0.875rem;
            color: var(--groups-primary);
            font-weight: 500;
            margin: 0;
        }

        .group-status {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.25rem 0.75rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 1rem;
        }

        .group-status.active {
            background: var(--groups-success-light);
            color: var(--groups-success);
        }

        .group-status.inactive {
            background: var(--groups-danger-light);
            color: var(--groups-danger);
        }

        .group-status.importing {
            background: var(--groups-warning-light);
            color: var(--groups-warning);
        }

        .group-contacts {
            margin-bottom: 1rem;
            flex: 1;
        }

        .group-contacts-preview {
            font-size: 0.8125rem;
            color: var(--groups-muted);
            line-height: 1.5;
            position: relative;
        }

        .contact-summary {
            display: flex;
            align-items: center;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
            gap: 0.5rem;
        }

        .contact-summary i {
            width: 16px;
            text-align: center;
            color: var(--groups-primary);
            flex-shrink: 0;
        }

        .contact-details {
            display: flex;
            align-items: center;
            font-size: 0.75rem;
            color: var(--groups-muted);
            margin-top: 0.25rem;
            gap: 0.375rem;
        }

        .contact-details i {
            width: 12px;
            text-align: center;
            color: var(--groups-muted);
            flex-shrink: 0;
        }

        .empty-contacts-message {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 1rem;
            background: #f8fafc;
            border-radius: 8px;
            border: 1px dashed #d1d5db;
            justify-content: center;
            font-size: 0.875rem;
        }

        .empty-contacts-message i {
            width: 16px;
            text-align: center;
            color: var(--groups-muted);
            flex-shrink: 0;
        }

        .group-actions {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #f3f4f6;
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .group-action-btn {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 0.8125rem;
            font-weight: 500;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            flex: 1;
            text-align: center;
            min-width: 0;
        }

        .group-action-edit {
            background: var(--groups-primary-light);
            color: var(--groups-primary);
        }

        .group-action-edit:hover {
            background: #bfdbfe;
            color: var(--groups-primary);
            text-decoration: none;
        }

        .group-action-export {
            background: var(--groups-warning-light);
            color: var(--groups-warning);
        }

        .group-action-export:hover {
            background: #fde68a;
            color: var(--groups-warning);
            text-decoration: none;
        }

        .group-action-delete {
            background: var(--groups-danger-light);
            color: var(--groups-danger);
        }

        .group-action-delete:hover {
            background: #fecaca;
            color: var(--groups-danger);
            text-decoration: none;
        }

        /* Loading and Empty States */
        .groups-loading {
            text-align: center;
            padding: 3rem;
            color: var(--groups-muted);
        }

        .groups-empty {
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: 12px;
            box-shadow: var(--groups-card-shadow);
            border: 1px solid var(--groups-border);
        }

        .groups-empty-icon {
            font-size: 3rem;
            color: var(--groups-muted);
            margin-bottom: 1rem;
        }

        .groups-empty-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #111827;
            margin-bottom: 0.5rem;
        }

        .groups-empty-text {
            color: var(--groups-muted);
            margin-bottom: 1.5rem;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .groups-container {
                padding: 1rem 0;
            }

            .groups-header {
                padding: 1.5rem;
                margin-bottom: 1.5rem;
            }

            .groups-header-content {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .groups-actions {
                width: 100%;
                justify-content: flex-start;
            }

            .groups-btn {
                flex: 1;
                justify-content: center;
                min-width: 0;
            }

            .groups-stats {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }

            .groups-filters-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .groups-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .group-actions {
                flex-direction: column;
            }

            .group-action-btn {
                flex: none;
            }
        }

        /* Hide original DataTable */
        .card {
            display: none;
        }
    </style>
@endsection

@section('content')
    <div class="groups-container">
        <div class="container-fluid">
            <!-- Modern Header -->
            <div class="groups-header">
                <div class="groups-header-content">
                    <div class="groups-title-section">
                        <div class="groups-icon">
                            <i class="fas fa-layer-group"></i>
                        </div>
                        <div>
                            <h1 class="groups-main-title">Contact Groups</h1>
                            <p class="groups-subtitle">Organize and manage your contact groups for targeted campaigns</p>
                        </div>
                    </div>
                    <div class="groups-actions">
                        <button class="groups-btn groups-btn-danger" id="delete-selected">
                            <i class="fas fa-trash"></i>
                            Delete Selected
                        </button>
                        <a href="{{route('customer.groups.create')}}" class="groups-btn groups-btn-primary">
                            <i class="fas fa-plus"></i>
                            New Group
                        </a>
                    </div>
                </div>
            </div>

            <!-- Statistics Dashboard -->
            <div class="groups-stats">
                <div class="groups-stat-card">
                    <div class="groups-stat-header">
                        <span class="groups-stat-title">Total Groups</span>
                        <div class="groups-stat-icon" style="background: var(--groups-primary-light); color: var(--groups-primary);">
                            <i class="fas fa-layer-group"></i>
                        </div>
                    </div>
                    <div class="groups-stat-value" id="total-groups">-</div>
                    <div class="groups-stat-change positive">
                        <i class="fas fa-arrow-up"></i>
                        <span>All contact groups</span>
                    </div>
                </div>

                <div class="groups-stat-card">
                    <div class="groups-stat-header">
                        <span class="groups-stat-title">Active Groups</span>
                        <div class="groups-stat-icon" style="background: var(--groups-success-light); color: var(--groups-success);">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <div class="groups-stat-value" id="active-groups">-</div>
                    <div class="groups-stat-change positive">
                        <i class="fas fa-check"></i>
                        <span>Ready for campaigns</span>
                    </div>
                </div>

                <div class="groups-stat-card">
                    <div class="groups-stat-header">
                        <span class="groups-stat-title">Total Contacts</span>
                        <div class="groups-stat-icon" style="background: var(--groups-warning-light); color: var(--groups-warning);">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <div class="groups-stat-value" id="total-contacts">-</div>
                    <div class="groups-stat-change positive">
                        <i class="fas fa-user-plus"></i>
                        <span>Contacts in groups</span>
                    </div>
                </div>

                <div class="groups-stat-card">
                    <div class="groups-stat-header">
                        <span class="groups-stat-title">Selected</span>
                        <div class="groups-stat-icon" style="background: var(--groups-danger-light); color: var(--groups-danger);">
                            <i class="fas fa-check-square"></i>
                        </div>
                    </div>
                    <div class="groups-stat-value" id="selected-groups">0</div>
                    <div class="groups-stat-change">
                        <i class="fas fa-mouse-pointer"></i>
                        <span>Currently selected</span>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="groups-filters">
                <div class="groups-filters-grid">
                    <div class="groups-filter-group">
                        <label class="groups-filter-label">Search Groups</label>
                        <input type="text" class="groups-filter-input" id="search-input" placeholder="Search by group name...">
                    </div>
                    <div class="groups-filter-group">
                        <label class="groups-filter-label">Filter by Status</label>
                        <select class="groups-filter-select" id="status-filter">
                            <option value="">All Statuses</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="importing">Importing</option>
                        </select>
                    </div>
                    <div class="groups-filter-group">
                        <label class="groups-filter-label">Contact Count</label>
                        <select class="groups-filter-select" id="count-filter">
                            <option value="">All Groups</option>
                            <option value="empty">Empty Groups</option>
                            <option value="small">1-100 Contacts</option>
                            <option value="medium">101-1000 Contacts</option>
                            <option value="large">1000+ Contacts</option>
                        </select>
                    </div>
                    <div class="groups-filter-group">
                        <label class="groups-filter-label">Actions</label>
                        <div style="display: flex; gap: 0.5rem;">
                            <input type="checkbox" id="select-all" style="margin-right: 0.5rem;">
                            <label for="select-all" style="font-size: 0.875rem; color: #374151;">Select All</label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Groups Grid -->
            <div class="groups-grid" id="groups-grid">
                <div class="groups-loading">
                    <i class="fas fa-spinner fa-spin fa-2x"></i>
                    <p>Loading groups...</p>
                </div>
            </div>

            <!-- Hidden DataTable for Backend Compatibility -->
            <div style="display: none;">
                <table id="groups" class="table table-striped table-bordered dt-responsive nowrap">
                    <thead>
                    <tr>
                        <th data-orderable="false">
                            <button class="btn btn-xs btn-sm btn-default bulk_delete_all" data-checked="false">
                                <i class="far fa-square "></i>
                            </button>
                            <i id="deleteAll" class="fa fa-trash c-pointer btn-sm ml-3 text-danger"></i>
                        </th>
                        <th>Group Name</th>
                        <th style="max-width: 500px">Contacts</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
    <!-- Export Modal - Shadcn/UI Redesigned -->
    <div class="modal fade" id="exportModal" tabindex="-1" role="dialog" aria-labelledby="exportModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content nexus-modal-content" onclick="event.stopPropagation();" style="border-radius: 16px; border: 1px solid #e5e7eb; overflow: hidden; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);">
                <form action="{{route('customer.export.group.contact')}}" id="exportForm" method="get">
                    <!-- Modal Header -->
                    <div class="modal-header" style="background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%); color: white; border-bottom: none; padding: 2rem; border-radius: 16px 16px 0 0;">
                        <div style="display: flex; align-items: center; gap: 1rem; width: 100%;">
                            <div style="width: 48px; height: 48px; background: rgba(255, 255, 255, 0.2); border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                                <i class="fas fa-download"></i>
                            </div>
                            <div style="flex: 1;">
                                <h4 class="modal-title" id="exportModalTitle" style="margin: 0; font-size: 1.5rem; font-weight: 700; color: white;">Export Group Contacts</h4>
                                <p style="margin: 0.5rem 0 0 0; font-size: 0.875rem; color: rgba(255, 255, 255, 0.8); line-height: 1.4;">Download contacts from this group with selected labels</p>
                            </div>
                        </div>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="position: absolute; top: 1rem; right: 1rem; background: rgba(255, 255, 255, 0.2); border: none; border-radius: 8px; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.25rem; cursor: pointer; transition: all 0.2s ease;" onmouseover="this.style.background='rgba(255, 255, 255, 0.3)'" onmouseout="this.style.background='rgba(255, 255, 255, 0.2)'">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <div class="modal-body" style="padding: 2rem; background: white;">
                        <input type="hidden" name="id" id="groupId">

                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="label" style="display: block; font-size: 0.875rem; font-weight: 600; color: #374151; margin-bottom: 0.75rem;">
                                <i class="fas fa-tags text-primary me-2"></i>Select Labels
                            </label>
                            <p style="font-size: 0.8125rem; color: #6b7280; margin-bottom: 1rem; line-height: 1.5;">
                                Choose which contact labels to include in the export. You can select multiple labels.
                            </p>
                            <select name="label[]" class="form-control" id="label" style="border: 2px solid #e5e7eb; border-radius: 8px; padding: 0.75rem 1rem; font-size: 0.875rem; background: white; transition: all 0.2s ease; width: 100%;" onfocus="this.style.borderColor='#3b82f6'; this.style.boxShadow='0 0 0 3px rgba(59, 130, 246, 0.1)'" onblur="this.style.borderColor='#e5e7eb'; this.style.boxShadow='none'">
                                @foreach($labels as $label)
                                    <option value="{{$label->id}}">{{$label->title}}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="modal-footer" style="padding: 1.5rem 2rem; background: #f8fafc; border-top: 1px solid #e5e7eb; border-radius: 0 0 16px 16px; display: flex; gap: 1rem; justify-content: flex-end;">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal" style="background: #6b7280; border: none; border-radius: 8px; padding: 0.75rem 1.5rem; font-weight: 600; font-size: 0.875rem; color: white; cursor: pointer; transition: all 0.2s ease;" onmouseover="this.style.background='#4b5563'" onmouseout="this.style.background='#6b7280'">
                            <i class="fas fa-times me-2"></i>Cancel
                        </button>
                        <button type="submit" class="btn btn-primary confirmExport" style="background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%); border: none; border-radius: 8px; padding: 0.75rem 1.5rem; font-weight: 600; font-size: 0.875rem; color: white; cursor: pointer; transition: all 0.2s ease; box-shadow: 0 4px 14px 0 rgba(34, 197, 94, 0.4);" onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 20px 0 rgba(34, 197, 94, 0.6)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 14px 0 rgba(34, 197, 94, 0.4)'">
                            <i class="fas fa-download me-2"></i>Export Contacts
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('extra-scripts')
    <script src="{{asset('plugins/datatables/jquery.dataTables.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-responsive/js/dataTables.responsive.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-responsive/js/responsive.bootstrap4.min.js')}}"></script>
    <script src="{{asset('js/readmore.min.js')}}"></script>

    <script>
        "use strict";

        class GroupManager {
            constructor() {
                this.groups = [];
                this.filteredGroups = [];
                this.selectedGroups = new Set();
                this.currentFilters = {
                    search: '',
                    status: '',
                    count: ''
                };
                this.interval = null;
                this.init();
            }

            init() {
                this.setupDataTable();
                this.setupEventListeners();
                this.interval = setInterval(() => this.checkImportingStatus(), 5000);
            }

            setupDataTable() {
                window.groupDataTable = $('#groups').DataTable({
                    processing: true,
                    serverSide: true,
                    responsive: true,
                    ajax: '{{route('customer.group.get.all')}}',
                    columns: [
                        { "data": "bulk_delete", "ordering": false },
                        { "data": "name" },
                        { "data": "contacts" },
                        { "data": "status" },
                        { "data": "action" },
                    ],
                    fnInitComplete: (oSettings, json) => {
                        $(".show-more").css('overflow', 'hidden').readmore({
                            collapsedHeight: 20,
                            moreLink: '<a href="#">More</a>',
                            lessLink: '<a href="#">Less</a>'
                        });
                        this.processDataTableData();
                    },
                    fnDrawCallback: () => {
                        this.processDataTableData();
                    }
                });
            }

            setupEventListeners() {
                // Search input
                $('#search-input').on('input', (e) => {
                    this.currentFilters.search = e.target.value.toLowerCase();
                    this.applyFilters();
                });

                // Status filter
                $('#status-filter').on('change', (e) => {
                    this.currentFilters.status = e.target.value.toLowerCase();
                    this.applyFilters();
                });

                // Count filter
                $('#count-filter').on('change', (e) => {
                    this.currentFilters.count = e.target.value;
                    this.applyFilters();
                });

                // Select all checkbox
                $('#select-all').on('change', (e) => {
                    if (e.target.checked) {
                        this.selectAllGroups();
                    } else {
                        this.deselectAllGroups();
                    }
                });

                // Delete selected button
                $('#delete-selected').on('click', () => {
                    this.deleteSelectedGroups();
                });
            }

            processDataTableData() {
                this.groups = [];

                $('#groups tbody tr').each((index, row) => {
                    const cells = $(row).find('td');
                    if (cells.length >= 5) {
                        // Extract data from DataTable cells
                        const bulkDeleteHtml = $(cells[0]).html();
                        const idMatch = bulkDeleteHtml.match(/value="(\d+)"/);
                        const groupId = idMatch ? idMatch[1] : null;

                        const group = {
                            id: groupId,
                            name: $(cells[1]).text().trim(),
                            contacts: $(cells[2]).html(),
                            contactCount: this.extractContactCount($(cells[2]).html()),
                            status: $(cells[3]).text().trim().toLowerCase(),
                            statusHtml: $(cells[3]).html(),
                            action: $(cells[4]).html(),
                            bulkDelete: bulkDeleteHtml
                        };

                        this.groups.push(group);
                    }
                });

                this.filteredGroups = [...this.groups];
                this.renderGroups();
                this.updateStatistics();
            }

            extractContactCount(contactHtml) {
                // First try to get from data attribute
                const $temp = $('<div>').html(contactHtml);
                const dataCount = $temp.find('[data-total-contacts]').attr('data-total-contacts');

                if (dataCount) {
                    return parseInt(dataCount);
                }

                // Fallback to text parsing (but avoid phone numbers)
                const text = $temp.text().replace(/,/g, '');
                // Look for "and more X" pattern first
                const moreMatch = text.match(/and more (\d+)/);
                if (moreMatch) {
                    // Add the visible contacts count to the "more" count
                    const visibleContacts = text.split(',').filter(item => item.trim() && !item.includes('and more')).length;
                    return visibleContacts + parseInt(moreMatch[1]);
                }

                // If no "and more", count visible contacts by commas
                const visibleContacts = text.split(',').filter(item => item.trim()).length;
                return visibleContacts;
            }

            formatContactPreview(contactsHtml, totalCount) {
                if (totalCount === 0) {
                    return `
                        <div class="empty-contacts-message">
                            <i class="fas fa-users text-muted me-2"></i>
                            <span class="text-muted">No contacts in this group yet</span>
                        </div>
                    `;
                }

                if (totalCount === 1) {
                    return `
                        <div class="contact-summary">
                            <i class="fas fa-user text-primary me-2"></i>
                            <span>1 contact in this group</span>
                        </div>
                    `;
                }

                if (totalCount <= 5) {
                    return `
                        <div class="contact-summary">
                            <i class="fas fa-users text-primary me-2"></i>
                            <span><strong>${totalCount.toLocaleString()}</strong> contacts ready for campaigns</span>
                        </div>
                    `;
                }

                // For larger groups, show a more detailed summary
                const ranges = this.getContactRangeDescription(totalCount);
                return `
                    <div class="contact-summary">
                        <i class="fas fa-users text-primary me-2"></i>
                        <span><strong>${totalCount.toLocaleString()}</strong> contacts</span>
                    </div>
                    <div class="contact-details">
                        <small class="text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            ${ranges} • Ready for targeted campaigns
                        </small>
                    </div>
                `;
            }

            getContactRangeDescription(count) {
                if (count <= 100) {
                    return 'Small group';
                } else if (count <= 1000) {
                    return 'Medium group';
                } else if (count <= 10000) {
                    return 'Large group';
                } else {
                    return 'Enterprise group';
                }
            }

            applyFilters() {
                this.filteredGroups = this.groups.filter(group => {
                    // Search filter
                    const matchesSearch = !this.currentFilters.search ||
                        group.name.toLowerCase().includes(this.currentFilters.search);

                    // Status filter
                    const matchesStatus = !this.currentFilters.status ||
                        group.status.includes(this.currentFilters.status);

                    // Count filter
                    const matchesCount = this.matchesCountFilter(group.contactCount);

                    return matchesSearch && matchesStatus && matchesCount;
                });

                this.renderGroups();
                this.updateStatistics();
            }

            matchesCountFilter(count) {
                switch (this.currentFilters.count) {
                    case 'empty': return count === 0;
                    case 'small': return count >= 1 && count <= 100;
                    case 'medium': return count >= 101 && count <= 1000;
                    case 'large': return count > 1000;
                    default: return true;
                }
            }

            renderGroups() {
                const container = $('#groups-grid');

                if (this.filteredGroups.length === 0) {
                    container.html(`
                        <div class="groups-empty">
                            <div class="groups-empty-icon">
                                <i class="fas fa-layer-group"></i>
                            </div>
                            <h4 class="groups-empty-title">No Groups Found</h4>
                            <p class="groups-empty-text">Create your first group to organize your contacts for targeted campaigns.</p>
                            <a href="{{route('customer.groups.create')}}" class="groups-btn groups-btn-primary">
                                <i class="fas fa-plus me-2"></i>Create First Group
                            </a>
                        </div>
                    `);
                    return;
                }

                const groupCards = this.filteredGroups.map(group => this.createGroupCard(group)).join('');
                container.html(groupCards);

                // Setup card event listeners
                this.setupCardEventListeners();
            }

            createGroupCard(group) {
                const isSelected = this.selectedGroups.has(group.id);
                const selectedClass = isSelected ? 'selected' : '';

                // Determine status styling
                let statusClass = 'group-status ';
                if (group.status.includes('active')) {
                    statusClass += 'active';
                } else if (group.status.includes('importing')) {
                    statusClass += 'importing';
                } else {
                    statusClass += 'inactive';
                }

                // Get initials for avatar
                const initials = group.name.split(' ')
                    .map(word => word.charAt(0))
                    .join('')
                    .substring(0, 2)
                    .toUpperCase();

                return `
                    <div class="group-card ${selectedClass}" data-group-id="${group.id}">
                        <input type="checkbox" class="group-checkbox" ${isSelected ? 'checked' : ''}>

                        <div class="group-header" style="cursor: pointer;" onclick="window.location.href='{{route('customer.groups.index')}}/${group.id}/edit'">
                            <div class="group-avatar">${initials}</div>
                            <div class="group-info">
                                <h3 class="group-name">${group.name}</h3>
                                <p class="group-contact-count">${group.contactCount.toLocaleString()} contacts</p>
                            </div>
                        </div>

                        <div class="${statusClass}">
                            ${this.getStatusIcon(group.status)}
                            ${group.status}
                        </div>

                        <div class="group-contacts">
                            <div class="group-contacts-preview">
                                ${this.formatContactPreview(group.contacts, group.contactCount)}
                            </div>
                        </div>

                        <div class="group-actions">
                            ${this.processActionButtons(group.action)}
                        </div>
                    </div>
                `;
            }

            getStatusIcon(status) {
                if (status.includes('active')) {
                    return '<i class="fas fa-check-circle"></i>';
                } else if (status.includes('importing')) {
                    return '<i class="fas fa-spinner fa-spin"></i>';
                } else {
                    return '<i class="fas fa-pause-circle"></i>';
                }
            }

            processActionButtons(actionHtml) {
                const $temp = $('<div>').html(actionHtml);
                let processedHtml = '';

                $temp.find('a, button').each((index, element) => {
                    const $el = $(element);
                    const text = $el.text().trim();
                    const classes = $el.attr('class') || '';
                    const href = $el.attr('href') || '#';
                    const dataAttrs = this.getDataAttributes($el);

                    if (text.toLowerCase().includes('edit') || text.toLowerCase().includes('show')) {
                        processedHtml += `<a href="${href}" class="group-action-btn group-action-edit" ${dataAttrs}>
                            <i class="fas fa-edit"></i> Edit
                        </a>`;
                    } else if (text.toLowerCase().includes('export')) {
                        processedHtml += `<button class="group-action-btn group-action-export export_group_contact" ${dataAttrs}>
                            <i class="fas fa-download"></i> Export
                        </button>`;
                    } else if (text.toLowerCase().includes('delete')) {
                        processedHtml += `<button class="group-action-btn group-action-delete" ${dataAttrs} onclick="if(confirm('Are you sure?')) { ${$el.attr('onclick') || ''} }">
                            <i class="fas fa-trash"></i> Delete
                        </button>`;
                    }
                });

                return processedHtml;
            }

            getDataAttributes($element) {
                let dataAttrs = '';
                $.each($element[0].attributes, function(i, attr) {
                    if (attr.name.startsWith('data-')) {
                        dataAttrs += `${attr.name}="${attr.value}" `;
                    }
                });
                return dataAttrs;
            }

            setupCardEventListeners() {
                // Card selection
                $(document).off('change', '.group-checkbox').on('change', '.group-checkbox', (e) => {
                    const groupId = $(e.target).closest('.group-card').data('group-id');
                    const isChecked = e.target.checked;

                    if (isChecked) {
                        this.selectedGroups.add(groupId);
                        $(e.target).closest('.group-card').addClass('selected');
                    } else {
                        this.selectedGroups.delete(groupId);
                        $(e.target).closest('.group-card').removeClass('selected');
                    }

                    this.updateSelectedCount();
                    this.updateSelectAllCheckbox();
                    this.toggleDeleteButton();
                });

                // Setup readmore for contact previews
                $('.group-contacts-preview').readmore({
                    collapsedHeight: 60,
                    moreLink: '<a href="#" class="text-primary">Show more</a>',
                    lessLink: '<a href="#" class="text-primary">Show less</a>'
                });
            }

            selectAllGroups() {
                this.selectedGroups.clear();
                this.filteredGroups.forEach(group => {
                    this.selectedGroups.add(group.id);
                });

                $('.group-card').addClass('selected');
                $('.group-checkbox').prop('checked', true);
                this.updateSelectedCount();
                this.toggleDeleteButton();
            }

            deselectAllGroups() {
                this.selectedGroups.clear();
                $('.group-card').removeClass('selected');
                $('.group-checkbox').prop('checked', false);
                this.updateSelectedCount();
                this.toggleDeleteButton();
            }

            updateSelectAllCheckbox() {
                const allVisible = this.filteredGroups.length;
                const selectedVisible = this.filteredGroups.filter(g => this.selectedGroups.has(g.id)).length;

                $('#select-all').prop('checked', allVisible > 0 && selectedVisible === allVisible);
            }

            updateSelectedCount() {
                $('#selected-groups').text(this.selectedGroups.size);
            }

            toggleDeleteButton() {
                if (this.selectedGroups.size > 0) {
                    $('#delete-selected').addClass('show');
                } else {
                    $('#delete-selected').removeClass('show');
                }
            }

            updateStatistics() {
                const totalGroups = this.groups.length;
                const activeGroups = this.groups.filter(g => g.status.includes('active')).length;
                const totalContacts = this.groups.reduce((sum, g) => sum + g.contactCount, 0);

                $('#total-groups').text(totalGroups);
                $('#active-groups').text(activeGroups);
                $('#total-contacts').text(totalContacts.toLocaleString());
            }

            deleteSelectedGroups() {
                if (this.selectedGroups.size === 0) return;

                if (!confirm(`Are you sure you want to delete ${this.selectedGroups.size} selected group(s)?`)) {
                    return;
                }

                const selectedIds = Array.from(this.selectedGroups);

                $.ajax({
                    method: 'POST',
                    url: '{{route('customer.group.bulk.delete')}}',
                    data: {
                        "_token": "{{csrf_token()}}",
                        ids: selectedIds
                    },
                    success: (res) => {
                        if (res.status === 'success') {
                            $(document).Toasts('create', {
                                autohide: true,
                                delay: 10000,
                                class: 'bg-success',
                                title: 'Success',
                                body: res.message,
                            });
                            this.refreshData();
                        } else {
                            $(document).Toasts('create', {
                                autohide: true,
                                delay: 10000,
                                class: 'bg-danger',
                                title: 'Error',
                                body: res.message,
                            });
                        }
                    },
                    error: (res) => {
                        $(document).Toasts('create', {
                            autohide: true,
                            delay: 10000,
                            class: 'bg-danger',
                            title: 'Error',
                            body: 'An error occurred while deleting groups.',
                        });
                    }
                });
            }

            checkImportingStatus() {
                const importingGroups = this.groups.filter(g => g.status.includes('importing'));
                if (importingGroups.length === 0) return;

                const ids = importingGroups.map(g => g.id);

                $.ajax({
                    type: 'GET',
                    url: '{{route('customer.group.check.import.status')}}',
                    data: {
                        ids: JSON.stringify(ids)
                    },
                    success: (res) => {
                        if (res.status === 'success' && res.data > 0) {
                            this.refreshData();

                            if (ids.length === res.data) {
                                clearInterval(this.interval);
                            }
                        }
                    }
                });
            }

            refreshData() {
                this.selectedGroups.clear();
                this.updateSelectedCount();
                this.toggleDeleteButton();
                $('#select-all').prop('checked', false);

                if (window.groupDataTable) {
                    window.groupDataTable.ajax.reload();
                }
            }
        }

        // Initialize GroupManager
        let interval;
        let groupDataTable = null;

        $(document).ready(function() {
            window.groupManager = new GroupManager();
        });

        // Handle export modal
        $(document).on('click', '.export_group_contact', function (e) {
            $('.confirmExport').html('Confirm');
            const id = $(this).attr('data-id');
            $('#groupId').val(id);
            $('#exportModal').modal('show');
        });

        $('#exportForm').submit(function (e) {
            setTimeout(function () {
                $('#exportModal').modal('hide');
            }, 700);
        });

        $('#label').select2({
            multiple: true
        });


    </script>
@endsection
