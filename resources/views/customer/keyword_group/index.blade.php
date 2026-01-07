@extends('layouts.customer')

@section('title') Keyword Group @endsection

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
                        <h2 class="card-title">@lang('customer.list')</h2>
                        <div class="float-right">
                            <a class="btn btn-primary create_new" href="#">@lang('customer.new_keyword')</a>
                        </div>
                    </div>
                    <!-- /.card-header -->
                    <div class="card-body">
                        <table id="keywordGroup" class="table table-striped table-bordered dt-responsive nowrap">
                            <thead>
                            <tr>
                                <th>{{trans('customer.name')}}</th>
                                <th>@lang('customer.keyword')</th>
                                <th>{{trans('customer.status')}}</th>
                                <th>@lang('customer.action')</th>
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
    <div class="modal fade" id="keywordModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <form action="{{route('customer.keyword.group.store')}}" method="POST">
                    @csrf
                    <div class="hidden-section">
                        <input type="hidden" name="id" id="keyword_id" value="">
                    </div>

                    <div class="modal-header">
                        <h5 class="modal-title" id="exampleModalLongTitle">{{trans('customer.Keyword_Group')}}</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="">{{trans('customer.name')}}</label>
                            <input type="text" class="form-control" name="name">
                        </div>

                        <div class="form-group">
                            <label for="">{{trans('customer.keyword')}}</label>
                            <input type="text" class="form-control" id="ex_keywords" name="keywords" placeholder="Multiple Keyword Seperated By Comma(,)">
                        </div>

                        <div class="form-group">
                            <label for="">{{trans('admin.status')}}</label>
                            <select name="status" class="form-control status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>


                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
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
    <script src="{{asset('js/readmore.min.js')}}"></script>

    <script>
        "use strict";
        $('#keywordGroup').DataTable({
            processing: true,
            serverSide: true,
            responsive:true,
            ajax:'{{route('customer.get.all.keyword.group')}}',
            columns: [
                { "data": "name" },
                { "data": "keyword" },
                { "data": "status" },
                { "data": "action" },
            ],
            fnInitComplete: function(oSettings, json) {
                $(".show-more").css('overflow', 'hidden').readmore({collapsedHeight: 20,moreLink: '<a href="#">More</a>',lessLink: '<a href="#">Less</a>'});
            }
        });


        $(document).ready(function(){
            $('#keywords').select2({
                multiple:true,
                placeholder:'--Select an keyword--'
            })
        })

        $(document).on('click', '.create_new', function(e){
            e.preventDefault();


            $('#keywords').val([]);
            $('#keywords').trigger('change');

            $('input[name=name]').val('')
            $('select[name=status]').val('active').trigger('change')
            $('#keyword_id').val('');


            $('#keywordModal').modal('show');
        });

        $(document).on('click', '.edit_data', function(e){
            e.preventDefault();

            const id=$(this).attr('data-id');
            const name=$(this).attr('data-name')
            const status=$(this).attr('data-status')
            const keywords=$(this).attr('data-keywords')
            const explode_keywords=$(this).attr('data-keywords')


            $('input[name=name]').val(name)
            $('select[name=status]').val(status)
            $('#ex_keywords').val(explode_keywords)
            $('#keyword_id').val(id);

            $('#keywordModal').modal('show');
        });


    </script>
@endsection
