
<div class="row">
    <div class="col-md-6 col-sm-6 border_right">
        <div class="form-group">
            <label for="title">@lang('admin.plan_title')</label>
            <input value="{{isset($plan)?$plan->title:old('title')}}" type="text" name="title" class="form-control"
                   id="title"
                   placeholder="@lang('admin.form.input.title')">
        </div>
        <div class="form-group">
            <label for="price">@lang('admin.plan_price')</label>
            <input value="{{isset($plan)?$plan->price:old('price')}}" type="number" name="price" class="form-control"
                   id="price"
                   placeholder="@lang('admin.form.input.price')">
        </div>

        <div class="form-group">
            <label for="status">@lang('admin.assign_plan_for')</label>
            <select class="form-control" name="plan_type" id="is_reseller">
                <option
                    {{isset($plan) && $plan->plan_type=='normal'?'selected':''}} value="normal">
                    {{trans('admin.customers.customer')}}
                </option>
                <option
                    {{isset($plan) && $plan->plan_type=='reseller'?'selected':''}} value="reseller">
                    {{trans('admin.reseller')}}
                </option>
                <option
                    {{isset($plan) && $plan->plan_type=='master_reseller'?'selected':''}} value="master_reseller">
                    {{trans('admin.master_reseller')}}
                </option>
            </select>
        </div>

        <div class="form-group">
            <label for="status">@lang('admin.recurring_type')</label>
            <select class="form-control" name="recurring_type" id="recurring_type">
                <option
                    {{isset($plan) && $plan->recurring_type=='weekly'?'selected':(old('recurring_type')=='weekly'?'selected':'')}} value="weekly">{{trans('admin.weekly')}}</option>
                <option
                    {{isset($plan) && $plan->recurring_type=='monthly'?'selected':(old('recurring_type')=='monthly'?'selected':'')}} value="monthly">{{trans('admin.monthly')}}</option>
                <option
                    {{isset($plan) && $plan->recurring_type=='yearly'?'selected':(old('recurring_type')=='yearly'?'selected':'')}} value="yearly">{{trans('admin.yearly')}}</option>
                <option
                    {{isset($plan) && $plan->recurring_type=='custom'?'selected':(old('recurring_type')=='custom'?'selected':'')}} value="custom">{{trans('admin.custom')}}</option>
            </select>
        </div>

        <div class="form-group {{isset($plan) && $plan->recurring_type=='custom'?'':'d-none'}}" id="customRecurring">
            <label>{{trans('admin.date_range')}}:</label>
            <div class="input-group">
                <div class="input-group-prepend">
                        <span class="input-group-text">
                        <i class="far fa-calendar-alt"></i>
                        </span>
                </div>
                <input type="text" name="custom_date" value="{{isset($plan) && isset($date)?$date:''}}" class="form-control float-right" id="reservation">
            </div>
        </div>

        <div class="form-group {{isset($plan) && $plan->plan_type!='normal'?'':'d-none'}}" id="landingPageSection">
            <div><span><strong>{{trans('admin.landing_page')}}</strong></span>
                <label class="switch ml-3">
                    <input name="landing_page" type="checkbox">
                    <span class="slider"></span>
                </label>
            </div>
        </div>


        <div class="form-group">
            <div><span><strong>{{trans('admin.form.status')}}</strong></span>
                <label class="switch ml-3">
                    <input name="status" type="checkbox">
                    <span class="slider"></span>
                </label>
            </div>
        </div>
    </div>


    <input type="hidden" value="{{isset($plan)?$plan->masking:''}}" class="masking"  name="masking">
    <input type="hidden" value="{{isset($plan)?$plan->non_masking:''}}" class="non_masking"  name="non_masking">
    <input type="hidden" value="{{isset($plan)?$plan->whatsapp_status:''}}" class="whatsapp_status" name="whatsapp_status">


    <div class="col-md-6 mt-3 pt-2">
        <div id="accordion">
            <div class="card mt-2">
                <div class="card-header collapse_btn" data-type="masking" id="headingOne" data-toggle="collapse"
                     data-target="#collapseOne"
                     aria-expanded="{{isset($plan) && $plan->masking=='yes'?'true':'false'}}"
                     aria-controls="collapseOne">
                    <h5 class="mb-0">
                        {{trans('admin.sender_id_details')}}
                    </h5>
                </div>
                <div id="collapseOne" class="collapse {{isset($plan) && $plan->masking=='yes'?'show':''}}"
                     aria-labelledby="headingOne"
                     data-parent="#accordion">
                    <div class="card-body">
                        <div class="form-group">
                            <label for="price">{{trans('admin.masking_credit')}}</label>
                            <input value="{{isset($plan)?$plan->masking_credit:old('masking_credit')}}" type="number"
                                   name="masking_credit" class="form-control"
                                   placeholder="{{trans('admin.enter_masking_unit')}}">
                        </div>
                        <div class="form-group">
                            <label for="">{{trans('admin.masking_rate')}}</label>
                            <input type="number" value="{{isset($plan) && $plan->masking_rate?$plan->masking_rate:''}}"
                                   class="form-control"
                                   name="masking_rate" placeholder="{{trans('admin.masking_rate')}}">
                        </div>
                    </div>
                </div>
            </div>


            <div class="card mt-3">
                <div class="card-header collapse_btn" data-type="non_masking" id="headingTwo" data-toggle="collapse"
                     data-target="#collapseTwo"
                     aria-expanded="{{isset($plan) && $plan->non_masking=='yes'?'true':'false'}}"
                     aria-controls="collapseOne">
                    <h5 class="mb-0">
                        {{trans('admin.non_sender_id_details')}}
                    </h5>
                </div>
                <div id="collapseTwo" class="collapse {{isset($plan) && $plan->non_masking=='yes'?'show':''}}"
                     aria-labelledby="headingTwo"
                     data-parent="#accordion">
                    <div class="card-body">
                        <div class="form-group">
                            <label for="price">{{trans('admin.non_masking_credit')}}</label>
                            <input value="{{isset($plan)?$plan->non_masking_credit:old('non_masking_credit')}}"
                                   type="number" name="non_masking_credit" class="form-control"
                                   placeholder="{{trans('admin.enter_non_masking_unit')}}">
                        </div>
                        <div class="form-group">
                            <label for="">{{trans('admin.non_masking_rate')}}</label>
                            <input type="number" class="form-control"
                                   value="{{isset($plan) && $plan->non_masking_rate?$plan->non_masking_rate:''}}"
                                   name="non_masking_rate" placeholder="{{trans('admin.non_masking_rate')}}">
                        </div>
                    </div>
                </div>
            </div>


            <div class="card mt-3">
                <div class="card-header collapse_btn" data-type="whatsapp_status" id="headingThree"
                     data-toggle="collapse" data-target="#collapseThree"
                     aria-expanded="{{isset($plan) && $plan->whatsapp_status=='yes'?'true':'false'}}"
                     aria-controls="collapseOne">
                    <h5 class="mb-0">
                        {{trans('admin.whatsapp_details')}}
                    </h5>
                </div>
                <div id="collapseThree" class="collapse {{isset($plan) && $plan->whatsapp_status=='yes'?'show':''}}"
                     aria-labelledby="headingThree"
                     data-parent="#accordion">
                    <div class="card-body">
                        <div class="form-group">
                            <label for="price">{{trans('admin.whatsapp_unit')}}</label>
                            <input value="{{isset($plan)?$plan->whatsapp_credit:old('whatsapp_credit')}}" type="number"
                                   name="whatsapp_credit" class="form-control"
                                   placeholder="{{trans('admin.enter_whatsapp_unit')}}">
                        </div>

                        <div class="form-group">
                            <label for="">{{trans('admin.whatsapp_rate')}}</label>
                            <input type="number" class="form-control"
                                   value="{{isset($plan) && $plan->whatsapp_rate?$plan->whatsapp_rate:''}}"
                                   name="whatsapp_rate" placeholder="{{trans('admin.whatsapp_rate')}}">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
