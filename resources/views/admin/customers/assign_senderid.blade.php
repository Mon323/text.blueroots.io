@extends('layouts.admin')

@section('title')
    {{trans('admin.assign_sender_id')}}
@endsection

@section('extra-css')
    <link rel="stylesheet" href="{{asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css')}}">
    <link rel="stylesheet" href="{{asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css')}}">
@endsection

@section('content')
    <!-- Main content -->
    <section class="content">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">{{trans('admin.assign_sender_id')}}</h2>
                    </div>
                    <!-- /.card-header -->
                    <div class="card-body table-body">
                        <form action="{{route('admin.customer.save.assign.senderid')}}" method="post">
                            @csrf
                            <div class="row">
                                <div class="col-md-6">
                                    <label for="">Customers</label>
                                    <select name="customer_id" class="form-control select2" id="">
                                        @if($customers->isNotEmpty())
                                            @foreach($customers as $customer)
                                                <option value="{{$customer->id}}">{{$customer->email}}</option>
                                            @endforeach
                                        @else
                                            <option value="">{{trans('--No Data Available--')}}</option>
                                        @endif
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="">{{trans('admin.gateway')}}</label>
                                    <select name="dynamic_gateway_id" class="form-control select2" >
                                        @foreach($availableSMSGateway as $gateway)
                                            <option
                                                value="{{$gateway->id}}">{{$gateway->name}}</option>
                                        @endforeach
                                    </select>
                                    <small>
                                        {{trans('admin.sender_id_configure')}}
                                        <a class="text-danger" target="_blank" href="{{route('admin.gateway.index')}}"><b>click here <i class="fas fa-external-link-alt"></i></b></a></small>
                                </div>

                                <div class="col-md-6 mt-3">
                                    <label for="">{{trans('admin.sender_id')}}</label>
                                    <input type="text" class="form-control" name="sender_id"
                                           placeholder="{{trans('admin.enter_sender_id')}}">
                                </div>

                                <div class="col-md-6 mt-3">
                                    <label for="">{{trans('admin.expire_date')}}</label>
                                    <input type="date" value="{{now()->addMonth()->toDateString()}}" name="expire_date"
                                           class="form-control" placeholder="{{trans('admin.enter_expire_date')}}">
                                </div>

                                <div class="col-md-12 mt-3">
                                    <button class="btn btn-primary" type="submit">
                                        {{trans('admin.submit')}}
                                    </button>
                                </div>

                            </div>

                        </form>
                    </div>
                    <!-- /.card-body -->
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
    <script>
        "use strict";
        $('.select2').select2({
            multiple: false
        });
    </script>
@endsection

