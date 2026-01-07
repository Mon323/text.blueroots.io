@extends('layouts.admin')

@section('title') {{trans('admin.master_reseller')}} @endsection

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
                        <h2 class="card-title">{{trans('admin.master_reseller')}}</h2>
                        <a class="btn btn-primary float-right" href="{{route('admin.customers.create')}}">@lang('admin.form.button.new')</a>
                    </div>
                    <!-- /.card-header -->
                    <div class="card-body table-body">
                        <table id="customers" class="table table-striped table-bordered dt-responsive nowrap">
                            <thead>
                            <tr>
                                <th>@lang('admin.profile')</th>
                                <th>@lang('admin.plan_details')</th>
                                <th>{{trans('admin.wallet_details')}}</th>
                                <th>@lang('admin.table.status')</th>
                                <th>@lang('admin.table.action')</th>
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

    <div class="modal fade" id="addSubstrack" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle"
         aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">

            <div class="modal-content">
                <form action="{{route('admin.customer.credit.subtract')}}" method="post">
                    @csrf
                    <input type="hidden" name="customer_id">
                    <div class="modal-header">
                        <h5 class="modal-title" id="exampleModalLongTitle">{{trans('admin.add_subtract')}}</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                          <div> <strong>{{trans('admin.sender_id_credit')}}:</strong> <span class="masking_credit"></span> </div>
                          <div> <strong>{{trans('admin.non_sender_id_credit')}}:</strong> <span class="non_masking_credit"></span> </div>
                          <div> <strong>{{trans('admin.whatsapp_credit')}}:</strong> <span class="whatsapp_credit"></span> </div>
                        </div>

                        <div class="form-group mt-2">
                            <label for="">{{trans('admin.select_type')}}</label>
                            <select name="select_type" class="form-control">
                                <option value="add">{{trans('admin.add')}}</option>
                                <option value="subtract">{{trans('admin.subtract')}}</option>
                            </select>
                        </div>

                        <div class="row custom_credit credit_add" id="addSection">
                            <div class="col-md-4 form-group">
                                <label for="">{{trans('admin.sender_id_credit')}}</label>
                                <input type="number" class="form-control" placeholder="{{trans('admin.enter_sender_id_credit')}}" name="masking_credit">
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="">{{trans('admin.non_sender_id_credit')}}</label>
                                <input type="number" class="form-control" placeholder="{{trans('admin.enter_non_sender_id_credit')}}" name="non_masking_credit">
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="">{{trans('admin.whatsapp_credit')}}</label>
                                <input type="number" class="form-control" placeholder="{{trans('admin.enter_whatsapp_credit')}}" name="whatsapp_credit">
                            </div>
                        </div>

                        <div class="row custom_credit credit_subtract" id="subtractSection" style="display: none">
                            <div class="col-md-4 form-group">
                                <label for="">{{trans('admin.sender_id_credit')}}</label>
                                <input type="number" class="form-control" placeholder="{{trans('admin.enter_sender_id_credit')}}" name="pre_masking_credit">
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="">{{trans('admin.non_sender_id_credit')}}</label>
                                <input type="number" class="form-control" placeholder="{{trans('admin.enter_non_sender_id_credit')}}" name="pre_non_masking_credit">
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="">{{trans('admin.whatsapp_credit')}}</label>
                                <input type="number" class="form-control" placeholder="{{trans('admin.enter_whatsapp_credit')}}" name="pre_whatsapp_credit">
                            </div>
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">{{trans('admin.close')}}</button>
                        <button type="submit" class="btn btn-primary">{{trans('admin.save')}}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@section('extra-scripts')
    <script src="{{asset('plugins/datatables/jquery.dataTables.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-responsive/js/dataTables.responsive.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-responsive/js/responsive.bootstrap4.min.js')}}"></script>

    <script>
        "use strict";
        $('#customers').DataTable({
            processing: true,
            serverSide: true,
            responsive:true,
            ajax:'{{route('admin.customer.get.all',['type'=>'master_reseller'])}}',
            columns: [
                { "data": "profile" },
                { "data": "plan_details" },
                { "data": "unit" },
                { "data": "status" },
                { "data": "action" },
            ]
        });

        $(document).on('click', '.addSubstract', function (e){

            const id = $(this).attr('data-id');
            $('input[name=customer_id]').val(id);

            $.ajax({
                type:'GET',
                url:'{{route('admin.customer.get.info')}}',
                data:{
                    id:id
                },
                success:function(res){

                    if(res.data.masking){
                        $('.masking_credit').text(res.data.masking);
                        $('input[name=pre_masking_credit]').val(res.data.masking);
                    }
                    if(res.data.non_masking){
                        $('.non_masking_credit').text(res.data.non_masking);
                        $('input[name=pre_non_masking_credit]').val(res.data.non_masking);
                    }
                    if(res.data.whatsapp_credit){
                        $('.whatsapp_credit').text(res.data.whatsapp_credit);
                        $('input[name=pre_whatsapp_credit]').val(res.data.whatsapp_credit);
                    }else{
                        $('.whatsapp_credit').text('0');
                    }

                }

            });

            $('#addSubstrack').modal('show');
        })

        $(document).on('change', 'select[name=select_type]', function (e){
            const type= $(this).val();
            $('.custom_credit').hide();

            $('.credit_'+type).show();

        })
    </script>
@endsection

