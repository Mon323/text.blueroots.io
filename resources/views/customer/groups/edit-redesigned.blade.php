@extends('layouts.customer')

@section('title', 'Edit Group')

@section('extra-css')
    <link rel="stylesheet" href="{{asset('plugins/select2/css/select2.min.css')}}">
    <style>
        /* Shadcn/UI Inspired Design - Scoped to edit page only */
        .edit-page-container {
            --primary: #3b82f6;
            --primary-dark: #2563eb;
            --border: #e5e7eb;
            --background: #f9fafb;
            --card: #ffffff;
            --muted: #6b7280;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
        }

        /* Container */
        .edit-page-container {
            background: #f9fafb;
            min-height: 100vh;
            padding: 2rem 0;
        }

        /* Header Card */
        .page-header {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border: 1px solid var(--border);
        }

        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1.5rem;
        }

        .header-title-section {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .header-icon {
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.75rem;
        }

        .page-title {
            font-size: 1.875rem;
            font-weight: 700;
            color: #111827;
            margin: 0;
        }

        .page-subtitle {
            font-size: 0.95rem;
            color: var(--muted);
            margin: 0.25rem 0 0 0;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border: 1px solid var(--border);
            transition: transform 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .stat-title {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 600;
            color: var(--muted);
        }

        .stat-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #111827;
        }

        .stat-label {
            font-size: 0.875rem;
            color: var(--muted);
            margin-top: 0.5rem;
        }

        /* Form Card */
        .form-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border: 1px solid var(--border);
            margin-bottom: 2rem;
        }

        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #111827;
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--background);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .section-icon {
            width: 28px;
            height: 28px;
            background: #dbeafe;
            color: var(--primary);
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Form Elements */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
        }

        .form-label.required::after {
            content: " *";
            color: var(--danger);
        }

        .form-input,
        .form-select {
            width: 100%;
            padding: 0.625rem 0.875rem;
            font-size: 0.9375rem;
            border: 2px solid var(--border);
            border-radius: 8px;
            background: white;
            color: #111827;
            transition: all 0.2s;
        }

        .form-input:hover,
        .form-select:hover {
            border-color: #d1d5db;
        }

        .form-input:focus,
        .form-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .form-help {
            font-size: 0.8125rem;
            color: var(--muted);
            margin-top: 0.375rem;
        }

        .form-input.is-invalid {
            border-color: var(--danger);
        }

        .invalid-feedback {
            color: var(--danger);
            font-size: 0.8125rem;
            margin-top: 0.375rem;
        }

        /* Select2 Override */
        .select2-container--default .select2-selection--multiple {
            border: 2px solid var(--border) !important;
            border-radius: 8px !important;
            min-height: 42px !important;
        }

        .select2-container--default.select2-container--focus .select2-selection--multiple {
            border-color: var(--primary) !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1) !important;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background: var(--primary) !important;
            border: none !important;
            color: white !important;
            border-radius: 6px !important;
            padding: 3px 10px !important;
        }

        /* Upload Area */
        .upload-area {
            border: 2px dashed var(--border);
            border-radius: 12px;
            padding: 2rem;
            text-align: center;
            background: var(--background);
            transition: all 0.2s;
            cursor: pointer;
        }

        .upload-area:hover {
            border-color: var(--primary);
            background: #eff6ff;
        }

        .upload-icon {
            width: 48px;
            height: 48px;
            margin: 0 auto 1rem;
            background: #dbeafe;
            color: var(--primary);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .upload-title {
            font-size: 0.9375rem;
            font-weight: 600;
            color: #111827;
            margin-bottom: 0.25rem;
        }

        .upload-subtitle {
            font-size: 0.8125rem;
            color: var(--muted);
        }

        /* Alert */
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border-left: 4px solid;
            display: flex;
            gap: 0.75rem;
        }

        .alert-warning {
            background: #fef3c7;
            border-color: var(--warning);
            color: #92400e;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.625rem 1.25rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.9375rem;
            transition: all 0.2s;
            border: none;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 6px rgba(59, 130, 246, 0.4);
            color: white;
        }

        .btn-secondary {
            background: white;
            color: #374151;
            border: 2px solid var(--border);
        }

        .btn-secondary:hover {
            background: var(--background);
            color: #111827;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .edit-page-container {
                padding: 1rem 0;
            }

            .page-header {
                padding: 1.5rem;
            }

            .header-content {
                flex-direction: column;
                align-items: flex-start;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .form-card {
                padding: 1.5rem;
            }
        }
    </style>
@endsection

@section('content')
    <div class="edit-page-container">
        <div class="container-fluid">
            <!-- Header -->
            <div class="page-header">
                <div class="header-content">
                    <div class="header-title-section">
                        <div class="header-icon">
                            <i class="fas fa-edit"></i>
                        </div>
                        <div>
                            <h1 class="page-title">Edit Group</h1>
                            <p class="page-subtitle">Update group details and manage contacts</p>
                        </div>
                    </div>
                    <div style="display: flex; gap: 1rem;">
                        <button type="button" class="btn btn-secondary export-group-btn" data-id="{{$group->id}}">
                            <i class="fas fa-download"></i>
                            Export Contacts
                        </button>
                        <a href="{{route('customer.groups.index')}}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i>
                            Back to Groups
                        </a>
                    </div>
                </div>
            </div>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Total Contacts</span>
                        <div class="stat-icon" style="background: #dbeafe; color: #3b82f6;">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <div class="stat-value">{{ $group->contacts()->count() }}</div>
                    <div class="stat-label">Contacts in this group</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Status</span>
                        <div class="stat-icon" style="background: {{ $group->status == 'active' ? '#d1fae5' : '#fee2e2' }}; color: {{ $group->status == 'active' ? '#10b981' : '#ef4444' }};">
                            <i class="fas {{ $group->status == 'active' ? 'fa-check-circle' : 'fa-pause-circle' }}"></i>
                        </div>
                    </div>
                    <div class="stat-value" style="font-size: 1.25rem; text-transform: capitalize;">{{ $group->status }}</div>
                    <div class="stat-label">Current status</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Created</span>
                        <div class="stat-icon" style="background: #fef3c7; color: #f59e0b;">
                            <i class="fas fa-calendar"></i>
                        </div>
                    </div>
                    <div class="stat-value" style="font-size: 1rem;">{{ $group->created_at->format('M d, Y') }}</div>
                    <div class="stat-label">{{ $group->created_at->diffForHumans() }}</div>
                </div>
            </div>

            <!-- Warning -->
            @if(count($groupContactIds) >= 200)
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle" style="font-size: 1.25rem;"></i>
                    <div>
                        <strong>Large Group:</strong> {{ trans('customer.can_not_modify_previous_contact_warn') }}
                    </div>
                </div>
            @endif

            <!-- Form -->
            <form method="post" id="groupForm" enctype="multipart/form-data" action="{{route('customer.groups.update',[$group])}}">
                @csrf
                @method('put')

                <!-- Basic Info -->
                <div class="form-card">
                    <h3 class="section-title">
                        <span class="section-icon"><i class="fas fa-info-circle"></i></span>
                        Basic Information
                    </h3>

                    <div class="form-group">
                        <label for="name" class="form-label required">Group Name</label>
                        <input value="{{isset($group) && $group->name ? $group->name : old('name')}}"
                               type="text" name="name" class="form-input" id="name"
                               placeholder="Enter group name">
                        <small class="form-help">Choose a unique name for this contact group</small>
                    </div>

                    <div class="form-group">
                        <label for="status" class="form-label required">Status</label>
                        <select name="status" id="status" class="form-select">
                            <option {{isset($group) && $group->status=='active'?'selected':''}} value="active">Active</option>
                            <option {{isset($group) && $group->status=='inactive'?'selected':''}} value="inactive">Inactive</option>
                        </select>
                        <small class="form-help">Active groups can be used in campaigns</small>
                    </div>
                </div>

                <!-- Contacts -->
                <div class="form-card">
                    <h3 class="section-title">
                        <span class="section-icon"><i class="fas fa-users"></i></span>
                        Manage Contacts
                    </h3>

                    @if(!isset($groupContactIds) || count($groupContactIds)<200)
                        <div class="form-group">
                            <label for="contacts" class="form-label">Select Contacts</label>
                            <select name="contact_ids[]" class="select2" multiple="multiple"
                                    data-placeholder="Search contacts..." style="width: 100%;" id="contacts">
                            </select>
                            <small class="form-help"><i class="fas fa-search"></i> Search by phone number or name</small>
                        </div>
                    @else
                        <input type="hidden" name="is_contact_not_editable" value="yes">
                        <div class="alert alert-warning">
                            <i class="fas fa-info-circle" style="font-size: 1.25rem;"></i>
                            <div>Too many contacts to edit individually. Use CSV upload to add more.</div>
                        </div>
                    @endif

                    <div class="form-group">
                        <label for="contact_csv" class="form-label">Upload CSV/Excel</label>
                        <div class="upload-area" onclick="document.getElementById('contact_csv').click()">
                            <div class="upload-icon">
                                <i class="fas fa-cloud-upload-alt"></i>
                            </div>
                            <div class="upload-title">Click to upload</div>
                            <div class="upload-subtitle">CSV or Excel file (Max 50MB)</div>
                            <input type="file" name="contact_csv" id="contact_csv" style="display:none;">
                        </div>
                        <small class="form-help">
                            <i class="fas fa-download"></i>
                            <a target="_blank" href="{{route('customer.download.sample',['type'=>'group'])}}" style="color: #3b82f6;">Download sample</a>
                        </small>
                    </div>
                </div>

                <!-- Actions -->
                <div class="form-card" style="background: #f9fafb; border: 2px dashed #e5e7eb;">
                    <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                        <a href="{{route('customer.groups.index')}}" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Group
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Export Modal -->
    <div class="modal fade" id="exportModal" tabindex="-1" role="dialog" aria-labelledby="exportModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content" style="border-radius: 12px; border: 1px solid var(--border); overflow: hidden;">
                <form action="{{route('customer.export.group.contact')}}" id="exportForm" method="get">
                    <!-- Modal Header -->
                    <div class="modal-header" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; border-bottom: none; padding: 1.5rem;">
                        <div style="display: flex; align-items: center; gap: 1rem; width: 100%;">
                            <div style="width: 48px; height: 48px; background: rgba(255, 255, 255, 0.2); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                                <i class="fas fa-download"></i>
                            </div>
                            <div style="flex: 1;">
                                <h4 class="modal-title" id="exportModalTitle" style="margin: 0; font-size: 1.25rem; font-weight: 700; color: white;">Export Group Contacts</h4>
                                <p style="margin: 0.25rem 0 0 0; font-size: 0.875rem; color: rgba(255, 255, 255, 0.9);">Download contacts with selected labels</p>
                            </div>
                        </div>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="position: absolute; top: 1rem; right: 1rem; background: rgba(255, 255, 255, 0.2); border: none; border-radius: 6px; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem; cursor: pointer; opacity: 1;">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <div class="modal-body" style="padding: 1.5rem; background: white;">
                        <input type="hidden" name="id" id="groupId" value="{{$group->id}}">

                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="label" style="display: block; font-size: 0.875rem; font-weight: 600; color: #374151; margin-bottom: 0.5rem;">
                                <i class="fas fa-tags" style="color: var(--primary);"></i> Filter by Labels (Optional)
                            </label>
                            <p style="font-size: 0.8125rem; color: var(--muted); margin-bottom: 1rem;">
                                Leave empty to export all contacts, or select specific labels to filter
                            </p>
                            <select name="label[]" class="form-control" id="exportLabel" multiple style="border: 2px solid var(--border); border-radius: 8px; padding: 0.75rem; font-size: 0.875rem; width: 100%;">
                                @foreach($labels as $label)
                                    <option value="{{$label->id}}" selected>{{$label->title}}</option>
                                @endforeach
                            </select>
                            <small style="display: block; margin-top: 0.5rem; font-size: 0.75rem; color: var(--muted);">
                                <i class="fas fa-info-circle"></i> All labels are selected by default
                            </small>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="modal-footer" style="padding: 1rem 1.5rem; background: var(--background); border-top: 1px solid var(--border);">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-download"></i> Export Contacts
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
                element.closest('.form-group').append(error);
            },
            highlight: function (element) { $(element).addClass('is-invalid'); },
            unhighlight: function (element) { $(element).removeClass('is-invalid'); }
        });

        document.getElementById('contact_csv').addEventListener('change', function(e) {
            if (this.files.length > 0) {
                const fileName = this.files[0].name;
                const uploadArea = this.closest('.upload-area');
                uploadArea.querySelector('.upload-title').textContent = '✓ ' + fileName;
                uploadArea.querySelector('.upload-subtitle').textContent = 'Ready to upload';
                uploadArea.style.borderColor = '#10b981';
                uploadArea.style.background = '#d1fae5';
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

        // Export button handler
        $('.export-group-btn').on('click', function() {
            $('#exportModal').modal('show');
        });

        // Initialize Select2 for labels in export modal
        $('#exportLabel').select2({
            placeholder: 'Select labels to export',
            allowClear: true,
            width: '100%'
        });

        // Handle export form submission
        $('#exportForm').on('submit', function() {
            setTimeout(function() {
                $('#exportModal').modal('hide');
            }, 500);
        });
    </script>
@endsection
