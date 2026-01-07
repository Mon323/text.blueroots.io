@extends('layouts.customer')

@section('title', 'Create Contact')

@section('extra-css')
    <link rel="stylesheet" href="{{asset('plugins/select2/css/select2.min.css')}}">
    <style>
        /* ============================================
           MODERN CONTACT CREATE PAGE - SHADCN/UI INSPIRED
           ============================================ */

        :root {
            --contact-primary: #0ea5e9;
            --contact-primary-light: #e0f2fe;
            --contact-success: #10b981;
            --contact-success-light: #d1fae5;
            --contact-warning: #f59e0b;
            --contact-warning-light: #fef3c7;
            --contact-danger: #ef4444;
            --contact-danger-light: #fee2e2;
            --contact-muted: #6b7280;
            --contact-border: #e5e7eb;
            --contact-background: #f8fafc;
            --contact-card-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            --contact-card-shadow-hover: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        body {
            background: var(--contact-background) !important;
        }

        .contact-create-container {
            background: var(--contact-background);
            min-height: 100vh;
            padding: 2rem 0;
        }

        /* Modern Header */
        .contact-create-header {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--contact-card-shadow);
            border: 1px solid var(--contact-border);
        }

        .contact-header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1.5rem;
        }

        .contact-title-section {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .contact-icon {
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, var(--contact-primary) 0%, #0284c7 100%);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.75rem;
            box-shadow: 0 8px 25px rgba(14, 165, 233, 0.3);
        }

        .contact-main-title {
            font-size: 2.25rem;
            font-weight: 700;
            color: #111827;
            margin: 0;
            line-height: 1.2;
        }

        .contact-subtitle {
            font-size: 1.125rem;
            color: var(--contact-muted);
            margin: 0.5rem 0 0 0;
            line-height: 1.5;
        }

        .contact-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .contact-btn {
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
        }

        .contact-btn-primary {
            background: linear-gradient(135deg, var(--contact-primary) 0%, #0284c7 100%);
            color: white;
            box-shadow: 0 4px 14px 0 rgba(14, 165, 233, 0.4);
        }

        .contact-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px 0 rgba(14, 165, 233, 0.6);
            color: white;
            text-decoration: none;
        }

        .contact-btn-secondary {
            background: #f3f4f6;
            color: #374151;
            border: 1px solid #d1d5db;
        }

        .contact-btn-secondary:hover {
            background: #e5e7eb;
            color: #374151;
            text-decoration: none;
        }

        /* Form Container */
        .contact-form-container {
            background: white;
            border-radius: 16px;
            box-shadow: var(--contact-card-shadow);
            border: 1px solid var(--contact-border);
            overflow: hidden;
        }

        .contact-form-section {
            padding: 2rem;
            border-bottom: 1px solid var(--contact-border);
        }

        .contact-form-section:last-child {
            border-bottom: none;
        }

        .contact-section-header {
            margin-bottom: 1.5rem;
        }

        .contact-section-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: #1f2937;
            margin: 0 0 0.5rem 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .contact-section-icon {
            color: var(--contact-primary);
            font-size: 1rem;
        }

        .contact-section-description {
            font-size: 0.875rem;
            color: var(--contact-muted);
            margin: 0;
            line-height: 1.5;
        }

        .contact-form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }

        .contact-form-full {
            grid-column: 1 / -1;
        }

        .contact-form-group {
            display: flex;
            flex-direction: column;
        }

        .contact-label {
            font-size: 0.875rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .contact-required {
            color: #ef4444;
            font-weight: 500;
        }

        .contact-optional {
            color: #6b7280;
            font-weight: 400;
            font-size: 0.75rem;
            background: #f3f4f6;
            padding: 0.125rem 0.5rem;
            border-radius: 6px;
        }

        .contact-input,
        .contact-select,
        .contact-textarea {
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

        .contact-input:focus,
        .contact-select:focus,
        .contact-textarea:focus {
            outline: none !important;
            border-color: var(--contact-primary) !important;
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1) !important;
        }

        .contact-textarea {
            min-height: 100px !important;
            resize: vertical !important;
        }

        /* Phone Number Input Group */
        .contact-phone-group {
            display: flex;
            gap: 0;
            width: 100%;
        }

        .contact-country-select {
            flex: 0 0 120px;
            border-radius: 8px 0 0 8px !important;
            border-right: none !important;
        }

        .contact-phone-input {
            flex: 1;
            border-radius: 0 8px 8px 0 !important;
            border-left: 1px solid #e5e7eb !important;
        }

        .contact-country-select:focus + .contact-phone-input,
        .contact-phone-input:focus {
            border-color: var(--contact-primary) !important;
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1) !important;
        }

        .contact-country-select:focus {
            border-right-color: var(--contact-primary) !important;
        }

        /* Custom Select2 Styling */
        .select2-container--default .select2-selection--single {
            border: 2px solid #e5e7eb !important;
            border-radius: 8px 0 0 8px !important;
            height: 48px !important;
            line-height: 44px !important;
            background: white !important;
        }

        .select2-container--default.select2-container--focus .select2-selection--single {
            border-color: var(--contact-primary) !important;
            box-shadow: none !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #374151 !important;
            font-size: 0.875rem !important;
            font-weight: 500 !important;
            padding-left: 1rem !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 44px !important;
            right: 1rem !important;
        }

        .select2-dropdown {
            border: 2px solid var(--contact-primary) !important;
            border-radius: 8px !important;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1) !important;
        }

        .select2-container--default .select2-results__option--highlighted[aria-selected] {
            background-color: var(--contact-primary-light) !important;
            color: var(--contact-primary) !important;
        }

        /* Help Text */
        .contact-help-section {
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .contact-help-icon {
            color: var(--contact-primary);
            font-size: 0.875rem;
            margin-top: 0.125rem;
            flex-shrink: 0;
        }

        .contact-help-text {
            font-size: 0.8125rem;
            color: var(--contact-muted);
            margin: 0;
            line-height: 1.5;
        }

        /* Form Footer */
        .contact-form-footer {
            background: #f9fafb;
            padding: 1.5rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            border-top: 1px solid var(--contact-border);
        }

        .contact-form-footer-info {
            font-size: 0.8125rem;
            color: var(--contact-muted);
        }

        .contact-form-actions {
            display: flex;
            gap: 1rem;
        }

        /* Validation Styling */
        .contact-input.is-invalid,
        .contact-select.is-invalid,
        .contact-textarea.is-invalid {
            border-color: var(--contact-danger) !important;
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1) !important;
        }

        .invalid-feedback {
            color: var(--contact-danger);
            font-size: 0.8125rem;
            margin-top: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .invalid-feedback::before {
            content: "⚠️";
            font-size: 0.75rem;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .contact-create-container {
                padding: 1rem 0;
            }

            .contact-create-header {
                padding: 1.5rem;
                margin-bottom: 1.5rem;
            }

            .contact-header-content {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .contact-actions {
                width: 100%;
                justify-content: flex-start;
            }

            .contact-btn {
                flex: 1;
                justify-content: center;
                min-width: 0;
            }

            .contact-form-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .contact-form-section {
                padding: 1.5rem;
            }

            .contact-form-footer {
                padding: 1rem 1.5rem;
                flex-direction: column-reverse;
                align-items: stretch;
            }

            .contact-form-actions {
                flex-direction: column;
            }

            .contact-btn {
                width: 100%;
                justify-content: center;
            }

            .contact-phone-group {
                flex-direction: column;
                gap: 1rem;
            }

            .contact-country-select {
                flex: none;
                border-radius: 8px !important;
                border-right: 2px solid #e5e7eb !important;
            }

            .contact-phone-input {
                border-radius: 8px !important;
                border-left: 2px solid #e5e7eb !important;
            }

            .select2-container--default .select2-selection--single {
                border-radius: 8px !important;
                border-right: 2px solid #e5e7eb !important;
            }
        }
    </style>
@endsection

@section('content')
    <div class="contact-create-container">
        <div class="container-fluid">
            <!-- Modern Header -->
            <div class="contact-create-header">
                <div class="contact-header-content">
                    <div class="contact-title-section">
                        <div class="contact-icon">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <div>
                            <h1 class="contact-main-title">Create New Contact</h1>
                            <p class="contact-subtitle">Add a new contact to your database with detailed information</p>
                        </div>
                    </div>
                    <div class="contact-actions">
                        <a href="{{route('customer.contacts.index')}}" class="contact-btn contact-btn-secondary">
                            <i class="fas fa-arrow-left"></i>
                            Back to Contacts
                        </a>
                    </div>
                </div>
            </div>

            <!-- Modern Form -->
            <div class="contact-form-container">
                <form method="post" role="form" id="contactForm" action="{{route('customer.contacts.store')}}">
                    @csrf

                    <!-- Contact Information Section -->
                    <div class="contact-form-section">
                        <div class="contact-section-header">
                            <h3 class="contact-section-title">
                                <i class="fas fa-user contact-section-icon"></i>
                                Contact Information
                            </h3>
                            <p class="contact-section-description">Enter the basic contact details</p>
                        </div>

                        <div class="contact-form-grid">
                            <div class="contact-form-group contact-form-full">
                                <label class="contact-label" for="number">
                                    Phone Number
                                    <span class="contact-required">*</span>
                                </label>
                                <div class="contact-phone-group">
                                    <select {{isset($contact)?'disabled':''}} class="contact-country-select" name="contact_dial_code" id="contact_dial_code">
                                        @foreach(getCountryCode() as $key=>$code)
                                            <option {{isset($contact) && $contact->contact_dial_code=="+".$code['code']?'selected':''}} value="+{{$code['code']}}">+{{$code['code']}}</option>
                                        @endforeach
                                    </select>
                                    <input {{isset($contact)?'readonly':''}} value="{{isset($contact)?$contact->number:old('number')}}" type="text" name="number" class="contact-input contact-phone-input" id="number" placeholder="Enter phone number" required>
                                </div>
                                <div class="contact-help-section">
                                    <i class="fas fa-phone contact-help-icon"></i>
                                    <p class="contact-help-text">Enter the contact's phone number with country code</p>
                                </div>
                            </div>

                            <div class="contact-form-group">
                                <label class="contact-label" for="first_name">
                                    First Name
                                    <span class="contact-optional">Optional</span>
                                </label>
                                <input value="{{isset($contact) && $contact->first_name?$contact->first_name:old('first_name')}}" type="text" name="first_name" class="contact-input" id="first_name" placeholder="Enter first name">
                            </div>

                            <div class="contact-form-group">
                                <label class="contact-label" for="last_name">
                                    Last Name
                                    <span class="contact-optional">Optional</span>
                                </label>
                                <input value="{{isset($contact) && $contact->last_name?$contact->last_name:old('last_name')}}" type="text" name="last_name" class="contact-input" id="last_name" placeholder="Enter last name">
                            </div>

                            <div class="contact-form-group contact-form-full">
                                <label class="contact-label" for="email">
                                    Email Address
                                    <span class="contact-optional">Optional</span>
                                </label>
                                <input value="{{isset($contact) && $contact->email? $contact->email:old('email')}}" type="email" name="email" class="contact-input" id="email" placeholder="Enter email address">
                                <div class="contact-help-section">
                                    <i class="fas fa-envelope contact-help-icon"></i>
                                    <p class="contact-help-text">Email address for sending updates and notifications</p>
                                </div>
                            </div>

                            <div class="contact-form-group contact-form-full">
                                <label class="contact-label" for="company">
                                    Company
                                    <span class="contact-optional">Optional</span>
                                </label>
                                <input value="{{isset($contact) && $contact->company?$contact->company:old('company')}}" type="text" name="company" class="contact-input" id="company" placeholder="Enter company name">
                                <div class="contact-help-section">
                                    <i class="fas fa-building contact-help-icon"></i>
                                    <p class="contact-help-text">Company or organization this contact belongs to</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Address Information Section -->
                    <div class="contact-form-section">
                        <div class="contact-section-header">
                            <h3 class="contact-section-title">
                                <i class="fas fa-map-marker-alt contact-section-icon"></i>
                                Address Information
                            </h3>
                            <p class="contact-section-description">Optional address details for the contact</p>
                        </div>

                        <div class="contact-form-grid">
                            <div class="contact-form-group contact-form-full">
                                <label class="contact-label" for="address">
                                    Street Address
                                    <span class="contact-optional">Optional</span>
                                </label>
                                <input value="{{isset($contact) && $contact->address?$contact->address:old('address')}}" type="text" name="address" class="contact-input" id="address" placeholder="Enter street address">
                            </div>

                            <div class="contact-form-group">
                                <label class="contact-label" for="city">
                                    City
                                    <span class="contact-optional">Optional</span>
                                </label>
                                <input value="{{isset($contact) && $contact->city?$contact->city:old('city')}}" type="text" name="city" class="contact-input" id="city" placeholder="Enter city">
                            </div>

                            <div class="contact-form-group">
                                <label class="contact-label" for="state">
                                    State
                                    <span class="contact-optional">Optional</span>
                                </label>
                                <input value="{{isset($contact) && $contact->state?$contact->state:old('state')}}" type="text" name="state" class="contact-input" id="state" placeholder="Enter state">
                            </div>

                            <div class="contact-form-group">
                                <label class="contact-label" for="zip_code">
                                    ZIP Code
                                    <span class="contact-optional">Optional</span>
                                </label>
                                <input value="{{isset($contact) && $contact->zip_code?$contact->zip_code:old('zip_code')}}" type="text" name="zip_code" class="contact-input" id="zip_code" placeholder="Enter ZIP code">
                            </div>
                        </div>
                    </div>

                    <!-- Additional Information Section -->
                    <div class="contact-form-section">
                        <div class="contact-section-header">
                            <h3 class="contact-section-title">
                                <i class="fas fa-sticky-note contact-section-icon"></i>
                                Additional Information
                            </h3>
                            <p class="contact-section-description">Extra notes and information about this contact</p>
                        </div>

                        <div class="contact-form-grid">
                            <div class="contact-form-group contact-form-full">
                                <label class="contact-label" for="note">
                                    Notes
                                    <span class="contact-optional">Optional</span>
                                </label>
                                <textarea name="note" class="contact-textarea" id="note" placeholder="Enter any additional notes about this contact">{{isset($contact) && $contact->note?$contact->note:old('note')}}</textarea>
                                <div class="contact-help-section">
                                    <i class="fas fa-info-circle contact-help-icon"></i>
                                    <p class="contact-help-text">Any additional information or notes about this contact</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="contact-form-footer">
                        <div class="contact-form-footer-info">
                            <i class="fas fa-shield-alt"></i>
                            All contact information is stored securely and privately
                        </div>
                        <div class="contact-form-actions">
                            <a href="{{route('customer.contacts.index')}}" class="contact-btn contact-btn-secondary">
                                <i class="fas fa-times"></i>
                                Cancel
                            </a>
                            <button type="submit" class="contact-btn contact-btn-primary">
                                <i class="fas fa-save"></i>
                                Create Contact
                            </button>
                        </div>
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

        // Enhanced phone number validation
        $.validator.addMethod("phone_number", function(value, element) {
            return new RegExp(/^[0-9\-\+\s\(\)]{8,15}$/).test(value);
        }, 'Please enter a valid phone number');

        // Enhanced email validation
        $.validator.addMethod("optional_email", function(value, element) {
            return !value || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
        }, 'Please enter a valid email address');

        // Form validation with enhanced styling
        $('#contactForm').validate({
            rules: {
                number: {
                    required: true,
                    phone_number: true
                },
                email: {
                    optional_email: true
                },
                first_name: {
                    minlength: 1,
                    maxlength: 50
                },
                last_name: {
                    minlength: 1,
                    maxlength: 50
                }
            },
            messages: {
                number: {
                    required: "Phone number is required",
                    phone_number: "Please enter a valid phone number"
                },
                email: {
                    optional_email: "Please enter a valid email address"
                }
            },
            errorElement: 'span',
            errorPlacement: function (error, element) {
                error.addClass('invalid-feedback');
                element.closest('.contact-form-group').append(error);
            },
            highlight: function (element, errorClass, validClass) {
                $(element).addClass('is-invalid');
                $(element).closest('.contact-form-group').addClass('has-error');
            },
            unhighlight: function (element, errorClass, validClass) {
                $(element).removeClass('is-invalid');
                $(element).closest('.contact-form-group').removeClass('has-error');
            },
            submitHandler: function(form) {
                // Add loading state to submit button
                const submitBtn = $(form).find('button[type="submit"]');
                const originalText = submitBtn.html();
                submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Creating Contact...');
                submitBtn.prop('disabled', true);

                // Submit the form
                form.submit();
            }
        });

        // Initialize Select2 with custom styling
        $('#contact_dial_code').select2({
            minimumResultsForSearch: 5,
            width: '100%',
            placeholder: 'Country',
            allowClear: false
        });

        // Enhanced form interactions
        $(document).ready(function() {
            // Auto-focus first input
            $('#number').focus();

            // Phone number formatting
            $('#number').on('input', function() {
                let value = $(this).val().replace(/\D/g, '');
                if (value.length >= 6) {
                    if (value.length <= 10) {
                        value = value.replace(/(\d{3})(\d{3})(\d{0,4})/, '($1) $2-$3');
                    }
                }
                $(this).val(value);
            });

            // Name capitalization
            $('#first_name, #last_name').on('blur', function() {
                const value = $(this).val();
                if (value) {
                    $(this).val(value.charAt(0).toUpperCase() + value.slice(1).toLowerCase());
                }
            });

            // Email lowercase
            $('#email').on('blur', function() {
                $(this).val($(this).val().toLowerCase());
            });

            // State uppercase
            $('#state').on('blur', function() {
                const value = $(this).val();
                if (value && value.length === 2) {
                    $(this).val(value.toUpperCase());
                }
            });

            // ZIP code formatting
            $('#zip_code').on('input', function() {
                let value = $(this).val().replace(/\D/g, '');
                if (value.length > 5) {
                    value = value.substring(0, 5) + '-' + value.substring(5, 9);
                }
                $(this).val(value);
            });

            // Form animation on submit
            $('#contactForm').on('submit', function() {
                $('.contact-form-container').addClass('submitting');
            });
        });

        // Add CSS for form animation
        $('<style>').text(`
            .contact-form-container.submitting {
                opacity: 0.7;
                pointer-events: none;
                transition: opacity 0.3s ease;
            }
            .has-error .contact-input {
                animation: shake 0.5s ease-in-out;
            }
            @keyframes shake {
                0%, 100% { transform: translateX(0); }
                25% { transform: translateX(-5px); }
                75% { transform: translateX(5px); }
            }
        `).appendTo('head');
    </script>
@endsection

