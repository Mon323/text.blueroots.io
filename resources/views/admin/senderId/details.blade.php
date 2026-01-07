@extends('layouts.admin')

@section('title', trans('admin.sender_id_details'))

@section('extra-css')
    <link rel="stylesheet" href="{{asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css')}}">
    <link rel="stylesheet" href="{{asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css')}}">
    <style>
    h2.card-title2{
        color: #fff !important;
    }
    </style>
@endsection

@section('content')
    <!-- Main content -->
    <section class="content">
        <div class="row justify-content-center">
            <div class="col-6">
                <div class="card">
                    <div class="card-header bg-primary ">
                        <h2 class="card-title card-title2">{{trans('admin.sender_id_details')}}</h2>
                    </div>
                    <!-- /.card-header -->
                    <div class="card-body">
                        <div class="row">
                            <div class="col-12">
                                <div class="row">
                                    <div class="col-lg-6">
                                        <div class="header_id">
                                            <p>
                                                <span class="mr-2"> {{trans('admin.sender_id')}} : </span>
                                                <span> {{ $senderId->sender_id }} </span>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="entity_id">
                                            <p>
                                                <span class="mr-2">{{trans('admin.entity_id')}} : </span>
                                                <span> {{ $senderId->entity_id }} </span>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <div class="description mt-4">
                                    <span class="mr-3" style="font-size: 16px">{{trans('admin.attach_support_documents')}} : {{ isset($senderId) && $senderId->attach_documents ? $senderId->attach_documents : 'No data available' }}</span>
                                    @if($senderId->attach_documents)
                                    <a href="{{asset('uploads/'.$senderId->attach_documents)}}" class="btn btn-primary btn-sm mt-2" target="_blank" download>
                                        {{trans('admin.download')}}
                                    </a>
                                    @endif
                                </div>
                                <div class="description mt-4">
                                    <h5>{{trans('admin.description')}}</h5>
                                    <p>
                                        {{ $senderId->description }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- /.card-body -->
                </div>
                <!-- /.card -->
            </div>
            <!-- /.col -->
        </div>
        <!-- /.row -->
    </section>


@endsection

@section('extra-scripts')
    <script src="{{asset('plugins/datatables/jquery.dataTables.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-responsive/js/dataTables.responsive.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-responsive/js/responsive.bootstrap4.min.js')}}"></script>
    <script src="{{asset('js/readmore.min.js')}}"></script>
@endsection

