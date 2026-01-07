@extends('layouts.customer')

@section('title', trans('customer.dlt_template_section',['index'=>' Create']))

@section('extra-css')
    <link rel="stylesheet" href="{{asset('plugins/select2/css/select2.min.css')}}">
@endsection

@section('content')
    <!-- Main content -->
    <section class="content">
        <div class="row">
            <div class="col-12 mx-auto col-sm-10 mt-3">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">@lang('customer.new_dlt_template')</h2>
                        <a class="btn btn-info float-right"
                           href="{{route('customer.dlt.template')}}">@lang('customer.back')</a>
                    </div>
                    <!-- /.card-header -->
                    <!-- form start -->
                    <form method="post" role="form" id="groupForm" action="{{route('customer.dlt.template.store')}}"
                          enctype="multipart/form-data">
                        @csrf
                        <div class="card-body">
                            @include('customer.dlt_template.form')
                        </div>
                        <!-- /.card-body -->
                        <div class="card-footer">
                            <button id="disabled" type="submit" class="btn btn-primary">@lang('customer.submit')</button>
                        </div>
                    </form>
                </div>


            </div>
            <!-- /.card -->
        </div>
        <!-- /.col -->
        </div>
        <!-- /.row -->
    </section>
    <!-- /.content -->
@endsection

@section('extra-scripts')
    <script src="{{asset('plugins/jquery-validation/jquery.validate.min.js')}}"></script>
    <script src="{{asset('plugins/select2/js/select2.full.min.js')}}"></script>
    <script>
        $(document).ready(function () {
            $('#name').on('input', function () {
                var name = $(this).val();

                if (name.length > 0) {
                    $.ajax({
                        url: '{{ route("customer.check.dlt.template.name") }}',
                        type: 'GET',
                        data: {name: name},
                        success: function (response) {
                            if (response.exists) {
                                $('#name-exists').show();
                                $('#disabled').prop('disabled', true);
                            } else {
                                $('#name-exists').hide();
                                $('#disabled').prop('disabled', false);
                            }
                        }
                    });
                } else {
                    $('#name-exists').hide();
                    $('#disabled').prop('disabled', false);
                }
            });
        });
        $('.select2').select2();
    </script>
@endsection

