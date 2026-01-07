@extends('layouts.nexus-design-system')

@section('title', 'Create Campaign')

@section('extra-css')
    <link rel="stylesheet" href="{{asset('plugins/select2/css/select2.min.css')}}">
    <link rel="stylesheet" href="{{asset('plugins/daterangepicker/daterangepicker.css')}}">
    <style>
        /* Override select2 to match design system */
        .select2-container--default .select2-selection--single,
        .select2-container--default .select2-selection--multiple {
            border: 1px solid var(--nexus-border-color);
            border-radius: var(--nexus-border-radius);
            min-height: 42px;
            background-color: var(--nexus-background-color);
        }
        
        .select2-container--default .select2-selection__rendered {
            line-height: 40px;
            color: var(--nexus-text-color);
        }
        
        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background-color: var(--nexus-primary);
            border: none;
            color: white;
            border-radius: 12px;
            padding: 2px 8px;
            margin: 2px;
        }

        /* Message type toggle buttons */
        .message-type-toggle {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0;
            border: 1px solid var(--nexus-border-color);
            border-radius: var(--nexus-border-radius);
            overflow: hidden;
            margin-bottom: 1.5rem;
        }

        .message-type-btn {
            border: none;
            background: var(--nexus-background-color);
            color: var(--nexus-text-muted);
            padding: 12px 16px;
            font-weight: 500;
            transition: all var(--nexus-transition-duration) var(--nexus-transition-timing);
            border-right: 1px solid var(--nexus-border-color);
        }

        .message-type-btn:last-child {
            border-right: none;
        }

        .message-type-btn:hover {
            background: var(--nexus-background-hover);
            color: var(--nexus-text-color);
        }

        .message-type-btn.active {
            background: var(--nexus-primary);
            color: white;
        }

        /* Recipient type cards */
        .recipient-type-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .recipient-card {
            border: 2px solid transparent;
            border-radius: var(--nexus-border-radius-lg);
            padding: 1.5rem;
            cursor: pointer;
            transition: all var(--nexus-transition-duration) var(--nexus-transition-timing);
            background: var(--nexus-background-color);
        }

        .recipient-card:hover {
            border-color: var(--nexus-primary-light);
            transform: translateY(-2px);
            box-shadow: var(--nexus-shadow-lg);
        }

        .recipient-card.selected {
            border-color: var(--nexus-primary);
            background: var(--nexus-primary-light);
        }

        .recipient-card-icon {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: var(--nexus-primary-light);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            color: var(--nexus-primary);
        }

        .recipient-card.selected .recipient-card-icon {
            background: var(--nexus-primary);
            color: white;
        }

        /* Contact upload area */
        .contact-upload-area {
            border: 2px dashed var(--nexus-border-color);
            border-radius: var(--nexus-border-radius-lg);
            padding: 3rem 2rem;
            text-align: center;
            transition: all var(--nexus-transition-duration) var(--nexus-transition-timing);
            background: var(--nexus-background-color);
        }

        .contact-upload-area.dragover {
            border-color: var(--nexus-primary);
            background: var(--nexus-primary-light);
        }

        .contact-textarea {
            min-height: 200px;
            font-family: var(--nexus-font-mono);
            line-height: 1.6;
            resize: vertical;
        }

        /* Message preview */
        .message-preview {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: var(--nexus-border-radius-lg);
            padding: 2rem;
            color: white;
        }

        .phone-mockup {
            max-width: 300px;
            margin: 0 auto;
            background: #1a1a1a;
            border-radius: 25px;
            padding: 20px 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }

        .phone-screen {
            background: #000;
            border-radius: 15px;
            padding: 20px 15px;
            min-height: 200px;
        }

        .message-bubble {
            background: #007AFF;
            border-radius: 18px 18px 4px 18px;
            padding: 12px 16px;
            margin-bottom: 8px;
            max-width: 80%;
            margin-left: auto;
            color: white;
            font-size: 14px;
            line-height: 1.4;
            word-wrap: break-word;
        }

        .message-info {
            font-size: 11px;
            color: #666;
            text-align: right;
            margin-bottom: 10px;
        }

        /* Stats cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            text-align: center;
            padding: 1rem;
            border-radius: var(--nexus-border-radius);
            background: var(--nexus-background-color);
            border: 1px solid var(--nexus-border-color);
        }

        .stat-number {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--nexus-primary);
            display: block;
        }

        .stat-label {
            font-size: 0.75rem;
            color: var(--nexus-text-muted);
            margin-top: 0.25rem;
        }

        /* File upload styling */
        .file-upload-container {
            position: relative;
            margin-bottom: 1rem;
        }

        .file-upload-preview {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .file-preview-item {
            border: 1px solid var(--nexus-border-color);
            border-radius: var(--nexus-border-radius);
            padding: 0.5rem;
            text-align: center;
            background: var(--nexus-background-color);
            position: relative;
        }

        .file-preview-image {
            width: 100%;
            height: 80px;
            object-fit: cover;
            border-radius: 4px;
            margin-bottom: 0.5rem;
        }

        .file-preview-name {
            font-size: 0.75rem;
            color: var(--nexus-text-muted);
            word-break: break-all;
        }

        .file-remove-btn {
            position: absolute;
            top: -8px;
            right: -8px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--nexus-danger);
            color: white;
            border: none;
            font-size: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .message-type-toggle {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .recipient-type-cards {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
@endsection

@section('content')
<div class="nexus-container">
    <!-- Header -->
    <div class="nexus-page-header">
        <div class="nexus-page-title">
            <h1>Create New Campaign</h1>
            <p class="nexus-text-muted">Send SMS or MMS messages to your contacts with ease</p>
        </div>
        <div class="nexus-page-actions">
            <a href="{{route('customer.campaign.index')}}" class="nexus-btn nexus-btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Campaigns
            </a>
        </div>
    </div>

    <form method="post" role="form" enctype="multipart/form-data" id="campaignForm" action="{{route('customer.campaign.store')}}">
        @csrf
        
        <div class="nexus-grid nexus-grid-cols-1 nexus-grid-lg-cols-3 nexus-gap-8">
            <!-- Main Form Content -->
            <div class="nexus-grid-span-2">
                <!-- Campaign Title -->
                <div class="nexus-card nexus-mb-6">
                    <div class="nexus-card-body">
                        <h3 class="nexus-card-title nexus-mb-4">Campaign Details</h3>
                        <div class="nexus-form-group">
                            <label for="title" class="nexus-form-label">Campaign Title</label>
                            <input type="text" 
                                   id="title"
                                   name="title" 
                                   class="nexus-form-input" 
                                   placeholder="Enter a descriptive campaign title"
                                   value="{{old('title')??(isset($campaign)?$campaign->title:'')}}" 
                                   required>
                            <small class="nexus-form-help">Choose a clear, descriptive name for your campaign</small>
                        </div>
                    </div>
                </div>

                <!-- Message Type Selection -->
                <div class="nexus-card nexus-mb-6">
                    <div class="nexus-card-body">
                        <h3 class="nexus-card-title nexus-mb-4">Message Type</h3>
                        <div class="message-type-toggle">
                            <button type="button" class="message-type-btn active" data-type="sms">
                                <i class="fas fa-sms nexus-mb-2"></i>
                                <div>SMS</div>
                            </button>
                            <button type="button" class="message-type-btn" data-type="mms">
                                <i class="fas fa-image nexus-mb-2"></i>
                                <div>MMS</div>
                            </button>
                            <button type="button" class="message-type-btn" data-type="whatsapp">
                                <i class="fab fa-whatsapp nexus-mb-2"></i>
                                <div>WhatsApp</div>
                            </button>
                            <button type="button" class="message-type-btn" data-type="voicecall">
                                <i class="fas fa-phone nexus-mb-2"></i>
                                <div>Voice</div>
                            </button>
                        </div>
                        <input type="hidden" class="from_selected_type" name="from_selected_type" value="sms">
                    </div>
                </div>

                <!-- Sender Configuration -->
                <div class="nexus-card nexus-mb-6">
                    <div class="nexus-card-body">
                        <h3 class="nexus-card-title nexus-mb-4">Sender Configuration</h3>
                        
                        <div class="nexus-form-group nexus-mb-4" id="sender_type">
                            <label for="sender_type_select" class="nexus-form-label">Sender Type</label>
                            <select name="type" id="sender_type_select" class="nexus-form-input senderType">
                                <option value="number">Phone Number</option>
                                <option value="sender_id">Sender ID</option>
                            </select>
                        </div>

                        <div class="nexus-form-group from-number-section">
                            <label for="campaignFromNumber" class="nexus-form-label">Select Senders</label>
                            <select name="from_number[]" 
                                    id="campaignFromNumber" 
                                    class="nexus-form-input" 
                                    multiple="multiple"
                                    data-placeholder="Choose your sender numbers or groups">
                                @isset($users_from_number)
                                    <optgroup label="From Numbers">
                                        @foreach($users_from_number as $number)
                                            <option value="{{json_encode($number)}}">{{$number['number']}}</option>
                                        @endforeach
                                    </optgroup>
                                @endisset

                                @isset($users_from_groups)
                                    <optgroup label="From Groups">
                                        @foreach($users_from_groups as $group)
                                            <option value="{{json_encode($group)}}">{{$group['number']}}</option>
                                        @endforeach
                                    </optgroup>
                                @endisset
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Recipients -->
                <div class="nexus-card nexus-mb-6">
                    <div class="nexus-card-body">
                        <h3 class="nexus-card-title nexus-mb-4">Recipients</h3>
                        
                        <!-- Recipient Type Selection -->
                        <div class="recipient-type-cards nexus-mb-4">
                            <div class="recipient-card selected" data-type="paste_number">
                                <div class="recipient-card-icon">
                                    <i class="fas fa-edit"></i>
                                </div>
                                <h4 class="nexus-h4 nexus-mb-2">Type Numbers</h4>
                                <p class="nexus-text-muted nexus-mb-0">Enter phone numbers manually, one per line</p>
                            </div>
                            
                            <div class="recipient-card" data-type="group">
                                <div class="recipient-card-icon">
                                    <i class="fas fa-users"></i>
                                </div>
                                <h4 class="nexus-h4 nexus-mb-2">Contact Groups</h4>
                                <p class="nexus-text-muted nexus-mb-0">Select from your saved contact groups</p>
                            </div>
                            
                            <div class="recipient-card" data-type="import_xls">
                                <div class="recipient-card-icon">
                                    <i class="fas fa-upload"></i>
                                </div>
                                <h4 class="nexus-h4 nexus-mb-2">Upload File</h4>
                                <p class="nexus-text-muted nexus-mb-0">Import contacts from Excel or CSV file</p>
                            </div>
                        </div>

                        <!-- Hidden radio inputs for form compatibility -->
                        <input type="radio" name="recipient_type" value="paste_number" checked style="display: none;">
                        <input type="radio" name="recipient_type" value="group" style="display: none;">
                        <input type="radio" name="recipient_type" value="import_xls" style="display: none;">

                        <!-- Recipient Sections -->
                        
                        <!-- Type Numbers Section -->
                        <div class="recipient-section recipient_paste_number">
                            <div class="nexus-form-group">
                                <label for="paste_number_field" class="nexus-form-label">Phone Numbers</label>
                                <textarea name="paste_numbers" 
                                          id="paste_number_field"
                                          class="nexus-form-input contact-textarea" 
                                          placeholder="Enter phone numbers, one per line:&#10;18176662444&#10;1-817-666-2445&#10;(817) 666-2446"
                                          rows="10"></textarea>
                                <div class="nexus-d-flex nexus-justify-between nexus-align-center nexus-mt-2">
                                    <button type="button" class="nexus-btn nexus-btn-secondary nexus-btn-sm download_btn">
                                        <i class="fas fa-download"></i> Download Invalid (<span class="show_duplicate_numbers">0</span>)
                                    </button>
                                    <small class="nexus-text-muted">
                                        Timezone: <strong>{{config('app.timezone')}}</strong> | 
                                        Contacts: <strong class="paste_contact_count">0</strong> | 
                                        Messages: <strong id="amountCount_p">0</strong>
                                    </small>
                                </div>
                            </div>
                        </div>

                        <!-- Contact Groups Section -->
                        <div class="recipient-section recipient_group" style="display: none">
                            <div class="nexus-form-group">
                                <label for="campaignToNumber" class="nexus-form-label">Select Contact Groups</label>
                                <select name="groups[]" 
                                        id="campaignToNumber" 
                                        class="nexus-form-input" 
                                        multiple="multiple"
                                        data-placeholder="Choose contact groups to send messages to">
                                    @isset($groups)
                                        @foreach($groups as $group)
                                            <option data-count="{{$group->contacts_count}}" value="{{$group->id}}">
                                                {{$group->name}} ({{number_format($group->contacts_count)}} contacts)
                                            </option>
                                        @endforeach
                                    @endisset
                                </select>
                                <div class="nexus-text-right nexus-mt-2">
                                    <small class="nexus-text-muted">
                                        Timezone: <strong>{{config('app.timezone')}}</strong> | 
                                        Contacts: <strong id="contectCount">0</strong> | 
                                        Messages: <strong id="amountCount_g">0</strong>
                                    </small>
                                </div>
                            </div>
                        </div>

                        <!-- File Upload Section -->
                        <div class="recipient-section recipient_import_xls" style="display: none">
                            <div class="contact-upload-area" id="file-drop-area">
                                <i class="fas fa-cloud-upload-alt" style="font-size: 3rem; color: var(--nexus-text-muted); margin-bottom: 1rem;"></i>
                                <h4 class="nexus-h4 nexus-mb-2">Upload Contact File</h4>
                                <p class="nexus-text-muted nexus-mb-4">Drag and drop your Excel or CSV file here, or click to browse</p>
                                <input type="file" name="import_xls" id="file-input" class="nexus-form-input" accept=".xlsx,.xls,.csv" style="display: none;">
                                <button type="button" class="nexus-btn nexus-btn-primary" onclick="document.getElementById('file-input').click()">
                                    <i class="fas fa-folder-open"></i> Choose File
                                </button>
                                <div class="nexus-mt-4">
                                    <button id="checkDuplicate" type="button" class="nexus-btn nexus-btn-secondary nexus-btn-sm nexus-mr-2">
                                        <i class="fas fa-search"></i> Check Duplicates
                                        <img id="check_loader" src="{{ asset('images/loading-buffering.gif') }}" alt="" width="16" class="nexus-ml-2" style="display: none;">
                                    </button>
                                    <button id="downloadDuplicates" type="button" class="nexus-btn nexus-btn-warning nexus-btn-sm" style="display: none;">
                                        <i class="fas fa-download"></i> Download Issues (<span id="duplicate_count">0</span>)
                                    </button>
                                </div>
                                <div class="nexus-mt-3">
                                    <a target="_blank" href="{{route('customer.download.sample',['type'=>'group'])}}" class="nexus-text-link">
                                        <i class="fas fa-download"></i> Download Sample File
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Message Content -->
                <div class="nexus-card nexus-mb-6">
                    <div class="nexus-card-body">
                        <h3 class="nexus-card-title nexus-mb-4">Message Content</h3>

                        <!-- MMS File Upload (hidden by default) -->
                        <div class="nexus-form-group nexus-mb-4" id="mms_section" style="display: none;">
                            <label for="message_files" class="nexus-form-label">Media Files</label>
                            <input type="file" 
                                   id="message_files"
                                   name="message_files[]" 
                                   class="nexus-form-input" 
                                   multiple 
                                   accept="image/*,video/*,audio/*">
                            <small class="nexus-form-help">Upload images, videos, or audio files (max 50MB per file)</small>
                            <div id="file-preview-container" class="file-upload-preview"></div>
                        </div>

                        <!-- Voice Settings (hidden by default) -->
                        <div id="voice_section" style="display: none;">
                            <div class="nexus-grid nexus-grid-cols-1 nexus-grid-md-cols-2 nexus-gap-4 nexus-mb-4">
                                <div class="nexus-form-group">
                                    <label for="language" class="nexus-form-label">Language</label>
                                    <select name="language" id="language" class="nexus-form-input">
                                        @foreach(voice_sms_lang() as $lang)
                                            <option value="{{$lang}}">{{strtoupper($lang)}}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="nexus-form-group">
                                    <label for="voice_type" class="nexus-form-label">Voice Gender</label>
                                    <select name="voice_type" id="voice_type" class="nexus-form-input">
                                        <option value="men">Male</option>
                                        <option value="women">Female</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Message Body -->
                        <div class="nexus-form-group">
                            <label for="message" class="nexus-form-label">Message Text</label>
                            <textarea name="template_body" 
                                      id="message"
                                      class="nexus-form-input" 
                                      rows="6"
                                      placeholder="Type your message here... Click to see available templates"></textarea>
                            
                            <!-- Character Counter -->
                            <div class="nexus-d-flex nexus-justify-between nexus-align-center nexus-mt-2">
                                <div class="nexus-text-muted nexus-text-sm">
                                    <strong id="smsCount" class="nexus-text-primary">1</strong> SMS, 
                                    <strong id="smsLength" class="nexus-text-primary">160</strong> characters remaining
                                </div>
                            </div>

                            <!-- Template Variables -->
                            <div class="nexus-mt-3">
                                <small class="nexus-text-muted nexus-mb-2 nexus-d-block">Quick Variables:</small>
                                <div class="nexus-d-flex nexus-flex-wrap nexus-gap-2">
                                    @foreach(sms_template_variables() as $key=>$t)
                                        <button type="button" 
                                                data-name="{{$key}}"
                                                class="nexus-btn nexus-btn-outline nexus-btn-sm sms_template_variable">
                                            {{ucfirst(str_replace('_',' ',$t))}}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Template Dropdown -->
                            <div id="showResponse" style="display: none; position: absolute; z-index: 1000; background: white; border: 1px solid var(--nexus-border-color); border-radius: var(--nexus-border-radius); box-shadow: var(--nexus-shadow-lg); max-height: 200px; overflow-y: auto; width: calc(100% - 2rem);">
                                @if($templates->isNotEmpty())
                                    @foreach($templates as $template)
                                        <div class="response_value" 
                                             data-title="{{isset($template->body)?$template->body:''}}"
                                             style="padding: 12px 16px; cursor: pointer; border-bottom: 1px solid var(--nexus-border-color);">
                                            <strong>{{$template->title}}</strong>
                                            <div style="font-size: 0.875rem; color: var(--nexus-text-muted); margin-top: 4px;">
                                                {{substr($template->body ?? '', 0, 100)}}{{strlen($template->body ?? '') > 100 ? '...' : ''}}
                                            </div>
                                        </div>
                                    @endforeach
                                @else
                                    <div class="response_value" style="padding: 12px 16px; text-align: center; color: var(--nexus-text-muted);">
                                        No templates available
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Campaign Statistics -->
                <div class="nexus-card nexus-mb-6">
                    <div class="nexus-card-body">
                        <h3 class="nexus-card-title nexus-mb-4">Campaign Summary</h3>
                        <div class="stats-grid">
                            <div class="stat-card">
                                <span class="stat-number" id="total-contacts-display">0</span>
                                <div class="stat-label">Total Contacts</div>
                            </div>
                            <div class="stat-card">
                                <span class="stat-number" id="total-messages-display">0</span>
                                <div class="stat-label">Total Messages</div>
                            </div>
                            <div class="stat-card">
                                <span class="stat-number" id="estimated-cost-display">$0.00</span>
                                <div class="stat-label">Estimated Cost</div>
                            </div>
                            <div class="stat-card">
                                <span class="stat-number" id="delivery-time-display">~0 min</span>
                                <div class="stat-label">Est. Delivery Time</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="nexus-d-flex nexus-gap-3 nexus-justify-end">
                    <button type="button" id="send_schedule" class="nexus-btn nexus-btn-secondary">
                        <i class="fas fa-clock"></i> Schedule Campaign
                    </button>
                    <button type="button" class="nexus-btn nexus-btn-primary submit_campaign_form">
                        <i class="fas fa-paper-plane"></i> Send Now
                    </button>
                </div>
            </div>

            <!-- Message Preview Sidebar -->
            <div class="nexus-grid-span-1">
                <div class="nexus-sticky-top">
                    <div class="nexus-card">
                        <div class="nexus-card-body">
                            <h3 class="nexus-card-title nexus-mb-4">Message Preview</h3>
                            <div class="message-preview">
                                <div class="phone-mockup">
                                    <div class="phone-screen">
                                        <div class="message-info">
                                            <span id="preview-from">+1234567890</span> • now
                                        </div>
                                        <div class="message-bubble" id="preview-message">
                                            Your message will appear here as you type...
                                        </div>
                                        <div id="preview-media" style="display: none;">
                                            <div style="background: rgba(255,255,255,0.2); border-radius: 12px; padding: 8px; margin-bottom: 8px;">
                                                <i class="fas fa-image"></i> Media attachment
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Hidden Fields -->
        <input type="hidden" name="check_schedule" value="">
        <input type="hidden" id="template_active_nav">
        <input type="hidden" id="totalmessage">
        <input type="hidden" id="amountCount" value="0">
    </form>
</div>

<!-- Schedule Modal -->
<div class="modal fade" id="scheduleModal" tabindex="-1" role="dialog" aria-labelledby="scheduleModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="scheduleModalTitle">Schedule Campaign</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="nexus-grid nexus-grid-cols-1 nexus-grid-md-cols-2 nexus-gap-4">
                    <div class="nexus-form-group">
                        <label for="start_date" class="nexus-form-label">Start Date</label>
                        <input name="start_date" 
                               id="start_date"
                               type='text' 
                               class="nexus-form-input datetimepicker"
                               value="{{old('start_date')??(isset($campaign)??$campaign->start_date)}}" />
                    </div>
                    <div class="nexus-form-group">
                        <label for="end_date" class="nexus-form-label">End Date</label>
                        <input name="end_date" 
                               id="end_date"
                               type='text' 
                               class="nexus-form-input datetimepicker"
                               value="{{old('end_date')??(isset($campaign)??$campaign->end_date)}}" />
                    </div>
                    <div class="nexus-form-group">
                        <label for="start_time" class="nexus-form-label">Start Time</label>
                        <input id="start_time" 
                               name="start_time" 
                               type='time' 
                               class="nexus-form-input"
                               value="{{old('start_time')??(isset($campaign)?$campaign->start_time:'')}}" />
                    </div>
                    <div class="nexus-form-group">
                        <label for="end_time" class="nexus-form-label">End Time</label>
                        <input id="end_time" 
                               name="end_time" 
                               type='time' 
                               max="23:59"
                               class="nexus-form-input"
                               value="{{old('end_time')??(isset($campaign)?$campaign->end_time:'')}}" />
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="nexus-btn nexus-btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="nexus-btn nexus-btn-primary submit_campaign_form">Schedule Campaign</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('extra-scripts')
<script src="{{asset('plugins/jquery-validation/jquery.validate.min.js')}}"></script>
<script src="{{asset('plugins/select2/js/select2.full.min.js')}}"></script>
<script src="{{asset('plugins/daterangepicker/moment.min.js')}}"></script>
<script src="{{asset('plugins/daterangepicker/daterangepicker.js')}}"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/PapaParse/5.3.0/papaparse.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.1/xlsx.full.min.js"></script>

<script>
"use strict";

let isLoading = false;
let currentMessageType = 'sms';

function normalizeUSPhoneNumber(phoneNumber) {
    if (!phoneNumber) return '';

    // Remove all non-digit characters
    const digitsOnly = phoneNumber.replace(/\D/g, '');

    // Handle different phone number formats
    if (digitsOnly.length === 10) {
        // 10 digits: assume US number, add country code
        return '1' + digitsOnly;
    } else if (digitsOnly.length === 11 && digitsOnly.startsWith('1')) {
        // 11 digits starting with 1: already has country code
        return digitsOnly;
    } else if (digitsOnly.length >= 10) {
        // More than 11 digits, take the last 10 and add country code
        return '1' + digitsOnly.slice(-10);
    }

    // If less than 10 digits, return as-is
    return digitsOnly;
}

function validateUSPhoneNumber(phoneNumber) {
    if (!phoneNumber) return false;

    // Remove all non-digit characters
    const digitsOnly = phoneNumber.replace(/\D/g, '');

    // Accept 10 or 11 digit numbers
    return digitsOnly.length === 10 || (digitsOnly.length === 11 && digitsOnly.startsWith('1'));
}

function normalizePhoneNumbersBeforeSubmit() {
    const pasteNumberField = $('#paste_number_field');
    if (pasteNumberField.length && pasteNumberField.val()) {
        const phoneNumbers = pasteNumberField.val().split('\n');
        const normalizedNumbers = phoneNumbers
            .map(number => number.trim())
            .filter(number => number.length > 0)
            .map(number => {
                const normalized = normalizeUSPhoneNumber(number);
                return normalized || number;
            })
            .filter((number, index, array) => array.indexOf(number) === index);
        
        pasteNumberField.val(normalizedNumbers.join('\n'));
    }
}

// Initialize page
$(document).ready(function() {
    initializeComponents();
    bindEventHandlers();
    updatePreview();
    updateStats();
});

function initializeComponents() {
    // Initialize Select2
    $('#campaignFromNumber, #campaignToNumber').select2({
        theme: 'default',
        width: '100%'
    });

    // Initialize date pickers
    $('.datetimepicker').daterangepicker({
        singleDatePicker: true,
        timePicker: false,
        minDate: new Date(),
        locale: {
            format: 'MM/DD/YYYY'
        }
    });

    // Initialize SMS counter
    $('#message').smsArea();

    // Initialize form validation
    $('#campaignForm').validate({
        rules: {
            title: { required: true },
            'from_number[]': { required: true },
            start_time: { required: true },
            end_time: { required: true }
        },
        errorElement: 'div',
        errorClass: 'nexus-form-error',
        errorPlacement: function(error, element) {
            element.closest('.nexus-form-group').append(error);
        }
    });
}

function bindEventHandlers() {
    // Message type toggle
    $('.message-type-btn').on('click', function(e) {
        e.preventDefault();
        $('.message-type-btn').removeClass('active');
        $(this).addClass('active');
        
        const type = $(this).data('type');
        currentMessageType = type;
        $('.from_selected_type').val(type);
        
        // Show/hide relevant sections
        $('#mms_section, #voice_section').hide();
        $('input[name="message_files[]"]').removeAttr('required');
        
        if (type === 'mms' || type === 'whatsapp') {
            $('#mms_section').show();
            $('input[name="message_files[]"]').attr('required', 'required');
        } else if (type === 'voicecall') {
            $('#voice_section').show();
        }
        
        updatePreview();
        loadSenderNumbers(type);
    });

    // Recipient type cards
    $('.recipient-card').on('click', function() {
        $('.recipient-card').removeClass('selected');
        $(this).addClass('selected');
        
        const type = $(this).data('type');
        $('input[name="recipient_type"][value="' + type + '"]').prop('checked', true);
        
        $('.recipient-section').hide();
        $('.recipient_' + type).show();
        
        updateStats();
    });

    // Message input handlers
    $('#message').on('input keyup change', function() {
        updatePreview();
        updateStats();
        $('#showResponse').hide();
    });

    $('#message').on('click', function() {
        $('#showResponse').show();
    });

    // Template selection
    $(document).on('click', '.response_value', function() {
        const value = $(this).attr('data-title');
        $('#message').val(value).trigger('input');
        $('#showResponse').hide();
    });

    // Template variables
    $('.sms_template_variable').on('click', function() {
        const textToInsert = $(this).attr('data-name');
        insertAtCursor(document.getElementById('message'), textToInsert);
        $('#message').trigger('input');
    });

    // Contact number input handler
    $('#paste_number_field').on('input keyup', debounce(function() {
        processContactNumbers();
    }, 300));

    // Group selection handler
    $('#campaignToNumber').on('change', function() {
        updateStats();
    });

    // File upload handlers
    $('#message_files').on('change', function() {
        handleFilePreview(this.files);
        updatePreview();
    });

    // File drop area
    $('#file-drop-area').on('dragover', function(e) {
        e.preventDefault();
        $(this).addClass('dragover');
    }).on('dragleave', function(e) {
        e.preventDefault();
        $(this).removeClass('dragover');
    }).on('drop', function(e) {
        e.preventDefault();
        $(this).removeClass('dragover');
        const files = e.originalEvent.dataTransfer.files;
        $('#file-input')[0].files = files;
        $('#file-input').trigger('change');
    });

    // Schedule button
    $('#send_schedule').on('click', function() {
        normalizePhoneNumbersBeforeSubmit();
        $('#scheduleModal').modal('show');
        $('input[name=check_schedule]').val('yes');
    });

    // Submit button
    $('.submit_campaign_form').on('click', function() {
        $('#scheduleModal').modal('hide');
        normalizePhoneNumbersBeforeSubmit();
        $('#campaignForm').submit();
    });

    // Sender type change
    $('.senderType').on('change', function() {
        const type = $(this).val();
        const messageType = $('.from_selected_type').val();
        loadSenderNumbers(messageType, type);
    });

    // Hide dropdown when clicking outside
    $(document).mouseup(function(e) {
        const container = $('#showResponse');
        if (!container.is(e.target) && container.has(e.target).length === 0) {
            container.hide();
        }
    });

    // File operations
    $('#checkDuplicate').on('click', checkDuplicates);
    $('#downloadDuplicates').on('click', downloadDuplicates);
    $('.download_btn').on('click', downloadInvalidNumbers);
}

function loadSenderNumbers(messageType, senderType = null) {
    const type = senderType || $('.senderType').val();
    
    $.ajax({
        type: 'GET',
        url: '{{route('customer.get.capabilities.numbers')}}',
        data: { type: messageType },
        success: function(res) {
            if (res.status === 'success') {
                let contacts = '';
                let groups = '';
                
                $.each(res.numbers, function(index, value) {
                    contacts += `<option value='${JSON.stringify(value)}'>${value.number}</option>`;
                });
                
                $.each(res.groups, function(index, value) {
                    groups += `<option value='${JSON.stringify(value)}'>${value.value}</option>`;
                });

                const fromLabel = type === 'number' ? 'From Numbers' : 'From SenderID';
                const groupLabel = type === 'number' ? 'From Groups' : 'SenderID Groups';
                
                $('#campaignFromNumber').html(`
                    <optgroup label="${fromLabel}">${contacts}</optgroup>
                    <optgroup label="${groupLabel}">${groups}</optgroup>
                `);
            }
        }
    });
}

function processContactNumbers() {
    const numbers = $('#paste_number_field').val();
    const lines = numbers.split('\n').filter(line => line.trim());
    
    let validCount = 0;
    let invalidCount = 0;
    let duplicates = [];
    let seen = {};
    
    lines.forEach(line => {
        const number = line.trim();
        if (number) {
            if (seen[number]) {
                duplicates.push(number);
            } else {
                seen[number] = true;
                if (validateUSPhoneNumber(number)) {
                    validCount++;
                } else {
                    invalidCount++;
                }
            }
        }
    });
    
    $('.paste_contact_count').text(validCount);
    $('.show_duplicate_numbers').text(duplicates.length + invalidCount);
    
    updateStats();
}

function updatePreview() {
    const message = $('#message').val() || 'Your message will appear here as you type...';
    const fromNumbers = $('#campaignFromNumber').val();
    const previewFrom = fromNumbers && fromNumbers.length > 0 ? 
        JSON.parse(fromNumbers[0]).number : '+1234567890';
    
    $('#preview-message').html(message.replace(/\n/g, '<br>'));
    $('#preview-from').text(previewFrom);
    
    // Show/hide media indicator
    const hasMedia = currentMessageType === 'mms' && $('#message_files')[0].files.length > 0;
    $('#preview-media').toggle(hasMedia);
}

function updateStats() {
    const recipientType = $('input[name="recipient_type"]:checked').val();
    let contactCount = 0;
    let messageCount = parseInt($('#smsCount').text()) || 1;
    
    if (recipientType === 'paste_number') {
        contactCount = parseInt($('.paste_contact_count').text()) || 0;
        $('#amountCount_p').text(contactCount * messageCount);
    } else if (recipientType === 'group') {
        const selectedGroups = $('#campaignToNumber').select2('data');
        contactCount = selectedGroups.reduce((sum, group) => {
            const count = $(group.element).data('count') || 0;
            return sum + count;
        }, 0);
        $('#contectCount').text(contactCount);
        $('#amountCount_g').text(contactCount * messageCount);
    }
    
    const totalMessages = contactCount * messageCount;
    const estimatedCost = totalMessages * (currentMessageType === 'mms' ? 0.029 : 0.01);
    const deliveryTime = Math.ceil(totalMessages / 100); // Rough estimate: 100 messages per minute
    
    $('#total-contacts-display').text(contactCount.toLocaleString());
    $('#total-messages-display').text(totalMessages.toLocaleString());
    $('#estimated-cost-display').text('$' + estimatedCost.toFixed(2));
    $('#delivery-time-display').text('~' + deliveryTime + ' min');
    $('#amountCount').val(totalMessages);
}

function handleFilePreview(files) {
    const container = $('#file-preview-container');
    container.empty();
    
    Array.from(files).forEach((file, index) => {
        const preview = $(`
            <div class="file-preview-item" data-index="${index}">
                <button type="button" class="file-remove-btn" onclick="removeFile(${index})">&times;</button>
                <div class="file-preview-name">${file.name}</div>
            </div>
        `);
        
        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.prepend(`<img src="${e.target.result}" class="file-preview-image" alt="${file.name}">`);
            };
            reader.readAsDataURL(file);
        } else {
            preview.prepend(`<div class="file-preview-image" style="display: flex; align-items: center; justify-content: center; background: var(--nexus-background-secondary);"><i class="fas fa-file" style="font-size: 2rem; color: var(--nexus-text-muted);"></i></div>`);
        }
        
        container.append(preview);
    });
}

function removeFile(index) {
    // Note: This is a simplified version. In a real implementation,
    // you'd need to manage the file list more carefully
    $(`.file-preview-item[data-index="${index}"]`).remove();
    updatePreview();
}

function insertAtCursor(textArea, text) {
    const start = textArea.selectionStart;
    const end = textArea.selectionEnd;
    const value = textArea.value;
    
    textArea.value = value.substring(0, start) + text + value.substring(end);
    textArea.selectionStart = textArea.selectionEnd = start + text.length;
    textArea.focus();
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function checkDuplicates() {
    const file = $('[name="import_xls"]')[0].files[0];
    if (!file) return;
    
    const fd = new FormData();
    fd.append('import_xls', file);
    fd.append('_token', '{{csrf_token()}}');
    
    $('#check_loader').show();
    
    $.ajax({
        url: '{{route('customer.campaign.check.duplicate_numbers')}}',
        type: 'POST',
        processData: false,
        contentType: false,
        data: fd,
        success: function(data) {
            $('#check_loader').hide();
            if (data.count && data.file) {
                $('#downloadDuplicates').attr('data-id', data.file).show();
                $('#duplicate_count').text(data.count);
            }
        },
        error: function() {
            $('#check_loader').hide();
        }
    });
}

function downloadDuplicates() {
    const dataId = $(this).attr('data-id');
    window.open('{{route('customer.campaign.check.duplicate_numbers')}}?id=' + dataId, '_blank');
}

function downloadInvalidNumbers() {
    const textareaContent = $('#paste_number_field').val();
    const numbersArray = textareaContent.split('\n').map(number => number.trim());
    
    const duplicates = findDuplicates(numbersArray);
    const invalidNumbers = findInvalidNumbers(numbersArray);
    const combinedData = duplicates.concat(invalidNumbers);
    
    if (combinedData.length === 0) return;
    
    const sheet = XLSX.utils.json_to_sheet(combinedData.map(item => ({'Numbers': item})));
    const workbook = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(workbook, sheet, 'Issues');
    
    XLSX.writeFile(workbook, 'invalid_and_duplicate_numbers.xlsx');
}

function findDuplicates(array) {
    const sortedArray = array.slice().sort();
    const duplicates = [];
    for (let i = 0; i < sortedArray.length - 1; i++) {
        if (sortedArray[i + 1] === sortedArray[i] && sortedArray[i]) {
            duplicates.push(sortedArray[i]);
        }
    }
    return duplicates;
}

function findInvalidNumbers(array) {
    return array.filter(value => value && !validateUSPhoneNumber(value));
}

// SMS Area Plugin (simplified version)
(function($){
    $.fn.smsArea = function(options){
        const maxCh = 1000;
        const arrAscii = [];
        const arrUnicode = [];
        
        for(let i = 1; i < maxCh; i++){
            arrAscii.push(i * 160);
            arrUnicode.push(i * 70);
        }

        const s = $.extend({
            cut: true,
            maxSmsNum: 1000,
            interval: 100,
            counters: {
                message: $('#smsCount'),
                character: $('#smsLength')
            },
            lengths: {
                ascii: arrAscii,
                unicode: arrUnicode
            }
        }, options);

        return this.on('input keyup', function(){
            clearTimeout(this.timeout);
            this.timeout = setTimeout(() => {
                const text = $(this).val();
                let smsLength = 0;
                let smsCount = 1;
                let charsLeft = 0;
                let isUnicode = false;

                for(let charPos = 0; charPos < text.length; charPos++){
                    switch(text[charPos]){
                        case "\n":
                        case "[": case "]": case "\\": case "^":
                        case "{": case "}": case "|": case "€":
                            smsLength += 2;
                            break;
                        default:
                            smsLength += 1;
                    }
                    
                    if(text.charCodeAt(charPos) > 127 && text[charPos] != "€")
                        isUnicode = true;
                }

                const smsType = isUnicode ? s.lengths.unicode : s.lengths.ascii;
                
                for(let sCount = 0; sCount < s.maxSmsNum; sCount++){
                    if(smsLength <= smsType[sCount]){
                        smsCount = sCount + 1;
                        charsLeft = smsType[sCount] - smsLength;
                        break;
                    }
                }

                s.counters.message.text(smsCount);
                s.counters.character.text(charsLeft);
                
                updateStats();
            }, s.interval);
        }).trigger('input');
    };
}(jQuery));
</script>
@endsection