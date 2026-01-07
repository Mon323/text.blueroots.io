@extends('layouts.admin')

@section('title')
    {{trans('admin.Message_Reports')}}
@endsection

@section('extra-css')
    <link rel="stylesheet" href="{{asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css')}}">
    <link rel="stylesheet" href="{{asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css')}}">
    <link rel="stylesheet" href="{{asset('plugins/daterangepicker/daterangepicker.css')}}">
    <link rel="stylesheet" href="{{asset('plugins/bootstrap-datetimepicker/css/bootstrap-datetimepicker.css')}}">
    <link rel="stylesheet" href="{{asset('/css/custom_modal.css')}}">

    <style>
        .daterangepicker.show-calendar{
            top: 226.391px !important;
        }
        .custom-box-shadow{
            background: #f5f1f1 !important;
        }
        .total-accumulated-sms {
        background: #5b73e8;
        padding: 4px 8px;
        color: #fff;
        border-radius: 3px;
    }
    </style>
@endsection

@section('content')
    <!-- Main content -->
    <section class="content">
        <div class="row">
            <div class="col-12 mt-3">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">
                            {{trans('admin.Message_Reports')}}
                        </h2>
                        <div class="float-right">
                            <span id="download-message-report-sec"></span>
                            <button type="button" class="btn btn-primary show_filter_modal">
                                <i class="fa fa-filter mr-2" aria-hidden="true"></i> {{trans('admin.filter')}}
                            </button>
                        </div>
                        <div class="float-right w-100 text-right" id="show_total_sms">

                        </div>
                    </div>

                    <!-- /.card-header -->
                    <div class="card-body table-body">
                        <table id="contacts" class="table table-striped table-bordered dt-responsive nowrap">
                            <thead>
                            <tr>
                                <th>{{trans('admin.profile')}}</th>
                                <th>{{trans('admin.details')}}</th>
                                <th>{{trans('admin.from')}}</th>
                                <th>{{trans('admin.to')}}</th>
                                <th>{{trans('admin.status')}}</th>
                                <th>{{trans('admin.sms_count')}}</th>
                                <th>{{trans('admin.title_sms')}}</th>
                                <th>{{trans('admin.sms_content')}}</th>
                                <th>{{trans('admin.character_count')}}</th>
                            </tr>

                            </thead>

                        </table>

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

    <!-- Modal -->
    <div class="modal right fade" id="filterModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel2">
        <div class="modal-dialog" role="document">
            <div class="modal-content">

                <div class="modal-header justify-content-center bg-primary">
                    <h4 class="modal-title text-white" id="myModalLabel2">     {{trans('admin.Message_Reports')}}  </h4>
                </div>

                <div class="modal-body">
                    <div class="container">
                        <form action="">
                            <div class="row">
                                <div class="col-md-12">
                                    <label for="">{{trans('admin.Date')}}</label>
                                    <div class="input-group">
                                        <input type="text" value="{{isset($request_data['date'])?$request_data['date']:''}}" name="date"
                                               class="form-control pull-right" id="reservation">
                                    </div>
                                </div>
                                <div class="col-md-12 mt-3">
                                    <label for=""> {{trans('admin.customers.customer')}} </label>
                                    <select name="customer_id" id="customers" class="form-control select2-single">
                                        <option value="">--{{trans('admin.customers.customer')}}--</option>
                                        @foreach($customers as $customer)
                                            <option {{isset($request_data['customer_id']) && $request_data['customer_id']==$customer->id?'selected':''}}
                                                    value="{{$customer->id}}">{{$customer->full_name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-12 mt-3">
                                    <div class="form-group">
                                        <label for="">{{trans('admin.status')}}</label>
                                        <select name="destination" id="" class="form-control">
                                            <option  value="">--{{trans('admin.select_status')}}--</option>
                                            <option {{isset($request_data['destination']) && $request_data['destination']=='failed'?'selected':''}} value="failed">
                                                {{trans('admin.failed')}}</option>
                                            <option {{isset($request_data['destination']) && $request_data['destination']=='sent'?'selected':''}} value="sent">
                                                {{trans('admin.sent')}}</option>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="">{{trans('admin.type')}}</label>
                                        <select name="type" id="" class="form-control">
                                            <option  value="">--{{trans('admin.select_type')}}--</option>
                                            <option {{isset($request_data['type']) && $request_data['type']=='plain_sms'?'selected':''}} value="plain_sms">{{trans('admin.plain_sms')}}</option>
                                            <option {{isset($request_data['type']) && $request_data['type']=='whatsapp_sms'?'selected':''}} value="whatsapp_sms">
                                                {{trans('admin.whatsapp_sms')}}</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="col-md-6 pt-2">
                                    <button class="btn btn-danger btn-sm mt-4 d-block w-100 closeFilterModal" type="button">
                                        {{trans('admin.close')}}</button>
                                </div>
                                <div class="col-md-6 pt-2">
                                    <button class="btn btn-primary btn-sm mt-4 d-block w-100 float-right" type="submit">
                                        {{trans('admin.filter')}}</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

            </div><!-- modal-content -->
        </div><!-- modal-dialog -->
    </div>
    <!-- modal -->
@endsection

@section('extra-scripts')
    <script src="{{asset('plugins/datatables/jquery.dataTables.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-responsive/js/dataTables.responsive.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-responsive/js/responsive.bootstrap4.min.js')}}"></script>
    <script src="{{asset('plugins/daterangepicker/moment.min.js')}}"></script>
    <script src="{{asset('plugins/daterangepicker/daterangepicker.js')}}"></script>
    <script src="{{asset('plugins/bootstrap-datetimepicker/js/bootstrap-datetimepicker.min.js')}}"></script>
    <script>
        "use strict";
        let orderDataTable='';
        const queryString=window.location.search;

        orderDataTable=  $('#contacts').DataTable({
            processing: true,
            serverSide: true,
            responsive:true,
            ajax:'{{route('admin.message.getall.reports')}}'+queryString,

            columns: [
                { "data": "profile" },
                { "data": "details" },
                { "data": "from" },
                { "data": "to" },
                { "data": "status" },
                { "data": "total" },
                { "data": "title_sms" },
                { "data": "body" },
                { "data": "characters_count" },
            ],
        });

        //Date range picker
        $('#reservation').daterangepicker();

        $(document).ready(function(){
            $('#reservation').val('');
        });
        $(document).on('click','.cancelBtn', function (e){
            $('#reservation').val('');
        });
        $(document).on('click','.show_filter_modal', function (e){
            $('#filterModal').modal('show');
        });
        $(document).on('click','.closeFilterModal', function (e){
            $('#filterModal').modal('hide');
        });
        $('.select2-single').select2({
            multiple:false
        });
    </script>
@endsection
