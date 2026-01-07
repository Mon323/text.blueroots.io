@extends('layouts.admin')

@section('title', trans('admin.admin_dashboard'))

@section('extra-css')
    <style>
    .cache_clear_btn{
        display: block !important;
    }
    </style>
@endsection

@section('content')
    <!-- Content Header (Page header) -->
    <div class="content-header">

    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <div class="content">
        <div class="container-fluid">

            @if(count($available_setting)>0)
            <div class="row">
                <div class="col-sm-12 ">
                    <div id="settingsCard" class="d-flex flex-column order-manage p-3 align-items-center mb-4 card">
                        <div class="d-flex w-100">
                            <a id="showSettingList" href="javascript:void(0);"
                               class="btn fs-22 py-1 btn-primary px-4 mr-3">{{count($available_setting)}}</a>
                            <h4 class="mb-0">{{trans('Pending Configuration')}}<i
                                    class="fa fa-circle text-primary ml-1 fs-13"></i></h4>
                            <a href="{{route('admin.settings.index')}}" class="ml-auto text-primary font-w500">{{trans('Settings')}}
                                <i class="ti-angle-right ml-1"></i></a>
                        </div>
                        <div class="w-100 p-4" id="setting_list">
                            <ul>
                                @foreach($available_setting as $st)
                                    <li class="incomplete-setting-list"> {{$st}}</li>
                                @endforeach

                            </ul>
                        </div>
                    </div>

                </div>
            </div>
            @endif
            <div class="row">
                <div class="col-lg-3 col-md-6 col-sm-12">
                    <!-- small box -->
                    <div class="small-box">
                        <div class="inner">
                            <p class="dashboard_counter mb-2">{{$newMessageCount}}</p>
                            <p class="counter_text">@lang('admin.dashboard.today_message')</p>
                        </div>
                        <div class="icon today-message-icon">
                            <i class="fa fa-comments" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
                <!-- ./col -->
                <div class="col-lg-3 col-md-6 col-sm-12">
                    <!-- small box -->
                    <div class="small-box">
                        <div class="inner">
                            <p  class="dashboard_counter mb-2">{{$newSentCount}}</p>

                            <p class="counter_text">@lang('admin.dashboard.today_sent')</p>
                        </div>
                        <div class="icon today-sent-icon">
                            <i class="fa fa-paper-plane" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
                <!-- ./col -->
                <div class="col-lg-3 col-md-6 col-sm-12">
                    <!-- small box -->
                    <div class="small-box">
                        <div class="inner">
                            <p  class="dashboard_counter mb-2">{{$totalInbox}}</p>

                            <p class="counter_text">@lang('admin.dashboard.total_inbox')</p>
                        </div>
                        <div class="icon total-inbox-icon">
                            <i class="fa fa-inbox" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
                <!-- ./col -->
                <div class="col-lg-3 col-md-6 col-sm-12">
                    <!-- small box -->
                    <div class="small-box">
                        <div class="inner">
                            <p class="dashboard_counter mb-2">{{$totalSent}}</p>

                            <p class="counter_text">@lang('admin.dashboard.total_sent')</p>
                        </div>
                        <div class="icon total-sent-icon">
                            <i class="fa fa-share-square" aria-hidden="true"></i>
                        </div>
                      </div>
                </div>
                <!-- ./col -->
                <!-- ./col -->
                <div class="col-lg-3 col-md-6 col-sm-12">
                    <!-- small box -->
                    <div class="small-box">
                        <div class="inner">
                            <p class="dashboard_counter mb-2">{{$active_customers}}</p>

                            <p class="counter_text">@lang('admin.total_active_customer')</p>
                        </div>
                        <div class="icon today-sent-icon">
                            <i class="fa fa-user" aria-hidden="true"></i>
                        </div>
                      </div>
                </div>
                <!-- ./col -->
                <!-- ./col -->
                <div class="col-lg-3 col-md-6 col-sm-12">
                    <!-- small box -->
                    <div class="small-box">
                        <div class="inner">
                            <p class="dashboard_counter mb-2">{{$inactive_customers}}</p>

                            <p class="counter_text">@lang('admin.total_inactive_customer')</p>
                        </div>
                        <div class="icon total-inbox-icon">
                            <i class="fa fa-user-times" aria-hidden="true"></i>
                        </div>
                      </div>
                </div>
                <!-- ./col -->
                <div class="col-lg-3 col-md-6 col-sm-12">
                    <!-- small box -->
                    <div class="small-box">
                        <div class="inner">
                            <p class="dashboard_counter mb-2">{{$active_reseller}}</p>

                            <p class="counter_text">@lang('admin.total_active_resller')</p>
                        </div>
                        <div class="icon today-message-icon">
                            <i class="fa fa-user-plus" aria-hidden="true"></i>
                        </div>
                      </div>
                </div>
                <!-- ./col -->
                <div class="col-lg-3 col-md-6 col-sm-12">
                    <!-- small box -->
                    <div class="small-box">
                        <div class="inner">
                            <p class="dashboard_counter mb-2">{{$inactive_reseller}}</p>

                            <p class="counter_text">@lang('admin.total_inactive_resller')</p>
                        </div>
                        <div class="icon today-message-icon">
                            <i class="fa fa-ban" aria-hidden="true"></i>
                        </div>
                      </div>
                </div>
            </div>


            <div class="row">

                <div class="col-sm-6">
                    <div class="card">
                        <div class="card-header border-0">
                            <h3 class="card-title">
                                <i class="fas fa-th mr-1"></i>
                                @lang('admin.dashboard.inbox')
                            </h3>

                            <div class="card-tools">
                                <button type="button" class="btn bg-primary btn-sm" data-card-widget="collapse">
                                    <i class="fas fa-minus"></i>
                                </button>
                                <button type="button" class="btn bg-primary btn-sm" data-card-widget="remove">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <canvas class="chart admin-dashboard-canvas" id="line-chart" ></canvas>
                        </div>
                        <!-- /.card-body -->

                        <!-- /.card-footer -->
                    </div>
                    <!-- /.card -->
                </div>

                <div class="col-sm-6">
                    <div class="card">
                        <div class="card-header border-0">
                            <h3 class="card-title">
                                <i class="fas fa-th mr-1"></i>
                                @lang('admin.dashboard.sent')
                            </h3>

                            <div class="card-tools">
                                <button type="button" class="btn bg-primary btn-sm" data-card-widget="collapse">
                                    <i class="fas fa-minus"></i>
                                </button>
                                <button type="button" class="btn bg-primary btn-sm" data-card-widget="remove">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <canvas class="chart admin-dashboard-canvas" id="sent-chart"></canvas>
                        </div>
                        <!-- /.card-body -->

                        <!-- /.card-footer -->
                    </div>
                    <!-- /.card -->
                </div>

            </div>

            <div class="row mt-3">
                <div class="col-lg-4">
                    <div class="card pt-2">
                        <div id="chart-one">
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card pt-2">
                        <div id="chart-two"></div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card pt-2">
                        <div id="chart-three"></div>
                    </div>
                </div>
            </div>
            <!-- /.row -->
        </div><!-- /.container-fluid -->
    </div>
    <!-- /.content -->
@endsection

@section('extra-scripts')
    <script src="{{asset('plugins/chart.js/Chart.min.js')}}"></script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script>
        "use strict";
        // Sales graph chart
        var salesGraphChartCanvas = $('#line-chart').get(0).getContext('2d');
        var sentCanvas = $('#sent-chart').get(0).getContext('2d');
        //$('#revenue-chart').get(0).getContext('2d');

        var salesGraphChartData = {
            labels: @json($weekDates),
            datasets: [
                {
                    label: 'SMS',
                    fill: false,
                    borderWidth: 2,
                    lineTension: 0,
                    spanGaps: true,
                    borderColor: '#7367F0',
                    pointRadius: 3,
                    pointHoverRadius: 7,
                    pointColor: '#636363',
                    pointBackgroundColor: '#636363',
                    data: @json($chart_inbox)
                }
            ]
        }

        var sentGraphChartData = {
            labels: @json($weekDates),
            datasets: [
                {
                    label: 'SMS',
                    fill: false,
                    borderWidth: 2,
                    lineTension: 0,
                    spanGaps: true,
                    borderColor: '#7367F0',
                    pointRadius: 3,
                    pointHoverRadius: 7,
                    pointColor: '#636363',
                    pointBackgroundColor: '#636363',
                    data: @json($chart_sent)
                }
            ]
        }

        var salesGraphChartOptions = {
            maintainAspectRatio: false,
            responsive: true,
            legend: {
                display: false,
            },
            scales: {
                xAxes: [{
                    ticks: {
                        fontColor: '#636363',
                    },
                    gridLines: {
                        display: false,
                        color: '#636363',
                        drawBorder: false,
                    }
                }],
                yAxes: [{
                    ticks: {
                        stepSize: 5000,
                        fontColor: '#636363',
                    },
                    gridLines: {
                        display: true,
                        color: '#636363',
                        drawBorder: false,
                    }
                }]
            }
        }

        var sentGraphChartOptions = {
            maintainAspectRatio: false,
            responsive: true,
            legend: {
                display: false,
            },
            scales: {
                xAxes: [{
                    ticks: {
                        fontColor: '#636363',
                    },
                    gridLines: {
                        display: false,
                        color: '#636363',
                        drawBorder: false,
                    }
                }],
                yAxes: [{
                    ticks: {
                        stepSize: 5000,
                        fontColor: '#636363',
                    },
                    gridLines: {
                        display: true,
                        color: '#636363',
                        drawBorder: false,
                    }
                }]
            }
        };


        var salesGraphChart = new Chart(salesGraphChartCanvas, {
                type: 'line',
                data: salesGraphChartData,
                options: salesGraphChartOptions
            }
        );

        var sentGraphChart = new Chart(sentCanvas, {
                type: 'line',
                data: sentGraphChartData,
                options: sentGraphChartOptions
            }
        );
    </script>
    <script>

                var countryOptions = {
                    series: @json($country_number),
                    chart: {
                        type: 'donut',
                    },
                    colors: ['#006BFF', '#01204E'],
                    labels: @json($country_name),
                    title: {
                        text: 'Country',
                        align: 'center'
                    },
                    responsive: [{
                        breakpoint: 480,
                        options: {
                            chart: {
                                width: 300,
                                align: 'center'
                            }
                        }
                    }],
                    legend: {
                        show: false
                    },
                    dataLabels: {
                        enabled: true
                    },
                    tooltip: {
                        enabled: true
                    }
                };

                var countrychart = new ApexCharts(document.querySelector("#chart-one"), countryOptions);
                countrychart.render();

                var browserOptions = {
                    series: @json($browser_number),
                    chart: {
                        type: 'donut',
                    },
                    colors: ['#006BFF', '#01204E'],
                    labels:@json($browser_name),
                    title: {
                        text: 'Browser',
                        align: 'center'
                    },
                    responsive: [{
                        breakpoint: 480,
                        options: {
                            chart: {
                                width: 300,
                                align: 'center'
                            }
                        }
                    }],
                    legend: {
                        show: false
                    },
                    dataLabels: {
                        enabled: true
                    },
                    tooltip: {
                        enabled: true
                    }
                };

                var browserchart = new ApexCharts(document.querySelector("#chart-two"), browserOptions);
                browserchart.render();

                var osOptions = {
                    series: @json($os_number),
                    chart: {
                        type: 'donut',
                    },
                    colors: ['#006BFF', '#01204E'],
                    labels:@json($os_name),
                    title: {
                        text: 'Operating System',
                        align: 'center'
                    },
                    responsive: [{
                        breakpoint: 480,
                        options: {
                            chart: {
                                width: 300,
                                align: 'center'
                            }
                        }
                    }],
                    legend: {
                        show: false
                    },
                    dataLabels: {
                        enabled: true
                    },
                    tooltip: {
                        enabled: true
                    }
                };

                var oschart = new ApexCharts(document.querySelector("#chart-three"), osOptions);
                oschart.render();
    </script>
@endsection

