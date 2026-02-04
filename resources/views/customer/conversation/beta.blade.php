<!DOCTYPE html>
@php
$siteDirection = isset(json_decode(get_settings('local_setting'))->direction)
? json_decode(get_settings('local_setting'))->direction
: 'ltr';
@endphp
<html lang="en" dir="{{$siteDirection}}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <title>Nexus SMS - Conversation Manager</title>

    <!-- Beta Header -->
    <div style="position: fixed; top: 0; left: 0; right: 0; z-index: 1000; background: #1D2735; color: #ffffff; padding: 0.75rem 1rem; border-bottom: 1px solid #374151; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);">
        <div style="display: flex; align-items: center; justify-content: space-between; max-width: 100%;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <h1 style="font-size: 1.2rem; font-weight: 700; margin: 0; color: #ffffff;">Blueroots</h1>
            </div>
            <div style="display: flex; align-items: center; gap: 1rem;">
                <a href="{{ route('customer.campaign.index') }}" style="background: rgba(255, 255, 255, 0.1); color: #e5e7eb; padding: 0.4rem 0.8rem; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: 500; border: 1px solid rgba(255, 255, 255, 0.2); transition: all 0.2s ease;">
                    ← Back to Campaign
                </a>
            </div>
        </div>
    </div>

    <link rel="stylesheet" href="{{ asset('plugins/fontawesome-free/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/toastr/toastr.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/custom.css') }}">
    <link rel="stylesheet" href="{{asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css')}}">
    <link rel="stylesheet" href="{{asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css')}}">
    <link rel="stylesheet" href="{{asset('plugins/select2/css/select2.min.css')}}">
    <link rel="stylesheet" href="{{asset('plugins/daterangepicker/daterangepicker.css')}}">
    <link rel="stylesheet" href="{{ asset('css/chat.css') }}">
    <link href="{{asset('emoji/css/emoji.css')}}" rel="stylesheet">
    @if(get_settings('app_favicon'))
    <link rel="shortcut icon" href="{{ asset('uploads/'.get_settings('app_favicon')) }}" type="image/x-icon">
    @endif

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@500&family=Montserrat:wght@200&display=swap" rel="stylesheet">
</head>

<style>
/* ============================================
   UNIFIED DESIGN SYSTEM - MATCHING DASHBOARD
   ============================================ */

/* Root Variables - Consistent with Dashboard */
:root {
  /* Primary Brand Colors - BlueRoots Inspired */
  --brand-primary: #3b82f6;
  --brand-primary-dark: #2563eb;
  --brand-secondary: #f1f5f9;

  /* Semantic Colors */
  --success: #10b981;
  --warning: #f59e0b;
  --error: #ef4444;
  --info: #06b6d4;

  /* Neutral Palette */
  --background: #ffffff;
  --foreground: #0f172a;
  --muted: #f8fafc;
  --muted-foreground: #64748b;
  --border: #e2e8f0;
  --ring: #3b82f6;

  /* Shadow System */
  --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
  --shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1);
  --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
  --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);

  /* Border Radius */
  --radius: 0.5rem;
  --radius-lg: 0.75rem;
  --radius-xl: 1rem;

  /* Spacing Scale */
  --space-xs: 0.5rem;
  --space-sm: 0.75rem;
  --space-md: 1rem;
  --space-lg: 1.5rem;
  --space-xl: 2rem;
  --space-2xl: 3rem;
}

/* Full page layout without margins */
body {
    margin: 0;
    padding: 0;
    background: linear-gradient(135deg, var(--muted) 0%, var(--brand-secondary) 100%);
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
    text-rendering: optimizeLegibility;
    color: var(--foreground);
}

.scrollable-one{
    height: 100vh;
}

/* Removed chat-content-wrapper styling that was causing faded appearance */

.chat-main-content-section {
    display: flex;
    flex-direction: column;
    height: 100vh;
    border: 1px solid var(--border);
    padding: 0px;
}

.custom-chat-section-bg-color{
    background: #ffffff url('{{ asset('images/message-bg-img.jpg') }}');
    background-size: contain;
    background-position: center;
    background-repeat: repeat;
}

.custom-chat-section-bg-color::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(239, 234, 226, 0.7);
    z-index: 1;
    pointer-events: none;
}

.un-read-message-sec{
    position: relative;
}

.un-read-message-sec .filter-head-value{
    position: absolute;
    background-color: var(--brand-primary);
    padding: 0px 5px;
    top: -5px;
    font-size: 10px;
    border-radius: 50px;
    right: -5px;
    color: #fff;
}

.message-body-section .con-name{
    font-size: 13px;
}

.dlt-arcv-message-section{
    position: relative;
}

.dlt-arcv-message-section .filter-head-value{
    position: absolute;
    background-color: var(--brand-primary);
    color: #fff;
    padding: 0px 5px;
    top: -5px;
    font-size: 10px;
    border-radius: 50px;
    right: -5px;
}

.row.no-gutters .chat-bubble.chat-bubble--right{
    word-wrap: break-word;
    overflow-wrap: break-word;
    white-space: normal;
}

.attact-icon .choose_file {
    margin-right: 0px;
}

.emoji-picker-icon {
    margin-top: 5px !important;
    right: 60px !important;
}

/* Beta enhancements */
.beta-container {
    padding-top: 60px;
    height: 100vh;
    overflow: hidden;
    min-height: 600px; /* Ensure minimum height for zoom scenarios */
}

.beta-grid {
    display: grid;
    grid-template-columns: 350px 1fr 300px;
    height: calc(100vh - 60px);
    gap: 0;
    max-height: calc(100vh - 60px);
    min-height: calc(600px - 60px); /* Ensure minimum height for zoom scenarios */
}

.beta-sidebar-left {
    background: var(--muted);
    border-right: 1px solid var(--border);
    display: flex;
    flex-direction: column;
    overflow: hidden; /* Prevent content from overflowing when zoomed */
    min-height: 0; /* Allow flex children to shrink properly */
}

.beta-main-chat {
    background: var(--background);
    display: flex;
    flex-direction: column;
    height: 100%;
    max-height: calc(100vh - 60px);
}

.beta-sidebar-right {
    background: var(--muted);
    border-left: 1px solid var(--border);
    display: flex;
    flex-direction: column;
    overflow-y: auto;
}

/* Modern form controls */
.beta-form-control {
    width: 100%;
    padding: 0.75rem;
    border: 2px solid var(--border);
    border-radius: var(--radius-lg);
    font-size: 14px;
    background: var(--background);
    transition: all 0.2s ease;
}

.beta-form-control:focus {
    border-color: var(--brand-primary);
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    outline: none;
}

.beta-btn {
    background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-primary-dark) 100%);
    color: white;
    border: none;
    padding: 0.75rem 1rem;
    border-radius: var(--radius-lg);
    cursor: pointer;
    font-weight: 500;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    box-shadow: var(--shadow);
    transition: all 0.2s ease;
}

.beta-btn:hover {
    transform: translateY(-1px);
    box-shadow: var(--shadow-lg);
}

.beta-filter-btn {
    background: var(--brand-secondary);
    border: none;
    padding: 0.5rem;
    border-radius: var(--radius);
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 12px;
    transition: all 0.2s ease;
    color: var(--muted-foreground);
}

.beta-filter-btn:hover {
    background: var(--border);
}

/* Phone preview styles */
.phone-mockup {
    max-width: 200px;
    margin: 0 auto;
    background: #1f2937;
    border-radius: 20px;
    padding: 8px;
    box-shadow: 0 8px 16px rgba(0, 0, 0, 0.3);
}

.phone-screen {
    background: var(--background);
    border-radius: 16px;
    padding: 1rem 0.75rem;
    min-height: 300px;
    position: relative;
}

/* Responsive design */
@media (max-width: 1200px) {
    .beta-grid {
        grid-template-columns: 300px 1fr;
    }
    .beta-sidebar-right {
        display: none;
    }
}

@media (max-width: 768px) {
    .beta-grid {
        grid-template-columns: 1fr;
    }
    .beta-sidebar-left {
        display: none;
    }
}

/* Zoom-friendly adjustments */
@media (min-resolution: 150dpi), (-webkit-min-device-pixel-ratio: 1.5) {
    .beta-container {
        min-height: 700px;
    }
    .beta-grid {
        min-height: calc(700px - 60px);
    }
    #pagination-container {
        min-height: 70px;
        padding: 1rem;
    }
    .chat-header-top-content {
        max-height: 35% !important;
    }
}

/* Force pagination visibility at all zoom levels */
.beta-sidebar-left {
    position: relative;
}

#pagination-container {
    position: relative;
    z-index: 10;
    margin-top: auto;
}

/* iMessage-style bubble animations */
@keyframes bubbleIn {
    0% {
        opacity: 0;
        transform: scale(0.3) translateY(20px);
    }
    50% {
        transform: scale(1.05) translateY(-2px);
    }
    100% {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

@keyframes bubbleInFromLeft {
    0% {
        opacity: 0;
        transform: scale(0.3) translateX(-20px) translateY(10px);
    }
    50% {
        transform: scale(1.05) translateX(2px) translateY(-2px);
    }
    100% {
        opacity: 1;
        transform: scale(1) translateX(0) translateY(0);
    }
}

@keyframes bubbleInFromRight {
    0% {
        opacity: 0;
        transform: scale(0.3) translateX(20px) translateY(10px);
    }
    50% {
        transform: scale(1.05) translateX(-2px) translateY(-2px);
    }
    100% {
        opacity: 1;
        transform: scale(1) translateX(0) translateY(0);
    }
}

@keyframes typingIndicator {
    0% {
        opacity: 0.3;
        transform: scale(0.9);
    }
    50% {
        opacity: 1;
        transform: scale(1.1);
    }
    100% {
        opacity: 0.3;
        transform: scale(0.9);
    }
}

@keyframes sendingPulse {
    0% {
        box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.4);
    }
    70% {
        box-shadow: 0 0 0 10px rgba(59, 130, 246, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(59, 130, 246, 0);
    }
}

/* Message bubble classes */
.message-bubble {
    animation-duration: 0.4s;
    animation-timing-function: cubic-bezier(0.25, 0.46, 0.45, 0.94);
    animation-fill-mode: both;
    animation-iteration-count: 1; /* Ensure animations only run once */
}

.message-bubble.animate-in {
    animation-name: bubbleIn;
}

.message-bubble.animate-in-left {
    animation-name: bubbleInFromLeft;
}

.message-bubble.animate-in-right {
    animation-name: bubbleInFromRight;
}

.message-bubble.sending {
    animation: sendingPulse 1.5s infinite;
    opacity: 0.7;
}

.typing-indicator {
    animation: typingIndicator 1.4s infinite ease-in-out;
}

/* Smooth message container transitions */
.message-container {
    transition: all 0.3s ease;
}

.message-container.new-message {
    animation: slideInUp 0.5s ease-out;
}

/* Message bubble hover effects for interactivity */
.message-bubble:hover {
    transform: scale(1.02);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
    transition: all 0.2s ease;
}

.message-bubble.sending:hover {
    transform: scale(1.02);
}

@keyframes slideInUp {
    0% {
        opacity: 0;
        transform: translateY(30px);
    }
    100% {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>

<body>
    <div class="beta-container">
        <div class="beta-grid">
            <!-- Left Sidebar - Conversations -->
            <div class="beta-sidebar-left">
                <div class="chat-content-section" style="display: flex; flex-direction: column; height: 100%; min-height: 0; overflow: hidden;">
                    <div class="chat-header-top-content" style="padding: 1rem; flex-shrink: 0; overflow-y: auto; max-height: 40%;">
                        <div style="margin-bottom: 1rem;">
                            @if(auth('customer')->user()->type !='staff')
                            <button type="button" id="send-new-message-pop-up-button" class="btn btn-primary" style="width: 100%;" title="New Message">
                                <i class="fa fa-paper-plane"></i> New Message
                            </button>
                            @endif
                        </div>

                        @if(auth('customer')->user()->type!='staff')
                        <div style="margin-bottom: 1rem;">
                            <label style="display: block; margin-bottom: 0.75rem; font-weight: 600; color: #1f2937; font-size: 14px; letter-spacing: 0.025em;">
                                <i class="fa fa-bullhorn" style="color: #374151; margin-right: 0.5rem;"></i>
                                Campaign Filter
                            </label>
                            <div style="position: relative;">
                                <select class="form-control beta-campaign-dropdown" id="all_campaigns" style="
                                    width: 100%;
                                    padding: 1rem 1.25rem;
                                    background: white;
                                    border: 2px solid #e5e7eb;
                                    border-radius: 10px;
                                    font-size: 16px;
                                    font-weight: 600;
                                    color: #1f2937;
                                    cursor: pointer;
                                    transition: all 0.3s ease;
                                    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
                                    appearance: none;
                                    background-image: url('data:image/svg+xml;charset=US-ASCII,<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; viewBox=&quot;0 0 4 5&quot;><path fill=&quot;%23374151&quot; d=&quot;m0 0 2 2 2-2z&quot;/></svg>');
                                    background-repeat: no-repeat;
                                    background-position: right 1rem center;
                                    background-size: 1rem;
                                    padding-right: 3rem;
                                    min-height: 52px;
                                    line-height: 1.6;
                                    text-overflow: ellipsis;
                                ">
                                    <option value="all" style="padding: 0.75rem 1rem; font-size: 15px; font-weight: 500; color: #1f2937; background: white;">All Campaigns</option>
                                    @foreach($campaigns as $campaign)
                                        <option value="{{$campaign->id}}" style="padding: 0.75rem 1rem; font-size: 15px; font-weight: 500; color: #1f2937; background: white;">{{$campaign->title}}</option>
                                    @endforeach
                                </select>
                                <div style="
                                    position: absolute;
                                    top: 0;
                                    left: 0;
                                    right: 0;
                                    bottom: 0;
                                    background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(29, 78, 216, 0.1) 100%);
                                    border-radius: 10px;
                                    opacity: 0;
                                    transition: opacity 0.3s ease;
                                    pointer-events: none;
                                " class="beta-campaign-overlay"></div>
                            </div>
                        </div>
                        @endif

                        <div style="margin-bottom: 1rem;">
                            <label style="display: block; margin-bottom: 0.75rem; font-weight: 600; color: #1f2937; font-size: 14px; letter-spacing: 0.025em;">
                                <i class="fa fa-filter" style="color: #374151; margin-right: 0.5rem;"></i>
                                Conversation Filter
                            </label>
                            <div style="position: relative;">
                                <select class="form-control beta-filter-dropdown" id="conversation_filter" style="
                                    width: 100%;
                                    padding: 1rem 1.25rem;
                                    background: white;
                                    border: 2px solid #e5e7eb;
                                    border-radius: 10px;
                                    font-size: 16px;
                                    font-weight: 600;
                                    color: #1f2937;
                                    cursor: pointer;
                                    transition: all 0.3s ease;
                                    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
                                    appearance: none;
                                    background-image: url('data:image/svg+xml;charset=US-ASCII,<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; viewBox=&quot;0 0 4 5&quot;><path fill=&quot;%23374151&quot; d=&quot;m0 0 2 2 2-2z&quot;/></svg>');
                                    background-repeat: no-repeat;
                                    background-position: right 1rem center;
                                    background-size: 1rem;
                                    padding-right: 3rem;
                                    min-height: 52px;
                                    line-height: 1.6;
                                    text-overflow: ellipsis;
                                ">
                                    <option value="all" style="padding: 0.75rem 1rem; font-size: 15px; font-weight: 500; color: #1f2937; background: white;">All Conversations</option>
                                    <option value="responses" style="padding: 0.75rem 1rem; font-size: 15px; font-weight: 500; color: #1f2937; background: white;">Responses Only</option>
                                </select>
                            </div>
                        </div>

                        <div style="display: flex; gap: 0.5rem; margin-bottom: 1rem;">
                            <div class="un-read-message-sec">
                                <label class="custom-checkbox-icon beta-filter-btn" title="Unread">
                                    <input type="checkbox" class="d-none form-check-input" id="unreadStatus">
                                    <span class="filter-head-value total_unread">0</span>
                                    <i class="fas fa-envelope text-muted unread-icon"></i>
                                </label>
                            </div>

                            <div class="order-by-oldest-message-sec">
                                <label class="custom-checkbox-icon beta-filter-btn" title="Order By Oldest">
                                    <input type="checkbox" class="d-none form-check-input" id="orderByOldest">
                                    <i class="fas fa-sort-amount-up text-muted order-by-oldest-icon"></i>
                                </label>
                            </div>

                            <div class="dlt-arcv-message-section">
                                <button type="button" class="btn btn-dark btn-sm ml-2 inbox_messages beta-filter-btn">
                                    <i class="fa fa-archive" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        @if(auth('customer')->user()->type=='reseller')
                        <div style="margin-bottom: 1rem;">
                            <label style="display: block; margin-bottom: 0.75rem; font-weight: 600; color: #1f2937; font-size: 14px; letter-spacing: 0.025em;">
                                <i class="fa fa-users" style="color: #374151; margin-right: 0.5rem;"></i>
                                Staff Filter
                            </label>
                            <div style="position: relative;">
                                <select class="form-control choose_staff beta-staff-dropdown" style="
                                    width: 100%;
                                    padding: 1rem 1.25rem;
                                    background: white;
                                    border: 2px solid #e5e7eb;
                                    border-radius: 10px;
                                    font-size: 16px;
                                    font-weight: 600;
                                    color: #1f2937;
                                    cursor: pointer;
                                    transition: all 0.3s ease;
                                    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
                                    appearance: none;
                                    background-image: url('data:image/svg+xml;charset=US-ASCII,<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; viewBox=&quot;0 0 4 5&quot;><path fill=&quot;%23374151&quot; d=&quot;m0 0 2 2 2-2z&quot;/></svg>');
                                    background-repeat: no-repeat;
                                    background-position: right 1rem center;
                                    background-size: 1rem;
                                    padding-right: 3rem;
                                    min-height: 52px;
                                    line-height: 1.6;
                                    text-overflow: ellipsis;
                                ">
                                    <option value="all" style="padding: 0.75rem 1rem; font-size: 15px; font-weight: 500; color: #1f2937; background: white;">All Staff Members</option>
                                    @foreach($staffs as $staff)
                                        <option value="{{$staff->id}}" style="padding: 0.75rem 1rem; font-size: 15px; font-weight: 500; color: #1f2937; background: white;">{{$staff->email}}</option>
                                    @endforeach
                                </select>
                                <div style="
                                    position: absolute;
                                    top: 0;
                                    left: 0;
                                    right: 0;
                                    bottom: 0;
                                    background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(29, 78, 216, 0.1) 100%);
                                    border-radius: 10px;
                                    opacity: 0;
                                    transition: opacity 0.3s ease;
                                    pointer-events: none;
                                " class="beta-staff-overlay"></div>
                            </div>
                        </div>
                        @endif
                    </div>

                    <div style="flex: 1; overflow-y: auto; background: white; min-height: 100px; max-height: none;" id="all_chat_list">
                        <!-- Conversations loaded here -->
                    </div>

                    <!-- Pagination Controls -->
                    <div id="pagination-container" style="padding: 0.75rem 1rem; border-top: 2px solid #e5e7eb; background: #f8fafc; flex-shrink: 0; flex-basis: auto; min-height: 60px; box-shadow: 0 -2px 4px rgba(0, 0, 0, 0.05);">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 1rem;">
                            <div style="flex: 1; font-size: 12px; color: #6b7280;">
                                <span id="pagination-info">Page 1</span>
                            </div>
                            <div style="display: flex; gap: 0.5rem;">
                                <button id="prev-page-btn" onclick="goToPreviousPage()" disabled class="pagination-btn pagination-btn-secondary">
                                    <i class="fa fa-chevron-left"></i>
                                    <span>Previous</span>
                                </button>
                                <button id="next-page-btn" onclick="goToNextPage()" class="pagination-btn pagination-btn-primary">
                                    <span>Next</span>
                                    <i class="fa fa-chevron-right"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Chat Area -->
            <div class="beta-main-chat chat-main-content-section">
                <div class="chat-header" style="padding: 1rem; border-bottom: 1px solid #e5e7eb; background: #f8fafc; flex-shrink: 0;">
                    <div class="message-header-section">
                        <div style="text-align: center; color: #6b7280;">
                            <i class="fas fa-comments" style="font-size: 2rem; margin-bottom: 0.5rem; color: #374151;"></i>
                            <div style="font-weight: 600;">Select a conversation</div>
                            <div style="font-size: 14px; margin-top: 0.5rem;">Choose from your conversations on the left</div>
                        </div>
                    </div>
                </div>

                <div class="message-body-section" style="flex: 1; overflow-y: auto; position: relative; min-height: 0; background: #ffffff url('{{ asset('images/message-bg-img.jpg') }}'); background-size: contain; background-position: center; background-repeat: repeat;">
                    <div style="position: relative; z-index: 1; padding: 1rem; min-height: 100%;">
                        <div class="message-wrap" style="min-height: calc(100vh - 200px);">
                            <!-- Messages loaded here -->
                        </div>
                    </div>
                </div>

                <div class="footer-chat" style="padding: 1rem; border-top: 1px solid #e5e7eb; background: white; flex-shrink: 0; min-height: 100px;">
                    <!-- Message input loaded here -->
                </div>
            </div>

            <!-- Right Sidebar - Contact Info & Phone Preview -->
            <div class="beta-sidebar-right">
                <div style="padding: 1rem; border-bottom: 1px solid #e5e7eb; background: white;">
                    <h3 style="font-size: 1rem; font-weight: 700; color: #1f2937; margin: 0 0 0.5rem 0;">Contact Info</h3>
                    <div class="message-details-section" style="color: #6b7280; font-size: 14px;">
                        Select a conversation
                    </div>
                </div>

                <div style="padding: 1rem;">
                    <div style="background: white; border-radius: 12px; padding: 1rem; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
                        <h4 style="font-size: 1rem; font-weight: 600; color: #1f2937; margin: 0 0 1rem 0; text-align: center;">
                            📱 Preview
                        </h4>

                        <div class="phone-mockup">
                            <div class="phone-screen">
                                <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.25rem 0; border-bottom: 1px solid #e5e7eb; margin-bottom: 1rem; font-size: 10px; color: #374151;">
                                    <div>9:41 AM</div>
                                    <div style="display: flex; gap: 2px;">
                                        <div style="width: 4px; height: 4px; background: #374151; border-radius: 50%;"></div>
                                        <div style="width: 4px; height: 4px; background: #374151; border-radius: 50%;"></div>
                                        <div style="width: 4px; height: 4px; background: #374151; border-radius: 50%;"></div>
                                    </div>
                                    <div>100%</div>
                                </div>

                                <div id="phone_preview_content" style="display: flex; flex-direction: column; gap: 0.5rem;">
                                    <div style="background: #3b82f6; color: white; padding: 0.75rem; border-radius: 12px 12px 4px 12px; max-width: 80%; align-self: flex-end; font-size: 12px; line-height: 1.4;">
                                        Preview messages here
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div style="text-align: center; margin-top: 1rem; font-size: 12px; color: #6b7280;">
                            Live preview
                        </div>
                    </div>
                </div>

                <div style="padding: 1rem;">
                    <div style="background: white; border-radius: 8px; padding: 1rem; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
                        <div style="text-align: center;">
                            <div style="font-size: 1.5rem; font-weight: bold; color: #374151;" class="total_channel">0</div>
                            <div style="font-size: 12px; color: #6b7280;">Conversations</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<!-- Include all original chat JavaScript files -->
<script src="{{ asset('plugins/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('plugins/toastr/toastr.min.js') }}"></script>
<script src="{{ asset('plugins/select2/js/select2.full.min.js') }}"></script>
<script src="{{asset('plugins/daterangepicker/moment.min.js')}}"></script>
<script src="{{asset('plugins/daterangepicker/daterangepicker.js')}}"></script>
<script src="{{ asset('emoji/js/emoji.js') }}"></script>

<!-- Chat Beta JavaScript Implementation -->
<script>
// Chat variables
var total_unread = 0;
var total_channel = 0;
var current_page = 1;
var total_pages = 1;
var has_next_page = false;
var campaign_id = 'all';
var access_staff_view = '{{$access_staff_view}}';
var channel_id = '';
var selectedContactId = null;
var selectedContactPhone = null;

// Data from controller
var campaigns = @json($campaigns);
var staffs = @json($staffs);

$(document).ready(function() {
    // Initialize select2
    $('.select2').select2();

    // Load conversations on page load
    showConversationLoading();
    loadConversations();

    // Campaign dropdown change handler with enhanced UX
    $('#all_campaigns').on('change', function() {
        campaign_id = $(this).val();
        current_page = 1; // Reset to first page when campaign changes
        console.log('Campaign changed to:', campaign_id);

        // Add visual feedback to dropdown
        $(this).css({
            'border-color': '#374151',
            'box-shadow': '0 0 0 4px rgba(59, 130, 246, 0.15)',
            'background-color': '#f8fafc'
        });

        // Show loading animation immediately with campaign context
        var selectedCampaignText = $('#all_campaigns option:selected').text();
        showConversationLoading('Loading conversations for: ' + selectedCampaignText);

        loadConversations();

        // Reset dropdown styling after load
        setTimeout(() => {
            $(this).css({
                'border-color': '#e5e7eb',
                'box-shadow': '0 1px 3px rgba(0, 0, 0, 0.1)',
                'background-color': 'white'
            });
        }, 500);
    });

    // Unread filter handler
    $('#unreadStatus').on('change', function() {
        current_page = 1; // Reset to first page when filter changes
        showConversationLoading();
        loadConversations();
    });

    // Order by oldest handler
    $('#orderByOldest').on('change', function() {
        current_page = 1; // Reset to first page when filter changes
        showConversationLoading();
        loadConversations();
    });

    // Conversation filter handler (Responses Only)
    $('#conversation_filter').on('change', function() {
        current_page = 1; // Reset to first page when filter changes

        var filterValue = $(this).val();
        var filterText = filterValue === 'responses' ? 'conversations with responses' : 'all conversations';

        // Add visual feedback to filter dropdown
        $(this).css({
            'border-color': '#374151',
            'box-shadow': '0 0 0 4px rgba(59, 130, 246, 0.15)',
            'background-color': '#f8fafc'
        });

        showConversationLoading('Loading ' + filterText + '...');
        loadConversations();

        // Reset dropdown styling after load
        setTimeout(() => {
            $(this).css({
                'border-color': '#e5e7eb',
                'box-shadow': '0 1px 3px rgba(0, 0, 0, 0.1)',
                'background-color': 'white'
            });
        }, 500);
    });

    // Staff filter handler with enhanced UX
    $('.choose_staff').on('change', function() {
        current_page = 1; // Reset to first page when staff filter changes

        // Add visual feedback to staff dropdown
        $(this).css({
            'border-color': '#374151',
            'box-shadow': '0 0 0 4px rgba(59, 130, 246, 0.15)',
            'background-color': '#f8fafc'
        });

        // Show loading animation with staff context
        var selectedStaffText = $('.choose_staff option:selected').text();
        showConversationLoading('Loading conversations for: ' + selectedStaffText);

        loadConversations();

        // Reset staff dropdown styling after load
        setTimeout(() => {
            $(this).css({
                'border-color': '#e5e7eb',
                'box-shadow': '0 1px 3px rgba(0, 0, 0, 0.1)',
                'background-color': 'white'
            });
        }, 500);
    });

    // Archive toggle handler
    $('.inbox_messages').on('click', function() {
        current_page = 1; // Reset to first page when archive filter changes
        loadConversations();
    });

    // New message button handler
    $('#send-new-message-pop-up-button').on('click', function() {
        // TODO: Implement new message functionality
        alert('New message functionality will be implemented');
    });

    // ✅ FIXED: Enhanced WhatsApp-style messaging with typing protection
    window.lastTypingTime = 0;
    window.isUserTyping = false;

    setInterval(function() {
        // Only refresh if user is NOT actively typing (prevents input interruption)
        var timeSinceLastType = Date.now() - window.lastTypingTime;
        var isCurrentlyTyping = window.isUserTyping && timeSinceLastType < 2500;

        if (!isCurrentlyTyping) {
            // Always refresh conversation list to show new chats
            loadConversations();

            // For the currently selected conversation, check for new messages
            if(selectedContactPhone) {
                loadMessagesNonDisruptive(selectedContactPhone);
            }
        }
    }, 5000); // Changed from 3s to 5s to match other systems
});

// Show loading animation for conversations
function showConversationLoading(customMessage = null) {
    var loadingMessage = customMessage || 'Loading conversations...';
    $('#all_chat_list').html(
        '<div style="padding: 3rem 2rem; text-align: center;">' +
        '  <div style="display: inline-block; width: 40px; height: 40px; border: 3px solid #e5e7eb; border-radius: 50%; border-top-color: #3b82f6; animation: spin 1s ease-in-out infinite; margin-bottom: 1rem;"></div>' +
        '  <div style="color: #6b7280; font-size: 14px; font-weight: 500; max-width: 250px; line-height: 1.4;">' + loadingMessage + '</div>' +
        '</div>' +
        '<style>' +
        '@keyframes spin { to { transform: rotate(360deg); } }' +
        '</style>'
    );
}

// Show loading animation for main chat area when selecting conversation
function showChatLoading(contactName = null) {
    var loadingMessage = contactName ? 'Loading conversation with ' + contactName + '...' : 'Loading messages...';

    // Update the message body section with loading animation
    $('.message-body-section .message-wrap').html(
        '<div style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; min-height: 400px; text-align: center; padding: 2rem;">' +
        '  <div style="display: inline-block; width: 48px; height: 48px; border: 4px solid #e5e7eb; border-radius: 50%; border-top-color: #3b82f6; animation: spin 1s ease-in-out infinite; margin-bottom: 1.5rem;"></div>' +
        '  <div style="color: #6b7280; font-size: 16px; font-weight: 500; margin-bottom: 0.5rem;">' + loadingMessage + '</div>' +
        '  <div style="color: #9ca3af; font-size: 14px;">Please wait a moment...</div>' +
        '</div>' +
        '<style>' +
        '@keyframes spin { to { transform: rotate(360deg); } }' +
        '</style>'
    );

    // Clear the message input area during loading
    $('.footer-chat').html(
        '<div style="padding: 1.5rem; text-align: center; color: #9ca3af; font-size: 14px; background: #f8fafc; border-radius: 12px;">' +
        '  <i class="fa fa-clock-o" style="margin-right: 0.5rem;"></i>' +
        '  Loading conversation...' +
        '</div>'
    );
}

// Load conversations list
function loadConversations() {
    var unreadOnly = $('#unreadStatus').is(':checked');
    var orderByOldest = $('#orderByOldest').is(':checked');
    var staffId = $('.choose_staff').val();
    var conversationFilter = $('#conversation_filter').val();

    $.ajax({
        url: '{{ route("customer.chat.get.numbers") }}',
        type: 'GET',
        cache: false,
        data: {
            campaign_id: campaign_id,
            unread_only: unreadOnly ? 'true' : 'false',
            order_by_oldest: orderByOldest ? 'true' : 'false',
            staff_id: staffId,
            conversation_filter: conversationFilter,
            page: current_page,
            _t: Date.now()
        },
        success: function(response) {
            console.log('Conversations loaded:', response);

            if(response.status === 'success' && response.data && response.data.numbers) {
                displayConversations(response.data.numbers);
                updateCounters(response.data);
                updatePaginationControls(response.data);
            } else {
                $('#all_chat_list').html('<div style="padding: 2rem; text-align: center; color: #6b7280;">No conversations found for this campaign</div>');
                updatePaginationControls({page: 'end'});
            }
        },
        error: function(xhr, status, error) {
            console.error('Error loading conversations:', error);
            $('#all_chat_list').html('<div style="padding: 2rem; text-align: center; color: #ef4444;">Error loading conversations</div>');
        }
    });
}

// Display conversations in the sidebar
function displayConversations(conversations) {
    var html = '';

    if(conversations && conversations.length > 0) {
        conversations.forEach(function(contact) {
            // Use the correct field names from the API response
            var contactName = contact.full_name || contact.number || 'Unknown';
            var phoneNumber = contact.number || '';
            var lastMessage = contact.body || 'No messages';
            var unreadCount = contact.total_unread || contact.unread || 0;
            var contactId = contact.id || phoneNumber;
            var lastMessageTime = contact.createdAt || contact.created_at || '';

            var unreadBadge = unreadCount > 0 ?
                '<span style="background: #ef4444; color: white; padding: 0.25rem 0.5rem; border-radius: 12px; font-size: 12px; font-weight: 600;">' + unreadCount + '</span>' : '';

            // Clean up the contact name and phone for the onclick function
            var cleanContactName = (contactName || '').replace(/'/g, "\\'");
            var cleanPhoneNumber = (phoneNumber || '').replace(/'/g, "\\'");

            html += '<div class="conversation-item" data-contact-id="' + contactId + '" data-phone="' + phoneNumber + '" style="padding: 1rem; border-bottom: 1px solid #e5e7eb; cursor: pointer; transition: all 0.2s; background: white; border-left: 3px solid transparent;" onmouseover="this.style.background=\'#f8fafc\'; this.style.borderLeftColor=\'#374151\'" onmouseout="this.style.background=\'white\'; this.style.borderLeftColor=\'transparent\'" onclick="selectConversation(\'' + contactId + '\', \'' + cleanContactName + '\', \'' + cleanPhoneNumber + '\')">';
            html += '  <div style="display: flex; justify-content: space-between; align-items: center;">';
            html += '    <div style="flex: 1;">';
            html += '      <div style="font-weight: 600; color: #1f2937; font-size: 14px;">' + contactName + '</div>';
            html += '      <div style="color: #6b7280; font-size: 12px; margin-top: 0.25rem; max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">' + lastMessage + '</div>';
            html += '    </div>';
            html += '    <div style="text-align: right; margin-left: 0.5rem;">';
            html += '      ' + unreadBadge;
            html += '      <div style="color: #9ca3af; font-size: 11px; margin-top: 0.25rem;">' + lastMessageTime + '</div>';
            html += '    </div>';
            html += '  </div>';
            html += '</div>';
        });
    } else {
        html = '<div style="padding: 2rem; text-align: center; color: #6b7280;">No conversations found for this campaign</div>';
    }

    $('#all_chat_list').html(html);
}

// Select a conversation
function selectConversation(contactId, contactName, contactPhone) {
    selectedContactId = contactId;
    selectedContactPhone = contactPhone;

    // Show loading animation immediately
    showChatLoading(contactName);

    // Update contact info
    $('.message-details-section').html(
        '<div style="font-weight: 600; color: #1f2937;">' + contactName + '</div>' +
        '<div style="color: #6b7280; font-size: 12px; margin-top: 0.25rem;">' + contactPhone + '</div>' +
        '<div style="margin-top: 0.5rem; padding: 0.5rem; background: #f3f4f6; border-radius: 6px; font-size: 12px;">' +
        'Campaign: ' + (campaign_id === 'all' ? 'All Campaigns' : $('#all_campaigns option:selected').text()) +
        '</div>'
    );

    // Update chat header with placeholder button (will update after checking status)
    $('.message-header-section').html(
        '<div style="display: flex; align-items: center; justify-content: space-between; width: 100%;">' +
        '  <div style="display: flex; align-items: center; gap: 1rem;">' +
        '    <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">' + contactName.charAt(0).toUpperCase() + '</div>' +
        '    <div>' +
        '      <div style="font-weight: 600; color: #1f2937;">' + contactName + '</div>' +
        '      <div style="color: #6b7280; font-size: 14px;">' + contactPhone + '</div>' +
        '    </div>' +
        '  </div>' +
        '  <div id="opt-out-button-container">' +
        '    <button disabled style="padding: 0.5rem 1rem; background: #e5e7eb; color: #9ca3af; border: none; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: not-allowed; display: flex; align-items: center; gap: 0.5rem;">' +
        '      <i class="fa fa-spinner fa-spin"></i> Checking...' +
        '    </button>' +
        '  </div>' +
        '</div>'
    );

    // Check opt-out status
    checkOptOutStatus(contactPhone);

    // Highlight selected conversation immediately
    $('.conversation-item').css({
        'background': 'white',
        'border-left': '3px solid transparent'
    });
    $('[data-contact-id="' + contactId + '"]').css({
        'background': '#eff6ff',
        'border-left': '3px solid #374151'
    });

    // Load messages for this conversation (loading animation will be replaced when this completes)
    loadMessages(contactPhone);
}

// Load messages for a conversation
function loadMessages(contactPhone) {
    var startTime = Date.now();

    $.ajax({
        url: '{{ route("customer.chat.get.data") }}',
        type: 'GET',
        cache: false,
        data: {
            number: contactPhone,
            chats: 1,  // Page number, starting from 1
            _t: Date.now()
        },
        success: function(response) {
            console.log('Messages loaded:', response);

            // Ensure loading animation shows for at least 300ms for better UX
            var elapsedTime = Date.now() - startTime;
            var delay = Math.max(0, 300 - elapsedTime);

            setTimeout(function() {
                if(response.status === 'success' && response.data && response.data.messages) {
                    displayMessages(response.data.messages, false, true); // Initial load with animation
                    setupMessageInput(contactPhone);
                }
            }, delay);
        },
        error: function(xhr, status, error) {
            console.error('Error loading messages:', error);
            $('.message-wrap').html(
                '<div style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; min-height: 400px; text-align: center; padding: 2rem;">' +
                '  <div style="width: 48px; height: 48px; background: #fee2e2; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-bottom: 1.5rem;">' +
                '    <i class="fa fa-exclamation-triangle" style="color: #ef4444; font-size: 20px;"></i>' +
                '  </div>' +
                '  <div style="color: #ef4444; font-size: 16px; font-weight: 500; margin-bottom: 0.5rem;">Error loading messages</div>' +
                '  <div style="color: #9ca3af; font-size: 14px;">Please try selecting the conversation again</div>' +
                '</div>'
            );
            // Also clear the message input on error
            $('.footer-chat').html(
                '<div style="padding: 1.5rem; text-align: center; color: #9ca3af; font-size: 14px; background: #f8fafc; border-radius: 12px;">' +
                '  <i class="fa fa-exclamation-triangle" style="margin-right: 0.5rem; color: #ef4444;"></i>' +
                '  Unable to load conversation' +
                '</div>'
            );
        }
    });
}

// ✅ FIXED: Load messages without disrupting typing (enhanced preservation)
function loadMessagesNonDisruptive(contactPhone) {
    // Skip if user typed recently (1-second protection window)
    var timeSinceLastType = Date.now() - window.lastTypingTime;
    if(window.isUserTyping && timeSinceLastType < 1000) {
        console.log('Skipping message refresh - user is actively typing');
        return;
    }

    // Enhanced state preservation
    var currentMessage = $('#message-input').val() || '';
    var messageInput = $('#message-input')[0];
    var cursorPosition = messageInput ? messageInput.selectionStart : 0;
    var wasTyping = window.isUserTyping;
    var hadFocus = messageInput && messageInput === document.activeElement;

    $.ajax({
        url: '{{ route("customer.chat.get.data") }}',
        type: 'GET',
        cache: false,
        data: {
            number: contactPhone,
            chats: 1,
            _t: Date.now()
        },
        success: function(response) {
            if(response.status === 'success' && response.data && response.data.messages) {
                // Only update messages area, completely preserve input state
                displayMessages(response.data.messages, true, false); // No animation for updates

                // Complete input state restoration with safety checks
                setTimeout(function() {
                    var inputElement = $('#message-input')[0];
                    if(inputElement && (currentMessage || wasTyping || hadFocus)) {
                        // Only restore if input value actually changed (safety check)
                        if(inputElement.value !== currentMessage) {
                            inputElement.value = currentMessage;
                        }

                        // Restore cursor position safely
                        try {
                            if(cursorPosition <= currentMessage.length) {
                                inputElement.setSelectionRange(cursorPosition, cursorPosition);
                            }
                        } catch(e) {
                            // Ignore cursor restoration errors
                        }

                        // Restore focus if user had focus
                        if(hadFocus) {
                            inputElement.focus();
                        }

                        // Restore typing state
                        if(wasTyping) {
                            window.isUserTyping = wasTyping;
                        }
                    }
                }, 50); // Small delay for DOM stability
            }
        },
        error: function(xhr, status, error) {
            console.error('Error loading messages non-disruptive:', error);
        }
    });
}

// Display messages in the chat area
function displayMessages(messages, preserveScroll = false, animateNew = false) {
    var html = '';
    var messageBody = $('.message-body-section')[0];
    var currentScrollTop = 0;
    var currentScrollHeight = 0;
    var wasAtBottom = false;

    // Store current scroll position if preserveScroll is true
    if(preserveScroll && messageBody) {
        currentScrollTop = messageBody.scrollTop;
        currentScrollHeight = messageBody.scrollHeight;
        // Check if user was at the bottom (within 50px tolerance)
        wasAtBottom = (messageBody.scrollTop + messageBody.clientHeight >= messageBody.scrollHeight - 50);
    }

    if(messages && messages.length > 0) {
        // Sort messages chronologically by created_at timestamp (oldest first)
        var sortedMessages = messages.slice().sort(function(a, b) {
            return new Date(a.created_at).getTime() - new Date(b.created_at).getTime();
        });

        sortedMessages.forEach(function(message) {
            // Determine if message is outbound or inbound based on the data structure
            var isOutbound = message.type === 'sent' || message.direction === 'outbound';
            var messageText = message.body || message.message || message.message_text || '';

            // Format timestamp like original chat - clean and readable
            var messageTime = '';
            if(message.created_at || message.updated_at) {
                var timestamp = message.created_at || message.updated_at;
                messageTime = (new Date(timestamp)).toLocaleString(undefined, {
                    year: 'numeric',
                    month: 'short',
                    day: '2-digit',
                    hour: '2-digit',
                    minute: '2-digit'
                });
            }

            var alignment = isOutbound ? 'flex-end' : 'flex-start';
            var bgColor = isOutbound ? '#3b82f6' : '#000000';
            var textColor = isOutbound ? 'white' : 'white';
            var borderRadius = isOutbound ? '18px 18px 4px 18px' : '18px 18px 18px 4px';

            // Only add animation classes if animateNew is true
            var animationClass = '';
            if(animateNew) {
                animationClass = isOutbound ? 'animate-in-right' : 'animate-in-left';
            }

            html += '<div class="message-container" style="display: flex; justify-content: ' + alignment + '; margin-bottom: 1rem; padding: 0 1rem;">';
            html += '  <div class="message-bubble ' + animationClass + '" style="max-width: 70%; min-width: 100px; padding: 0.75rem 1rem; border-radius: ' + borderRadius + '; background: ' + bgColor + '; color: ' + textColor + '; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);">';
            // Render message body as HTML to support MMS images and formatted text
            var messageContent = messageText || 'No content';
            html += '    <div style="line-height: 1.4; word-wrap: break-word;">' + messageContent + '</div>';
            if(messageTime) {
                html += '    <div style="font-size: 11px; opacity: 0.7; margin-top: 0.5rem;">' + messageTime + '</div>';
            }
            html += '  </div>';
            html += '</div>';
        });
    } else {
        html = '<div style="padding: 4rem 2rem; text-align: center; color: #6b7280;">';
        html += '  <div style="font-size: 3rem; margin-bottom: 1rem;">💬</div>';
        html += '  <div style="font-weight: 600; margin-bottom: 0.5rem;">No messages yet</div>';
        html += '  <div style="font-size: 14px;">Start the conversation by sending a message below</div>';
        html += '</div>';
    }

    $('.message-wrap').html(html);

    // Clean up any animation classes after animations complete to prevent loops
    setTimeout(() => {
        $('.message-bubble').removeClass('animate-in animate-in-left animate-in-right');
    }, 500);

    // Handle scrolling based on context
    if(messageBody) {
        if(preserveScroll) {
            // If preserving scroll, only scroll to bottom if user was already at bottom or if new content height suggests new messages
            var newScrollHeight = messageBody.scrollHeight;
            if(wasAtBottom || newScrollHeight > currentScrollHeight) {
                // Scroll to bottom for new messages or if user was at bottom
                messageBody.scrollTop = messageBody.scrollHeight;
            } else {
                // Preserve the relative scroll position
                var heightDifference = newScrollHeight - currentScrollHeight;
                messageBody.scrollTop = currentScrollTop + heightDifference;
            }
        } else {
            // Default behavior: scroll to bottom (for initial load and sent messages)
            messageBody.scrollTop = messageBody.scrollHeight;
        }
    }
}

// Setup message input form
function setupMessageInput(contactPhone) {
    var fromNumberOptions = '';
    @if(isset($numbers) && count($numbers) > 0)
        @foreach($numbers as $number)
            fromNumberOptions += '<option value="{{ $number->number }}">{{ $number->number }}</option>';
        @endforeach
    @endif

    var inputHtml = '<div style="background: white; border-radius: 16px; border: 1px solid #e5e7eb; padding: 1.25rem; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);">' +
        '<div style="display: grid; grid-template-columns: 180px 1fr auto; gap: 1rem; align-items: end;">' +
        '  <div>' +
        '    <label style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #1f2937; font-size: 13px;"><i class="fa fa-phone" style="color: #374151; margin-right: 0.5rem;"></i>From</label>' +
        '    <select id="from-number-select" style="' +
        '      width: 100%; ' +
        '      height: 50px; ' +
        '      padding: 0 1rem; ' +
        '      background: white; ' +
        '      border: 2px solid #e5e7eb; ' +
        '      border-radius: 10px; ' +
        '      font-size: 14px; ' +
        '      font-weight: 500; ' +
        '      color: #1f2937; ' +
        '      cursor: pointer; ' +
        '      transition: all 0.3s ease; ' +
        '      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); ' +
        '      appearance: none; ' +
        '      background-image: url(\\\'data:image/svg+xml;charset=US-ASCII,<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; viewBox=&quot;0 0 4 5&quot;><path fill=&quot;%233b82f6&quot; d=&quot;m0 0 2 2 2-2z&quot;/></svg>\\\'); ' +
        '      background-repeat: no-repeat; ' +
        '      background-position: right 0.75rem center; ' +
        '      background-size: 0.875rem; ' +
        '      padding-right: 2.5rem; ' +
        '    " onfocus="this.style.borderColor=\'#374151\'; this.style.boxShadow=\'0 0 0 3px rgba(55, 65, 81, 0.1)\'" onblur="this.style.borderColor=\'#e5e7eb\'; this.style.boxShadow=\'0 1px 3px rgba(0, 0, 0, 0.1)\'">' +
        '      ' + fromNumberOptions +
        '    </select>' +
        '  </div>' +
        '  <div>' +
        '    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">' +
        '      <label style="margin: 0; font-weight: 600; color: #1f2937; font-size: 13px;"><i class="fa fa-comment" style="color: #374151; margin-right: 0.5rem;"></i>Message</label>' +
        '      <button type="button" id="quick-response-btn" class="quick-response-trigger" style="' +
        '        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); ' +
        '        color: white; ' +
        '        border: none; ' +
        '        padding: 0.375rem 0.75rem; ' +
        '        border-radius: 6px; ' +
        '        cursor: pointer; ' +
        '        font-weight: 500; ' +
        '        font-size: 12px; ' +
        '        transition: all 0.2s ease; ' +
        '        box-shadow: 0 2px 4px rgba(245, 158, 11, 0.3); ' +
        '        display: flex; ' +
        '        align-items: center; ' +
        '        gap: 0.375rem; ' +
        '      " onmouseover="this.style.transform=\'translateY(-1px)\'; this.style.boxShadow=\'0 4px 8px rgba(245, 158, 11, 0.4)\'" onmouseout="this.style.transform=\'translateY(0)\'; this.style.boxShadow=\'0 2px 4px rgba(245, 158, 11, 0.3)\'">' +
        '        <i class="fa fa-bolt"></i>' +
        '        <span>Quick Response</span>' +
        '      </button>' +
        '    </div>' +
        '    <textarea id="message-input" placeholder="Type your message here..." style="' +
        '      width: 100%; ' +
        '      height: 50px; ' +
        '      padding: 0.75rem 1rem; ' +
        '      border: 2px solid #e5e7eb; ' +
        '      border-radius: 10px; ' +
        '      resize: none; ' +
        '      font-size: 14px; ' +
        '      font-weight: 400; ' +
        '      color: #1f2937; ' +
        '      line-height: 1.4; ' +
        '      outline: none; ' +
        '      transition: all 0.3s ease; ' +
        '      font-family: inherit; ' +
        '      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); ' +
        '      vertical-align: top; ' +
        '    " rows="1" onfocus="this.style.borderColor=\'#374151\'; this.style.boxShadow=\'0 0 0 3px rgba(55, 65, 81, 0.1)\'" onblur="this.style.borderColor=\'#e5e7eb\'; this.style.boxShadow=\'0 1px 3px rgba(0, 0, 0, 0.1)\'"></textarea>' +
        '  </div>' +
        '  <div>' +
        '    <button onclick="sendMessage(\'' + contactPhone + '\')" style="' +
        '      background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); ' +
        '      color: white; ' +
        '      border: none; ' +
        '      height: 50px; ' +
        '      padding: 0 1.5rem; ' +
        '      border-radius: 10px; ' +
        '      cursor: pointer; ' +
        '      font-weight: 600; ' +
        '      font-size: 14px; ' +
        '      transition: all 0.3s ease; ' +
        '      box-shadow: 0 3px 6px rgba(59, 130, 246, 0.3); ' +
        '      display: flex; ' +
        '      align-items: center; ' +
        '      gap: 0.5rem; ' +
        '      white-space: nowrap; ' +
        '    " onmouseover="this.style.transform=\'translateY(-2px)\'; this.style.boxShadow=\'0 6px 12px rgba(59, 130, 246, 0.4)\'" onmouseout="this.style.transform=\'translateY(0)\'; this.style.boxShadow=\'0 3px 6px rgba(59, 130, 246, 0.3)\'">' +
        '      <i class="fa fa-paper-plane"></i>' +
        '      <span>Send</span>' +
        '    </button>' +
        '  </div>' +
        '</div>' +
        '</div>';

    $('.footer-chat').html(inputHtml);

    // ✅ FIXED: Enhanced input handling to prevent event conflicts
    $('#message-input').off('input').on('input', function(e) {
        // Prevent event propagation to avoid conflicts
        e.stopPropagation();

        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';

        // Enhanced typing activity tracking with better timing
        window.lastTypingTime = Date.now();
        window.isUserTyping = true;

        // Stop typing indicator after 2.5 seconds (reduced from 3)
        clearTimeout(window.typingTimeout);
        window.typingTimeout = setTimeout(function() {
            window.isUserTyping = false;
        }, 2500);

        // Debounced phone preview update (prevents rapid updates)
        clearTimeout(window.previewTimeout);
        window.previewTimeout = setTimeout(function() {
            var message = $('#message-input').val();
            if(message && message.trim()) {
                $('#phone_preview_content').html(
                    '<div style="background: #3b82f6; color: white; padding: 0.75rem; border-radius: 12px 12px 4px 12px; max-width: 80%; align-self: flex-end; font-size: 12px; line-height: 1.4;">' +
                    message +
                    '</div>'
                );
            } else {
                $('#phone_preview_content').html(
                    '<div style="background: #3b82f6; color: white; padding: 0.75rem; border-radius: 12px 12px 4px 12px; max-width: 80%; align-self: flex-end; font-size: 12px; line-height: 1.4;">' +
                    'Preview messages here' +
                    '</div>'
                );
            }
        }, 100); // 100ms debounce delay
    });

    // Send on Enter (Shift+Enter for new line)
    $('#message-input').on('keypress', function(e) {
        if(e.which === 13 && !e.shiftKey) {
            e.preventDefault();
            sendMessage(contactPhone);
        }
    });
}

// Send a message
function sendMessage(contactPhone) {
    var message = $('#message-input').val().trim();
    var fromNumber = $('#from-number-select').val();

    if(!message) {
        alert('Please enter a message');
        return;
    }

    if(!fromNumber) {
        alert('Please select a from number');
        return;
    }

    // Show immediate sending animation
    showSendingMessage(message);

    // Clear input immediately for better UX
    $('#message-input').val('');
    $('#message-input').trigger('input'); // Reset preview

    $.ajax({
        url: '{{ route("customer.chat.pop.up.message.send") }}',
        type: 'POST',
        data: {
            _token: '{{ csrf_token() }}',
            send_type: 'number',
            from_number: [JSON.stringify({number: fromNumber, type: 'from'})],
            to_numbers: contactPhone,
            message_body: message,
            from_selected_type: 'sms'
        },
        success: function(response) {
            console.log('Message sent:', response);

            if(response.status === 'success') {
                // Remove the temporary sending message
                removeSendingMessage();

                // Force immediate refresh - bypass typing protection
                setTimeout(() => {
                    loadMessages(contactPhone);
                }, 100);

                // Refresh conversation list to update last message
                loadConversations();
            } else {
                // Remove sending message and show error
                removeSendingMessage();
                setTimeout(() => {
                    alert('Failed to send message: ' + (response.message || 'Unknown error'));
                }, 200);
            }
        },
        error: function(xhr, status, error) {
            console.error('Error sending message:', error);
            // Remove sending message and show error
            removeSendingMessage();
            setTimeout(() => {
                alert('Error sending message');
            }, 200);
        }
    });
}

// Show immediate sending message animation
function showSendingMessage(messageText) {
    var messageBody = $('.message-body-section')[0];
    var wasAtBottom = false;

    if(messageBody) {
        wasAtBottom = (messageBody.scrollTop + messageBody.clientHeight >= messageBody.scrollHeight - 50);
    }

    var sendingHtml = '<div class="message-container sending-message" style="display: flex; justify-content: flex-end; margin-bottom: 1rem; padding: 0 1rem;">';
    sendingHtml += '  <div class="message-bubble sending animate-in-right" style="max-width: 70%; min-width: 100px; padding: 0.75rem 1rem; border-radius: 18px 18px 4px 18px; background: #3b82f6; color: white; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);">';
    sendingHtml += '    <div style="line-height: 1.4; word-wrap: break-word;">' + messageText + '</div>';
    sendingHtml += '    <div style="font-size: 11px; opacity: 0.7; margin-top: 0.5rem;">Sending...</div>';
    sendingHtml += '  </div>';
    sendingHtml += '</div>';

    $('.message-wrap').append(sendingHtml);

    // Scroll to bottom if user was already at bottom
    if(messageBody && wasAtBottom) {
        setTimeout(() => {
            messageBody.scrollTop = messageBody.scrollHeight;
        }, 100);
    }
}

// Remove sending message animation
function removeSendingMessage() {
    $('.sending-message').fadeOut(200, function() {
        $(this).remove();
    });
}

// Show typing indicator for incoming messages
function showTypingIndicator() {
    // Remove any existing typing indicator
    $('.typing-indicator-container').remove();

    var typingHtml = '<div class="message-container typing-indicator-container" style="display: flex; justify-content: flex-start; margin-bottom: 1rem; padding: 0 1rem;">';
    typingHtml += '  <div class="message-bubble animate-in-left" style="max-width: 70px; padding: 0.75rem 1rem; border-radius: 18px 18px 18px 4px; background: #f3f4f6; color: #6b7280;">';
    typingHtml += '    <div style="display: flex; gap: 4px; align-items: center; justify-content: center;">';
    typingHtml += '      <div class="typing-indicator" style="width: 8px; height: 8px; border-radius: 50%; background: #6b7280;"></div>';
    typingHtml += '      <div class="typing-indicator" style="width: 8px; height: 8px; border-radius: 50%; background: #6b7280; animation-delay: 0.2s;"></div>';
    typingHtml += '      <div class="typing-indicator" style="width: 8px; height: 8px; border-radius: 50%; background: #6b7280; animation-delay: 0.4s;"></div>';
    typingHtml += '    </div>';
    typingHtml += '  </div>';
    typingHtml += '</div>';

    $('.message-wrap').append(typingHtml);

    // Auto-scroll to show typing indicator
    var messageBody = $('.message-body-section')[0];
    if(messageBody) {
        setTimeout(() => {
            messageBody.scrollTop = messageBody.scrollHeight;
        }, 100);
    }
}

// Remove typing indicator
function removeTypingIndicator() {
    $('.typing-indicator-container').fadeOut(150, function() {
        $(this).remove();
    });
}

// Update counters
function updateCounters(data) {
    if(data && data.numbers) {
        // Calculate total unread messages
        var totalUnread = 0;
        var currentPageConversations = data.numbers.length;

        data.numbers.forEach(function(contact) {
            totalUnread += (contact.total_unread || contact.unread || 0);
        });

        // Use exact total count from API response if available
        var displayCount;
        if(data.total_conversations !== undefined) {
            // We have the exact total count from the API
            displayCount = data.total_conversations;
        } else {
            // Fallback to estimation logic (shouldn't happen with updated API)
            var hasMorePages = (data.page && data.page !== 'end');

            if(current_page === 1) {
                displayCount = hasMorePages ? currentPageConversations + '+' : currentPageConversations;
            } else {
                var estimatedTotal = (current_page - 1) * 10 + currentPageConversations;
                displayCount = hasMorePages ? estimatedTotal + '+' : estimatedTotal;
            }
        }

        $('.total_unread').text(totalUnread);
        $('.total_channel').text(displayCount);
        total_unread = totalUnread;
        total_channel = data.total_conversations || currentPageConversations;

        console.log('Counter update:', {
            page: current_page,
            conversations: currentPageConversations,
            totalFromAPI: data.total_conversations,
            displayCount: displayCount
        });
    }
}

// Update pagination controls
function updatePaginationControls(data) {
    // Update pagination state
    if(data && data.page && data.page !== 'end') {
        has_next_page = true;
    } else {
        has_next_page = false;
    }

    // Update pagination info
    var pageInfo = 'Page ' + current_page;
    if(has_next_page) {
        pageInfo += ' of many';
    } else {
        // On last page, we can show a more accurate count estimate
        var totalEstimate = (current_page - 1) * 10 + (data && data.numbers ? data.numbers.length : 0);
        pageInfo += ' (≈' + totalEstimate + ' total)';
    }
    $('#pagination-info').text(pageInfo);

    // Update Previous button
    var prevBtn = $('#prev-page-btn');
    if(current_page <= 1) {
        prevBtn.prop('disabled', true);
    } else {
        prevBtn.prop('disabled', false);
    }

    // Update Next button
    var nextBtn = $('#next-page-btn');
    if(!has_next_page) {
        nextBtn.prop('disabled', true);
    } else {
        nextBtn.prop('disabled', false);
    }
}

// Go to previous page
function goToPreviousPage() {
    if(current_page > 1) {
        current_page--;
        showConversationLoading('Loading page ' + current_page + '...');
        loadConversations();
    }
}

// Go to next page
function goToNextPage() {
    if(has_next_page) {
        current_page++;
        showConversationLoading('Loading page ' + current_page + '...');
        loadConversations();
    }
}

// ============================================
// QUICK RESPONSE MODAL FUNCTIONS
// ============================================

// Delegated event handler for quick response button (since it's created dynamically)
$(document).on('click', '#quick-response-btn, .quick-response-trigger', function(e) {
    e.preventDefault();
    e.stopPropagation();
    openQuickResponseModal();
});

// Delegated event handler for insert response buttons
$(document).on('click', '.insert-response-btn', function(e) {
    e.preventDefault();
    e.stopPropagation();
    const content = $(this).data('content');
    insertQuickResponse(content);
});

function openQuickResponseModal() {
    // Show loading in modal
    $('#quick-response-list').html('<div style="text-align: center; padding: 2rem; color: #64748b;"><i class="fas fa-spinner fa-spin" style="font-size: 2rem; margin-bottom: 0.5rem;"></i><div>Loading responses...</div></div>');

    // Open modal
    $('#quickResponseModal').modal('show');

    // Load response scripts
    $.ajax({
        url: '{{url("response-scripts")}}',
        method: 'GET',
        success: function(html) {
            // Parse HTML to extract response scripts data
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const responseCards = doc.querySelectorAll('.response-card');

            if(responseCards.length === 0) {
                const manageUrl = '{{route("customer.response.scripts.index")}}';
                $('#quick-response-list').html(
                    '<div style="text-align: center; padding: 3rem; color: #64748b;">' +
                    '<i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>' +
                    '<div style="font-size: 1.125rem; font-weight: 500; margin-bottom: 0.5rem;">No Quick Responses</div>' +
                    '<div style="font-size: 0.875rem;">Create response templates in <a href="' + manageUrl + '" target="_blank" style="color: #3b82f6; text-decoration: underline;">Response Scripts</a></div>' +
                    '</div>'
                );
                return;
            }

            let responsesHTML = '';
            responseCards.forEach(card => {
                const id = card.getAttribute('data-response-id');
                const title = card.querySelector('.response-card-title span')?.textContent || 'Untitled';
                const content = card.querySelector('.response-card-content')?.textContent || '';
                const groupBadge = card.querySelector('.badge-group');
                const groupName = groupBadge ? groupBadge.textContent.trim() : null;
                const groupIcon = groupBadge ? groupBadge.querySelector('i')?.className : 'fas fa-folder';

                responsesHTML +=
                    '<div class="quick-response-item" style="' +
                    '  padding: 1rem; ' +
                    '  border: 1px solid #e5e7eb; ' +
                    '  border-radius: 8px; ' +
                    '  transition: all 0.2s ease; ' +
                    '  background: white; ' +
                    '">' +
                    '  <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.5rem;">' +
                    '    <div style="font-weight: 600; color: #1f2937; font-size: 14px;">' + escapeHtml(title) + '</div>' +
                    (groupName ? '    <div style="background: #f1f5f9; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 11px; color: #64748b;"><i class="' + groupIcon + '" style="margin-right: 0.25rem;"></i>' + escapeHtml(groupName) + '</div>' : '') +
                    '  </div>' +
                    '  <div style="color: #64748b; font-size: 13px; line-height: 1.4; margin-bottom: 0.75rem;">' + escapeHtml(content) + '</div>' +
                    '  <button class="insert-response-btn" data-content="' + escapeHtml(content) + '" style="' +
                    '    padding: 0.375rem 0.75rem; ' +
                    '    background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); ' +
                    '    color: white; ' +
                    '    border: none; ' +
                    '    border-radius: 6px; ' +
                    '    font-size: 12px; ' +
                    '    font-weight: 500; ' +
                    '    cursor: pointer; ' +
                    '    transition: all 0.2s ease; ' +
                    '    display: inline-flex; ' +
                    '    align-items: center; ' +
                    '  " onmouseover="this.style.transform=\'translateY(-1px)\'; this.style.boxShadow=\'0 2px 8px rgba(59, 130, 246, 0.3)\'" onmouseout="this.style.transform=\'translateY(0)\'; this.style.boxShadow=\'none\'">' +
                    '    <i class="fa fa-plus-circle" style="margin-right: 0.375rem;"></i>Add to Message' +
                    '  </button>' +
                    '</div>';
            });

            $('#quick-response-list').html(responsesHTML);
        },
        error: function(xhr) {
            console.error('Error loading responses:', xhr);
            $('#quick-response-list').html(
                '<div style="text-align: center; padding: 2rem; color: #ef4444;">' +
                '<i class="fas fa-exclamation-circle" style="font-size: 2rem; margin-bottom: 0.5rem;"></i>' +
                '<div>Error loading responses</div>' +
                '</div>'
            );
        }
    });
}

function insertQuickResponse(content) {
    // Get current message input value
    const currentMessage = $('#message-input').val();

    // If there's existing text, add a space before inserting
    const newMessage = currentMessage ? currentMessage + '\n\n' + content : content;

    // Insert into message input
    $('#message-input').val(newMessage);

    // Trigger input event to resize textarea
    $('#message-input').trigger('input');

    // Close modal
    $('#quickResponseModal').modal('hide');

    // Focus on message input
    $('#message-input').focus();

    // Show success message
    toastr.success('Quick response added to message');
}

// ============================================
// OPT-OUT FUNCTIONALITY
// ============================================

function optOutContact(phoneNumber) {
    if (!phoneNumber) {
        toastr.error('Phone number is required');
        return;
    }

    // Set phone number in modal
    $('#opt-out-phone-number').text(phoneNumber);

    // Store phone number for confirmation
    $('#confirmOptOutBtn').data('phone', phoneNumber);

    // Show confirmation modal
    $('#optOutConfirmModal').modal('show');
}

function confirmOptOut() {
    const phoneNumber = $('#confirmOptOutBtn').data('phone');

    // Close modal
    $('#optOutConfirmModal').modal('hide');

    // Show loading
    toastr.info('Adding contact to opt-out group...');

    $.ajax({
        url: '{{route("customer.chat.opt.out")}}',
        method: 'POST',
        data: {
            phone_number: phoneNumber,
            _token: '{{csrf_token()}}'
        },
        success: function(response) {
            if (response.success) {
                toastr.success(response.message + ' (' + response.group_name + ')');
                // Update button to show opted out status
                checkOptOutStatus(phoneNumber);
            } else {
                toastr.warning(response.message);
            }
        },
        error: function(xhr) {
            if (xhr.responseJSON && xhr.responseJSON.message) {
                toastr.error(xhr.responseJSON.message);
            } else {
                toastr.error('Failed to add contact to opt-out group');
            }
        }
    });
}

function checkOptOutStatus(phoneNumber) {
    $.ajax({
        url: '{{route("customer.chat.check.opt.out")}}',
        method: 'GET',
        data: {
            phone_number: phoneNumber
        },
        success: function(response) {
            if (response.is_opted_out) {
                // Show "Already Opted Out" button (disabled, gray)
                $('#opt-out-button-container').html(
                    '<button disabled style="' +
                    '  padding: 0.5rem 1rem; ' +
                    '  background: #f3f4f6; ' +
                    '  color: #6b7280; ' +
                    '  border: 1px solid #d1d5db; ' +
                    '  border-radius: 6px; ' +
                    '  font-size: 13px; ' +
                    '  font-weight: 600; ' +
                    '  cursor: not-allowed; ' +
                    '  display: flex; ' +
                    '  align-items: center; ' +
                    '  gap: 0.5rem; ' +
                    '">' +
                    '  <i class="fa fa-check-circle"></i> Already Opted Out' +
                    '</button>'
                );
            } else {
                // Show active "Opt Out" button
                $('#opt-out-button-container').html(
                    '<button onclick="optOutContact(\'' + phoneNumber + '\')" style="' +
                    '  padding: 0.5rem 1rem; ' +
                    '  background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%); ' +
                    '  color: white; ' +
                    '  border: none; ' +
                    '  border-radius: 6px; ' +
                    '  font-size: 13px; ' +
                    '  font-weight: 600; ' +
                    '  cursor: pointer; ' +
                    '  transition: all 0.2s ease; ' +
                    '  display: flex; ' +
                    '  align-items: center; ' +
                    '  gap: 0.5rem; ' +
                    '" onmouseover="this.style.transform=\'translateY(-1px)\'; this.style.boxShadow=\'0 4px 12px rgba(220, 38, 38, 0.4)\'" onmouseout="this.style.transform=\'translateY(0)\'; this.style.boxShadow=\'none\'">' +
                    '  <i class="fa fa-ban"></i> Opt Out' +
                    '</button>'
                );
            }
        },
        error: function(xhr) {
            // On error, show the opt-out button anyway
            $('#opt-out-button-container').html(
                '<button onclick="optOutContact(\'' + phoneNumber + '\')" style="' +
                '  padding: 0.5rem 1rem; ' +
                '  background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%); ' +
                '  color: white; ' +
                '  border: none; ' +
                '  border-radius: 6px; ' +
                '  font-size: 13px; ' +
                '  font-weight: 600; ' +
                '  cursor: pointer; ' +
                '  transition: all 0.2s ease; ' +
                '  display: flex; ' +
                '  align-items: center; ' +
                '  gap: 0.5rem; ' +
                '" onmouseover="this.style.transform=\'translateY(-1px)\'; this.style.boxShadow=\'0 4px 12px rgba(220, 38, 38, 0.4)\'" onmouseout="this.style.transform=\'translateY(0)\'; this.style.boxShadow=\'none\'">' +
                '  <i class="fa fa-ban"></i> Opt Out' +
                '</button>'
            );
        }
    });
}

function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;',
        '\\': '&#92;'
    };
    return text.replace(/[&<>"'\\]/g, m => map[m]);
}
</script>

<!-- Quick Response Modal - Must be inside body tag for Bootstrap to work -->
<div class="modal fade" id="quickResponseModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content" style="border-radius: 12px; border: none; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);">
            <div class="modal-header" style="padding: 1.5rem 2rem; border-bottom: 1px solid #e5e7eb; background: white; border-radius: 12px 12px 0 0;">
                <h5 class="modal-title" style="font-size: 18px; font-weight: 600; color: #1f2937; margin: 0; font-family: 'IBM Plex Sans', sans-serif;">
                    <i class="fa fa-bolt" style="color: #f59e0b; margin-right: 0.5rem;"></i>
                    Quick Responses
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="padding: 0; margin: 0; margin-left: 1rem; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; border-radius: 6px; background: #fee2e2; border: 1px solid #fecaca; color: #dc2626; font-size: 1.25rem; font-weight: 700; opacity: 1; transition: all 0.2s; line-height: 1;" onmouseover="this.style.background='#fecaca'; this.style.color='#b91c1c'" onmouseout="this.style.background='#fee2e2'; this.style.color='#dc2626'">
                    <span aria-hidden="true" style="margin-top: -2px;">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="padding: 1.5rem 2rem; max-height: 60vh; overflow-y: auto;">
                <div style="margin-bottom: 1rem; padding: 0.875rem 1rem; background: #f1f5f9; border-radius: 8px; border-left: 3px solid #3b82f6;">
                    <div style="font-size: 13px; color: #475569; line-height: 1.5;">
                        <i class="fa fa-info-circle" style="color: #3b82f6; margin-right: 0.375rem;"></i>
                        Click on any response below to add it to your message
                    </div>
                </div>
                <div id="quick-response-list" style="display: grid; gap: 0.75rem;">
                    <!-- Response items will be loaded here -->
                </div>
            </div>
            <div class="modal-footer" style="padding: 1rem 2rem; border-top: 1px solid #e5e7eb; background: #f8fafc; border-radius: 0 0 12px 12px;">
                <a href="{{route('customer.response.scripts.index')}}" target="_blank" style="color: #3b82f6; text-decoration: none; font-size: 13px; font-weight: 500;">
                    <i class="fa fa-plus-circle" style="margin-right: 0.375rem;"></i>
                    Manage Response Scripts
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Opt-Out Confirmation Modal -->
<div class="modal fade" id="optOutConfirmModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 12px; border: none; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);">
            <div class="modal-header" style="padding: 1.5rem 2rem; border-bottom: 1px solid #fee2e2; background: #fef2f2; border-radius: 12px 12px 0 0;">
                <h5 class="modal-title" style="font-size: 18px; font-weight: 600; color: #991b1b; margin: 0; font-family: 'IBM Plex Sans', sans-serif; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fa fa-exclamation-triangle" style="color: #dc2626;"></i>
                    Confirm Opt-Out
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="padding: 0; margin: 0; margin-left: 1rem; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; border-radius: 6px; background: #fee2e2; border: 1px solid #fecaca; color: #dc2626; font-size: 1.25rem; font-weight: 700; opacity: 1; transition: all 0.2s; line-height: 1;" onmouseover="this.style.background='#fecaca'; this.style.color='#b91c1c'" onmouseout="this.style.background='#fee2e2'; this.style.color='#dc2626'">
                    <span aria-hidden="true" style="margin-top: -2px;">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="padding: 2rem;">
                <div style="text-align: center; margin-bottom: 1.5rem;">
                    <div style="width: 64px; height: 64px; background: #fee2e2; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
                        <i class="fa fa-ban" style="font-size: 32px; color: #dc2626;"></i>
                    </div>
                    <p style="font-size: 15px; color: #374151; line-height: 1.6; margin: 0;">
                        Are you sure you want to add this contact to the<br><strong style="color: #991b1b;">Opt-Out group</strong>?
                    </p>
                </div>
                <div style="background: #f3f4f6; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
                    <div style="font-size: 13px; color: #6b7280; margin-bottom: 0.25rem;">Contact:</div>
                    <div style="font-size: 16px; font-weight: 600; color: #1f2937; font-family: 'IBM Plex Sans', monospace;" id="opt-out-phone-number"></div>
                </div>
                <div style="display: flex; gap: 0.75rem;">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal" style="flex: 1; padding: 0.625rem 1rem; border-radius: 6px; font-size: 14px; font-weight: 500; border: 1px solid #d1d5db; background: white; color: #374151;">
                        Cancel
                    </button>
                    <button type="button" id="confirmOptOutBtn" onclick="confirmOptOut()" style="flex: 1; padding: 0.625rem 1rem; background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%); color: white; border: none; border-radius: 6px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s ease;" onmouseover="this.style.transform='translateY(-1px)'; this.style.boxShadow='0 4px 12px rgba(220, 38, 38, 0.4)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none'">
                        <i class="fa fa-ban" style="margin-right: 0.5rem;"></i>Yes, Opt Out
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>

<!-- ✅ FIXED: Removed duplicate JavaScript to prevent input conflicts -->
<!-- The duplicate jQuery, toastr, select2, and chat.js were causing the typing issues -->
<!-- Now we only have one clean implementation without competing event handlers -->

<!-- Add required libraries only once, at the bottom -->
<script src="{{ asset('plugins/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('plugins/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('plugins/toastr/toastr.min.js') }}"></script>
<script src="{{ asset('plugins/select2/js/select2.full.min.js') }}"></script>
<script src="{{asset('plugins/daterangepicker/moment.min.js')}}"></script>
<script src="{{asset('plugins/daterangepicker/daterangepicker.js')}}"></script>
<script src="{{ asset('emoji/js/emoji.js') }}"></script>

<style>
/* Additional modern styling for beta interface */
.custom-form-control-camp:focus,
.custom-form-control:focus {
    border-color: #3b82f6 !important;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1) !important;
}

/* Enhanced Campaign Dropdown Styling */
.beta-campaign-dropdown {
    height: auto !important;
    min-height: 52px !important;
    display: block !important;
    width: 100% !important;
    font-size: 16px !important;
    font-weight: 600 !important;
    line-height: 1.6 !important;
}

.beta-campaign-dropdown:hover {
    border-color: #3b82f6 !important;
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.15) !important;
    transform: translateY(-1px);
}

.beta-campaign-dropdown:focus {
    border-color: #3b82f6 !important;
    box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15) !important;
    outline: none;
    transform: translateY(-1px);
}

.beta-campaign-dropdown:hover + .beta-campaign-overlay {
    opacity: 1;
}

.beta-campaign-dropdown:focus + .beta-campaign-overlay {
    opacity: 1;
}

/* Custom dropdown arrow animation */
.beta-campaign-dropdown:focus {
    background-image: url('data:image/svg+xml;charset=US-ASCII,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 4 5"><path fill="%231d4ed8" d="m0 0 2 2 2-2z"/></svg>');
}

/* Improve option styling */
.beta-campaign-dropdown option {
    padding: 0.75rem 1rem !important;
    font-size: 15px !important;
    font-weight: 500 !important;
    background: white !important;
    color: #1f2937 !important;
    line-height: 1.5 !important;
    min-height: 40px !important;
}

.beta-campaign-dropdown option:hover {
    background: #f8fafc !important;
    color: #3b82f6 !important;
}

.beta-campaign-dropdown option:checked {
    background: #3b82f6 !important;
    color: white !important;
}

/* Enhanced Staff Dropdown Styling */
.beta-staff-dropdown {
    height: auto !important;
    min-height: 52px !important;
    display: block !important;
    width: 100% !important;
    font-size: 16px !important;
    font-weight: 600 !important;
    line-height: 1.6 !important;
}

.beta-staff-dropdown:hover {
    border-color: #3b82f6 !important;
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.15) !important;
    transform: translateY(-1px);
}

.beta-staff-dropdown:focus {
    border-color: #3b82f6 !important;
    box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15) !important;
    outline: none;
    transform: translateY(-1px);
    background-image: url('data:image/svg+xml;charset=US-ASCII,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 4 5"><path fill="%231d4ed8" d="m0 0 2 2 2-2z"/></svg>');
}

.beta-staff-dropdown:hover + .beta-staff-overlay {
    opacity: 1;
}

.beta-staff-dropdown:focus + .beta-staff-overlay {
    opacity: 1;
}

.beta-staff-dropdown option {
    padding: 0.75rem 1rem !important;
    font-size: 15px !important;
    font-weight: 500 !important;
    background: white !important;
    color: #1f2937 !important;
    line-height: 1.5 !important;
    min-height: 40px !important;
}

.beta-staff-dropdown option:hover {
    background: #f8fafc !important;
    color: #3b82f6 !important;
}

.beta-staff-dropdown option:checked {
    background: #3b82f6 !important;
    color: white !important;
}

/* Force dropdown text visibility and size across all browsers */
select.beta-campaign-dropdown,
select.beta-staff-dropdown {
    -webkit-appearance: none !important;
    -moz-appearance: none !important;
    appearance: none !important;
    font-family: 'Source Sans Pro', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
    text-rendering: optimizeLegibility !important;
    -webkit-font-smoothing: antialiased !important;
    -moz-osx-font-smoothing: grayscale !important;
}

/* Additional styles for better text display */
.beta-campaign-dropdown:focus,
.beta-staff-dropdown:focus {
    font-size: 16px !important;
    font-weight: 600 !important;
    color: #1f2937 !important;
}

/* Ensure the selected text is always visible */
.beta-campaign-dropdown option:selected,
.beta-staff-dropdown option:selected {
    font-size: 16px !important;
    font-weight: 600 !important;
    color: #1f2937 !important;
    background: white !important;
}

.chat-content-section {
    background: #f9fafb;
}

.message-wrap {
    max-height: none;
}

/* Modern scrollbar */
.scrollable-one::-webkit-scrollbar {
    width: 6px;
}

.scrollable-one::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 3px;
}

.scrollable-one::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 3px;
}

.scrollable-one::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}

/* Modern hover effects */
.btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

/* Smooth transitions */
* {
    transition: all 0.2s ease-out;
}

/* Pagination button styles */
.pagination-btn {
    padding: 0.5rem 0.75rem;
    border: 1px solid;
    border-radius: 6px;
    font-size: 12px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 0.25rem;
    transition: all 0.2s ease;
    font-weight: 500;
}

.pagination-btn:disabled {
    cursor: not-allowed !important;
    opacity: 0.6;
}

.pagination-btn:not(:disabled):hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
}

.pagination-btn-primary {
    background: #3b82f6;
    border-color: #3b82f6;
    color: white;
}

.pagination-btn-primary:not(:disabled):hover {
    background: #2563eb;
    border-color: #2563eb;
}

.pagination-btn-secondary {
    background: #f3f4f6;
    border-color: #d1d5db;
    color: #374151;
}

.pagination-btn-secondary:not(:disabled):hover {
    background: #e5e7eb;
    border-color: #9ca3af;
}

@media (max-width: 1200px) {
    .container-fluid #wrapper .row > div:nth-child(1) {
        grid-column: span 12;
    }

    .container-fluid #wrapper .row > div:nth-child(2) {
        display: none;
    }

    .container-fluid #wrapper .row > div:nth-child(3) {
        display: none;
    }
}

/* Keep original chat functionality styles */
.chat-bubble.chat-bubble--right {
    word-wrap: break-word;
    overflow-wrap: break-word;
    white-space: normal;
}

.custom-checkbox-icon {
    position: relative;
}

.filter-head-value {
    position: absolute;
    background-color: #5B73E8;
    color: #fff;
    padding: 0px 5px;
    top: -5px;
    font-size: 10px;
    border-radius: 50px;
    right: -5px;
}
</style>