@extends('layouts.customer')

@section('title', 'Create Campaign (Beta)')

@section('extra-css')
    <style>
        /* Reset and base styles */
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Oxygen', 'Ubuntu', 'Cantarell', sans-serif;
        }
        /* Enhanced global styles for the wizard */
        .wizard-container {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 1rem;
        }

        .wizard-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }

        /* Phone preview enhancements */
        .phone-mockup {
            background: linear-gradient(135deg, #1f2937, #111827);
            border-radius: 2rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        /* Smooth transitions for everything */
        * {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 3px;
        }

        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        /* Button hover effects */
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15) !important;
        }

        /* Card hover effects */
        .message-type-card:hover,
        .schedule-card:hover,
        .recipient-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
    </style>
@endsection

@section('content')
<div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 2rem 0;">
    <!-- Beta Badge and Header -->
    <div style="text-align: center; margin-bottom: 3rem;">
        <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(255,255,255,0.1); color: white; padding: 0.75rem 1.5rem; border-radius: 50px; font-size: 0.875rem; font-weight: 500; margin-bottom: 1.5rem; border: 1px solid rgba(255,255,255,0.2);">
            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
            </svg>
            Beta Version - Modern Campaign Wizard
        </div>
        <h1 style="font-size: 3rem; font-weight: bold; color: white; margin-bottom: 1rem; text-shadow: 0 2px 4px rgba(0,0,0,0.1);">Create New Campaign</h1>
        <p style="color: rgba(255,255,255,0.9); font-size: 1.25rem; font-weight: 300;">Design and launch your SMS/MMS campaign with our streamlined wizard</p>
    </div>

    <!-- Main Wizard Container -->
    <div style="max-width: 1200px; margin: 0 auto; padding: 0 2rem;">
        <div style="background: white; border-radius: 20px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); overflow: hidden;">
            <!-- Wizard Progress Bar -->
            <div style="background: linear-gradient(135deg, #f8fafc 0%, #e0e7ff 100%); padding: 3rem 4rem; border-bottom: 1px solid #e5e7eb;">
                <div style="max-width: 1000px; margin: 0 auto;">
                    <div class="progress-container" style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 2rem;">
                        <div class="step active" data-step="1" style="display: flex; align-items: center; flex: 1;">
                            <div class="step-circle" style="width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: bold; margin-right: 1.5rem; font-size: 1.25rem; box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);">1</div>
                            <div>
                                <div style="font-weight: 600; color: #3b82f6; font-size: 1rem;">Campaign Basics</div>
                                <div style="font-size: 0.875rem; color: #6b7280; margin-top: 0.25rem;">Set up your campaign details</div>
                            </div>
                        </div>
                        <div class="step-line" style="height: 3px; background: linear-gradient(90deg, #e5e7eb 0%, #d1d5db 100%); flex: 1; margin: 0 2rem; border-radius: 1.5px;"></div>
                        <div class="step" data-step="2" style="display: flex; align-items: center; flex: 1;">
                            <div class="step-circle" style="width: 60px; height: 60px; border-radius: 50%; background: #e5e7eb; color: #6b7280; display: flex; align-items: center; justify-content: center; font-weight: bold; margin-right: 1.5rem; font-size: 1.25rem;">2</div>
                            <div>
                                <div style="font-weight: 600; color: #6b7280; font-size: 1rem;">Sender & Recipients</div>
                                <div style="font-size: 0.875rem; color: #9ca3af; margin-top: 0.25rem;">Choose who sends and receives</div>
                            </div>
                        </div>
                        <div class="step-line" style="height: 3px; background: linear-gradient(90deg, #e5e7eb 0%, #d1d5db 100%); flex: 1; margin: 0 2rem; border-radius: 1.5px;"></div>
                        <div class="step" data-step="3" style="display: flex; align-items: center; flex: 1;">
                            <div class="step-circle" style="width: 60px; height: 60px; border-radius: 50%; background: #e5e7eb; color: #6b7280; display: flex; align-items: center; justify-content: center; font-weight: bold; margin-right: 1.5rem; font-size: 1.25rem;">3</div>
                            <div>
                                <div style="font-weight: 600; color: #6b7280; font-size: 1rem;">Message Content</div>
                                <div style="font-size: 0.875rem; color: #9ca3af; margin-top: 0.25rem;">Write your message</div>
                            </div>
                        </div>
                        <div class="step-line" style="height: 3px; background: linear-gradient(90deg, #e5e7eb 0%, #d1d5db 100%); flex: 1; margin: 0 2rem; border-radius: 1.5px;"></div>
                        <div class="step" data-step="4" style="display: flex; align-items: center; flex: 1;">
                            <div class="step-circle" style="width: 60px; height: 60px; border-radius: 50%; background: #e5e7eb; color: #6b7280; display: flex; align-items: center; justify-content: center; font-weight: bold; margin-right: 1.5rem; font-size: 1.25rem;">4</div>
                            <div>
                                <div style="font-weight: 600; color: #6b7280; font-size: 1rem;">Review & Send</div>
                                <div style="font-size: 0.875rem; color: #9ca3af; margin-top: 0.25rem;">Confirm and launch</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Wizard Content -->
            <div class="wizard-content" style="padding: 4rem;">
                <!-- Step 1: Campaign Basics -->
                <div class="wizard-step" id="step-1" style="display: block;">
                    <div style="max-width: 900px; margin: 0 auto;">
                        <h2 style="font-size: 1.5rem; font-weight: bold; margin-bottom: 2rem; color: #1f2937;">Campaign Basics</h2>

                        <div style="margin-bottom: 1.5rem;">
                            <label style="display: block; margin-bottom: 0.5rem; font-weight: 500; color: #374151;">Campaign Title</label>
                            <input type="text" id="campaign-title" placeholder="Enter campaign name..." style="width: 100%; padding: 0.75rem; border: 1px solid #d1d5db; border-radius: 0.5rem; font-size: 1rem;">
                        </div>

                        <div style="margin-bottom: 1.5rem;">
                            <label style="display: block; margin-bottom: 0.5rem; font-weight: 500; color: #374151;">Message Type</label>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                <div class="message-type-card" data-type="sms" style="border: 2px solid #3b82f6; border-radius: 0.5rem; padding: 1rem; cursor: pointer; text-align: center; background: #eff6ff;">
                                    <div style="font-size: 2rem; margin-bottom: 0.5rem;">📱</div>
                                    <div style="font-weight: 500; color: #3b82f6;">SMS</div>
                                    <div style="font-size: 0.875rem; color: #6b7280;">Text messages up to 160 characters</div>
                                </div>
                                <div class="message-type-card" data-type="mms" style="border: 2px solid #e5e7eb; border-radius: 0.5rem; padding: 1rem; cursor: pointer; text-align: center;">
                                    <div style="font-size: 2rem; margin-bottom: 0.5rem;">🖼️</div>
                                    <div style="font-weight: 500; color: #374151;">MMS</div>
                                    <div style="font-size: 0.875rem; color: #6b7280;">Rich media messages with images</div>
                                </div>
                            </div>
                        </div>

                        <div style="margin-bottom: 2rem;">
                            <label style="display: block; margin-bottom: 0.5rem; font-weight: 500; color: #374151;">Schedule</label>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                <div class="schedule-card" data-schedule="now" style="border: 2px solid #3b82f6; border-radius: 0.5rem; padding: 1rem; cursor: pointer; text-align: center; background: #eff6ff;">
                                    <div style="font-size: 1.5rem; margin-bottom: 0.5rem;">⚡</div>
                                    <div style="font-weight: 500; color: #3b82f6;">Send Now</div>
                                </div>
                                <div class="schedule-card" data-schedule="later" style="border: 2px solid #e5e7eb; border-radius: 0.5rem; padding: 1rem; cursor: pointer; text-align: center;">
                                    <div style="font-size: 1.5rem; margin-bottom: 0.5rem;">⏰</div>
                                    <div style="font-weight: 500; color: #374151;">Schedule Later</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 2: Sender & Recipients -->
                <div class="wizard-step" id="step-2" style="display: none;">
                    <div style="max-width: 900px; margin: 0 auto;">
                        <h2 style="font-size: 1.5rem; font-weight: bold; margin-bottom: 2rem; color: #1f2937;">Sender & Recipients</h2>

                        <div style="margin-bottom: 1.5rem;">
                            <label style="display: block; margin-bottom: 0.5rem; font-weight: 500; color: #374151;">From Number</label>
                            <select id="from-number" style="width: 100%; padding: 0.75rem; border: 1px solid #d1d5db; border-radius: 0.5rem;">
                                <option>Select sender number...</option>
                                @foreach($users_from_number ?? [] as $number)
                                <option value="{{ $number['number'] }}">{{ $number['number'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div style="margin-bottom: 1.5rem;">
                            <label style="display: block; margin-bottom: 0.5rem; font-weight: 500; color: #374151;">Recipients</label>
                            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem;">
                                <div class="recipient-card" data-type="manual" style="border: 2px solid #3b82f6; border-radius: 0.5rem; padding: 1rem; cursor: pointer; text-align: center; background: #eff6ff;">
                                    <div style="font-size: 1.5rem; margin-bottom: 0.5rem;">✍️</div>
                                    <div style="font-weight: 500; color: #3b82f6;">Manual Entry</div>
                                </div>
                                <div class="recipient-card" data-type="group" style="border: 2px solid #e5e7eb; border-radius: 0.5rem; padding: 1rem; cursor: pointer; text-align: center;">
                                    <div style="font-size: 1.5rem; margin-bottom: 0.5rem;">👥</div>
                                    <div style="font-weight: 500; color: #374151;">Contact Group</div>
                                </div>
                                <div class="recipient-card" data-type="upload" style="border: 2px solid #e5e7eb; border-radius: 0.5rem; padding: 1rem; cursor: pointer; text-align: center;">
                                    <div style="font-size: 1.5rem; margin-bottom: 0.5rem;">📄</div>
                                    <div style="font-weight: 500; color: #374151;">Upload File</div>
                                </div>
                            </div>
                        </div>

                        <div id="recipients-input" style="margin-bottom: 1.5rem;">
                            <label style="display: block; margin-bottom: 0.5rem; font-weight: 500; color: #374151;">Phone Numbers</label>
                            <textarea id="phone-numbers" placeholder="Enter phone numbers (one per line)..." style="width: 100%; padding: 0.75rem; border: 1px solid #d1d5db; border-radius: 0.5rem; height: 120px; resize: vertical;"></textarea>
                            <div style="font-size: 0.875rem; color: #6b7280; margin-top: 0.5rem;">Enter phone numbers separated by commas or new lines</div>
                        </div>
                    </div>
                </div>

                <!-- Step 3: Message Content -->
                <div class="wizard-step" id="step-3" style="display: none;">
                    <div style="max-width: 900px; margin: 0 auto;">
                        <h2 style="font-size: 1.5rem; font-weight: bold; margin-bottom: 2rem; color: #1f2937;">Message Content</h2>

                        <div style="margin-bottom: 1.5rem;">
                            <label style="display: block; margin-bottom: 0.5rem; font-weight: 500; color: #374151;">Message Text</label>
                            <textarea id="message-content" placeholder="Type your message here..." style="width: 100%; padding: 0.75rem; border: 1px solid #d1d5db; border-radius: 0.5rem; height: 120px; resize: vertical;"></textarea>
                            <div style="display: flex; justify-content: between; align-items: center; margin-top: 0.5rem;">
                                <div style="font-size: 0.875rem; color: #6b7280;">Character count: <span id="char-count">0</span>/160</div>
                            </div>
                        </div>

                        <div id="mms-upload" style="margin-bottom: 1.5rem; display: none;">
                            <label style="display: block; margin-bottom: 0.5rem; font-weight: 500; color: #374151;">Media Files</label>
                            <div style="border: 2px dashed #d1d5db; border-radius: 0.5rem; padding: 2rem; text-align: center;">
                                <input type="file" id="media-files" multiple accept="image/*,video/*" style="display: none;">
                                <div onclick="document.getElementById('media-files').click()" style="cursor: pointer;">
                                    <div style="font-size: 2rem; margin-bottom: 0.5rem;">📁</div>
                                    <div style="font-weight: 500; margin-bottom: 0.5rem;">Click to upload media files</div>
                                    <div style="font-size: 0.875rem; color: #6b7280;">Images, videos up to 50MB</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 4: Review & Send -->
                <div class="wizard-step" id="step-4" style="display: none;">
                    <div style="max-width: 900px; margin: 0 auto;">
                        <h2 style="font-size: 1.5rem; font-weight: bold; margin-bottom: 2rem; color: #1f2937;">Review & Send</h2>

                        <div style="background: #f9fafb; border-radius: 0.5rem; padding: 1.5rem; margin-bottom: 2rem;">
                            <h3 style="font-weight: 500; margin-bottom: 1rem; color: #374151;">Campaign Summary</h3>
                            <div style="space-y: 0.5rem;">
                                <div><strong>Title:</strong> <span id="review-title">-</span></div>
                                <div><strong>Type:</strong> <span id="review-type">-</span></div>
                                <div><strong>From:</strong> <span id="review-from">-</span></div>
                                <div><strong>Recipients:</strong> <span id="review-recipients">-</span></div>
                                <div><strong>Message:</strong> <span id="review-message">-</span></div>
                            </div>
                        </div>

                        <div style="background: #fef3c7; border-radius: 0.5rem; padding: 1rem; margin-bottom: 2rem;">
                            <div style="display: flex; align-items: center;">
                                <div style="font-size: 1.25rem; margin-right: 0.5rem;">⚠️</div>
                                <div style="font-size: 0.875rem; color: #92400e;">
                                    <strong>Important:</strong> Please review all details before sending. This action cannot be undone.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Navigation Buttons -->
                <div style="border-top: 1px solid #e5e7eb; padding: 2rem 4rem; background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);">
                    <div style="max-width: 900px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center;">
                        <button id="prev-btn" onclick="prevStep()" style="background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%); color: white; padding: 1rem 2rem; border: none; border-radius: 10px; cursor: pointer; font-weight: 600; display: none; font-size: 1rem; box-shadow: 0 4px 12px rgba(107, 114, 128, 0.3); transition: all 0.3s ease;">← Previous</button>
                        <div style="flex: 1;"></div>
                        <button id="next-btn" onclick="nextStep()" style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); color: white; padding: 1rem 2rem; border: none; border-radius: 10px; cursor: pointer; font-weight: 600; font-size: 1rem; box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3); transition: all 0.3s ease;">Next Step →</button>
                        <button id="send-btn" onclick="sendCampaign()" style="background: linear-gradient(135deg, #10b981 0%, #047857 100%); color: white; padding: 1rem 2rem; border: none; border-radius: 10px; cursor: pointer; font-weight: 600; display: none; font-size: 1rem; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3); transition: all 0.3s ease;">🚀 Send Campaign</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Back to Original Link -->
        <div style="text-align: center; margin-top: 3rem;">
            <a href="{{ route('customer.campaign.create') }}"
               style="display: inline-flex; align-items: center; gap: 0.5rem; color: rgba(255,255,255,0.8); text-decoration: none; font-size: 0.875rem; padding: 0.75rem 1.5rem; background: rgba(255,255,255,0.1); border-radius: 50px; border: 1px solid rgba(255,255,255,0.2); transition: all 0.3s ease;"
               onmouseover="this.style.background='rgba(255,255,255,0.2)'; this.style.color='white'"
               onmouseout="this.style.background='rgba(255,255,255,0.1)'; this.style.color='rgba(255,255,255,0.8)'">
                <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Back to Original Campaign Creator
            </a>
        </div>
    </div>
</div>
@endsection

@section('extra-scripts')
<script>
// Wizard functionality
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
    files: []
};

function showStep(stepNumber) {
    // Hide all steps
    for (let i = 1; i <= totalSteps; i++) {
        document.getElementById(`step-${i}`).style.display = 'none';
        const stepElement = document.querySelector(`[data-step="${i}"]`);
        const stepCircle = stepElement.querySelector('.step-circle');

        if (i < stepNumber) {
            // Completed steps
            stepCircle.style.background = 'linear-gradient(135deg, #10b981 0%, #047857 100%)';
            stepCircle.style.color = 'white';
            stepCircle.style.boxShadow = '0 4px 12px rgba(16, 185, 129, 0.3)';
        } else if (i === stepNumber) {
            // Current step
            stepCircle.style.background = 'linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%)';
            stepCircle.style.color = 'white';
            stepCircle.style.boxShadow = '0 4px 12px rgba(59, 130, 246, 0.3)';
        } else {
            // Future steps
            stepCircle.style.background = '#e5e7eb';
            stepCircle.style.color = '#6b7280';
            stepCircle.style.boxShadow = 'none';
        }
    }

    // Show current step
    document.getElementById(`step-${stepNumber}`).style.display = 'block';

    // Update navigation buttons
    const prevBtn = document.getElementById('prev-btn');
    const nextBtn = document.getElementById('next-btn');
    const sendBtn = document.getElementById('send-btn');

    prevBtn.style.display = stepNumber > 1 ? 'block' : 'none';
    nextBtn.style.display = stepNumber < totalSteps ? 'block' : 'none';
    sendBtn.style.display = stepNumber === totalSteps ? 'block' : 'none';
}

function nextStep() {
    if (validateCurrentStep()) {
        saveCurrentStep();
        currentStep++;
        if (currentStep === totalSteps) {
            updateReviewStep();
        }
        showStep(currentStep);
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
                alert('Please enter a campaign title');
                return false;
            }
            return true;
        case 2:
            const fromNumber = document.getElementById('from-number').value;
            const recipients = document.getElementById('phone-numbers').value.trim();
            if (!fromNumber || fromNumber === 'Select sender number...') {
                alert('Please select a sender number');
                return false;
            }
            if (!recipients) {
                alert('Please enter recipient phone numbers');
                return false;
            }
            return true;
        case 3:
            const message = document.getElementById('message-content').value.trim();
            if (!message) {
                alert('Please enter a message');
                return false;
            }
            return true;
    }
    return true;
}

function saveCurrentStep() {
    switch(currentStep) {
        case 1:
            formData.title = document.getElementById('campaign-title').value.trim();
            formData.messageType = document.querySelector('.message-type-card[style*="border: 2px solid rgb(59, 130, 246)"]')?.dataset.type || 'sms';
            formData.schedule = document.querySelector('.schedule-card[style*="border: 2px solid rgb(59, 130, 246)"]')?.dataset.schedule || 'now';
            break;
        case 2:
            formData.fromNumber = document.getElementById('from-number').value;
            formData.recipientType = document.querySelector('.recipient-card[style*="border: 2px solid rgb(59, 130, 246)"]')?.dataset.type || 'manual';
            formData.recipients = document.getElementById('phone-numbers').value.trim();
            break;
        case 3:
            formData.message = document.getElementById('message-content').value.trim();
            break;
    }
}

function updateReviewStep() {
    document.getElementById('review-title').textContent = formData.title;
    document.getElementById('review-type').textContent = formData.messageType.toUpperCase();
    document.getElementById('review-from').textContent = formData.fromNumber;

    const recipients = formData.recipients.split(/[,\n]/).filter(r => r.trim()).length;
    document.getElementById('review-recipients').textContent = `${recipients} recipients`;
    document.getElementById('review-message').textContent = formData.message.substring(0, 100) + (formData.message.length > 100 ? '...' : '');
}

function sendCampaign() {
    if (confirm('Are you sure you want to send this campaign? This action cannot be undone.')) {
        // Create form data for submission
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '{{ route("customer.campaign.store") }}';

        // Add CSRF token
        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = '_token';
        csrfInput.value = '{{ csrf_token() }}';
        form.appendChild(csrfInput);

        // Add form fields
        const fields = {
            'title': formData.title,
            'message_type': formData.messageType,
            'sender_type': 'number',
            'from_numbers[]': formData.fromNumber,
            'to_numbers': formData.recipients,
            'message': formData.message,
            'schedule_date': formData.schedule === 'now' ? '' : new Date().toISOString(),
            'date': formData.schedule === 'now' ? '' : new Date().toISOString().split('T')[0],
            'time': formData.schedule === 'now' ? '' : new Date().toTimeString().split(' ')[0].substring(0, 5)
        };

        Object.keys(fields).forEach(key => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = key;
            input.value = fields[key];
            form.appendChild(input);
        });

        document.body.appendChild(form);
        form.submit();
    }
}

// Event listeners for card selections
document.addEventListener('DOMContentLoaded', function() {
    // Message type selection
    document.querySelectorAll('.message-type-card').forEach(card => {
        card.addEventListener('click', function() {
            document.querySelectorAll('.message-type-card').forEach(c => {
                c.style.border = '2px solid #e5e7eb';
                c.style.background = 'white';
                c.querySelector('div:nth-child(2)').style.color = '#374151';
            });
            this.style.border = '2px solid #3b82f6';
            this.style.background = '#eff6ff';
            this.querySelector('div:nth-child(2)').style.color = '#3b82f6';

            // Show/hide MMS upload
            const mmsUpload = document.getElementById('mms-upload');
            if (this.dataset.type === 'mms') {
                mmsUpload.style.display = 'block';
            } else {
                mmsUpload.style.display = 'none';
            }
        });
    });

    // Schedule selection
    document.querySelectorAll('.schedule-card').forEach(card => {
        card.addEventListener('click', function() {
            document.querySelectorAll('.schedule-card').forEach(c => {
                c.style.border = '2px solid #e5e7eb';
                c.style.background = 'white';
                c.querySelector('div:nth-child(2)').style.color = '#374151';
            });
            this.style.border = '2px solid #3b82f6';
            this.style.background = '#eff6ff';
            this.querySelector('div:nth-child(2)').style.color = '#3b82f6';
        });
    });

    // Recipient type selection
    document.querySelectorAll('.recipient-card').forEach(card => {
        card.addEventListener('click', function() {
            document.querySelectorAll('.recipient-card').forEach(c => {
                c.style.border = '2px solid #e5e7eb';
                c.style.background = 'white';
                c.querySelector('div:nth-child(2)').style.color = '#374151';
            });
            this.style.border = '2px solid #3b82f6';
            this.style.background = '#eff6ff';
            this.querySelector('div:nth-child(2)').style.color = '#3b82f6';
        });
    });

    // Character counter
    const messageTextarea = document.getElementById('message-content');
    const charCount = document.getElementById('char-count');

    messageTextarea.addEventListener('input', function() {
        charCount.textContent = this.value.length;
        if (this.value.length > 160) {
            charCount.style.color = '#ef4444';
        } else {
            charCount.style.color = '#6b7280';
        }
    });

    // Initialize wizard
    showStep(1);
});
</script>

@endsection