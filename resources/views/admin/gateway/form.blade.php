<div class="row">
    <div class="col-md-12">
        <div class="row">
            <div class="col-md-6">

            </div>
            <div class="col-md-6">

            </div>
        </div>

        <div class="row">
            <div class="col-md-3">
                <div class="form-group">
                    <h5>  {{trans('customer.gateway_setting')}}</h5>
                </div>
            </div>
            @if(isset($gateway) && $gateway->inputs)
                <div class="col-md-3">
                    <div class="text-right pr-1">
                        <span class="change-mode" data-toggle="tooltip" title="Switch the view"><i
                                class="fa fa-sync"></i></span>
                    </div>
                </div>
            @endif
        </div>

        <div class="row">

            <div class="col-md-6 border-right-d">
                <div class="row">
                    <div class="col-md-12">
                        <div class="row">
                            <div class="form-group col-md-6">
                                <label for="">{{trans('customer.name')}}</label>
                                <input autocomplete="off" {{isset($gateway) && $gateway->name=='Smpp'?'disabled':''}} type="text" id="gatewayName" class="form-control"
                                       value="{{isset($gateway)?$gateway->name:(old('name')?old('name'):'')}}"
                                       name="name" placeholder="{{trans('Please Select or Enter Name')}}">
                            </div>
                            <div class="form-group col-md-3">
                                <label for="">{{trans('customer.url_type')}}</label>
                                <select name="url_type" class="form-control">
                                    <option
                                        {{isset($method) && $method=='get'?'selected':(old('url_type') && old('url_type')=='get'?'selected':'')}} value="get">{{trans('customer.get')}}</option>
                                    <option
                                        {{isset($method) && $method=='post'?'selected':(old('url_type') && old('url_type')=='post'?'selected':'')}} value="post">{{trans('customer.post')}}</option>
                                </select>
                            </div>
                            <div class="form-group col-md-3">
                                <label class="d-block" for="">{{trans('customer.status')}}
                                </label>
                                <select name="status" class="form-control" id="">
                                    <option
                                        {{isset($gateway) && $gateway->status=='active'?'selected':(old('status') && old('status'=='active'?'selected':''))}} value="active">{{trans('customer.active')}}</option>
                                    <option
                                        {{isset($gateway) && $gateway->status=='inactive'?'selected':(old('status') && old('status'=='inactive'?'selected':''))}} value="inactive">{{trans('customer.inactive')}}</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div id="gateway-custom-section"
                             style="display: @if(isset($gateway) && $gateway->updated_from_gateway_prefill=='true') none @else block @endif">
                            <div class="row">
                                <div class="form-group col-md-4 col-5">
                                    <label>{{trans('customer.weblink')}}</label>
                                    <input type="text" class="form-control" value="weblink" disabled name="weblink"
                                           placeholder="{{trans('Enter Weblink')}}">
                                </div>
                                <div class="form-group col-md-8 col-7 pt-2">
                                    <input type="text" class="form-control mt-4"
                                           value="{{isset($url)?$url:(old('weblink_value')?old('weblink_value'):'')}}"
                                           name="weblink_value"
                                           id="weblink"
                                           placeholder="{{trans('Enter Weblink Value')}}">
                                </div>
                            </div>

                            <div class="row">
                                <div class="form-group col-md-6 col-6">
                                    <label for="">{{trans('customer.to_mobile_key')}}</label>
                                    <input
                                        value="{{isset($gateway)?$gateway->to_mobile_key:(old('to_mobile_key')?old('to_mobile_key'):'')}}"
                                        type="text" class="form-control" name="to_mobile_key"
                                        id="to_mobile_key"
                                        placeholder="{{trans('customer.enter_to_mobile_key')}}">
                                </div>
                                <div class="form-group col-md-6 col-6">
                                    <label for="">{{trans('customer.from_mobile_key')}}</label>
                                    <input type="text"
                                           value="{{isset($gateway)?$gateway->from_mobile_key:(old('from_mobile_key')?old('from_mobile_key'):'')}}"
                                           class="form-control" name="from_mobile_key" id="from_mobile_key"
                                           placeholder="{{trans('customer.enter_from_key')}}">
                                </div>
                                <div class="form-group col-md-6 col-6">
                                    <label for="">{{trans('customer.message_key')}}</label>
                                    <input type="text"
                                           value="{{isset($gateway)?$gateway->message_key:(old('message_key')?old('message_key'):'')}}"
                                           class="form-control" name="message_key" id="message_key"
                                           placeholder="{{trans('customer.enter_message_key')}}">
                                </div>
                                <div class="form-group col-md-6 col-6">
                                    <label for="">{{trans('customer.mms_mobile_key')}}</label>
                                    <input type="text"
                                           value="{{isset($gateway)?$gateway->mms_mobile_key:(old('mms_mobile_key')?old('mms_mobile_key'):'')}}"
                                           class="form-control" name="mms_mobile_key" id="mms_mobile_key"
                                           placeholder="{{trans('customer.enter_mms_mobile_key')}}">
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-md-6 col-6">
                                    <label for="">{{trans('customer.voice_sms_lang_key')}}</label>
                                    <input type="text"
                                           value="{{isset($gateway)?$gateway->voice_sms_lang_key:(old('voice_sms_lang_key')?old('voice_sms_lang_key'):'')}}"
                                           class="form-control" name="voice_sms_lang_key" id="voice_sms_lang_key"
                                           placeholder="{{trans('customer.enter_voice_sms_lang_key')}}">
                                </div>
                                <div class="form-group col-md-6 col-6">
                                    <label for="">{{trans('customer.voice_sms_voice_key')}}</label>
                                    <input type="text"
                                           value="{{isset($gateway)?$gateway->voice_sms_voice_key:(old('voice_sms_voice_key')?old('voice_sms_voice_key'):'')}}"
                                           class="form-control" name="voice_sms_voice_key" id="voice_sms_voice_key"
                                           placeholder="{{trans('customer.enter_voice_sms_voice_key')}}">
                                </div>
                            </div>

                            <div class="container">
                                <hr>
                                <div class="row">
                                    <div class="col-md-12">
                                        <span><b>{{trans('admin.add_field')}}</b></span>
                                        <button type="button" class="btn btn-sm btn-primary float-right addMore"><i
                                                class="fa fa-plus"></i></button>
                                    </div>
                                </div>
                                @if(isset($others))
                                    @php $counter=9999; @endphp
                                    @foreach($others as $key=>$ot)
                                        @php $counter++ @endphp
                                        <div class="row" id="addedSection_{{$counter}}">
                                            <div class="form-group col-4 col-md-4 pt-2">
                                                <input type="text" class="form-control" value="{{isset($key)?$key:''}}"
                                                       placeholder="{{trans('customer.enter_key')}}"
                                                       name="key[]">
                                            </div>
                                            <div class="form-group col-6 col-md-7 pt-2">
                                                <input type="text" class="form-control" value="{{isset($ot)?$ot:''}}"
                                                       placeholder="{{trans('customer.enter_key_value')}}"
                                                       name="value[]">
                                            </div>
                                            <div class="col-md-1 col-2 pt-2">
                                                <button type="button" class="btn btn-sm btn-danger deleteRow"
                                                        data-id="{{$counter}}"><i
                                                        class="fa fa-minus "></i></button>
                                            </div>
                                        </div>
                                    @endforeach
                                @endif
                            </div>

                            <div class="container" id="addMoreSection">

                            </div>

                            <div class="container">
                                <hr>
                                <div class="row">
                                    <div class="col-md-12">
                                        <h6><b>{{trans('customer.add_headers')}}</b>
                                            <button type="button"
                                                    class="btn btn-sm btn-primary float-right addMoreHeaders">
                                                <i
                                                    class="fa fa-plus"></i></button>
                                        </h6>
                                    </div>
                                </div>
                                @if(isset($headers))
                                    @php $hCounter=888; @endphp
                                    <div class="row">
                                        @foreach($headers as $key=>$header)
                                            @php $hCounter++ @endphp
                                            <div class="form-group col-4 col-md-4 pt-2 header_sec_{{$hCounter}}">
                                                <input type="text" value="{{isset($key)?$key:''}}" class="form-control"
                                                       placeholder="{{trans('customer.enter_key')}}"
                                                       name="header_key[]">
                                            </div>
                                            <div class="form-group col-6 col-md-7 pt-2 header_sec_{{$hCounter}}">
                                                <input type="text" class="form-control"
                                                       value="{{isset($header)?$header:''}}"
                                                       placeholder="{{trans('customer.enter_key)value')}}"
                                                       name="header_value[]">
                                            </div>
                                            <div class="col-md-1 col-2 pt-2 header_sec_{{$hCounter}}">
                                                <button type="button" class="btn btn-sm btn-danger deleteHeaderRow"
                                                        data-id="{{$hCounter}}"><i
                                                        class="fa fa-minus "></i></button>
                                            </div>
                                        @endforeach

                                    </div>
                                @endif
                                <div class="row" id="addHeaders">

                                </div>
                            </div>

                        </div>
                        @if(isset($gateway) && $gateway->inputs)
                            <div id="gateway-prefill-section"
                                 style="display: @if(isset($gateway) && $gateway->updated_from_gateway_prefill=='true') block @else none @endif">
                                <div class="row">
                                    <input type="hidden" name="gateway_prefill_enable" id="gateway_prefill_enable"
                                           value="{{$gateway->updated_from_gateway_prefill}}">
                                    @foreach((is_array($gateway->inputs) ? $gateway->inputs : (is_string($gateway->inputs) ? json_decode($gateway->inputs, true) : [])) as $key=>$input)
                                        <div class="form-group col-md-12">
                                            <label>{{format_gateway_name($key)}}</label>
                                            <input type="text" class="form-control" value="{{$input}}" name="{{$key}}"
                                                   placeholder="{{trans('Enter '.format_gateway_name($key))}}">
                                        </div>
                                    @endforeach

                                </div>
                            </div>
                        @endif
                    </div>
                </div>

            </div>

            <div class="col-md-6 pl-2">
                <div class="form-group">
                    <h5>{{trans('customer.sending_setting')}}</h5>
                </div>
                <div class="row">
                    <div class="form-group col-md-6">
                        <label for="daily_limit">{{trans('admin.daily_message_send_limit')}}</label>
                        <div class="input-group">
                            <input type="number" name="daily_limit"
                                   value="{{isset($gateway->daily_limit)?$gateway->daily_limit:0}}"
                                   class="form-control">
                        </div>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="monthly_limit">{{trans('admin.monthly_message_send_limit')}}</label>
                        <div class="input-group">
                            <input type="number" name="monthly_limit"
                                   value="{{isset($gateway->monthly_limit)?$gateway->monthly_limit:0}}"
                                   class="form-control">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="form-group col-md-6">
                        <label for="logo">{{trans('admin.message_limit')}}</label>
                        <div class="input-group">
                            <input type="number" name="send_limit" placeholder="Enter Message Limit"
                                   value="{{isset($gateway->send_limit)?$gateway->send_limit:0}}"
                                   class="form-control message_limit">
                        </div>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="logo">{{trans('admin.minutes')}}</label>
                        <div class="input-group">
                            <input type="number" name="minute_limit" placeholder="Enter Minutes"
                                   value="{{isset($gateway->minute_limit)?$gateway->minute_limit:0}}"
                                   class="form-control minutes">
                        </div>
                    </div>
                    <span class="text-danger ml-2">Per <span
                            id="minutes">{{isset($gateway->minute_limit)?$gateway->minute_limit:0}}</span>
    {{trans('admin.minute_message_limit_will_be')}} <span
                            id="message_limit">{{isset($gateway->send_limit)?$gateway->send_limit:0}}</span></span>

                </div>

                <div class="row mt-2">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label for="logo">{{trans('admin.from_time')}}</label>
                            <div class="input-group">
                                <input type="time" name="start_time" placeholder="Enter start time"
                                       value="{{isset($gateway->start_time)?$gateway->start_time:''}}"
                                       class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label for="logo">{{trans('admin.to_time')}}</label>
                            <div class="input-group">
                                <input type="time" name="end_time" placeholder="Enter end time"
                                       value="{{isset($gateway->end_time)?$gateway->end_time:''}}"
                                       class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            <label for="logo">{{trans('admin.off_day')}}</label>
                            <select name="offday[]" multiple class="form-control select2" id="offDay">
                                <option value="saturday">{{trans('admin.saturday')}}</option>
                                <option value="sunday">{{trans('admin.sunday')}}</option>
                                <option value="monday">{{trans('admin.monday')}}</option>
                                <option value="tuesday">{{trans('admin.tuesday')}}</option>
                                <option value="wednesday">{{trans('admin.wednesday')}}</option>
                                <option value="thursday">{{trans('admin.thursday')}}</option>
                                <option value="friday">{{trans('admin.friday')}}</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Prefix Configuration Section -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="form-group">
                    <h5>{{trans('Prefix Configuration')}}</h5>
                    <small class="text-muted">Configure which phone number prefixes this gateway should handle</small>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <div class="form-group">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="global_prefix" name="global_prefix" 
                               value="1" {{ (isset($global_prefix) && $global_prefix) || old('global_prefix') ? 'checked' : '' }}>
                        <label class="custom-control-label" for="global_prefix">
                            <strong>{{trans('Global/All Countries')}}</strong>
                        </label>
                        <small class="form-text text-muted d-block">Check this to handle all phone numbers regardless of country prefix</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="row" id="prefix-specific-section" style="display: {{ (isset($global_prefix) && $global_prefix) ? 'none' : 'block' }};">
            <div class="col-md-12">
                <div class="form-group">
                    <label>{{trans('Country-Specific Prefixes')}}</label>
                    <small class="form-text text-muted">Add specific country prefixes that this gateway should handle</small>
                </div>
                
                <div id="prefix-container">
                    @if(isset($prefixes) && count($prefixes) > 0)
                        @foreach($prefixes as $index => $prefix)
                            <div class="row prefix-row mb-2">
                                <div class="col-md-5">
                                    <select name="prefix_countries[]" class="form-control country-select">
                                        <option value="">Select Country</option>
                                        @foreach($countries as $country => $code)
                                            <option value="{{ $country }}" {{ $prefix['country'] == $country ? 'selected' : '' }}>{{ $country }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-5">
                                    <input type="text" name="prefix_codes[]" class="form-control prefix-code" 
                                           placeholder="Country Code (e.g., +1)" value="{{ $prefix['code'] ?? '' }}">
                                </div>
                                <div class="col-md-2">
                                    <button type="button" class="btn btn-danger btn-sm remove-prefix">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
                
                <div class="row">
                    <div class="col-md-12">
                        <button type="button" class="btn btn-success btn-sm" id="add-prefix">
                            <i class="fas fa-plus"></i> Add Prefix
                        </button>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Country prefix mapping
    const countries = @json($countries ?? []);
    
    // Toggle prefix specific section based on global checkbox
    const globalCheckbox = document.getElementById('global_prefix');
    const prefixSection = document.getElementById('prefix-specific-section');
    
    globalCheckbox.addEventListener('change', function() {
        if (this.checked) {
            prefixSection.style.display = 'none';
        } else {
            prefixSection.style.display = 'block';
        }
    });
    
    // Add new prefix row
    document.getElementById('add-prefix').addEventListener('click', function() {
        const container = document.getElementById('prefix-container');
        const row = document.createElement('div');
        row.className = 'row prefix-row mb-2';
        
        let countryOptions = '<option value="">Select Country</option>';
        for (const [country, code] of Object.entries(countries)) {
            countryOptions += `<option value="${country}">${country}</option>`;
        }
        
        row.innerHTML = `
            <div class="col-md-5">
                <select name="prefix_countries[]" class="form-control country-select">
                    ${countryOptions}
                </select>
            </div>
            <div class="col-md-5">
                <input type="text" name="prefix_codes[]" class="form-control prefix-code" 
                       placeholder="Country Code (e.g., +1)">
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-danger btn-sm remove-prefix">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        `;
        
        container.appendChild(row);
    });
    
    // Remove prefix row
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-prefix') || e.target.closest('.remove-prefix')) {
            const row = e.target.closest('.prefix-row');
            if (row) {
                row.remove();
            }
        }
    });
    
    // Auto-fill prefix code when country is selected
    document.addEventListener('change', function(e) {
        if (e.target.classList.contains('country-select')) {
            const country = e.target.value;
            const codeInput = e.target.closest('.prefix-row').querySelector('.prefix-code');
            if (country && countries[country]) {
                codeInput.value = countries[country];
            }
        }
    });
});
</script>





