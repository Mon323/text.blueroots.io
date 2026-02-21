@extends('layouts.customer')

@section('title', 'Create Campaign (Beta)')

@section('extra-css')
{{-- SheetJS library for Excel reading --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
{{-- PapaParse library for CSV parsing --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/PapaParse/5.3.0/papaparse.min.js"></script>
<style>
body {
    overflow-x: hidden;
    margin: 0;
    padding: 0;
}

/* Custom Notification System */
.notification-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 10000;
    max-width: 400px;
}

.notification {
    background: white;
    border-left: 4px solid #ef4444;
    border-radius: 8px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    margin-bottom: 10px;
    padding: 16px;
    transform: translateX(420px);
    transition: all 0.3s ease;
    opacity: 0;
}

.notification.show {
    transform: translateX(0);
    opacity: 1;
}

.notification.success {
    border-left-color: #10b981;
}

.notification.warning {
    border-left-color: #f59e0b;
}

.notification.info {
    border-left-color: #3b82f6;
}

.notification-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 8px;
}

.notification-title {
    font-weight: 600;
    color: #1f2937;
    font-size: 14px;
    display: flex;
    align-items: center;
}

.notification-title i {
    margin-right: 8px;
    font-size: 16px;
}

.notification-close {
    background: none;
    border: none;
    color: #6b7280;
    cursor: pointer;
    font-size: 18px;
    padding: 0;
    width: 20px;
    height: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.notification-close:hover {
    color: #374151;
}

.notification-message {
    color: #6b7280;
    font-size: 13px;
    line-height: 1.4;
}

/* Professional Button Styles */
#prev-btn:hover {
    background: #f1f5f9 !important;
    border-color: #cbd5e1 !important;
    color: #1e293b !important;
    transform: translateY(-1px);
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06) !important;
}

#next-btn:hover {
    background: #2563eb !important;
    transform: translateY(-1px);
    box-shadow: 0 4px 6px -1px rgba(59, 130, 246, 0.25), 0 2px 4px -1px rgba(59, 130, 246, 0.06) !important;
}

#send-btn:hover {
    background: #059669 !important;
    transform: translateY(-1px);
    box-shadow: 0 4px 6px -1px rgba(16, 185, 129, 0.25), 0 2px 4px -1px rgba(16, 185, 129, 0.06) !important;
}

#prev-btn:active, #next-btn:active, #send-btn:active {
    transform: translateY(0) !important;
}

/* Animated Checkmark for Completed Steps */
.step-checkmark {
    animation: checkmarkFadeIn 0.6s ease-in-out;
}

@keyframes checkmarkFadeIn {
    0% {
        opacity: 0;
        transform: scale(0.3) rotate(-45deg);
    }
    50% {
        opacity: 1;
        transform: scale(1.1) rotate(0deg);
    }
    100% {
        opacity: 1;
        transform: scale(1) rotate(0deg);
    }
}

/* Step Circle Animation */
.step-circle {
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.step-circle.completed {
    animation: circleComplete 0.5s ease-in-out;
}

@keyframes circleComplete {
    0% {
        transform: scale(1);
    }
    50% {
        transform: scale(1.1);
    }
    100% {
        transform: scale(1);
    }
}

/* Pulse animation for current step */
.step-circle.current {
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% {
        box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
    }
    50% {
        box-shadow: 0 2px 20px rgba(59, 130, 246, 0.5);
    }
    100% {
        box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
    }
}

/* Celebration effect for step completion */
.step-celebrate {
    animation: celebrate 0.6s ease-out;
}

@keyframes celebrate {
    0% {
        transform: scale(1);
        filter: brightness(1);
    }
    25% {
        transform: scale(1.15);
        filter: brightness(1.2);
    }
    50% {
        transform: scale(1.05);
        filter: brightness(1.1);
    }
    100% {
        transform: scale(1);
        filter: brightness(1);
    }
}

/* Enhanced connecting line animation */
.step-line {
    transition: all 0.5s ease-in-out;
}

.step-line.completing {
    animation: lineComplete 0.8s ease-in-out;
}

@keyframes lineComplete {
    0% {
        background: #e5e7eb;
        transform: scaleX(1);
    }
    50% {
        transform: scaleX(1.02);
    }
    100% {
        background: linear-gradient(90deg, #10b981 0%, #047857 100%);
        transform: scaleX(1);
    }
}

html, body {
    height: 100%;
}

/* Enhanced Button Styling */
.wizard-btn {
    background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
    color: white;
    border: none;
    border-radius: 8px;
    padding: 0.75rem 1.5rem;
    font-weight: 600;
    font-size: 0.875rem;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 6px -1px rgba(59, 130, 246, 0.3);
}

.wizard-btn:hover {
    background: linear-gradient(135deg, #1d4ed8 0%, #1e40af 100%);
    transform: translateY(-1px);
    box-shadow: 0 6px 8px -1px rgba(59, 130, 246, 0.4);
}

.wizard-btn.secondary {
    background: #f1f5f9;
    color: #475569;
    box-shadow: 0 2px 4px -1px rgba(0, 0, 0, 0.1);
}

.wizard-btn.secondary:hover {
    background: #e2e8f0;
    color: #334155;
}

/* Enhanced Step Indicators */
.step-circle {
    transition: all 0.3s ease;
}

.step-circle.active {
    background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%) !important;
    box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.2) !important;
}

.step-circle.completed {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
}

/* Enhanced Form Elements */
.form-input {
    border: 2px solid #e2e8f0;
    border-radius: 8px;
    padding: 0.75rem;
    transition: all 0.3s ease;
    background: white;
}

.form-input:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    outline: none;
}

/* Shadcn-style Radio Group */
.radio-group {
    display: flex;
    gap: 0.75rem;
}

.radio-item {
    position: relative;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 1rem 1.25rem;
    border: 2px solid #e2e8f0;
    border-radius: 8px;
    background: white;
    cursor: pointer;
    transition: all 0.2s ease;
    flex: 1;
    min-height: 60px;
}

.radio-item:hover {
    border-color: #cbd5e1;
    background: #f8fafc;
}

.radio-item.selected {
    border-color: #3b82f6;
    background: #f0f9ff;
    box-shadow: 0 0 0 1px #3b82f6;
}

.radio-dot {
    width: 20px;
    height: 20px;
    border: 2px solid #e2e8f0;
    border-radius: 50%;
    background: white;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
    flex-shrink: 0;
}

.radio-item.selected .radio-dot {
    border-color: #3b82f6;
    background: white;
}

.radio-dot-inner {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #3b82f6;
    transform: scale(0);
    transition: transform 0.2s ease;
}

.radio-item.selected .radio-dot-inner {
    transform: scale(1);
}

.radio-content {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
    flex: 1;
}

.radio-title {
    font-weight: 600;
    color: #374151;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.radio-item.selected .radio-title {
    color: #3b82f6;
}

.radio-description {
    font-size: 0.875rem;
    color: #6b7280;
}

/* Enhanced Cards */
.wizard-card {
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.5rem;
    transition: all 0.3s ease;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
}

.wizard-card:hover {
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    border-color: #cbd5e1;
}

/* Progress Bar Enhancement */
.progress-bar {
    background: linear-gradient(90deg, #e2e8f0 0%, #e2e8f0 100%);
    border-radius: 6px;
    overflow: hidden;
}

.progress-fill {
    background: linear-gradient(90deg, #3b82f6 0%, #1d4ed8 100%);
    transition: width 0.5s ease;
    border-radius: 6px;
}
.campaign-wizard-container {
    display: flex !important;
    flex-direction: row !important;
    min-height: 100vh;
    background: #f8fafc;
    margin: 0;
    gap: 0;
    width: 100%;
    align-items: stretch;
    max-width: 100vw;
    overflow-x: hidden;
}

.wizard-panel {
    flex: 1 1 65% !important;
    background: white;
    border-right: 2px solid #e5e7eb;
    display: flex;
    flex-direction: column;
    min-width: 0;
    overflow: hidden;
    max-width: calc(100vw - 380px);
}

.preview-panel {
    width: 380px !important;
    flex: 0 0 380px !important;
    background: #f8fafc;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: flex-start;
    padding: 1.5rem 1rem;
    overflow: hidden;
    position: relative;
}

.preview-panel::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 1px;
    background: linear-gradient(90deg, transparent 0%, rgba(59, 130, 246, 0.3) 50%, transparent 100%);
}

.phone-preview {
    width: 280px;
    height: 500px;
    background: linear-gradient(135deg, #1a1a1a 0%, #000 100%);
    border-radius: 25px;
    padding: 18px;
    position: relative;
    box-shadow:
        0 20px 40px rgba(0,0,0,0.4),
        0 0 0 1px rgba(255,255,255,0.1),
        inset 0 1px 0 rgba(255,255,255,0.1);
    margin: 0 auto;
    border: 1px solid rgba(255,255,255,0.1);
}

.phone-screen {
    width: 100%;
    height: 100%;
    background: #f8fafc;
    border-radius: 20px;
    overflow: hidden;
    position: relative;
}

.phone-header {
    background: #3b82f6;
    color: white;
    padding: 1rem;
    text-align: center;
    font-weight: 600;
    font-size: 14px;
}

.message-preview {
    padding: 1rem;
    background: white;
    margin: 1rem;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    border-left: 4px solid #3b82f6;
}

.preview-sender {
    font-size: 12px;
    color: #6b7280;
    margin-bottom: 0.5rem;
}

.preview-message {
    font-size: 14px;
    color: #1f2937;
    line-height: 1.4;
    word-wrap: break-word;
}

.preview-media {
    max-width: 100%;
    border-radius: 8px;
    margin-top: 0.5rem;
}

@media (max-width: 768px) {
    .campaign-wizard-container {
        flex-direction: column !important;
        gap: 0;
    }

    .wizard-panel {
        flex: 1 1 auto !important;
        min-width: 100%;
        max-width: 100vw;
        order: 1;
    }

    .preview-panel {
        width: 100% !important;
        flex: 0 0 auto !important;
        padding: 1rem;
        order: 2;
        min-height: 200px;
    }

    .phone-preview {
        width: 200px;
        height: 300px;
        padding: 12px;
        margin: 0 auto;
    }

    .phone-screen {
        border-radius: 15px;
    }

    .wizard-step h2 {
        font-size: 1.5rem !important;
    }
}

@media (max-width: 480px) {
    .preview-panel {
        width: 100% !important;
        flex: 0 0 auto !important;
        padding: 0.5rem;
        min-height: 180px;
    }

    .phone-preview {
        width: 160px;
        height: 240px;
        padding: 8px;
        margin: 0 auto;
    }

    .wizard-panel .step-circle {
        width: 32px !important;
        height: 32px !important;
        font-size: 0.75rem !important;
    }

    .wizard-step h2 {
        font-size: 1.25rem !important;
    }

    .campaign-wizard-container {
        min-height: auto;
    }
}
</style>
@endsection

@section('content')
<!-- Notification Container -->
<div id="notification-container" class="notification-container"></div>

<div class="campaign-wizard-container">
    <!-- Left Panel - Wizard -->
    <div class="wizard-panel">
        <!-- Header -->
        <div style="background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%); padding: 1.5rem; border-bottom: 1px solid #e2e8f0; box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);">
            <div style="text-align: center; max-width: 800px; margin: 0 auto;">
                <div style="display: inline-flex; align-items: center; gap: 0.75rem; margin-bottom: 0.75rem;">
                    <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); border-radius: 12px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 6px -1px rgba(59, 130, 246, 0.3);">
                        <i class="fas fa-paper-plane" style="color: white; font-size: 18px;"></i>
                    </div>
                    <h1 style="font-size: 1.875rem; font-weight: 700; color: #1f2937; margin: 0;">Create New Campaign</h1>
                </div>
                <p style="color: #64748b; font-size: 1rem; margin: 0; font-weight: 500;">Design and launch your SMS/MMS campaign with our streamlined wizard</p>
            </div>
        </div>

        <!-- Main Wizard Content -->
        <div style="flex: 1; overflow-y: auto; background: white; padding: 1rem;">

            <!-- Progress Bar -->
            <div style="background: #ffffff; padding: 1rem; border-bottom: 1px solid #e5e7eb;">
                <div style="display: flex; align-items: center; justify-content: center; max-width: 800px; margin: 0 auto;">

                    <!-- Step 1 -->
                    <div class="wizard-step-indicator" data-step="1" style="display: flex; align-items: center; flex-direction: column; text-align: center;">
                        <div class="step-circle" style="width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 1rem; margin-bottom: 0.5rem; box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);">1</div>
                        <div style="font-weight: 600; color: #3b82f6; font-size: 14px;">Campaign Basics</div>
                    </div>

                    <!-- Line 1 -->
                    <div class="step-line" data-line="1" style="width: 80px; height: 3px; background: #e5e7eb; margin: 0 1rem; border-radius: 1.5px;"></div>

                    <!-- Step 2 -->
                    <div class="wizard-step-indicator" data-step="2" style="display: flex; align-items: center; flex-direction: column; text-align: center;">
                        <div class="step-circle" style="width: 40px; height: 40px; border-radius: 50%; background: #e5e7eb; color: #6b7280; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 1rem; margin-bottom: 0.5rem;">2</div>
                        <div style="font-weight: 600; color: #6b7280; font-size: 14px;">Sender & Recipients</div>
                    </div>

                    <!-- Line 2 -->
                    <div class="step-line" data-line="2" style="width: 80px; height: 3px; background: #e5e7eb; margin: 0 1rem; border-radius: 1.5px;"></div>

                    <!-- Step 3 -->
                    <div class="wizard-step-indicator" data-step="3" style="display: flex; align-items: center; flex-direction: column; text-align: center;">
                        <div class="step-circle" style="width: 40px; height: 40px; border-radius: 50%; background: #e5e7eb; color: #6b7280; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 1rem; margin-bottom: 0.5rem;">3</div>
                        <div style="font-weight: 600; color: #6b7280; font-size: 14px;">Message Content</div>
                    </div>

                    <!-- Line 3 -->
                    <div class="step-line" data-line="3" style="width: 80px; height: 3px; background: #e5e7eb; margin: 0 1rem; border-radius: 1.5px;"></div>

                    <!-- Step 4 -->
                    <div class="wizard-step-indicator" data-step="4" style="display: flex; align-items: center; flex-direction: column; text-align: center;">
                        <div class="step-circle" style="width: 40px; height: 40px; border-radius: 50%; background: #e5e7eb; color: #6b7280; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 1rem; margin-bottom: 0.5rem;">4</div>
                        <div style="font-weight: 600; color: #6b7280; font-size: 14px;">Review & Send</div>
                    </div>

                </div>
            </div>

            <!-- Content Area -->
            <div style="padding: 1.5rem 1rem;">

                <!-- Step 1: Campaign Basics -->
                <div class="wizard-step" id="step-1" style="display: block; max-width: 800px; margin: 0 auto;">
                    <h2 style="font-size: 1.75rem; font-weight: bold; margin-bottom: 1.5rem; color: #1f2937; text-align: center;">Campaign Basics</h2>

                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #374151; font-size: 16px;">Campaign Title</label>
                        <input type="text" id="campaign-title" placeholder="Enter campaign name..." style="width: 100%; padding: 0.75rem; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 16px; transition: border-color 0.3s ease;" onfocus="this.style.borderColor='#3b82f6'" onblur="this.style.borderColor='#e5e7eb'" oninput="updateLivePreview()">
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 1rem; font-weight: 600; color: #374151; font-size: 16px;">Message Type</label>
                        <div class="radio-group">
                            <div class="radio-item selected" data-type="sms" onclick="selectMessageType(this)">
                                <div class="radio-dot">
                                    <div class="radio-dot-inner"></div>
                                </div>
                                <div class="radio-content">
                                    <div class="radio-title">
                                        <i class="fas fa-mobile-alt" style="color: #374151;"></i>
                                        SMS
                                    </div>
                                    <div class="radio-description">Text messages up to 160 characters</div>
                                </div>
                                <input type="radio" name="message-type" value="sms" checked style="display: none;">
                            </div>
                            <div class="radio-item" data-type="mms" onclick="selectMessageType(this)">
                                <div class="radio-dot">
                                    <div class="radio-dot-inner"></div>
                                </div>
                                <div class="radio-content">
                                    <div class="radio-title">
                                        <i class="fas fa-image" style="color: #374151;"></i>
                                        MMS
                                    </div>
                                    <div class="radio-description">Rich media messages with images</div>
                                </div>
                                <input type="radio" name="message-type" value="mms" style="display: none;">
                            </div>
                        </div>
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 1rem; font-weight: 600; color: #374151; font-size: 16px;">Schedule</label>
                        <div class="radio-group">
                            <div class="radio-item selected" data-schedule="now" onclick="selectSchedule(this)">
                                <div class="radio-dot">
                                    <div class="radio-dot-inner"></div>
                                </div>
                                <div class="radio-content">
                                    <div class="radio-title">
                                        <i class="fas fa-bolt" style="color: #374151;"></i>
                                        Send Now
                                    </div>
                                    <div class="radio-description">Send immediately after creation</div>
                                </div>
                                <input type="radio" name="schedule" value="now" checked style="display: none;">
                            </div>
                            <div class="radio-item" data-schedule="later" onclick="selectSchedule(this)">
                                <div class="radio-dot">
                                    <div class="radio-dot-inner"></div>
                                </div>
                                <div class="radio-content">
                                    <div class="radio-title">
                                        <i class="fas fa-clock" style="color: #374151;"></i>
                                        Schedule Later
                                    </div>
                                    <div class="radio-description">Set a future date and time</div>
                                </div>
                                <input type="radio" name="schedule" value="later" style="display: none;">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 2: Sender & Recipients -->
                <div class="wizard-step" id="step-2" style="display: none; max-width: 800px; margin: 0 auto;">
                    <h2 style="font-size: 1.75rem; font-weight: bold; margin-bottom: 1.5rem; color: #1f2937; text-align: center;">Sender & Recipients</h2>

                    <!-- Sender Type -->
                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 1rem; font-weight: 600; color: #374151; font-size: 16px;">Sender Type</label>
                        <div class="radio-group">
                            <div class="radio-item selected" data-type="number" onclick="selectSenderType(this)">
                                <div class="radio-dot">
                                    <div class="radio-dot-inner"></div>
                                </div>
                                <div class="radio-content">
                                    <div class="radio-title">
                                        <i class="fas fa-mobile-alt" style="color: #374151;"></i>
                                        Phone Number
                                    </div>
                                    <div class="radio-description">Use your phone number as sender</div>
                                </div>
                                <input type="radio" name="sender-type" value="number" checked style="display: none;">
                            </div>
                            <div class="radio-item" data-type="sender_id" onclick="selectSenderType(this)" style="display: none;">
                                <div class="radio-dot">
                                    <div class="radio-dot-inner"></div>
                                </div>
                                <div class="radio-content">
                                    <div class="radio-title">
                                        <i class="fas fa-tag" style="color: #374151;"></i>
                                        Sender ID
                                    </div>
                                    <div class="radio-description">Use custom sender identification</div>
                                </div>
                                <input type="radio" name="sender-type" value="sender_id" style="display: none;">
                            </div>
                        </div>
                    </div>

                    <!-- From Numbers -->
                    <div id="phone-number-section" style="margin-bottom: 2rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                            <label style="font-weight: 600; color: #374151; font-size: 16px; margin: 0;">Select Phone Numbers</label>
                            <div style="display: flex; align-items: center; gap: 1rem;">
                                <span id="selected-numbers-count" style="font-size: 14px; color: #6b7280;">0 selected</span>
                                <button type="button" onclick="clearAllNumbers()" style="background: #ef4444; color: white; padding: 0.5rem 1rem; border: none; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 500;">Clear All</button>
                            </div>
                        </div>

                        <!-- Search Box -->
                        <div style="margin-bottom: 1rem;">
                            <input type="text" id="number-search" placeholder="🔍 Search phone numbers..." style="width: 100%; padding: 0.75rem 1rem; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 14px;" oninput="filterNumbers()">
                        </div>

                        <!-- Numbers Grid -->
                        <div style="max-height: 300px; overflow-y: auto; border: 2px solid #e5e7eb; border-radius: 10px; padding: 1rem; background: #f9fafb;">
                            @isset($users_from_number)
                                @if(count($users_from_number) > 0)
                                    <div style="margin-bottom: 1.5rem;">
                                        <h4 style="font-size: 14px; font-weight: 600; color: #374151; margin: 0 0 1rem 0; padding-bottom: 0.5rem; border-bottom: 1px solid #e5e7eb;"><i class="fas fa-mobile-alt" style="color: #3b82f6; margin-right: 0.5rem;"></i>Individual Numbers</h4>
                                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 0.75rem;">
                                            @foreach($users_from_number as $index => $number)
                                            <label class="number-card" data-number="{{ $number['number'] }}" style="display: flex; align-items: center; padding: 0.75rem; background: white; border: 2px solid #e5e7eb; border-radius: 8px; cursor: pointer; transition: all 0.2s ease;">
                                                <input type="checkbox" class="number-checkbox" value="{{ json_encode($number) }}" style="margin-right: 0.75rem; width: 16px; height: 16px; accent-color: #3b82f6;">
                                                <div style="flex: 1;">
                                                    <div style="font-weight: 500; color: #1f2937; font-size: 14px;">{{ $number['number'] }}</div>
                                                    <div style="font-size: 12px; color: #6b7280;">Phone Number</div>
                                                </div>
                                            </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @endisset

                            @isset($users_from_groups)
                                @if(count($users_from_groups) > 0)
                                    <div>
                                        <h4 style="font-size: 14px; font-weight: 600; color: #374151; margin: 0 0 1rem 0; padding-bottom: 0.5rem; border-bottom: 1px solid #e5e7eb;"><i class="fas fa-users" style="margin-right: 0.5rem; color: #3b82f6;"></i>Number Groups</h4>
                                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 0.75rem;">
                                            @foreach($users_from_groups as $group)
                                            <label class="number-card" data-number="{{ $group['number'] }}" style="display: flex; align-items: center; padding: 0.75rem; background: white; border: 2px solid #e5e7eb; border-radius: 8px; cursor: pointer; transition: all 0.2s ease;">
                                                <input type="checkbox" class="number-checkbox" value="{{ json_encode($group) }}" style="margin-right: 0.75rem; width: 16px; height: 16px; accent-color: #3b82f6;">
                                                <div style="flex: 1;">
                                                    <div style="font-weight: 500; color: #1f2937; font-size: 14px;">{{ $group['number'] }}</div>
                                                    <div style="font-size: 12px; color: #6b7280;">Number Group</div>
                                                </div>
                                            </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @endisset

                            @if((!isset($users_from_number) || count($users_from_number) == 0) && (!isset($users_from_groups) || count($users_from_groups) == 0))
                                <div style="text-align: center; padding: 2rem; color: #6b7280;">
                                    <div style="font-size: 2rem; margin-bottom: 1rem; color: #3b82f6;"><i class="fas fa-mobile-alt"></i></div>
                                    <div style="font-weight: 500; margin-bottom: 0.5rem;">No phone numbers available</div>
                                    <div style="font-size: 14px;">Please add phone numbers to your account first.</div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Sender IDs -->
                    <div id="sender-id-section" style="margin-bottom: 2rem; display: none;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                            <label style="font-weight: 600; color: #374151; font-size: 16px; margin: 0;">Select Sender IDs</label>
                            <div style="display: flex; align-items: center; gap: 1rem;">
                                <span id="selected-senders-count" style="font-size: 14px; color: #6b7280;">0 selected</span>
                                <button type="button" onclick="clearAllSenders()" style="background: #ef4444; color: white; padding: 0.5rem 1rem; border: none; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 500;">Clear All</button>
                            </div>
                        </div>

                        <!-- Search Box -->
                        <div style="margin-bottom: 1rem;">
                            <input type="text" id="sender-search" placeholder="🔍 Search sender IDs..." style="width: 100%; padding: 0.75rem 1rem; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 14px;" oninput="filterSenders()">
                        </div>

                        <!-- Sender IDs Grid -->
                        <div style="max-height: 300px; overflow-y: auto; border: 2px solid #e5e7eb; border-radius: 10px; padding: 1rem; background: #f9fafb;">
                            @isset($from_sender_ids)
                                @if(count($from_sender_ids) > 0)
                                    <div style="margin-bottom: 1.5rem;">
                                        <h4 style="font-size: 14px; font-weight: 600; color: #374151; margin: 0 0 1rem 0; padding-bottom: 0.5rem; border-bottom: 1px solid #e5e7eb;"><i class="fas fa-tags" style="margin-right: 0.5rem; color: #3b82f6;"></i>Individual Sender IDs</h4>
                                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 0.75rem;">
                                            @foreach($from_sender_ids as $senderId)
                                            <label class="sender-card" data-sender="{{ $senderId['number'] }}" style="display: flex; align-items: center; padding: 0.75rem; background: white; border: 2px solid #e5e7eb; border-radius: 8px; cursor: pointer; transition: all 0.2s ease;">
                                                <input type="checkbox" class="sender-checkbox" value="{{ json_encode($senderId) }}" style="margin-right: 0.75rem; width: 16px; height: 16px; accent-color: #3b82f6;">
                                                <div style="flex: 1;">
                                                    <div style="font-weight: 500; color: #1f2937; font-size: 14px;">{{ $senderId['number'] }}</div>
                                                    <div style="font-size: 12px; color: #6b7280;">Sender ID</div>
                                                </div>
                                            </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @endisset

                            @isset($senderid_from_groups)
                                @if(count($senderid_from_groups) > 0)
                                    <div>
                                        <h4 style="font-size: 14px; font-weight: 600; color: #374151; margin: 0 0 1rem 0; padding-bottom: 0.5rem; border-bottom: 1px solid #e5e7eb;"><i class="fas fa-users" style="margin-right: 0.5rem; color: #3b82f6;"></i>Sender ID Groups</h4>
                                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 0.75rem;">
                                            @foreach($senderid_from_groups as $group)
                                            <label class="sender-card" data-sender="{{ $group['name'] }}" style="display: flex; align-items: center; padding: 0.75rem; background: white; border: 2px solid #e5e7eb; border-radius: 8px; cursor: pointer; transition: all 0.2s ease;">
                                                <input type="checkbox" class="sender-checkbox" value="{{ json_encode($group) }}" style="margin-right: 0.75rem; width: 16px; height: 16px; accent-color: #3b82f6;">
                                                <div style="flex: 1;">
                                                    <div style="font-weight: 500; color: #1f2937; font-size: 14px;">{{ $group['name'] }}</div>
                                                    <div style="font-size: 12px; color: #6b7280;">Sender Group</div>
                                                </div>
                                            </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @endisset

                            @if((!isset($from_sender_ids) || count($from_sender_ids) == 0) && (!isset($senderid_from_groups) || count($senderid_from_groups) == 0))
                                <div style="text-align: center; padding: 2rem; color: #6b7280;">
                                    <div style="font-size: 3rem; margin-bottom: 1rem; color: #9ca3af;"><i class="fas fa-tags"></i></div>
                                    <div style="font-weight: 500; margin-bottom: 0.5rem;">No sender IDs available</div>
                                    <div style="font-size: 14px;">Please add sender IDs to your account first.</div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Recipient Type -->
                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 1rem; font-weight: 600; color: #374151; font-size: 16px;">Send Using</label>
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem;">
                            <div class="recipient-card" data-type="paste_number" onclick="selectRecipientType(this)" style="border: 2px solid #e5e7eb; border-radius: 15px; padding: 1.5rem; cursor: pointer; text-align: center; background: white; transition: all 0.3s ease;">
                                <div style="font-size: 1.25rem; margin-bottom: 0.5rem; color: #374151;"><i class="fas fa-edit"></i></div>
                                <div style="font-weight: 600; color: #374151; font-size: 14px;">Type Numbers</div>
                            </div>
                            <div class="recipient-card" data-type="group" onclick="selectRecipientType(this)" style="border: 2px solid #e5e7eb; border-radius: 15px; padding: 1.5rem; cursor: pointer; text-align: center; background: white; transition: all 0.3s ease;">
                                <div style="font-size: 1.25rem; margin-bottom: 0.5rem; color: #374151;"><i class="fas fa-users"></i></div>
                                <div style="font-weight: 600; color: #374151; font-size: 14px;">Contact Group</div>
                            </div>
                            <div class="recipient-card" data-type="import_xls" onclick="selectRecipientType(this)" style="border: 2px solid #e5e7eb; border-radius: 15px; padding: 1.5rem; cursor: pointer; text-align: center; background: white; transition: all 0.3s ease;">
                                <div style="font-size: 1.25rem; margin-bottom: 0.5rem; color: #374151;"><i class="fas fa-file-upload"></i></div>
                                <div style="font-weight: 600; color: #374151; font-size: 14px;">Import Contacts</div>
                            </div>
                        </div>
                    </div>

                    <!-- Manual Phone Numbers -->
                    <div id="paste-numbers-section" style="margin-bottom: 2rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #374151; font-size: 16px;">Phone Numbers</label>
                        <textarea id="paste-numbers" placeholder="Enter Recipient Numbers....(Number Should Be Separate By New Line)" style="width: 100%; padding: 0.75rem; border: 2px solid #e5e7eb; border-radius: 8px; height: 120px; resize: vertical; font-size: 16px;"></textarea>
                        <div style="font-size: 14px; color: #6b7280; margin-top: 0.5rem;">
                            Total Contacts: <span id="paste-contact-count">0</span>
                        </div>
                    </div>

                    <!-- Groups Section -->
                    <div id="groups-section" style="margin-bottom: 2rem; display: none;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                            <label style="font-weight: 600; color: #374151; font-size: 16px; margin: 0;">Select Contact Groups</label>
                            <div style="display: flex; align-items: center; gap: 1rem;">
                                <span id="selected-groups-count" style="font-size: 14px; color: #6b7280;">0 selected</span>
                                <button type="button" onclick="clearAllGroups()" style="background: #ef4444; color: white; padding: 0.5rem 1rem; border: none; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 500;">Clear All</button>
                            </div>
                        </div>

                        <!-- Search Box -->
                        <div style="margin-bottom: 1rem;">
                            <input type="text" id="group-search" placeholder="🔍 Search contact groups..." style="width: 100%; padding: 0.75rem 1rem; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 14px;" oninput="filterGroups()">
                        </div>

                        <!-- Groups Grid -->
                        <div style="max-height: 300px; overflow-y: auto; border: 2px solid #e5e7eb; border-radius: 10px; padding: 1rem; background: #f9fafb;">
                            @isset($groups)
                                @if(count($groups) > 0)
                                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 0.75rem;">
                                        @foreach($groups as $group)
                                        <label class="group-card" data-group="{{ $group->name }}" style="display: flex; align-items: center; padding: 0.75rem; background: white; border: 2px solid #e5e7eb; border-radius: 8px; cursor: pointer; transition: all 0.2s ease;">
                                            <input type="checkbox" class="group-checkbox" value="{{ $group->id }}" data-count="{{ $group->contacts_count }}" style="margin-right: 0.75rem; width: 16px; height: 16px; accent-color: #3b82f6;">
                                            <div style="flex: 1;">
                                                <div style="font-weight: 500; color: #1f2937; font-size: 14px;">{{ $group->name }}</div>
                                                <div style="font-size: 12px; color: #6b7280;">{{ $group->contacts_count }} contacts</div>
                                            </div>
                                            <div style="margin-left: 0.5rem;">
                                                <i class="fas fa-users" style="color: #3b82f6; font-size: 12px;"></i>
                                            </div>
                                        </label>
                                        @endforeach
                                    </div>
                                @else
                                <div style="text-align: center; padding: 2rem; color: #6b7280;">
                                    <div style="font-size: 2rem; margin-bottom: 1rem; color: #3b82f6;"><i class="fas fa-users"></i></div>
                                    <div style="font-weight: 500; margin-bottom: 0.5rem;">No contact groups available</div>
                                    <div style="font-size: 14px;">Please create contact groups in your account first.</div>
                                </div>
                                @endif
                            @else
                                <div style="text-align: center; padding: 2rem; color: #6b7280;">
                                    <div style="font-size: 2rem; margin-bottom: 1rem; color: #3b82f6;"><i class="fas fa-users"></i></div>
                                    <div style="font-weight: 500; margin-bottom: 0.5rem;">No contact groups available</div>
                                    <div style="font-size: 14px;">Please create contact groups in your account first.</div>
                                </div>
                            @endisset
                        </div>
                        <div style="font-size: 14px; color: #6b7280; margin-top: 0.5rem;">
                            Total Contacts: <span id="group-contact-count">0</span>
                        </div>
                    </div>

                    <!-- Import Section -->
                    <div id="import-section" style="margin-bottom: 2rem; display: none;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #374151; font-size: 16px;">Import File</label>

                        <!-- File Selection and Check Button -->
                        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                            <input type="file" id="import-file" accept=".xlsx,.xls,.csv" style="width: 100%; padding: 0.75rem; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 16px;">
                            <button id="checkDuplicate" type="button" onclick="checkDuplicateImport()" style="background: #3b82f6; color: white; padding: 1rem; border: none; border-radius: 10px; cursor: pointer; font-weight: 600; font-size: 14px; white-space: nowrap;">
                                Check Upload
                                <img id="check_loader" src="{{ asset('images/loading-buffering.gif') }}" alt="" width="20px" style="margin-left: 0.5rem; display: none;">
                            </button>
                        </div>

                        <!-- Hidden inputs for CSV mapping -->
                        <input type="hidden" name="csv_mapping" id="csv_mapping">
                        <input type="hidden" name="upload_validated" id="upload_validated" value="0">

                        <!-- Duplicates Button -->
                        <div style="margin-bottom: 1rem;">
                            <button id="downloadDuplicates" type="button" onclick="downloadDuplicates()" style="background: #10b981; color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px; display: none;">
                                Duplicates & Invalid (<span id="duplicate_count">0</span>)
                            </button>
                        </div>

                        <!-- Import Results Display -->
                        <div id="importedNumbersDisplay" style="display: none; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 1rem; margin-bottom: 1rem;">
                            <div id="import-results-content"></div>
                        </div>

                        <!-- Sample Download -->
                        <div style="font-size: 14px; color: #6b7280;">
                            <a href="{{ route('customer.download.sample', ['type' => 'group']) }}" target="_blank" style="color: #3b82f6; text-decoration: none; font-weight: 500;"><i class="fas fa-download" style="margin-right: 0.5rem;"></i>Download Sample File</a>
                        </div>

                        <!-- Import Contact Count -->
                        <div style="font-size: 14px; color: #6b7280; margin-top: 0.5rem;">
                            Total Contacts: <span id="import-contact-count">0</span>
                        </div>
                    </div>

                    <!-- Suppression List Section -->
                    <div id="suppression-section" style="margin-bottom: 2rem; margin-top: 2rem; padding: 1.5rem; background: #fef3c7; border: 2px solid #fbbf24; border-radius: 12px;">
                        <div style="display: flex; align-items: center; margin-bottom: 1rem;">
                            <i class="fas fa-ban" style="font-size: 1.25rem; color: #d97706; margin-right: 0.75rem;"></i>
                            <div>
                                <label style="font-weight: 600; color: #92400e; font-size: 16px; margin: 0;">Suppression List (Optional)</label>
                                <div style="font-size: 13px; color: #b45309;">Exclude contacts by uploading a file or selecting a group.</div>
                                <div style="font-size: 12px; color: #92400e; margin-top: 0.25rem;">
                                    Works only when the send type is <strong>Import File</strong>.
                                </div>
                            </div>
                        </div>

                        <!-- Suppression Source Toggle -->
                        <div style="display: flex; gap: 1rem; margin-bottom: 1rem;">
                            <label style="display: flex; align-items: center; cursor: pointer; padding: 0.5rem 1rem; border: 2px solid #fbbf24; border-radius: 8px; background: white;">
                                <input type="radio" name="suppression-source" value="file" checked onchange="toggleSuppressionSource()" style="margin-right: 0.5rem;">
                                <i class="fas fa-file-upload" style="margin-right: 0.5rem; color: #d97706;"></i>
                                <span style="font-weight: 500; color: #92400e;">Upload File</span>
                            </label>
                            <label style="display: flex; align-items: center; cursor: pointer; padding: 0.5rem 1rem; border: 2px solid #fbbf24; border-radius: 8px; background: white;">
                                <input type="radio" name="suppression-source" value="group" onchange="toggleSuppressionSource()" style="margin-right: 0.5rem;">
                                <i class="fas fa-users" style="margin-right: 0.5rem; color: #d97706;"></i>
                                <span style="font-weight: 500; color: #92400e;">Select Group</span>
                            </label>
                        </div>

                        <!-- File Selection -->
                        <div id="suppression-file-section" style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
                            <div style="flex: 1; min-width: 200px;">
                                <input type="file" id="suppression-file" accept=".xlsx,.xls,.csv" style="width: 100%; padding: 0.75rem; border: 2px solid #fbbf24; border-radius: 8px; font-size: 14px; background: white;">
                            </div>
                            <button id="validate-suppression-btn" type="button" onclick="validateSuppressionList()" style="background: #d97706; color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px; white-space: nowrap; display: none;">
                                <i class="fas fa-search" style="margin-right: 0.5rem;"></i>Validate & Check
                            </button>
                        </div>

                        <!-- Group Selection -->
                        <div id="suppression-group-section" style="display: none; gap: 1rem; align-items: center; flex-wrap: wrap;">
                            <div style="flex: 1; min-width: 200px;">
                                <select id="suppression-group-select" onchange="onSuppressionGroupChange()" style="width: 100%; padding: 0.75rem; border: 2px solid #fbbf24; border-radius: 8px; font-size: 14px; background: white;">
                                    <option value="">-- Select a group to exclude --</option>
                                    @isset($groups)
                                        @foreach($groups as $group)
                                        <option value="{{ $group->id }}" data-count="{{ $group->contacts_count }}">{{ $group->name }} ({{ $group->contacts_count }} contacts)</option>
                                        @endforeach
                                    @endisset
                                </select>
                            </div>
                            <button id="validate-suppression-group-btn" type="button" onclick="validateSuppressionGroup()" style="background: #d97706; color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px; white-space: nowrap; display: none;">
                                <i class="fas fa-search" style="margin-right: 0.5rem;"></i>Validate & Check
                            </button>
                        </div>

                        <!-- Suppression Status -->
                        <div id="suppression-status" style="margin-top: 1rem; padding: 0.75rem; border-radius: 8px; display: none;"></div>
                    </div>
                </div>

                <!-- Step 3: Message Content -->
                <div class="wizard-step" id="step-3" style="display: none; max-width: 800px; margin: 0 auto;">
                    <h2 style="font-size: 1.75rem; font-weight: bold; margin-bottom: 1.5rem; color: #1f2937; text-align: center;">Message Content</h2>

                    <!-- Template Selection -->
                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #374151; font-size: 16px;">Quick Templates</label>
                        <select id="template-select" style="width: 100%; padding: 0.75rem; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 16px;" onchange="loadTemplate()">
                            <option value="">Select a template...</option>
                            @isset($templates)
                                @foreach($templates as $template)
                                <option value="{{ $template->id }}" data-body="{{ $template->body ?? '' }}">{{ $template->title }}</option>
                                @endforeach
                            @endisset
                        </select>
                    </div>

                    <!-- Message Body -->
                    <div style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #374151; font-size: 16px;">Message Body</label>
                        <textarea id="message-content" placeholder="Type your message here..." style="width: 100%; padding: 0.75rem; border: 2px solid #e5e7eb; border-radius: 8px; height: 200px; resize: vertical; font-size: 16px;" oninput="updateCharCount(); updateLivePreview();" onkeyup="updateLivePreview();"></textarea>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.5rem;">
                            <div style="font-size: 14px; color: #6b7280;">
                                <span id="sms-count">1</span> SMS (<span id="char-count">0</span>) Characters left
                            </div>
                        </div>
                    </div>

                    <!-- Link Tracking (optional) -->
                    <div id="link-tracking-section" style="display: none; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 1rem; margin-bottom: 1rem;">
                        <div style="font-weight: 600; color: #1d4ed8; margin-bottom: 0.5rem;">
                            <i class="fas fa-link" style="margin-right: 0.5rem;"></i>Link detected
                        </div>
                        <label style="display: flex; align-items: flex-start; cursor: pointer;">
                            <input type="checkbox" id="track-links-checkbox" checked style="margin-right: 0.75rem; width: 16px; height: 16px; margin-top: 2px;">
                            <div>
                                <div style="font-weight: 600; color: #1e3a8a; margin-bottom: 0.25rem;">Track link clicks</div>
                                <div style="font-size: 14px; color: #475569;">
                                    If turned off, the original link is sent (no click tracking). This can allow faster bulk sending when the message stays identical.
                                </div>
                            </div>
                        </label>
                    </div>

                    <!-- Template Variables -->
                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #374151; font-size: 16px;">Template Variables</label>
                        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                            @foreach(sms_template_variables() as $key => $variable)
                            <button type="button" onclick="insertVariable('{{ $key }}')" style="background: #3b82f6; color: white; padding: 0.5rem 1rem; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 500;">
                                {{ ucfirst(str_replace('_', ' ', $variable)) }}
                            </button>
                            @endforeach
                        </div>
                    </div>

                    <!-- MMS Upload -->
                    <div id="mms-upload" style="margin-bottom: 2rem; display: none;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #374151; font-size: 16px;">Media Files</label>

                        <!-- Upload Area -->
                        <div id="upload-area" style="border: 2px dashed #d1d5db; border-radius: 10px; padding: 3rem; text-align: center; cursor: pointer; transition: all 0.3s ease;" onclick="document.getElementById('media-files').click()">
                            <input type="file" id="media-files" multiple accept="application/pdf,image/*,video/*" style="display: none;" onchange="handleFileUpload(this)">
                            <div id="upload-icon" style="font-size: 3rem; margin-bottom: 1rem;">📁</div>
                            <div id="upload-title" style="font-weight: 600; margin-bottom: 0.5rem; font-size: 18px;">Click to upload media files</div>
                            <div id="upload-subtitle" style="font-size: 14px; color: #6b7280;">Images (JPG, PNG, GIF), Videos (MP4, MOV), PDFs - up to 50MB</div>
                        </div>

                        <!-- Uploaded Files Display -->
                        <div id="uploaded-files" style="margin-top: 1rem;"></div>
                    </div>
                </div>

                <!-- Step 4: Review & Send -->
                <div class="wizard-step" id="step-4" style="display: none; max-width: 800px; margin: 0 auto;">
                    <h2 style="font-size: 1.75rem; font-weight: bold; margin-bottom: 1.5rem; color: #1f2937; text-align: center;">Review & Send</h2>

                    <div style="background: #f9fafb; border-radius: 15px; padding: 2rem; margin-bottom: 2rem; border: 1px solid #e5e7eb;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                            <h3 style="font-weight: 600; color: #374151; font-size: 18px; margin: 0;">Campaign Summary</h3>
                        </div>
                        <div style="space-y: 1rem;">
                            <div style="margin-bottom: 1rem;"><strong>Title:</strong> <span id="review-title">-</span></div>
                            <div style="margin-bottom: 1rem;"><strong>Type:</strong> <span id="review-type">-</span></div>
                            <div style="margin-bottom: 1rem;"><strong>From:</strong> <span id="review-from">-</span></div>
                            <div style="margin-bottom: 1rem;"><strong>Recipients:</strong> <span id="review-recipients">-</span></div>
                            <div style="margin-bottom: 1rem;"><strong>Message:</strong> <span id="review-message">-</span></div>
                        </div>
                    </div>

                    <!-- Test Send Section -->
                    <div style="background: #eff6ff; border-radius: 15px; padding: 2rem; margin-bottom: 2rem; border: 1px solid #bfdbfe;">
                        <div style="display: flex; align-items: center; margin-bottom: 1.25rem;">
                            <div style="width: 40px; height: 40px; background: #3b82f6; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 12px;">
                                <i class="fas fa-vial" style="color: white; font-size: 16px;"></i>
                            </div>
                            <div>
                                <h3 style="font-weight: 600; color: #1e40af; font-size: 16px; margin: 0;">Send a Test Message</h3>
                                <p style="color: #3b82f6; font-size: 12px; margin: 0;">Preview how your campaign will look before sending to everyone</p>
                            </div>
                        </div>

                        <div style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap;">
                            <div style="flex: 1; min-width: 220px;">
                                <label style="display: block; font-size: 12px; font-weight: 600; color: #374151; margin-bottom: 6px;">
                                    Phone Number(s)
                                </label>
                                <input
                                    type="text"
                                    id="test-send-numbers"
                                    placeholder="e.g. 8176662444, 2145551234"
                                    style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; color: #1f2937; background: white; outline: none; transition: border-color 0.2s; box-sizing: border-box;"
                                    onfocus="this.style.borderColor='#3b82f6'; this.style.boxShadow='0 0 0 3px rgba(59,130,246,0.1)';"
                                    onblur="this.style.borderColor='#d1d5db'; this.style.boxShadow='none';"
                                >
                                <p style="font-size: 11px; color: #6b7280; margin: 4px 0 0 0;">Separate multiple numbers with commas (max 3)</p>
                            </div>
                            <div style="flex-shrink: 0;">
                                <button
                                    type="button"
                                    id="test-send-btn"
                                    onclick="sendTestMessage()"
                                    style="background: #3b82f6; color: white; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px; display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s ease; box-shadow: 0 1px 3px rgba(59,130,246,0.3);"
                                    onmouseover="this.style.background='#2563eb';"
                                    onmouseout="this.style.background='#3b82f6';"
                                >
                                    <i class="fas fa-paper-plane" style="font-size: 12px;"></i>
                                    Send Test
                                </button>
                            </div>
                        </div>

                        <!-- Test Send Status -->
                        <div id="test-send-status" style="display: none; margin-top: 14px; padding: 12px 16px; border-radius: 8px; font-size: 13px; display: none;">
                        </div>
                    </div>

                    <div style="background: #fef3c7; border-radius: 15px; padding: 1.5rem; margin-bottom: 2rem; border: 1px solid #fbbf24;">
                        <div style="display: flex; align-items: center;">
                            <div style="font-size: 1.5rem; margin-right: 1rem; color: #f59e0b;"><i class="fas fa-exclamation-triangle"></i></div>
                            <div style="font-size: 14px; color: #92400e;">
                                <strong>Important:</strong> Please review all details before sending. This action cannot be undone.
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Navigation -->
            <div style="border-top: 1px solid #e5e7eb; padding: 1.5rem 1rem; background: #f9fafb;">
                <div style="max-width: 800px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center;">
                    <button id="prev-btn" onclick="prevStep()" style="background: #f8fafc; color: #374151; padding: 0.75rem 1.5rem; border: 1px solid #e2e8f0; border-radius: 6px; cursor: pointer; font-weight: 500; font-size: 14px; display: none; transition: all 0.2s ease; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);">
                        <i class="fas fa-arrow-left" style="margin-right: 0.5rem; font-size: 12px;"></i>Previous
                    </button>
                    <div style="flex: 1;"></div>
                    <button id="next-btn" onclick="nextStep()" style="background: #3b82f6; color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 6px; cursor: pointer; font-weight: 500; font-size: 14px; transition: all 0.2s ease; box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);">
                        Next Step<i class="fas fa-arrow-right" style="margin-left: 0.5rem; font-size: 12px;"></i>
                    </button>
                    <button id="send-btn" onclick="sendCampaign()" style="background: #10b981; color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 6px; cursor: pointer; font-weight: 500; display: none; font-size: 14px; transition: all 0.2s ease; box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);">
                        <i class="fas fa-paper-plane" style="margin-right: 0.5rem; font-size: 12px;"></i>Send Campaign
                    </button>
                </div>
            </div>

        </div>

    </div>

    <!-- Right Panel - Live Preview -->
    <div class="preview-panel">
        <!-- Preview Card Container -->
        <div style="background: linear-gradient(135deg, #1f2937 0%, #111827 100%); border-radius: 16px; padding: 1.5rem; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2); position: relative; overflow: hidden;">
            <!-- Top accent line -->
            <div style="position: absolute; top: 0; left: 0; right: 0; height: 1px; background: linear-gradient(90deg, transparent 0%, rgba(59, 130, 246, 0.5) 50%, transparent 100%);"></div>

            <div style="text-align: center; margin-bottom: 1rem;">
                <h3 style="color: white; font-size: 1.125rem; font-weight: 600; margin: 0 0 0.25rem 0;">
                    <i class="fas fa-mobile-alt" style="margin-right: 0.5rem;"></i>Live Preview
                </h3>
                <p style="color: #9ca3af; font-size: 0.75rem; margin: 0;">Updates as you type</p>
            </div>

            <div class="phone-preview">
            <div class="phone-screen">
                <div class="phone-header">
                    <i class="fas fa-signal" style="margin-right: 0.5rem;"></i>
                    Messages
                    <i class="fas fa-battery-full" style="margin-left: 0.5rem;"></i>
                </div>

                <div class="message-preview">
                    <div class="preview-sender" id="live-preview-sender">
                        <i class="fas fa-user-circle" style="margin-right: 0.25rem;"></i>
                        <span id="live-sender-name">Your Campaign</span>
                    </div>
                    <div class="preview-message" id="live-preview-message">
                        Start typing your message to see the preview...
                    </div>
                    <div id="live-preview-media" style="display: none;">
                        <img id="live-media-preview" class="preview-media" style="display: none;" />
                        <video id="live-video-preview" class="preview-media" style="display: none;" controls></video>
                    </div>
                    <div style="text-align: right; margin-top: 0.5rem; font-size: 11px; color: #9ca3af;">
                        <span id="live-preview-time">Now</span> <i class="fas fa-check" style="color: #10b981;"></i>
                    </div>
                </div>

                <!-- Message Info Panel -->
                <div style="margin: 1rem; padding: 0.75rem; background: #f3f4f6; border-radius: 8px; font-size: 12px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                        <span style="font-weight: 500; color: #374151;">Type:</span>
                        <span id="live-message-type" style="color: #6b7280;">SMS</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                        <span style="font-weight: 500; color: #374151;">Characters:</span>
                        <span id="live-char-count" style="color: #6b7280;">0</span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="font-weight: 500; color: #374151;">SMS Parts:</span>
                        <span id="live-sms-parts" style="color: #6b7280;">1</span>
                    </div>
                </div>
            </div>
        </div>

            <div style="text-align: center; margin-top: 1rem;">
                <div style="background: rgba(255,255,255,0.1); border-radius: 8px; padding: 0.75rem; backdrop-filter: blur(10px); margin-bottom: 0.75rem;">
                    <div style="color: white; font-size: 0.8rem; font-weight: 500; margin-bottom: 0.25rem;">
                        <i class="fas fa-info-circle" style="margin-right: 0.5rem;"></i>Preview Tips
                    </div>
                    <div style="color: #9ca3af; font-size: 0.7rem; line-height: 1.3;">
                        • SMS: 160 characters max<br>
                        • MMS: Supports images & 1600 chars<br>
                        • Changes appear instantly
                    </div>
                </div>

                <div style="background: rgba(255,255,255,0.05); border-radius: 6px; padding: 0.5rem;">
                    <div style="color: #9ca3af; font-size: 0.7rem; display: flex; justify-content: space-between; align-items: center;">
                        <span><i class="fas fa-clock" style="margin-right: 0.25rem;"></i>Live Updates</span>
                        <span><i class="fas fa-check-circle" style="color: #10b981; margin-right: 0.25rem;"></i>Active</span>
                    </div>
                </div>
            </div>
        </div> <!-- Close card container -->
    </div>
</div>
</div>

<!-- Suppression List Alert Modal -->
<div id="suppression-alert-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.75); z-index: 9999; align-items: center; justify-content: center;">
    <div style="background: white; border-radius: 16px; padding: 2.5rem; text-align: center; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); max-width: 550px; width: 90%; max-height: 80vh; overflow-y: auto;">
        <!-- Warning Icon -->
        <div style="margin: 0 auto 1.5rem; width: 80px; height: 80px; background: #fef3c7; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
            <i class="fas fa-exclamation-triangle" style="font-size: 2rem; color: #d97706;"></i>
        </div>

        <!-- Heading -->
        <h3 style="margin: 0 0 1rem 0; font-size: 22px; font-weight: 700; color: #111827;">
            Suppression Matches Found
        </h3>

        <!-- Stats -->
        <div id="suppression-stats" style="margin-bottom: 1.5rem; padding: 1rem; background: #fef3c7; border-radius: 8px;">
            <span id="suppression-match-count" style="font-weight: 700; font-size: 1.5rem; color: #d97706;">0</span>
            <span style="color: #92400e;"> contacts match your suppression list</span>
            <span id="suppression-match-percent" style="display: block; font-size: 14px; color: #b45309; margin-top: 0.25rem;"></span>
        </div>

        <!-- Matched Numbers List -->
        <div id="suppression-matched-list" style="text-align: left; margin-bottom: 1.5rem; max-height: 200px; overflow-y: auto; background: #f9fafb; border-radius: 8px; padding: 1rem;">
            <div style="font-weight: 600; color: #374151; margin-bottom: 0.5rem; font-size: 14px;">Matched Numbers:</div>
            <div id="suppression-numbers-display" style="font-family: monospace; font-size: 13px; color: #6b7280;"></div>
        </div>

        <!-- Description -->
        <p style="margin: 0 0 1.5rem 0; font-size: 14px; color: #6b7280; line-height: 1.6;">
            These contacts will be excluded from your campaign. You can either remove them from your recipient list or proceed anyway.
        </p>

        <!-- Buttons -->
        <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
            <button onclick="removeSuppressedNumbers()" style="background: #dc2626; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 15px; font-weight: 600; transition: background 0.2s;" onmouseover="this.style.background='#b91c1c'" onmouseout="this.style.background='#dc2626'">
                <i class="fas fa-trash" style="margin-right: 0.5rem;"></i>Remove Matched Contacts
            </button>
            <button onclick="continueWithSuppressed()" style="background: #6b7280; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 15px; font-weight: 600; transition: background 0.2s;" onmouseover="this.style.background='#4b5563'" onmouseout="this.style.background='#6b7280'">
                Proceed Anyway
            </button>
            <button onclick="closeSuppressionModal()" style="background: #f3f4f6; color: #374151; border: 1px solid #d1d5db; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 15px; font-weight: 500; transition: background 0.2s;" onmouseover="this.style.background='#e5e7eb'" onmouseout="this.style.background='#f3f4f6'">
                Cancel
            </button>
        </div>
    </div>
</div>

<script>
let currentStep = 1;
const totalSteps = 4;
let formData = {
    title: '',
    messageType: 'sms',
    schedule: 'now',
    fromNumber: '',
    recipientType: 'manual',
    recipients: '',
    message: '',
    trackLinks: true
};

// ============================================
// SUPPRESSION LIST FUNCTIONALITY (ES5 Compatible)
// ============================================
var suppressionNumbers = [];           // Normalized phone numbers from suppression list
var suppressionMatchedNumbers = [];    // Numbers that match between recipient and suppression
var suppressedContactsToRemove = [];   // Array of contacts to exclude during import
window.suppressedContactsToRemove = suppressedContactsToRemove; // Expose to global scope
var importedGroupId = null;            // Group ID from large file import (used for backend suppression check)

// Normalize phone number to E.164 format (11 digits starting with 1 for US)
function normalizeUSPhoneNumber(phoneNumber) {
    if (!phoneNumber) return '';
    
    // Convert to string and remove all non-digit characters
    var digitsOnly = String(phoneNumber).replace(/\D/g, '');
    
    // Handle US phone numbers
    if (digitsOnly.length === 10) {
        return '1' + digitsOnly;
    } else if (digitsOnly.length === 11 && digitsOnly.substring(0, 1) === '1') {
        return digitsOnly;
    } else if (digitsOnly.length >= 10) {
        return '1' + digitsOnly.substring(digitsOnly.length - 10);
    }
    
    return digitsOnly;
}

// Handle suppression file selection
function handleSuppressionFileSelect(input) {
    var file = input.files[0];
    var statusDiv = document.getElementById('suppression-status');
    var validateBtn = document.getElementById('validate-suppression-btn');
    
    if (file) {
        // Show file info and validate button
        statusDiv.innerHTML = '<i class="fas fa-file" style="margin-right: 0.5rem; color: #d97706;"></i>File selected: <strong>' + file.name + '</strong> (' + formatFileSizeSupp(file.size) + ')';
        statusDiv.style.display = 'block';
        statusDiv.style.background = '#fef9c3';
        statusDiv.style.color = '#92400e';
        validateBtn.style.display = 'inline-block';
        
        // Reset previous suppression data
        suppressionNumbers = [];
        suppressionMatchedNumbers = [];
        suppressedContactsToRemove = [];
        window.suppressedContactsToRemove = suppressedContactsToRemove;
        
        console.log('Suppression file selected:', file.name);
    } else {
        statusDiv.style.display = 'none';
        validateBtn.style.display = 'none';
    }
}

// Format file size helper
function formatFileSizeSupp(bytes) {
    if (bytes === 0) return '0 Bytes';
    var k = 1024;
    var sizes = ['Bytes', 'KB', 'MB', 'GB'];
    var i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

// Parse suppression file and extract phone numbers
function parseSuppressionFile(file) {
    return new Promise(function(resolve, reject) {
        var numbers = [];
        var extension = file.name.split('.').pop().toLowerCase();
        
        if (extension === 'csv') {
            // Parse CSV using PapaParse
            if (typeof Papa === 'undefined') {
                reject('PapaParse library not loaded');
                return;
            }
            
            Papa.parse(file, {
                header: true,
                skipEmptyLines: true,
                complete: function(results) {
                    console.log('CSV parsed, rows:', results.data.length);
                    
                    results.data.forEach(function(row) {
                        // Try common phone column names
                        var phoneValue = row.phone || row.Phone || row.PHONE || 
                                        row.number || row.Number || row.NUMBER ||
                                        row.mobile || row.Mobile || row.MOBILE ||
                                        row.cell || row.Cell || row.CELL ||
                                        row.telephone || row.Telephone ||
                                        Object.values(row)[0]; // First column as fallback
                        
                        if (phoneValue) {
                            var normalized = normalizeUSPhoneNumber(phoneValue);
                            if (normalized && normalized.length >= 10) {
                                numbers.push(normalized);
                            }
                        }
                    });
                    
                    // Remove duplicates manually (ES5 compatible)
                    var uniqueNumbers = [];
                    var seen = {};
                    for (var i = 0; i < numbers.length; i++) {
                        if (!seen[numbers[i]]) {
                            uniqueNumbers.push(numbers[i]);
                            seen[numbers[i]] = true;
                        }
                    }
                    
                    resolve(uniqueNumbers);
                },
                error: function(error) {
                    reject('CSV parse error: ' + error.message);
                }
            });
        } else if (extension === 'xlsx' || extension === 'xls') {
            // Parse Excel using SheetJS
            if (typeof XLSX === 'undefined') {
                reject('XLSX library not loaded');
                return;
            }
            
            var reader = new FileReader();
            reader.onload = function(e) {
                try {
                    var workbook = XLSX.read(e.target.result, { type: 'binary' });
                    var firstSheet = workbook.Sheets[workbook.SheetNames[0]];
                    var data = XLSX.utils.sheet_to_json(firstSheet, { header: 1 });
                    
                    console.log('Excel parsed, rows:', data.length);
                    
                    // Find phone column (check headers or use first column)
                    var phoneColIndex = 0;
                    if (data.length > 0 && Array.isArray(data[0])) {
                        var headers = data[0];
                        for (var h = 0; h < headers.length; h++) {
                            var headerLower = String(headers[h]).toLowerCase();
                            if (headerLower.indexOf('phone') !== -1 || 
                                headerLower.indexOf('number') !== -1 ||
                                headerLower.indexOf('mobile') !== -1 ||
                                headerLower.indexOf('cell') !== -1) {
                                phoneColIndex = h;
                                break;
                            }
                        }
                    }
                    
                    // Extract phone numbers (skip header row)
                    for (var r = 1; r < data.length; r++) {
                        if (data[r] && data[r][phoneColIndex]) {
                            var normalized = normalizeUSPhoneNumber(data[r][phoneColIndex]);
                            if (normalized && normalized.length >= 10) {
                                numbers.push(normalized);
                            }
                        }
                    }
                    
                    // Remove duplicates
                    var uniqueNumbers = [];
                    var seen = {};
                    for (var i = 0; i < numbers.length; i++) {
                        if (!seen[numbers[i]]) {
                            uniqueNumbers.push(numbers[i]);
                            seen[numbers[i]] = true;
                        }
                    }
                    
                    resolve(uniqueNumbers);
                } catch (err) {
                    reject('Excel parse error: ' + err.message);
                }
            };
            reader.onerror = function() {
                reject('File read error');
            };
            reader.readAsBinaryString(file);
        } else {
            reject('Unsupported file format: ' + extension);
        }
    });
}

// Parse import file for suppression comparison
function parseImportForSuppressionCheck(file, csvMapping) {
    return new Promise(function(resolve, reject) {
        var numbers = [];
        var extension = file.name.split('.').pop().toLowerCase();
        
        // Get the phone column from CSV mapping
        var phoneColumn = 'phone';
        if (csvMapping) {
            try {
                var mapping = typeof csvMapping === 'string' ? JSON.parse(csvMapping) : csvMapping;
                phoneColumn = mapping.phone || mapping.number || 'phone';
            } catch (e) {
                console.log('Error parsing CSV mapping:', e);
            }
        }
        
        if (extension === 'csv') {
            if (typeof Papa === 'undefined') {
                reject('PapaParse library not loaded');
                return;
            }
            
            Papa.parse(file, {
                header: true,
                skipEmptyLines: true,
                complete: function(results) {
                    console.log('Import CSV parsed for suppression check, rows:', results.data.length);
                    
                    results.data.forEach(function(row) {
                        // Try mapped column first, then common names
                        var phoneValue = row[phoneColumn] || 
                                        row.phone || row.Phone || row.PHONE || 
                                        row.number || row.Number || row.NUMBER ||
                                        Object.values(row)[0];
                        
                        if (phoneValue) {
                            var normalized = normalizeUSPhoneNumber(phoneValue);
                            if (normalized && normalized.length >= 10) {
                                numbers.push(normalized);
                            }
                        }
                    });
                    
                    resolve(numbers);
                },
                error: function(error) {
                    reject('CSV parse error: ' + error.message);
                }
            });
        } else if (extension === 'xlsx' || extension === 'xls') {
            if (typeof XLSX === 'undefined') {
                reject('XLSX library not loaded');
                return;
            }
            
            var reader = new FileReader();
            reader.onload = function(e) {
                try {
                    var workbook = XLSX.read(e.target.result, { type: 'binary' });
                    var firstSheet = workbook.Sheets[workbook.SheetNames[0]];
                    var data = XLSX.utils.sheet_to_json(firstSheet, { header: 1 });
                    
                    // Find phone column
                    var phoneColIndex = 0;
                    if (data.length > 0 && Array.isArray(data[0])) {
                        var headers = data[0];
                        for (var h = 0; h < headers.length; h++) {
                            var headerStr = String(headers[h]).toLowerCase();
                            if (headerStr === phoneColumn.toLowerCase() ||
                                headerStr.indexOf('phone') !== -1 || 
                                headerStr.indexOf('number') !== -1) {
                                phoneColIndex = h;
                                break;
                            }
                        }
                    }
                    
                    for (var r = 1; r < data.length; r++) {
                        if (data[r] && data[r][phoneColIndex]) {
                            var normalized = normalizeUSPhoneNumber(data[r][phoneColIndex]);
                            if (normalized && normalized.length >= 10) {
                                numbers.push(normalized);
                            }
                        }
                    }
                    
                    resolve(numbers);
                } catch (err) {
                    reject('Excel parse error: ' + err.message);
                }
            };
            reader.onerror = function() {
                reject('File read error');
            };
            reader.readAsBinaryString(file);
        } else {
            reject('Unsupported file format');
        }
    });
}

// Main validation function - compares suppression list with recipients
function validateSuppressionList() {
    var suppressionFile = document.getElementById('suppression-file').files[0];
    var statusDiv = document.getElementById('suppression-status');
    
    if (!suppressionFile) {
        showNotification('Please select a suppression list file first', 'warning', 'File Required');
        return;
    }
    
    // Show loading
    statusDiv.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right: 0.5rem;"></i>Parsing suppression list...';
    statusDiv.style.display = 'block';
    statusDiv.style.background = '#eff6ff';
    statusDiv.style.color = '#1e40af';
    
    // Parse suppression file
    parseSuppressionFile(suppressionFile)
        .then(function(suppNumbers) {
            suppressionNumbers = suppNumbers;
            console.log('Suppression list loaded:', suppNumbers.length, 'numbers');
            
            // Get recipient numbers based on recipient type
            var recipientType = formData.recipientType;
            
            if (recipientType === 'import_xls') {
                // Check import file
                var importFile = document.getElementById('import-file').files[0];
                if (!importFile) {
                    statusDiv.innerHTML = '<i class="fas fa-exclamation-circle" style="margin-right: 0.5rem; color: #d97706;"></i>Please upload and validate your import file first.';
                    statusDiv.style.background = '#fef3c7';
                    statusDiv.style.color = '#92400e';
                    return;
                }
                
                // Check if file was validated and we have a group ID (large file was processed)
                var fileSizeThreshold = 2 * 1024 * 1024; // 2MB
                if (importFile.size > fileSizeThreshold || importedGroupId) {
                    console.log('Large file mode - using backend comparison');
                    
                    // Check if import has completed
                    if (!importFileValidated || !importedGroupId) {
                        statusDiv.innerHTML = '<i class="fas fa-exclamation-circle" style="margin-right: 0.5rem; color: #d97706;"></i>Please wait for the import file to finish processing first, then try again.';
                        statusDiv.style.background = '#fef3c7';
                        statusDiv.style.color = '#92400e';
                        return;
                    }
                    
                    // Use backend API to compare suppression list with imported contacts
                    statusDiv.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right: 0.5rem;"></i>Comparing ' + suppNumbers.length + ' suppression numbers with imported contacts...';
                    
                    checkSuppressionViaBackend(suppNumbers, importedGroupId);
                    return;
                }
                
                // Small file - do client-side comparison
                statusDiv.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right: 0.5rem;"></i>Loaded ' + suppNumbers.length + ' numbers. Checking for matches...';
                
                var csvMapping = document.getElementById('csv_mapping').value;
                parseImportForSuppressionCheck(importFile, csvMapping)
                    .then(function(recipientNumbers) {
                        checkSuppressionMatches(suppNumbers, recipientNumbers);
                    })
                    .catch(function(err) {
                        console.error('Import parse error:', err);
                        // Fallback to backend filtering on parse error
                        console.log('Client-side parse failed, falling back to backend filtering');
                        suppressedContactsToRemove = suppNumbers.slice();
                        window.suppressedContactsToRemove = suppressedContactsToRemove;
                        
                        statusDiv.innerHTML = '<i class="fas fa-check-circle" style="margin-right: 0.5rem; color: #059669;"></i><strong>' + suppNumbers.length + '</strong> numbers loaded. These will be filtered during campaign processing.';
                        statusDiv.style.background = '#dcfce7';
                        statusDiv.style.color = '#15803d';
                    });
            } else if (recipientType === 'paste_number') {
                statusDiv.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right: 0.5rem;"></i>Loaded ' + suppNumbers.length + ' numbers. Checking for matches...';
                
                // Parse pasted numbers
                var pasteText = document.getElementById('paste-numbers').value;
                var recipientNumbers = [];
                var lines = pasteText.split(/[\n\r,]+/);
                
                for (var i = 0; i < lines.length; i++) {
                    var normalized = normalizeUSPhoneNumber(lines[i].trim());
                    if (normalized && normalized.length >= 10) {
                        recipientNumbers.push(normalized);
                    }
                }
                
                checkSuppressionMatches(suppNumbers, recipientNumbers);
            } else if (recipientType === 'group') {
                // For groups, store suppression numbers for backend filtering
                suppressedContactsToRemove = suppNumbers.slice();
                window.suppressedContactsToRemove = suppressedContactsToRemove;
                
                statusDiv.innerHTML = '<i class="fas fa-check-circle" style="margin-right: 0.5rem; color: #059669;"></i><strong>' + suppNumbers.length + '</strong> numbers loaded from suppression list. These will be filtered during campaign processing.';
                statusDiv.style.background = '#dcfce7';
                statusDiv.style.color = '#15803d';
            }
        })
        .catch(function(err) {
            console.error('Suppression parse error:', err);
            statusDiv.innerHTML = '<i class="fas fa-times-circle" style="margin-right: 0.5rem; color: #dc2626;"></i>Error parsing suppression file: ' + err;
            statusDiv.style.background = '#fef2f2';
            statusDiv.style.color = '#dc2626';
        });
}

// Compare suppression list with recipient numbers
function checkSuppressionMatches(suppNumbers, recipientNumbers) {
    var statusDiv = document.getElementById('suppression-status');
    var matchedNumbers = [];
    
    // Create lookup set from suppression numbers
    var suppSet = {};
    for (var i = 0; i < suppNumbers.length; i++) {
        suppSet[suppNumbers[i]] = true;
    }
    
    // Find matches
    for (var j = 0; j < recipientNumbers.length; j++) {
        if (suppSet[recipientNumbers[j]]) {
            matchedNumbers.push(recipientNumbers[j]);
        }
    }
    
    // Remove duplicates from matches
    var uniqueMatches = [];
    var seenMatches = {};
    for (var k = 0; k < matchedNumbers.length; k++) {
        if (!seenMatches[matchedNumbers[k]]) {
            uniqueMatches.push(matchedNumbers[k]);
            seenMatches[matchedNumbers[k]] = true;
        }
    }
    
    suppressionMatchedNumbers = uniqueMatches;
    
    console.log('Suppression check complete:', uniqueMatches.length, 'matches out of', recipientNumbers.length, 'recipients');
    
    if (uniqueMatches.length > 0) {
        // Show alert modal
        var matchPercent = ((uniqueMatches.length / recipientNumbers.length) * 100).toFixed(1);
        showSuppressionMatchAlert(uniqueMatches, matchPercent, recipientNumbers.length);
        
        statusDiv.innerHTML = '<i class="fas fa-exclamation-triangle" style="margin-right: 0.5rem; color: #dc2626;"></i><strong>' + uniqueMatches.length + '</strong> suppressed contacts found! (' + matchPercent + '%)';
        statusDiv.style.background = '#fef2f2';
        statusDiv.style.color = '#dc2626';
    } else {
        // No matches - success
        statusDiv.innerHTML = '<i class="fas fa-check-circle" style="margin-right: 0.5rem; color: #059669;"></i>No matches found. Your suppression list has been validated.';
        statusDiv.style.background = '#dcfce7';
        statusDiv.style.color = '#15803d';
        
        showNotification('No suppressed contacts found in your recipient list!', 'success', 'Validation Complete');
    }
}

// Check suppression list via backend API (for large files)
function checkSuppressionViaBackend(suppNumbers, groupId) {
    var statusDiv = document.getElementById('suppression-status');
    
    var formData = new FormData();
    formData.append('group_id', groupId);
    formData.append('suppression_numbers', JSON.stringify(suppNumbers));
    formData.append('_token', '{{ csrf_token() }}');
    
    fetch('{{ route("customer.campaign.check.suppression") }}', {
        method: 'POST',
        body: formData
    })
    .then(function(response) { return response.json(); })
    .then(function(data) {
        if (data.error) {
            statusDiv.innerHTML = '<i class="fas fa-times-circle" style="margin-right: 0.5rem; color: #dc2626;"></i>Error: ' + data.error;
            statusDiv.style.background = '#fef2f2';
            statusDiv.style.color = '#dc2626';
            return;
        }
        
        console.log('Backend suppression check complete:', data.match_count, 'matches out of', data.total_contacts, 'contacts');
        
        if (data.match_count > 0) {
            // Store matched numbers for removal
            suppressionMatchedNumbers = data.matches;
            
            // Show alert modal
            showSuppressionMatchAlert(data.matches, data.match_percent, data.total_contacts);
            
            statusDiv.innerHTML = '<i class="fas fa-exclamation-triangle" style="margin-right: 0.5rem; color: #dc2626;"></i><strong>' + data.match_count + '</strong> suppressed contacts found! (' + data.match_percent + '%)';
            statusDiv.style.background = '#fef2f2';
            statusDiv.style.color = '#dc2626';
        } else {
            // No matches - success
            statusDiv.innerHTML = '<i class="fas fa-check-circle" style="margin-right: 0.5rem; color: #059669;"></i>No matches found. Your suppression list has been validated against ' + data.total_contacts + ' contacts.';
            statusDiv.style.background = '#dcfce7';
            statusDiv.style.color = '#15803d';
            
            showNotification('No suppressed contacts found in your recipient list!', 'success', 'Validation Complete');
        }
    })
    .catch(function(err) {
        console.error('Backend suppression check error:', err);
        statusDiv.innerHTML = '<i class="fas fa-times-circle" style="margin-right: 0.5rem; color: #dc2626;"></i>Error checking suppression list. Please try again.';
        statusDiv.style.background = '#fef2f2';
        statusDiv.style.color = '#dc2626';
    });
}

// Show suppression match alert modal
function showSuppressionMatchAlert(matchedNumbers, matchPercent, totalRecipients) {
    var modal = document.getElementById('suppression-alert-modal');
    var countSpan = document.getElementById('suppression-match-count');
    var percentSpan = document.getElementById('suppression-match-percent');
    var numbersDisplay = document.getElementById('suppression-numbers-display');
    
    countSpan.textContent = matchedNumbers.length;
    percentSpan.textContent = matchPercent + '% of ' + totalRecipients + ' recipients';
    
    // Display up to 20 matched numbers
    var displayNumbers = matchedNumbers.slice(0, 20);
    var displayHtml = '';
    for (var i = 0; i < displayNumbers.length; i++) {
        displayHtml += displayNumbers[i];
        if (i < displayNumbers.length - 1) displayHtml += ', ';
    }
    if (matchedNumbers.length > 20) {
        displayHtml += '... and ' + (matchedNumbers.length - 20) + ' more';
    }
    numbersDisplay.textContent = displayHtml;
    
    modal.style.display = 'flex';
}

// Close suppression modal
function closeSuppressionModal() {
    document.getElementById('suppression-alert-modal').style.display = 'none';
}

// Remove suppressed numbers from recipient list
function removeSuppressedNumbers() {
    var statusDiv = document.getElementById('suppression-status');
    
    if (formData.recipientType === 'paste_number') {
        // Remove from paste textarea
        var pasteTextarea = document.getElementById('paste-numbers');
        var pasteText = pasteTextarea.value;
        var lines = pasteText.split(/[\n\r]+/);
        var filteredLines = [];
        
        // Create lookup for matched numbers
        var matchedSet = {};
        for (var i = 0; i < suppressionMatchedNumbers.length; i++) {
            matchedSet[suppressionMatchedNumbers[i]] = true;
        }
        
        // Filter out matched numbers
        for (var j = 0; j < lines.length; j++) {
            var normalized = normalizeUSPhoneNumber(lines[j].trim());
            if (!matchedSet[normalized]) {
                filteredLines.push(lines[j]);
            }
        }
        
        pasteTextarea.value = filteredLines.join('\n');
        updateContactCount();
        
        statusDiv.innerHTML = '<i class="fas fa-check-circle" style="margin-right: 0.5rem; color: #059669;"></i>Removed ' + suppressionMatchedNumbers.length + ' suppressed contacts from paste.';
        statusDiv.style.background = '#dcfce7';
        statusDiv.style.color = '#15803d';
        
        showNotification('Removed ' + suppressionMatchedNumbers.length + ' suppressed contacts!', 'success', 'Contacts Removed');
        
    } else if (formData.recipientType === 'import_xls') {
        // Store matched contacts for backend filtering
        suppressedContactsToRemove = suppressionMatchedNumbers.slice();
        window.suppressedContactsToRemove = suppressedContactsToRemove;
        
        // Update contact count display
        var importCountSpan = document.getElementById('import-contact-count');
        var currentCount = parseInt(importCountSpan.textContent) || 0;
        var removedCount = suppressionMatchedNumbers.length;
        var newCount = Math.max(0, currentCount - removedCount);
        importCountSpan.textContent = newCount;
        
        // Update the import results display (Imported/Skipped/Total grid)
        var resultsContent = document.getElementById('import-results-content');
        if (resultsContent) {
            // Find the first grid cell (Imported count) and update it
            var gridCells = resultsContent.querySelectorAll('div[style*="text-align: center"]');
            if (gridCells.length >= 1) {
                var importedCell = gridCells[0];
                var countDiv = importedCell.querySelector('div[style*="font-size: 24px"]');
                if (countDiv) {
                    countDiv.textContent = newCount;
                }
            }
            // Update the Skipped count (add removed to skipped)
            if (gridCells.length >= 2) {
                var skippedCell = gridCells[1];
                var skippedCountDiv = skippedCell.querySelector('div[style*="font-size: 24px"]');
                if (skippedCountDiv) {
                    var currentSkipped = parseInt(skippedCountDiv.textContent) || 0;
                    skippedCountDiv.textContent = currentSkipped + removedCount;
                }
            }
        }
        
        statusDiv.innerHTML = '<i class="fas fa-check-circle" style="margin-right: 0.5rem; color: #059669;"></i>Marked ' + removedCount + ' contacts for exclusion. They will be skipped during campaign creation.';
        statusDiv.style.background = '#dcfce7';
        statusDiv.style.color = '#15803d';
        
        showNotification('Marked ' + removedCount + ' contacts for exclusion!', 'success', 'Contacts Marked');
    }
    
    suppressionMatchedNumbers = [];
    closeSuppressionModal();
}

// Continue without removing suppressed numbers
function continueWithSuppressed() {
    var statusDiv = document.getElementById('suppression-status');
    
    statusDiv.innerHTML = '<i class="fas fa-info-circle" style="margin-right: 0.5rem; color: #d97706;"></i>Proceeding with ' + suppressionMatchedNumbers.length + ' suppressed contacts included.';
    statusDiv.style.background = '#fef3c7';
    statusDiv.style.color = '#92400e';
    
    suppressionMatchedNumbers = [];
    suppressedContactsToRemove = [];
    window.suppressedContactsToRemove = [];
    
    closeSuppressionModal();
}

// Initialize suppression file input listener
document.addEventListener('DOMContentLoaded', function() {
    var suppressionInput = document.getElementById('suppression-file');
    if (suppressionInput) {
        suppressionInput.addEventListener('change', function() {
            handleSuppressionFileSelect(this);
        });
    }
});

// Toggle between file upload and group selection for suppression
function toggleSuppressionSource() {
    var sourceRadios = document.getElementsByName('suppression-source');
    var fileSection = document.getElementById('suppression-file-section');
    var groupSection = document.getElementById('suppression-group-section');
    var statusDiv = document.getElementById('suppression-status');
    
    var selectedSource = 'file';
    for (var i = 0; i < sourceRadios.length; i++) {
        if (sourceRadios[i].checked) {
            selectedSource = sourceRadios[i].value;
            break;
        }
    }
    
    // Reset suppression data when switching
    suppressionNumbers = [];
    suppressionMatchedNumbers = [];
    suppressedContactsToRemove = [];
    window.suppressedContactsToRemove = [];
    
    // Hide status
    statusDiv.style.display = 'none';
    
    if (selectedSource === 'file') {
        fileSection.style.display = 'flex';
        groupSection.style.display = 'none';
        // Reset file input
        document.getElementById('suppression-file').value = '';
        document.getElementById('validate-suppression-btn').style.display = 'none';
    } else {
        fileSection.style.display = 'none';
        groupSection.style.display = 'flex';
        // Reset group select
        document.getElementById('suppression-group-select').value = '';
        document.getElementById('validate-suppression-group-btn').style.display = 'none';
    }
}

// Handle suppression group dropdown change
function onSuppressionGroupChange() {
    var select = document.getElementById('suppression-group-select');
    var validateBtn = document.getElementById('validate-suppression-group-btn');
    var statusDiv = document.getElementById('suppression-status');
    
    if (select.value) {
        validateBtn.style.display = 'inline-block';
        statusDiv.style.display = 'none';
    } else {
        validateBtn.style.display = 'none';
        statusDiv.style.display = 'none';
        suppressionNumbers = [];
    }
}

// Validate suppression from group selection (called when clicking Validate & Check button)
function validateSuppressionGroup() {
    var select = document.getElementById('suppression-group-select');
    var statusDiv = document.getElementById('suppression-status');
    var groupId = select.value;
    
    if (!groupId) {
        showNotification('Please select a suppression group first', 'warning', 'Group Required');
        return;
    }
    
    var selectedOption = select.options[select.selectedIndex];
    var groupName = selectedOption.text;
    
    // Show loading status
    statusDiv.style.display = 'block';
    statusDiv.style.background = '#fef3c7';
    statusDiv.style.color = '#92400e';
    statusDiv.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right: 0.5rem;"></i>Loading contacts from "' + groupName + '"...';
    
    // Fetch group contacts via API
    fetch('/contacts/group/' + groupId + '/numbers', {
        method: 'GET',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        },
        credentials: 'same-origin'
    })
    .then(function(response) {
        if (!response.ok) {
            throw new Error('HTTP ' + response.status + ': ' + response.statusText);
        }
        return response.json();
    })
    .then(function(data) {
        if (data.success && data.numbers) {
            suppressionNumbers = data.numbers;
            console.log('Suppression group loaded:', data.numbers.length, 'numbers');
            
            // Check recipient type
            var recipientType = formData.recipientType;
            
            if (recipientType === 'import_xls') {
                var importFile = document.getElementById('import-file').files[0];
                
                if (!importFile || !importFileValidated) {
                    statusDiv.innerHTML = '<i class="fas fa-exclamation-circle" style="margin-right: 0.5rem; color: #d97706;"></i><strong>' + data.numbers.length + '</strong> contacts loaded. Please upload and validate your import file first.';
                    statusDiv.style.background = '#fef3c7';
                    statusDiv.style.color = '#92400e';
                    return;
                }
                
                // Check if we have importedGroupId (large file) or need to parse client-side (small file)
                if (importedGroupId) {
                    // Large file - use backend API
                    statusDiv.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right: 0.5rem;"></i>Checking ' + data.numbers.length + ' suppression contacts against imported contacts...';
                    checkSuppressionViaBackend(data.numbers, importedGroupId);
                } else {
                    // Small file - parse client-side
                    statusDiv.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right: 0.5rem;"></i>Checking ' + data.numbers.length + ' suppression contacts against import file...';
                    var csvMapping = document.getElementById('csv_mapping').value;
                    parseImportForSuppressionCheck(importFile, csvMapping)
                        .then(function(recipientNumbers) {
                            checkSuppressionMatches(data.numbers, recipientNumbers);
                        })
                        .catch(function(err) {
                            console.error('Import parse error:', err);
                            suppressedContactsToRemove = data.numbers.slice();
                            window.suppressedContactsToRemove = suppressedContactsToRemove;
                            statusDiv.innerHTML = '<i class="fas fa-check-circle" style="margin-right: 0.5rem; color: #059669;"></i><strong>' + data.numbers.length + '</strong> numbers loaded. These will be filtered during campaign processing.';
                            statusDiv.style.background = '#dcfce7';
                            statusDiv.style.color = '#15803d';
                        });
                }
            } else if (recipientType === 'paste_number') {
                // Parse pasted numbers and compare
                statusDiv.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right: 0.5rem;"></i>Checking against pasted numbers...';
                var pasteText = document.getElementById('paste-numbers').value;
                var recipientNumbers = [];
                var lines = pasteText.split(/[\n\r,]+/);
                for (var i = 0; i < lines.length; i++) {
                    var normalized = normalizeUSPhoneNumber(lines[i].trim());
                    if (normalized && normalized.length >= 10) {
                        recipientNumbers.push(normalized);
                    }
                }
                if (recipientNumbers.length > 0) {
                    checkSuppressionMatches(data.numbers, recipientNumbers);
                } else {
                    statusDiv.innerHTML = '<i class="fas fa-exclamation-circle" style="margin-right: 0.5rem; color: #d97706;"></i>No valid recipient numbers found in paste area.';
                    statusDiv.style.background = '#fef3c7';
                    statusDiv.style.color = '#92400e';
                }
            } else if (recipientType === 'group') {
                // For contact groups, store suppression numbers for backend filtering
                suppressedContactsToRemove = data.numbers.slice();
                window.suppressedContactsToRemove = suppressedContactsToRemove;
                statusDiv.innerHTML = '<i class="fas fa-check-circle" style="margin-right: 0.5rem; color: #059669;"></i><strong>' + data.numbers.length + '</strong> numbers loaded. These will be filtered when campaign is created.';
                statusDiv.style.background = '#dcfce7';
                statusDiv.style.color = '#15803d';
            } else {
                statusDiv.innerHTML = '<i class="fas fa-exclamation-circle" style="margin-right: 0.5rem; color: #d97706;"></i><strong>' + data.numbers.length + '</strong> contacts loaded. Please select recipients first.';
                statusDiv.style.background = '#fef3c7';
                statusDiv.style.color = '#92400e';
            }
        } else {
            statusDiv.innerHTML = '<i class="fas fa-exclamation-circle" style="margin-right: 0.5rem; color: #dc2626;"></i>Failed to load contacts: ' + (data.message || 'Unknown error');
            statusDiv.style.background = '#fee2e2';
            statusDiv.style.color = '#dc2626';
        }
    })
    .catch(function(err) {
        console.error('Error loading suppression group:', err);
        statusDiv.innerHTML = '<i class="fas fa-exclamation-circle" style="margin-right: 0.5rem; color: #dc2626;"></i>Error: ' + err.message;
        statusDiv.style.background = '#fee2e2';
        statusDiv.style.color = '#dc2626';
    });
}

// Validate suppression from group selection
function validateSuppressionFromGroup() {
    if (suppressionNumbers.length === 0) {
        return;
    }
    
    var statusDiv = document.getElementById('suppression-status');
    
    // Check if we have recipients to compare against
    if (recipientNumbers.length > 0) {
        // Compare in-memory
        compareSuppressionWithRecipients();
    } else if (importedGroupId) {
        // Use backend API for large imported files
        statusDiv.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right: 0.5rem;"></i>Comparing with imported contacts...';
        checkSuppressionViaBackend(suppressionNumbers, importedGroupId);
    }
}

// ============================================
// END SUPPRESSION LIST FUNCTIONALITY
// ============================================

function showStep(stepNumber) {
    // Hide all steps
    for (let i = 1; i <= totalSteps; i++) {
        document.getElementById('step-' + i).style.display = 'none';

        const stepIndicator = document.querySelector('[data-step="' + i + '"]');
        const stepCircle = stepIndicator.querySelector('.step-circle');
        const stepText = stepIndicator.querySelector('div:last-child');

        // Remove all animation classes first
        stepCircle.classList.remove('completed', 'current');

        if (i < stepNumber) {
            // Completed - show animated checkmark
            stepCircle.style.background = 'linear-gradient(135deg, #10b981 0%, #047857 100%)';
            stepCircle.style.color = 'white';
            stepCircle.style.boxShadow = '0 2px 8px rgba(16, 185, 129, 0.3)';
            stepText.style.color = '#10b981';

            // Add completed animation class
            stepCircle.classList.add('completed');

            // Replace number with animated checkmark
            stepCircle.innerHTML = '<i class="fas fa-check step-checkmark" style="font-size: 16px;"></i>';
        } else if (i === stepNumber) {
            // Current - show number with pulse animation
            stepCircle.style.background = 'linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%)';
            stepCircle.style.color = 'white';
            stepCircle.style.boxShadow = '0 2px 8px rgba(59, 130, 246, 0.3)';
            stepText.style.color = '#3b82f6';

            // Add current animation class
            stepCircle.classList.add('current');

            // Show step number
            stepCircle.innerHTML = i;
        } else {
            // Future - show number in grey
            stepCircle.style.background = '#e5e7eb';
            stepCircle.style.color = '#6b7280';
            stepCircle.style.boxShadow = 'none';
            stepText.style.color = '#6b7280';

            // Show step number
            stepCircle.innerHTML = i;
        }
    }

    // Update connecting lines
    for (let i = 1; i < totalSteps; i++) {
        const line = document.querySelector('[data-line="' + i + '"]');
        if (line) {
            if (i < stepNumber) {
                // Completed line - green
                line.style.background = 'linear-gradient(90deg, #10b981 0%, #047857 100%)';
            } else {
                // Future line - grey
                line.style.background = '#e5e7eb';
            }
        }
    }

    // Show current step
    document.getElementById('step-' + stepNumber).style.display = 'block';

    // Update buttons
    document.getElementById('prev-btn').style.display = stepNumber > 1 ? 'block' : 'none';
    document.getElementById('next-btn').style.display = stepNumber < totalSteps ? 'block' : 'none';
    document.getElementById('send-btn').style.display = stepNumber === totalSteps ? 'block' : 'none';
}

function nextStep() {
    if (validateCurrentStep()) {
        saveCurrentStep();

        // Show success notification for completed step
        let stepName = '';
        switch(currentStep) {
            case 1: stepName = 'Campaign Basics'; break;
            case 2: stepName = 'Sender & Recipients'; break;
            case 3: stepName = 'Message Content'; break;
        }

        if (stepName) {
            showNotification(`${stepName} completed successfully!`, 'success', 'Step Complete');
        }

        // Add completion animation to current step before moving
        const currentStepCircle = document.querySelector(`[data-step="${currentStep}"] .step-circle`);
        if (currentStepCircle) {
            // Trigger celebration animation
            currentStepCircle.classList.add('step-celebrate');
            setTimeout(() => {
                currentStepCircle.classList.remove('step-celebrate');
            }, 600);
        }

        // Animate the connecting line if it exists
        const connectingLine = document.querySelector(`[data-line="${currentStep}"]`);
        if (connectingLine) {
            connectingLine.classList.add('completing');
            setTimeout(() => {
                connectingLine.classList.remove('completing');
            }, 800);
        }

        currentStep++;
        if (currentStep === totalSteps) {
            updateReviewStep();
        }

        // Small delay to show the completion animation before moving to next step
        setTimeout(() => {
            showStep(currentStep);
        }, 300);
    }
}

function prevStep() {
    currentStep--;
    showStep(currentStep);
}

function validateCurrentStep() {
    switch(currentStep) {
        case 1:
            const title = document.getElementById('campaign-title').value.trim();
            if (!title) {
                showNotification('Please enter a campaign title', 'warning', 'Campaign Title Required');
                return false;
            }
            return true;
        case 2:
            // Check sender selection
            const senderType = formData.senderType || 'number';
            let selectedSenders = [];

            if (senderType === 'number') {
                selectedSenders = document.querySelectorAll('.number-checkbox:checked');
            } else {
                selectedSenders = document.querySelectorAll('.sender-checkbox:checked');
            }

            if (selectedSenders.length === 0) {
                showNotification('Please select at least one sender (phone number or sender ID)', 'warning', 'Sender Required');
                return false;
            }

            // Check recipients
            const recipientType = formData.recipientType || 'paste_number';
            let hasRecipients = false;

            if (recipientType === 'paste_number') {
                const pasteNumbers = document.getElementById('paste-numbers').value.trim();
                hasRecipients = pasteNumbers.length > 0;
                if (!hasRecipients) {
                    showNotification('Please enter at least one phone number in the text area', 'warning', 'Phone Numbers Required');
                    return false;
                }
            } else if (recipientType === 'group') {
                const groupCheckboxes = document.querySelectorAll('.group-checkbox:checked');
                hasRecipients = groupCheckboxes.length > 0;
                if (!hasRecipients) {
                    showNotification('Please select at least one contact group', 'warning', 'Contact Group Required');
                    return false;
                }
            } else if (recipientType === 'import_xls') {
                const importFile = document.getElementById('import-file');
                const importCount = parseInt(document.getElementById('import-contact-count').textContent) || 0;
                hasRecipients = importFile.files.length > 0 && importCount > 0;

                if (importFile.files.length === 0) {
                    showNotification('Please select a file to import', 'warning', 'Import File Required');
                    return false;
                }

                if (importFile.files.length > 0 && importCount === 0) {
                    showNotification('Please click "Check Upload" to validate your imported file first', 'warning', 'File Validation Required');
                    return false;
                }
            }

            return true;
        case 3:
            const message = document.getElementById('message-content').value.trim();
            if (!message) {
                showNotification('Please enter a message', 'warning', 'Message Content Required');
                return false;
            }

            // Check for MMS requirements
            if (formData.messageType === 'mms') {
                const mediaFiles = document.getElementById('media-files');
                if (!mediaFiles.files || mediaFiles.files.length === 0) {
                    showNotification('MMS campaigns require at least one media file. Please upload an image, video, or document.', 'warning', 'Media File Required');
                    return false;
                }
            }
            return true;
    }
    return true;
}

function saveCurrentStep() {
    switch(currentStep) {
        case 1:
            formData.title = document.getElementById('campaign-title').value.trim();
            console.log('Step 1 saved:', { title: formData.title, messageType: formData.messageType, schedule: formData.schedule });
            break;
        case 2:
            // Save sender data
            const senderType = formData.senderType || 'number';
            formData.selectedSenders = [];

            console.log('Saving step 2 with senderType:', senderType);

            if (senderType === 'number') {
                const numberCheckboxes = document.querySelectorAll('.number-checkbox:checked');
                formData.selectedSenders = Array.from(numberCheckboxes).map(cb => {
                    console.log('Selected number checkbox value:', cb.value);
                    return cb.value;
                });
            } else if (senderType === 'sender_id') {
                const senderCheckboxes = document.querySelectorAll('.sender-checkbox:checked');
                formData.selectedSenders = Array.from(senderCheckboxes).map(cb => {
                    console.log('Selected sender checkbox value:', cb.value);
                    return cb.value;
                });
            }

            // Save recipient data
            const recipientType = formData.recipientType || 'paste_number';
            formData.recipientData = {};

            console.log('Saving recipient data for type:', recipientType);

            if (recipientType === 'paste_number') {
                formData.recipientData.numbers = document.getElementById('paste-numbers').value.trim();
                console.log('Paste numbers saved:', formData.recipientData.numbers.length, 'characters');
            } else if (recipientType === 'group') {
                const groupCheckboxes = document.querySelectorAll('.group-checkbox:checked');
                formData.recipientData.groups = Array.from(groupCheckboxes).map(cb => cb.value);
                console.log('Groups saved:', formData.recipientData.groups);
            } else if (recipientType === 'import_xls') {
                const importFile = document.getElementById('import-file');
                formData.recipientData.file = importFile.files[0];
                console.log('Import file saved:', formData.recipientData.file ? formData.recipientData.file.name : 'none');
            }

            console.log('Step 2 saved:', {
                senderType: formData.senderType,
                selectedSenders: formData.selectedSenders,
                recipientType: formData.recipientType,
                recipientData: formData.recipientData
            });
            break;
        case 3:
            formData.message = document.getElementById('message-content').value;
            {
                const trackLinksCheckbox = document.getElementById('track-links-checkbox');
                formData.trackLinks = trackLinksCheckbox ? trackLinksCheckbox.checked : true;
            }

            // Save MMS files if any
            if (formData.messageType === 'mms') {
                const mediaFiles = document.getElementById('media-files');
                formData.mediaFiles = Array.from(mediaFiles.files);
                console.log('MMS files saved:', formData.mediaFiles.length);
            }

            console.log('Step 3 saved:', {
                message: formData.message ? formData.message.substring(0, 50) + '...' : 'empty',
                messageType: formData.messageType,
                mediaFiles: formData.mediaFiles ? formData.mediaFiles.length : 0
            });
            break;
    }

    // Log complete form data for debugging
    console.log('Complete formData after step', currentStep, ':', formData);
}

function updateReviewStep() {
    // Title
    document.getElementById('review-title').textContent = formData.title || 'No title';

    // Message Type
    document.getElementById('review-type').textContent = (formData.messageType || 'sms').toUpperCase();

    // From/Sender Information
    let fromText = 'No sender selected';
    if (formData.selectedSenders && formData.selectedSenders.length > 0) {
        try {
            const senderData = JSON.parse(formData.selectedSenders[0]);
            fromText = senderData.number || formData.selectedSenders[0];
            if (formData.selectedSenders.length > 1) {
                fromText += ` (+${formData.selectedSenders.length - 1} more)`;
            }
        } catch (e) {
            fromText = formData.selectedSenders[0];
            if (formData.selectedSenders.length > 1) {
                fromText += ` (+${formData.selectedSenders.length - 1} more)`;
            }
        }
    }
    document.getElementById('review-from').textContent = fromText;

    // Recipients Information
    let recipientCount = 0;
    let recipientText = 'No recipients';

    if (formData.recipientData) {
        if (formData.recipientType === 'paste_number' && formData.recipientData.numbers) {
            const numbers = formData.recipientData.numbers.split(/[,\n\r]/).filter(n => n.trim().length > 0);
            recipientCount = numbers.length;
            recipientText = `${recipientCount} manually entered numbers`;
        } else if (formData.recipientType === 'group' && formData.recipientData.groups) {
            recipientCount = parseInt(document.getElementById('group-contact-count').textContent) || 0;
            recipientText = `${recipientCount} contacts from ${formData.recipientData.groups.length} group(s)`;
        } else if (formData.recipientType === 'import_xls') {
            recipientCount = parseInt(document.getElementById('import-contact-count').textContent) || 0;
            recipientText = `${recipientCount} imported contacts`;
        }
    }
    document.getElementById('review-recipients').textContent = recipientText;

    // Message Content
    const message = formData.message || 'No message';
    const truncatedMessage = message.substring(0, 100) + (message.length > 100 ? '...' : '');
    document.getElementById('review-message').innerHTML = truncatedMessage.replace(/\n/g, '<br>');
}

// Custom Notification System
function showNotification(message, type = 'error', title = null) {
    const container = document.getElementById('notification-container');
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;

    // Set default titles and icons based on type
    let defaultTitle, icon;
    switch(type) {
        case 'success':
            defaultTitle = 'Success';
            icon = 'fas fa-check-circle';
            break;
        case 'warning':
            defaultTitle = 'Warning';
            icon = 'fas fa-exclamation-triangle';
            break;
        case 'info':
            defaultTitle = 'Information';
            icon = 'fas fa-info-circle';
            break;
        default:
            defaultTitle = 'Error';
            icon = 'fas fa-exclamation-circle';
    }

    notification.innerHTML = `
        <div class="notification-header">
            <div class="notification-title">
                <i class="${icon}"></i>
                ${title || defaultTitle}
            </div>
            <button class="notification-close" onclick="closeNotification(this)">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="notification-message">${message}</div>
    `;

    container.appendChild(notification);

    // Trigger animation
    setTimeout(() => {
        notification.classList.add('show');
    }, 10);

    // Auto-remove after 5 seconds
    setTimeout(() => {
        closeNotification(notification.querySelector('.notification-close'));
    }, 5000);
}

function closeNotification(button) {
    const notification = button.closest('.notification');
    notification.classList.remove('show');
    setTimeout(() => {
        if (notification.parentNode) {
            notification.parentNode.removeChild(notification);
        }
    }, 300);
}

function selectMessageType(element) {
    // Remove selected class from all radio items
    document.querySelectorAll('.radio-item[data-type]').forEach(item => {
        item.classList.remove('selected');
        const radio = item.querySelector('input[type="radio"]');
        radio.checked = false;
    });

    // Add selected class to clicked item
    element.classList.add('selected');
    const radio = element.querySelector('input[type="radio"]');
    radio.checked = true;

    formData.messageType = element.dataset.type;

    // Show/hide MMS upload
    document.getElementById('mms-upload').style.display =
        element.dataset.type === 'mms' ? 'block' : 'none';

    updateLivePreview();
}

function selectSchedule(element) {
    // Remove selected class from all radio items
    document.querySelectorAll('.radio-item[data-schedule]').forEach(item => {
        item.classList.remove('selected');
        const radio = item.querySelector('input[type="radio"]');
        radio.checked = false;
    });

    // Add selected class to clicked item
    element.classList.add('selected');
    const radio = element.querySelector('input[type="radio"]');
    radio.checked = true;

    formData.schedule = element.dataset.schedule;
}

function selectSenderType(element) {
    // Remove selected class from all radio items
    document.querySelectorAll('.radio-item[data-type]').forEach(item => {
        if (item.closest('#step-2')) { // Only target step 2 sender type items
            item.classList.remove('selected');
            const radio = item.querySelector('input[type="radio"]');
            radio.checked = false;
        }
    });

    // Add selected class to clicked item
    element.classList.add('selected');
    const radio = element.querySelector('input[type="radio"]');
    radio.checked = true;

    formData.senderType = element.dataset.type;

    // Show/hide appropriate sections
    const phoneSection = document.getElementById('phone-number-section');
    const senderIdSection = document.getElementById('sender-id-section');

    if (element.dataset.type === 'number') {
        phoneSection.style.display = 'block';
        senderIdSection.style.display = 'none';
    } else {
        phoneSection.style.display = 'none';
        senderIdSection.style.display = 'block';
    }
}

function selectRecipientType(element) {
    document.querySelectorAll('.recipient-card').forEach(card => {
        card.style.border = '2px solid #e5e7eb';
        card.style.background = 'white';
        const title = card.querySelector('div:nth-child(2)');
        title.style.color = '#374151';
    });

    element.style.border = '2px solid #3b82f6';
    element.style.background = '#eff6ff';
    const title = element.querySelector('div:nth-child(2)');
    title.style.color = '#3b82f6';

    formData.recipientType = element.dataset.type;

    // Show/hide appropriate sections
    const pasteSection = document.getElementById('paste-numbers-section');
    const groupsSection = document.getElementById('groups-section');
    const importSection = document.getElementById('import-section');
    const suppressionSection = document.getElementById('suppression-section');

    pasteSection.style.display = 'none';
    groupsSection.style.display = 'none';
    importSection.style.display = 'none';

    if (element.dataset.type === 'paste_number') {
        pasteSection.style.display = 'block';
        if (suppressionSection) {
            suppressionSection.style.display = 'none';
        }
    } else if (element.dataset.type === 'group') {
        groupsSection.style.display = 'block';
        if (suppressionSection) {
            suppressionSection.style.display = 'none';
        }
    } else if (element.dataset.type === 'import_xls') {
        importSection.style.display = 'block';
        if (suppressionSection) {
            suppressionSection.style.display = 'block';
        }
        console.log('✅ Import section should now be visible with checkDuplicate button');
    }
}

function loadTemplate() {
    const templateSelect = document.getElementById('template-select');
    const selectedOption = templateSelect.options[templateSelect.selectedIndex];

    if (selectedOption.value && selectedOption.dataset.body) {
        document.getElementById('message-content').value = selectedOption.dataset.body;
        updateCharCount();
    }
}

function insertVariable(variableKey) {
    const textarea = document.getElementById('message-content');
    const cursorPos = textarea.selectionStart;
    const textBefore = textarea.value.substring(0, cursorPos);
    const textAfter = textarea.value.substring(cursorPos);

    // variableKey already includes braces from PHP helper function
    const variableText = variableKey;
    textarea.value = textBefore + variableText + textAfter;
    textarea.selectionStart = textarea.selectionEnd = cursorPos + variableText.length;

    updateCharCount();
    textarea.focus();
}

function updateContactCount() {
    // Update paste numbers count
    const pasteNumbers = document.getElementById('paste-numbers');
    if (pasteNumbers) {
        const numbers = pasteNumbers.value.split(/[,\n\r]/).filter(n => n.trim().length > 0);
        document.getElementById('paste-contact-count').textContent = numbers.length;
    }

    // Update group contact count (using new checkbox interface)
    const groupCheckboxes = document.querySelectorAll('.group-checkbox:checked');
    if (groupCheckboxes.length > 0) {
        let totalCount = 0;
        groupCheckboxes.forEach(checkbox => {
            totalCount += parseInt(checkbox.dataset.count) || 0;
        });
        document.getElementById('group-contact-count').textContent = totalCount;
    } else {
        document.getElementById('group-contact-count').textContent = '0';
    }
}

function messageHasLink(text) {
    if (!text) return false;
    return /https?:\/\/[^\s<>()]+/i.test(text);
}

function updateLinkTrackingSection() {
    const section = document.getElementById('link-tracking-section');
    const messageText = document.getElementById('message-content');
    if (!section || !messageText) return;

    const hasLink = messageHasLink(messageText.value);
    section.style.display = hasLink ? 'block' : 'none';
}

function updateCharCount() {
    const textarea = document.getElementById('message-content');
    const charCount = document.getElementById('char-count');
    const smsCount = document.getElementById('sms-count');

    const messageLength = textarea.value.length;
    charCount.textContent = messageLength;

    // Calculate SMS count
    let smsSegments = 1;
    if (messageLength > 160) {
        smsSegments = Math.ceil(messageLength / 153);
    }
    smsCount.textContent = smsSegments;

    if (messageLength > 160) {
        charCount.style.color = '#ef4444';
    } else {
        charCount.style.color = '#6b7280';
    }

    updateLinkTrackingSection();
}

function sendTestMessage() {
    const testNumbers = document.getElementById('test-send-numbers').value.trim();
    const statusDiv = document.getElementById('test-send-status');
    const testBtn = document.getElementById('test-send-btn');

    if (!testNumbers) {
        statusDiv.style.display = 'block';
        statusDiv.style.background = '#fef2f2';
        statusDiv.style.border = '1px solid #fecaca';
        statusDiv.style.color = '#991b1b';
        statusDiv.innerHTML = '<i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i>Please enter at least one phone number.';
        return;
    }

    if (!formData.message) {
        statusDiv.style.display = 'block';
        statusDiv.style.background = '#fef2f2';
        statusDiv.style.border = '1px solid #fecaca';
        statusDiv.style.color = '#991b1b';
        statusDiv.innerHTML = '<i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i>No message content. Go back to Step 3 and enter your message.';
        return;
    }

    // Get the first selected sender number
    let fromNumber = '';
    if (formData.selectedSenders && formData.selectedSenders.length > 0) {
        const senderData = formData.selectedSenders[0];
        try {
            const parsed = JSON.parse(senderData);
            fromNumber = parsed.number || parsed.id || senderData;
        } catch (e) {
            fromNumber = senderData;
        }
    }

    if (!fromNumber) {
        statusDiv.style.display = 'block';
        statusDiv.style.background = '#fef2f2';
        statusDiv.style.border = '1px solid #fecaca';
        statusDiv.style.color = '#991b1b';
        statusDiv.innerHTML = '<i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i>No sender number selected. Go back to Step 2 and select a sender.';
        return;
    }

    // Show sending state
    testBtn.disabled = true;
    testBtn.style.opacity = '0.6';
    testBtn.style.cursor = 'not-allowed';
    testBtn.innerHTML = '<i class="fas fa-spinner fa-spin" style="font-size: 12px;"></i> Sending...';

    statusDiv.style.display = 'block';
    statusDiv.style.background = '#eff6ff';
    statusDiv.style.border = '1px solid #bfdbfe';
    statusDiv.style.color = '#1e40af';
    statusDiv.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right: 6px;"></i>Sending test message...';

    const sendData = new FormData();
    sendData.append('test_numbers', testNumbers);
    sendData.append('message', formData.message);
    sendData.append('from_number', fromNumber);
    sendData.append('message_type', formData.messageType || 'sms');

    // Attach MMS files if present
    if (formData.messageType === 'mms' && formData.mediaFiles && formData.mediaFiles.length > 0) {
        formData.mediaFiles.forEach(file => {
            sendData.append('message_files[]', file);
        });
    }

    fetch('{{ route("customer.campaign.send.test") }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: sendData
    })
    .then(response => response.json())
    .then(data => {
        testBtn.disabled = false;
        testBtn.style.opacity = '1';
        testBtn.style.cursor = 'pointer';
        testBtn.innerHTML = '<i class="fas fa-paper-plane" style="font-size: 12px;"></i> Send Test';

        if (data.status === 'success') {
            statusDiv.style.background = '#f0fdf4';
            statusDiv.style.border = '1px solid #bbf7d0';
            statusDiv.style.color = '#166534';
            const sentList = data.sent_to.map(n => '<strong>' + n + '</strong>').join(', ');
            statusDiv.innerHTML = '<i class="fas fa-check-circle" style="margin-right: 6px;"></i>' + data.message + '<br><span style="font-size: 12px; opacity: 0.8;">Sent to: ' + sentList + ' &mdash; check your phone in a moment.</span>';
        } else {
            statusDiv.style.background = '#fef2f2';
            statusDiv.style.border = '1px solid #fecaca';
            statusDiv.style.color = '#991b1b';
            statusDiv.innerHTML = '<i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i>' + (data.message || 'Failed to send test message.');
        }
    })
    .catch(error => {
        testBtn.disabled = false;
        testBtn.style.opacity = '1';
        testBtn.style.cursor = 'pointer';
        testBtn.innerHTML = '<i class="fas fa-paper-plane" style="font-size: 12px;"></i> Send Test';

        statusDiv.style.display = 'block';
        statusDiv.style.background = '#fef2f2';
        statusDiv.style.border = '1px solid #fecaca';
        statusDiv.style.color = '#991b1b';
        statusDiv.innerHTML = '<i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i>Network error. Please try again.';
        console.error('Test send error:', error);
    });
}

function sendCampaign() {
    if (confirm('Are you sure you want to send this campaign? This action cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '{{ route("customer.campaign.store") }}';
        form.enctype = 'multipart/form-data'; // For file uploads

        // Add CSRF token
        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = '_token';
        csrfInput.value = '{{ csrf_token() }}';
        form.appendChild(csrfInput);

        // Add submission token to prevent duplicate submissions
        const submissionToken = document.createElement('input');
        submissionToken.type = 'hidden';
        submissionToken.name = 'submission_token';
        submissionToken.value = Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        form.appendChild(submissionToken);

        // Add schedule check (required hidden field)
        const checkSchedule = document.createElement('input');
        checkSchedule.type = 'hidden';
        checkSchedule.name = 'check_schedule';
        checkSchedule.value = '0'; // Default to send now
        form.appendChild(checkSchedule);

        // Basic campaign data - match exact field names from original
        const trackLinksCheckbox = document.getElementById('track-links-checkbox');
        const trackLinks = trackLinksCheckbox ? trackLinksCheckbox.checked : true;
        const basicFields = {
            'title': formData.title,
            'from_selected_type': formData.messageType,
            'type': formData.senderType || 'number',
            'recipient_type': formData.recipientType || 'paste_number',
            'template_body': formData.message,
            'track_links': trackLinks ? '1' : '0'
        };

        Object.keys(basicFields).forEach(key => {
            // Special handling for template_body to preserve line breaks
            if (key === 'template_body') {
                const textarea = document.createElement('textarea');
                textarea.name = key;
                textarea.value = basicFields[key];
                textarea.style.display = 'none';
                form.appendChild(textarea);
            } else {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = basicFields[key];
                form.appendChild(input);
            }
        });

        // Add selected senders - match original array format
        if (formData.selectedSenders && formData.selectedSenders.length > 0) {
            formData.selectedSenders.forEach(sender => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'from_number[]';
                input.value = sender;
                form.appendChild(input);
            });
        }

        // Add recipient data based on type
        if (formData.recipientData) {
            if (formData.recipientType === 'paste_number' && formData.recipientData.numbers) {
                const textarea = document.createElement('textarea');
                textarea.name = 'paste_numbers';
                textarea.value = formData.recipientData.numbers;
                textarea.style.display = 'none';
                form.appendChild(textarea);
            } else if (formData.recipientType === 'group' && formData.recipientData.groups) {
                formData.recipientData.groups.forEach(groupId => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'groups[]';
                    input.value = groupId;
                    form.appendChild(input);
                });
            } else if (formData.recipientType === 'import_xls' && formData.recipientData.file) {
                // If large file was already imported via checkDuplicates(), send as group request
                // to avoid re-importing the same file (double import fix)
                if (importedGroupId) {
                    // Override recipient_type to 'group' and pass the pre-imported group ID
                    // This uses the existing proven group path in store() — no re-import needed
                    const recipientTypeField = form.querySelector('input[name="recipient_type"]');
                    if (recipientTypeField) {
                        recipientTypeField.value = 'group';
                    }
                    const groupInput = document.createElement('input');
                    groupInput.type = 'hidden';
                    groupInput.name = 'groups[]';
                    groupInput.value = importedGroupId;
                    form.appendChild(groupInput);
                    console.log('Using pre-imported group:', importedGroupId, '(skipping re-import)');
                } else {
                    // Small file — upload and import normally
                    const fileInput = document.createElement('input');
                    fileInput.type = 'file';
                    fileInput.name = 'import_xls';
                    fileInput.style.display = 'none';

                    const dt = new DataTransfer();
                    dt.items.add(formData.recipientData.file);
                    fileInput.files = dt.files;
                    form.appendChild(fileInput);

                    // Add CSV mapping data if available
                    const csvMappingInput = document.getElementById('csv_mapping');
                    if (csvMappingInput && csvMappingInput.value) {
                        const mappingInput = document.createElement('input');
                        mappingInput.type = 'hidden';
                        mappingInput.name = 'csv_mapping';
                        mappingInput.value = csvMappingInput.value;
                        form.appendChild(mappingInput);
                    }
                }

                // Add suppressed contacts if any (works for both group and import_xls paths)
                if (window.suppressedContactsToRemove && window.suppressedContactsToRemove.length > 0) {
                    const suppressedInput = document.createElement('input');
                    suppressedInput.type = 'hidden';
                    suppressedInput.name = 'suppressed_contacts';
                    suppressedInput.value = JSON.stringify(window.suppressedContactsToRemove);
                    form.appendChild(suppressedInput);
                    console.log('Added suppressed contacts:', window.suppressedContactsToRemove.length);
                }
            }
        }

        // Add MMS files if any
        if (formData.messageType === 'mms' && formData.mediaFiles && formData.mediaFiles.length > 0) {
            formData.mediaFiles.forEach(file => {
                const fileInput = document.createElement('input');
                fileInput.type = 'file';
                fileInput.name = 'message_files[]';
                fileInput.style.display = 'none';

                const dt = new DataTransfer();
                dt.items.add(file);
                fileInput.files = dt.files;

                form.appendChild(fileInput);
            });
        }

        // Add default scheduling fields if needed
        if (formData.schedule === 'later') {
            // For now, just add empty fields - scheduling will be added later
            const startDate = document.createElement('input');
            startDate.type = 'hidden';
            startDate.name = 'start_date';
            startDate.value = new Date().toISOString().split('T')[0];
            form.appendChild(startDate);

            const endDate = document.createElement('input');
            endDate.type = 'hidden';
            endDate.name = 'end_date';
            endDate.value = new Date().toISOString().split('T')[0];
            form.appendChild(endDate);
        }

        console.log('Submitting campaign with form data:', Object.fromEntries(new FormData(form)));
        document.body.appendChild(form);
        form.submit();
    }
}

// Sender Selection UI Functions
function updateSenderCounts() {
    const numberCount = document.querySelectorAll('.number-checkbox:checked').length;
    const senderCount = document.querySelectorAll('.sender-checkbox:checked').length;

    const numberCountElement = document.getElementById('selected-numbers-count');
    const senderCountElement = document.getElementById('selected-senders-count');

    if (numberCountElement) {
        numberCountElement.textContent = numberCount + ' selected';
    }

    if (senderCountElement) {
        senderCountElement.textContent = senderCount + ' selected';
    }

    // Update card styles
    document.querySelectorAll('.number-card').forEach(card => {
        const checkbox = card.querySelector('.number-checkbox');
        if (checkbox.checked) {
            card.style.border = '2px solid #3b82f6';
            card.style.background = '#eff6ff';
        } else {
            card.style.border = '2px solid #e5e7eb';
            card.style.background = 'white';
        }
    });

    document.querySelectorAll('.sender-card').forEach(card => {
        const checkbox = card.querySelector('.sender-checkbox');
        if (checkbox.checked) {
            card.style.border = '2px solid #3b82f6';
            card.style.background = '#eff6ff';
        } else {
            card.style.border = '2px solid #e5e7eb';
            card.style.background = 'white';
        }
    });
}

function clearAllNumbers() {
    document.querySelectorAll('.number-checkbox').forEach(checkbox => {
        checkbox.checked = false;
    });
    updateSenderCounts();
}

function clearAllSenders() {
    document.querySelectorAll('.sender-checkbox').forEach(checkbox => {
        checkbox.checked = false;
    });
    updateSenderCounts();
}

function filterNumbers() {
    const searchTerm = document.getElementById('number-search').value.toLowerCase();
    document.querySelectorAll('.number-card').forEach(card => {
        const number = card.dataset.number.toLowerCase();
        if (number.includes(searchTerm)) {
            card.style.display = 'flex';
        } else {
            card.style.display = 'none';
        }
    });
}

function filterSenders() {
    const searchTerm = document.getElementById('sender-search').value.toLowerCase();
    document.querySelectorAll('.sender-card').forEach(card => {
        const sender = card.dataset.sender.toLowerCase();
        if (sender.includes(searchTerm)) {
            card.style.display = 'flex';
        } else {
            card.style.display = 'none';
        }
    });
}

function clearAllGroups() {
    document.querySelectorAll('.group-checkbox').forEach(checkbox => {
        checkbox.checked = false;
    });
    updateGroupCounts();
    updateContactCount();
}

function filterGroups() {
    const searchTerm = document.getElementById('group-search').value.toLowerCase();
    document.querySelectorAll('.group-card').forEach(card => {
        const groupName = card.dataset.group.toLowerCase();
        if (groupName.includes(searchTerm)) {
            card.style.display = 'flex';
        } else {
            card.style.display = 'none';
        }
    });
}

function updateGroupCounts() {
    const selectedGroups = document.querySelectorAll('.group-checkbox:checked');
    const groupCount = selectedGroups.length;
    const selectedGroupsCount = document.getElementById('selected-groups-count');

    if (selectedGroupsCount) {
        selectedGroupsCount.textContent = `${groupCount} selected`;
    }
}

// Initialize event listeners
document.addEventListener('DOMContentLoaded', function() {
    // Add event listeners for contact counting
    const pasteNumbers = document.getElementById('paste-numbers');
    if (pasteNumbers) {
        pasteNumbers.addEventListener('input', updateContactCount);
    }

    // Add event listeners for group selection (new checkbox interface)
    document.querySelectorAll('.group-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            updateGroupCounts();
            updateContactCount();
        });
    });

    // Add event listeners for sender selection
    document.querySelectorAll('.number-checkbox, .sender-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', updateSenderCounts);
    });

    // Add event listener to reset validation when new file is selected
    const importFileInput = document.getElementById('import-file');
    if (importFileInput) {
        importFileInput.addEventListener('change', function() {
            // Reset validation flag when a new file is selected
            importFileValidated = false;
            validatedFileName = null;
            console.log('🔄 New file selected, validation flag reset');
        });
    }

    // Initialize default selections
    formData.senderType = 'number';
    formData.recipientType = 'paste_number';

    // Set default visibility
    document.getElementById('sender-id-section').style.display = 'none';
    document.getElementById('groups-section').style.display = 'none';
    document.getElementById('import-section').style.display = 'none';

    // Initialize sender counts
    updateSenderCounts();
});

// Import functionality - track validation state
let importFileValidated = false;
let validatedFileName = null;

function checkDuplicateImport() {
    const file = document.getElementById('import-file').files[0];
    if (!file) {
        showNotification('Please select a file first', 'warning', 'File Selection Required');
        return;
    }

    // Check if this file has already been validated
    if (importFileValidated && validatedFileName === file.name) {
        showAlreadyUploadedModal();
        return;
    }

    const formData = new FormData();
    formData.append('import_xls', file);
    formData.append('_token', '{{ csrf_token() }}');

    // Include CSV mapping if available
    const csvMappingInput = document.getElementById('csv_mapping');
    if (csvMappingInput && csvMappingInput.value) {
        formData.append('csv_mapping', csvMappingInput.value);
        console.log('📋 Including CSV mapping:', csvMappingInput.value);
    }

    const loader = document.getElementById('check_loader');
    const button = document.getElementById('checkDuplicate');

    loader.style.display = 'inline-block';
    button.disabled = true;

    fetch('{{ route("customer.campaign.check.duplicate_numbers") }}', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        loader.style.display = 'none';
        button.disabled = false;
        console.log('✅ CheckDuplicate button re-enabled after API call');

        // Check if this is a large file being processed asynchronously
        if (data.large_file_processing && data.temp_group_id) {
            console.log('🔄 Large file processing started, polling for status...');

            // Show professional processing modal
            showProcessingModal();

            // Start polling for import progress
            pollImportProgress(data.temp_group_id, data.file);
            return;
        }

        if (data.count && data.file) {
            const downloadBtn = document.getElementById('downloadDuplicates');
            downloadBtn.setAttribute('data-id', data.file);
            downloadBtn.style.display = 'block';
            document.getElementById('duplicate_count').textContent = data.count;
        }

        if (data.valid_count !== undefined) {
            document.getElementById('import-contact-count').textContent = data.valid_count;

            // Show import results
            const resultsDiv = document.getElementById('importedNumbersDisplay');
            const resultsContent = document.getElementById('import-results-content');

            resultsContent.innerHTML = `
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-bottom: 1rem;">
                    <div style="text-align: center; padding: 1rem; background: #dcfce7; border-radius: 8px;">
                        <div style="font-size: 24px; font-weight: bold; color: #16a34a;">${data.valid_count || 0}</div>
                        <div style="font-size: 14px; color: #15803d;">Valid</div>
                    </div>
                    <div style="text-align: center; padding: 1rem; background: #fef3c7; border-radius: 8px;">
                        <div style="font-size: 24px; font-weight: bold; color: #d97706;">${data.count || 0}</div>
                        <div style="font-size: 14px; color: #92400e;">Issues</div>
                    </div>
                    <div style="text-align: center; padding: 1rem; background: #e0e7ff; border-radius: 8px;">
                        <div style="font-size: 24px; font-weight: bold; color: #3730a3;">${(data.valid_count || 0) + (data.count || 0)}</div>
                        <div style="font-size: 14px; color: #3730a3;">Total</div>
                    </div>
                </div>
                <div style="font-size: 14px; color: #374151;">
                    <i class="fas fa-check-circle" style="color: #10b981; margin-right: 0.5rem;"></i>Import validation completed successfully!
                </div>
            `;
            resultsDiv.style.display = 'block';

            // Show success notification for completed validation
            showNotification('File validation completed successfully! Your import is ready to use.', 'success', 'Validation Complete');

            // Mark file as validated
            importFileValidated = true;
            validatedFileName = document.getElementById('import-file').files[0].name;
            console.log('✅ File marked as validated:', validatedFileName);
        }

        if (data.message) {
            showNotification(data.message, 'info', 'Upload Status');
        }
    })
    .catch(error => {
        loader.style.display = 'none';
        button.disabled = false;
        console.log('✅ CheckDuplicate button re-enabled after error');
        console.error('Error:', error);
        showNotification('Error checking duplicates. Please try again.', 'error', 'Upload Error');
    });
}

// Show professional processing modal
function showProcessingModal() {
    // Remove any existing modal
    const existingModal = document.getElementById('processing-modal');
    if (existingModal) {
        existingModal.remove();
    }

    const modalHTML = `
        <div id="processing-modal" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.75); z-index: 9999; display: flex; align-items: center; justify-content: center; animation: fadeIn 0.2s ease;">
            <div style="background: white; border-radius: 16px; padding: 3rem; text-align: center; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); max-width: 500px; width: 90%;">

                <!-- Animated spinner -->
                <div style="margin: 0 auto 2rem; width: 80px; height: 80px; position: relative;">
                    <div style="width: 80px; height: 80px; border: 5px solid #e5e7eb; border-top-color: #3b82f6; border-radius: 50%; animation: spin 1s linear infinite;"></div>
                </div>

                <!-- Heading -->
                <h3 style="margin: 0 0 1rem 0; font-size: 24px; font-weight: 700; color: #111827;">
                    Processing Large File
                </h3>

                <!-- Description -->
                <p style="margin: 0 0 1.5rem 0; font-size: 16px; color: #6b7280; line-height: 1.6;">
                    This may take a few minutes. Please wait while we process your contacts.
                </p>

                <!-- Progress text -->
                <div id="import-progress-text" style="padding: 1rem; background: #eff6ff; border-radius: 8px; font-size: 14px; font-weight: 500; color: #1e40af;">
                    Checking progress...
                </div>

                <!-- Progress dots animation -->
                <div style="margin-top: 2rem; display: flex; justify-content: center; gap: 8px;">
                    <div style="width: 10px; height: 10px; background: #3b82f6; border-radius: 50%; animation: pulse 1.5s ease-in-out infinite;"></div>
                    <div style="width: 10px; height: 10px; background: #3b82f6; border-radius: 50%; animation: pulse 1.5s ease-in-out 0.3s infinite;"></div>
                    <div style="width: 10px; height: 10px; background: #3b82f6; border-radius: 50%; animation: pulse 1.5s ease-in-out 0.6s infinite;"></div>
                </div>
            </div>
        </div>

        <style>
            @keyframes fadeIn {
                from { opacity: 0; }
                to { opacity: 1; }
            }
            @keyframes spin {
                from { transform: rotate(0deg); }
                to { transform: rotate(360deg); }
            }
            @keyframes pulse {
                0%, 100% { opacity: 0.3; transform: scale(0.8); }
                50% { opacity: 1; transform: scale(1.2); }
            }
        </style>
    `;

    document.body.insertAdjacentHTML('beforeend', modalHTML);
    console.log('📊 Processing modal shown');
}

// Hide processing modal
function hideProcessingModal() {
    const modal = document.getElementById('processing-modal');
    if (modal) {
        modal.style.animation = 'fadeOut 0.2s ease';
        modal.style.opacity = '0';
        setTimeout(() => modal.remove(), 200);
        console.log('✅ Processing modal hidden');
    }
}

// Show already uploaded warning modal
function showAlreadyUploadedModal() {
    // Remove any existing modal
    const existingModal = document.getElementById('already-uploaded-modal');
    if (existingModal) {
        existingModal.remove();
    }

    const modalHTML = `
        <div id="already-uploaded-modal" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.75); z-index: 9999; display: flex; align-items: center; justify-content: center; animation: fadeIn 0.2s ease;">
            <div style="background: white; border-radius: 16px; padding: 2.5rem; text-align: center; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); max-width: 450px; width: 90%;">

                <!-- Warning Icon -->
                <div style="margin: 0 auto 1.5rem; width: 80px; height: 80px; background: #fef3c7; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2">
                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                        <line x1="12" y1="9" x2="12" y2="13"/>
                        <line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                </div>

                <!-- Heading -->
                <h3 style="margin: 0 0 1rem 0; font-size: 22px; font-weight: 700; color: #111827;">
                    Contacts Already Uploaded
                </h3>

                <!-- Description -->
                <p style="margin: 0 0 2rem 0; font-size: 15px; color: #6b7280; line-height: 1.6;">
                    This file has already been validated and is ready to use. Click "Continue to Campaign" to proceed with your campaign.
                </p>

                <!-- Buttons -->
                <div style="display: flex; gap: 12px; justify-content: center;">
                    <button onclick="closeAlreadyUploadedModal()" style="background: #f3f4f6; color: #374151; border: 1px solid #d1d5db; padding: 10px 24px; border-radius: 8px; cursor: pointer; font-size: 15px; font-weight: 500; transition: background 0.2s;" onmouseover="this.style.background='#e5e7eb'" onmouseout="this.style.background='#f3f4f6'">
                        Close
                    </button>
                    <button onclick="revalidateFile()" style="background: #3b82f6; color: white; border: none; padding: 10px 24px; border-radius: 8px; cursor: pointer; font-size: 15px; font-weight: 500; transition: background 0.2s;" onmouseover="this.style.background='#2563eb'" onmouseout="this.style.background='#3b82f6'">
                        Validate Anyway
                    </button>
                </div>
            </div>
        </div>

        <style>
            @keyframes fadeIn {
                from { opacity: 0; }
                to { opacity: 1; }
            }
        </style>
    `;

    document.body.insertAdjacentHTML('beforeend', modalHTML);
    console.log('⚠️ Already uploaded modal shown');
}

// Close already uploaded modal
function closeAlreadyUploadedModal() {
    const modal = document.getElementById('already-uploaded-modal');
    if (modal) {
        modal.style.opacity = '0';
        setTimeout(() => modal.remove(), 200);
    }
}

// Force revalidation
function revalidateFile() {
    importFileValidated = false;
    validatedFileName = null;
    closeAlreadyUploadedModal();
    console.log('🔄 Forcing revalidation...');
    checkDuplicateImport();
}

// Poll for large file import progress
function pollImportProgress(groupId, fileId, pollCount = 0) {
    const maxPolls = 120; // Poll for up to 10 minutes (120 * 5 seconds)

    if (pollCount >= maxPolls) {
        hideProcessingModal();
        showNotification('Import is taking longer than expected. Please check your groups list for the import status.', 'warning', 'Import In Progress');
        return;
    }

    fetch(`{{ route("customer.campaign.check.import.progress") }}?group_id=${groupId}`)
        .then(response => response.json())
        .then(data => {
            const progressText = document.getElementById('import-progress-text');

            if (data.completed) {
                // Import completed successfully!
                console.log('✅ Import completed:', data.contact_count, 'contacts');

                // Hide the processing modal
                hideProcessingModal();

                // Update UI with final results
                document.getElementById('import-contact-count').textContent = data.contact_count;

                const resultsDiv = document.getElementById('importedNumbersDisplay');
                const resultsContent = document.getElementById('import-results-content');

                // Show detailed import stats
                const stats = data.duplicate_stats || {};
                const duplicates = stats.duplicates || 0;
                const emptyNumbers = stats.empty_numbers || 0;
                const invalidNumbers = stats.invalid_numbers || 0;
                const totalSkipped = stats.total_skipped || 0;
                const totalRows = stats.total_rows || data.contact_count;

                let statsMessage = 'Large file import completed successfully!';
                let detailsHtml = '';

                if (totalSkipped > 0) {
                    statsMessage = `Imported ${data.contact_count} unique contacts. ${totalSkipped} rows were skipped.`;

                    let skipDetails = [];
                    if (duplicates > 0) skipDetails.push(`${duplicates} duplicates`);
                    if (emptyNumbers > 0) skipDetails.push(`${emptyNumbers} empty phone numbers`);
                    if (invalidNumbers > 0) skipDetails.push(`${invalidNumbers} invalid phone numbers`);

                    if (skipDetails.length > 0) {
                        detailsHtml = `<div style="font-size: 13px; color: #6b7280; margin-top: 0.5rem;">Skipped: ${skipDetails.join(', ')}</div>`;
                    }
                }

                resultsContent.innerHTML = `
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-bottom: 1rem;">
                        <div style="text-align: center; padding: 1rem; background: #dcfce7; border-radius: 8px;">
                            <div style="font-size: 24px; font-weight: bold; color: #16a34a;">${data.contact_count}</div>
                            <div style="font-size: 14px; color: #15803d;">Imported</div>
                        </div>
                        <div style="text-align: center; padding: 1rem; background: #fef3c7; border-radius: 8px;">
                            <div style="font-size: 24px; font-weight: bold; color: #d97706;">${totalSkipped}</div>
                            <div style="font-size: 14px; color: #92400e;">Skipped</div>
                        </div>
                        <div style="text-align: center; padding: 1rem; background: #e0e7ff; border-radius: 8px;">
                            <div style="font-size: 24px; font-weight: bold; color: #3730a3;">${totalRows}</div>
                            <div style="font-size: 14px; color: #3730a3;">Total Rows in File</div>
                        </div>
                    </div>
                    <div style="font-size: 14px; color: #374151;">
                        <i class="fas fa-check-circle" style="color: #10b981; margin-right: 0.5rem;"></i>${statsMessage}
                        ${detailsHtml}
                    </div>
                `;
                resultsDiv.style.display = 'block';

                showNotification(statsMessage, 'success', 'Import Complete');

                // Mark file as validated for large files too
                importFileValidated = true;
                validatedFileName = document.getElementById('import-file').files[0]?.name;
                importedGroupId = groupId; // Store for suppression list check
                console.log('✅ Large file marked as validated:', validatedFileName, 'groupId:', groupId);

            } else if (data.failed) {
                // Import failed
                console.error('❌ Import failed:', data.fail_message);

                // Hide the processing modal
                hideProcessingModal();

                showNotification('Import failed: ' + (data.fail_message || 'Unknown error'), 'error', 'Import Failed');

                const resultsDiv = document.getElementById('importedNumbersDisplay');
                const resultsContent = document.getElementById('import-results-content');
                resultsContent.innerHTML = `
                    <div style="text-align: center; padding: 2rem;">
                        <div style="font-size: 48px; margin-bottom: 1rem; color: #ef4444;">❌</div>
                        <div style="font-size: 18px; font-weight: 600; color: #dc2626; margin-bottom: 0.5rem;">Import Failed</div>
                        <div style="font-size: 14px; color: #6b7280;">${data.fail_message || 'Unknown error occurred'}</div>
                    </div>
                `;
                resultsDiv.style.display = 'block';

            } else {
                // Still processing - update progress text and continue polling
                if (progressText) {
                    progressText.textContent = `Imported ${data.contact_count} contacts so far... (${pollCount * 5}s elapsed)`;
                }

                // Poll again in 5 seconds
                setTimeout(() => pollImportProgress(groupId, fileId, pollCount + 1), 5000);
            }
        })
        .catch(error => {
            console.error('Error checking import progress:', error);

            // Continue polling even on error (might be temporary network issue)
            setTimeout(() => pollImportProgress(groupId, fileId, pollCount + 1), 5000);
        });
}

function downloadDuplicates() {
    const downloadBtn = document.getElementById('downloadDuplicates');
    const fileId = downloadBtn.getAttribute('data-id');

    if (fileId) {
        window.open('{{ route("customer.campaign.check.duplicate_numbers") }}?id=' + fileId, '_blank');
    }
}

// Add file change listener for contact counting
document.addEventListener('DOMContentLoaded', function() {
    const importFile = document.getElementById('import-file');
    if (importFile) {
        importFile.addEventListener('change', function() {
            // Reset displays when file changes
            document.getElementById('downloadDuplicates').style.display = 'none';
            document.getElementById('importedNumbersDisplay').style.display = 'none';
            document.getElementById('import-contact-count').textContent = '0';
            document.getElementById('duplicate_count').textContent = '0';
        });
    }
});


// MMS File Upload Handling
function handleFileUpload(input) {
    const files = Array.from(input.files);
    const uploadArea = document.getElementById('upload-area');
    const uploadedFilesDiv = document.getElementById('uploaded-files');
    const uploadIcon = document.getElementById('upload-icon');
    const uploadTitle = document.getElementById('upload-title');
    const uploadSubtitle = document.getElementById('upload-subtitle');

    if (files.length > 0) {
        // Update upload area appearance
        uploadArea.style.border = '2px solid #10b981';
        uploadArea.style.background = '#f0fdf4';
        uploadIcon.innerHTML = '<i class="fas fa-check-circle"></i>';
        uploadIcon.style.color = '#10b981';
        uploadTitle.textContent = `${files.length} file(s) selected`;
        uploadTitle.style.color = '#10b981';
        uploadSubtitle.textContent = 'Click to change files or add more';

        // Display uploaded files
        uploadedFilesDiv.innerHTML = '';
        files.forEach((file, index) => {
            const fileDiv = document.createElement('div');
            fileDiv.style.cssText = `
                background: white;
                border: 1px solid #e5e7eb;
                border-radius: 8px;
                padding: 1rem;
                margin-bottom: 0.75rem;
                display: flex;
                align-items: center;
                gap: 1rem;
                transition: all 0.2s ease;
            `;

            // File icon based on type
            let fileIcon = '<i class="fas fa-paperclip"></i>';
            if (file.type.startsWith('image/')) {
                fileIcon = '<i class="fas fa-image"></i>';
            } else if (file.type.startsWith('video/')) {
                fileIcon = '<i class="fas fa-video"></i>';
            } else if (file.type === 'application/pdf') {
                fileIcon = '<i class="fas fa-file-pdf"></i>';
            }

            // Format file size
            const formatFileSize = (bytes) => {
                if (bytes === 0) return '0 Bytes';
                const k = 1024;
                const sizes = ['Bytes', 'KB', 'MB', 'GB'];
                const i = Math.floor(Math.log(bytes) / Math.log(k));
                return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
            };

            fileDiv.innerHTML = `
                <div style="font-size: 2rem;">${fileIcon}</div>
                <div style="flex: 1;">
                    <div style="font-weight: 600; color: #1f2937; margin-bottom: 0.25rem;">${file.name}</div>
                    <div style="font-size: 14px; color: #6b7280;">${formatFileSize(file.size)} • ${file.type}</div>
                </div>
                <button type="button" onclick="removeFile(${index})" style="
                    background: #ef4444;
                    color: white;
                    border: none;
                    border-radius: 6px;
                    padding: 0.5rem 1rem;
                    cursor: pointer;
                    font-size: 14px;
                    font-weight: 500;
                    transition: background-color 0.2s;
                " onmouseover="this.style.background='#dc2626'" onmouseout="this.style.background='#ef4444'">
                    Remove
                </button>
            `;

            // Add thumbnail for images
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const thumbnail = document.createElement('img');
                    thumbnail.src = e.target.result;
                    thumbnail.style.cssText = `
                        width: 60px;
                        height: 60px;
                        object-fit: cover;
                        border-radius: 6px;
                        border: 2px solid #e5e7eb;
                    `;
                    fileDiv.querySelector('div[style*="font-size: 2rem"]').replaceWith(thumbnail);
                };
                reader.readAsDataURL(file);
            }

            uploadedFilesDiv.appendChild(fileDiv);
        });
    } else {
        resetUploadArea();
    }

    // Update live preview when files change
    updateLivePreview();
}

function removeFile(index) {
    const mediaFiles = document.getElementById('media-files');
    const dt = new DataTransfer();
    const files = Array.from(mediaFiles.files);

    // Remove the file at the specified index
    files.splice(index, 1);

    // Rebuild the FileList
    files.forEach(file => dt.items.add(file));
    mediaFiles.files = dt.files;

    // Refresh the display
    handleFileUpload(mediaFiles);

    // Update live preview
    updateLivePreview();
}

function resetUploadArea() {
    const uploadArea = document.getElementById('upload-area');
    const uploadedFilesDiv = document.getElementById('uploaded-files');
    const uploadIcon = document.getElementById('upload-icon');
    const uploadTitle = document.getElementById('upload-title');
    const uploadSubtitle = document.getElementById('upload-subtitle');

    uploadArea.style.border = '2px dashed #d1d5db';
    uploadArea.style.background = 'transparent';
    uploadIcon.textContent = '📁';
    uploadIcon.style.color = 'inherit';
    uploadTitle.textContent = 'Click to upload media files';
    uploadTitle.style.color = 'inherit';
    uploadSubtitle.textContent = 'Images (JPG, PNG, GIF), Videos (MP4, MOV), PDFs - up to 50MB';
    uploadedFilesDiv.innerHTML = '';
}

// Initialize
showStep(1);

// Real-time preview functionality
function updateLivePreview() {
    const messageText = document.getElementById('message-content');
    const livePreviewMessage = document.getElementById('live-preview-message');
    const liveCharCount = document.getElementById('live-char-count');
    const liveSMSParts = document.getElementById('live-sms-parts');
    const liveMessageType = document.getElementById('live-message-type');

    if (messageText && livePreviewMessage) {
        const text = messageText.value || 'Start typing your message to see the preview...';
        // Convert line breaks to HTML <br> tags for proper display
        const formattedText = text.replace(/\n/g, '<br>');
        livePreviewMessage.innerHTML = formattedText;

        // Update character count
        const charCount = messageText.value.length;
        if (liveCharCount) liveCharCount.textContent = charCount;

        // Calculate SMS parts (160 characters per SMS)
        const smsParts = Math.max(1, Math.ceil(charCount / 160));
        if (liveSMSParts) liveSMSParts.textContent = smsParts;

        // Update message type based on content
        const hasMedia = document.getElementById('uploaded-files')?.children.length > 0;
        if (liveMessageType) {
            liveMessageType.textContent = hasMedia ? 'MMS' : 'SMS';
        }

        // Handle media preview
        const liveMediaContainer = document.getElementById('live-preview-media');
        const liveMediaPreview = document.getElementById('live-media-preview');
        const mediaFiles = document.getElementById('media-files');

        if (hasMedia && mediaFiles && mediaFiles.files && mediaFiles.files.length > 0) {
            const file = mediaFiles.files[0]; // Show first file
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    liveMediaPreview.src = e.target.result;
                    liveMediaPreview.style.display = 'block';
                    liveMediaContainer.style.display = 'block';
                };
                reader.readAsDataURL(file);
            } else {
                // For non-image files, hide the preview
                liveMediaContainer.style.display = 'none';
            }
        } else {
            // No media, hide the preview
            liveMediaContainer.style.display = 'none';
        }
    }

    // Update sender name
    const liveSenderName = document.getElementById('live-sender-name');
    const campaignTitle = document.getElementById('campaign-title');
    if (liveSenderName && campaignTitle) {
        liveSenderName.textContent = campaignTitle.value || 'Your Campaign';
    }

    // Update timestamp
    const livePreviewTime = document.getElementById('live-preview-time');
    if (livePreviewTime) {
        const now = new Date();
        livePreviewTime.textContent = now.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
    }
}

// Add event listeners for real-time updates
document.addEventListener('DOMContentLoaded', function() {
    // Update preview when typing in message text
    const messageText = document.getElementById('message-content');
    if (messageText) {
        messageText.addEventListener('input', updateLivePreview);
        messageText.addEventListener('keyup', updateLivePreview);
    }

    // Update preview when campaign title changes
    const campaignTitle = document.getElementById('campaign-title');
    if (campaignTitle) {
        campaignTitle.addEventListener('input', updateLivePreview);
    }

    // Initial preview update
    updateLivePreview();

    // Update preview every second for timestamp
    setInterval(updateLivePreview, 60000); // Update every minute
});
</script>

{{-- Verify dependencies before loading CSV mapping --}}
<script>
    console.log('🔍 Campaign Page: Checking dependencies...');
    console.log('✅ XLSX available:', typeof XLSX !== 'undefined');
    console.log('✅ Import file input exists:', !!document.getElementById('import-file'));
    console.log('🔄 Campaign Page: Ready to load CSV mapping component...');
</script>

{{-- Include the CSV mapping functionality for import contacts --}}
<script src="{{ asset('js/csv-mapping-campaign.js') }}?v={{ time() }}"></script>

@endsection
