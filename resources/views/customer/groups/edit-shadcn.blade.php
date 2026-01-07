@extends('layouts.customer')

@section('title', 'Edit Group')

@section('extra-css')
    <link rel="stylesheet" href="{{asset('plugins/select2/css/select2.min.css')}}">
    <style>
        /* MATCHING GROUPS INDEX PAGE BRANDING */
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

        .shadcn-page {
            background: var(--groups-background);
            padding: 2rem 0;
            min-height: 100vh;
        }

        .shadcn-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Card Component - MATCHING BRANDING */
        .shadcn-card {
            background: white;
            border: 1px solid var(--groups-border);
            border-radius: 16px;
            box-shadow: var(--groups-card-shadow);
        }

        .shadcn-card-header {
            padding: 2rem;
            border-bottom: 1px solid var(--groups-border);
        }

        .shadcn-card-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #111827;
            margin: 0;
        }

        .shadcn-card-description {
            font-size: 1rem;
            color: var(--groups-muted);
            margin: 0.5rem 0 0 0;
        }

        .shadcn-card-content {
            padding: 2rem;
        }

        /* Form Elements - MATCHING BRANDING */
        .shadcn-form-group {
            margin-bottom: 1.5rem;
        }

        .shadcn-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
        }

        .shadcn-input,
        .shadcn-select {
            width: 100%;
            padding: 0.75rem 1rem;
            font-size: 0.9375rem;
            border: 2px solid var(--groups-border);
            border-radius: 12px;
            background: white;
            color: #111827;
            transition: all 0.2s ease;
        }

        .shadcn-input:hover,
        .shadcn-select:hover {
            border-color: #d1d5db;
        }

        .shadcn-input:focus,
        .shadcn-select:focus {
            outline: none;
            border-color: var(--groups-primary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .shadcn-input::placeholder {
            color: var(--groups-muted);
        }

        .shadcn-help-text {
            font-size: 0.875rem;
            color: var(--groups-muted);
            margin-top: 0.375rem;
        }

        /* Button Component - MATCHING BRANDING */
        .shadcn-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            font-size: 0.9375rem;
            font-weight: 600;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            line-height: 1;
        }

        .shadcn-btn-primary {
            background: linear-gradient(135deg, var(--groups-primary) 0%, #2563eb 100%);
            color: white;
            box-shadow: 0 4px 14px 0 rgba(59, 130, 246, 0.4);
        }

        .shadcn-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px 0 rgba(59, 130, 246, 0.6);
            color: white;
            text-decoration: none;
        }

        .shadcn-btn-secondary {
            background: white;
            color: #374151;
            border: 2px solid var(--groups-border);
        }

        .shadcn-btn-secondary:hover {
            background: var(--groups-background);
            color: #111827;
            text-decoration: none;
        }

        .shadcn-btn-ghost {
            background: transparent;
            color: #374151;
        }

        .shadcn-btn-ghost:hover {
            background: var(--groups-background);
            color: #111827;
            text-decoration: none;
        }

        /* Badge Component */
        .shadcn-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.375rem 0.875rem;
            font-size: 0.875rem;
            font-weight: 600;
            border-radius: 8px;
            border: none;
        }

        .shadcn-badge-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.3);
        }

        .shadcn-badge-warning {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
            box-shadow: 0 2px 8px rgba(245, 158, 11, 0.3);
        }

        /* Stats Grid - MATCHING BRANDING */
        .shadcn-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .shadcn-stat-card {
            background: white;
            border: 1px solid var(--groups-border);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--groups-card-shadow);
            transition: transform 0.2s;
        }

        .shadcn-stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--groups-card-shadow-hover);
        }

        .shadcn-stat-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 600;
            color: var(--groups-muted);
        }

        .shadcn-stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #111827;
            margin: 0.5rem 0;
        }

        .shadcn-stat-description {
            font-size: 0.875rem;
            color: var(--groups-muted);
        }

        /* Upload Area - MATCHING BRANDING */
        .shadcn-upload-area {
            border: 2px dashed var(--groups-border);
            border-radius: 12px;
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s ease;
            background: var(--groups-background);
        }

        .shadcn-upload-area:hover {
            border-color: var(--groups-primary);
            background: var(--groups-primary-light);
        }

        .shadcn-upload-icon {
            width: 48px;
            height: 48px;
            margin: 0 auto 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: var(--groups-primary-light);
            color: var(--groups-primary);
        }

        /* Select2 Override */
        .select2-container--default .select2-selection--multiple {
            border: 2px solid var(--groups-border) !important;
            border-radius: 12px !important;
            min-height: 2.5rem !important;
            background: white !important;
            transition: all 0.2s ease;
        }

        .select2-container--default.select2-container--focus .select2-selection--multiple {
            border-color: var(--groups-primary) !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1) !important;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background: var(--groups-primary) !important;
            border: none !important;
            color: white !important;
            border-radius: 6px !important;
            padding: 0.25rem 0.75rem !important;
            font-weight: 500 !important;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
            color: white !important;
            margin-right: 0.25rem !important;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
            color: rgba(255, 255, 255, 0.8) !important;
        }

        /* Header Actions */
        .shadcn-header-actions {
            display: flex;
            gap: 0.75rem;
            align-items: center;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .shadcn-page {
                padding: 1rem 0.5rem;
            }

            .shadcn-header-actions {
                flex-direction: column;
                width: 100%;
            }

            .shadcn-btn {
                width: 100%;
            }
        }
    </style>
@endsection

@section('content')
    <div class="shadcn-page">
        <div class="shadcn-container">
            <!-- Header Card -->
            <div class="shadcn-card" style="margin-bottom: 1.5rem;">
                <div class="shadcn-card-header">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
                        <div>
                            <h1 class="shadcn-card-title">Edit Group</h1>
                            <p class="shadcn-card-description">Update group details and manage contacts</p>
                        </div>
                        <div class="shadcn-header-actions">
                            <button type="button" class="shadcn-btn shadcn-btn-secondary export-group-btn" data-id="{{$group->id}}">
                                <i class="fas fa-download"></i>
                                Export
                            </button>
                            <a href="{{route('customer.groups.index')}}" class="shadcn-btn shadcn-btn-ghost">
                                <i class="fas fa-arrow-left"></i>
                                Back
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="shadcn-stats-grid">
                <div class="shadcn-stat-card">
                    <div class="shadcn-stat-label">Total Contacts</div>
                    <div class="shadcn-stat-value">{{ $group->contacts()->count() }}</div>
                    <div class="shadcn-stat-description">Contacts in this group</div>
                </div>

                <div class="shadcn-stat-card">
                    <div class="shadcn-stat-label">Status</div>
                    <div class="shadcn-stat-value" style="font-size: 1.25rem;">
                        <span class="shadcn-badge {{ $group->status == 'active' ? 'shadcn-badge-success' : 'shadcn-badge-warning' }}">
                            {{ ucfirst($group->status) }}
                        </span>
                    </div>
                    <div class="shadcn-stat-description">Current group status</div>
                </div>

                <div class="shadcn-stat-card">
                    <div class="shadcn-stat-label">Created</div>
                    <div class="shadcn-stat-value" style="font-size: 1rem;">{{ $group->created_at->format('M d, Y') }}</div>
                    <div class="shadcn-stat-description">{{ $group->created_at->diffForHumans() }}</div>
                </div>
            </div>

            <!-- Warning for large groups -->
            @if(count($groupContactIds) >= 200)
                <div class="shadcn-card" style="margin-bottom: 1.5rem; border-left: 4px solid hsl(48 96% 53%);">
                    <div class="shadcn-card-content">
                        <div style="display: flex; gap: 1rem;">
                            <i class="fas fa-exclamation-triangle" style="color: hsl(48 96% 53%); font-size: 1.25rem;"></i>
                            <div>
                                <strong>Large Group Notice</strong>
                                <p style="margin: 0.25rem 0 0 0; color: hsl(0 0% 45%);">{{ trans('customer.can_not_modify_previous_contact_warn') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Form -->
            <form method="post" id="groupForm" enctype="multipart/form-data" action="{{route('customer.groups.update',[$group])}}">
                @csrf
                @method('put')

                <!-- Basic Information -->
                <div class="shadcn-card" style="margin-bottom: 1.5rem;">
                    <div class="shadcn-card-header">
                        <h3 class="shadcn-card-title" style="font-size: 1.125rem;">Basic Information</h3>
                        <p class="shadcn-card-description">Update the group name and status</p>
                    </div>
                    <div class="shadcn-card-content">
                        <div class="shadcn-form-group">
                            <label for="name" class="shadcn-label">Group Name</label>
                            <input type="text" name="name" id="name" class="shadcn-input"
                                   value="{{isset($group) && $group->name ? $group->name : old('name')}}"
                                   placeholder="Enter group name">
                            <div class="shadcn-help-text">Choose a unique name for this contact group</div>
                        </div>

                        <div class="shadcn-form-group" style="margin-bottom: 0;">
                            <label for="status" class="shadcn-label">Status</label>
                            <select name="status" id="status" class="shadcn-select">
                                <option {{isset($group) && $group->status=='active'?'selected':''}} value="active">Active</option>
                                <option {{isset($group) && $group->status=='inactive'?'selected':''}} value="inactive">Inactive</option>
                            </select>
                            <div class="shadcn-help-text">Active groups can be used in campaigns</div>
                        </div>
                    </div>
                </div>

                <!-- Contacts Management -->
                <div class="shadcn-card" style="margin-bottom: 1.5rem;">
                    <div class="shadcn-card-header">
                        <h3 class="shadcn-card-title" style="font-size: 1.125rem;">Manage Contacts</h3>
                        <p class="shadcn-card-description">Add or remove contacts from this group</p>
                    </div>
                    <div class="shadcn-card-content">
                        @if(!isset($groupContactIds) || count($groupContactIds)<200)
                            <div class="shadcn-form-group">
                                <label for="contacts" class="shadcn-label">Select Contacts</label>
                                <select name="contact_ids[]" class="select2" multiple="multiple"
                                        data-placeholder="Search contacts..." style="width: 100%;" id="contacts">
                                </select>
                                <div class="shadcn-help-text">Search by phone number or name</div>
                            </div>
                        @else
                            <input type="hidden" name="is_contact_not_editable" value="yes">
                            <div class="shadcn-card" style="border-left: 4px solid hsl(48 96% 53%);">
                                <div class="shadcn-card-content" style="padding: 1rem;">
                                    <i class="fas fa-info-circle" style="color: hsl(48 96% 53%);"></i>
                                    Too many contacts to edit individually. Use CSV upload to add more.
                                </div>
                            </div>
                        @endif

                        <div class="shadcn-form-group" style="margin-bottom: 0; margin-top: 1.5rem;">
                            <label for="contact_csv" class="shadcn-label">Upload CSV/Excel</label>
                            <div class="shadcn-upload-area" onclick="document.getElementById('contact_csv').click()">
                                <div class="shadcn-upload-icon">
                                    <i class="fas fa-cloud-upload-alt" style="font-size: 1.5rem;"></i>
                                </div>
                                <div style="font-weight: 500; margin-bottom: 0.25rem;">Click to upload</div>
                                <div style="font-size: 0.875rem; color: hsl(0 0% 60%);">CSV or Excel file (Max 50MB)</div>
                                <input type="file" name="contact_csv" id="contact_csv" style="display: none;">
                            </div>
                            <div class="shadcn-help-text">
                                <a target="_blank" href="{{route('customer.download.sample',['type'=>'group'])}}" style="color: hsl(0 0% 9%); text-decoration: underline;">Download sample template</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="shadcn-card">
                    <div class="shadcn-card-content">
                        <div style="display: flex; gap: 0.75rem; justify-content: flex-end;">
                            <a href="{{route('customer.groups.index')}}" class="shadcn-btn shadcn-btn-secondary">
                                Cancel
                            </a>
                            <button type="submit" class="shadcn-btn shadcn-btn-primary">
                                <i class="fas fa-save"></i>
                                Update Group
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Export Modal -->
    <div class="modal fade" id="exportModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 16px; border: 2px solid var(--groups-border); box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);">
                <form action="{{route('customer.export.group.contact')}}" id="exportForm" method="get">
                    <div class="modal-header" style="border-bottom: 2px solid var(--groups-border); background: var(--groups-background);">
                        <h5 class="modal-title" style="font-weight: 700; color: #111827; font-size: 1.25rem;">
                            <i class="fas fa-download" style="color: var(--groups-primary); margin-right: 0.5rem;"></i>
                            Export Group Contacts
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" style="font-size: 1.75rem; color: #6b7280;">&times;</button>
                    </div>
                    <div class="modal-body" style="padding: 1.5rem;">
                        <input type="hidden" name="id" id="groupId" value="{{$group->id}}">
                        <div class="shadcn-form-group" style="margin-bottom: 0;">
                            <label for="exportLabel" class="shadcn-label">Filter by Labels (Optional)</label>
                            <div class="shadcn-help-text" style="margin-bottom: 0.75rem;">Leave empty to export all contacts, or select specific labels to filter</div>
                            <select name="label[]" class="form-control" id="exportLabel" multiple>
                                @foreach($labels as $label)
                                    <option value="{{$label->id}}" selected>{{$label->title}}</option>
                                @endforeach
                            </select>
                            <div class="shadcn-help-text" style="margin-top: 0.5rem;">All labels selected by default</div>
                        </div>
                    </div>
                    <div class="modal-footer" style="border-top: 2px solid var(--groups-border); background: var(--groups-background); padding: 1rem 1.5rem;">
                        <button type="button" class="shadcn-btn shadcn-btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="shadcn-btn shadcn-btn-primary">
                            <i class="fas fa-download"></i>
                            Export
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('extra-scripts')
    <script src="{{asset('plugins/jquery-validation/jquery.validate.min.js')}}"></script>
    <script src="{{asset('plugins/select2/js/select2.full.min.js')}}"></script>

    <script>
        "use strict";

        $('#groupForm').validate({
            rules: { name: { required: true } },
            messages: { name: { required: "Please provide a group name" } },
            errorElement: 'span',
            errorPlacement: function (error, element) {
                error.addClass('invalid-feedback');
                error.css('color', 'hsl(0 72% 51%)');
                element.closest('.shadcn-form-group').append(error);
            },
            highlight: function (element) {
                $(element).css('border-color', 'hsl(0 72% 51%)');
            },
            unhighlight: function (element) {
                $(element).css('border-color', 'hsl(0 0% 90%)');
            }
        });

        document.getElementById('contact_csv').addEventListener('change', function(e) {
            if (this.files.length > 0) {
                const fileName = this.files[0].name;
                const uploadArea = this.closest('.shadcn-upload-area');
                const titleDiv = uploadArea.querySelector('div[style*="font-weight"]');
                titleDiv.textContent = '✓ ' + fileName;
                uploadArea.style.borderColor = 'hsl(142 76% 53%)';
                uploadArea.style.background = 'hsl(142 76% 95%)';
            }
        });

        @if(count($groupContactIds)<200)
        $(function () {
            let preData = @json($groupContactIds);
            var selected = [];
            for (var s in preData) {
                selected.push(preData[s].id);
            }

            $('.select2').select2({
                data: preData,
                ajax: {
                    delay: 500,
                    url: '{{route('customer.contact.get.search')}}',
                    data: function (params) {
                        return { search: params.term, page: params.page || 1 };
                    },
                    cache: true
                }
            }).val(selected).trigger('change');
        });
        @endif

        // Export button
        $('.export-group-btn').on('click', function() {
            $('#exportModal').modal('show');
        });

        // Export labels select2
        $('#exportLabel').select2({
            placeholder: 'Select labels',
            allowClear: true
        });

        // Export form
        $('#exportForm').on('submit', function() {
            setTimeout(function() {
                $('#exportModal').modal('hide');
            }, 500);
        });
    </script>
@endsection
