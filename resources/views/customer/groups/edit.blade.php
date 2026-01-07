@extends('layouts.customer')

@section('title','Edit Group')

@section('extra-css')
    <link rel="stylesheet" href="{{asset('plugins/select2/css/select2.min.css')}}">
@endsection

@section('content')
    <!-- Main content -->
    <section class="content">
        <div class="row">
            <div class="col-12 mx-auto col-sm-10">
                <!-- Custom Tabs -->
                <div class="card mt-3">

                    <div class="card-header d-flex p-0" style="justify-content: space-between; align-items: center;">
                        <h2 class="card-title p-3"><a
                                href="{{route('customer.groups.index')}}">@lang('customer.groups')</a></h2>
                        <div class="p-3">
                            <button type="button" class="btn btn-sm btn-success export-group-btn" data-id="{{$group->id}}">
                                <i class="fa fa-file-export"></i> Export Contacts
                            </button>
                        </div>
                    </div><!-- /.card-header -->
                    <div class="card-body">
                        @if(count($groupContactIds)<200)
                            <div><h6 class="text-danger d-none">@lang(('customer.group_edit_nb'))</h6></div>
                        @else
                            <div><h6 class="text-danger"> <span> {{trans('customer.can_not_modify_previous_contact_warn')}}</span></h6></div>

                        @endif

                        <form method="post" role="form" id="groupForm" enctype="multipart/form-data"
                              action="{{route('customer.groups.update',[$group])}}">
                            @csrf
                            @method('put')
                            @include('customer.groups.form')

                            <button type="submit" class="btn btn-primary">@lang('customer.update')</button>
                        </form>
                        <!-- /.tab-content -->
                    </div><!-- /.card-body -->
                </div>
                <!-- ./card -->


            </div>
            <!-- /.card -->
        </div>
        <!-- /.col -->
        </div>
        <!-- /.row -->
    </section>
    <!-- /.content -->

    <!-- Export Modal -->
    <div class="modal fade" id="exportModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="{{route('customer.export.group.contact')}}" id="exportForm" method="get">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title"><i class="fas fa-download"></i> Export Group Contacts</h5>
                        <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="id" id="groupId" value="{{$group->id}}">
                        <div class="form-group">
                            <label for="exportLabel"><i class="fas fa-tags"></i> Filter by Labels (Optional)</label>
                            <p class="text-muted small">Leave empty to export all contacts, or select specific labels to filter</p>
                            <select name="label[]" class="form-control" id="exportLabel" multiple>
                                @foreach($labels as $label)
                                    <option value="{{$label->id}}" selected>{{$label->title}}</option>
                                @endforeach
                            </select>
                            <small class="text-muted"><i class="fas fa-info-circle"></i> All labels selected by default</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success"><i class="fas fa-download"></i> Export</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('extra-scripts')
    <script src="{{asset('plugins/jquery-validation/jquery.validate.min.js')}}"></script>
    <script src="{{asset('plugins/select2/js/select2.full.min.js')}}"></script>

    <script !src="">
        "use strict";
        $('#groupForm').validate({
            rules: {
                name: {
                    required: true
                }
            },
            messages: {
                name: {required: "Please provide  name"},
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

        @if(count($groupContactIds)<200)
        $(function () {
            let preData=@json($groupContactIds);
            var selected = [];
            for (var s in preData) {
                selected.push(preData[s].id);
            }
            $('.select2').select2({
                data:preData,
                ajax: {
                    delay: 500,
                    url: '{{route('customer.contact.get.search')}}',
                    data: function (params) {
                        // Query parameters will be ?search=[term]&page=[page]
                        return {
                            search: params.term,
                            page: params.page || 1
                        };
                    },
                    cache: true
                },
            }).val(selected).trigger('change');



        });
        @endif

        // Export button handler
        $('.export-group-btn').on('click', function() {
            $('#exportModal').modal('show');
        });

        // Initialize Select2 for export labels
        $('#exportLabel').select2({
            placeholder: 'Select labels to export',
            allowClear: true
        });

        // Handle export form submission
        $('#exportForm').on('submit', function() {
            setTimeout(function() {
                $('#exportModal').modal('hide');
            }, 500);
        });
    </script>
@endsection

