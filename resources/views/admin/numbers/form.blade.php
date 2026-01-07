<div class="form-group">
    <label for="number">@lang('admin.form.number')</label>
    <input {{isset($number)?'readonly':''}} value="{{isset($number)?$number->number:old('number')}}" type="text" name="number" class="form-control" id="number"
           placeholder="Enter number">
</div>
<div class="form-group">
    <label for="platform">@lang('admin.form.platform')

    </label>
    <select {{isset($number)?'disabled':''}} class="form-control" name="dynamic_gateway_id" id="from">
        @if(isset($number))
            <option value="">{{ucfirst(str_replace('_', ' ', $number->gateway->name))}}</option>
        @else
        @foreach($gateways as $gateway)
            <option {{isset($number) && $number->dynamic_gateway_id==$gateway->id?'selected':(old('from')==$gateway->id?'selected':'')}} value="{{$gateway->id}}">{{ucfirst(str_replace('_', ' ', $gateway->name))}}</option>
        @endforeach
            @endif

    </select>
    <small>
           {{trans('admin.gateway_api_configure')}}
           <a class="text-danger" target="_blank" href="{{route('admin.gateway.index')}}"><b>click here <i class="fas fa-external-link-alt"></i></b></a>
    </small>
</div>
<div class="form-group">
    <label for="purch_price">@lang('admin.form.purchase_price')</label>
    <input value="{{isset($number)?$number->purch_price:old('purch_price')}}" type="number" name="purch_price" class="form-control" id="purch_price"
           placeholder="@lang('admin.form.input.purchase_price')">
</div>
<div class="form-group">
    <label for="sell_price">@lang('admin.form.sell_price')</label>
    <input value="{{isset($number)?$number->sell_price:old('sell_price')}}" type="number" name="sell_price" class="form-control" id="sell_price"
           placeholder="@lang('admin.form.input.sell_price')">
</div>

<div class="row">
    <div class="form-group {{!auth()->user()->default_number() || (isset($number->is_default) && $number->is_default=='yes')?'col-md-8':'col-md-12'}}">
        <label for="status">@lang('admin.form.status')</label>
        <select class="form-control" name="status" id="status">
            <option {{isset($number) && $number->status=='Active'?'selected':(old('status')=='Active'?'selected':'')}} value="active">
                {{trans('admin.active')}}</option>
            <option {{isset($number) && $number->status=='Inactive'?'selected':(old('status')=='Inactive'?'selected':'')}} value="inactive">
                {{trans('admin.inactive')}}</option>
        </select>
    </div>

    @if(!auth()->user()->default_number() || (isset($number->is_default) && $number->is_default=='yes'))
    <div class="form-group col-md-4 pt-3 mt-4">
        <input type="checkbox" name="is_default" {{isset($number->is_default) && $number->is_default=='yes'?'checked':''}} class="ml-4" id="idDefault">
        <label class="ml-2" for="idDefault">{{trans('admin.is_default')}}</label>
    </div>
    @endif
</div>

<div class="row pt-2 pb-2">
    <div class="col-md-12">
        <label for="">{{trans('Capabilities')}}</label>

        <label class="ml-4" for="sms_capability"><b>{{trans('admin.sms')}}</b></label>
        <input type="checkbox" {{isset($number) && $number->sms_capability=='yes'?'checked':''}} class="ml-1" id="sms_capability" name="sms_capability">

        <label class="ml-4" for="mms_capability"><b>{{trans('admin.mms')}}</b></label>
        <input type="checkbox" {{isset($number) && $number->mms_capability=='yes'?'checked':''}} class="ml-1" id="mms_capability" name="mms_capability">

        <label class="ml-4" for="voice_capability"><b>{{trans('admin.voice')}}</b></label>
        <input type="checkbox" {{isset($number) && $number->voice_capability=='yes'?'checked':''}} class="ml-1" id="voice_capability" name="voice_capability">

        <label class="ml-4" for="whatsapp_capability"><b>{{trans('admin.whatsapp')}}</b></label>
        <input type="checkbox" {{isset($number) && $number->whatsapp_capability=='yes'?'checked':''}} class="ml-1" id="whatsapp_capability" name="whatsapp_capability">
    </div>
</div>
