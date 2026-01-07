<div class="row p-3">
    <div class="col-md-12">
        <div class="form-group">
            <label for="">{{trans('customer.Choose_Country')}}</label>
            <select name="country" {{isset($coverage)?'disabled':''}} class="form-control country_select">
            @foreach($countries as $key=>$country)
                    <option
                        {{isset($coverage) && isset($coverage->country) && $coverage->country==$key?'selected':(old('country') && old('country')==$key?'selected':'')}}
                        value="{{$key}}">{{isset($country['name'])?ucfirst($country['name']):''}}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="col-md-6 mt-2">
        <div class="form-group">
            <label for="">{{trans('admin.send_sms')}}</label>
            <input type="number" name="plain_sms" class="form-control"
                   value="{{isset($coverage)?$coverage->plain_sms:(old('plain_sms')?old('plain_sms'):'')}}"
                   placeholder="{{trans('admin.enter_plain_sms')}}">
        </div>
    </div>

    <div class="col-md-6 mt-2">
        <div class="form-group">
            <label for="">{{trans('admin.receive_sms')}}</label>
            <input type="number" name="receive_sms" class="form-control"
                   value="{{isset($coverage)?$coverage->receive_sms:(old('receive_sms')?old('receive_sms'):'')}}"
                   placeholder="{{trans('admin.enter_receive_sms')}}">
        </div>
    </div>

    <div class="col-md-6 mt-2">
        <div class="form-group">
            <label for="">{{trans('customer.Send_MMS')}}</label>
            <input type="number" name="send_mms" class="form-control"
                   value="{{isset($coverage)?$coverage->send_mms:(old('send_mms')?old('send_mms'):'')}}"
                   placeholder="{{trans('customer.Enter_Send_MMS')}}">
        </div>
    </div>

    <div class="col-md-6 mt-2">
        <div class="form-group">
            <label for="">{{trans('customer.Receive_MMS')}}</label>
            <input type="number" name="receive_mms" class="form-control"
                   value="{{isset($coverage)?$coverage->receive_mms:(old('receive_mms')?old('receive_mms'):'')}}"
                   placeholder="{{trans('customer.Enter_Receive_MMS')}}">
        </div>
    </div>

    <div class="col-md-6 mt-2">
        <div class="form-group">
            <label for="">{{trans('customer.Send_Voice_SMS')}}</label>
            <input type="number" name="send_voice_sms" class="form-control"
                   value="{{isset($coverage)?$coverage->send_voice_sms:(old('send_voice_sms')?old('send_voice_sms'):'')}}"
                   placeholder="{{trans('customer.Enter_Voice_SMS')}}">
        </div>
    </div>

    <div class="col-md-6 mt-2">
        <div class="form-group">
            <label for="">{{trans('customer.Receive_Voice_SMS')}}</label>
            <input type="number" name="receive_voice_sms" class="form-control"
                   value="{{isset($coverage)?$coverage->receive_voice_sms:(old('receive_voice_sms')?old('receive_voice_sms'):'')}}"
                   placeholder="{{trans('customer.Enter_Voice_SMS')}}">
        </div>
    </div>

    <div class="col-md-6 mt-2">
        <div class="form-group">
            <label for="">{{trans('customer.Send_Whatsapp_Message')}}</label>
            <input type="number" name="send_whatsapp_sms" class="form-control"
                   value="{{isset($coverage)?$coverage->send_whatsapp_sms:(old('send_whatsapp_sms')?old('send_whatsapp_sms'):'')}}"
                   placeholder="{{trans('customer.Enter_Whatsapp_Send_SMS')}}">
        </div>
    </div>

    <div class="col-md-6 mt-2">
        <div class="form-group">
            <label for="">{{trans('customer.Receive_Whatsapp_Message')}}</label>
            <input type="number" name="receive_whatsapp_sms" class="form-control"
                   value="{{isset($coverage)?$coverage->receive_whatsapp_sms:(old('receive_whatsapp_sms')?old('receive_whatsapp_sms'):'')}}"
                   placeholder="{{trans('customer.Enter_Whatsapp_Receive_SMS')}}">
        </div>
    </div>
</div>
