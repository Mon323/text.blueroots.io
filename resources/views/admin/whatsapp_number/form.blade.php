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
            <option value="">{{ucfirst(str_replace('_', ' ', $number->from))}}</option>
        @else
            @foreach($gateways as $gateway)
                <option
                    {{isset($number) && $number->dynamic_gateway_id==$gateway->id?'selected':(old('dynamic_gateway_id')==$gateway->id?'selected':'')}}
                    value="{{$gateway->id}}">{{$gateway->name}}</option>
            @endforeach
        @endif

    </select>
    <small>
        If your sms gateways are not showing, please configure API key first from
        <a class="text-danger" target="_blank" href="{{route('admin.settings.index',['tab'=>'api'])}}"><b>click here <i class="fas fa-external-link-alt"></i></b></a>
    </small>
</div>
<div class="form-group">
    <label for="purch_price">@lang('admin.form.purchase_price')</label>
    <input value="{{isset($number)?$number->purchase_price:old('purchase_price')}}" type="number" name="purchase_price" class="form-control" id="purch_price"
           placeholder="@lang('admin.form.input.purchase_price')">
</div>
<div class="form-group">
    <label for="sell_price">@lang('admin.form.sell_price')</label>
    <input value="{{isset($number)?$number->sell_price:old('sell_price')}}" type="number" name="sell_price" class="form-control" id="sell_price"
           placeholder="@lang('admin.form.input.sell_price')">
</div>

<div class="form-group">
    <label for="status">@lang('admin.form.status')</label>
    <select class="form-control" name="status" id="status">
        <option {{isset($number) && $number->status=='Active'?'selected':(old('status')=='Active'?'selected':'')}} value="active">Active</option>
        <option {{isset($number) && $number->status=='Inactive'?'selected':(old('status')=='Inactive'?'selected':'')}} value="inactive">Inactive</option>
    </select>
</div>
