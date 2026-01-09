<!DOCTYPE html>
@php
$siteDirection=isset(json_decode(get_settings('local_setting'))->direction)?json_decode(get_settings('local_setting'))->direction:'ltr';

$current_lang=app()->getLocale();
 if($current_lang && $current_lang=='ar'){
    $siteDirection='rtl';
 }

@endphp
<html lang="en" dir="{{$siteDirection}}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title')</title>

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="{{asset('plugins/fontawesome-free/css/all.min.css')}}">
    <link rel="stylesheet" href="{{asset('plugins/toastr/toastr.min.css')}}">
    <!-- Theme style -->
    <link rel="stylesheet" href="{{asset('css/adminlte.min.css')}}">
    <link rel="stylesheet" href="{{asset('css/custom.css')}}">
    @if(get_settings('app_favicon'))
    <link rel="shortcut icon" href="{{asset('uploads/'.get_settings('app_favicon'))}}" type="image/x-icon">
    @endif
    <!-- Google Font: Source Sans Pro -->
    <link href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700" rel="stylesheet">
    <link href='https://fonts.googleapis.com/css?family=Roboto' rel='stylesheet'>
    <link href="{{asset('plugins/select2/css/select2.min.css')}}" rel="stylesheet" />

    <!-- Alpine.js for Modern Sidebar -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@500&family=Montserrat:wght@200&display=swap"
        rel="stylesheet">
    <style>
        /* Fix grey background space at bottom of all pages */
        html, body {
            background-color: #ffffff !important;
            min-height: 100vh !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .wrapper {
            background-color: #ffffff !important;
            min-height: 100vh !important;
        }

        .content-wrapper {
            background-color: #ffffff !important;
            min-height: calc(100vh - 64px) !important;
        }

        .main-footer {
            background-color: #ffffff !important;
            margin-top: 0 !important;
            padding: 1rem !important;
            border-top: 1px solid #e5e7eb !important;
        }

        /* Override AdminLTE default backgrounds */
        .skin-blue .wrapper,
        .skin-blue .content-wrapper,
        .skin-blue .main-footer {
            background-color: #ffffff !important;
        }

        .select2-container .select2-selection--single {
            height: 37px !important;
        }

        .select2-container--default {
            width: 100% !important;
        }

        .sms-credit {
            padding: 7px 20px;
            border-radius: 5px;
            font-weight: 800;
        }

        .balance-section {
            border-right: 3px solid;
            padding-top: 22px;
        }

        .display-none {
            display: none;
        }

        .basic-sidebar {
            position: absolute;
            z-index: 9999;
            right: 0;
            height: -webkit-fill-available;
            top: 0;
        }

        .close-basic-sidebar {
            font-size: 29px;
            font-weight: 900;
            background: var(--primary);
            padding: 0px 10px;
            color: #FFFFFF;
        }

        .responsive-toggle {
            display: none;
        }

        .height-300 {
            height: 300px;
        }

        .top-up-sm-btn {
            position: relative;
            left: 77px;
        }

        @media (max-width: 1100px) {
            .responsive-toggle {
                display: block;
            }

            .responsive-profile {
                display: block;
            }
        }

        .notice-card {
            background: #c1afaf2b;
        }

        .notice-modal-body {
            min-height: 300px;
            overflow-y: scroll;
        }

        .c-pointer {
            cursor: pointer;
        }

        .notice-row {
            padding: 5px 20px;
        }

        .counter {
            float: right;
            position: absolute;
            background: #dc4745;
            padding: 3px 8px 1px 7px;
            font-size: 11px;
            color: white;
            border-radius: 50%;
            right: 0px;
            z-index: 9999;
            margin-top: 7px;
            font-weight: 600;
        }



        /* CSS For Languege DropDown */
        .language_option_dropdown>button.btn {
            /* border: solid 1px #e5e5e5; */
            background-color: transparent;
            padding: 5px 5px;
            border-radius: 0px;
            width: 150px;
            text-transform: none;
        }
        .language_option_dropdown>button.btn .caret {
            transform: rotate(180deg);
        }
        .language_option_dropdown>.dropdown-menu {
            font-size: 12px;
            min-width: 150px;
            padding: 10px;
        }
        .language_option_dropdown>.dropdown-menu>li>a:hover {
            background-color: #0080d4;
            color: white;
        }
        .language_option_dropdown img {
            height: 15px;
            width: 25px;
            margin: 5px;
        }

        .language_option_dropdown>button.btn {
            /* border: solid 1px #CCC; */
            background-color: white;
            padding: 5px 5px;
            /* border-radius: 4px 4px 0px 0px; */
            width: 150px;
            text-transform: none;
        }
        .language_option_dropdown>.dropdown-menu {
            font-size: 12px;
            min-width: 150px;
        }
        .language_option_dropdown>.dropdown-menu>li>a:hover {
            background-color: #265681 !important;
            color: white;
        }
        .language_option_dropdown img {
            height: 15px;
            width: 25px;
            margin: 5px;
        }
       .change-lang:hover {
            background: #ededed;
        }
        .change-lang {
            cursor: pointer;
            border-radius: 4px;
            margin-top: 6px;
            border: 1px solid #f4f2f2;
        }
        @media(max-width:700px){
            .section-lang-dp{
                display: none;
            }
        }

    </style>

    @php $themeData=json_decode(get_settings('theme_customize'))?json_decode(get_settings('theme_customize')):'';
    @endphp

    <!-- ✨ PROFESSIONAL SIDEBAR: Klaviyo-Inspired Clean Design -->
    <style>
        /* ============================================
           PROFESSIONAL SIDEBAR - KLAVIYO STYLE
           ============================================ */

        /* Sidebar Container */
        .nexus-sidebar-redesign {
            background: linear-gradient(180deg, #0f1419 0%, #1a1f2e 100%);
            color: #ffffff;
            padding: 1.5rem 0;
            height: auto;
            min-height: 100vh;
            border-right: 1px solid #2d3748;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        /* Blueroots Brand Link Styling */
        .blueroots-logo-header {
            background: linear-gradient(180deg, #0f1419 0%, #1a1f2e 100%);
            padding: 2rem 1.5rem !important;
            text-align: center;
            border-bottom: 1px solid #2d3748 !important;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 80px;
        }

        .blueroots-logo-header:hover {
            transform: scale(1.02);
            text-decoration: none;
            background: linear-gradient(180deg, #1a1f2e 0%, #2d3748 100%);
        }

        .blueroots-logo-img {
            max-width: 140px;
            max-height: 50px;
            width: auto;
            height: auto;
            filter: brightness(1.1);
            transition: all 0.3s ease;
        }

        .blueroots-logo-img:hover {
            filter: brightness(1.2);
        }

        .blueroots-logo-text {
            font-size: 1.75rem;
            font-weight: 700;
            letter-spacing: -0.025em;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        .logo-blue {
            color: #3b82f6 !important;
        }

        .logo-roots {
            color: #ffffff !important;
        }

        /* Wallet Card */
        .sidebar-wallet-card {
            background: linear-gradient(135deg, #2d3748 0%, #4a5568 100%);
            border-radius: 12px;
            padding: 1.25rem;
            margin: 0 1.5rem 2rem 1.5rem;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
            border: 1px solid #4a5568;
        }

        .wallet-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }

        .wallet-label {
            font-size: 0.875rem;
            color: #ffffff;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .wallet-topup-btn {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 0.5rem 1rem;
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .wallet-topup-btn:hover {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
        }

        .wallet-balance {
            display: flex;
            align-items: baseline;
            gap: 0.5rem;
        }

        .balance-amount {
            font-size: 1.75rem;
            font-weight: 700;
            color: white;
        }

        .balance-available {
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.7);
        }

        /* Section Headers */
        .sidebar-section-header {
            padding: 1.5rem 1.5rem 0.75rem 1.5rem;
            margin-top: 1.5rem;
        }

        .sidebar-section-header:first-of-type {
            margin-top: 0;
        }

        .section-title {
            font-size: 0.6875rem;
            font-weight: 700;
            color: #e2e8f0;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Sidebar Items */
        .sidebar-item {
            margin: 0 1.5rem 0.5rem 1.5rem;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            padding: 0.875rem 1rem;
            border-radius: 10px;
            color: #ffffff;
            text-decoration: none;
            transition: all 0.15s ease;
            font-weight: 500;
            font-size: 0.875rem;
            border: 1px solid transparent;
            min-height: 48px;
            position: relative;
        }

        .sidebar-link:hover {
            background: rgba(59, 130, 246, 0.15);
            color: #ffffff;
            text-decoration: none;
            border-color: rgba(59, 130, 246, 0.3);
            transform: translateX(2px);
        }

        .sidebar-link.active {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.4);
            border-color: rgba(37, 99, 235, 0.5);
        }

        .sidebar-link.active .sidebar-icon {
            color: white !important;
        }

        .sidebar-icon {
            width: 20px;
            height: 20px;
            min-width: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
            text-align: center;
            line-height: 1;
        }

        .sidebar-text {
            font-size: 0.875rem;
            font-weight: 500;
            flex: 1;
            margin-left: 0.75rem;
            line-height: 1.4;
        }

        /* Colorful Icons - Klaviyo Style */
        .icon-dashboard { color: #10b981 !important; } /* Emerald */
        .icon-compose { color: #f59e0b !important; } /* Amber */
        .icon-campaign { color: #ef4444 !important; } /* Red */
        .icon-personalize { color: #8b5cf6 !important; } /* Purple */
        .icon-dlt { color: #ec4899 !important; } /* Pink */
        .icon-messages { color: #3b82f6 !important; } /* Blue */
        .icon-chat { color: #06b6d4 !important; } /* Cyan */
        .icon-responder { color: #84cc16 !important; } /* Lime */
        .icon-workflow { color: #f97316 !important; } /* Orange */
        .icon-keywords { color: #6366f1 !important; } /* Indigo */
        .icon-sender { color: #14b8a6 !important; } /* Teal */
        .icon-phonebook { color: #a855f7 !important; } /* Violet */
        .icon-reports { color: #0ea5e9 !important; } /* Sky */
        .icon-billing { color: #eab308 !important; } /* Yellow */
        .icon-ticket { color: #22c55e !important; } /* Green */
        .icon-api { color: #f43f5e !important; } /* Rose */
        .icon-settings { color: #64748b !important; } /* Slate */
        .icon-reseller { color: #7c3aed !important; } /* Violet */

        /* Dropdown Components */
        .sidebar-dropdown {
            margin: 0 1rem 0.5rem 1rem;
        }

        .sidebar-dropdown-trigger {
            cursor: pointer;
        }

        .sidebar-arrow {
            font-size: 0.75rem;
            transition: transform 0.2s ease;
            color: #ffffff;
            width: 16px;
            height: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-left: auto;
        }

        .rotate-180 {
            transform: rotate(180deg);
        }

        .sidebar-dropdown-content {
            background: rgba(26, 32, 46, 0.95);
            border-radius: 8px;
            margin-top: 0.5rem;
            margin-left: 0.5rem;
            margin-right: 2rem;
            border: 1px solid #4a5568;
            overflow: visible;
            backdrop-filter: blur(10px);
            min-width: 180px;
            max-width: calc(100% - 2.5rem);
            width: auto;
            box-sizing: border-box;
        }

        .sidebar-subitem {
            border-bottom: 1px solid rgba(55, 65, 81, 0.5);
        }

        .sidebar-subitem:last-child {
            border-bottom: none;
        }

        .sidebar-sublink {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem 0.75rem 1.25rem;
            color: #ffffff;
            text-decoration: none;
            transition: all 0.15s ease;
            font-size: 0.875rem;
            font-weight: 500;
            line-height: 1.4;
            min-height: 44px;
        }

        .sidebar-sublink:hover {
            background: rgba(59, 130, 246, 0.15);
            color: #ffffff;
            text-decoration: none;
            transform: translateX(2px);
        }

        .sidebar-sublink.active {
            background: rgba(59, 130, 246, 0.25);
            color: #ffffff;
            border-left: 3px solid #3b82f6;
        }

        .sidebar-subicon {
            width: 16px;
            height: 16px;
            min-width: 16px;
            font-size: 0.875rem;
            color: #cbd5e1;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            text-align: center;
            line-height: 1;
        }

        .sidebar-subtext {
            flex: 1;
            font-weight: 500;
            white-space: normal;
            overflow: visible;
            line-height: 1.4;
        }

        /* Beta Badge */
        .beta-badge {
            background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%);
            color: white;
            font-size: 0.625rem;
            font-weight: 700;
            padding: 0.25rem 0.5rem;
            border-radius: 6px;
            margin-left: 0.5rem;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            box-shadow: 0 2px 4px rgba(6, 182, 212, 0.3);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .nexus-sidebar-redesign {
                padding: 1rem 0;
            }

            .sidebar-wallet-card {
                margin: 0 1rem 1.5rem 1rem;
                padding: 1rem;
            }

            .sidebar-item,
            .sidebar-dropdown {
                margin: 0 1rem 0.5rem 1rem;
            }

            .sidebar-dropdown-content {
                margin-left: 0.25rem;
                margin-right: 1rem;
                min-width: 150px;
                max-width: calc(100% - 1.25rem);
            }

            .sidebar-section-header {
                padding: 1rem 1rem 0.5rem 1rem;
            }
        }

        /* Alpine.js Transitions */
        [x-cloak] { display: none !important; }

        /* Override AdminLTE sidebar styles */
        .main-sidebar .sidebar {
            background: transparent !important;
            overflow: visible !important;
            height: auto !important;
        }

        .main-sidebar {
            background: linear-gradient(180deg, #0f1419 0%, #1a1f2e 100%) !important;
            overflow-y: auto !important;
            height: 100vh !important;
        }

        /* Hide AdminLTE default scrollbars */
        .main-sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .main-sidebar::-webkit-scrollbar-track {
            background: rgba(26, 32, 46, 0.5);
        }

        .main-sidebar::-webkit-scrollbar-thumb {
            background: rgba(59, 130, 246, 0.6);
            border-radius: 3px;
        }

        .main-sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(59, 130, 246, 0.8);
        }

        /* Hide old navigation elements */
        .nav.nav-pills.nav-sidebar {
            display: none;
        }

        /* Remove custom scrollbar from inner container */

        /* Enhanced hover effects */
        .sidebar-link:hover .sidebar-icon {
            transform: scale(1.1);
        }

        .sidebar-link.active .sidebar-text {
            font-weight: 600;
        }

        /* Force consistent white text throughout sidebar */
        .nexus-sidebar-redesign,
        .nexus-sidebar-redesign * {
            color: #ffffff !important;
        }

        .nexus-sidebar-redesign .sidebar-link,
        .nexus-sidebar-redesign .sidebar-link *,
        .nexus-sidebar-redesign .sidebar-text,
        .nexus-sidebar-redesign .sidebar-sublink,
        .nexus-sidebar-redesign .sidebar-subtext {
            color: #ffffff !important;
        }

        .nexus-sidebar-redesign .sidebar-link:hover,
        .nexus-sidebar-redesign .sidebar-link:hover *,
        .nexus-sidebar-redesign .sidebar-sublink:hover,
        .nexus-sidebar-redesign .sidebar-sublink:hover * {
            color: #ffffff !important;
        }

        .nexus-sidebar-redesign .sidebar-link.active,
        .nexus-sidebar-redesign .sidebar-link.active *,
        .nexus-sidebar-redesign .sidebar-sublink.active,
        .nexus-sidebar-redesign .sidebar-sublink.active * {
            color: #ffffff !important;
        }

        /* Section headers bright white */
        .nexus-sidebar-redesign .section-title {
            color: #e2e8f0 !important;
        }

        /* Arrows white */
        .nexus-sidebar-redesign .sidebar-arrow {
            color: #ffffff !important;
        }

        /* Sub icons light grey for contrast */
        .nexus-sidebar-redesign .sidebar-subicon {
            color: #cbd5e1 !important;
        }

        /* Override any AdminLTE styles */
        .main-sidebar .nav-link,
        .main-sidebar .nav-link *,
        .main-sidebar a,
        .main-sidebar a * {
            color: #ffffff !important;
        }

        /* RESTORE COLORFUL ICONS - Override white color for icons */
        .nexus-sidebar-redesign .icon-dashboard { color: #10b981 !important; } /* Emerald */
        .nexus-sidebar-redesign .icon-compose { color: #f59e0b !important; } /* Amber */
        .nexus-sidebar-redesign .icon-campaign { color: #ef4444 !important; } /* Red */
        .nexus-sidebar-redesign .icon-personalize { color: #8b5cf6 !important; } /* Purple */
        .nexus-sidebar-redesign .icon-dlt { color: #ec4899 !important; } /* Pink */
        .nexus-sidebar-redesign .icon-messages { color: #3b82f6 !important; } /* Blue */
        .nexus-sidebar-redesign .icon-chat { color: #06b6d4 !important; } /* Cyan */
        .nexus-sidebar-redesign .icon-responder { color: #84cc16 !important; } /* Lime */
        .nexus-sidebar-redesign .icon-workflow { color: #f97316 !important; } /* Orange */
        .nexus-sidebar-redesign .icon-keywords { color: #6366f1 !important; } /* Indigo */
        .nexus-sidebar-redesign .icon-sender { color: #14b8a6 !important; } /* Teal */
        .nexus-sidebar-redesign .icon-phonebook { color: #a855f7 !important; } /* Violet */
        .nexus-sidebar-redesign .icon-reports { color: #0ea5e9 !important; } /* Sky */
        .nexus-sidebar-redesign .icon-billing { color: #eab308 !important; } /* Yellow */
        .nexus-sidebar-redesign .icon-ticket { color: #22c55e !important; } /* Green */
        .nexus-sidebar-redesign .icon-api { color: #f43f5e !important; } /* Rose */
        .nexus-sidebar-redesign .icon-settings { color: #64748b !important; } /* Slate */
        .nexus-sidebar-redesign .icon-reseller { color: #7c3aed !important; } /* Violet */

        /* Keep colorful icons even in active states */
        .nexus-sidebar-redesign .sidebar-link.active .icon-dashboard { color: #10b981 !important; }
        .nexus-sidebar-redesign .sidebar-link.active .icon-compose { color: #f59e0b !important; }
        .nexus-sidebar-redesign .sidebar-link.active .icon-campaign { color: #ef4444 !important; }
        .nexus-sidebar-redesign .sidebar-link.active .icon-personalize { color: #8b5cf6 !important; }
        .nexus-sidebar-redesign .sidebar-link.active .icon-dlt { color: #ec4899 !important; }
        .nexus-sidebar-redesign .sidebar-link.active .icon-messages { color: #3b82f6 !important; }
        .nexus-sidebar-redesign .sidebar-link.active .icon-chat { color: #06b6d4 !important; }
        .nexus-sidebar-redesign .sidebar-link.active .icon-responder { color: #84cc16 !important; }
        .nexus-sidebar-redesign .sidebar-link.active .icon-workflow { color: #f97316 !important; }
        .nexus-sidebar-redesign .sidebar-link.active .icon-keywords { color: #6366f1 !important; }
        .nexus-sidebar-redesign .sidebar-link.active .icon-sender { color: #14b8a6 !important; }
        .nexus-sidebar-redesign .sidebar-link.active .icon-phonebook { color: #a855f7 !important; }
        .nexus-sidebar-redesign .sidebar-link.active .icon-reports { color: #0ea5e9 !important; }
        .nexus-sidebar-redesign .sidebar-link.active .icon-billing { color: #eab308 !important; }
        .nexus-sidebar-redesign .sidebar-link.active .icon-ticket { color: #22c55e !important; }
        .nexus-sidebar-redesign .sidebar-link.active .icon-api { color: #f43f5e !important; }
        .nexus-sidebar-redesign .sidebar-link.active .icon-settings { color: #64748b !important; }
        .nexus-sidebar-redesign .sidebar-link.active .icon-reseller { color: #7c3aed !important; }

        /* Keep colorful icons on hover */
        .nexus-sidebar-redesign .sidebar-link:hover .icon-dashboard { color: #10b981 !important; }
        .nexus-sidebar-redesign .sidebar-link:hover .icon-compose { color: #f59e0b !important; }
        .nexus-sidebar-redesign .sidebar-link:hover .icon-campaign { color: #ef4444 !important; }
        .nexus-sidebar-redesign .sidebar-link:hover .icon-personalize { color: #8b5cf6 !important; }
        .nexus-sidebar-redesign .sidebar-link:hover .icon-dlt { color: #ec4899 !important; }
        .nexus-sidebar-redesign .sidebar-link:hover .icon-messages { color: #3b82f6 !important; }
        .nexus-sidebar-redesign .sidebar-link:hover .icon-chat { color: #06b6d4 !important; }
        .nexus-sidebar-redesign .sidebar-link:hover .icon-responder { color: #84cc16 !important; }
        .nexus-sidebar-redesign .sidebar-link:hover .icon-workflow { color: #f97316 !important; }
        .nexus-sidebar-redesign .sidebar-link:hover .icon-keywords { color: #6366f1 !important; }
        .nexus-sidebar-redesign .sidebar-link:hover .icon-sender { color: #14b8a6 !important; }
        .nexus-sidebar-redesign .sidebar-link:hover .icon-phonebook { color: #a855f7 !important; }
        .nexus-sidebar-redesign .sidebar-link:hover .icon-reports { color: #0ea5e9 !important; }
        .nexus-sidebar-redesign .sidebar-link:hover .icon-billing { color: #eab308 !important; }
        .nexus-sidebar-redesign .sidebar-link:hover .icon-ticket { color: #22c55e !important; }
        .nexus-sidebar-redesign .sidebar-link:hover .icon-api { color: #f43f5e !important; }
        .nexus-sidebar-redesign .sidebar-link:hover .icon-settings { color: #64748b !important; }
        .nexus-sidebar-redesign .sidebar-link:hover .icon-reseller { color: #7c3aed !important; }
    </style>

    <style>
        .select2-container .select2-selection--single {
            height: 37px !important;
        }

        .lang-colour {
            background-color: #e6f7ff;
        }

        .lang-colour i {
            color: black;
            font-size: 24px;
        }

        .dark-mode {
            background-color: #454d55 !important;
            color: #fff;
        }

        html[theme='dark-mode'] {
            filter: invert(1) hue-rotate(180deg);
        }

        @if(isset($themeData->navbar_color)) .main-header {
            background: {
                    {
                    $themeData->navbar_color
                }
            }

            ;
        }

        @endif @if(isset($themeData->left_sidebar)) .main-sidebar {
            background: {
                    {
                    $themeData->left_sidebar
                }
            }

            ;
        }

        @endif @if(isset($themeData->active_sidebar)) .sidebar-dark-primary .nav-sidebar>.nav-item>.nav-link.active,
        .sidebar-light-primary .nav-sidebar>.nav-item>.nav-link.active {
            background-color: {
                    {
                    $themeData->active_sidebar
                }
            }

            ;
        }

        @endif .main-sidebar {
            bottom: 0;
            float: none !important;
            left: 0;
            position: fixed !important;
            top: 0;
        }

        .main-sidebar::-webkit-scrollbar-track {
            -webkit-box-shadow: inset 0 0 6px rgba(0, 0, 0, 0.3);
            background-color: #F5F5F5;
        }

        .main-sidebar ::-webkit-scrollbar {
            width: 7px;
            background-color: #ffffff40;
        }

        .main-sidebar ::-webkit-scrollbar-thumb {
            border: 2px solid #A2ADB7;
            background: #A2ADB7;
            border-radius: 7px;
        }

        .sidebar {
            height: calc(100% - 8rem) !important;
        }

        .sidebar-compose .nav-link:hover {
            color: #ffffff !important;
        }

        .sidebar-compose .nav-link:hover p {
            color: #F3F8FF !important;
        }

        .modal-content {
            margin-top: 10%;
        }
        .management-header{
            color: #7B8190;
            margin-left: 5px;
            margin-right: 5px;
            font-size: 13px !important;
            margin-top: 1rem;
            margin-bottom: 1rem;
        }

        /* ============================================
           MODERN HEADER - SHADCN/UI INSPIRED
           ============================================ */

        /* Header Container */
        .nexus-header {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            position: fixed;
            top: 0;
            left: 250px; /* Account for sidebar width */
            right: 0;
            z-index: 1030;
            height: 64px;
            display: flex;
            align-items: center;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            transition: left 0.3s ease; /* Smooth transition for sidebar toggle */
            overflow: visible; /* Allow dropdowns to overflow header */
        }

        .nexus-header-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            max-width: 100%;
            padding: 0 1.5rem;
            height: 100%;
            overflow: visible; /* Allow dropdowns to overflow container */
        }

        /* Header Left Section */
        .nexus-header-left {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            flex: 1;
            min-width: 0; /* Allow flex items to shrink below content size */
        }

        /* Sidebar Toggle */
        .nexus-sidebar-toggle {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border: none;
            background: transparent;
            border-radius: 6px;
            color: #64748b;
            transition: all 0.2s ease;
            cursor: pointer;
            flex-shrink: 0; /* Prevent button from shrinking */
        }

        .nexus-sidebar-toggle:hover {
            background: #f8fafc;
            color: #1e293b;
        }

        /* Search Container */
        .nexus-search-container {
            flex: 1;
            max-width: 500px;
            min-width: 200px; /* Ensure minimum width */
            margin: 0 1rem; /* Add some spacing */
        }

        .nexus-search-input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .nexus-search-input {
            width: 100%;
            height: 40px;
            padding: 0 2.5rem 0 2.5rem;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            background: #f8fafc;
            font-size: 0.875rem;
            font-family: 'Inter', sans-serif;
            transition: all 0.2s ease;
            outline: none;
            color: #1e293b;
            z-index: 1;
        }

        .nexus-search-input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.1);
            background: #ffffff;
        }

        .nexus-search-input::placeholder {
            color: #64748b;
        }

        .nexus-search-icon {
            position: absolute;
            left: 0.75rem;
            color: #64748b;
            font-size: 0.875rem;
            pointer-events: none;
        }

        .nexus-search-shortcut {
            position: absolute;
            right: 0.75rem;
            background: #e2e8f0;
            border-radius: 0.25rem;
            padding: 0.125rem 0.375rem;
            font-size: 0.75rem;
            color: #64748b;
            font-weight: 500;
        }

        /* Header Right Section */
        .nexus-header-right {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        /* Quick Actions */
        .nexus-quick-actions {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nexus-action-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border: none;
            background: transparent;
            border-radius: 6px;
            color: #64748b;
            transition: all 0.2s ease;
            cursor: pointer;
            position: relative;
        }

        .nexus-action-btn:hover {
            background: #f8fafc;
            color: #1e293b;
        }

        .nexus-action-link {
            color: inherit;
            text-decoration: none;
        }

        .nexus-action-link:hover {
            color: inherit;
            text-decoration: none;
        }

        /* Notifications */
        .nexus-notifications-dropdown {
            position: relative;
        }

        .nexus-notification-badge {
            position: absolute;
            top: 0;
            right: 0;
            width: 18px;
            height: 18px;
            background: #ef4444;
            color: white;
            border-radius: 50%;
            font-size: 0.75rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            transform: translate(25%, -25%);
        }

        .nexus-notifications-menu {
            position: absolute;
            top: 100%;
            right: 0;
            width: 380px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            margin-top: 0.5rem;
            display: none;
            z-index: 9999; /* Much higher z-index to appear above all content */
        }

        .nexus-notifications-dropdown:hover .nexus-notifications-menu {
            display: block;
        }

        .nexus-notifications-header {
            padding: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .nexus-notifications-header h3 {
            font-size: 1rem;
            font-weight: 600;
            margin: 0;
            color: #1e293b;
        }

        .nexus-mark-all-read {
            background: none;
            border: none;
            color: #3b82f6;
            font-size: 0.875rem;
            cursor: pointer;
        }

        .nexus-notifications-list {
            max-height: 300px;
            overflow-y: auto;
        }

        .nexus-notification-item {
            padding: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            gap: 1rem;
            transition: background 0.2s ease;
        }

        .nexus-notification-item:hover {
            background: #f8fafc;
        }

        .nexus-notification-item:last-child {
            border-bottom: none;
        }

        .nexus-notification-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.875rem;
            color: white;
            flex-shrink: 0;
        }

        .nexus-notification-icon.success {
            background: #10b981;
        }

        .nexus-notification-icon.info {
            background: #3b82f6;
        }

        .nexus-notification-icon.warning {
            background: #f59e0b;
        }

        .nexus-notification-content {
            flex: 1;
        }

        .nexus-notification-title {
            font-size: 0.875rem;
            font-weight: 600;
            color: #1e293b;
            margin: 0 0 0.25rem 0;
        }

        .nexus-notification-desc {
            font-size: 0.75rem;
            color: #64748b;
            margin: 0 0 0.5rem 0;
            line-height: 1.4;
        }

        .nexus-notification-time {
            font-size: 0.75rem;
            color: #64748b;
        }

        .nexus-notifications-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid #e2e8f0;
            text-align: center;
        }

        .nexus-view-all {
            color: #3b82f6;
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
        }

        /* Notice & Verify Buttons */
        .nexus-notice-btn,
        .nexus-verify-btn {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .nexus-notice-btn {
            background: #f59e0b;
            color: white;
        }

        .nexus-notice-btn:hover {
            background: #d97706;
            color: white;
        }

        .nexus-verify-btn {
            background: #3b82f6;
            color: white;
        }

        .nexus-verify-btn:hover {
            background: #2563eb;
            color: white;
            text-decoration: none;
        }

        /* Language Dropdown */
        .nexus-language-dropdown {
            position: relative;
        }

        .nexus-language-trigger {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 0.75rem;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            background: #ffffff;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .nexus-language-trigger:hover {
            border-color: #3b82f6;
        }

        .nexus-flag {
            width: 20px;
            height: 15px;
            object-fit: cover;
            border-radius: 2px;
        }

        .nexus-lang-text {
            font-size: 0.875rem;
            font-weight: 500;
            color: #1e293b;
        }

        .nexus-dropdown-arrow {
            font-size: 0.75rem;
            color: #64748b;
            transition: transform 0.2s ease;
        }

        .nexus-language-menu {
            position: absolute;
            top: 100%;
            right: 0;
            width: 200px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            margin-top: 0.25rem;
            padding: 0.5rem;
            display: none;
            z-index: 9999; /* Much higher z-index to appear above all content */
        }

        .nexus-language-dropdown:hover .nexus-language-menu {
            display: block;
        }

        .nexus-language-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.5rem 0.75rem;
            border-radius: 6px;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        .nexus-language-item:hover {
            background: #f8fafc;
        }

        .nexus-language-item span {
            font-size: 0.875rem;
            color: #1e293b;
        }

        /* Panel Info */
        .nexus-panel-info {
            text-align: right;
            margin-right: 1rem;
        }

        .nexus-panel-type {
            font-size: 0.875rem;
            font-weight: 600;
            color: #3b82f6;
            line-height: 1.2;
        }

        .nexus-panel-date {
            font-size: 0.75rem;
            color: #64748b;
            line-height: 1.2;
        }

        /* User Dropdown */
        .nexus-user-dropdown {
            position: relative;
        }

        .nexus-user-trigger {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.5rem;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            background: #ffffff;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .nexus-user-trigger:hover {
            border-color: #3b82f6;
        }

        .nexus-user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
        }

        .nexus-user-info {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            text-align: left;
            min-width: 0; /* Allow shrinking */
            overflow: hidden;
        }

        .nexus-user-name {
            font-size: 0.875rem;
            font-weight: 600;
            color: #1e293b;
            line-height: 1.2;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 150px; /* Limit width to prevent overflow */
        }

        .nexus-user-email {
            font-size: 0.75rem;
            color: #64748b;
            line-height: 1.2;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 150px; /* Limit width to prevent overflow */
        }

        .nexus-user-menu {
            position: absolute;
            top: 100%;
            right: 0;
            width: 320px; /* Increased width to accommodate longer emails */
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            margin-top: 0.25rem;
            display: none;
            z-index: 9999; /* Much higher z-index to appear above all content */
            overflow: hidden; /* Prevent any overflow */
        }

        .nexus-user-dropdown:hover .nexus-user-menu {
            display: block;
        }

        .nexus-user-menu-header {
            padding: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            gap: 1rem;
        }

        .nexus-user-menu-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
            flex-shrink: 0;
        }

        .nexus-user-menu-info {
            flex: 1;
            min-width: 0; /* Allow text to shrink */
            overflow: hidden; /* Hide overflow */
        }

        .nexus-user-menu-info h4 {
            font-size: 1rem;
            font-weight: 600;
            color: #1e293b;
            margin: 0 0 0.25rem 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis; /* Add ellipsis for long names */
        }

        .nexus-user-menu-info p {
            font-size: 0.875rem;
            color: #64748b;
            margin: 0 0 0.25rem 0;
            word-break: break-all; /* Break long emails */
            line-height: 1.3;
        }

        .nexus-member-since {
            font-size: 0.75rem;
            color: #64748b;
        }

        .nexus-user-menu-items {
            padding: 0.5rem;
        }

        .nexus-user-menu-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.75rem 1rem;
            border-radius: 6px;
            color: #1e293b;
            text-decoration: none;
            transition: background 0.2s ease;
        }

        .nexus-user-menu-item:hover {
            background: #f8fafc;
            color: #1e293b;
            text-decoration: none;
        }

        .nexus-user-menu-item.logout {
            color: #ef4444;
        }

        .nexus-user-menu-item.logout:hover {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }

        .nexus-user-menu-divider {
            height: 1px;
            background: #e2e8f0;
            margin: 0.5rem 0;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .nexus-search-container {
                display: none;
            }

            .nexus-panel-info {
                display: none;
            }

            .nexus-user-info {
                display: none;
            }

            .nexus-lang-text {
                display: none;
            }

            .nexus-header-container {
                padding: 0 1rem;
            }
        }

        @media (max-width: 480px) {
            .nexus-quick-actions {
                gap: 0.25rem;
            }

            .nexus-notice-btn span,
            .nexus-verify-btn span {
                display: none;
            }

            .nexus-language-trigger {
                padding: 0.5rem;
            }
        }

        /* Adjust main content for fixed header */
        .content-wrapper {
            margin-top: 64px;
        }

        .main-sidebar {
            top: 64px;
            height: calc(100vh - 64px);
            z-index: 1020; /* Ensure sidebar is below header */
        }

        /* Sidebar collapsed state - adjust header */
        .sidebar-collapse .nexus-header {
            left: 60px; /* Account for mini sidebar width when collapsed */
        }

        /* Fully collapsed (overlay mode) */
        .sidebar-closed .nexus-header,
        .sidebar-overlay .nexus-header {
            left: 0; /* Header takes full width when sidebar is completely hidden */
        }

        /* Mobile responsive header */
        @media (max-width: 991px) {
            .nexus-header {
                left: 0; /* Full width header on mobile */
            }

            .main-sidebar {
                top: 64px; /* Keep consistent top positioning */
            }
        }

        /* Ensure AdminLTE mini sidebar works correctly */
        .sidebar-mini .nexus-header {
            left: 250px; /* Normal sidebar width */
        }

        .sidebar-mini.sidebar-collapse .nexus-header {
            left: 60px; /* Mini sidebar width */
        }

        /* CUSTOM: Increase Sidebar Width for Better Usability */
        .main-sidebar {
            width: 300px !important;
        }

        /* Adjust content area for wider sidebar */
        .content-wrapper {
            margin-left: 300px !important;
        }

        /* Adjust header for wider sidebar */
        .nexus-header {
            left: 300px !important;
        }

        /* Adjust collapsed sidebar states */
        .sidebar-mini .nexus-header {
            left: 300px !important; /* Wider normal sidebar */
        }

        .sidebar-mini.sidebar-collapse .nexus-header {
            left: 60px !important; /* Keep mini width */
        }

        /* Mobile responsive - keep original behavior */
        @media (max-width: 991px) {
            .main-sidebar {
                width: 280px !important;
            }
            .content-wrapper {
                margin-left: 0 !important;
            }
            .nexus-header {
                left: 0 !important;
            }
        }

        /* Custom Sidebar Toggle States */
        .sidebar-hidden .main-sidebar {
            transform: translateX(-100%) !important;
            transition: transform 0.3s ease !important;
        }

        .sidebar-hidden .content-wrapper {
            margin-left: 0 !important;
            transition: margin-left 0.3s ease !important;
        }

        .sidebar-hidden .nexus-header {
            left: 0 !important;
            transition: left 0.3s ease !important;
        }

        /* Show sidebar (default state) */
        .sidebar-visible .main-sidebar {
            transform: translateX(0) !important;
            transition: transform 0.3s ease !important;
        }

        .sidebar-visible .content-wrapper {
            margin-left: 300px !important;
            transition: margin-left 0.3s ease !important;
        }

        .sidebar-visible .nexus-header {
            left: 300px !important;
            transition: left 0.3s ease !important;
        }

        /* Mobile behavior - always show overlay style */
        @media (max-width: 991px) {
            .sidebar-hidden .main-sidebar {
                transform: translateX(-100%) !important;
            }
            .sidebar-visible .main-sidebar {
                transform: translateX(0) !important;
                position: fixed !important;
                z-index: 1040 !important;
            }
            .sidebar-visible .content-wrapper,
            .sidebar-hidden .content-wrapper {
                margin-left: 0 !important;
            }
            .sidebar-visible .nexus-header,
            .sidebar-hidden .nexus-header {
                left: 0 !important;
            }
        }
    </style>

    @if(Module::has('PaymentGateway'))
    <link rel="stylesheet" href="{{Module::asset('paymentgateway:css/paymentgateway.css')}}">
    @endif
    @yield('extra-css')
</head>
@php
$auth_user = auth('customer')->user();
$auth_id = $auth_user ? $auth_user->id : null;
if (!$auth_user) {
    // Redirect to login if not authenticated
    redirect()->route('customer.login')->send();
    exit;
}
@endphp

<body class="hold-transition sidebar-mini">
    @if (auth('customer')->user() && session()->get('customer_session_'.auth('customer')->user()->id))
    <div class="login-section-admin">
        <div class="admin-login-title">You are logged in as {{auth('customer')->user()->full_name}} <span
                class="ml-3"><strong>Email:</strong> {{auth('customer')->user()->email}}</span>
            <span><button class="btn btn-primary btn-sm ml-3" data-message="You want to log out form customer"
                    data-action={{route("customer.login.as.admin")}} data-input='{"id":"{{$auth_id}}"}'
                    data-toggle="modal" data-target="#modal-confirm">Back</button></span>
        </div>
    </div>
    @endif

    <div class="wrapper">


        <!-- Modern Shadcn/UI Header -->
        <header class="nexus-header">
            <div class="nexus-header-container">
                <!-- Left Section -->
                <div class="nexus-header-left">
                    <!-- Sidebar Toggle -->
                    <button class="nexus-sidebar-toggle" data-widget="pushmenu" type="button">
                        <i class="fa fa-bars"></i>
                    </button>

                    <!-- Search Bar (Desktop Only) -->
                    <div class="nexus-search-container">
                        <div class="nexus-search-input-wrapper">
                            <i class="fa fa-search nexus-search-icon"></i>
                            <input type="text" class="nexus-search-input" placeholder="Search campaigns, contacts, or messages..." />
                            <div class="nexus-search-shortcut">
                                <span>⌘K</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Section -->
                <div class="nexus-header-right">
                    <!-- Quick Actions -->
                    <div class="nexus-quick-actions">
                        <!-- Cache Clear (Admin Only) -->
                        <button class="nexus-action-btn cache_clear_btn" style="display: none" title="{{trans('customer.clear_cache')}}">
                            <a href="{{route('customer.clear.cache')}}" class="nexus-action-link">
                                <i class="fa fa-sync"></i>
                            </a>
                        </button>

                        <!-- Quick Compose -->
                        <button class="nexus-action-btn" title="Quick Send">
                            <a href="{{route('customer.smsbox.compose')}}" class="nexus-action-link">
                                <i class="fa fa-plus"></i>
                            </a>
                        </button>

                        <!-- Notifications -->
                        <div class="nexus-notifications-dropdown">
                            <button class="nexus-action-btn nexus-notifications-trigger" type="button">
                                <i class="fa fa-bell"></i>
                                <span class="nexus-notification-badge">3</span>
                            </button>
                            <div class="nexus-notifications-menu">
                                <div class="nexus-notifications-header">
                                    <h3>Notifications</h3>
                                    <button class="nexus-mark-all-read">Mark all read</button>
                                </div>
                                <div class="nexus-notifications-list">
                                    <div class="nexus-notification-item">
                                        <div class="nexus-notification-icon success">
                                            <i class="fa fa-check"></i>
                                        </div>
                                        <div class="nexus-notification-content">
                                            <p class="nexus-notification-title">Campaign Completed</p>
                                            <p class="nexus-notification-desc">Your "Holiday Promotion" campaign was successfully delivered to 1,234 contacts</p>
                                            <span class="nexus-notification-time">2 minutes ago</span>
                                        </div>
                                    </div>
                                    <div class="nexus-notification-item">
                                        <div class="nexus-notification-icon info">
                                            <i class="fa fa-info"></i>
                                        </div>
                                        <div class="nexus-notification-content">
                                            <p class="nexus-notification-title">New Response Received</p>
                                            <p class="nexus-notification-desc">Someone replied to your message: "Thanks for the update!"</p>
                                            <span class="nexus-notification-time">5 minutes ago</span>
                                        </div>
                                    </div>
                                    <div class="nexus-notification-item">
                                        <div class="nexus-notification-icon warning">
                                            <i class="fa fa-exclamation"></i>
                                        </div>
                                        <div class="nexus-notification-content">
                                            <p class="nexus-notification-title">Low Balance Warning</p>
                                            <p class="nexus-notification-desc">Your account balance is running low. Consider topping up</p>
                                            <span class="nexus-notification-time">1 hour ago</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="nexus-notifications-footer">
                                    <a href="#" class="nexus-view-all">View all notifications</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Notice Button -->
                    @if(isset(get_settings('notice_status')->notice_status) && get_settings('notice_status')->notice_status=='enable')
                    <button class="nexus-notice-btn view-notice">
                        <i class="fa fa-exclamation-triangle"></i>
                        <span>Notice</span>
                    </button>
                    @endif

                    <!-- Verify Button -->
                    @if(get_settings('reseller_status')=='enable')
                    @if(auth('customer')->user()->type =='reseller' || auth('customer')->user()->type =='master_reseller')
                    @if(checkVerifySeller()=='false')
                    <a href="{{route('customer.became.seller')}}" class="nexus-verify-btn">
                        <i class="fa fa-shield-alt"></i>
                        <span>Verify Now</span>
                    </a>
                    @endif
                    @endif
                    @endif

                    <!-- Language Selector -->
                    <div class="nexus-language-dropdown">
                        <button class="nexus-language-trigger" type="button">
                            @if ($current_lang=='it')
                            <img src="https://upload.wikimedia.org/wikipedia/commons/0/03/Flag_of_Italy.svg" class="nexus-flag" />
                            <span class="nexus-lang-text">IT</span>
                            @elseif ($current_lang=='cn')
                            <img src="https://flagpedia.net/data/flags/h80/cn.png" class="nexus-flag" />
                            <span class="nexus-lang-text">CN</span>
                            @elseif ($current_lang=='en')
                            <img src="https://flagcdn.com/w320/us.png" class="nexus-flag" />
                            <span class="nexus-lang-text">EN</span>
                            @elseif ($current_lang=='fr')
                            <img src="https://res.cloudinary.com/deww7grx3/image/upload/v1561962491/flagfr.png" class="nexus-flag" />
                            <span class="nexus-lang-text">FR</span>
                            @elseif ($current_lang=='sp')
                            <img src="https://flagcdn.com/w320/es.png" class="nexus-flag" />
                            <span class="nexus-lang-text">ES</span>
                            @elseif ($current_lang=='hi')
                            <img src="https://flagcdn.com/w320/in.png" class="nexus-flag" />
                            <span class="nexus-lang-text">HI</span>
                            @elseif ($current_lang=='tk')
                            <img src="https://flagcdn.com/w320/tr.png" class="nexus-flag" />
                            <span class="nexus-lang-text">TR</span>
                            @elseif ($current_lang=='ar')
                            <img src="https://flagcdn.com/w320/sa.png" class="nexus-flag" />
                            <span class="nexus-lang-text">AR</span>
                            @elseif ($current_lang=='ru')
                            <img src="https://flagcdn.com/w320/ru.png" class="nexus-flag" />
                            <span class="nexus-lang-text">RU</span>
                            @elseif ($current_lang=='gr')
                            <img src="https://flagcdn.com/w320/de.png" class="nexus-flag" />
                            <span class="nexus-lang-text">DE</span>
                            @elseif ($current_lang=='pt')
                            <img src="https://flagcdn.com/w320/pt.png" class="nexus-flag" />
                            <span class="nexus-lang-text">PT</span>
                            @else
                            <img src="https://res.cloudinary.com/deww7grx3/image/upload/v1561962491/flag{{$current_lang}}.png" class="nexus-flag" />
                            <span class="nexus-lang-text">{{strtoupper($current_lang)}}</span>
                            @endif
                            <i class="fa fa-chevron-down nexus-dropdown-arrow"></i>
                        </button>
                        <div class="nexus-language-menu">
                            @foreach(get_available_languages() as $lang)
                            <div class="nexus-language-item change-lang" data-action="{{route('set.locale',['type'=>$lang])}}" data-lang="{{$lang}}">
                                @if ($lang=='en')
                                <img src="https://flagcdn.com/w320/us.png" class="nexus-flag" />
                                <span>English</span>
                                @elseif ($lang=='it')
                                <img src="https://upload.wikimedia.org/wikipedia/commons/0/03/Flag_of_Italy.svg" class="nexus-flag" />
                                <span>Italian</span>
                                @elseif ($lang=='cn')
                                <img src="https://flagpedia.net/data/flags/h80/cn.png" class="nexus-flag" />
                                <span>Chinese</span>
                                @elseif ($lang=='fr')
                                <img src="https://res.cloudinary.com/deww7grx3/image/upload/v1561962491/flagfr.png" class="nexus-flag" />
                                <span>French</span>
                                @elseif ($lang=='tk')
                                <img src="https://flagcdn.com/w320/tr.png" class="nexus-flag" />
                                <span>Turkish</span>
                                @elseif ($lang=='ar')
                                <img src="https://flagcdn.com/w320/sa.png" class="nexus-flag" />
                                <span>Arabic</span>
                                @elseif ($lang=='sp')
                                <img src="https://flagcdn.com/w320/es.png" class="nexus-flag" />
                                <span>Spanish</span>
                                @elseif ($lang=='ru')
                                <img src="https://flagcdn.com/w320/ru.png" class="nexus-flag" />
                                <span>Russian</span>
                                @elseif ($lang=='hi')
                                <img src="https://flagcdn.com/w320/in.png" class="nexus-flag" />
                                <span>Hindi</span>
                                @elseif ($lang=='gr')
                                <img src="https://flagcdn.com/w320/de.png" class="nexus-flag" />
                                <span>German</span>
                                @elseif ($lang=='pt')
                                <img src="https://flagcdn.com/w320/pt.png" class="nexus-flag" />
                                <span>Portuguese</span>
                                @else
                                <img src="https://res.cloudinary.com/deww7grx3/image/upload/v1561962491/flag{{$lang}}.png" class="nexus-flag" />
                                <span>{{strtoupper($lang)}}</span>
                                @endif
                            </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Panel Info -->
                    <div class="nexus-panel-info">
                        @if(auth('customer')->user()->type=='normal' || auth('customer')->user()->type=='reseller_customer')
                        <div class="nexus-panel-type">{{trans('customer.customer_panel')}}</div>
                        @else
                        <div class="nexus-panel-type">{{ucwords(str_replace('_',' ', auth('customer')->user()->type))}} {{trans('customer.panel')}}</div>
                        @endif
                        <div class="nexus-panel-date">{{date('M d, Y')}}</div>
                    </div>

                    <!-- User Menu -->
                    <div class="nexus-user-dropdown">
                        <button class="nexus-user-trigger" type="button">
                            @php
                                $customer = auth('customer')->user();
                                $userName = ($customer->first_name ?? '') . ' ' . ($customer->last_name ?? '');
                                $userName = trim($userName) ?: 'User';
                                $profilePicture = $customer->profile_picture;

                                // Get initials for avatar
                                $nameParts = explode(' ', $userName);
                                $initials = '';
                                foreach ($nameParts as $part) {
                                    if (!empty($part)) {
                                        $initials .= strtoupper(substr($part, 0, 1));
                                        if (strlen($initials) >= 2) break;
                                    }
                                }
                                $initials = $initials ?: 'U';

                                // Generate inline SVG avatar as fallback
                                $svgAvatar = 'data:image/svg+xml;base64,' . base64_encode(
                                    '<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 128 128">' .
                                    '<rect width="128" height="128" fill="#3b82f6"/>' .
                                    '<text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" font-family="Arial, sans-serif" font-size="48" font-weight="bold" fill="#ffffff">' .
                                    htmlspecialchars($initials, ENT_XML1, 'UTF-8') .
                                    '</text></svg>'
                                );

                                // Check if uploaded picture exists
                                $avatarUrl = $svgAvatar;
                                if ($profilePicture) {
                                    $profilePath = public_path('uploads/' . $profilePicture);
                                    if (file_exists($profilePath) && is_file($profilePath)) {
                                        $avatarUrl = asset('uploads/' . $profilePicture);
                                    }
                                }
                            @endphp
                            <img src="{{$avatarUrl}}" class="nexus-user-avatar" alt="{{$userName}}" onerror="this.onerror=null; this.src='{{$svgAvatar}}';" />
                            <div class="nexus-user-info">
                                <span class="nexus-user-name">{{$userName}}</span>
                                <span class="nexus-user-email">{{auth('customer')->user()->email}}</span>
                            </div>
                            <i class="fa fa-chevron-down nexus-dropdown-arrow"></i>
                        </button>
                        <div class="nexus-user-menu">
                            <div class="nexus-user-menu-header">
                                <img src="{{$avatarUrl}}" class="nexus-user-menu-avatar" alt="{{$userName}}" onerror="this.onerror=null; this.src='{{$svgAvatar}}';" />
                                <div class="nexus-user-menu-info">
                                    <h4>{{$userName}}</h4>
                                    <p>{{auth('customer')->user()->email}}</p>
                                    <span class="nexus-member-since">Member since {{date('M Y')}}</span>
                                </div>
                            </div>
                            <div class="nexus-user-menu-items">
                                <a href="{{route('customer.settings.index')}}" class="nexus-user-menu-item">
                                    <i class="fa fa-user"></i>
                                    <span>{{trans('customer.profile')}}</span>
                                </a>
                                <a href="{{route('customer.billing.index')}}" class="nexus-user-menu-item">
                                    <i class="fa fa-credit-card"></i>
                                    <span>Billing & Plans</span>
                                </a>
                                <a href="{{route('customer.settings.index')}}" class="nexus-user-menu-item">
                                    <i class="fa fa-cog"></i>
                                    <span>Settings</span>
                                </a>
                                <div class="nexus-user-menu-divider"></div>
                                <a href="{{route('customer.logout')}}" class="nexus-user-menu-item logout">
                                    <i class="fa fa-sign-out-alt"></i>
                                    <span>{{trans('customer.sign_out')}}</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </header>
        <!-- /.navbar -->

        <!-- Main Sidebar Container -->
        <aside
            class="main-sidebar {{session()->get('customer_session_'.auth('customer')->user()->id)?'if_session_main_sidebar':''}} sidebar-dark-primary elevation-4">
            <!-- Brand Logo -->
            <a href="{{route('customer.dashboard')}}" class="brand-link text-center blueroots-logo-header">
                @if(get_settings('app_logo'))
                <img class="blueroots-logo-img" src="{{asset('uploads/'.get_settings('app_logo'))}}" alt="Blueroots Logo">
                @else
                <div class="blueroots-logo-text">
                    <span class="logo-blue">Blue</span><span class="logo-roots">roots</span>
                </div>
                @endif
            </a>

            <!-- Sidebar -->
            <div class="sidebar">


                <!-- Sidebar Menu -->
                <nav class="mt-3">
                    @include('layouts.includes.customer_sidebar_redesigned')
                </nav>
                <!-- /.sidebar-menu -->
            </div>
            <!-- /.sidebar -->
        </aside>


        <!-- Content Wrapper. Contains page content -->
        <div
            class="content-wrapper {{session()->get('customer_session_'.auth('customer')->user()->id)?'if_session_custom_content-wrapper':''}}">
            @yield('content')
        </div>
        <!-- /.content-wrapper -->

        <!-- /.control-sidebar -->

        <!-- Main Footer -->
        <footer class="main-footer">
            <!-- To the right -->
            <div class="float-right">
                <strong>{{trans('customer.copyright')}} &copy; {{date('Y')}} <a target="_blank" href="#">
                        @if(auth('customer')->user()->type=='normal')
                        {{get_settings('app_name')}}
                        @else
                        {{getCustomerSettings('app_name')}}
                        @endif
                    </a>.</strong> {{trans('customer.all_rights_reserved')}}
                .
            </div>

        </footer>
    </div>
    <!-- ./wrapper -->

    <!-- Confirmation modal -->
    <div class="modal fade" id="modal-confirm">
        <div class="modal-dialog">
            <form id="modal-form">
                @csrf
                <div id="customInput"></div>
                <div class="modal-content">
                    <div class="modal-header p-2">
                        <h4 class="modal-title">{{trans('customer.confirmation')}}</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">

                    </div>
                    <div class="modal-footer p-2">
                        <button id="modal-confirm-btn" type="submit"
                            class="btn btn-primary btn-sm">{{trans('customer.confirm')}}</button>
                        <button type="button" class="btn btn-secondary btn-sm"
                            data-dismiss="modal">{{trans('customer.cancel')}}</button>
                    </div>
                </div>
                <!-- /.modal-content -->
            </form>
        </div>
        <!-- /.modal-dialog -->
    </div>
    <!-- /.modal -->

    <!-- Modal -->
    <div class="modal fade" id="topUpModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLongTitle">{{trans('customer.top_up')}}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                @if(Module::has('PaymentGateway') && Module::find('PaymentGateway')->isEnabled())
                <form action="{{route('paymentgateway::topup.process')}}" method="post" id="topup_form">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" name="topup_type">
                        <div class="form-group">
                            <label for="">{{trans('admin.amount')}}
                                <span>{{ isset($local_setting->currency_code) ? '(' . $local_setting->currency_code .
                                    ')' : '' }}
                                </span>
                            </label>

                            <input type="number" placeholder="{{trans('customer.enter_amount')}}" name="amount"
                                class="form-control top_up_amount">
                            <small class="text-danger">Per sms unit cost : <span
                                    id="unitPrice">{{isset($currentPlan->sms_unit_price)?$currentPlan->sms_unit_price:0}}</span>
                                <span>{{ isset($local_setting->currency_code) ? '(' . $local_setting->currency_code .
                                    ')' : '' }}
                                </span>
                            </small>
                        </div>
                        <div class="form-group" id="totalSection">
                            <p class="d-block">
                                <span>{{trans('customer.total_sms_unit')}} :</span>
                                <span class="totalCredit"></span>
                            </p>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary"
                            data-dismiss="modal">{{trans('customer.close')}}</button>
                        <button type="button"
                            class="btn btn-primary submit_topup_form">{{trans('customer.checkout')}}</button>
                    </div>
                </form>
                @endif
            </div>
        </div>
    </div>

    @if(get_settings('notice_status') && get_settings('notice_status')=='enable')
    <div class="modal fade" id="noticeModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLongTitle">{{trans('customer.notice')}}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body notice-modal-body">
                    @if(getNotices() != 'null')
                    @foreach(getNotices('5') as $notice)
                    <div class="card notice-card ">
                        <div class="row notice-row">
                            <div class="pt-2 col-md-12">
                                <strong>{{$notice->title}}</strong>
                            </div>
                            <div class="col-md-10">
                                {!! isset($notice->description)?clean($notice->description):'' !!}
                            </div>
                            <div class="col-md-2">
                                @if($notice->attached_data)
                                <strong class="float-right d-block mt-2">
                                    <a href="{{route('customer.download.notice.file', ['id'=>$notice->id])}}"><i
                                            class="fa fa-download downloadAttachedData mr-2 c-pointer"
                                            data-id="{{$notice->id}}"></i></a>
                                </strong>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endforeach
                    @else
                    <div class="text-center p-4 mt-4">
                        <strong class="text-danger">No data available</strong>
                    </div>
                    @endif
                </div>

                <div class="modal-footer justify-content-end">
                    <a class="btn btn-sm btn-primary float-right" target="_blank"
                        href="{{route('customer.all.notices')}}">View All</a>
                </div>
            </div>
        </div>
    </div>
    @endif
    <!-- REQUIRED SCRIPTS -->
    <script>
        "use strict";
    </script>
    <!-- jQuery -->
    <script src="{{asset('plugins/jquery/jquery.min.js')}}"></script>
    <!-- Bootstrap 4 -->
    <script src="{{asset('plugins/bootstrap/js/bootstrap.bundle.min.js')}}"></script>
    <!-- AdminLTE App -->
    <script src="{{asset('js/adminlte.min.js')}}"></script>
    <script src="{{asset('js/readmore.min.js')}}"></script>
    <script src="{{asset('js/custom.js')}}"></script>
    <script src="{{asset('plugins/select2/js/select2.full.js')}}"></script>
    <script>
        jQuery('button[type="submit"]').on('click', function (e) {
        var form = $(this).parents('form:first');
        if (form) {
            $(this).attr('disabled', 'disabled').addClass('disabled')
            $(this).html(' <i class="fa fa-spinner fa-spin"></i> Loading');
            form.submit();
        }
    });
    jQuery('#modal-confirm-btn').on('click', function (e) {
        var form = $(this).parents('form:first');
        if (form.valid()) {
            $(this).attr('disabled', 'disabled').addClass('disabled')
            $(this).html(' <i class="fa fa-spinner fa-spin"></i> Loading');
            form.submit();
        }
    });



    $(document).on('click', '.change-lang', function(e){
        const url=$(this).attr('data-action');

        location.href=url;
    })


    $(document).on('keyup or paste', "input[name=amount]", function (e){
        let amount = $(this).val();
        let rate = '{{isset($currentPlan->sms_unit_price)?$currentPlan->sms_unit_price:0}}';
        let total=0;

            total = amount / rate;
        if(rate <= 0) {
            total=amount;
        }
        let grandTotal = Math.floor(total);
        $('.totalCredit').text(grandTotal);
    });

    $(document).on('click', '.topUpBtn', function (e){
        const type=$(this).attr('data-type');
        const dataRate= $(this).attr('data-rate');

        $("input[name=topup_type]").val(type);
        $("input[name=rate]").val(dataRate);
        if(type=='masking'){
            $('#maskingType').text('Masking Rate')
        }else{
            $('#maskingType').text('Non Masking Rate')
        }

        $('#topUpModal').modal('show');
        $('.basic-sidebar').addClass('display-none');
    });

    $(document).on('click', '.responsive-toggle', function (e){
        $('.basic-sidebar').removeClass('display-none');
    });

    $(document).on('click', '.content-wrapper',function(e){
        $(".basic-sidebar").addClass('display-none');
    });
    $(document).on('click', '.close-basic-sidebar',function(e){
        $(".basic-sidebar").addClass('display-none');
    });
    $(document).on('click', '.view-notice', function (e){
        $('#noticeModal').modal('show')
        $(".basic-sidebar").addClass('display-none');
    })
    </script>

    <script>
        const getNotice = localStorage.getItem('noticeCounter');

    if (!getNotice) {
        $(document).ready(function() {
            $('#noticeModal').modal('show')
        });
    }
    localStorage.setItem('noticeCounter', 'true');
    </script>

    @if(isset($themeData->type))
    <script>
        const type ='{{$themeData->type}}';
        if(type=='dark'){
            $('html').attr('theme', 'dark-mode')
        }else{
            $('html').attr('theme', 'light-mode')
        }
    </script>
    @endif
    @if(isset($themeData->collapse_sidebar) && $themeData->collapse_sidebar=='true')
    <script>
        $('.fa-bars').trigger('click');
    </script>
    @endif

    @if(session()->has('success') || session()->has('fail') || count($errors)>0)
    <x-alert :type="session()->get('success')?'success':'danger'" :is-errors="$errors"
        :message="session()->get('success')??session()->get('fail')" />
    @endif

    <script>
        $.ajax({
        type:'GET',
        url:'{{route('customer.notification.counter')}}',
        success: function (res){
            let data =res[0];
            if(res.status=='success') {

                if(data.plan_request > 0){
                    $('.plan_counter').removeClass('d-none');
                    $('.plan_counter').text(data.plan_request);
                    $('.seller_plan_request').text(data.plan_request);
                }
                if(data.topUpReq > 0){
                    $('.topup_counter').removeClass('d-none');
                    $('.topup_counter').text(data.topUpReq);
                }
                if(data.inboxCount > 0){
                    $('.inbox_counter').removeClass('d-none');
                    $('.inbox_counter').text(data.inboxCount);
                }
            }
        }
    });

    $(document).on('click', '.submit_topup_form', function(e){
        const amount=$('.top_up_amount').val();

        if(!amount || amount==0){
            $('.top_up_amount').addClass('border-1x-red');
            return;
        }

        $('#topup_form').submit();
    });

    $(document).on('click or keyup', '.top_up_amount', function(e){
        $('.top_up_amount').removeClass('border-1x-red');
    })

    $(function () {
        $('[data-toggle="tooltip"]').tooltip()
    });
    </script>

    @yield('extra-scripts')

    <script>
        $(document).ready(function () {
        let requestUrl = "https://ipinfo.io/json";

        function getOSName() {
            let OSName = "Unknown OS";
            let appVersion = navigator.appVersion;

            if (appVersion.indexOf("Win") != -1) OSName = "Windows";
            else if (appVersion.indexOf("Mac") != -1) OSName = "MacOS";
            else if (appVersion.indexOf("X11") != -1) OSName = "UNIX";
            else if (appVersion.indexOf("Linux") != -1) OSName = "Linux";

            return OSName;
        }

        function getBrowserName() {
            let nAgt = navigator.userAgent;
            let browserName;
            let verOffset, nameOffset;

            if ((verOffset = nAgt.indexOf("OPR")) != -1) {
                browserName = "Opera";
            } else if ((verOffset = nAgt.indexOf("Edg")) != -1) {
                browserName = "Microsoft Edge";
            } else if ((verOffset = nAgt.indexOf("MSIE")) != -1) {
                browserName = "Microsoft Internet Explorer";
            } else if ((verOffset = nAgt.indexOf("Chrome")) != -1) {
                browserName = "Chrome";
            } else if ((verOffset = nAgt.indexOf("Safari")) != -1) {
                browserName = "Safari";
            } else if ((verOffset = nAgt.indexOf("Firefox")) != -1) {
                browserName = "Firefox";
            } else if ((nameOffset = nAgt.lastIndexOf(' ') + 1) < (verOffset = nAgt.lastIndexOf('/'))) {
                browserName = nAgt.substring(nameOffset, verOffset);
                    if (browserName.toLowerCase() == browserName.toUpperCase()) {
                        browserName = navigator.appName;
                    }
            }

            return browserName;
        }

        let browserName = getBrowserName();
        let OSName = getOSName();

        $.ajax({
            url: requestUrl,
            type: 'GET',
            success: function (json) {

                let country_name = json.country;
                if (country_name) {

                    $.ajax({
                        url: '{{route('customer.store_user_browser_data')}}',
                        type: 'POST',
                         data: {
                            country: country_name,
                            os: getOSName(),
                            browser: getBrowserName(),
                            _token: '{{ csrf_token() }}'
                        },
                        success: function (response) {

                        },
                        error: function (err) {
                            console.log("Request failed, error= " + err);
                        }
                    });
                }

            },
            error: function (err) {
                console.log("Request failed, error= " + err);
            }
        });
    });

    // ============================================
    // CUSTOM SIDEBAR TOGGLE - COMPLETE HIDE/SHOW
    // ============================================
    $(document).ready(function() {
        // Override AdminLTE default pushmenu behavior
        $('.nexus-sidebar-toggle').off('click'); // Remove AdminLTE default click handler

        // Add our custom toggle behavior
        $('.nexus-sidebar-toggle').on('click', function(e) {
            e.preventDefault();
            e.stopPropagation();

            const body = $('body');

            // Toggle between hidden and visible states
            if (body.hasClass('sidebar-hidden')) {
                // Show sidebar
                body.removeClass('sidebar-hidden').addClass('sidebar-visible');
                localStorage.setItem('nexus-sidebar-state', 'visible');
            } else {
                // Hide sidebar
                body.removeClass('sidebar-visible').addClass('sidebar-hidden');
                localStorage.setItem('nexus-sidebar-state', 'hidden');
            }
        });

        // Restore sidebar state from localStorage on page load
        const savedState = localStorage.getItem('nexus-sidebar-state');
        if (savedState === 'hidden') {
            $('body').addClass('sidebar-hidden');
        } else {
            $('body').addClass('sidebar-visible');
        }

        // Handle mobile responsiveness - auto-hide on small screens
        function handleResponsiveToggle() {
            if ($(window).width() <= 768) {
                // On mobile, always start with sidebar hidden
                $('body').removeClass('sidebar-visible').addClass('sidebar-hidden');
            }
        }

        // Call on page load and window resize
        handleResponsiveToggle();
        $(window).on('resize', handleResponsiveToggle);
    });
    </script>
</body>

</html>
