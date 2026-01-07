
<div class="campaign_section" id="bulk_send_section">
    <div class="card">
        <div class="card-body">
            <div class="form-group mt-3">
                <label for="">{{trans('customer.campaign_title')}}</label>
                <input type="text" class="form-control" value="{{old('title')??(isset($campaign)?$campaign->title:'')}}" required placeholder="Enter Campaign Title" name="title">
            </div>

            <div class="form-group pb-3">
                <label class="mb-3 w-100" for="">{{trans('customer.select_sending_type')}}</label>
                <button type="button" class="btn btn-default from_type_btn active" data-type="sms">{{trans('customer.sms')}}</button>
                <button type="button" class="btn btn-default from_type_btn" data-type="mms">{{trans('customer.mms')}}</button>
                <button type="button" class="btn btn-default from_type_btn" data-type="whatsapp">{{trans('customer.whatsapp_sms')}}</button>
                <button type="button" class="btn btn-default from_type_btn" data-type="voicecall">{{trans('customer.voice_sms')}}</button>
            </div>
            <input type="hidden" class="from_selected_type" name="from_selected_type" value="sms">

            <!--SMS !-->
            <div class="form-group from-section" id="sms_section">
                <div class="form-group" id="sender_type">
                    <label for="">{{trans('customer.select_sender_type')}}</label>
                    <select name="type" class="form-control senderType">
                        <option  value="number">{{trans('customer.number')}}</option>
                        <option  value="sender_id">{{trans('admin.sender_id')}}</option>
                    </select>
                </div>

                <div class="form-group d-none">
                    <label for="">{{trans('customer.add_user_to_campaign')}}</label>
                    <select name="staff_ids[]" multiple="multiple" class="form-control staffs" >
                        @foreach($staffs as $staff)
                            <option value="{{$staff->id}}">{{$staff->email}}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group from-number-section pb-3" id="phone_number_section">
                    <label for="">Select Senders</label>
                    <select name="from_number[]" id="campaignFromNumber" class="select2 compose-select"
                            multiple="multiple"
                            data-placeholder="{{trans('customer.select_senders')}}:">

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

            <div class="form-group send-using-raw-number">
                <label class="d-block" for="">{{trans('customer.send_using')}}
                    <span> <input type="radio" class="recipient_type ml-3" checked id="paste_t" name="recipient_type" value="paste_number"></span>
                    <span class=""> <label for="paste_t">{{trans('customer.type_number')}}</label></span>
                    <span><input type="radio" class="recipient_type ml-4"  id="group_t" name="recipient_type" value="group"></span>
                    <span> <label for="group_t">{{trans('customer.group')}}</label></span>
                    <span><input type="radio" class="recipient_type ml-4"  id="import_xls" name="recipient_type" value="import_xls"></span>
                    <span> <label for="import_xls">{{trans('customer.import_contacts')}}</label></span>
                </label>
            </div>

            <div class="form-group to-number-section recipient-section recipient_group" style="display: none" id="number_section">
                {{-- <label for="">Select By Group</label> --}}
                <select name="groups[]" id="campaignToNumber" class="select2" data-value="" multiple="multiple"
                        data-placeholder="{{trans('customer.select_a_group')}}:">
                    @isset($groups)
                        @foreach($groups as $group)
                            <option data-count="{{$group->contacts_count}}"
                                    value="{{$group->id}}">{{$group->name."(".$group->contacts_count.")"}}</option>
                        @endforeach
                    @endisset
                </select>
                <div class="text-right">
                    Time zone (<b class="sms-text">{{config('app.timezone')}}</b>) Total Contacts (<b class="sms-text" id="contectCount">0</b>) || Total Message (<b class="sms-text" id="amountCount_g">0</b>)
                </div>
            </div>

            <div class="form-group to-number-section recipient-section recipient_import_xls" style="display: none" id="import_section">
                <div class="row">
                    <div class="col">
                        <input type="file" name="import_xls" class="form-control p-2">
                    </div>
                    <div class="col">
                        <button id="checkDuplicate" type="button" class="btn btn-sm btn-info">Check Duplicate <img id="check_loader" src="{{ asset('images/loading-buffering.gif') }}" alt="" width="20px" class="ml-2 d-none"></button>
                    </div>
                </div>
                <div class="row">
                    <div class="col">
                        <button id="downloadDuplicates" type="button" class="btn btn-primary btn-sm float-left mt-1">Duplicates & Invalid (<span id="duplicate_count"></span>)</button>
                    </div>
                </div>

                <!-- Opt Out Exclusion Option -->
                <div class="row mt-2">
                    <div class="col">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="excludeOptOut" name="exclude_opt_out" value="1" checked>
                            <label class="form-check-label" for="excludeOptOut">
                                <i class="fas fa-shield-alt text-success mr-1"></i>
                                <strong>Exclude Opt-Out contacts</strong>
                                <small class="text-muted d-block">Automatically exclude contacts who have opted out (replied "STOP")</small>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Imported Numbers Display - Hidden trigger for modal -->
                <div id="importedNumbersDisplay" class="mt-3" style="display: none;">
                    <!-- This will trigger the modal instead of showing inline alert -->
                </div>

                <div class="float-right">
                    <a target="_blank" href="{{route('customer.download.sample',['type'=>'group'])}}" class="text-muted">
                        @lang('customer.download_sample')
                    </a>
                </div>
            </div>

            <div class="form-group to-number-section recipient-section recipient_paste_number"  id="paste_number_section">
                <textarea name="paste_numbers" cols="6" rows="6" class="form-control" id="paste_number_field" placeholder="Enter Recipient Numbers....(Number Should Be Separate By New Line)"></textarea>
                <div class="text-right">
                    <button type="button" class="btn btn-primary btn-sm float-left download_btn mt-1">Duplicates & Invalid (<span class="show_duplicate_numbers"></span>)</button>
                    Time zone (<b class="sms-text">{{config('app.timezone')}}</b>) Total Contacts (<b class="sms-text paste_contact_count">0</b>) || Total Message (<b class="sms-text" id="amountCount_p">0</b>)
                </div>
            </div>

            <div class="form-group d-none" id="mms_section">
                <label for="mms_files">{{trans('customer.choose_file')}}:</label>
                <div class="input-group">
                    <div class="custom-file">
                        <input type="file" accept="application/pdf, image/*,video/*" id="mms_files" class="custom-file-input form-control" name="message_files[]" multiple required>
                        <label class="custom-file-label" for="mms_files">{{trans('customer.choose_file')}}</label>
                    </div>
                </div>
                <small class="form-text text-muted">{{trans('customer.supported_formats')}}: Images (JPG, PNG, GIF), Videos (MP4, MOV), PDFs</small>
                <ul class="img-jpg mt-2" id="campaign-img-jpg"></ul>
            </div>

            <div class="row d-none" id="voice_section">
                <div class="col-md-6">
                    <label for="">{{trans('Select Language')}}</label>
                    <select name="language" class="form-control select2-single" >
                        @foreach(voice_sms_lang() as $lang)
                            <option value="{{$lang}}">{{strtoupper($lang)}}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="">{{trans('customer.select_gender')}}</label>
                    <select name="voice_type" class="form-control">
                        <option value="men">{{trans('customer.men')}}</option>
                        <option value="women">{{trans('customer.women')}}</option>
                    </select>
                </div>

            </div>
            <div class="form-group">
                <div id="showResponse" class="d-none">
                    @if($templates->isNotEmpty())
                        @foreach($templates as $template)
                            <h6 data-title="{{isset($template->body)?$template->body:''}}"
                                class="response_value">{{$template->title}}</h6>
                        @endforeach
                    @else
                        <h6 class="response_value" id="response_value_disabled">No Data Available</h6>
                    @endif
                </div>
            </div>
            <div class="form-group">
                <label for="">{{trans('customer.message_body')}}</label>
                <textarea name="template_body" class="type_message form-control" autocomplete="off" type="text" placeholder="Type your message here..." cols="2" rows="8" id="message" style="min-height: 200px; resize: vertical;"></textarea>
                <div class="text-right sms-counter-section">
                    <b id="smsCount" class="text-primary"></b> SMS (<b id="smsLength" class="text-primary"></b>) Characters left
                </div>
                <div>
                    @foreach(sms_template_variables() as $key=>$t)
                        <button type="button" data-name="{{$key}}"
                                class="btn btn-sm btn-primary sms_template_variable mt-2">
                            {{ucfirst(str_replace('_',' ',$t))}}
                        </button>
                    @endforeach
                </div>
            </div>


            <input class="switch-input" name="check_schedule" type="hidden" id="switch-input">


            <div class="row mt-3 d-none">
                <div class="col-sm-8">
                    <div class="form-group">
                        <label for="">{{trans('customer.phone_numbers')}}</label>
                        <textarea readonly="readonly" name="to_number" id="phone_numbers" cols="4" rows="12" class="form-control">{{old('to_number')?old('to_number'):''}}</textarea>

                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="form-group">
                        <label for="">{{trans('customer.groups')}}</label>
                        <div>
                            @foreach($groups as $group)
                                <button type="button" data-id="{{$group->id}}"
                                        class="btn btn-primary group btn-sm mt-2">{{$group->name."(".$group->contacts_count.")"}}</button>
                            @endforeach
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<input type="hidden" id="template_active_nav">
<input type="hidden" id="totalmessage">

<!-- Modal -->
<div class="modal fade" id="scheduleModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLongTitle">{{trans('customer.schedule_date_time')}}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="form-group col-sm-6 col-6">
                        <label for="">{{trans('customer.Start_Date')}}</label>
                        <input name="start_date" value="{{old('start_date')??(isset($campaign)??$campaign->start_date)}}" type='text' class="form-control datetimepicker date_range"/>
                    </div>
                    <div class="form-group col-sm-6 col-6">
                        <label for="">{{trans('customer.End_Date')}}</label>
                        <input name="end_date" value="{{old('end_date')??(isset($campaign)??$campaign->end_date)}}" type='text' class="form-control datetimepicker date_range"/>
                    </div>

                    <div class="form-group col-sm-6 col-6 mt-2">
                        <label for="start_time">{{trans('customer.Start_Time')}}</label>
                        <input id="start_time" name="start_time" value="{{old('start_time')??(isset($campaign)?$campaign->start_time:'')}}" type='time' class="form-control "/>
                    </div>
                    <div class="form-group col-sm-6 col-6 mt-2">
                        <label for="end_time">{{trans('customer.End_Time')}}</label>
                        <input id="end_time" max="23:59" name="end_time" value="{{old('end_time')??(isset($campaign)?$campaign->end_time:'')}}" type='time' class="form-control"/>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{trans('admin.close')}}</button>
                <button type="button"  class="btn btn-primary submit_campaign_form">{{trans('customer.confirm')}}</button>
            </div>
        </div>
    </div>
</div>

<!-- Import Success Modal -->
<div class="modal fade" id="importSuccessModal" tabindex="-1" role="dialog" aria-labelledby="importSuccessModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="importSuccessModalLabel">
                    <i class="fas fa-check-circle mr-2"></i>Import Successful
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-4">
                    <div class="alert alert-success border-0 shadow-sm">
                        <h4 class="mb-1"><i class="fas fa-users text-success mr-2"></i>Successfully Imported</h4>
                        <h2 class="text-success font-weight-bold mb-0"><span id="modalValidCount">0</span> Numbers</h2>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-12 text-center">
                        <button id="modalUseNumbers" type="button" class="btn btn-lg btn-primary px-5 mr-3">
                            <i class="fas fa-arrow-down mr-2"></i>Use These Numbers
                        </button>
                        <button type="button" class="btn btn-lg btn-outline-secondary px-4" data-dismiss="modal">
                            <i class="fas fa-times mr-2"></i>Cancel
                        </button>
                    </div>
                    <div class="col-12 mt-2">
                        <small class="text-muted d-block text-center">
                            <i class="fas fa-info-circle mr-1"></i>
                            Numbers will be copied to the "Type Numbers" field for your campaign
                        </small>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="fas fa-list mr-2"></i>Import Summary</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <small class="text-muted font-weight-bold">IMPORT STATISTICS</small>
                            <p class="mb-1" id="modalImportSummary">Loading summary...</p>
                        </div>
                        
                        <div class="accordion" id="numbersAccordion">
                            <div class="card border-0">
                                <div class="card-header bg-light border-0 p-2" id="numbersHeading">
                                    <button class="btn btn-link btn-sm p-0 text-left collapsed" type="button" 
                                            data-toggle="collapse" data-target="#numbersCollapse" 
                                            aria-expanded="false" aria-controls="numbersCollapse">
                                        <i class="fas fa-chevron-right mr-2"></i>
                                        <small class="font-weight-bold text-muted">VIEW IMPORTED NUMBERS (FIRST 10)</small>
                                    </button>
                                </div>
                                <div id="numbersCollapse" class="collapse" aria-labelledby="numbersHeading" 
                                     data-parent="#numbersAccordion">
                                    <div class="card-body p-2">
                                        <div id="modalImportedNumbersList" 
                                             style="max-height: 250px; overflow-y: auto; font-size: 0.9em;">
                                            <!-- Numbers will be displayed here -->
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <div class="w-100 text-center">
                    <small class="text-muted">
                        <i class="fas fa-clock mr-1"></i>You can always import more contacts later
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>



