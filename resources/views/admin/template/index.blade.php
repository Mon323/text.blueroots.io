@extends('layouts.admin')

@section('title',trans('admin.template'))

@section('extra-css')

@endsection

@section('content')
@php $template_en = json_decode(get_settings('template_en')); @endphp
@php $template_fr = json_decode(get_settings('template_fr')); @endphp
@php $template_cn = json_decode(get_settings('template_cn')); @endphp
@php $template_ar = json_decode(get_settings('template_ar')); @endphp
@php $template_gr = json_decode(get_settings('template_gr')); @endphp
@php $template_hi = json_decode(get_settings('template_hi')); @endphp
@php $template_it = json_decode(get_settings('template_it')); @endphp
@php $template_pt = json_decode(get_settings('template_pt')); @endphp
@php $template_ru = json_decode(get_settings('template_ru')); @endphp
@php $template_sp = json_decode(get_settings('template_sp')); @endphp
@php $template_tk = json_decode(get_settings('template_tk')); @endphp
<section class="content">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <ul class="nav nav-pills" id="pills-tab" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="pills-home-tab" data-toggle="pill" href="#pills-home"
                                role="tab" aria-controls="pills-home" aria-selected="true">English</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="pills-profile-tab" data-toggle="pill" href="#pills-profile"
                                role="tab" aria-controls="pills-profile" aria-selected="false">French</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="pills-contact-tab" data-toggle="pill" href="#pills-contact"
                                role="tab" aria-controls="pills-contact" aria-selected="false">Chinese</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="pills-Arabic-tab" data-toggle="pill" href="#pills-Arabic"
                                role="tab" aria-controls="pills-Arabic" aria-selected="false">Arabic</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="pills-german-tab" data-toggle="pill" href="#pills-german"
                                role="tab" aria-controls="pills-german" aria-selected="false">German</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="pills-hindi-tab" data-toggle="pill" href="#pills-hindi"
                                role="tab" aria-controls="pills-hindi" aria-selected="false">Hindi</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="pills-italian-tab" data-toggle="pill" href="#pills-italian"
                                role="tab" aria-controls="pills-italian" aria-selected="false">Italian</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="pills-portuguese-tab" data-toggle="pill" href="#pills-portuguese"
                                role="tab" aria-controls="pills-portuguese" aria-selected="false">Portuguese</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="pills-russian-tab" data-toggle="pill" href="#pills-russian"
                                role="tab" aria-controls="pills-russian" aria-selected="false">Russian</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="pills-spanish-tab" data-toggle="pill" href="#pills-spanish"
                                role="tab" aria-controls="pills-spanish" aria-selected="false">Spanish</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="pills-turkish-tab" data-toggle="pill" href="#pills-turkish"
                                role="tab" aria-controls="pills-turkish" aria-selected="false">Turkish</a>
                        </li>
                    </ul>
                </div>
                <div class="tab-content" id="pills-tabContent">
                    <div class="tab-pane fade show active" id="pills-home" role="tabpanel"
                        aria-labelledby="pills-home-tab">
                        <form method="post" role="form" id="planForm" action="{{route('admin.template.store')}}"
                            enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="language" value="en">
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_banner')
                                        <i data-toggle="tooltip" data-placement="right"
                                            class="fa fa-question-circle alert-tooltip"
                                            title="Admin can customize frontend template according to his needs."></i>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_en->title)?$template_en->title:''}}"
                                                    type="text" name="title" class="form-control" id="title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span
                                                        class="text-danger">(@lang('admin.expecting_image_size'): 400px
                                                        by 343px)</span> </label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="bg_image" type="file" class="custom-file-input"
                                                            id="profile">
                                                        <label class="custom-file-label"
                                                            for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="description" id="description" class="form-control"
                                                    placeholder="{{trans('admin.page.description')}}">{{isset($template_en->description)?$template_en->description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Two')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input
                                                    value="{{isset($template_en->sec_two_first_title)?$template_en->sec_two_first_title:''}}"
                                                    type="text" name="sec_two_first_title" class="form-control"
                                                    id="sec_two_first_title" placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.first_img') <span
                                                        class="text-danger">(@lang('admin.expecting_image_size'): 100px
                                                        by 100px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_two_bg_image" type="file"
                                                            class="custom-file-input" id="section_one_bg_image">
                                                        <label class="custom-file-label"
                                                            for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_two_description" id="section_two_description"
                                                    class="form-control"
                                                    placeholder="{{trans('Description')}}">{{isset($template_en->section_two_description)?$template_en->section_two_description:''}}</textarea>
                                            </div>
                                        </div>

                                        <div class="col-lg-12">
                                            <h5>Features</h5>
                                        </div>

                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button"
                                                    class="btn btn-info btn-sm mt-2 add-new-item float-right">Add More
                                                    +</button>
                                            </div>
                                        </div>

                                        @if (isset($template_en->section_two_feature_items) &&
                                        $template_en->section_two_feature_items != '[]')
                                        @php
                                        $sec_two_feature_items = json_decode($template_en->section_two_feature_items);

                                        $counter = 909;
                                        @endphp
                                        @foreach ($sec_two_feature_items as $sec_two_item)
                                        @php
                                        $counter ++;
                                        @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="title">{{trans('Title')}}</label>
                                                        <input type="text" name="section_two_feature_title[]"
                                                            value="{{isset($sec_two_item->sec_two_feature_title)?$sec_two_item->sec_two_feature_title:''}}"
                                                            class="form-control" id="first_title"
                                                            placeholder="{{trans('Enter Title')}}">
                                                    </div>
                                                </div>
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="profile">@lang('Icon')</label>
                                                        <div class="input-group">
                                                            <div class="custom-file">
                                                                <input name="section_two_feature_icon[]" type="file"
                                                                    class="custom-file-input" id="section_one_bg_image">
                                                                <input type="hidden" name="pre_sec_two_feature_icon[]"
                                                                    value="{{isset($sec_two_item->sec_two_feature_icon)?$sec_two_item->sec_two_feature_icon:''}}">
                                                                <label class="custom-file-label"
                                                                    for="profile">@lang('admin.form.input.choose_file')</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button"
                                                            class="btn btn-danger btn-sm mt-4 remove_btn"
                                                            data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                                <div class="col-lg-12">
                                                    <div class="form-group">
                                                        <label for="description">@lang('Description')</label>
                                                        <textarea name="section_two_feature_description[]"
                                                            id="section_two_feature_description" class="form-control"
                                                            placeholder="{{trans('Description')}}">{{isset($sec_two_item->sec_two_feature_des)?$sec_two_item->sec_two_feature_des:''}}</textarea>
                                                    </div>
                                                </div>

                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input type="text" name="section_two_feature_title[]"
                                                    class="form-control" id="first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="profile">@lang('Icon')</label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_two_feature_icon[]" type="file"
                                                            class="custom-file-input" id="section_one_bg_image">
                                                        <input type="hidden" name="pre_section_two_feature_icon[]"
                                                            value="">
                                                        <label class="custom-file-label"
                                                            for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_two_feature_description[]"
                                                    id="section_two_feature_description" class="form-control"
                                                    placeholder="{{trans('Description')}}"></textarea>
                                            </div>
                                        </div>
                                        @endif
                                        <div class="col-lg-12 add-new-section" id="add-new-section">

                                        </div>



                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Three')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input
                                                    value="{{isset($template_en->section_three_title)?$template_en->section_three_title:''}}"
                                                    type="text" name="section_three_title" class="form-control"
                                                    id="section_three_title" placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>


                                        <div class="col-lg-12">
                                            <h5>Gateway Features</h5>
                                        </div>

                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button"
                                                    class="btn btn-info btn-sm mt-2 sec-three-add-new-item float-right">Add
                                                    More +</button>
                                            </div>
                                        </div>

                                        @if (isset($template_en->section_three_feature_items) &&
                                        $template_en->section_three_feature_items != '[]')
                                        @php
                                        $section_three_feature_items =
                                        json_decode($template_en->section_three_feature_items);
                                        $counter = 9099;
                                        @endphp
                                        @foreach ($section_three_feature_items as $sec_three_item)
                                        @php
                                        $counter ++;
                                        @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="title">{{trans('Title')}}</label>
                                                        <input type="text" name="section_three_feature_title[]"
                                                            value="{{isset($sec_three_item->sec_three_feature_title)?$sec_three_item->sec_three_feature_title:''}}"
                                                            class="form-control" id="first_title"
                                                            placeholder="{{trans('Enter Title')}}">
                                                    </div>
                                                </div>
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="profile">@lang('Icon')</label>
                                                        <div class="input-group">
                                                            <div class="custom-file">
                                                                <input name="section_three_feature_icon[]" type="file"
                                                                    class="custom-file-input" id="section_one_bg_image">
                                                                <input type="hidden"
                                                                    name="pre_section_three_feature_icon[]"
                                                                    value="{{isset($sec_three_item->sec_three_feature_icon)?$sec_three_item->sec_three_feature_icon:''}}">
                                                                <label class="custom-file-label"
                                                                    for="profile">@lang('admin.form.input.choose_file')</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button"
                                                            class="btn btn-danger btn-sm mt-4 sec_three_remove_btn"
                                                            data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>

                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input
                                                    value="{{isset($template_en->section_three_feature_title)?$template_en->section_three_feature_title:''}}"
                                                    type="text" name="section_three_feature_title[]"
                                                    class="form-control" id="first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="profile">@lang('Icon')</label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_three_feature_icon[]" type="file"
                                                            class="custom-file-input" id="section_one_bg_image">
                                                        <input type="hidden" name="pre_section_three_feature_icon[]"
                                                            value="{{isset($sec_three_item->sec_three_feature_icon)?$sec_three_item->sec_three_feature_icon:''}}">
                                                        <label class="custom-file-label"
                                                            for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        @endif
                                        <div class="col-lg-12 sec-three-add-new-section" id="sec-three-add-new-section">

                                        </div>



                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Four')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input
                                                    value="{{isset($template_en->section_four_title)?$template_en->section_four_title:''}}"
                                                    type="text" name="section_four_title" class="form-control"
                                                    id="section_four_title" placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span
                                                        class="text-danger">(@lang('admin.expecting_image_size'): 400px
                                                        by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_four_bg_image" type="file"
                                                            class="custom-file-input" id="profile">
                                                        <label class="custom-file-label"
                                                            for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_four_description" id="section_four_description"
                                                    class="form-control"
                                                    placeholder="{{trans('Description')}}">{{isset($template_en->section_four_description)?$template_en->section_four_description:''}}</textarea>
                                            </div>
                                        </div>


                                        <div class="col-lg-12">
                                            <h5>Add Features</h5>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button"
                                                    class="btn btn-info btn-sm mt-2 sec-four-add-new-item float-right">Add
                                                    More +</button>
                                            </div>
                                        </div>

                                        @if (isset($template_en->section_four_features) &&
                                        $template_en->section_four_features != '[]')
                                        @php
                                        $section_four_feature_items = json_decode($template_en->section_four_features);
                                        $counter = 29099;
                                        @endphp
                                        @foreach ($section_four_feature_items as $sec_four_item)
                                        @php
                                        $counter ++;
                                        @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">

                                                <div class="col-lg-10">
                                                    <div class="form-group">
                                                        <label for="description">@lang('Description')</label>
                                                        <textarea name="section_four_feature_des[]"
                                                            id="section_four_feature" class="form-control"
                                                            placeholder="{{trans('Description')}}">{{isset($sec_four_item->section_four_feature_des)?$sec_four_item->section_four_feature_des:''}}</textarea>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button"
                                                            class="btn btn-danger btn-sm mt-4 sec_four_remove_btn"
                                                            data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>

                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_four_feature_des[]" id="section_four_feature"
                                                    class="form-control"
                                                    placeholder="{{trans('Description')}}">{{isset($sec_four_item->section_four_feature_des)?$sec_four_item->section_four_feature_des:''}}</textarea>
                                            </div>
                                        </div>

                                        @endif 
                                        <div class="col-lg-12 sec-four-add-new-section" id="sec-four-add-new-section">

                                        </div>



                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Five')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="section_five_title">{{trans('admin.form.title')}}</label>
                                                <input
                                                    value="{{isset($template_en->section_five_title)?$template_en->section_five_title:''}}"
                                                    type="text" name="section_five_title" class="form-control"
                                                    id="section_five_title" placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span
                                                        class="text-danger">(@lang('admin.expecting_image_size'): 400px
                                                        by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_five_bg_image" type="file"
                                                            class="custom-file-input" id="profile">
                                                        <label class="custom-file-label"
                                                            for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="section_five_title">{{trans('Sub Title')}}</label>
                                                <input
                                                    value="{{isset($template_en->section_five_sub_title)?$template_en->section_five_sub_title:''}}"
                                                    type="text" name="section_five_sub_title" class="form-control"
                                                    id="section_five_sub_title" placeholder="{{trans('Sub Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="section_five_description" id="section_five_description"
                                                    class="form-control"
                                                    placeholder="{{trans('admin.page.description')}}">{{isset($template_en->section_five_description)?$template_en->section_five_description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_about')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="about_us_title">{{trans('admin.form.title')}}</label>
                                                <input
                                                    value="{{isset($template_en->about_us_title)?$template_en->about_us_title:''}}"
                                                    type="text" name="about_us_title" class="form-control"
                                                    id="about_us_title" placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span
                                                        class="text-danger">(@lang('admin.expecting_image_size'): 400px
                                                        by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="about_us_bg_image" type="file"
                                                            class="custom-file-input" id="profile">
                                                        <label class="custom-file-label"
                                                            for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="about_us_description" id="about_us_description"
                                                    class="form-control"
                                                    placeholder="{{trans('admin.page.description')}}">{{isset($template_en->about_us_description)?$template_en->about_us_description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_subscribe')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input
                                                    value="{{isset($template_en->subscribe_title)?$template_en->subscribe_title:''}}"
                                                    type="text" name="subscribe_title" class="form-control"
                                                    id="subscribe_title" placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_plan')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input
                                                    value="{{isset($template_en->plan_title)?$template_en->plan_title:''}}"
                                                    type="text" name="plan_title" class="form-control" id="plan_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Contact Us')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input
                                                    value="{{isset($template_en->contact_us_title)?$template_en->contact_us_title:''}}"
                                                    type="text" name="contact_us_title" class="form-control"
                                                    id="contact_us_title" placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section FAQ')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input
                                                    value="{{isset($template_en->faq_title)?$template_en->faq_title:''}}"
                                                    type="text" name="faq_title" class="form-control" id="faq_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary">@lang('admin.form.button.submit')</button>
                            </div>
                        </form>
                    </div>
                    <div class="tab-pane fade" id="pills-profile" role="tabpanel" aria-labelledby="pills-profile-tab">
                        <form method="post" role="form" id="planForm" action="{{route('admin.template.store')}}"
                            enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="language" value="fr">
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_banner')
                                        <i data-toggle="tooltip" data-placement="right"
                                            class="fa fa-question-circle alert-tooltip"
                                            title="Admin can customize frontend template according to his needs."></i>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_fr->title)?$template_fr->title:''}}"
                                                    type="text" name="title" class="form-control" id="title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span
                                                        class="text-danger">(@lang('admin.expecting_image_size'): 400px
                                                        by 343px)</span> </label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="bg_image" type="file" class="custom-file-input"
                                                            id="profile">
                                                        <label class="custom-file-label"
                                                            for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="description" id="description" class="form-control"
                                                    placeholder="{{trans('admin.page.description')}}">{{isset($template_fr->description)?$template_fr->description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Two')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input
                                                    value="{{isset($template_fr->sec_two_first_title)?$template_fr->sec_two_first_title:''}}"
                                                    type="text" name="sec_two_first_title" class="form-control"
                                                    id="sec_two_first_title" placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.first_img') <span
                                                        class="text-danger">(@lang('admin.expecting_image_size'): 100px
                                                        by 100px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_two_bg_image" type="file"
                                                            class="custom-file-input" id="section_one_bg_image">
                                                        <label class="custom-file-label"
                                                            for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_two_description" id="section_two_description"
                                                    class="form-control"
                                                    placeholder="{{trans('Description')}}">{{isset($template_fr->section_two_description)?$template_fr->section_two_description:''}}</textarea>
                                            </div>
                                        </div>

                                        <div class="col-lg-12">
                                            <h5>Features</h5>
                                        </div>

                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button"
                                                    class="btn btn-info btn-sm mt-2 add-new-item float-right">Add More
                                                    +</button>
                                            </div>
                                        </div>

                                        @if (isset($template_fr->section_two_feature_items) &&
                                        $template_fr->section_two_feature_items != '[]')
                                        @php
                                        $sec_two_feature_items = json_decode($template_fr->section_two_feature_items);

                                        $counter = 909;
                                        @endphp
                                        @foreach ($sec_two_feature_items as $sec_two_item)
                                        @php
                                        $counter ++;
                                        @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="title">{{trans('Title')}}</label>
                                                        <input type="text" name="section_two_feature_title[]"
                                                            value="{{isset($sec_two_item->sec_two_feature_title)?$sec_two_item->sec_two_feature_title:''}}"
                                                            class="form-control" id="first_title"
                                                            placeholder="{{trans('Enter Title')}}">
                                                    </div>
                                                </div>
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="profile">@lang('Icon')</label>
                                                        <div class="input-group">
                                                            <div class="custom-file">
                                                                <input name="section_two_feature_icon[]" type="file"
                                                                    class="custom-file-input" id="section_one_bg_image">
                                                                <input type="hidden" name="pre_sec_two_feature_icon[]"
                                                                    value="{{isset($sec_two_item->sec_two_feature_icon)?$sec_two_item->sec_two_feature_icon:''}}">
                                                                <label class="custom-file-label"
                                                                    for="profile">@lang('admin.form.input.choose_file')</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button"
                                                            class="btn btn-danger btn-sm mt-4 remove_btn"
                                                            data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                                <div class="col-lg-12">
                                                    <div class="form-group">
                                                        <label for="description">@lang('Description')</label>
                                                        <textarea name="section_two_feature_description[]"
                                                            id="section_two_feature_description" class="form-control"
                                                            placeholder="{{trans('Description')}}">{{isset($sec_two_item->sec_two_feature_des)?$sec_two_item->sec_two_feature_des:''}}</textarea>
                                                    </div>
                                                </div>

                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input type="text" name="section_two_feature_title[]"
                                                    class="form-control" id="first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="profile">@lang('Icon')</label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_two_feature_icon[]" type="file"
                                                            class="custom-file-input" id="section_one_bg_image">
                                                        <input type="hidden" name="pre_section_two_feature_icon[]"
                                                            value="">
                                                        <label class="custom-file-label"
                                                            for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_two_feature_description[]"
                                                    id="section_two_feature_description" class="form-control"
                                                    placeholder="{{trans('Description')}}"></textarea>
                                            </div>
                                        </div>
                                        @endif
                                        <div class="col-lg-12 add-new-section" id="add-new-section">

                                        </div>



                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Three')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input
                                                    value="{{isset($template_fr->section_three_title)?$template_fr->section_three_title:''}}"
                                                    type="text" name="section_three_title" class="form-control"
                                                    id="section_three_title" placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>


                                        <div class="col-lg-12">
                                            <h5>Gateway Features</h5>
                                        </div>

                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button"
                                                    class="btn btn-info btn-sm mt-2 sec-three-add-new-item float-right">Add
                                                    More +</button>
                                            </div>
                                        </div>

                                        @if (isset($template_fr->section_three_feature_items) &&
                                        $template_fr->section_three_feature_items != '[]')
                                        @php
                                        $section_three_feature_items =
                                        json_decode($template_fr->section_three_feature_items);
                                        $counter = 9099;
                                        @endphp
                                        @foreach ($section_three_feature_items as $sec_three_item)
                                        @php
                                        $counter ++;
                                        @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="title">{{trans('Title')}}</label>
                                                        <input type="text" name="section_three_feature_title[]"
                                                            value="{{isset($sec_three_item->sec_three_feature_title)?$sec_three_item->sec_three_feature_title:''}}"
                                                            class="form-control" id="first_title"
                                                            placeholder="{{trans('Enter Title')}}">
                                                    </div>
                                                </div>
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="profile">@lang('Icon')</label>
                                                        <div class="input-group">
                                                            <div class="custom-file">
                                                                <input name="section_three_feature_icon[]" type="file"
                                                                    class="custom-file-input" id="section_one_bg_image">
                                                                <input type="hidden"
                                                                    name="pre_section_three_feature_icon[]"
                                                                    value="{{isset($sec_three_item->sec_three_feature_icon)?$sec_three_item->sec_three_feature_icon:''}}">
                                                                <label class="custom-file-label"
                                                                    for="profile">@lang('admin.form.input.choose_file')</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button"
                                                            class="btn btn-danger btn-sm mt-4 sec_three_remove_btn"
                                                            data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>

                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input
                                                    value="{{isset($template_fr->section_three_feature_title)?$template_fr->section_three_feature_title:''}}"
                                                    type="text" name="section_three_feature_title[]"
                                                    class="form-control" id="first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="profile">@lang('Icon')</label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_three_feature_icon[]" type="file"
                                                            class="custom-file-input" id="section_one_bg_image">
                                                        <input type="hidden" name="pre_section_three_feature_icon[]"
                                                            value="{{isset($sec_three_item->sec_three_feature_icon)?$sec_three_item->sec_three_feature_icon:''}}">
                                                        <label class="custom-file-label"
                                                            for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        @endif
                                        <div class="col-lg-12 sec-three-add-new-section" id="sec-three-add-new-section">

                                        </div>



                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Four')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input
                                                    value="{{isset($template_fr->section_four_title)?$template_fr->section_four_title:''}}"
                                                    type="text" name="section_four_title" class="form-control"
                                                    id="section_four_title" placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span
                                                        class="text-danger">(@lang('admin.expecting_image_size'): 400px
                                                        by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_four_bg_image" type="file"
                                                            class="custom-file-input" id="profile">
                                                        <label class="custom-file-label"
                                                            for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_four_description" id="section_four_description"
                                                    class="form-control"
                                                    placeholder="{{trans('Description')}}">{{isset($template_fr->section_four_description)?$template_fr->section_four_description:''}}</textarea>
                                            </div>
                                        </div>


                                        <div class="col-lg-12">
                                            <h5>Add Features</h5>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button"
                                                    class="btn btn-info btn-sm mt-2 sec-four-add-new-item float-right">Add
                                                    More +</button>
                                            </div>
                                        </div>

                                        @if (isset($template_fr->section_four_features) &&
                                        $template_fr->section_four_features != '[]')
                                        @php
                                        $section_four_feature_items = json_decode($template_fr->section_four_features);
                                        $counter = 29099;
                                        @endphp
                                        @foreach ($section_four_feature_items as $sec_four_item)
                                        @php
                                        $counter ++;
                                        @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">

                                                <div class="col-lg-10">
                                                    <div class="form-group">
                                                        <label for="description">@lang('Description')</label>
                                                        <textarea name="section_four_feature_des[]"
                                                            id="section_four_feature" class="form-control"
                                                            placeholder="{{trans('Description')}}">{{isset($sec_four_item->section_four_feature_des)?$sec_four_item->section_four_feature_des:''}}</textarea>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button"
                                                            class="btn btn-danger btn-sm mt-4 sec_four_remove_btn"
                                                            data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>

                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_four_feature_des[]" id="section_four_feature"
                                                    class="form-control"
                                                    placeholder="{{trans('Description')}}">{{isset($sec_four_item->section_four_feature_des)?$sec_four_item->section_four_feature_des:''}}</textarea>
                                            </div>
                                        </div>

                                        @endif
                                        <div class="col-lg-12 sec-four-add-new-section" id="sec-four-add-new-section">

                                        </div>



                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Five')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="section_five_title">{{trans('admin.form.title')}}</label>
                                                <input
                                                    value="{{isset($template_fr->section_five_title)?$template_fr->section_five_title:''}}"
                                                    type="text" name="section_five_title" class="form-control"
                                                    id="section_five_title" placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span
                                                        class="text-danger">(@lang('admin.expecting_image_size'): 400px
                                                        by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_five_bg_image" type="file"
                                                            class="custom-file-input" id="profile">
                                                        <label class="custom-file-label"
                                                            for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="section_five_title">{{trans('Sub Title')}}</label>
                                                <input
                                                    value="{{isset($template_fr->section_five_sub_title)?$template_fr->section_five_sub_title:''}}"
                                                    type="text" name="section_five_sub_title" class="form-control"
                                                    id="section_five_sub_title" placeholder="{{trans('Sub Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="section_five_description" id="section_five_description"
                                                    class="form-control"
                                                    placeholder="{{trans('admin.page.description')}}">{{isset($template_fr->section_five_description)?$template_fr->section_five_description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_about')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="about_us_title">{{trans('admin.form.title')}}</label>
                                                <input
                                                    value="{{isset($template_fr->about_us_title)?$template_fr->about_us_title:''}}"
                                                    type="text" name="about_us_title" class="form-control"
                                                    id="about_us_title" placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span
                                                        class="text-danger">(@lang('admin.expecting_image_size'): 400px
                                                        by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="about_us_bg_image" type="file"
                                                            class="custom-file-input" id="profile">
                                                        <label class="custom-file-label"
                                                            for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="about_us_description" id="about_us_description"
                                                    class="form-control"
                                                    placeholder="{{trans('admin.page.description')}}">{{isset($template_fr->about_us_description)?$template_fr->about_us_description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_subscribe')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input
                                                    value="{{isset($template_fr->subscribe_title)?$template_fr->subscribe_title:''}}"
                                                    type="text" name="subscribe_title" class="form-control"
                                                    id="subscribe_title" placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_plan')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input
                                                    value="{{isset($template_fr->plan_title)?$template_fr->plan_title:''}}"
                                                    type="text" name="plan_title" class="form-control" id="plan_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Contact Us')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input
                                                    value="{{isset($template_fr->contact_us_title)?$template_fr->contact_us_title:''}}"
                                                    type="text" name="contact_us_title" class="form-control"
                                                    id="contact_us_title" placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section FAQ')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input
                                                    value="{{isset($template_fr->faq_title)?$template_fr->faq_title:''}}"
                                                    type="text" name="faq_title" class="form-control" id="faq_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary">@lang('admin.form.button.submit')</button>
                            </div>
                        </form>
                    </div>
                    <div class="tab-pane fade" id="pills-contact" role="tabpanel" aria-labelledby="pills-contact-tab">
                    <form method="post" role="form" id="planForm" action="{{route('admin.template.store')}}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="language" value="cn">
                        <div class="custom_body">
                            <div class="card-header">
                                <div class="card-title font-title">@lang('admin.section_banner')
                                    <i  data-toggle="tooltip" data-placement="right" class="fa fa-question-circle alert-tooltip"
                                        title="Admin can customize frontend template according to his needs."></i>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-lg-6">
                                        <div class="form-group">
                                            <label for="title">{{trans('admin.form.title')}}</label>
                                            <input value="{{isset($template_cn->title)?$template_cn->title:''}}" type="text" name="title" class="form-control" id="title"
                                                   placeholder="{{trans('admin.form.title')}}">
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="form-group">
                                            <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span> </label>
                                            <div class="input-group">
                                                <div class="custom-file">
                                                    <input name="bg_image" type="file" class="custom-file-input" id="profile">
                                                    <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-12">
                                        <div class="form-group">
                                            <label for="description">@lang('admin.page.description')</label>
                                            <textarea name="description" id="description" class="form-control"
                                                      placeholder="{{trans('admin.page.description')}}">{{isset($template_cn->description)?$template_cn->description:''}}</textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
     
                        <div class="custom_body">
                            <div class="card-header">
                                <div class="card-title font-title">@lang('Section Two')</div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-lg-6">
                                        <div class="form-group">
                                            <label for="title">{{trans('Title')}}</label>
                                            <input value="{{isset($template_cn->sec_two_first_title)?$template_cn->sec_two_first_title:''}}" type="text" name="sec_two_first_title" class="form-control" id="sec_two_first_title"
                                                   placeholder="{{trans('Enter Title')}}">
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="form-group">
                                            <label for="profile">@lang('admin.first_img') <span class="text-danger">(@lang('admin.expecting_image_size'): 100px by 100px)</span></label>
                                            <div class="input-group">
                                                <div class="custom-file">
                                                    <input name="section_two_bg_image" type="file" class="custom-file-input" id="section_one_bg_image">
                                                    <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-12">
                                        <div class="form-group">
                                            <label for="description">@lang('Description')</label>
                                            <textarea name="section_two_description" id="section_two_description" class="form-control"
                                                      placeholder="{{trans('Description')}}">{{isset($template_cn->section_two_description)?$template_cn->section_two_description:''}}</textarea>
                                        </div>
                                    </div>
                              
                                    <div class="col-lg-12">
                                        <h5>Features</h5>
                                    </div>
                                   
                                    <div class="col-lg-12">
                                        <div class="form-group">
                                            <button type="button" class="btn btn-info btn-sm mt-2 add-new-item float-right">Add More +</button>
                                        </div>
                                    </div>

                                    @if (isset($template_cn->section_two_feature_items) && $template_cn->section_two_feature_items != '[]')
                                    @php
                                        $sec_two_feature_items = json_decode($template_cn->section_two_feature_items);
                                    
                                       $counter = 909;
                                    @endphp
                                    @foreach ($sec_two_feature_items as $sec_two_item)
                                   @php
                                        $counter ++;
                                   @endphp
                                    <div class="col-lg-12">
                                        <div class="row align-items-center" id="form_column_{{$counter}}">
                                            <div class="col-lg-5">
                                                <div class="form-group">
                                                    <label for="title">{{trans('Title')}}</label>
                                                    <input type="text" name="section_two_feature_title[]" value="{{isset($sec_two_item->sec_two_feature_title)?$sec_two_item->sec_two_feature_title:''}}" class="form-control" id="first_title"
                                                        placeholder="{{trans('Enter Title')}}">
                                                </div>
                                            </div>
                                            <div class="col-lg-5">
                                                <div class="form-group">
                                                    <label for="profile">@lang('Icon')</label>
                                                    <div class="input-group">
                                                        <div class="custom-file">
                                                            <input name="section_two_feature_icon[]" type="file" class="custom-file-input"
                                                                id="section_one_bg_image">
                                                                <input type="hidden" name="pre_sec_two_feature_icon[]" value="{{isset($sec_two_item->sec_two_feature_icon)?$sec_two_item->sec_two_feature_icon:''}}">
                                                            <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-lg-2">
                                                <div class="form-group">
                                                    <button type="button" class="btn btn-danger btn-sm mt-4 remove_btn" data-id="{{$counter}}">X</button>
                                                </div>
                                            </div>
                                            <div class="col-lg-12">
                                                <div class="form-group">
                                                    <label for="description">@lang('Description')</label>
                                                    <textarea name="section_two_feature_description[]" id="section_two_feature_description" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($sec_two_item->sec_two_feature_des)?$sec_two_item->sec_two_feature_des:''}}</textarea>
                                                </div>
                                            </div>
                                        
                                        </div>
                                    </div>
                                    @endforeach
                                    @else
                                    <div class="col-lg-5">
                                        <div class="form-group">
                                            <label for="title">{{trans('Title')}}</label>
                                            <input type="text" name="section_two_feature_title[]" class="form-control" id="first_title"
                                                   placeholder="{{trans('Enter Title')}}">
                                        </div>
                                    </div>
                                    <div class="col-lg-5">
                                        <div class="form-group">
                                            <label for="profile">@lang('Icon')</label>
                                            <div class="input-group">
                                                <div class="custom-file">
                                                    <input name="section_two_feature_icon[]" type="file" class="custom-file-input" id="section_one_bg_image">
                                                    <input type="hidden" name="pre_section_two_feature_icon[]" value="">
                                                    <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                
                                    <div class="col-lg-12">
                                        <div class="form-group">
                                            <label for="description">@lang('Description')</label>
                                            <textarea name="section_two_feature_description[]" id="section_two_feature_description" class="form-control"
                                                      placeholder="{{trans('Description')}}"></textarea>
                                        </div>
                                    </div>
                                    @endif
                                    <div class="col-lg-12 add-new-section" id="add-new-section">

                                    </div>
                            
                             
                              
                                </div>
                            </div>
                        </div>
                        <div class="custom_body">
                            <div class="card-header">
                                <div class="card-title font-title">@lang('Section Three')</div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-lg-12">
                                        <div class="form-group">
                                            <label for="title">{{trans('Title')}}</label>
                                            <input value="{{isset($template_cn->section_three_title)?$template_cn->section_three_title:''}}" type="text" name="section_three_title" class="form-control" id="section_three_title"
                                                   placeholder="{{trans('Enter Title')}}">
                                        </div>
                                    </div>

                              
                                    <div class="col-lg-12">
                                        <h5>Gateway Features</h5>
                                    </div>
                                   
                                    <div class="col-lg-12">
                                        <div class="form-group">
                                            <button type="button" class="btn btn-info btn-sm mt-2 sec-three-add-new-item float-right">Add More +</button>
                                        </div>
                                    </div>

                                    @if (isset($template_cn->section_three_feature_items) && $template_cn->section_three_feature_items != '[]')
                                    @php
                                        $section_three_feature_items = json_decode($template_cn->section_three_feature_items);                                    
                                       $counter = 9099;
                                    @endphp
                                    @foreach ($section_three_feature_items as $sec_three_item)
                                   @php
                                        $counter ++;
                                   @endphp
                                    <div class="col-lg-12">
                                        <div class="row align-items-center" id="form_column_{{$counter}}">
                                            <div class="col-lg-5">
                                                <div class="form-group">
                                                    <label for="title">{{trans('Title')}}</label>
                                                    <input type="text" name="section_three_feature_title[]" value="{{isset($sec_three_item->sec_three_feature_title)?$sec_three_item->sec_three_feature_title:''}}" class="form-control" id="first_title"
                                                        placeholder="{{trans('Enter Title')}}">
                                                </div>
                                            </div>
                                            <div class="col-lg-5">
                                                <div class="form-group">
                                                    <label for="profile">@lang('Icon')</label>
                                                    <div class="input-group">
                                                        <div class="custom-file">
                                                            <input name="section_three_feature_icon[]" type="file" class="custom-file-input"
                                                                id="section_one_bg_image">
                                                                <input type="hidden" name="pre_section_three_feature_icon[]" value="{{isset($sec_three_item->sec_three_feature_icon)?$sec_three_item->sec_three_feature_icon:''}}">
                                                            <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-lg-2">
                                                <div class="form-group">
                                                    <button type="button" class="btn btn-danger btn-sm mt-4 sec_three_remove_btn" data-id="{{$counter}}">X</button>
                                                </div>
                                            </div>
                                        
                                        </div>
                                    </div>
                                    @endforeach
                                    @else
                                    <div class="col-lg-5">
                                        <div class="form-group">
                                            <label for="title">{{trans('Title')}}</label>
                                            <input value="{{isset($template_cn->section_three_feature_title)?$template_cn->section_three_feature_title:''}}" type="text" name="section_three_feature_title[]" class="form-control" id="first_title"
                                                   placeholder="{{trans('Enter Title')}}">
                                        </div>
                                    </div>
                                    <div class="col-lg-5">
                                        <div class="form-group">
                                            <label for="profile">@lang('Icon')</label>
                                            <div class="input-group">
                                                <div class="custom-file">
                                                    <input name="section_three_feature_icon[]" type="file" class="custom-file-input" id="section_one_bg_image">
                                                    <input type="hidden" name="pre_section_three_feature_icon[]" value="{{isset($sec_three_item->sec_three_feature_icon)?$sec_three_item->sec_three_feature_icon:''}}">
                                                    <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                
                                    @endif
                                    <div class="col-lg-12 sec-three-add-new-section" id="sec-three-add-new-section">

                                    </div>
                            
                             
                              
                                </div>
                            </div>
                        </div>
                        <div class="custom_body">
                            <div class="card-header">
                                <div class="card-title font-title">@lang('Section Four')</div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-lg-6">
                                        <div class="form-group">
                                            <label for="title">{{trans('Title')}}</label>
                                            <input value="{{isset($template_cn->section_four_title)?$template_cn->section_four_title:''}}" type="text" name="section_four_title" class="form-control" id="section_four_title"
                                                   placeholder="{{trans('Enter Title')}}">
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="form-group">
                                            <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                            <div class="input-group">
                                                <div class="custom-file">
                                                    <input name="section_four_bg_image" type="file" class="custom-file-input" id="profile">
                                                    <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-12">
                                        <div class="form-group">
                                            <label for="description">@lang('Description')</label>
                                            <textarea name="section_four_description" id="section_four_description" class="form-control"
                                                      placeholder="{{trans('Description')}}">{{isset($template_cn->section_four_description)?$template_cn->section_four_description:''}}</textarea>
                                        </div>
                                    </div>

                              
                                    <div class="col-lg-12">
                                        <h5>Add Features</h5>
                                    </div>
                                    <div class="col-lg-12">
                                        <div class="form-group">
                                            <button type="button" class="btn btn-info btn-sm mt-2 sec-four-add-new-item float-right">Add More +</button>
                                        </div>
                                    </div>
                                  
                                    @if (isset($template_cn->section_four_features) && $template_cn->section_four_features != '[]')
                                    @php
                                        $section_four_feature_items = json_decode($template_cn->section_four_features);                                 
                                       $counter = 29099;
                                    @endphp
                                    @foreach ($section_four_feature_items as $sec_four_item)
                                   @php
                                        $counter ++;
                                   @endphp
                                    <div class="col-lg-12">
                                        <div class="row align-items-center" id="form_column_{{$counter}}">
                                      
                                            <div class="col-lg-10">
                                                <div class="form-group">
                                                    <label for="description">@lang('Description')</label>
                                                    <textarea name="section_four_feature_des[]" id="section_four_feature" class="form-control"
                                                              placeholder="{{trans('Description')}}">{{isset($sec_four_item->section_four_feature_des)?$sec_four_item->section_four_feature_des:''}}</textarea>
                                                </div>
                                            </div>
                                            <div class="col-lg-2">
                                                <div class="form-group">
                                                    <button type="button" class="btn btn-danger btn-sm mt-4 sec_four_remove_btn" data-id="{{$counter}}">X</button>
                                                </div>
                                            </div>
                                        
                                        </div>
                                    </div>
                                    @endforeach
                                    @else
                                    <div class="col-lg-12">
                                        <div class="form-group">
                                            <label for="description">@lang('Description')</label>
                                            <textarea name="section_four_feature_des[]" id="section_four_feature" class="form-control"
                                                      placeholder="{{trans('Description')}}">{{isset($sec_four_item->section_four_feature_des)?$sec_four_item->section_four_feature_des:''}}</textarea>
                                        </div>
                                    </div>
                                
                                    @endif
                                    <div class="col-lg-12 sec-four-add-new-section" id="sec-four-add-new-section">

                                    </div>
                            
                             
                              
                                </div>
                            </div>
                        </div>
                        <div class="custom_body">
                            <div class="card-header">
                                <div class="card-title font-title">@lang('Section Five')</div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-lg-6">
                                        <div class="form-group">
                                            <label for="section_five_title">{{trans('admin.form.title')}}</label>
                                            <input value="{{isset($template_cn->section_five_title)?$template_cn->section_five_title:''}}" type="text" name="section_five_title" class="form-control" id="section_five_title"
                                                   placeholder="{{trans('admin.form.title')}}">
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="form-group">
                                            <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                            <div class="input-group">
                                                <div class="custom-file">
                                                    <input name="section_five_bg_image" type="file" class="custom-file-input" id="profile">
                                                    <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-12">
                                        <div class="form-group">
                                            <label for="section_five_title">{{trans('Sub Title')}}</label>
                                            <input value="{{isset($template_cn->section_five_sub_title)?$template_cn->section_five_sub_title:''}}" type="text" name="section_five_sub_title" class="form-control" id="section_five_sub_title"
                                                   placeholder="{{trans('Sub Title')}}">
                                        </div>
                                    </div>
                                    <div class="col-lg-12">
                                        <div class="form-group">
                                            <label for="description">@lang('admin.page.description')</label>
                                            <textarea name="section_five_description" id="section_five_description" class="form-control"
                                                      placeholder="{{trans('admin.page.description')}}">{{isset($template_cn->section_five_description)?$template_cn->section_five_description:''}}</textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="custom_body">
                            <div class="card-header">
                                <div class="card-title font-title">@lang('admin.section_about')</div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-lg-6">
                                        <div class="form-group">
                                            <label for="about_us_title">{{trans('admin.form.title')}}</label>
                                            <input value="{{isset($template_cn->about_us_title)?$template_cn->about_us_title:''}}" type="text" name="about_us_title" class="form-control" id="about_us_title"
                                                   placeholder="{{trans('admin.form.title')}}">
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="form-group">
                                            <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                            <div class="input-group">
                                                <div class="custom-file">
                                                    <input name="about_us_bg_image" type="file" class="custom-file-input" id="profile">
                                                    <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-12">
                                        <div class="form-group">
                                            <label for="description">@lang('admin.page.description')</label>
                                            <textarea name="about_us_description" id="about_us_description" class="form-control"
                                                      placeholder="{{trans('admin.page.description')}}">{{isset($template_cn->about_us_description)?$template_cn->about_us_description:''}}</textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="custom_body">
                            <div class="card-header">
                                <div class="card-title font-title">@lang('admin.section_subscribe')</div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-lg-12">
                                        <div class="form-group">
                                            <label for="title">{{trans('admin.form.title')}}</label>
                                            <input value="{{isset($template_cn->subscribe_title)?$template_cn->subscribe_title:''}}" type="text" name="subscribe_title" class="form-control" id="subscribe_title"
                                                   placeholder="{{trans('admin.form.title')}}">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="custom_body">
                            <div class="card-header">
                                <div class="card-title font-title">@lang('admin.section_plan')</div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-lg-12">
                                        <div class="form-group">
                                            <label for="title">{{trans('admin.form.title')}}</label>
                                            <input value="{{isset($template_cn->plan_title)?$template_cn->plan_title:''}}" type="text" name="plan_title" class="form-control" id="plan_title"
                                                   placeholder="{{trans('admin.form.title')}}">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="custom_body">
                            <div class="card-header">
                                <div class="card-title font-title">@lang('Contact Us')</div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-lg-12">
                                        <div class="form-group">
                                            <label for="title">{{trans('admin.form.title')}}</label>
                                            <input value="{{isset($template_cn->contact_us_title)?$template_cn->contact_us_title:''}}" type="text" name="contact_us_title" class="form-control" id="contact_us_title"
                                                   placeholder="{{trans('admin.form.title')}}">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="custom_body">
                            <div class="card-header">
                                <div class="card-title font-title">@lang('Section FAQ')</div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-lg-12">
                                        <div class="form-group">
                                            <label for="title">{{trans('admin.form.title')}}</label>
                                            <input value="{{isset($template_cn->faq_title)?$template_cn->faq_title:''}}" type="text" name="faq_title" class="form-control" id="faq_title"
                                                   placeholder="{{trans('admin.form.title')}}">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary">@lang('admin.form.button.submit')</button>
                        </div>
                    </form>
                    </div>
                    <div class="tab-pane fade" id="pills-Arabic" role="tabpanel" aria-labelledby="pills-Arabic-tab">
                        <form method="post" role="form" id="planForm" action="{{route('admin.template.store')}}" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="language" value="ar">
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_banner')
                                        <i  data-toggle="tooltip" data-placement="right" class="fa fa-question-circle alert-tooltip"
                                            title="Admin can customize frontend template according to his needs."></i>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_ar->title)?$template_ar->title:''}}" type="text" name="title" class="form-control" id="title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span> </label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="description" id="description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_ar->description)?$template_ar->description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
        
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Two')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_ar->sec_two_first_title)?$template_ar->sec_two_first_title:''}}" type="text" name="sec_two_first_title" class="form-control" id="sec_two_first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.first_img') <span class="text-danger">(@lang('admin.expecting_image_size'): 100px by 100px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_two_bg_image" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_two_description" id="section_two_description" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($template_ar->section_two_description)?$template_ar->section_two_description:''}}</textarea>
                                            </div>
                                        </div>
                                
                                        <div class="col-lg-12">
                                            <h5>Features</h5>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>

                                        @if (isset($template_ar->section_two_feature_items) && $template_ar->section_two_feature_items != '[]')
                                        @php
                                            $sec_two_feature_items = json_decode($template_ar->section_two_feature_items);
                                        
                                        $counter = 909;
                                        @endphp
                                        @foreach ($sec_two_feature_items as $sec_two_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="title">{{trans('Title')}}</label>
                                                        <input type="text" name="section_two_feature_title[]" value="{{isset($sec_two_item->sec_two_feature_title)?$sec_two_item->sec_two_feature_title:''}}" class="form-control" id="first_title"
                                                            placeholder="{{trans('Enter Title')}}">
                                                    </div>
                                                </div>
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="profile">@lang('Icon')</label>
                                                        <div class="input-group">
                                                            <div class="custom-file">
                                                                <input name="section_two_feature_icon[]" type="file" class="custom-file-input"
                                                                    id="section_one_bg_image">
                                                                    <input type="hidden" name="pre_sec_two_feature_icon[]" value="{{isset($sec_two_item->sec_two_feature_icon)?$sec_two_item->sec_two_feature_icon:''}}">
                                                                <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                                <div class="col-lg-12">
                                                    <div class="form-group">
                                                        <label for="description">@lang('Description')</label>
                                                        <textarea name="section_two_feature_description[]" id="section_two_feature_description" class="form-control"
                                                            placeholder="{{trans('Description')}}">{{isset($sec_two_item->sec_two_feature_des)?$sec_two_item->sec_two_feature_des:''}}</textarea>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input type="text" name="section_two_feature_title[]" class="form-control" id="first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="profile">@lang('Icon')</label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_two_feature_icon[]" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <input type="hidden" name="pre_section_two_feature_icon[]" value="">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_two_feature_description[]" id="section_two_feature_description" class="form-control"
                                                        placeholder="{{trans('Description')}}"></textarea>
                                            </div>
                                        </div>
                                        @endif
                                        <div class="col-lg-12 add-new-section" id="add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Three')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_ar->section_three_title)?$template_ar->section_three_title:''}}" type="text" name="section_three_title" class="form-control" id="section_three_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>

                                
                                        <div class="col-lg-12">
                                            <h5>Gateway Features</h5>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 sec-three-add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>

                                        @if (isset($template_ar->section_three_feature_items) && $template_ar->section_three_feature_items != '[]')
                                        @php
                                            $section_three_feature_items = json_decode($template_ar->section_three_feature_items);                                    
                                        $counter = 9099;
                                        @endphp
                                        @foreach ($section_three_feature_items as $sec_three_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="title">{{trans('Title')}}</label>
                                                        <input type="text" name="section_three_feature_title[]" value="{{isset($sec_three_item->sec_three_feature_title)?$sec_three_item->sec_three_feature_title:''}}" class="form-control" id="first_title"
                                                            placeholder="{{trans('Enter Title')}}">
                                                    </div>
                                                </div>
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="profile">@lang('Icon')</label>
                                                        <div class="input-group">
                                                            <div class="custom-file">
                                                                <input name="section_three_feature_icon[]" type="file" class="custom-file-input"
                                                                    id="section_one_bg_image">
                                                                    <input type="hidden" name="pre_section_three_feature_icon[]" value="{{isset($sec_three_item->sec_three_feature_icon)?$sec_three_item->sec_three_feature_icon:''}}">
                                                                <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 sec_three_remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_ar->section_three_feature_title)?$template_ar->section_three_feature_title:''}}" type="text" name="section_three_feature_title[]" class="form-control" id="first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="profile">@lang('Icon')</label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_three_feature_icon[]" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <input type="hidden" name="pre_section_three_feature_icon[]" value="{{isset($sec_three_item->sec_three_feature_icon)?$sec_three_item->sec_three_feature_icon:''}}">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    
                                        @endif
                                        <div class="col-lg-12 sec-three-add-new-section" id="sec-three-add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Four')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_ar->section_four_title)?$template_ar->section_four_title:''}}" type="text" name="section_four_title" class="form-control" id="section_four_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_four_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_four_description" id="section_four_description" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($template_ar->section_four_description)?$template_ar->section_four_description:''}}</textarea>
                                            </div>
                                        </div>

                                
                                        <div class="col-lg-12">
                                            <h5>Add Features</h5>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 sec-four-add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>
                                    
                                        @if (isset($template_ar->section_four_features) && $template_ar->section_four_features != '[]')
                                        @php
                                            $section_four_feature_items = json_decode($template_ar->section_four_features);                                 
                                        $counter = 29099;
                                        @endphp
                                        @foreach ($section_four_feature_items as $sec_four_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                        
                                                <div class="col-lg-10">
                                                    <div class="form-group">
                                                        <label for="description">@lang('Description')</label>
                                                        <textarea name="section_four_feature_des[]" id="section_four_feature" class="form-control"
                                                                placeholder="{{trans('Description')}}">{{isset($sec_four_item->section_four_feature_des)?$sec_four_item->section_four_feature_des:''}}</textarea>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 sec_four_remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_four_feature_des[]" id="section_four_feature" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($sec_four_item->section_four_feature_des)?$sec_four_item->section_four_feature_des:''}}</textarea>
                                            </div>
                                        </div>
                                    
                                        @endif
                                        <div class="col-lg-12 sec-four-add-new-section" id="sec-four-add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Five')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="section_five_title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_ar->section_five_title)?$template_ar->section_five_title:''}}" type="text" name="section_five_title" class="form-control" id="section_five_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_five_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="section_five_title">{{trans('Sub Title')}}</label>
                                                <input value="{{isset($template_ar->section_five_sub_title)?$template_ar->section_five_sub_title:''}}" type="text" name="section_five_sub_title" class="form-control" id="section_five_sub_title"
                                                    placeholder="{{trans('Sub Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="section_five_description" id="section_five_description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_ar->section_five_description)?$template_ar->section_five_description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_about')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="about_us_title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_ar->about_us_title)?$template_ar->about_us_title:''}}" type="text" name="about_us_title" class="form-control" id="about_us_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="about_us_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="about_us_description" id="about_us_description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_ar->about_us_description)?$template_ar->about_us_description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_subscribe')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_ar->subscribe_title)?$template_ar->subscribe_title:''}}" type="text" name="subscribe_title" class="form-control" id="subscribe_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_plan')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_ar->plan_title)?$template_ar->plan_title:''}}" type="text" name="plan_title" class="form-control" id="plan_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Contact Us')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_ar->contact_us_title)?$template_ar->contact_us_title:''}}" type="text" name="contact_us_title" class="form-control" id="contact_us_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section FAQ')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_ar->faq_title)?$template_ar->faq_title:''}}" type="text" name="faq_title" class="form-control" id="faq_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary">@lang('admin.form.button.submit')</button>
                            </div>
                        </form>
                    </div>
                    <div class="tab-pane fade" id="pills-german" role="tabpanel" aria-labelledby="pills-german-tab">
                        <form method="post" role="form" id="planForm" action="{{route('admin.template.store')}}" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="language" value="gr">
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_banner')
                                        <i  data-toggle="tooltip" data-placement="right" class="fa fa-question-circle alert-tooltip"
                                            title="Admin can customize frontend template according to his needs."></i>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_gr->title)?$template_gr->title:''}}" type="text" name="title" class="form-control" id="title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span> </label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="description" id="description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_gr->description)?$template_gr->description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
        
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Two')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_gr->sec_two_first_title)?$template_gr->sec_two_first_title:''}}" type="text" name="sec_two_first_title" class="form-control" id="sec_two_first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.first_img') <span class="text-danger">(@lang('admin.expecting_image_size'): 100px by 100px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_two_bg_image" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_two_description" id="section_two_description" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($template_gr->section_two_description)?$template_gr->section_two_description:''}}</textarea>
                                            </div>
                                        </div>
                                
                                        <div class="col-lg-12">
                                            <h5>Features</h5>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>

                                        @if (isset($template_gr->section_two_feature_items) && $template_gr->section_two_feature_items != '[]')
                                        @php
                                            $sec_two_feature_items = json_decode($template_gr->section_two_feature_items);
                                        
                                        $counter = 909;
                                        @endphp
                                        @foreach ($sec_two_feature_items as $sec_two_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="title">{{trans('Title')}}</label>
                                                        <input type="text" name="section_two_feature_title[]" value="{{isset($sec_two_item->sec_two_feature_title)?$sec_two_item->sec_two_feature_title:''}}" class="form-control" id="first_title"
                                                            placeholder="{{trans('Enter Title')}}">
                                                    </div>
                                                </div>
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="profile">@lang('Icon')</label>
                                                        <div class="input-group">
                                                            <div class="custom-file">
                                                                <input name="section_two_feature_icon[]" type="file" class="custom-file-input"
                                                                    id="section_one_bg_image">
                                                                    <input type="hidden" name="pre_sec_two_feature_icon[]" value="{{isset($sec_two_item->sec_two_feature_icon)?$sec_two_item->sec_two_feature_icon:''}}">
                                                                <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                                <div class="col-lg-12">
                                                    <div class="form-group">
                                                        <label for="description">@lang('Description')</label>
                                                        <textarea name="section_two_feature_description[]" id="section_two_feature_description" class="form-control"
                                                            placeholder="{{trans('Description')}}">{{isset($sec_two_item->sec_two_feature_des)?$sec_two_item->sec_two_feature_des:''}}</textarea>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input type="text" name="section_two_feature_title[]" class="form-control" id="first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="profile">@lang('Icon')</label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_two_feature_icon[]" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <input type="hidden" name="pre_section_two_feature_icon[]" value="">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_two_feature_description[]" id="section_two_feature_description" class="form-control"
                                                        placeholder="{{trans('Description')}}"></textarea>
                                            </div>
                                        </div>
                                        @endif
                                        <div class="col-lg-12 add-new-section" id="add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Three')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_gr->section_three_title)?$template_gr->section_three_title:''}}" type="text" name="section_three_title" class="form-control" id="section_three_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>

                                
                                        <div class="col-lg-12">
                                            <h5>Gateway Features</h5>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 sec-three-add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>

                                        @if (isset($template_gr->section_three_feature_items) && $template_gr->section_three_feature_items != '[]')
                                        @php
                                            $section_three_feature_items = json_decode($template_gr->section_three_feature_items);                                    
                                        $counter = 9099;
                                        @endphp
                                        @foreach ($section_three_feature_items as $sec_three_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="title">{{trans('Title')}}</label>
                                                        <input type="text" name="section_three_feature_title[]" value="{{isset($sec_three_item->sec_three_feature_title)?$sec_three_item->sec_three_feature_title:''}}" class="form-control" id="first_title"
                                                            placeholder="{{trans('Enter Title')}}">
                                                    </div>
                                                </div>
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="profile">@lang('Icon')</label>
                                                        <div class="input-group">
                                                            <div class="custom-file">
                                                                <input name="section_three_feature_icon[]" type="file" class="custom-file-input"
                                                                    id="section_one_bg_image">
                                                                    <input type="hidden" name="pre_section_three_feature_icon[]" value="{{isset($sec_three_item->sec_three_feature_icon)?$sec_three_item->sec_three_feature_icon:''}}">
                                                                <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 sec_three_remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_gr->section_three_feature_title)?$template_gr->section_three_feature_title:''}}" type="text" name="section_three_feature_title[]" class="form-control" id="first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="profile">@lang('Icon')</label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_three_feature_icon[]" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <input type="hidden" name="pre_section_three_feature_icon[]" value="{{isset($sec_three_item->sec_three_feature_icon)?$sec_three_item->sec_three_feature_icon:''}}">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    
                                        @endif
                                        <div class="col-lg-12 sec-three-add-new-section" id="sec-three-add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Four')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_gr->section_four_title)?$template_gr->section_four_title:''}}" type="text" name="section_four_title" class="form-control" id="section_four_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_four_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_four_description" id="section_four_description" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($template_gr->section_four_description)?$template_gr->section_four_description:''}}</textarea>
                                            </div>
                                        </div>

                                
                                        <div class="col-lg-12">
                                            <h5>Add Features</h5>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 sec-four-add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>
                                    
                                        @if (isset($template_gr->section_four_features) && $template_gr->section_four_features != '[]')
                                        @php
                                            $section_four_feature_items = json_decode($template_gr->section_four_features);                                 
                                        $counter = 29099;
                                        @endphp
                                        @foreach ($section_four_feature_items as $sec_four_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                        
                                                <div class="col-lg-10">
                                                    <div class="form-group">
                                                        <label for="description">@lang('Description')</label>
                                                        <textarea name="section_four_feature_des[]" id="section_four_feature" class="form-control"
                                                                placeholder="{{trans('Description')}}">{{isset($sec_four_item->section_four_feature_des)?$sec_four_item->section_four_feature_des:''}}</textarea>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 sec_four_remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_four_feature_des[]" id="section_four_feature" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($sec_four_item->section_four_feature_des)?$sec_four_item->section_four_feature_des:''}}</textarea>
                                            </div>
                                        </div>
                                    
                                        @endif
                                        <div class="col-lg-12 sec-four-add-new-section" id="sec-four-add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Five')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="section_five_title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_gr->section_five_title)?$template_gr->section_five_title:''}}" type="text" name="section_five_title" class="form-control" id="section_five_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_five_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="section_five_title">{{trans('Sub Title')}}</label>
                                                <input value="{{isset($template_gr->section_five_sub_title)?$template_gr->section_five_sub_title:''}}" type="text" name="section_five_sub_title" class="form-control" id="section_five_sub_title"
                                                    placeholder="{{trans('Sub Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="section_five_description" id="section_five_description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_gr->section_five_description)?$template_gr->section_five_description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_about')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="about_us_title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_gr->about_us_title)?$template_gr->about_us_title:''}}" type="text" name="about_us_title" class="form-control" id="about_us_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="about_us_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="about_us_description" id="about_us_description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_gr->about_us_description)?$template_gr->about_us_description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_subscribe')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_gr->subscribe_title)?$template_gr->subscribe_title:''}}" type="text" name="subscribe_title" class="form-control" id="subscribe_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_plan')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_gr->plan_title)?$template_gr->plan_title:''}}" type="text" name="plan_title" class="form-control" id="plan_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Contact Us')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_gr->contact_us_title)?$template_gr->contact_us_title:''}}" type="text" name="contact_us_title" class="form-control" id="contact_us_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section FAQ')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_gr->faq_title)?$template_gr->faq_title:''}}" type="text" name="faq_title" class="form-control" id="faq_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary">@lang('admin.form.button.submit')</button>
                            </div>
                        </form>
                    </div>
                    <div class="tab-pane fade" id="pills-hindi" role="tabpanel" aria-labelledby="pills-hindi-tab">
                        <form method="post" role="form" id="planForm" action="{{route('admin.template.store')}}" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="language" value="hi">
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_banner')
                                        <i  data-toggle="tooltip" data-placement="right" class="fa fa-question-circle alert-tooltip"
                                            title="Admin can customize frontend template according to his needs."></i>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_hi->title)?$template_hi->title:''}}" type="text" name="title" class="form-control" id="title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span> </label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="description" id="description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_hi->description)?$template_hi->description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
        
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Two')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_hi->sec_two_first_title)?$template_hi->sec_two_first_title:''}}" type="text" name="sec_two_first_title" class="form-control" id="sec_two_first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.first_img') <span class="text-danger">(@lang('admin.expecting_image_size'): 100px by 100px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_two_bg_image" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_two_description" id="section_two_description" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($template_hi->section_two_description)?$template_hi->section_two_description:''}}</textarea>
                                            </div>
                                        </div>
                                
                                        <div class="col-lg-12">
                                            <h5>Features</h5>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>

                                        @if (isset($template_hi->section_two_feature_items) && $template_hi->section_two_feature_items != '[]')
                                        @php
                                            $sec_two_feature_items = json_decode($template_hi->section_two_feature_items);
                                        
                                        $counter = 909;
                                        @endphp
                                        @foreach ($sec_two_feature_items as $sec_two_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="title">{{trans('Title')}}</label>
                                                        <input type="text" name="section_two_feature_title[]" value="{{isset($sec_two_item->sec_two_feature_title)?$sec_two_item->sec_two_feature_title:''}}" class="form-control" id="first_title"
                                                            placeholder="{{trans('Enter Title')}}">
                                                    </div>
                                                </div>
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="profile">@lang('Icon')</label>
                                                        <div class="input-group">
                                                            <div class="custom-file">
                                                                <input name="section_two_feature_icon[]" type="file" class="custom-file-input"
                                                                    id="section_one_bg_image">
                                                                    <input type="hidden" name="pre_sec_two_feature_icon[]" value="{{isset($sec_two_item->sec_two_feature_icon)?$sec_two_item->sec_two_feature_icon:''}}">
                                                                <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                                <div class="col-lg-12">
                                                    <div class="form-group">
                                                        <label for="description">@lang('Description')</label>
                                                        <textarea name="section_two_feature_description[]" id="section_two_feature_description" class="form-control"
                                                            placeholder="{{trans('Description')}}">{{isset($sec_two_item->sec_two_feature_des)?$sec_two_item->sec_two_feature_des:''}}</textarea>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input type="text" name="section_two_feature_title[]" class="form-control" id="first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="profile">@lang('Icon')</label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_two_feature_icon[]" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <input type="hidden" name="pre_section_two_feature_icon[]" value="">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_two_feature_description[]" id="section_two_feature_description" class="form-control"
                                                        placeholder="{{trans('Description')}}"></textarea>
                                            </div>
                                        </div>
                                        @endif
                                        <div class="col-lg-12 add-new-section" id="add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Three')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_hi->section_three_title)?$template_hi->section_three_title:''}}" type="text" name="section_three_title" class="form-control" id="section_three_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>

                                
                                        <div class="col-lg-12">
                                            <h5>Gateway Features</h5>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 sec-three-add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>

                                        @if (isset($template_hi->section_three_feature_items) && $template_hi->section_three_feature_items != '[]')
                                        @php
                                            $section_three_feature_items = json_decode($template_hi->section_three_feature_items);                                    
                                        $counter = 9099;
                                        @endphp
                                        @foreach ($section_three_feature_items as $sec_three_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="title">{{trans('Title')}}</label>
                                                        <input type="text" name="section_three_feature_title[]" value="{{isset($sec_three_item->sec_three_feature_title)?$sec_three_item->sec_three_feature_title:''}}" class="form-control" id="first_title"
                                                            placeholder="{{trans('Enter Title')}}">
                                                    </div>
                                                </div>
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="profile">@lang('Icon')</label>
                                                        <div class="input-group">
                                                            <div class="custom-file">
                                                                <input name="section_three_feature_icon[]" type="file" class="custom-file-input"
                                                                    id="section_one_bg_image">
                                                                    <input type="hidden" name="pre_section_three_feature_icon[]" value="{{isset($sec_three_item->sec_three_feature_icon)?$sec_three_item->sec_three_feature_icon:''}}">
                                                                <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 sec_three_remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_hi->section_three_feature_title)?$template_hi->section_three_feature_title:''}}" type="text" name="section_three_feature_title[]" class="form-control" id="first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="profile">@lang('Icon')</label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_three_feature_icon[]" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <input type="hidden" name="pre_section_three_feature_icon[]" value="{{isset($sec_three_item->sec_three_feature_icon)?$sec_three_item->sec_three_feature_icon:''}}">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    
                                        @endif
                                        <div class="col-lg-12 sec-three-add-new-section" id="sec-three-add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Four')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_hi->section_four_title)?$template_hi->section_four_title:''}}" type="text" name="section_four_title" class="form-control" id="section_four_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_four_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_four_description" id="section_four_description" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($template_hi->section_four_description)?$template_hi->section_four_description:''}}</textarea>
                                            </div>
                                        </div>

                                
                                        <div class="col-lg-12">
                                            <h5>Add Features</h5>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 sec-four-add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>
                                    
                                        @if (isset($template_hi->section_four_features) && $template_hi->section_four_features != '[]')
                                        @php
                                            $section_four_feature_items = json_decode($template_hi->section_four_features);                                 
                                        $counter = 29099;
                                        @endphp
                                        @foreach ($section_four_feature_items as $sec_four_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                        
                                                <div class="col-lg-10">
                                                    <div class="form-group">
                                                        <label for="description">@lang('Description')</label>
                                                        <textarea name="section_four_feature_des[]" id="section_four_feature" class="form-control"
                                                                placeholder="{{trans('Description')}}">{{isset($sec_four_item->section_four_feature_des)?$sec_four_item->section_four_feature_des:''}}</textarea>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 sec_four_remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_four_feature_des[]" id="section_four_feature" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($sec_four_item->section_four_feature_des)?$sec_four_item->section_four_feature_des:''}}</textarea>
                                            </div>
                                        </div>
                                    
                                        @endif
                                        <div class="col-lg-12 sec-four-add-new-section" id="sec-four-add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Five')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="section_five_title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_hi->section_five_title)?$template_hi->section_five_title:''}}" type="text" name="section_five_title" class="form-control" id="section_five_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_five_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="section_five_title">{{trans('Sub Title')}}</label>
                                                <input value="{{isset($template_hi->section_five_sub_title)?$template_hi->section_five_sub_title:''}}" type="text" name="section_five_sub_title" class="form-control" id="section_five_sub_title"
                                                    placeholder="{{trans('Sub Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="section_five_description" id="section_five_description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_hi->section_five_description)?$template_hi->section_five_description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_about')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="about_us_title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_hi->about_us_title)?$template_hi->about_us_title:''}}" type="text" name="about_us_title" class="form-control" id="about_us_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="about_us_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="about_us_description" id="about_us_description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_hi->about_us_description)?$template_hi->about_us_description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_subscribe')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_hi->subscribe_title)?$template_hi->subscribe_title:''}}" type="text" name="subscribe_title" class="form-control" id="subscribe_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_plan')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_hi->plan_title)?$template_hi->plan_title:''}}" type="text" name="plan_title" class="form-control" id="plan_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Contact Us')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_hi->contact_us_title)?$template_hi->contact_us_title:''}}" type="text" name="contact_us_title" class="form-control" id="contact_us_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section FAQ')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_hi->faq_title)?$template_hi->faq_title:''}}" type="text" name="faq_title" class="form-control" id="faq_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary">@lang('admin.form.button.submit')</button>
                            </div>
                        </form>
                    </div>
                    <div class="tab-pane fade" id="pills-italian" role="tabpanel" aria-labelledby="pills-italian-tab">
                        <form method="post" role="form" id="planForm" action="{{route('admin.template.store')}}" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="language" value="it">
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_banner')
                                        <i  data-toggle="tooltip" data-placement="right" class="fa fa-question-circle alert-tooltip"
                                            title="Admin can customize frontend template according to his needs."></i>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_it->title)?$template_it->title:''}}" type="text" name="title" class="form-control" id="title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span> </label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="description" id="description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_it->description)?$template_it->description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
        
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Two')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_it->sec_two_first_title)?$template_it->sec_two_first_title:''}}" type="text" name="sec_two_first_title" class="form-control" id="sec_two_first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.first_img') <span class="text-danger">(@lang('admin.expecting_image_size'): 100px by 100px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_two_bg_image" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_two_description" id="section_two_description" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($template_it->section_two_description)?$template_it->section_two_description:''}}</textarea>
                                            </div>
                                        </div>
                                
                                        <div class="col-lg-12">
                                            <h5>Features</h5>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>

                                        @if (isset($template_it->section_two_feature_items) && $template_it->section_two_feature_items != '[]')
                                        @php
                                            $sec_two_feature_items = json_decode($template_it->section_two_feature_items);
                                        
                                        $counter = 909;
                                        @endphp
                                        @foreach ($sec_two_feature_items as $sec_two_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="title">{{trans('Title')}}</label>
                                                        <input type="text" name="section_two_feature_title[]" value="{{isset($sec_two_item->sec_two_feature_title)?$sec_two_item->sec_two_feature_title:''}}" class="form-control" id="first_title"
                                                            placeholder="{{trans('Enter Title')}}">
                                                    </div>
                                                </div>
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="profile">@lang('Icon')</label>
                                                        <div class="input-group">
                                                            <div class="custom-file">
                                                                <input name="section_two_feature_icon[]" type="file" class="custom-file-input"
                                                                    id="section_one_bg_image">
                                                                    <input type="hidden" name="pre_sec_two_feature_icon[]" value="{{isset($sec_two_item->sec_two_feature_icon)?$sec_two_item->sec_two_feature_icon:''}}">
                                                                <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                                <div class="col-lg-12">
                                                    <div class="form-group">
                                                        <label for="description">@lang('Description')</label>
                                                        <textarea name="section_two_feature_description[]" id="section_two_feature_description" class="form-control"
                                                            placeholder="{{trans('Description')}}">{{isset($sec_two_item->sec_two_feature_des)?$sec_two_item->sec_two_feature_des:''}}</textarea>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input type="text" name="section_two_feature_title[]" class="form-control" id="first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="profile">@lang('Icon')</label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_two_feature_icon[]" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <input type="hidden" name="pre_section_two_feature_icon[]" value="">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_two_feature_description[]" id="section_two_feature_description" class="form-control"
                                                        placeholder="{{trans('Description')}}"></textarea>
                                            </div>
                                        </div>
                                        @endif
                                        <div class="col-lg-12 add-new-section" id="add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Three')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_it->section_three_title)?$template_it->section_three_title:''}}" type="text" name="section_three_title" class="form-control" id="section_three_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>

                                
                                        <div class="col-lg-12">
                                            <h5>Gateway Features</h5>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 sec-three-add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>

                                        @if (isset($template_it->section_three_feature_items) && $template_it->section_three_feature_items != '[]')
                                        @php
                                            $section_three_feature_items = json_decode($template_it->section_three_feature_items);                                    
                                        $counter = 9099;
                                        @endphp
                                        @foreach ($section_three_feature_items as $sec_three_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="title">{{trans('Title')}}</label>
                                                        <input type="text" name="section_three_feature_title[]" value="{{isset($sec_three_item->sec_three_feature_title)?$sec_three_item->sec_three_feature_title:''}}" class="form-control" id="first_title"
                                                            placeholder="{{trans('Enter Title')}}">
                                                    </div>
                                                </div>
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="profile">@lang('Icon')</label>
                                                        <div class="input-group">
                                                            <div class="custom-file">
                                                                <input name="section_three_feature_icon[]" type="file" class="custom-file-input"
                                                                    id="section_one_bg_image">
                                                                    <input type="hidden" name="pre_section_three_feature_icon[]" value="{{isset($sec_three_item->sec_three_feature_icon)?$sec_three_item->sec_three_feature_icon:''}}">
                                                                <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 sec_three_remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_it->section_three_feature_title)?$template_it->section_three_feature_title:''}}" type="text" name="section_three_feature_title[]" class="form-control" id="first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="profile">@lang('Icon')</label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_three_feature_icon[]" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <input type="hidden" name="pre_section_three_feature_icon[]" value="{{isset($sec_three_item->sec_three_feature_icon)?$sec_three_item->sec_three_feature_icon:''}}">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    
                                        @endif
                                        <div class="col-lg-12 sec-three-add-new-section" id="sec-three-add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Four')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_it->section_four_title)?$template_it->section_four_title:''}}" type="text" name="section_four_title" class="form-control" id="section_four_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_four_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_four_description" id="section_four_description" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($template_it->section_four_description)?$template_it->section_four_description:''}}</textarea>
                                            </div>
                                        </div>

                                
                                        <div class="col-lg-12">
                                            <h5>Add Features</h5>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 sec-four-add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>
                                    
                                        @if (isset($template_it->section_four_features) && $template_it->section_four_features != '[]')
                                        @php
                                            $section_four_feature_items = json_decode($template_it->section_four_features);                                 
                                        $counter = 29099;
                                        @endphp
                                        @foreach ($section_four_feature_items as $sec_four_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                        
                                                <div class="col-lg-10">
                                                    <div class="form-group">
                                                        <label for="description">@lang('Description')</label>
                                                        <textarea name="section_four_feature_des[]" id="section_four_feature" class="form-control"
                                                                placeholder="{{trans('Description')}}">{{isset($sec_four_item->section_four_feature_des)?$sec_four_item->section_four_feature_des:''}}</textarea>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 sec_four_remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_four_feature_des[]" id="section_four_feature" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($sec_four_item->section_four_feature_des)?$sec_four_item->section_four_feature_des:''}}</textarea>
                                            </div>
                                        </div>
                                    
                                        @endif
                                        <div class="col-lg-12 sec-four-add-new-section" id="sec-four-add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Five')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="section_five_title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_it->section_five_title)?$template_it->section_five_title:''}}" type="text" name="section_five_title" class="form-control" id="section_five_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_five_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="section_five_title">{{trans('Sub Title')}}</label>
                                                <input value="{{isset($template_it->section_five_sub_title)?$template_it->section_five_sub_title:''}}" type="text" name="section_five_sub_title" class="form-control" id="section_five_sub_title"
                                                    placeholder="{{trans('Sub Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="section_five_description" id="section_five_description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_it->section_five_description)?$template_it->section_five_description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_about')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="about_us_title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_it->about_us_title)?$template_it->about_us_title:''}}" type="text" name="about_us_title" class="form-control" id="about_us_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="about_us_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="about_us_description" id="about_us_description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_it->about_us_description)?$template_it->about_us_description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_subscribe')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_it->subscribe_title)?$template_it->subscribe_title:''}}" type="text" name="subscribe_title" class="form-control" id="subscribe_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_plan')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_it->plan_title)?$template_it->plan_title:''}}" type="text" name="plan_title" class="form-control" id="plan_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Contact Us')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_it->contact_us_title)?$template_it->contact_us_title:''}}" type="text" name="contact_us_title" class="form-control" id="contact_us_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section FAQ')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_it->faq_title)?$template_it->faq_title:''}}" type="text" name="faq_title" class="form-control" id="faq_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary">@lang('admin.form.button.submit')</button>
                            </div>
                        </form>
                    </div>
                    <div class="tab-pane fade" id="pills-portuguese" role="tabpanel" aria-labelledby="pills-portuguese-tab">
                        <form method="post" role="form" id="planForm" action="{{route('admin.template.store')}}" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="language" value="pt">
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_banner')
                                        <i  data-toggle="tooltip" data-placement="right" class="fa fa-question-circle alert-tooltip"
                                            title="Admin can customize frontend template according to his needs."></i>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_pt->title)?$template_pt->title:''}}" type="text" name="title" class="form-control" id="title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span> </label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="description" id="description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_pt->description)?$template_pt->description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
        
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Two')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_pt->sec_two_first_title)?$template_pt->sec_two_first_title:''}}" type="text" name="sec_two_first_title" class="form-control" id="sec_two_first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.first_img') <span class="text-danger">(@lang('admin.expecting_image_size'): 100px by 100px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_two_bg_image" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_two_description" id="section_two_description" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($template_pt->section_two_description)?$template_pt->section_two_description:''}}</textarea>
                                            </div>
                                        </div>
                                
                                        <div class="col-lg-12">
                                            <h5>Features</h5>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>

                                        @if (isset($template_pt->section_two_feature_items) && $template_pt->section_two_feature_items != '[]')
                                        @php
                                            $sec_two_feature_items = json_decode($template_pt->section_two_feature_items);
                                        
                                        $counter = 909;
                                        @endphp
                                        @foreach ($sec_two_feature_items as $sec_two_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="title">{{trans('Title')}}</label>
                                                        <input type="text" name="section_two_feature_title[]" value="{{isset($sec_two_item->sec_two_feature_title)?$sec_two_item->sec_two_feature_title:''}}" class="form-control" id="first_title"
                                                            placeholder="{{trans('Enter Title')}}">
                                                    </div>
                                                </div>
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="profile">@lang('Icon')</label>
                                                        <div class="input-group">
                                                            <div class="custom-file">
                                                                <input name="section_two_feature_icon[]" type="file" class="custom-file-input"
                                                                    id="section_one_bg_image">
                                                                    <input type="hidden" name="pre_sec_two_feature_icon[]" value="{{isset($sec_two_item->sec_two_feature_icon)?$sec_two_item->sec_two_feature_icon:''}}">
                                                                <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                                <div class="col-lg-12">
                                                    <div class="form-group">
                                                        <label for="description">@lang('Description')</label>
                                                        <textarea name="section_two_feature_description[]" id="section_two_feature_description" class="form-control"
                                                            placeholder="{{trans('Description')}}">{{isset($sec_two_item->sec_two_feature_des)?$sec_two_item->sec_two_feature_des:''}}</textarea>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input type="text" name="section_two_feature_title[]" class="form-control" id="first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="profile">@lang('Icon')</label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_two_feature_icon[]" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <input type="hidden" name="pre_section_two_feature_icon[]" value="">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_two_feature_description[]" id="section_two_feature_description" class="form-control"
                                                        placeholder="{{trans('Description')}}"></textarea>
                                            </div>
                                        </div>
                                        @endif
                                        <div class="col-lg-12 add-new-section" id="add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Three')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_pt->section_three_title)?$template_pt->section_three_title:''}}" type="text" name="section_three_title" class="form-control" id="section_three_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>

                                
                                        <div class="col-lg-12">
                                            <h5>Gateway Features</h5>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 sec-three-add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>

                                        @if (isset($template_pt->section_three_feature_items) && $template_pt->section_three_feature_items != '[]')
                                        @php
                                            $section_three_feature_items = json_decode($template_pt->section_three_feature_items);                                    
                                        $counter = 9099;
                                        @endphp
                                        @foreach ($section_three_feature_items as $sec_three_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="title">{{trans('Title')}}</label>
                                                        <input type="text" name="section_three_feature_title[]" value="{{isset($sec_three_item->sec_three_feature_title)?$sec_three_item->sec_three_feature_title:''}}" class="form-control" id="first_title"
                                                            placeholder="{{trans('Enter Title')}}">
                                                    </div>
                                                </div>
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="profile">@lang('Icon')</label>
                                                        <div class="input-group">
                                                            <div class="custom-file">
                                                                <input name="section_three_feature_icon[]" type="file" class="custom-file-input"
                                                                    id="section_one_bg_image">
                                                                    <input type="hidden" name="pre_section_three_feature_icon[]" value="{{isset($sec_three_item->sec_three_feature_icon)?$sec_three_item->sec_three_feature_icon:''}}">
                                                                <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 sec_three_remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_pt->section_three_feature_title)?$template_pt->section_three_feature_title:''}}" type="text" name="section_three_feature_title[]" class="form-control" id="first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="profile">@lang('Icon')</label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_three_feature_icon[]" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <input type="hidden" name="pre_section_three_feature_icon[]" value="{{isset($sec_three_item->sec_three_feature_icon)?$sec_three_item->sec_three_feature_icon:''}}">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    
                                        @endif
                                        <div class="col-lg-12 sec-three-add-new-section" id="sec-three-add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Four')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_pt->section_four_title)?$template_pt->section_four_title:''}}" type="text" name="section_four_title" class="form-control" id="section_four_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_four_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_four_description" id="section_four_description" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($template_pt->section_four_description)?$template_pt->section_four_description:''}}</textarea>
                                            </div>
                                        </div>

                                
                                        <div class="col-lg-12">
                                            <h5>Add Features</h5>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 sec-four-add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>
                                    
                                        @if (isset($template_pt->section_four_features) && $template_pt->section_four_features != '[]')
                                        @php
                                            $section_four_feature_items = json_decode($template_pt->section_four_features);                                 
                                        $counter = 29099;
                                        @endphp
                                        @foreach ($section_four_feature_items as $sec_four_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                        
                                                <div class="col-lg-10">
                                                    <div class="form-group">
                                                        <label for="description">@lang('Description')</label>
                                                        <textarea name="section_four_feature_des[]" id="section_four_feature" class="form-control"
                                                                placeholder="{{trans('Description')}}">{{isset($sec_four_item->section_four_feature_des)?$sec_four_item->section_four_feature_des:''}}</textarea>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 sec_four_remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_four_feature_des[]" id="section_four_feature" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($sec_four_item->section_four_feature_des)?$sec_four_item->section_four_feature_des:''}}</textarea>
                                            </div>
                                        </div>
                                    
                                        @endif
                                        <div class="col-lg-12 sec-four-add-new-section" id="sec-four-add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Five')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="section_five_title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_pt->section_five_title)?$template_pt->section_five_title:''}}" type="text" name="section_five_title" class="form-control" id="section_five_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_five_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="section_five_title">{{trans('Sub Title')}}</label>
                                                <input value="{{isset($template_pt->section_five_sub_title)?$template_pt->section_five_sub_title:''}}" type="text" name="section_five_sub_title" class="form-control" id="section_five_sub_title"
                                                    placeholder="{{trans('Sub Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="section_five_description" id="section_five_description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_pt->section_five_description)?$template_pt->section_five_description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_about')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="about_us_title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_pt->about_us_title)?$template_pt->about_us_title:''}}" type="text" name="about_us_title" class="form-control" id="about_us_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="about_us_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="about_us_description" id="about_us_description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_pt->about_us_description)?$template_pt->about_us_description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_subscribe')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_pt->subscribe_title)?$template_pt->subscribe_title:''}}" type="text" name="subscribe_title" class="form-control" id="subscribe_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_plan')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_pt->plan_title)?$template_pt->plan_title:''}}" type="text" name="plan_title" class="form-control" id="plan_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Contact Us')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_pt->contact_us_title)?$template_pt->contact_us_title:''}}" type="text" name="contact_us_title" class="form-control" id="contact_us_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section FAQ')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_pt->faq_title)?$template_pt->faq_title:''}}" type="text" name="faq_title" class="form-control" id="faq_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary">@lang('admin.form.button.submit')</button>
                            </div>
                        </form>
                    </div>
                    <div class="tab-pane fade" id="pills-russian" role="tabpanel" aria-labelledby="pills-russian-tab">
                        <form method="post" role="form" id="planForm" action="{{route('admin.template.store')}}" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="language" value="ru">

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_banner')
                                        <i  data-toggle="tooltip" data-placement="right" class="fa fa-question-circle alert-tooltip"
                                            title="Admin can customize frontend template according to his needs."></i>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_ru->title)?$template_ru->title:''}}" type="text" name="title" class="form-control" id="title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span> </label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="description" id="description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_ru->description)?$template_ru->description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
        
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Two')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_ru->sec_two_first_title)?$template_ru->sec_two_first_title:''}}" type="text" name="sec_two_first_title" class="form-control" id="sec_two_first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.first_img') <span class="text-danger">(@lang('admin.expecting_image_size'): 100px by 100px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_two_bg_image" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_two_description" id="section_two_description" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($template_ru->section_two_description)?$template_ru->section_two_description:''}}</textarea>
                                            </div>
                                        </div>
                                
                                        <div class="col-lg-12">
                                            <h5>Features</h5>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>

                                        @if (isset($template_ru->section_two_feature_items) && $template_ru->section_two_feature_items != '[]')
                                        @php
                                            $sec_two_feature_items = json_decode($template_ru->section_two_feature_items);
                                        
                                        $counter = 909;
                                        @endphp
                                        @foreach ($sec_two_feature_items as $sec_two_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="title">{{trans('Title')}}</label>
                                                        <input type="text" name="section_two_feature_title[]" value="{{isset($sec_two_item->sec_two_feature_title)?$sec_two_item->sec_two_feature_title:''}}" class="form-control" id="first_title"
                                                            placeholder="{{trans('Enter Title')}}">
                                                    </div>
                                                </div>
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="profile">@lang('Icon')</label>
                                                        <div class="input-group">
                                                            <div class="custom-file">
                                                                <input name="section_two_feature_icon[]" type="file" class="custom-file-input"
                                                                    id="section_one_bg_image">
                                                                    <input type="hidden" name="pre_sec_two_feature_icon[]" value="{{isset($sec_two_item->sec_two_feature_icon)?$sec_two_item->sec_two_feature_icon:''}}">
                                                                <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                                <div class="col-lg-12">
                                                    <div class="form-group">
                                                        <label for="description">@lang('Description')</label>
                                                        <textarea name="section_two_feature_description[]" id="section_two_feature_description" class="form-control"
                                                            placeholder="{{trans('Description')}}">{{isset($sec_two_item->sec_two_feature_des)?$sec_two_item->sec_two_feature_des:''}}</textarea>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input type="text" name="section_two_feature_title[]" class="form-control" id="first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="profile">@lang('Icon')</label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_two_feature_icon[]" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <input type="hidden" name="pre_section_two_feature_icon[]" value="">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_two_feature_description[]" id="section_two_feature_description" class="form-control"
                                                        placeholder="{{trans('Description')}}"></textarea>
                                            </div>
                                        </div>
                                        @endif
                                        <div class="col-lg-12 add-new-section" id="add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Three')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_ru->section_three_title)?$template_ru->section_three_title:''}}" type="text" name="section_three_title" class="form-control" id="section_three_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>

                                
                                        <div class="col-lg-12">
                                            <h5>Gateway Features</h5>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 sec-three-add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>

                                        @if (isset($template_ru->section_three_feature_items) && $template_ru->section_three_feature_items != '[]')
                                        @php
                                            $section_three_feature_items = json_decode($template_ru->section_three_feature_items);                                    
                                        $counter = 9099;
                                        @endphp
                                        @foreach ($section_three_feature_items as $sec_three_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="title">{{trans('Title')}}</label>
                                                        <input type="text" name="section_three_feature_title[]" value="{{isset($sec_three_item->sec_three_feature_title)?$sec_three_item->sec_three_feature_title:''}}" class="form-control" id="first_title"
                                                            placeholder="{{trans('Enter Title')}}">
                                                    </div>
                                                </div>
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="profile">@lang('Icon')</label>
                                                        <div class="input-group">
                                                            <div class="custom-file">
                                                                <input name="section_three_feature_icon[]" type="file" class="custom-file-input"
                                                                    id="section_one_bg_image">
                                                                    <input type="hidden" name="pre_section_three_feature_icon[]" value="{{isset($sec_three_item->sec_three_feature_icon)?$sec_three_item->sec_three_feature_icon:''}}">
                                                                <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 sec_three_remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_ru->section_three_feature_title)?$template_ru->section_three_feature_title:''}}" type="text" name="section_three_feature_title[]" class="form-control" id="first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="profile">@lang('Icon')</label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_three_feature_icon[]" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <input type="hidden" name="pre_section_three_feature_icon[]" value="{{isset($sec_three_item->sec_three_feature_icon)?$sec_three_item->sec_three_feature_icon:''}}">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    
                                        @endif
                                        <div class="col-lg-12 sec-three-add-new-section" id="sec-three-add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Four')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_ru->section_four_title)?$template_ru->section_four_title:''}}" type="text" name="section_four_title" class="form-control" id="section_four_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_four_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_four_description" id="section_four_description" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($template_ru->section_four_description)?$template_ru->section_four_description:''}}</textarea>
                                            </div>
                                        </div>

                                
                                        <div class="col-lg-12">
                                            <h5>Add Features</h5>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 sec-four-add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>
                                    
                                        @if (isset($template_ru->section_four_features) && $template_ru->section_four_features != '[]')
                                        @php
                                            $section_four_feature_items = json_decode($template_ru->section_four_features);                                 
                                        $counter = 29099;
                                        @endphp
                                        @foreach ($section_four_feature_items as $sec_four_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                        
                                                <div class="col-lg-10">
                                                    <div class="form-group">
                                                        <label for="description">@lang('Description')</label>
                                                        <textarea name="section_four_feature_des[]" id="section_four_feature" class="form-control"
                                                                placeholder="{{trans('Description')}}">{{isset($sec_four_item->section_four_feature_des)?$sec_four_item->section_four_feature_des:''}}</textarea>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 sec_four_remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_four_feature_des[]" id="section_four_feature" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($sec_four_item->section_four_feature_des)?$sec_four_item->section_four_feature_des:''}}</textarea>
                                            </div>
                                        </div>
                                    
                                        @endif
                                        <div class="col-lg-12 sec-four-add-new-section" id="sec-four-add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Five')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="section_five_title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_ru->section_five_title)?$template_ru->section_five_title:''}}" type="text" name="section_five_title" class="form-control" id="section_five_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_five_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="section_five_title">{{trans('Sub Title')}}</label>
                                                <input value="{{isset($template_ru->section_five_sub_title)?$template_ru->section_five_sub_title:''}}" type="text" name="section_five_sub_title" class="form-control" id="section_five_sub_title"
                                                    placeholder="{{trans('Sub Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="section_five_description" id="section_five_description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_ru->section_five_description)?$template_ru->section_five_description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_about')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="about_us_title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_ru->about_us_title)?$template_ru->about_us_title:''}}" type="text" name="about_us_title" class="form-control" id="about_us_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="about_us_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="about_us_description" id="about_us_description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_ru->about_us_description)?$template_ru->about_us_description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_subscribe')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_ru->subscribe_title)?$template_ru->subscribe_title:''}}" type="text" name="subscribe_title" class="form-control" id="subscribe_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_plan')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_ru->plan_title)?$template_ru->plan_title:''}}" type="text" name="plan_title" class="form-control" id="plan_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Contact Us')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_ru->contact_us_title)?$template_ru->contact_us_title:''}}" type="text" name="contact_us_title" class="form-control" id="contact_us_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section FAQ')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_ru->faq_title)?$template_ru->faq_title:''}}" type="text" name="faq_title" class="form-control" id="faq_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary">@lang('admin.form.button.submit')</button>
                            </div>
                        </form>
                    </div>
                    <div class="tab-pane fade" id="pills-spanish" role="tabpanel" aria-labelledby="pills-spanish-tab">
                        <form method="post" role="form" id="planForm" action="{{route('admin.template.store')}}" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="language" value="sp">

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_banner')
                                        <i  data-toggle="tooltip" data-placement="right" class="fa fa-question-circle alert-tooltip"
                                            title="Admin can customize frontend template according to his needs."></i>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_sp->title)?$template_sp->title:''}}" type="text" name="title" class="form-control" id="title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span> </label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="description" id="description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_sp->description)?$template_sp->description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
        
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Two')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_sp->sec_two_first_title)?$template_sp->sec_two_first_title:''}}" type="text" name="sec_two_first_title" class="form-control" id="sec_two_first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.first_img') <span class="text-danger">(@lang('admin.expecting_image_size'): 100px by 100px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_two_bg_image" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_two_description" id="section_two_description" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($template_sp->section_two_description)?$template_sp->section_two_description:''}}</textarea>
                                            </div>
                                        </div>
                                
                                        <div class="col-lg-12">
                                            <h5>Features</h5>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>

                                        @if (isset($template_sp->section_two_feature_items) && $template_sp->section_two_feature_items != '[]')
                                        @php
                                            $sec_two_feature_items = json_decode($template_sp->section_two_feature_items);
                                        
                                        $counter = 909;
                                        @endphp
                                        @foreach ($sec_two_feature_items as $sec_two_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="title">{{trans('Title')}}</label>
                                                        <input type="text" name="section_two_feature_title[]" value="{{isset($sec_two_item->sec_two_feature_title)?$sec_two_item->sec_two_feature_title:''}}" class="form-control" id="first_title"
                                                            placeholder="{{trans('Enter Title')}}">
                                                    </div>
                                                </div>
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="profile">@lang('Icon')</label>
                                                        <div class="input-group">
                                                            <div class="custom-file">
                                                                <input name="section_two_feature_icon[]" type="file" class="custom-file-input"
                                                                    id="section_one_bg_image">
                                                                    <input type="hidden" name="pre_sec_two_feature_icon[]" value="{{isset($sec_two_item->sec_two_feature_icon)?$sec_two_item->sec_two_feature_icon:''}}">
                                                                <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                                <div class="col-lg-12">
                                                    <div class="form-group">
                                                        <label for="description">@lang('Description')</label>
                                                        <textarea name="section_two_feature_description[]" id="section_two_feature_description" class="form-control"
                                                            placeholder="{{trans('Description')}}">{{isset($sec_two_item->sec_two_feature_des)?$sec_two_item->sec_two_feature_des:''}}</textarea>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input type="text" name="section_two_feature_title[]" class="form-control" id="first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="profile">@lang('Icon')</label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_two_feature_icon[]" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <input type="hidden" name="pre_section_two_feature_icon[]" value="">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_two_feature_description[]" id="section_two_feature_description" class="form-control"
                                                        placeholder="{{trans('Description')}}"></textarea>
                                            </div>
                                        </div>
                                        @endif
                                        <div class="col-lg-12 add-new-section" id="add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Three')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_sp->section_three_title)?$template_sp->section_three_title:''}}" type="text" name="section_three_title" class="form-control" id="section_three_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>

                                
                                        <div class="col-lg-12">
                                            <h5>Gateway Features</h5>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 sec-three-add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>

                                        @if (isset($template_sp->section_three_feature_items) && $template_sp->section_three_feature_items != '[]')
                                        @php
                                            $section_three_feature_items = json_decode($template_sp->section_three_feature_items);                                    
                                        $counter = 9099;
                                        @endphp
                                        @foreach ($section_three_feature_items as $sec_three_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="title">{{trans('Title')}}</label>
                                                        <input type="text" name="section_three_feature_title[]" value="{{isset($sec_three_item->sec_three_feature_title)?$sec_three_item->sec_three_feature_title:''}}" class="form-control" id="first_title"
                                                            placeholder="{{trans('Enter Title')}}">
                                                    </div>
                                                </div>
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="profile">@lang('Icon')</label>
                                                        <div class="input-group">
                                                            <div class="custom-file">
                                                                <input name="section_three_feature_icon[]" type="file" class="custom-file-input"
                                                                    id="section_one_bg_image">
                                                                    <input type="hidden" name="pre_section_three_feature_icon[]" value="{{isset($sec_three_item->sec_three_feature_icon)?$sec_three_item->sec_three_feature_icon:''}}">
                                                                <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 sec_three_remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_sp->section_three_feature_title)?$template_sp->section_three_feature_title:''}}" type="text" name="section_three_feature_title[]" class="form-control" id="first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="profile">@lang('Icon')</label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_three_feature_icon[]" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <input type="hidden" name="pre_section_three_feature_icon[]" value="{{isset($sec_three_item->sec_three_feature_icon)?$sec_three_item->sec_three_feature_icon:''}}">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    
                                        @endif
                                        <div class="col-lg-12 sec-three-add-new-section" id="sec-three-add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Four')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_sp->section_four_title)?$template_sp->section_four_title:''}}" type="text" name="section_four_title" class="form-control" id="section_four_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_four_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_four_description" id="section_four_description" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($template_sp->section_four_description)?$template_sp->section_four_description:''}}</textarea>
                                            </div>
                                        </div>

                                
                                        <div class="col-lg-12">
                                            <h5>Add Features</h5>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 sec-four-add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>
                                    
                                        @if (isset($template_sp->section_four_features) && $template_sp->section_four_features != '[]')
                                        @php
                                            $section_four_feature_items = json_decode($template_sp->section_four_features);                                 
                                        $counter = 29099;
                                        @endphp
                                        @foreach ($section_four_feature_items as $sec_four_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                        
                                                <div class="col-lg-10">
                                                    <div class="form-group">
                                                        <label for="description">@lang('Description')</label>
                                                        <textarea name="section_four_feature_des[]" id="section_four_feature" class="form-control"
                                                                placeholder="{{trans('Description')}}">{{isset($sec_four_item->section_four_feature_des)?$sec_four_item->section_four_feature_des:''}}</textarea>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 sec_four_remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_four_feature_des[]" id="section_four_feature" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($sec_four_item->section_four_feature_des)?$sec_four_item->section_four_feature_des:''}}</textarea>
                                            </div>
                                        </div>
                                    
                                        @endif
                                        <div class="col-lg-12 sec-four-add-new-section" id="sec-four-add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Five')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="section_five_title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_sp->section_five_title)?$template_sp->section_five_title:''}}" type="text" name="section_five_title" class="form-control" id="section_five_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_five_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="section_five_title">{{trans('Sub Title')}}</label>
                                                <input value="{{isset($template_sp->section_five_sub_title)?$template_sp->section_five_sub_title:''}}" type="text" name="section_five_sub_title" class="form-control" id="section_five_sub_title"
                                                    placeholder="{{trans('Sub Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="section_five_description" id="section_five_description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_sp->section_five_description)?$template_sp->section_five_description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_about')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="about_us_title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_sp->about_us_title)?$template_sp->about_us_title:''}}" type="text" name="about_us_title" class="form-control" id="about_us_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="about_us_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="about_us_description" id="about_us_description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_sp->about_us_description)?$template_sp->about_us_description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_subscribe')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_sp->subscribe_title)?$template_sp->subscribe_title:''}}" type="text" name="subscribe_title" class="form-control" id="subscribe_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_plan')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_sp->plan_title)?$template_sp->plan_title:''}}" type="text" name="plan_title" class="form-control" id="plan_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Contact Us')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_sp->contact_us_title)?$template_sp->contact_us_title:''}}" type="text" name="contact_us_title" class="form-control" id="contact_us_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section FAQ')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_sp->faq_title)?$template_sp->faq_title:''}}" type="text" name="faq_title" class="form-control" id="faq_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary">@lang('admin.form.button.submit')</button>
                            </div>
                        </form>
                    </div>
                    <div class="tab-pane fade" id="pills-turkish" role="tabpanel" aria-labelledby="pills-turkish-tab">
                        <form method="post" role="form" id="planForm" action="{{route('admin.template.store')}}" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="language" value="tk">

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_banner')
                                        <i  data-toggle="tooltip" data-placement="right" class="fa fa-question-circle alert-tooltip"
                                            title="Admin can customize frontend template according to his needs."></i>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_tk->title)?$template_tk->title:''}}" type="text" name="title" class="form-control" id="title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span> </label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="description" id="description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_tk->description)?$template_tk->description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
        
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Two')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_tk->sec_two_first_title)?$template_tk->sec_two_first_title:''}}" type="text" name="sec_two_first_title" class="form-control" id="sec_two_first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.first_img') <span class="text-danger">(@lang('admin.expecting_image_size'): 100px by 100px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_two_bg_image" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_two_description" id="section_two_description" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($template_tk->section_two_description)?$template_tk->section_two_description:''}}</textarea>
                                            </div>
                                        </div>
                                
                                        <div class="col-lg-12">
                                            <h5>Features</h5>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>

                                        @if (isset($template_tk->section_two_feature_items) && $template_tk->section_two_feature_items != '[]')
                                        @php
                                            $sec_two_feature_items = json_decode($template_tk->section_two_feature_items);
                                        
                                        $counter = 909;
                                        @endphp
                                        @foreach ($sec_two_feature_items as $sec_two_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="title">{{trans('Title')}}</label>
                                                        <input type="text" name="section_two_feature_title[]" value="{{isset($sec_two_item->sec_two_feature_title)?$sec_two_item->sec_two_feature_title:''}}" class="form-control" id="first_title"
                                                            placeholder="{{trans('Enter Title')}}">
                                                    </div>
                                                </div>
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="profile">@lang('Icon')</label>
                                                        <div class="input-group">
                                                            <div class="custom-file">
                                                                <input name="section_two_feature_icon[]" type="file" class="custom-file-input"
                                                                    id="section_one_bg_image">
                                                                    <input type="hidden" name="pre_sec_two_feature_icon[]" value="{{isset($sec_two_item->sec_two_feature_icon)?$sec_two_item->sec_two_feature_icon:''}}">
                                                                <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                                <div class="col-lg-12">
                                                    <div class="form-group">
                                                        <label for="description">@lang('Description')</label>
                                                        <textarea name="section_two_feature_description[]" id="section_two_feature_description" class="form-control"
                                                            placeholder="{{trans('Description')}}">{{isset($sec_two_item->sec_two_feature_des)?$sec_two_item->sec_two_feature_des:''}}</textarea>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input type="text" name="section_two_feature_title[]" class="form-control" id="first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="profile">@lang('Icon')</label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_two_feature_icon[]" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <input type="hidden" name="pre_section_two_feature_icon[]" value="">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_two_feature_description[]" id="section_two_feature_description" class="form-control"
                                                        placeholder="{{trans('Description')}}"></textarea>
                                            </div>
                                        </div>
                                        @endif
                                        <div class="col-lg-12 add-new-section" id="add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Three')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_tk->section_three_title)?$template_tk->section_three_title:''}}" type="text" name="section_three_title" class="form-control" id="section_three_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>

                                
                                        <div class="col-lg-12">
                                            <h5>Gateway Features</h5>
                                        </div>
                                    
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 sec-three-add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>

                                        @if (isset($template_tk->section_three_feature_items) && $template_tk->section_three_feature_items != '[]')
                                        @php
                                            $section_three_feature_items = json_decode($template_tk->section_three_feature_items);                                    
                                        $counter = 9099;
                                        @endphp
                                        @foreach ($section_three_feature_items as $sec_three_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="title">{{trans('Title')}}</label>
                                                        <input type="text" name="section_three_feature_title[]" value="{{isset($sec_three_item->sec_three_feature_title)?$sec_three_item->sec_three_feature_title:''}}" class="form-control" id="first_title"
                                                            placeholder="{{trans('Enter Title')}}">
                                                    </div>
                                                </div>
                                                <div class="col-lg-5">
                                                    <div class="form-group">
                                                        <label for="profile">@lang('Icon')</label>
                                                        <div class="input-group">
                                                            <div class="custom-file">
                                                                <input name="section_three_feature_icon[]" type="file" class="custom-file-input"
                                                                    id="section_one_bg_image">
                                                                    <input type="hidden" name="pre_section_three_feature_icon[]" value="{{isset($sec_three_item->sec_three_feature_icon)?$sec_three_item->sec_three_feature_icon:''}}">
                                                                <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 sec_three_remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_tk->section_three_feature_title)?$template_tk->section_three_feature_title:''}}" type="text" name="section_three_feature_title[]" class="form-control" id="first_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-5">
                                            <div class="form-group">
                                                <label for="profile">@lang('Icon')</label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_three_feature_icon[]" type="file" class="custom-file-input" id="section_one_bg_image">
                                                        <input type="hidden" name="pre_section_three_feature_icon[]" value="{{isset($sec_three_item->sec_three_feature_icon)?$sec_three_item->sec_three_feature_icon:''}}">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    
                                        @endif
                                        <div class="col-lg-12 sec-three-add-new-section" id="sec-three-add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Four')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="title">{{trans('Title')}}</label>
                                                <input value="{{isset($template_tk->section_four_title)?$template_tk->section_four_title:''}}" type="text" name="section_four_title" class="form-control" id="section_four_title"
                                                    placeholder="{{trans('Enter Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_four_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_four_description" id="section_four_description" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($template_tk->section_four_description)?$template_tk->section_four_description:''}}</textarea>
                                            </div>
                                        </div>

                                
                                        <div class="col-lg-12">
                                            <h5>Add Features</h5>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <button type="button" class="btn btn-info btn-sm mt-2 sec-four-add-new-item float-right">Add More +</button>
                                            </div>
                                        </div>
                                    
                                        @if (isset($template_tk->section_four_features) && $template_tk->section_four_features != '[]')
                                        @php
                                            $section_four_feature_items = json_decode($template_tk->section_four_features);                                 
                                        $counter = 29099;
                                        @endphp
                                        @foreach ($section_four_feature_items as $sec_four_item)
                                    @php
                                            $counter ++;
                                    @endphp
                                        <div class="col-lg-12">
                                            <div class="row align-items-center" id="form_column_{{$counter}}">
                                        
                                                <div class="col-lg-10">
                                                    <div class="form-group">
                                                        <label for="description">@lang('Description')</label>
                                                        <textarea name="section_four_feature_des[]" id="section_four_feature" class="form-control"
                                                                placeholder="{{trans('Description')}}">{{isset($sec_four_item->section_four_feature_des)?$sec_four_item->section_four_feature_des:''}}</textarea>
                                                    </div>
                                                </div>
                                                <div class="col-lg-2">
                                                    <div class="form-group">
                                                        <button type="button" class="btn btn-danger btn-sm mt-4 sec_four_remove_btn" data-id="{{$counter}}">X</button>
                                                    </div>
                                                </div>
                                            
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('Description')</label>
                                                <textarea name="section_four_feature_des[]" id="section_four_feature" class="form-control"
                                                        placeholder="{{trans('Description')}}">{{isset($sec_four_item->section_four_feature_des)?$sec_four_item->section_four_feature_des:''}}</textarea>
                                            </div>
                                        </div>
                                    
                                        @endif
                                        <div class="col-lg-12 sec-four-add-new-section" id="sec-four-add-new-section">

                                        </div>
                                
                                
                                
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section Five')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="section_five_title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_tk->section_five_title)?$template_tk->section_five_title:''}}" type="text" name="section_five_title" class="form-control" id="section_five_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="section_five_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="section_five_title">{{trans('Sub Title')}}</label>
                                                <input value="{{isset($template_tk->section_five_sub_title)?$template_tk->section_five_sub_title:''}}" type="text" name="section_five_sub_title" class="form-control" id="section_five_sub_title"
                                                    placeholder="{{trans('Sub Title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="section_five_description" id="section_five_description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_tk->section_five_description)?$template_tk->section_five_description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_about')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="about_us_title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_tk->about_us_title)?$template_tk->about_us_title:''}}" type="text" name="about_us_title" class="form-control" id="about_us_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label for="profile">@lang('admin.background_image') <span class="text-danger">(@lang('admin.expecting_image_size'): 400px by 343px)</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input name="about_us_bg_image" type="file" class="custom-file-input" id="profile">
                                                        <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="description">@lang('admin.page.description')</label>
                                                <textarea name="about_us_description" id="about_us_description" class="form-control"
                                                        placeholder="{{trans('admin.page.description')}}">{{isset($template_tk->about_us_description)?$template_tk->about_us_description:''}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_subscribe')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_tk->subscribe_title)?$template_tk->subscribe_title:''}}" type="text" name="subscribe_title" class="form-control" id="subscribe_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('admin.section_plan')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_tk->plan_title)?$template_tk->plan_title:''}}" type="text" name="plan_title" class="form-control" id="plan_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Contact Us')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_tk->contact_us_title)?$template_tk->contact_us_title:''}}" type="text" name="contact_us_title" class="form-control" id="contact_us_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="custom_body">
                                <div class="card-header">
                                    <div class="card-title font-title">@lang('Section FAQ')</div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label for="title">{{trans('admin.form.title')}}</label>
                                                <input value="{{isset($template_tk->faq_title)?$template_tk->faq_title:''}}" type="text" name="faq_title" class="form-control" id="faq_title"
                                                    placeholder="{{trans('admin.form.title')}}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary">@lang('admin.form.button.submit')</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <!-- /.card -->
    </div>
    <!-- /.col -->
    {{-- </div> --}}
    <!-- /.row -->
</section>
<!-- /.content -->
@endsection

@section('extra-scripts')
<script src="{{asset('plugins/jquery-validation/jquery.validate.min.js')}}"></script>
<script !src="">
    "use strict";
        $('#planForm').validate({
            rules: {
                question: {
                    required: true
                },
                answer: {
                    required: true
                },
                status: {
                    required: true
                },
            },
            messages: {
                question: { required:"Please provide plan title"},
                answer:  { required:"Please provide sms limit"},
                status:  { required:"Please select a status"}
            },
            errorElement: 'span',
            errorPlacement: function (error, element) {
                error.addClass('invalid-feedback');
                element.closest('.form-group').append(error);
            },
            highlight: function (element, errorClass, validClass) {
                $(element).addClass('is-invalid');
            },
            unhighlight: function (element, errorClass, validClass) {
                $(element).removeClass('is-invalid');
            }
        });

        let rowNumber = 1;

        $(document).on('click', '#plus', function (e){
            rowNumber++
            $('#add_row').prepend(`<div class="row" id="delete_row_${rowNumber}">
                                <div class="col-lg-11">
                                    <div class="form-group">
                                        <label for="sec_thr_title">{{trans('admin.form.title')}}</label>
                                        <input value="" type="text" name="sec_four_title[]" class="form-control" id="sec_four_title"
                                               placeholder="{{trans('admin.form.title')}}">
                                    </div>
                                </div>
                                <div class="col-lg-1 add-btn">
                                    <div class="form-group">
                                        <button type="button" data-number="${rowNumber}" class="faq_row btn-sm btn-danger mb-2 d-block float-right"><i class="fa fa-trash  c-pointer" ></i></button>
                                    </div>
                                </div>
                                <div class="col-lg-12">
                                    <div class="form-group">
                                        <label for="description">@lang('admin.page.description')</label>
                                        <textarea name="sec_four_description[]" id="sec_four_description" class="form-control"
                                                  placeholder="{{trans('admin.page.description')}}">{{isset($page) && $page->description?$page->description:old('description')}}</textarea>
                                    </div>
                                </div>
                            </div>`);
        });

        $(document).on('click', '.faq_row', function (e){
            const number =$(this).attr('data-number');

            $('#delete_row_'+ number).remove();
        });

        $(document).on('click', '.delete_image', function(e){
            const key = $(this).attr('data-key');
            const image = $(this).attr('data-image');


            $.ajax({
               type:'GET',
               url:'{{route('admin.partner.image.delete')}}',
                data:{
                   image:image, key:key
                },

                success: function (res){

                   if(res.status=='success'){
                       $('#deleteImage_'+ key).remove();
                       $(document).Toasts('create', {
                           autohide: true,
                           delay: 10000,
                           class: 'bg-success',
                           title: 'Notification',
                           body: res.message,
                       });
                   }
                }
            });
        })
</script>
<script>
    let i = 1;
        $(document).on("click", ".add-new-item", function (e) {
            i++
            let html = `<div class="row align-items-center" id="form_column_${i}">
                <div class="col-lg-5">
                                        <div class="form-group">
                                            <label for="title">{{trans('Title')}}</label>
                                            <input type="text" name="section_two_feature_title[]" class="form-control" id="first_title"
                                                   placeholder="{{trans('Enter Title')}}">
                                        </div>
                                    </div>
                                    <div class="col-lg-5">
                                        <div class="form-group">
                                            <label for="profile">@lang('Icon')</label>
                                            <div class="input-group">
                                                <div class="custom-file">
                                                    <input name="section_two_feature_icon[]" type="file" class="custom-file-input" id="section_one_bg_image">
                                                    <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-2">
                                        <div class="form-group">
                                            <button type="button" class="btn btn-danger btn-sm mt-4 remove_btn" data-id="${i}">X</button>
                                        </div>
                                    </div>
                                    <div class="col-lg-12">
                                        <div class="form-group">
                                            <label for="description">@lang('Description')</label>
                                            <textarea name="section_two_feature_description[]" id="section_two_feature_description" class="form-control"
                                                      placeholder="{{trans('Description')}}"></textarea>
                                        </div>
                                    </div>

                                            </div>`;
            $(".add-new-section").append(html);
        });
        $(document).on('click', '.remove_btn', function (e) {
            const id = $(this).attr('data-id');
            $('#form_column_' + id).remove();

        });
</script>
<script>
    let j = 10;
    $(document).on("click", ".sec-three-add-new-item", function (e) {
        j++
        let html = `<div class="row align-items-center" id="form_column_${j}">
            <div class="col-lg-5">
                                    <div class="form-group">
                                        <label for="title">{{trans('Title')}}</label>
                                        <input type="text" name="section_three_feature_title[]" class="form-control" id="first_title"
                                               placeholder="{{trans('Enter Title')}}">
                                    </div>
                                </div>
                                <div class="col-lg-5">
                                    <div class="form-group">
                                        <label for="profile">@lang('Icon')</label>
                                        <div class="input-group">
                                            <div class="custom-file">
                                                <input name="section_three_feature_icon[]" type="file" class="custom-file-input" id="section_one_bg_image">
                                                <label class="custom-file-label" for="profile">@lang('admin.form.input.choose_file')</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-2">
                                    <div class="form-group">
                                        <button type="button" class="btn btn-danger btn-sm mt-4 remove_btn" data-id="${j}">X</button>
                                    </div>
                                </div>
                          

                                        </div>`;
        $(".sec-three-add-new-section").append(html);
    });
    $(document).on('click', '.sec_three_remove_btn', function (e) {
        const id = $(this).attr('data-id');
        $('#form_column_' + id).remove();

    });
</script>
<script>
    let k = 101;
$(document).on("click", ".sec-four-add-new-item", function (e) {
    k++
    let html = `<div class="row align-items-center" id="form_column_${k}">
                            <div class="col-lg-10">
                                <div class="form-group">
                                            <label for="description">@lang(key: 'Description')</label>
                                            <textarea name="section_four_feature_des[]" id="section_four_feature_des" class="form-control"
                                                      placeholder="{{trans('Description')}}"></textarea>
                                        </div>
                            </div>
                  
                            <div class="col-lg-2">
                                <div class="form-group">
                                    <button type="button" class="btn btn-danger btn-sm mt-4 sec_four_remove_btn" data-id="${k}">X</button>
                                </div>
                            </div>
                      

                                    </div>`;
    $(".sec-four-add-new-section").append(html);
});
$(document).on('click', '.sec_four_remove_btn', function (e) {
    const id = $(this).attr('data-id');
    $('#form_column_' + id).remove();

});
</script>
@endsection