@extends('layouts.frontLayout')

@section('title')
{{get_settings('app_name')}} - Professional SMS Platform for Political Campaigns
@endsection

@section('css')
<style>
    :root {
        --nexus-primary: #1e40af;
        --nexus-primary-dark: #1e3a8a;
        --nexus-gradient: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
        --nexus-light: #eff6ff;
    }

    .hero-section {
        background: var(--nexus-gradient);
        min-height: 100vh;
        display: flex;
        align-items: center;
        position: relative;
        overflow: hidden;
    }

    .hero-section::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 1000"><polygon fill="rgba(255,255,255,0.05)" points="0,0 1000,300 1000,1000 0,700"/></svg>');
        background-size: cover;
    }

    .hero-content {
        position: relative;
        z-index: 2;
        color: white;
    }

    .hero-title {
        font-size: 3.5rem;
        font-weight: 800;
        line-height: 1.1;
        margin-bottom: 1.5rem;
        text-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    .hero-subtitle {
        font-size: 1.25rem;
        margin-bottom: 2rem;
        opacity: 0.95;
        max-width: 600px;
    }

    .cta-primary {
        background: white;
        color: var(--nexus-primary);
        font-weight: 600;
        font-size: 1.1rem;
        padding: 1rem 2rem;
        border: none;
        border-radius: 0.75rem;
        text-decoration: none;
        display: inline-block;
        margin-right: 1rem;
        margin-bottom: 1rem;
        transition: all 0.3s ease;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    }

    .cta-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
        color: var(--nexus-primary-dark);
    }

    .cta-secondary {
        color: white;
        font-weight: 600;
        font-size: 1.1rem;
        padding: 1rem 2rem;
        border: 2px solid rgba(255, 255, 255, 0.3);
        border-radius: 0.75rem;
        text-decoration: none;
        display: inline-block;
        margin-bottom: 1rem;
        transition: all 0.3s ease;
    }

    .cta-secondary:hover {
        background: rgba(255, 255, 255, 0.1);
        border-color: white;
        color: white;
    }

    .features-section {
        padding: 5rem 0;
        background: white;
    }

    .feature-card {
        background: white;
        border-radius: 1rem;
        padding: 2rem;
        text-align: center;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
        border: 1px solid rgba(30, 64, 175, 0.1);
        transition: all 0.3s ease;
        height: 100%;
        min-height: 320px;
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
    }

    .feature-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 20px 40px rgba(30, 64, 175, 0.12);
    }

    .feature-icon {
        width: 80px;
        height: 80px;
        background: var(--nexus-gradient);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1.5rem;
        font-size: 2rem;
        color: white;
        position: relative;
    }

    /* Remove only unwanted pseudo-elements, keep Font Awesome icons */
    .feature-card::after,
    .feature-card::before {
        display: none !important;
        content: none !important;
    }

    /* Ensure Font Awesome icons display properly */
    .feature-icon i {
        display: inline-block !important;
        font-family: 'FontAwesome' !important;
        font-style: normal !important;
        font-weight: normal !important;
        line-height: 1 !important;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }

    /* Specific icon content for Font Awesome 4.7.0 */
    .fa-bolt:before {
        content: "\f0e7" !important;
    }
    .fa-dollar:before {
        content: "\f155" !important;
    }
    .fa-shield:before {
        content: "\f132" !important;
    }

    .feature-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--nexus-primary);
        margin-bottom: 1rem;
        margin-top: 0.5rem;
        line-height: 1.3;
        position: relative;
    }

    .feature-title::after,
    .feature-title::before {
        display: none !important;
        content: none !important;
    }

    .feature-description {
        color: #6b7280;
        line-height: 1.6;
        flex-grow: 1;
        margin-bottom: 0;
    }

    .stats-section {
        background: var(--nexus-light);
        padding: 4rem 0;
    }

    .stat-card {
        text-align: center;
        padding: 2rem 1rem;
    }

    .stat-number {
        font-size: 3rem;
        font-weight: 800;
        color: var(--nexus-primary);
        display: block;
    }

    .stat-label {
        color: #6b7280;
        font-weight: 600;
        margin-top: 0.5rem;
    }

    .pricing-section {
        padding: 5rem 0;
        background: white;
    }

    .section-title {
        font-size: 2.5rem;
        font-weight: 800;
        text-align: center;
        color: var(--nexus-primary);
        margin-bottom: 1rem;
    }

    .section-subtitle {
        font-size: 1.25rem;
        text-align: center;
        color: #6b7280;
        margin-bottom: 3rem;
        max-width: 600px;
        margin-left: auto;
        margin-right: auto;
    }

    @media (max-width: 768px) {
        .hero-title {
            font-size: 2.5rem;
        }

        .hero-subtitle {
            font-size: 1.1rem;
        }

        .cta-primary, .cta-secondary {
            display: block;
            width: 100%;
            margin-right: 0;
            margin-bottom: 1rem;
            text-align: center;
        }

        .feature-card {
            margin-bottom: 2rem;
            padding: 1.5rem;
            min-height: auto;
        }

        .feature-title {
            font-size: 1.25rem;
            margin-bottom: 0.75rem;
        }

        .feature-description {
            font-size: 0.95rem;
            line-height: 1.5;
        }

        .feature-icon {
            width: 60px;
            height: 60px;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }
    }
</style>
@endsection

@section('main-section')
<div class="hero-section">
    <div class="container">
        <div class="row align-items-center min-vh-100">
            <div class="col-lg-6 hero-content">
                <h1 class="hero-title">Reach Every Voter.<br>Win Every Campaign.</h1>
                <p class="hero-subtitle">Professional SMS & MMS platform designed specifically for political campaigns. Connect with voters instantly with enterprise-grade messaging at affordable rates.</p>
                
                <div class="hero-actions">
                    @if(auth('customer')->check())
                        <a href="{{route('customer.dashboard')}}" class="cta-primary">
                            <i class="fa fa-dashboard me-2"></i>Go to Dashboard
                        </a>
                    @else
                        @if(get_settings('registration_status')=='enable')
                            <a href="{{route('pricing')}}" class="cta-primary">
                                <i class="fa fa-rocket me-2"></i>Start Campaigning
                            </a>
                        @endif
                        <a href="{{route('login')}}" class="cta-secondary">
                            <i class="fa fa-sign-in me-2"></i>Login
                        </a>
                    @endif
                </div>

                <div class="mt-4">
                    <small class="text-white-50">
                        <i class="fa fa-shield me-2"></i>Enterprise Security • 
                        <i class="fa fa-mobile me-2 ms-2"></i>99.9% Uptime • 
                        <i class="fa fa-dollar me-2 ms-2"></i>From $0.029/message
                    </small>
                </div>
            </div>
            
            <div class="col-lg-6 text-center">
                <div class="hero-image">
                    <div style="background: rgba(255,255,255,0.1); border-radius: 2rem; padding: 3rem; backdrop-filter: blur(10px);">
                        <div style="background: white; border-radius: 1.5rem; padding: 2rem; box-shadow: 0 20px 60px rgba(0,0,0,0.1);">
                            <h4 style="color: var(--nexus-primary); margin-bottom: 1.5rem;">
                                <i class="fa fa-mobile" style="font-size: 2rem;"></i>
                            </h4>
                            <h5 style="color: var(--nexus-primary);">Campaign Message</h5>
                            <div style="text-align: left; background: #f8fafc; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0; border-left: 4px solid var(--nexus-primary);">
                                <small style="color: #6b7280;">Hi John, this is Sarah from Team Victory. Join us at our rally tomorrow at 7pm. Your vote matters! Reply STOP to opt out.</small>
                            </div>
                            <div class="row text-center mt-3">
                                <div class="col-4">
                                    <div style="color: var(--nexus-primary); font-weight: 600;">98%</div>
                                    <small style="color: #6b7280;">Delivered</small>
                                </div>
                                <div class="col-4">
                                    <div style="color: var(--nexus-primary); font-weight: 600;">$0.029</div>
                                    <small style="color: #6b7280;">Per Message</small>
                                </div>
                                <div class="col-4">
                                    <div style="color: var(--nexus-primary); font-weight: 600;">2.3s</div>
                                    <small style="color: #6b7280;">Avg Delivery</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Features Section -->
<section class="features-section" id="services">
    <div class="container">
        <div class="row">
            <div class="col-12">
                <h2 class="section-title">Built for Political Success</h2>
                <p class="section-subtitle">Everything you need to run effective voter outreach campaigns with professional messaging tools.</p>
            </div>
        </div>
        
        <div class="row g-4 justify-content-center">
            <div class="col-lg-4 col-md-6 col-sm-12">
                <div class="feature-card h-100">
                    <div class="feature-icon">
                        <i class="fa fa-bolt"></i>
                    </div>
                    <h3 class="feature-title">Instant Voter Outreach</h3>
                    <p class="feature-description">Send personalized SMS and MMS messages to thousands of voters instantly. Bulk messaging with individual personalization for maximum impact.</p>
                </div>
            </div>

            <div class="col-lg-4 col-md-6 col-sm-12">
                <div class="feature-card h-100">
                    <div class="feature-icon">
                        <i class="fa fa-dollar"></i>
                    </div>
                    <h3 class="feature-title">Campaign-Friendly Pricing</h3>
                    <p class="feature-description">Affordable rates starting at $0.029 per message. No hidden fees, transparent pricing, and volume discounts for large campaigns.</p>
                </div>
            </div>

            <div class="col-lg-4 col-md-6 col-sm-12">
                <div class="feature-card h-100">
                    <div class="feature-icon">
                        <i class="fa fa-shield"></i>
                    </div>
                    <h3 class="feature-title">Compliance & Security</h3>
                    <p class="feature-description">Built-in compliance tools, automatic opt-out handling, and enterprise-grade security to keep your campaign data safe and legal.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Stats Section -->
<section class="stats-section">
    <div class="container">
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="stat-card">
                    <span class="stat-number">99.9%</span>
                    <div class="stat-label">Delivery Rate</div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="stat-card">
                    <span class="stat-number">2.3s</span>
                    <div class="stat-label">Avg Delivery Time</div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="stat-card">
                    <span class="stat-number">500K+</span>
                    <div class="stat-label">Messages Sent</div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="stat-card">
                    <span class="stat-number">24/7</span>
                    <div class="stat-label">Campaign Support</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Pricing Section -->
@if(!empty($plans))
<section class="pricing-section" id="price">
    <div class="container">
        <div class="row">
            <div class="col-12">
                <h2 class="section-title">Campaign Pricing Plans</h2>
                <p class="section-subtitle">Choose the perfect plan for your campaign size and budget. All plans include our core messaging features.</p>
            </div>
        </div>
        
        <div class="row g-4 justify-content-center">
            @foreach($plans->take(3) as $plan)
            <div class="col-lg-4 col-md-6">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fa fa-star"></i>
                    </div>
                    <h3 class="feature-title">{{$plan->title}}</h3>
                    <div class="mb-3">
                        <span style="font-size: 2rem; font-weight: 800; color: var(--nexus-primary);">${{$plan->price}}</span>
                        <span style="color: #6b7280;">{{$plan->validity_type}}</span>
                    </div>
                    @if($plan->sms_limit)
                        <p class="feature-description">{{number_format($plan->sms_limit)}} SMS messages included</p>
                    @endif
                    <a href="{{route('pricing')}}" class="cta-primary" style="margin: 0;">Choose Plan</a>
                </div>
            </div>
            @endforeach
        </div>
        
        <div class="text-center mt-4">
            <a href="{{route('pricing')}}" class="btn btn-outline-primary btn-lg">View All Plans</a>
        </div>
    </div>
</section>
@endif

<!-- FAQ Section -->
@if(!empty($faqs) && $faqs->count() > 0)
<section class="py-5" style="background: var(--nexus-light);" id="faq">
    <div class="container">
        <div class="row">
            <div class="col-12">
                <h2 class="section-title">Frequently Asked Questions</h2>
                <p class="section-subtitle">Get answers to common questions about our political campaign messaging platform.</p>
            </div>
        </div>
        
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="accordion" id="faqAccordion">
                    @foreach($faqs->take(5) as $key => $faq)
                    <div class="accordion-item">
                        <h3 class="accordion-header" id="heading{{$key}}">
                            <button class="accordion-button {{$key > 0 ? 'collapsed' : ''}}" type="button" data-bs-toggle="collapse" data-bs-target="#collapse{{$key}}" aria-expanded="{{$key === 0 ? 'true' : 'false'}}" aria-controls="collapse{{$key}}">
                                {{$faq->question}}
                            </button>
                        </h3>
                        <div id="collapse{{$key}}" class="accordion-collapse collapse {{$key === 0 ? 'show' : ''}}" aria-labelledby="heading{{$key}}" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                {!! clean($faq->answer) !!}
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>
@endif

<!-- Contact Section -->
<section class="py-5" style="background: white;" id="contact">
    <div class="container">
        <div class="row">
            <div class="col-12">
                <h2 class="section-title">Ready to Launch Your Campaign?</h2>
                <p class="section-subtitle">Get started today with professional SMS messaging for your political campaign. Our team is here to help you succeed.</p>
            </div>
        </div>
        
        <div class="row justify-content-center">
            <div class="col-lg-6 text-center">
                @if(auth('customer')->check())
                    <a href="{{route('customer.campaign.create')}}" class="cta-primary me-3">Create Campaign</a>
                    <a href="{{route('customer.dashboard')}}" class="cta-secondary">Go to Dashboard</a>
                @else
                    @if(get_settings('registration_status')=='enable')
                        <a href="{{route('pricing')}}" class="cta-primary me-3">Start Free Trial</a>
                    @endif
                    <a href="{{route('login')}}" class="cta-secondary">Login to Account</a>
                @endif
                
                <div class="mt-4">
                    <p class="mb-2"><strong>Questions? We're here to help.</strong></p>
                    <p class="text-muted">
                        <i class="fa fa-envelope me-2"></i>support@nexussms.com<br>
                        <i class="fa fa-phone me-2"></i>(888) 123-4567
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection