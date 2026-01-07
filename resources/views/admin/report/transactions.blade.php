@extends('layouts.admin')

@section('title')
    @if(request()->get('type') && request()->get('type')=='plan')
        {{trans('admin.Plan_Reports')}}
    @elseif(request()->get('type') && request()->get('type')=='top_up')
        {{trans('admin.Topup_Reports')}}
    @elseif(request()->get('type') && request()->get('type')=='message')
        {{trans('admin.Message_Reports')}}
    @else
        {{trans('admin.reports')}}
    @endif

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
                            @if(request()->get('type') && request()->get('type')=='plan')
                                {{trans('admin.Plan_Reports')}}
                            @elseif(request()->get('type') && request()->get('type')=='top_up')
                                {{trans('admin.Topup_Reports')}}
                            @elseif(request()->get('type') && request()->get('type')=='message')
                                {{trans('admin.Message_Reports')}}
                            @else
                                {{trans('admin.reports')}}
                            @endif
                        </h2>
                        <div class="float-right">
                            <button type="button" class="btn btn-primary show_filter_modal">
                                <i class="fa fa-filter mr-2" aria-hidden="true"></i> {{trans('admin.filter')}}
                            </button>
                        </div>
                    </div>

                    <!-- /.card-header -->
                    <div class="card-body table-body">
                        <table id="contacts" class="table table-striped table-bordered dt-responsive nowrap">
                            <thead>
                            <tr>
                                <th>{{trans('admin.profile')}}</th>
                                <th>{{trans('admin.type')}}</th>
                                <th>{{trans('admin.status')}}</th>
                                <th>{{trans('admin.amount')}}</th>
                                <th>{{trans('admin.transaction_id')}}</th>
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
                    <h5 class="modal-title text-white" id="myModalLabel2">  {{trans('admin.reports')}}</h5>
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
                                    <label for=""> {{trans('admin.customers.customer')}}</label>
                                    <select name="customer_id" id="customers" class="form-control">
                                        <option value="">--{{trans('admin.customers.customer')}}--</option>
                                        @foreach($customers as $customer)
                                            <option {{isset($request_data['customer_id']) && $request_data['customer_id']==$customer->id?'selected':''}}
                                                    value="{{$customer->id}}">{{$customer->full_name}}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-12 mt-3">
                                    <label for="">{{trans('admin.type')}}</label>
                                    <select  name="main_type" id="allType" class="form-control">
                                        <option value="">--{{trans('admin.type')}}--</option>
                                        <option {{isset($request_data['main_type']) && $request_data['main_type']=='top_up'?'selected':''}} value="top_up">{{trans('admin.top_up')}}</option>
                                        <option {{isset($request_data['main_type']) && $request_data['main_type']=='plan'?'selected':''}} value="plan">{{trans('admin.plan')}}</option>
                                        <option {{isset($request_data['main_type']) && $request_data['main_type']=='number'?'selected':''}} value="number">
                                            {{trans('admin.numbers.number')}}</option>
                                    </select>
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
            ajax:'{{route('admin.get.all.transactions')}}'+queryString,

            columns: [
                { "data": "profile" },
                { "data": "type" },
                { "data": "status" },
                { "data": "amount" },
                { "data": "transaction_id" },
            ]
        });

        $(document).on('change', '#allType', function(){
            let  type = $(this).val();

            if(type=='plan'){
                $('.sub_type_section').addClass('d-none');
                $('.emptySection').removeClass('d-none');
            }else{
                $('.emptySection').addClass('d-none');
                $('.sub_type_section').removeClass('d-none');
            }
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
        $('select[name=customer_id]').select2({
            multiple:false
        })

    </script>
@endsection

