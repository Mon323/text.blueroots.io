<div class="form-group">
    <label for="name">@lang('admin.form.input.app_name')</label>
    <input value="{{get_settings('app_name')}}" type="text" name="app_name" class="form-control" id="app_name"
           placeholder="@lang('admin.form.input.app_name')">
</div>
@php $recaptcha= get_settings('recaptcha_key')?json_decode(get_settings('recaptcha_key')):''; @endphp

<div class="form-group">
    <label for="crisp_token">@lang('admin.form.input.crisp_token')</label>
    <input value="{{get_settings('crisp_token')}}" type="text" name="crisp_token" class="form-control" id="crisp_token"
           placeholder="@lang('admin.form.input.crisp_token')">
</div>

<div class="form-group">
    <label for="">{{trans('admin.notice_status')}}</label>
    <select name="notice_status" class="form-control" id="">
        <option {{isset(get_settings('notice_status')->notice_status) && get_settings('notice_status')->notice_status=='disable'?'selected':''}} value="disable">{{trans('Disabled')}}</option>
        <option {{isset(get_settings('notice_status')->notice_status) && get_settings('notice_status')->notice_status=='enable'?'selected':''}} value="enable">{{trans('Enable')}}</option>
    </select>
</div>
<div class="form-group">
    <label for="">{{trans('admin.recaptcha_site_key')}}</label>
    <input type="text" class="form-control" name="recaptcha_site_key" placeholder="Enter Site Key" value="{{isset($recaptcha->recaptcha_site_key)?$recaptcha->recaptcha_site_key:''}}">
</div>
<div class="form-group">
    <label for="">{{trans('admin.recaptcha_secret_key')}}</label>
    <input type="text" class="form-control" name="recaptcha_secret_key" placeholder="Enter Secret Key"
           value="{{isset($recaptcha->recaptcha_secret_key)?$recaptcha->recaptcha_secret_key:''}}">
</div>

<div class="form-group">
    <label for="favicon">@lang('admin.form.input.favicon')</label><img class="img-demo-setting" src="{{asset('uploads/'.get_settings('app_favicon'))}}" alt="">
    <div class="input-group">
        <div class="custom-file">
            <input name="favicon" type="file" class="custom-file-input" id="favicon">
            <label class="custom-file-label" for="favicon">@lang('admin.form.input.choose_file')</label>
        </div>
    </div>
</div>

<div class="form-group">
    <label for="logo">@lang('admin.form.input.logo')</label> <img class="img-demo-setting" src="{{asset('uploads/'.get_settings('app_logo'))}}" alt="">
    <div class="input-group">
        <div class="custom-file">
            <input name="logo" type="file" class="custom-file-input" id="logo">
            <label class="custom-file-label" for="logo">@lang('admin.form.input.choose_file')</label>
        </div>
    </div>
</div>

<div class="card p-3">
    <h4>{{trans('admin.Contact_Information')}}</h4>
    <hr>
    @php $contactData= get_settings('contact_info')?json_decode(get_settings('contact_info')):'';  @endphp
    <div class="form-group">
        <label for="">{{trans('admin.Address')}}</label>
        <textarea name="address" class="form-control" cols="4" rows="4">{{isset($contactData->address)?$contactData->address:''}}</textarea>
    </div>
    <div class="form-group">
        <label for="">{{trans('admin.Phone_Number')}}</label>
        <input type="number" name="phone_number" class="form-control" value="{{isset($contactData->phone_number)?$contactData->phone_number:''}}">
    </div>
    <div class="form-group">
        <label for="">{{trans('admin.email')}}</label>
        <input type="email" name="email_address" class="form-control" value="{{isset($contactData->email_address)?$contactData->email_address:''}}">
    </div>

</div>

<div class="form-group">
    <label for="status">@lang('admin.addon.customer_registration')</label>
    <select class="form-control" name="registration_status" id="registration_status">
        <option {{get_settings('registration_status')=='disable'?'selected':''}} value="disable">{{trans('admin.disabled')}}</option>
        <option {{get_settings('registration_status')=='enable'?'selected':''}} value="enable">{{trans('admin.enabled')}}</option>
    </select>
</div>
<div class="form-group">
    <label for="status">{{trans('admin.reseller_status')}}
        <i  data-toggle="tooltip" data-placement="right" class="fa fa-question-circle alert-tooltip-custom ml-1"
            title="You cann't disabled reseller status, if you create any reseller or master reseller"></i>
    </label>
    <select class="form-control" name="reseller_status" {{isset($seller)?'disabled':''}} >
        <option {{get_settings('reseller_status')=='enable'?'selected':''}} value="enable">{{trans('admin.enabled')}}</option>
        <option {{get_settings('reseller_status')=='disable'?'selected':''}} value="disable">{{trans('admin.disabled')}}</option>
    </select>
</div>


<div class="form-group">
    <label for="status">@lang('admin.settings.landing_page')</label>
    <select class="form-control" name="landing_page_status" id="landing_page_status">
        <option {{get_settings('landing_page_status')=='enable'?'selected':''}} value="enable">{{trans('admin.enabled')}}</option>
        <option {{get_settings('landing_page_status')=='disable'?'selected':''}} value="disable">{{trans('admin.disabled')}}</option>
    </select>
</div>

<div class="form-group">
    <label for="status">{{trans('admin.Maintenance_Mode')}}</label>
    <select class="form-control" name="maintence_mode" id="landing_page_status">
        <option {{get_settings('maintence_mode')=='disable'?'selected':''}} value="disable">{{trans('admin.disabled')}}</option>
        <option {{get_settings('maintence_mode')=='enable'?'selected':''}} value="enable">{{trans('admin.enabled')}}</option>
    </select>
</div>
