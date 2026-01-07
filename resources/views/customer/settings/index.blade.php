@extends('layouts.customer')

@section('title', 'Settings')

@section('extra-css')
    <style>
        /* ============================================
           MODERN SETTINGS PAGE - SHADCN/UI INSPIRED
           ============================================ */

        :root {
            --settings-primary: #6366f1;
            --settings-primary-light: #e0e7ff;
            --settings-success: #10b981;
            --settings-success-light: #d1fae5;
            --settings-warning: #f59e0b;
            --settings-warning-light: #fef3c7;
            --settings-danger: #ef4444;
            --settings-danger-light: #fee2e2;
            --settings-muted: #6b7280;
            --settings-border: #e5e7eb;
            --settings-background: #f8fafc;
            --settings-card-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            --settings-card-shadow-hover: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        body {
            background: var(--settings-background) !important;
        }

        .settings-container {
            background: var(--settings-background);
            min-height: 100vh;
            padding: 2rem 0;
        }

        /* Modern Header */
        .settings-header {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--settings-card-shadow);
            border: 1px solid var(--settings-border);
        }

        .settings-header-content {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .settings-icon {
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, var(--settings-primary) 0%, #4f46e5 100%);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.75rem;
            box-shadow: 0 8px 25px rgba(99, 102, 241, 0.3);
        }

        .settings-title-section h1 {
            font-size: 2.25rem;
            font-weight: 700;
            color: #111827;
            margin: 0;
            line-height: 1.2;
        }

        .settings-subtitle {
            font-size: 1.125rem;
            color: var(--settings-muted);
            margin: 0.5rem 0 0 0;
            line-height: 1.5;
        }

        /* Modern Tabs */
        .settings-tabs-container {
            background: white;
            border-radius: 16px;
            box-shadow: var(--settings-card-shadow);
            border: 1px solid var(--settings-border);
            overflow: hidden;
        }

        .settings-tabs-nav {
            background: #f8fafc;
            border-bottom: 1px solid var(--settings-border);
            padding: 1rem 2rem 0 2rem;
            display: flex;
            overflow-x: auto;
            overflow-y: hidden;
            gap: 0.5rem;
            scrollbar-width: none; /* Firefox */
            -ms-overflow-style: none; /* IE and Edge */
        }

        .settings-tabs-nav::-webkit-scrollbar {
            display: none; /* Chrome, Safari, Opera */
        }

        .settings-tab-btn {
            padding: 0.875rem 1.5rem;
            border: none;
            background: transparent;
            color: var(--settings-muted);
            font-weight: 500;
            font-size: 0.875rem;
            border-radius: 8px 8px 0 0;
            cursor: pointer;
            transition: all 0.2s ease;
            white-space: nowrap;
            position: relative;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .settings-tab-btn:hover {
            background: white;
            color: var(--settings-primary);
            text-decoration: none;
        }

        .settings-tab-btn.active {
            background: white;
            color: var(--settings-primary);
            border-bottom: 2px solid var(--settings-primary);
            margin-bottom: -1px;
        }

        .settings-tab-icon {
            font-size: 1rem;
        }

        /* Tab Content */
        .settings-tab-content {
            padding: 2rem;
            background: white;
        }

        .settings-tab-pane {
            display: none;
        }

        .settings-tab-pane.active {
            display: block;
        }

        /* Form Styling */
        .settings-form-section {
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: #f8fafc;
            border-radius: 12px;
            border: 1px solid var(--settings-border);
        }

        .settings-section-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: #111827;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .settings-form-group {
            margin-bottom: 1.5rem;
        }

        .settings-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
        }

        .settings-input,
        .settings-select,
        .settings-textarea {
            width: 100%;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
            background: white;
            transition: all 0.2s ease;
        }

        .settings-input:focus,
        .settings-select:focus,
        .settings-textarea:focus {
            outline: none;
            border-color: var(--settings-primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .settings-btn {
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

        .settings-btn-primary {
            background: linear-gradient(135deg, var(--settings-primary) 0%, #4f46e5 100%);
            color: white;
            box-shadow: 0 4px 14px 0 rgba(99, 102, 241, 0.4);
        }

        .settings-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px 0 rgba(99, 102, 241, 0.6);
            color: white;
            text-decoration: none;
        }

        .settings-btn-secondary {
            background: #6b7280;
            color: white;
        }

        .settings-btn-secondary:hover {
            background: #4b5563;
            color: white;
            text-decoration: none;
        }

        .settings-btn-success {
            background: var(--settings-success);
            color: white;
        }

        .settings-btn-success:hover {
            background: #059669;
            color: white;
            text-decoration: none;
        }

        /* Switch/Toggle Styling */
        .settings-switch {
            position: relative;
            display: inline-block;
            width: 48px;
            height: 24px;
        }

        .settings-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .settings-switch-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: 0.4s;
            border-radius: 24px;
        }

        .settings-switch-slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: 0.4s;
            border-radius: 50%;
        }

        .settings-switch input:checked + .settings-switch-slider {
            background-color: var(--settings-primary);
        }

        .settings-switch input:checked + .settings-switch-slider:before {
            transform: translateX(24px);
        }

        /* Hide original card and tabs */
        .card {
            display: none;
        }

        /* Override legacy form styling */
        .settings-tab-pane .form-group {
            margin-bottom: 1.5rem;
        }

        .settings-tab-pane .form-group label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
        }

        .settings-tab-pane .form-control,
        .settings-tab-pane input[type="text"],
        .settings-tab-pane input[type="email"],
        .settings-tab-pane input[type="password"],
        .settings-tab-pane input[type="tel"],
        .settings-tab-pane input[type="number"],
        .settings-tab-pane select,
        .settings-tab-pane textarea {
            width: 100% !important;
            border: 2px solid #e5e7eb !important;
            border-radius: 8px !important;
            padding: 0.75rem 1rem !important;
            font-size: 0.875rem !important;
            background: white !important;
            transition: all 0.2s ease !important;
            box-shadow: none !important;
        }

        .settings-tab-pane .form-control:focus,
        .settings-tab-pane input[type="text"]:focus,
        .settings-tab-pane input[type="email"]:focus,
        .settings-tab-pane input[type="password"]:focus,
        .settings-tab-pane input[type="tel"]:focus,
        .settings-tab-pane input[type="number"]:focus,
        .settings-tab-pane select:focus,
        .settings-tab-pane textarea:focus {
            outline: none !important;
            border-color: var(--settings-primary) !important;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1) !important;
        }

        /* Override Bootstrap button styling */
        .settings-tab-pane .btn {
            display: inline-flex !important;
            align-items: center !important;
            gap: 0.5rem !important;
            padding: 0.75rem 1.5rem !important;
            border-radius: 8px !important;
            font-weight: 600 !important;
            font-size: 0.875rem !important;
            transition: all 0.2s ease !important;
            border: none !important;
            cursor: pointer !important;
            text-decoration: none !important;
            line-height: 1 !important;
        }

        .settings-tab-pane .btn-primary {
            background: linear-gradient(135deg, var(--settings-primary) 0%, #4f46e5 100%) !important;
            color: white !important;
            box-shadow: 0 4px 14px 0 rgba(99, 102, 241, 0.4) !important;
        }

        .settings-tab-pane .btn-primary:hover {
            transform: translateY(-2px) !important;
            box-shadow: 0 6px 20px 0 rgba(99, 102, 241, 0.6) !important;
            color: white !important;
            text-decoration: none !important;
        }

        .settings-tab-pane .btn-secondary {
            background: #6b7280 !important;
            color: white !important;
        }

        .settings-tab-pane .btn-secondary:hover {
            background: #4b5563 !important;
            color: white !important;
            text-decoration: none !important;
        }

        .settings-tab-pane .btn-success {
            background: var(--settings-success) !important;
            color: white !important;
        }

        .settings-tab-pane .btn-success:hover {
            background: #059669 !important;
            color: white !important;
            text-decoration: none !important;
        }

        /* File input styling */
        .settings-tab-pane .custom-file {
            position: relative;
            display: inline-block;
            width: 100%;
            height: auto;
            margin-bottom: 0;
        }

        .settings-tab-pane .custom-file-input {
            position: relative;
            z-index: 2;
            width: 100%;
            height: auto;
            margin: 0;
            opacity: 0;
        }

        .settings-tab-pane .custom-file-label {
            position: absolute;
            top: 0;
            right: 0;
            left: 0;
            z-index: 1;
            height: auto;
            padding: 0.75rem 1rem !important;
            font-weight: 400;
            line-height: 1.5;
            color: #6b7280;
            background-color: white;
            border: 2px solid #e5e7eb !important;
            border-radius: 8px !important;
            font-size: 0.875rem !important;
            transition: all 0.2s ease !important;
        }

        .settings-tab-pane .custom-file-label:after {
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            z-index: 3;
            display: block;
            height: auto;
            padding: 0.75rem 1rem;
            line-height: 1.5;
            color: #374151;
            content: "Browse";
            background-color: #f8fafc;
            border-left: 2px solid #e5e7eb;
            border-radius: 0 8px 8px 0;
            font-size: 0.875rem;
            font-weight: 500;
        }

        /* Switch styling */
        .settings-tab-pane .switch {
            position: relative;
            display: inline-block;
            width: 48px;
            height: 24px;
        }

        .settings-tab-pane .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .settings-tab-pane .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: 0.4s;
            border-radius: 24px;
        }

        .settings-tab-pane .slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: 0.4s;
            border-radius: 50%;
        }

        .settings-tab-pane input:checked + .slider {
            background-color: var(--settings-primary);
        }

        .settings-tab-pane input:checked + .slider:before {
            transform: translateX(24px);
        }

        /* Select2 override */
        .settings-tab-pane .select2-container--default .select2-selection--single {
            border: 2px solid #e5e7eb !important;
            border-radius: 8px !important;
            height: auto !important;
            padding: 0.75rem 1rem !important;
            font-size: 0.875rem !important;
        }

        .settings-tab-pane .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #374151 !important;
            line-height: 1.5 !important;
            padding: 0 !important;
        }

        .settings-tab-pane .select2-container--default.select2-container--focus .select2-selection--single {
            border-color: var(--settings-primary) !important;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1) !important;
        }

        /* Error state styling */
        .settings-tab-pane .is-invalid {
            border-color: var(--settings-danger) !important;
        }

        .settings-tab-pane .invalid-feedback {
            display: block;
            color: var(--settings-danger);
            font-size: 0.75rem;
            margin-top: 0.25rem;
        }

        /* Checkbox and radio styling */
        .settings-tab-pane input[type="checkbox"],
        .settings-tab-pane input[type="radio"] {
            width: 16px !important;
            height: 16px !important;
            margin-right: 0.5rem !important;
            border: 2px solid #e5e7eb !important;
            border-radius: 4px !important;
        }

        .settings-tab-pane input[type="radio"] {
            border-radius: 50% !important;
        }

        /* Help text styling */
        .settings-tab-pane .form-text,
        .settings-tab-pane .help-text,
        .settings-tab-pane small {
            color: var(--settings-muted) !important;
            font-size: 0.75rem !important;
            margin-top: 0.25rem !important;
            display: block !important;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .settings-container {
                padding: 1rem 0;
            }

            .settings-header {
                padding: 1.5rem;
            }

            .settings-header-content {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .settings-tabs-nav {
                padding: 1rem;
            }

            .settings-tab-content {
                padding: 1.5rem;
            }

            .settings-form-section {
                padding: 1rem;
            }
        }
    </style>
@endsection

@section('content')
    <div class="settings-container">
        <div class="container-fluid">
            <!-- Modern Header -->
            <div class="settings-header">
                <div class="settings-header-content">
                    <div class="settings-icon">
                        <i class="fas fa-cog"></i>
                    </div>
                    <div class="settings-title-section">
                        <h1>Account Settings</h1>
                        <p class="settings-subtitle">Manage your account preferences, security, and integrations</p>
                    </div>
                </div>
            </div>

            <!-- Modern Tabs Container -->
            <div class="settings-tabs-container">
                <!-- Tab Navigation -->
                <div class="settings-tabs-nav">
                    <a href="#profile_tab" class="settings-tab-btn active" data-tab="profile_tab">
                        <i class="fas fa-user settings-tab-icon"></i>
                        Profile
                    </a>
                    <a href="#password_tab" class="settings-tab-btn" data-tab="password_tab">
                        <i class="fas fa-lock settings-tab-icon"></i>
                        Password
                    </a>
                    @if(auth('customer')->user()->otp_status=='active')
                        <a href="#otp_tab" class="settings-tab-btn" data-tab="otp_tab">
                            <i class="fas fa-shield-alt settings-tab-icon"></i>
                            OTP
                        </a>
                    @endif
                    @if(auth('customer')->user()->type =='reseller' || auth('customer')->user()->type =='master_reseller')
                        @if(Module::has('PaymentGateway') && Module::find('PaymentGateway')->isEnabled())
                            <a href="#payment_gateway_tab" class="settings-tab-btn" data-tab="payment_gateway_tab">
                                <i class="fas fa-credit-card settings-tab-icon"></i>
                                Payment Gateway
                            </a>
                        @endif
                        <a href="#smtp_tab" class="settings-tab-btn" data-tab="smtp_tab">
                            <i class="fas fa-envelope settings-tab-icon"></i>
                            SMTP
                        </a>
                        <a href="#email_template" class="settings-tab-btn" data-tab="email_template">
                            <i class="fas fa-file-alt settings-tab-icon"></i>
                            Email Templates
                        </a>
                    @endif
                    <a href="#notification_tab" class="settings-tab-btn" data-tab="notification_tab">
                        <i class="fas fa-bell settings-tab-icon"></i>
                        General
                    </a>
                    <a href="#inbound_tab" class="settings-tab-btn" data-tab="inbound_tab">
                        <i class="fas fa-phone settings-tab-icon"></i>
                        Inbound Settings
                    </a>
                </div>

                <!-- Tab Content -->
                <div class="settings-tab-content">
                    <!-- Profile Tab -->
                    <div class="settings-tab-pane active" id="profile_tab">
                        <div class="settings-form-section">
                            <h3 class="settings-section-title">
                                <i class="fas fa-user-circle"></i>
                                Personal Information
                            </h3>
                            <form method="post" role="form" id="profile_form"
                                  action="{{route('customer.settings.profile_update')}}" enctype="multipart/form-data">
                                @csrf
                                @include('customer.settings.profile_form')

                                <div class="settings-form-group" style="margin-top: 2rem;">
                                    <button type="submit" class="settings-btn settings-btn-primary">
                                        <i class="fas fa-save"></i>
                                        Update Profile
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Password Tab -->
                    <div class="settings-tab-pane" id="password_tab">
                        <div class="settings-form-section">
                            <h3 class="settings-section-title">
                                <i class="fas fa-shield-alt"></i>
                                Security Settings
                            </h3>
                            <form method="post" role="form" id="password_form"
                                  action="{{route('customer.settings.password_update')}}">
                                @csrf
                                @include('customer.settings.password_form')

                                <div class="settings-form-group" style="margin-top: 2rem;">
                                    <button type="submit" class="settings-btn settings-btn-primary">
                                        <i class="fas fa-key"></i>
                                        Update Password
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>


                    <!-- SMTP Tab -->
                    <div class="settings-tab-pane" id="smtp_tab">
                        <div class="settings-form-section">
                            <h3 class="settings-section-title">
                                <i class="fas fa-mail-bulk"></i>
                                SMTP Configuration
                            </h3>
                            <form method="post" role="form"
                                  action="{{route('customer.smtp.settings')}}">
                                @csrf
                                @include('customer.settings.smtp_form')

                                <div class="settings-form-group" style="margin-top: 2rem;">
                                    <button type="submit" class="settings-btn settings-btn-primary">
                                        <i class="fas fa-check"></i>
                                        Save SMTP Settings
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Email Template Tab -->
                    <div class="settings-tab-pane" id="email_template">
                        <div class="settings-form-section">
                            <h3 class="settings-section-title">
                                <i class="fas fa-envelope-open-text"></i>
                                Email Templates
                            </h3>
                            @include('customer.settings.email_template')
                        </div>
                    </div>

                    <!-- OTP Tab -->
                    @if(auth('customer')->user()->otp_status=='active')
                    <div class="settings-tab-pane" id="otp_tab">
                        <div class="settings-form-section">
                            <h3 class="settings-section-title">
                                <i class="fas fa-mobile-alt"></i>
                                OTP Configuration
                            </h3>
                            <form method="post" role="form" action="{{route('customer.opt.settings')}}">
                                @csrf

                                <div class="row">
                                    <div class="col-md-12 text-right" style="margin-bottom: 1.5rem;">
                                        <button class="settings-btn settings-btn-secondary" type="button" id="checkOtpSend">
                                            <i class="fas fa-vial"></i>
                                            Test OTP
                                        </button>
                                    </div>

                                    <div class="settings-form-group col-md-6">
                                        <label class="settings-label">From Type</label>
                                        <select name="from_type" class="settings-select" id="otpFromType">
                                            <option {{isset($otp_setting->from_type) && $otp_setting->from_type=='number'?'selected':''}} value="number">Number</option>
                                            <option {{isset($otp_setting->from_type) && $otp_setting->from_type=='sender_id'?'selected':''}} value="sender_id">Sender-ID</option>
                                        </select>
                                    </div>

                                    @php $fromNumbers = auth('customer')->user()->numbers()->where('expire_date','>', now())->get() @endphp
                                    <div class="settings-form-group col-md-6 number_section otp_section" style="display: {{isset($otp_setting->from_type) && $otp_setting->from_type=='number'?'block':'block'}}">
                                        <label class="settings-label">From Number</label>
                                        <select name="phone_number" class="settings-select">
                                            @foreach($fromNumbers as $key=>$number)
                                                <option value="{{$number->number_id}}" {{isset($otp_setting->phone_number) && $otp_setting->phone_number==$number->number_id?'selected':''}}>{{$number->number}}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    @php $senderIds = auth('customer')->user()->sender_ids()->where('expire_date','>', now())->where('is_paid', 'yes')->get() @endphp
                                    <div class="settings-form-group col-md-6 sender_id_section otp_section" style="display:{{isset($otp_setting->from_type) && $otp_setting->from_type=='sender_id'?'block':'none'}}">
                                        <label class="settings-label">Sender-ID</label>
                                        <select name="sender_id" class="settings-select">
                                            @foreach($senderIds as $key=>$sender_id)
                                                <option {{isset($otp_setting->sender_id) && $otp_setting->sender_id==$sender_id->id?'selected':''}} value="{{$sender_id->id}}">{{$sender_id->sender_id}}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="settings-form-group col-md-12">
                                        <label class="settings-label">Status</label>
                                        <select name="status" class="settings-select">
                                            <option {{isset($otp_setting->status) && $otp_setting->status=='inactive'?'selected':''}} value="inactive">Inactive</option>
                                            <option {{isset($otp_setting->status) && $otp_setting->status=='active'?'selected':''}} value="active">Active</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="settings-form-group" style="margin-top: 2rem;">
                                    <button type="submit" class="settings-btn settings-btn-primary">
                                        <i class="fas fa-save"></i>
                                        Save OTP Settings
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    @endif

                    <!-- Payment Gateway Tab -->
                    @if(Module::has('PaymentGateway') && Module::find('PaymentGateway')->isEnabled())
                    <div class="settings-tab-pane" id="payment_gateway_tab">
                        <div class="settings-form-section">
                            <h3 class="settings-section-title">
                                <i class="fas fa-credit-card"></i>
                                Payment Gateway Configuration
                            </h3>
                            @if(isset($gateways->value) && json_decode($gateways->value))
                                <form method="post" role="form" id="resellerGatewaysForm"
                                      action="{{route('paymentgateway::reseller.payment.settings.store')}}"
                                      enctype="multipart/form-data">
                                    @csrf

                                    @include('paymentgateway::settings.reseller_payment_gateway')

                                    <div class="settings-form-group" style="margin-top: 2rem;">
                                        <button id="resellerGatewaysBtn" type="button" class="settings-btn settings-btn-primary">
                                            <i class="fas fa-save"></i>
                                            Save Gateway Settings
                                        </button>
                                    </div>
                                </form>
                            @else
                                <div class="settings-form-group">
                                    <div style="padding: 2rem; text-align: center; color: var(--settings-muted); background: #f8fafc; border-radius: 8px; border: 1px dashed var(--settings-border);">
                                        <i class="fas fa-credit-card fa-2x" style="margin-bottom: 1rem; color: var(--settings-muted);"></i>
                                        <p>No payment gateways configured yet.</p>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                    @endif

                    <!-- Notification Tab -->
                    <div class="settings-tab-pane" id="notification_tab">
                        <div class="settings-form-section">
                            <h3 class="settings-section-title">
                                <i class="fas fa-bell"></i>
                                General Settings
                            </h3>
                            @include('customer.settings.notification_form')
                        </div>
                    </div>

                    <!-- Inbound Settings Tab -->
                    <div class="settings-tab-pane" id="inbound_tab">
                        <div class="settings-form-section">
                            <h3 class="settings-section-title">
                                <i class="fas fa-phone-alt"></i>
                                Inbound Message Configuration
                            </h3>
                            <form action="{{route('customer.inbound.settings')}}" method="POST">
                                @csrf

                                <div class="settings-form-group">
                                    <label class="settings-label">Sender Type</label>
                                    <select name="sender_type" class="settings-select selectSender">
                                        <option value="number">Number</option>
                                        <option value="sender_id">Sender ID</option>
                                    </select>
                                </div>

                                <div class="settings-form-group inbound_section section_number">
                                    <label class="settings-label">From Numbers</label>
                                    <select name="number" class="settings-select select3">
                                        @foreach($numbers as $number)
                                            <option {{isset($sender_setting->number) && $sender_setting->number==$number?'selected':''}} value="{{$number->id}}">{{$number->number}}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="settings-form-group inbound_section section_sender_id" style="display: none">
                                    <label class="settings-label">From Sender IDs</label>
                                    <select name="sender_id" class="settings-select select3">
                                        @foreach($sender_ids as $senderid)
                                            <option {{isset($sender_setting->sender_id) && $sender_setting->sender_id==$senderid->id?'selected':''}} value="{{$senderid->id}}">{{$senderid->sender_id}}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="settings-form-group" style="margin-top: 2rem;">
                                    <button type="submit" class="settings-btn settings-btn-success">
                                        <i class="fas fa-check"></i>
                                        Save Inbound Settings
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- OTP Test Modal - Redesigned -->
    <div class="modal fade" id="sendOtpModal" tabindex="-1" role="dialog" aria-labelledby="otpModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content nexus-modal-content" onclick="event.stopPropagation();" style="border-radius: 16px; border: 1px solid #e5e7eb; overflow: hidden; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);">
                <!-- Modal Header -->
                <div class="modal-header" style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: white; border-bottom: none; padding: 2rem; border-radius: 16px 16px 0 0;">
                    <div style="display: flex; align-items: center; gap: 1rem; width: 100%;">
                        <div style="width: 48px; height: 48px; background: rgba(255, 255, 255, 0.2); border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <div style="flex: 1;">
                            <h4 class="modal-title" id="otpModalTitle" style="margin: 0; font-size: 1.5rem; font-weight: 700; color: white;">OTP Testing</h4>
                            <p style="margin: 0.5rem 0 0 0; font-size: 0.875rem; color: rgba(255, 255, 255, 0.8); line-height: 1.4;">Send a test OTP to verify your configuration</p>
                        </div>
                    </div>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="position: absolute; top: 1rem; right: 1rem; background: rgba(255, 255, 255, 0.2); border: none; border-radius: 8px; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.25rem; cursor: pointer; transition: all 0.2s ease;" onmouseover="this.style.background='rgba(255, 255, 255, 0.3)'" onmouseout="this.style.background='rgba(255, 255, 255, 0.2)'">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="modal-body" style="padding: 2rem; background: white;">
                    <div class="settings-form-group" style="margin-bottom: 0;">
                        <label class="settings-label">
                            <i class="fas fa-phone me-2"></i>To Number
                        </label>
                        <input type="text" class="settings-input" name="to_number" placeholder="Enter Number With Country Code" style="border: 2px solid #e5e7eb; border-radius: 8px; padding: 0.75rem 1rem; font-size: 0.875rem; background: white; transition: all 0.2s ease; width: 100%;" onfocus="this.style.borderColor='#6366f1'; this.style.boxShadow='0 0 0 3px rgba(99, 102, 241, 0.1)'" onblur="this.style.borderColor='#e5e7eb'; this.style.boxShadow='none'">
                        <small style="color: #6b7280; font-size: 0.75rem; margin-top: 0.5rem; display: block;">Include country code (e.g., +1234567890)</small>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="modal-footer" style="padding: 1.5rem 2rem; background: #f8fafc; border-top: 1px solid #e5e7eb; border-radius: 0 0 16px 16px; display: flex; gap: 1rem; justify-content: flex-end;">
                    <button type="button" class="settings-btn settings-btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Cancel
                    </button>
                    <button type="button" class="settings-btn settings-btn-primary send_otp_request">
                        <i class="fas fa-paper-plane me-2"></i>Send Test OTP
                    </button>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('extra-scripts')
    <script src="{{asset('plugins/jquery-validation/jquery.validate.min.js')}}"></script>
    <script src="{{asset('plugins/bs-custom-file-input/bs-custom-file-input.js')}}"></script>

    <script>
        "use strict";

        // Modern Tab Management
        class SettingsTabManager {
            constructor() {
                this.currentTab = 'profile_tab';
                this.init();
            }

            init() {
                this.setupTabSwitching();
                this.checkUrlHash();
            }

            setupTabSwitching() {
                $(document).on('click', '.settings-tab-btn', (e) => {
                    e.preventDefault();
                    const tabId = $(e.currentTarget).data('tab');
                    this.switchTab(tabId);
                });
            }

            switchTab(tabId) {
                // Update active tab button
                $('.settings-tab-btn').removeClass('active');
                $(`.settings-tab-btn[data-tab="${tabId}"]`).addClass('active');

                // Update active tab content
                $('.settings-tab-pane').removeClass('active');
                $(`#${tabId}`).addClass('active');

                // Update URL hash
                window.location.hash = tabId;
                this.currentTab = tabId;
            }

            checkUrlHash() {
                const hash = window.location.hash.substring(1);
                if (hash && $(`.settings-tab-btn[data-tab="${hash}"]`).length) {
                    this.switchTab(hash);
                }
            }
        }

        // Initialize tab manager
        const tabManager = new SettingsTabManager();
        let $validate;
        $validate = $('#profile_form').validate({
            rules: {
                email: {
                    required: true,
                    email: true,
                },
                first_name: {
                    required: true
                },
                last_name: {
                    required: true
                },
            },
            messages: {
                email: {
                    required: "Please enter a email address",
                    email: "Please enter a vaild email address"
                },
                password: {
                    required: "Please provide a password",
                    minlength: "Your password must be at least 5 characters long"
                },
                first_name: {required: "Please provide first name"},
                last_name: {required: "Please provide last name"}
            },
            errorElement: 'span',
            errorPlacement: function (error, element) {
                error.addClass('invalid-feedback');
                element.closest('.form-group').append(error);
            },
            highlight: function (element, errorClass, validClass) {
                $(element).addClass('is-invalid');
            },
            unhighlight: function (element, errorClass, validClass) {
                $(element).removeClass('is-invalid');
            }
        });
        $('#notification_switch').on('change',function(e){
            const isChecked=$(this).is(':checked');
            $.ajax({
                method:'post',
                url:'{{route('customer.settings.notification_update')}}',
                data:{_token:'{{csrf_token()}}',isChecked},
                success:function(res){
                    notify('success',res.message);
                }
            })
        });

        $(document).ready(function () {
            bsCustomFileInput.init();
        });
        $('#templateForm').validate({
            rules: {
                title: {
                    required: true,
                },
                body: {
                    required: true
                },
                status: {
                    required: true
                },
            },
            messages: {
                title: {
                    required: "Please enter template title",
                },
                body: {
                    required: "Please enter template body",
                },
                status: {required: "Please select template status"},
            },
            errorElement: 'span',
            errorPlacement: function (error, element) {
                error.addClass('invalid-feedback');
                element.closest('.form-group').append(error);
            },
            highlight: function (element, errorClass, validClass) {
                $(element).addClass('is-invalid');
            },
            unhighlight: function (element, errorClass, validClass) {
                $(element).removeClass('is-invalid');
            }
        });


        $('.add_tool').on('click', function (e) {
            var curPos =
                document.getElementById("template_body").selectionStart;

            let x = $("#template_body").val();
            let text_to_insert = $(this).attr('data-name');
            $("#template_body").val(
                x.slice(0, curPos) + text_to_insert + x.slice(curPos));

        });



        $(document).on('keyup or click', '#template_body', function (e){
            const character = $(this).val().length;

            var messageValue = $(this).val();
            var div = parseInt(parseInt(messageValue.length - 1) / 160) + 1;
            if (div <= 1) {
                $("#count").text("Characters left: " + (160 - messageValue.length));
            } else $("#count").text("Characters left: " + (160 * div - messageValue.length) + "/" + div);
        });

        $('#webhookSubmit').on('click',function(e){
            const type = $('#webhook_type').val();
            const url = $('#webhook_url').val();

            $.ajax({
                method:'post',
                url:'{{route('customer.settings.webhook_update')}}',
                data:{_token:'{{csrf_token()}}',type:type, url:url},
                success:function(res){
                    notify('success',res.message);
                }
            })
        })

        $('#dataPostIngSubmit').on('click',function(e){
            const type = $('#data_posting_type').val();
            const url = $('#data_posting_url').val();

            $.ajax({
                method:'post',
                url:'{{route('customer.settings.data_posting')}}',
                data:{_token:'{{csrf_token()}}',type:type, url:url},
                success:function(res){
                    notify('success',res.message);
                }
            })
        })


        @if(Module::has('PaymentGateway'))
        $('#resellerGatewaysBtn').on('click', function (e) {
            e.preventDefault();
            const form = $('#resellerGatewaysForm');
            const formData=form.serialize();
            const url=form.attr('action');
            $.ajax({
                method: 'post',
                url: url,
                data: formData,
                success: function (res) {
                    if (res.status == 'success') {
                        notify('success', res.message);
                    }
                }
            })
        });
        @endif

        $(document).on('click', '#editDomain', function(e){
            $('#editDomainModal').modal('show');
        })
        $(document).on('change', '#otpFromType', function(e){
            const type=$(this).val();

            $('.otp_section').hide();
            $('.'+type+'_section').show();
        })


        let rnd = (Math.random() + 1).toString(36).substring(7);
        console.log('lol='+ rnd)
        @if(isset($authorizationToken->access_token))
        $('.send_otp_request').on('click',function(e){
            const to = $('input[name=to_number]').val();
            $('.send_otp_request').attr('disabled', 'disabled')
            $.ajax({
                method:'GET',
                url:'{{route('otp.message')}}',
                data:{
                    number:to,
                    api_key:'{{$authorizationToken->access_token}}',
                    code:rnd
                },
                success:function(res){
                    notify('success', res.message);
                    $('.send_otp_request').removeAttr('disabled')
                    $('#sendOtpModal').modal('hide');
                    $('input[name=to_number]').val('')
                }
            })
        });
        @endif

        $('#checkOtpSend').on('click',function(e){
            $('#sendOtpModal').modal('show');
        });


        $(document).on('click', '.confirmEdit', function(e){
            $('#editDomain').addClass('d-none');
            $('#saveDomain').removeClass('d-none');
            $('input[name=domain_name]').removeAttr('readonly');
            $('#editDomainModal').modal('hide');
        });

        $('#saveDomain').on('click',function(e){

           const domain_name= $('input[name=domain_name]').val();

            $.ajax({
                method:'post',
                url:'{{route('customer.domain.store')}}',
                data:{_token:'{{csrf_token()}}',domain:domain_name},
                success:function(res){
                    if(res.status=='success') {
                        notify('success', res.message);
                    }else{
                        $('.error_ip').html(res.message);
                        notify('danger',res.message);
                    }
                }
            })
        })

    </script>

    <script>
        $(document).on('change', '.selectSender', function(e){
            const type=$(this).val();
            $('.inbound_section').hide();
            $('.section_'+type).show();
        });

        $('.select3').select2({
            multiple:false
        });

    </script>
@endsection

