@extends('layouts.customer')

@section('title', trans('customer.staff_section',['index'=>'Edit']))

@section('extra-css')
    <link rel="stylesheet" href="{{asset('plugins/select2/css/select2.min.css')}}">
@endsection

@section('content')
    <section class="content">
        <div class="row">
            <div class="col-12 mx-auto col-sm-10 mt-3">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">@lang('Edit')</h2>
                        <a class="btn btn-info float-right" href="{{route('customer.staff.index')}}">@lang('admin.page.back')</a>
                    </div>
                    <form method="post" role="form" id="staffEditForm" action="{{route('customer.staff.update',[$staff->id])}}" enctype="multipart/form-data">
                        @csrf
                        <div class="card-body">
                            @csrf
                            @method('put')
                            @include('customer.staff.form')
                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary">@lang('customer.submit')</button>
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

@endsection

