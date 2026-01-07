@extends('layouts.customer')

@section('title','Create Group')

@section('extra-css')
    <link rel="stylesheet" href="{{asset('plugins/select2/css/select2.min.css')}}">
    {{-- SheetJS library for Excel reading --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <style>
        /* ============================================
           MODERN GROUP CREATE PAGE - SHADCN/UI INSPIRED
           ============================================ */

        :root {
            --group-primary: #3b82f6;
            --group-primary-light: #dbeafe;
            --group-success: #10b981;
            --group-success-light: #d1fae5;
            --group-warning: #f59e0b;
            --group-warning-light: #fef3c7;
            --group-danger: #ef4444;
            --group-danger-light: #fee2e2;
            --group-muted: #6b7280;
            --group-border: #e5e7eb;
            --group-background: #f8fafc;
            --group-card-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            --group-card-shadow-hover: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        .group-create-container {
            background: var(--group-background);
            min-height: 100vh;
            padding: 2rem 0;
        }

        .group-create-header {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--group-card-shadow);
            border: 1px solid var(--group-border);
        }

        .group-header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1.5rem;
        }

        .group-title-section {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .group-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, var(--group-primary) 0%, #2563eb 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }

        .group-main-title {
            font-size: 1.875rem;
            font-weight: 700;
            color: #111827;
            margin: 0;
            line-height: 1.2;
        }

        .group-subtitle {
            font-size: 1rem;
            color: var(--group-muted);
            margin: 0.5rem 0 0 0;
            line-height: 1.5;
        }

        .group-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .group-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.875rem;
            transition: all 0.2s ease;
            border: none;
            cursor: pointer;
            text-decoration: none;
            line-height: 1;
        }

        .group-btn-primary {
            background: linear-gradient(135deg, var(--group-primary) 0%, #2563eb 100%);
            color: white;
            box-shadow: 0 4px 14px 0 rgba(59, 130, 246, 0.4);
        }

        .group-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px 0 rgba(59, 130, 246, 0.6);
            color: white;
            text-decoration: none;
        }

        .group-btn-secondary {
            background: #f3f4f6;
            color: #374151;
            border: 1px solid #d1d5db;
        }

        .group-btn-secondary:hover {
            background: #e5e7eb;
            color: #374151;
            text-decoration: none;
        }

        /* Form Container */
        .group-form-container {
            background: white;
            border-radius: 12px;
            box-shadow: var(--group-card-shadow);
            border: 1px solid var(--group-border);
            overflow: hidden;
        }

        .group-form-section {
            padding: 2rem;
            border-bottom: 1px solid var(--group-border);
        }

        .group-form-section:last-child {
            border-bottom: none;
        }

        .group-section-header {
            margin-bottom: 1.5rem;
        }

        .group-section-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: #1f2937;
            margin: 0 0 0.5rem 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .group-section-icon {
            color: var(--group-primary);
            font-size: 1rem;
        }

        .group-section-description {
            font-size: 0.875rem;
            color: var(--group-muted);
            margin: 0;
            line-height: 1.5;
        }

        .group-form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }

        .group-form-full {
            grid-column: 1 / -1;
        }

        .group-form-group {
            display: flex;
            flex-direction: column;
        }

        .group-label {
            font-size: 0.875rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .group-required {
            color: #ef4444;
            font-weight: 500;
        }

        .group-optional {
            color: #6b7280;
            font-weight: 400;
            font-size: 0.75rem;
            background: #f3f4f6;
            padding: 0.125rem 0.5rem;
            border-radius: 6px;
        }

        .group-input,
        .group-select,
        .group-textarea {
            border: 2px solid #e5e7eb !important;
            border-radius: 8px !important;
            padding: 0.75rem 1rem !important;
            font-size: 0.875rem !important;
            background: white !important;
            transition: all 0.2s ease;
            font-family: inherit !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }

        .group-input:focus,
        .group-select:focus,
        .group-textarea:focus {
            outline: none !important;
            border-color: var(--group-primary) !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1) !important;
        }

        .group-help-section {
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .group-help-icon {
            color: var(--group-primary);
            font-size: 0.875rem;
            margin-top: 0.125rem;
            flex-shrink: 0;
        }

        .group-help-text {
            font-size: 0.8125rem;
            color: var(--group-muted);
            margin: 0;
            line-height: 1.5;
        }

        /* File Upload Styling */
        .group-file-upload {
            position: relative;
        }

        .group-file-input {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
            z-index: 10;
        }

        .group-file-label {
            display: block;
            cursor: pointer;
        }

        .group-upload-text {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.25rem;
            position: relative;
            z-index: 1;
        }

        .group-upload-subtext {
            font-size: 0.8125rem;
            color: #6b7280;
            position: relative;
            z-index: 1;
        }

        .group-sample-link {
            color: var(--group-primary);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.8125rem;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            margin-top: 0.5rem;
        }

        .group-sample-link:hover {
            color: #2563eb;
            text-decoration: none;
        }

        /* Modern Status Dropdown */
        .group-status-dropdown {
            position: relative;
            display: inline-block;
            width: 100%;
        }

        .group-status-select {
            appearance: none !important;
            background: white !important;
            border: 2px solid #e5e7eb !important;
            border-radius: 8px !important;
            padding: 0.75rem 2.5rem 0.75rem 1rem !important;
            font-size: 0.875rem !important;
            font-weight: 500 !important;
            color: #374151 !important;
            cursor: pointer !important;
            transition: all 0.2s ease !important;
            width: 100% !important;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e") !important;
            background-position: right 0.75rem center !important;
            background-repeat: no-repeat !important;
            background-size: 1rem !important;
        }

        .group-status-select:focus {
            outline: none !important;
            border-color: var(--group-primary) !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1) !important;
        }

        .group-status-select:hover {
            border-color: #d1d5db !important;
        }

        /* Status Option Styling */
        .group-status-select option {
            padding: 0.75rem 1rem !important;
            font-weight: 500 !important;
            background: white !important;
            color: #374151 !important;
        }

        .group-status-select option[value="active"] {
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%) !important;
            color: #059669 !important;
        }

        .group-status-select option[value="inactive"] {
            background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%) !important;
            color: #dc2626 !important;
        }

        /* Status Icons and Indicators */
        .group-status-indicator {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
        }

        .group-status-icon {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
        }

        .group-status-icon.active {
            background: #10b981;
            box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.2);
        }

        .group-status-icon.inactive {
            background: #ef4444;
            box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.2);
        }

        /* Custom Select2 Styling */
        .select2-container--default .select2-selection--multiple {
            border: 2px solid #e5e7eb !important;
            border-radius: 8px !important;
            padding: 0.5rem !important;
            min-height: 48px !important;
            background: white !important;
        }

        .select2-container--default.select2-container--focus .select2-selection--multiple {
            border-color: var(--group-primary) !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1) !important;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background-color: var(--group-primary-light) !important;
            border: 1px solid var(--group-primary) !important;
            color: var(--group-primary) !important;
            border-radius: 6px !important;
            padding: 0.25rem 0.5rem !important;
            font-size: 0.8125rem !important;
        }

        /* Enhanced File Upload */
        .group-file-drop-zone {
            border: 2px dashed #d1d5db;
            border-radius: 12px;
            padding: 2.5rem;
            text-align: center;
            background: linear-gradient(135deg, #fafafa 0%, #f8fafc 100%);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .group-file-drop-zone::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.05) 0%, rgba(37, 99, 235, 0.05) 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .group-file-drop-zone:hover {
            border-color: var(--group-primary);
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .group-file-drop-zone:hover::before {
            opacity: 1;
        }

        .group-upload-icon {
            font-size: 2.5rem;
            color: #6b7280;
            margin-bottom: 1rem;
            display: block;
            transition: all 0.3s ease;
        }

        .group-file-drop-zone:hover .group-upload-icon {
            color: var(--group-primary);
            transform: scale(1.1);
        }

        /* Form Footer */
        .group-form-footer {
            background: #f9fafb;
            padding: 1.5rem 2rem;
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            border-top: 1px solid var(--group-border);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .group-create-container {
                padding: 1rem 0;
            }

            .group-create-header {
                padding: 1.5rem;
                margin-bottom: 1.5rem;
            }

            .group-header-content {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .group-form-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .group-form-section {
                padding: 1.5rem;
            }

            .group-form-footer {
                padding: 1rem 1.5rem;
                flex-direction: column-reverse;
            }

            .group-btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
@endsection

@section('content')
    <div class="group-create-container">
        <div class="container-fluid">
            <!-- Modern Header -->
            <div class="group-create-header">
                <div class="group-header-content">
                    <div class="group-title-section">
                        <div class="group-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div>
                            <h1 class="group-main-title">Create New Group</h1>
                            <p class="group-subtitle">Organize your contacts into groups for targeted messaging campaigns</p>
                        </div>
                    </div>
                    <div class="group-actions">
                        <a href="{{route('customer.groups.index')}}" class="group-btn group-btn-secondary">
                            <i class="fas fa-arrow-left"></i>
                            Back to Groups
                        </a>
                    </div>
                </div>
            </div>

            <!-- Modern Form -->
            <div class="group-form-container">
                <form method="post" role="form" id="groupForm" action="{{route('customer.groups.store')}}" enctype="multipart/form-data">
                    @csrf

                    <!-- Basic Information Section -->
                    <div class="group-form-section">
                        <div class="group-section-header">
                            <h3 class="group-section-title">
                                <i class="fas fa-info-circle group-section-icon"></i>
                                Basic Information
                            </h3>
                            <p class="group-section-description">Enter the basic details for your contact group</p>
                        </div>

                        <div class="group-form-grid">
                            <div class="group-form-group">
                                <label class="group-label" for="name">
                                    Group Name
                                    <span class="group-required">*</span>
                                </label>
                                <input
                                    value="{{isset($group) && $group->name?$group->name:old('name')}}"
                                    type="text"
                                    name="name"
                                    class="group-input"
                                    id="name"
                                    placeholder="e.g., VIP Customers, Newsletter Subscribers"
                                    required
                                >
                                <div class="group-help-section">
                                    <i class="fas fa-info-circle group-help-icon"></i>
                                    <p class="group-help-text">Choose a descriptive name that helps you identify this group easily</p>
                                </div>
                            </div>

                            <div class="group-form-group">
                                <label class="group-label" for="status">
                                    Status
                                </label>
                                <div class="group-status-dropdown">
                                    <select name="status" id="status" class="group-status-select">
                                        <option {{isset($group) && $group->status=='active'?'selected':''}} value="active">
                                            🟢 Active
                                        </option>
                                        <option {{isset($group) && $group->status=='inactive'?'selected':''}} value="inactive">
                                            🔴 Inactive
                                        </option>
                                    </select>
                                </div>
                                <div class="group-help-section">
                                    <i class="fas fa-toggle-on group-help-icon"></i>
                                    <p class="group-help-text">Active groups can be used in campaigns and messaging</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Contact Management Section -->
                    <div class="group-form-section">
                        <div class="group-section-header">
                            <h3 class="group-section-title">
                                <i class="fas fa-address-book group-section-icon"></i>
                                Contact Management
                            </h3>
                            <p class="group-section-description">Add contacts to your group using the options below</p>
                        </div>

                        @if(!isset($groupContactIds) || count($groupContactIds)<200)
                        <div class="group-form-group group-form-full">
                            <label class="group-label" for="contacts">
                                Select Contacts
                                <span class="group-optional">Optional</span>
                            </label>
                            <select name="contact_ids[]" class="select2" multiple="multiple" data-placeholder="Search and select contacts..." style="width: 100%;" id="contacts">
                            </select>
                            <div class="group-help-section">
                                <i class="fas fa-search group-help-icon"></i>
                                <p class="group-help-text">Search for existing contacts by name or phone number. You can select multiple contacts.</p>
                            </div>
                        </div>
                        @else
                        <input type="hidden" name="is_contact_not_editable" value="yes">
                        <div class="group-form-group group-form-full">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                This group has too many contacts ({{count($groupContactIds)}}) to display individual selection. Please use CSV upload to manage contacts.
                            </div>
                        </div>
                        @endif

                        <div class="group-form-group group-form-full">
                            <label class="group-label" for="contact_csv">
                                Upload Contacts (CSV)
                                <span class="group-optional">Optional</span>
                            </label>

                            <!-- Simple CSV Upload with Mapping -->
                            <div class="group-file-upload">
                                <input type="file" class="group-file-input" name="contact_csv" id="contact_csv" accept=".csv,.xls,.xlsx">
                                <label class="group-file-label" for="contact_csv">
                                    <div class="group-file-drop-zone">
                                        <i class="fas fa-cloud-upload-alt group-upload-icon"></i>
                                        <span class="group-upload-text">Choose CSV or Excel file</span>
                                        <span class="group-upload-subtext">Column mapping for both CSV and Excel files</span>
                                    </div>
                                </label>
                            </div>

                            <!-- Hidden mapping data -->
                            <input type="hidden" name="csv_mapping" id="csv_mapping">
                            <input type="hidden" name="upload_validated" id="upload_validated" value="0">

                            <!-- Check Upload Button -->

                            <!-- Fallback for non-JS users -->
                            <noscript>
                                <div class="alert alert-warning">
                                    <strong>JavaScript Required:</strong> The enhanced CSV mapping feature requires JavaScript.
                                    Please enable JavaScript in your browser for the best experience.
                                </div>
                                <div class="group-file-upload">
                                    <input type="file" class="group-file-input" name="contact_csv_basic" id="contact_csv_basic" accept=".csv,.xls,.xlsx">
                                    <label class="group-file-label" for="contact_csv_basic">
                                        <div class="group-file-drop-zone">
                                            <i class="fas fa-cloud-upload-alt group-upload-icon"></i>
                                            <span class="group-upload-text">Choose CSV or Excel file</span>
                                            <span class="group-upload-subtext">Basic upload (no column mapping)</span>
                                        </div>
                                    </label>
                                </div>
                                <div class="group-help-section">
                                    <i class="fas fa-file-csv group-help-icon"></i>
                                    <p class="group-help-text">Upload a file with contact information. Your file should have standard headers like "number", "first_name", "last_name", etc.</p>
                                </div>
                                <a target="_blank" href="{{route('customer.download.sample',['type'=>'group'])}}" class="group-sample-link">
                                    <i class="fas fa-download"></i>
                                    Download Sample CSV
                                </a>
                            </noscript>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="group-form-footer">
                        <button type="submit" class="group-btn group-btn-primary">
                            <i class="fas fa-save"></i>
                            Create Group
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
    <script !src="">
        "use strict";

        $('#groupForm').validate({
            rules: {
                name: {
                    required: true,
                },
                status: {
                    required: true,
                }
            },
            messages: {
                name: "Name is required"
            },
            errorElement: 'span',
            errorPlacement: function (error, element) {
                error.addClass('invalid-feedback');
                element.closest('.group-form-group').append(error);
            },
            highlight: function (element, errorClass, validClass) {
                $(element).addClass('is-invalid');
            },
            unhighlight: function (element, errorClass, validClass) {
                $(element).removeClass('is-invalid');
            },
            submitHandler: function(form) {
                // Submit the form directly - no upload validation required
                form.submit();
            }
        });

        $(function () {
            //Initialize Select2 Elements
            $('.select2').select2({
                ajax: {
                    delay: 500,
                    url: '{{route('customer.contact.get.search')}}',
                    data: function (params) {
                        // Query parameters will be ?search=[term]&page=[page]
                        return {
                            search: params.term,
                            page: params.page || 1
                        };
                    },
                    cache: true
                }
            });

            // Enhanced status dropdown interaction
            $('#status').on('change', function() {
                const selectedValue = $(this).val();
                const statusIcon = selectedValue === 'active' ? '🟢' : '🔴';
                const statusText = selectedValue === 'active' ? 'Active' : 'Inactive';

                // Update display with animation
                $(this).css('transform', 'scale(0.98)');
                setTimeout(() => {
                    $(this).css('transform', 'scale(1)');
                }, 150);

                // Show visual feedback
                const helpText = $(this).closest('.group-form-group').find('.group-help-text');
                helpText.fadeOut(200, function() {
                    if (selectedValue === 'active') {
                        helpText.text('✅ Active groups can be used in campaigns and messaging').fadeIn(200);
                    } else {
                        helpText.text('⚠️ Inactive groups are hidden from campaign selection').fadeIn(200);
                    }
                });
            });

            // File upload preview with enhanced feedback - DISABLED: React component handles file processing
            // $('#contact_csv').on('change', function(e) {
            //     const file = e.target.files[0];
            //     const dropZone = $(this).siblings('.group-file-label').find('.group-file-drop-zone');
            //
            //     if (file) {
            //         dropZone.find('.group-upload-text').text(file.name);
            //         dropZone.find('.group-upload-subtext').text(`File selected (${(file.size / 1024).toFixed(1)} KB)`);
            //         dropZone.css({
            //             'border-color': 'var(--group-primary)',
            //             'background': 'linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%)'
            //         });
            //         dropZone.find('.group-upload-icon').css('color', 'var(--group-primary)');
            //     } else {
            //         dropZone.find('.group-upload-text').text('Choose CSV or Excel file');
            //         dropZone.find('.group-upload-subtext').text('Column mapping for both CSV and Excel files');
            //         dropZone.css({
            //             'border-color': '#d1d5db',
            //             'background': 'linear-gradient(135deg, #fafafa 0%, #f8fafc 100%)'
            //         });
            //         dropZone.find('.group-upload-icon').css('color', '#6b7280');
            //     }
            // });

            console.log('Groups Create: jQuery handlers set up, React component will handle file mapping');

            // Drag and drop enhancement
            const dropZone = $('.group-file-drop-zone');

            dropZone.on('dragover', function(e) {
                e.preventDefault();
                $(this).addClass('drag-over').css({
                    'border-color': 'var(--group-primary)',
                    'background': 'linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%)',
                    'transform': 'scale(1.02)'
                });
            });

            dropZone.on('dragleave', function(e) {
                e.preventDefault();
                $(this).removeClass('drag-over').css({
                    'border-color': '#d1d5db',
                    'background': 'linear-gradient(135deg, #fafafa 0%, #f8fafc 100%)',
                    'transform': 'scale(1)'
                });
            });

            dropZone.on('drop', function(e) {
                e.preventDefault();
                $(this).removeClass('drag-over');
                const files = e.originalEvent.dataTransfer.files;
                if (files.length > 0) {
                    $('#contact_csv')[0].files = files;
                    $('#contact_csv').trigger('change');
                }
            });

            // CSV AND EXCEL MAPPING FUNCTIONALITY IS NOW HANDLED BY REACT COMPONENT
            // The groups-create-enhanced.tsx component automatically handles file selection and mapping
        });
    </script>

    {{-- Verify dependencies before loading React component --}}
    <script>
        console.log('🔍 Groups Create: Checking dependencies...');
        console.log('✅ jQuery available:', typeof $ !== 'undefined');
        console.log('✅ XLSX available:', typeof XLSX !== 'undefined');
        console.log('✅ File input exists:', !!document.getElementById('contact_csv'));
        console.log('🔄 Groups Create: Ready to load React component...');
    </script>

    {{-- Modern CSV mapping dialog - shadcn/ui styled (standalone JavaScript) --}}
    <script src="{{ asset('js/csv-mapping-shadcn-style.js') }}"></script>
@endsection