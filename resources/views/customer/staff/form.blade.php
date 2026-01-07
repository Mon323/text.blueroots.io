<div class="form-group">
    <label for="first_name">@lang('admin.form.first_name')</label>
    <input value="{{isset($staff)?$staff->first_name:old('first_name')}}" type="text" name="first_name" class="form-control" id="first_name"
           placeholder="@lang('admin.form.input.first_name')">
</div>
<div class="form-group">
    <label for="last_name">@lang('admin.form.last_name')</label>
    <input value="{{isset($staff)?$staff->last_name:old('last_name')}}" type="text" name="last_name" class="form-control" id="last_name"
           placeholder="@lang('admin.form.input.last_name')">
</div>
<div class="form-group">
    <label for="email">@lang('admin.form.email')</label>
    <input value="{{isset($staff)?$staff->email:old('email')}}" type="email" name="email" class="form-control" id="email"
           placeholder="@lang('admin.form.input.email')" autocomplete="off" readonly
           onfocus="remove_readonly(this)">
</div>
<div class="form-group">
    <label for="last_name">@lang('Password')</label>
    <input type="password" name="password" class="form-control"  placeholder="@lang('Enter Password')">
</div>

<div class="form-group">
    <label for="status">@lang('admin.form.status')</label>
    <select class="form-control" name="status" id="status">
        <option {{isset($staff) && $staff->status=='active'?'selected':(old('status')=='active'?'selected':'')}} value="active">Active</option>
        <option {{isset($staff) && $staff->status=='inactive'?'selected':(old('status')=='inactive'?'selected':'')}} value="inactive">Inactive</option>
    </select>
</div>
