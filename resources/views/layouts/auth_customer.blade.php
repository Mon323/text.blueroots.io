<!DOCTYPE html>
@php $siteDirection=isset(json_decode(get_settings('local_setting'))->direction)?json_decode(get_settings('local_setting'))->direction:'ltr'; @endphp
<html lang="en" dir="{{$siteDirection}}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>@yield('title')</title>
    <!-- Tell the browser to be responsive to screen width -->
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{asset('plugins/fontawesome-free/css/all.min.css')}}">
    <!-- Ionicons -->
    <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
    <!-- icheck bootstrap -->
    <link rel="stylesheet" href="{{asset('plugins/icheck-bootstrap/icheck-bootstrap.min.css')}}">
    <!-- Theme style -->
    <link rel="stylesheet" href="{{asset('plugins/toastr/toastr.min.css')}}">
    <link rel="shortcut icon" href="{{asset('uploads/'.get_settings('app_favicon'))}}" type="image/x-icon">

    <link rel="stylesheet" href="{{asset('css/adminlte.min.css')}}">
    <link rel="stylesheet" href="{{asset('css/custom.css')}}">
    <!-- Google Font: Source Sans Pro -->
    <link href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@500&family=Montserrat:wght@200&display=swap" rel="stylesheet">
    @yield('extra-style')

    @php $themeData=json_decode(get_settings('theme_customize'))?json_decode(get_settings('theme_customize')):''; @endphp
    <style>
        @if(isset($themeData->navbar_color))
        button {
            background-color: {{$themeData->navbar_color.' !important'}};
            border-color: {{$themeData->navbar_color.' !important'}};
        }
        a {
            color: {{$themeData->navbar_color.' !important'}};
        }
        @endif
        /* Modern auth layout overrides */
        .login-body{
            width: 100%;
            max-width: 420px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            padding: 2rem 1.75rem;
            margin: 1rem;
        }

        .col-lg-5 {
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            padding: 1rem !important;
            background: transparent;
        }
        .login-img{
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 50%, #60a5fa 100%);
            display: flex !important;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 4rem 3rem;
            position: relative;
            overflow: hidden;
            height: 100vh;
            width: 100%;
        }
        .login-img::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="0.5"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>') repeat;
            opacity: 0.3;
        }
        body{
            overflow-x: hidden !important;
            overflow-y: auto !important;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif !important;
            font-weight: 400 !important;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334155 100%) !important;
            min-height: 100vh;
            margin: 0;
            padding: 0;
        }

        .login-alien {
            margin: 0 !important;
            padding: 0 !important;
            min-height: 100vh;
            width: 100% !important;
            max-width: 100% !important;
        }

        .login-alien .col-lg-5,
        .login-alien .col-lg-7 {
            padding: 0 !important;
            height: 100vh;
        }
        input.form-control,input.form-control::placeholder {
            font-size: 15px !important;
            font-weight: 400 !important;
        }

        /* Enhanced Welcome Text Styling */
        .login-logo {
            text-align: center !important;
            margin-bottom: 2rem !important;
        }

        .welcome-text {
            font-size: 1rem !important;
            color: #6b7280 !important;
            font-weight: 500 !important;
            margin-bottom: 0.5rem !important;
            letter-spacing: 0.025em !important;
        }

        .app-name {
            color: #1e40af !important;
            text-decoration: none !important;
            font-weight: 800 !important;
            font-size: 1.875rem !important;
            display: block !important;
            line-height: 1.2 !important;
            letter-spacing: -0.025em !important;
            transition: all 0.3s ease !important;
        }

        .app-name:hover {
            color: #1d4ed8 !important;
            text-decoration: none !important;
            transform: scale(1.02);
        }

        .app-name b {
            font-weight: 800 !important;
        }
        @media (max-width: 768px){
            .login-alien .col-lg-7 {
                display: none !important;
            }
            .login-alien .col-lg-5 {
                max-width: 100% !important;
                flex: 0 0 100% !important;
                height: 100vh !important;
            }
            .login-alien{
                margin: 0 !important;
                padding: 0 !important;
            }
            .col-lg-5 {
                padding: 1rem !important;
            }
            .login-body {
                max-width: 95% !important;
                padding: 1.5rem 1.25rem !important;
                margin: 0.5rem !important;
                border-radius: 16px !important;
            }
            .welcome-text {
                font-size: 0.9375rem !important;
            }
            .app-name {
                font-size: 1.625rem !important;
            }
            .login-logo {
                margin-bottom: 1.5rem !important;
            }
        }
    </style>
</head>
<body class="hold-transition">
    <div class="row login-alien">
        <div class="col-lg-5 m-auto d-flex justify-content-center">
            <div class="login-body">
                <div class="login-logo">
                    <div class="welcome-text">Welcome to</div>
                    <a href="{{route('login')}}" class="app-name"><b>{{get_settings('app_name')}}</b></a>
                </div>
                @if(env('APP_DEMO'))
                <div class="demo-access-section text-center p-3">

                    <a href="{{route('demo.login')}}" class="btn btn-primary font-we"><strong>User Login</strong></a>

                    <a href="{{route('demo.login',['type'=>'admin'])}}" class="btn btn-success ml-3"><strong>Admin Login</strong></a>

                </div>
                @endif

                @yield('content')
            </div>

        </div>
        <div class="col-lg-7">
            <div class="login-img">
                <div style="position: relative; z-index: 2; text-align: center; color: white; max-width: 400px;">
                    <!-- Main SMS Icon -->
                    <div style="width: 120px; height: 120px; background: rgba(255, 255, 255, 0.1); border-radius: 30px; display: flex; align-items: center; justify-content: center; margin: 0 auto 2.5rem; backdrop-filter: blur(10px); border: 2px solid rgba(255, 255, 255, 0.2);">
                        <i class="fas fa-comments" style="font-size: 3.5rem; color: white; opacity: 0.9;"></i>
                    </div>

                    <!-- Title and Subtitle -->
                    <h1 style="font-size: 2.75rem; font-weight: 800; margin-bottom: 1rem; line-height: 1.1; text-shadow: 0 2px 4px rgba(0,0,0,0.1);">Nexus SMS</h1>
                    <p style="font-size: 1.125rem; margin-bottom: 3rem; opacity: 0.85; line-height: 1.5;">Professional messaging platform for modern businesses</p>

                    <!-- Simple Feature Icons -->
                    <div style="display: flex; justify-content: center; gap: 3rem; margin-bottom: 3rem;">
                        <div style="text-align: center;">
                            <div style="width: 50px; height: 50px; background: rgba(255, 255, 255, 0.15); border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 0.75rem;">
                                <i class="fas fa-rocket" style="font-size: 1.25rem; color: white;"></i>
                            </div>
                            <span style="font-size: 0.875rem; opacity: 0.8; color: white;">Fast Delivery</span>
                        </div>

                        <div style="text-align: center;">
                            <div style="width: 50px; height: 50px; background: rgba(255, 255, 255, 0.15); border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 0.75rem;">
                                <i class="fas fa-shield-alt" style="font-size: 1.25rem; color: white;"></i>
                            </div>
                            <span style="font-size: 0.875rem; opacity: 0.8; color: white;">Secure</span>
                        </div>

                        <div style="text-align: center;">
                            <div style="width: 50px; height: 50px; background: rgba(255, 255, 255, 0.15); border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 0.75rem;">
                                <i class="fas fa-chart-line" style="font-size: 1.25rem; color: white;"></i>
                            </div>
                            <span style="font-size: 0.875rem; opacity: 0.8; color: white;">Analytics</span>
                        </div>
                    </div>

                    <!-- Simple Stats -->
                    <div style="border-top: 1px solid rgba(255, 255, 255, 0.2); padding-top: 2rem;">
                        <div style="font-size: 1.5rem; font-weight: 700; margin-bottom: 0.5rem;">99.9% Uptime</div>
                        <div style="font-size: 0.9375rem; opacity: 0.7;">Trusted by businesses worldwide</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<!-- /.login-box -->

<!-- jQuery -->
<script src="{{asset('plugins/jquery/jquery.min.js')}}"></script>
<!-- Bootstrap 4 -->
<script src="{{asset('plugins/bootstrap/js/bootstrap.bundle.min.js')}}"></script>
<!-- AdminLTE App -->
<script src="{{asset('js/adminlte.min.js')}}"></script>

@if(session()->has('success') || session()->has('fail') || count($errors)>0)
    <x-alert :type="session()->get('success')?'success':'danger'" :is-errors="$errors" :message="session()->get('success')??session()->get('fail')"/>
@endif
@yield('extra-script')

</body>
</html>
