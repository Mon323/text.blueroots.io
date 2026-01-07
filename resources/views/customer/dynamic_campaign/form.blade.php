
<div class="campaign_section" id="bulk_send_section">
    <input type="hidden" name="dynamic_campaign" value="yes">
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
                        <option  value="sender_id">{{trans('customer.sender_id')}}</option>
                    </select>
                </div>

                <div class="form-group from-number-section pb-3" id="phone_number_section">
                    <label for="">{{trans('customer.select_sender')}}</label>
                    <select name="from_number[]" id="campaignFromNumber" class="select2 compose-select"
                            multiple="multiple"
                            data-placeholder="{{trans('Select Senders')}}:">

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


            <div class="form-group">
                <div class="float-right">
                    <a target="_blank" href="{{route('customer.dynamic-template.index')}}" class="text-muted">
                        @lang('customer.download_sample')
                    </a>
                </div>
                <label for="">{{trans('customer.Import_Dynamic_Template')}}</label>
                <input type="file" name="import_file" class="form-control p-1" id="import-file">
            </div>


            <div class="form-group to-number-section pb-3" id="number_section">
                <label for="">Select To <span class="dynamic-c-select-to">({{trans('customer.choose_contact_number_column')}})</span></label>
                <select name="to_number_key" id="campaignToNumber" class="select2-single compose-select" data-value=""
                        data-placeholder="{{trans('customer.select_to_field')}}:">

                </select>
                <small class="float-right">{{trans('customer.to_number_format')}}: +1-5850000000</small>
                <div class="text-right d-none">
                    Time zone (<b class="sms-text">{{config('app.timezone')}}</b>) Total Contacts (<b class="sms-text" id="contectCount">0</b>) || Total Message ({{isset(json_decode(get_settings('local_setting'))->currency_symbol)?json_decode(get_settings('local_setting'))->currency_symbol:''}}<b class="sms-text" id="amountCount">0</b>)
                </div>
            </div>

            <div class="form-group d-none" id="mms_section">
                <label for="">{{trans('customer.Select_MMS_File')}}</label>
                <input type="file" class="form-control p-1" multiple name="message_files[]">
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
                    <label for="">{{trans('customer.Select_Gender')}}</label>
                    <select name="voice_type" class="form-control">
                        <option value="men">{{trans('admin.men')}}</option>
                        <option value="women">{{trans('customer.women')}}</option>
                    </select>
                </div>

            </div>

            <div class="form-group">
                <label for="">{{trans('customer.Message_Body')}}</label>
                <textarea name="template_body" class="type_message form-control" autocomplete="off" type="text" placeholder="Type your message here..." cols="2" rows="2" id="message"></textarea>
                <div class="text-right">
                    <b id="smsCount" class="text-primary"></b> SMS (<b id="smsLength" class="text-primary"></b>) Characters left
                </div>
                <div id="dynamic_veriable">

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
                        <label for="">Groups</label>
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


<div class="modal fade" id="scheduleModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLongTitle">{{trans('customer.Schedule_Date_Time')}}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="form-group col-sm-6 col-6">
                        <label for="">{{trans('customer.start_date')}}</label>
                        <input name="start_date" value="{{old('start_date')??(isset($campaign)??$campaign->start_date)}}" type='text' class="form-control datetimepicker date_range"/>
                    </div>
                    <div class="form-group col-sm-6 col-6">
                        <label for="">{{trans('customer.end_date')}}</label>
                        <input name="end_date" value="{{old('end_date')??(isset($campaign)??$campaign->end_date)}}" type='text' class="form-control datetimepicker date_range"/>
                    </div>

                    <div class="form-group col-sm-6 col-6 mt-2">
                        <label for="start_time">{{trans('customer.start_time')}}</label>
                        <input id="start_time" name="start_time" value="{{old('start_time')??(isset($campaign)?$campaign->start_time:'')}}" type='time' class="form-control "/>
                    </div>
                    <div class="form-group col-sm-6 col-6 mt-2">
                        <label for="end_time">{{trans('customer.end_time')}}</label>
                        <input id="end_time" max="23:59" name="end_time" value="{{old('end_time')??(isset($campaign)?$campaign->end_time:'')}}" type='time' class="form-control"/>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{trans('customer.close')}}</button>
                <button type="button"  class="btn btn-primary submit_campaign_form">{{trans('customer.confirm')}}</button>
            </div>
        </div>
    </div>
</div>



