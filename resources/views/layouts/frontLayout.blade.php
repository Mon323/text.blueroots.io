<!DOCTYPE html>
@php $siteDirection=isset(json_decode(get_settings('local_setting'))->direction)?json_decode(get_settings('local_setting'))->direction:'ltr'; @endphp
<html lang="en" dir="{{$siteDirection}}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta http-equiv="X-UA-Compatible" content="ie=edge">


    <title>@yield('title')</title>
    @if(get_settings('app_favicon'))
        <link rel="icon" href="{{asset('uploads/'.get_settings('app_favicon'))}}" type="image/x-icon">
    @endif
    <link rel="stylesheet" href="{{asset('front/css/maicons.css')}}">

    {{-- <link rel="stylesheet" href="{{asset('front/css/bootstrap.css')}}"> --}}

    <link rel="stylesheet" href="{{asset('front/css/animate.css')}}">

    <link rel="stylesheet" href="{{asset('front/css/theme.css')}}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" />
    {{-- <link rel="stylesheet"
          href="{{asset('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css')}}"> --}}
    @yield('css')

    @php $themeData=json_decode(get_settings('theme_customize'))?json_decode(get_settings('theme_customize')):'';   $isHome = request()->is('/');  $demo = config('app.demo_mode'); @endphp
        @if(isset($themeData->navbar_color))
        <style>
        .btn{
            background-color: {{$themeData->navbar_color.' !important'}};
            border-color: {{$themeData->navbar_color.' !important'}};
        }
    </style>
        @endif

</head>
<style>
    #banner-section-wrapper{
          width: 100%;
          background-image: url("{{asset('front/img/banner.jpg')}}");
          position: relative;
          padding: 120px 0 0 0;
  }
  .accordion-button{
    background-color: #fff !important;
    color: #5F3CF8!important;
    font-size: 20px !important;
    font-weight: 800 !important;
  }
  .accordion-item{
    margin: 25px 0px !important;
    border: 0px !important;
  }
  .accordion-button:focus {
      z-index: 3;
      border-color: #ffffff !important;
      outline: 0;
      box-shadow: 0 0 0 .25rem rgba(255, 253, 253, 0.25) !important;
  }
  .accordion-button:not(.collapsed) {
      color: #0c63e4;
      background-color: #e7f1ff;
      box-shadow: none !important;
  }
  .accordion-body {
      padding: 0px 20px 20px 20px !important;
      color: #292929e0;
  }
  .navbar-toggler {
      background-color: white !important;
  }
  .navbar-toggler:focus {
      box-shadow: none !important;
  }
  .header-login-signup {
    color: #fff;
    margin-top: 4px;
}
a.header-login {
    color: #fff;
    font-size: 15px;
    font-weight: 500;
    text-decoration: none;
}
    #toast-container{
        z-index: 9999999999999999999999999;
    }
  </style>
<style>
    .img {
        height: 100%;
        width: 100%;
    }
   .home-banner img{
        width: 100%;
    }
   .fadeInRight img{
        width: 100% !important;
    }
    .fadeInLeft{
        max-width: 100%;
            overflow: hidden;
    }
    .fadeInRight{
        max-width: 100%;
        overflow: hidden;
    }
    .logo {
        height: 70px;
        width: auto;
    }
    .logo img{
        width:auto !important;
    }
</style>
<body>

<!-- Back to top button -->
<div class="back-to-top"></div>
<div class="main-header-sec">
    <nav class="navbar custom-navbar navbar-expand-lg navbar-light fixed-top">
      <div class="container">
        @if(get_settings('app_logo'))
        <a class="navbar-brand" href="{{route('home')}}">
            <div class="brand-logo-sec">
              <img src="{{asset('uploads/'.get_settings('app_logo'))}}" class="logo-img" alt="logo">
            </div>
          </a>
        @endif
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarSupportedContent">
          <ul class="navbar-nav ms-auto">
            <li class="nav-item active">
              <a class="nav-link" href="{{ $demo ? route('home', ['type' => 'frontend']) : route('home') }}">Home <span class="sr-only">(current)</span></a>
            </li>
              <li class="nav-item">
                <a class="nav-link" href="{{ url('/') . ($demo ? '?type=frontend#services' : '#services') }}">Services</a>
              </li>
              <li class="nav-item">
                <a class="nav-link" href="{{ url('/') . ($demo ? '?type=frontend#feature' : '#feature') }}">Features</a>
              </li>

              <li class="nav-item">
                <a class="nav-link" href="{{ url('/') . ($demo ? '?type=frontend#price' : '#price') }}">Pricing</a>
              </li>


              <li class="nav-item">
                <a class="nav-link" href="{{ url('/') . ($demo ? '?type=frontend#faq' : '#faq') }}">Faq</a>
              </li>
              <li class="nav-item">
                <a class="nav-link" href="{{ url('/') . ($demo ? '?type=frontend#contact' : '#contact') }}" href="#contact">Contact</a>
              </li>
              @if(!get_settings('for_seller') || get_settings('for_seller') != 'true')
              @foreach(get_pages('header') as $key => $page)
                  <li class="nav-item">
                      <a class="nav-link" href="{{url($page->url)}}">{{$page->name}}</a>
                  </li>
              @endforeach
              @endif
              <li class="nav-item">
                  @if(auth('customer')->check())
                      <a class="btn btn-primary ml-lg-2 demo-remove"
                         href="{{route('customer.dashboard')}}">{{trans('Dashboard')}}</a>
                  @else
                      @if(env('APP_DEMO'))
                          <a class="btn btn-primary ml-lg-2 demo-remove" target="_blank"
                             href="{{route('login.demo')}}">{{trans('admin.login')}}</a>
                      @else
                         <div class="header-login-signup">
                            <a class="ml-lg-2 demo-remove header-login" target="_blank"
                            href="{{route('login')}}">{{trans('admin.login')}}</a>
                            @if(get_settings('registration_status')=='enable')
                            / <a class=" ml-lg-2 demo-remove header-login" target="_blank"
                            href="{{route('pricing')}}">{{trans('admin.sign_up')}}</a>
                            @endif
                         </div>
                      @endif
                  @endif
              </li>
          </ul>
        </div>
      </div>
    </nav>
    @yield('header')
  </div>
@yield('main-section')

@php $template = json_decode(get_settings('template')); @endphp

<footer class="page-footer bg-image" style="background-image: url(../assets/img/world_pattern.svg);">
    <div class="container">
        <div class="row mb-2">
            <div class="col-lg-3 py-3">
                <h3>{{get_settings('app_name')}}</h3>
                <p>
                @if(isset($template) && isset($template->about_us_description))
                   <p>{{$template->about_us_description}}</p>
                    <p>
                        <a href="{{ $demo ? route('about.us', ['type' => 'frontend']) : route('about.us') }}">{{trans('admin.read_more')}}</a>
                    </p>
                    @endif
                    </p>


                    <div class="social-media-button">
                        <a href="#"><span class="mai-logo-facebook-f"></span></a>
                        <a href="#"><span class="mai-logo-twitter"></span></a>
                        <a href="#"><span class="mai-logo-google-plus-g"></span></a>
                        <a href="#"><span class="mai-logo-instagram"></span></a>
                        <a href="#"><span class="mai-logo-youtube"></span></a>
                    </div>
            </div>
            <div class="col-lg-3 py-3">
                <h5>{{trans('admin.more_info')}}</h5>
                <ul class="footer-menu">
                    @foreach(get_pages('footer') as $page)
                    <li>
                        <a href="{{ $demo ? url($page->url) . '?type=frontend' : url($page->url) }}" target="_blank" rel="noopener noreferrer">
                            {{ $page->name }}
                        </a>
                    </li>
                    @endforeach
                </ul>
            </div>
            @php
             $contactData = get_settings('contact_info') ? json_decode(get_settings('contact_info')) : '';
            @endphp
            <div class="col-lg-3 py-3">
                <h5>{{trans('admin.contact')}}</h5>
                    @if(isset($contactData) && isset($contactData->address))
                        {!!clean($contactData->address)!!}

                    @endif

                    @if(isset($contactData) && isset($contactData->phone_number))
                        {!!clean($contactData->phone_number)!!}
                    @endif

                    @if(isset($contactData) && isset($contactData->email_address))
                        {!!clean($contactData->email_address)!!}
                    @endif

            </div>
            <div class="col-lg-3 py-3">
                <h5>{{trans('admin.newsletter')}}</h5>
                <p>{{isset($template->subscribe_title)?$template->subscribe_title:''}}</p>
                <form action="{{route('subscribe.store')}}" method="post">
                    @csrf
                    <input type="email" class="form-control" name="subscribe_email" placeholder="Enter your email..">
                    <button type="submit" class="btn btn-success btn-block mt-2">{{trans('admin.subscribe')}}</button>
                </form>
            </div>
        </div>

        <p class="text-center" id="copyright">{{trans('admin.copyright')}} &copy; {{date('Y')}}
            . {{trans('admin.develop_by')}} <a href="#"
                                               target="_blank">{{get_settings('app_name')}}</a>
        </p>
    </div>
</footer>

<script src="{{asset('front/js/jquery-3.5.1.min.js')}}"></script>

{{-- /* <script src="{{asset('front/js/bootstrap.bundle.min.js')}}"></script> */ --}}
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM" crossorigin="anonymous"></script>


<script src="{{asset('front/js/google-maps.js')}}"></script>

<script src="{{asset('front/js/wow.min.js')}}"></script>

<script src="{{asset('front/js/theme.js')}}"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

@php $allErrors=''; @endphp

@if (isset($errors) && count($errors) > 0)
    @foreach ($errors->all() as $error)
        @php $allErrors.=$error.'<br/>' @endphp
    @endforeach
    <script>
        $(function () {
            toastr.error('{!! clean($allErrors) !!}', 'Failed', {timeOut: 5000});
        });

    </script>
@endif
@if(session()->has('success'))
    <script>
        $(function () {
            toastr.success('{{session()->get('success')}}', 'Success', {
                positionClass: "toast-top-right",
                timeOut: 5e3,
                closeButton: !0,
                debug: !1,
                newestOnTop: !0,
                progressBar: !0,
                preventDuplicates: !0,
                onclick: null,
                showDuration: "300",
                hideDuration: "1000",
                extendedTimeOut: "1000",
                showEasing: "swing",
                hideEasing: "linear",
                showMethod: "fadeIn",
                hideMethod: "fadeOut",
                tapToDismiss: !1
            });
        });

    </script>
@endif

@yield('js')

</body>
</html>
