@extends('layouts.frontLayout')

@section('title')
{{get_settings('app_name')}} - Professional SMS Platform for Political Campaigns
@endsection

@section('css')
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
<style>
    :root {
        --primary: #1e3a8a;
        --primary-dark: #1e293b;
        --secondary: #2563eb;
        --dark: #0f172a;
        --gray: #64748b;
        --light: #f8fafc;
        --border: #e2e8f0;
    }

    * {
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif;
    }

    body {
        overflow-x: hidden;
        margin: 0;
        padding: 0;
    }

    /* Remove footer margin-top gap */
    .page-footer {
        margin-top: 0 !important;
    }

    footer {
        margin-top: 0 !important;
    }

    /* Navigation */
    .navbar.fixed-top {
        background: rgba(255, 255, 255, 0.95) !important;
        backdrop-filter: blur(10px);
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        padding: 1rem 0;
        transition: all 0.3s ease;
    }

    .navbar-brand {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--primary) !important;
        transition: all 0.3s ease;
        display: inline-block !important;
    }

    .navbar-brand:hover {
        color: var(--secondary) !important;
        transform: scale(1.05);
    }

    .navbar-nav {
        align-items: center;
        display: flex !important;
        gap: 0;
    }

    .nav-item {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    .navbar-collapse {
        display: flex !important;
        visibility: visible !important;
        opacity: 1 !important;
        justify-content: flex-end;
    }

    .navbar-collapse.collapse:not(.show) {
        display: flex !important;
    }

    @media (max-width: 991px) {
        .navbar-collapse.collapse:not(.show) {
            display: none !important;
        }
        .navbar-collapse.show {
            display: block !important;
        }

        .nav-item {
            margin: 0 !important;
        }
    }

    /* Override theme.css white nav links */
    .navbar-light .navbar-nav .nav-link,
    .navbar-light .navbar-nav .nav-link:hover,
    .navbar .nav-link,
    a.nav-link,
    .nav-link {
        color: var(--dark) !important;
        font-weight: 500;
        padding: 0.5rem 1rem !important;
        margin: 0 0.25rem !important;
        transition: all 0.3s ease;
        position: relative;
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
        text-align: center;
    }

    .nav-link:after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 0;
        height: 2px;
        background: var(--primary);
        transition: width 0.3s ease;
    }

    .nav-link:hover:after {
        width: 80%;
    }

    .navbar-light .navbar-nav .nav-link:hover,
    .nav-link:hover,
    a.nav-link:hover {
        color: var(--primary) !important;
    }

    .header-login-signup {
        margin-top: 0 !important;
        margin-left: 1rem !important;
        padding: 0.5rem 1.25rem !important;
        display: inline-flex !important;
        align-items: center;
        gap: 0.25rem;
        background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
        border-radius: 0.5rem;
        transition: all 0.3s ease;
        white-space: nowrap;
    }

    .header-login-signup:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(30, 64, 175, 0.3);
    }

    .header-login-signup,
    .header-login-signup a {
        color: white !important;
        font-weight: 500;
        transition: all 0.3s ease;
        text-decoration: none;
    }

    .header-login-signup a:hover {
        color: white !important;
        text-decoration: none;
    }

    /* Buttons */
    .btn-modern {
        padding: 0.875rem 2rem;
        font-weight: 500;
        border-radius: 0.375rem;
        transition: all 0.3s ease;
        border: none;
        font-size: 1rem;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .btn-modern-primary {
        background: var(--primary);
        color: white;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .btn-modern-primary:hover {
        background: var(--primary-dark);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        color: white;
    }

    .btn-modern-outline {
        background: transparent;
        color: var(--primary);
        border: 2px solid var(--primary);
    }

    .btn-modern-outline:hover {
        background: var(--primary);
        color: white;
    }

    .btn-modern-white {
        background: white;
        color: var(--primary);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .btn-modern-white:hover {
        background: rgba(255, 255, 255, 0.95);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        color: var(--primary-dark);
    }

    /* Hero Section */
    .hero-section {
        background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);
        min-height: 100vh;
        padding: 140px 0 120px;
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
        background: linear-gradient(180deg, transparent 0%, rgba(30, 58, 138, 0.1) 100%);
    }

    .hero-title {
        font-size: 3.5rem;
        font-weight: 700;
        line-height: 1.1;
        margin-bottom: 1.5rem;
        color: white;
        letter-spacing: -0.02em;
    }

    .hero-subtitle {
        font-size: 1.25rem;
        line-height: 1.6;
        color: rgba(255, 255, 255, 0.85);
        margin-bottom: 2rem;
        font-weight: 400;
    }

    .hero-preview-card {
        background: white;
        border-radius: 0.5rem;
        padding: 2.5rem;
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        border: 1px solid var(--border);
    }

    .hero-preview-card:hover {
        box-shadow: 0 25px 50px rgba(0, 0, 0, 0.2);
    }

    /* Stats Section */
    .stats-section {
        background: var(--light);
        padding: 4rem 0;
    }

    .stat-item {
        text-align: center;
        padding: 1.5rem;
        transition: all 0.3s ease;
    }

    .stat-item:hover {
        /* Removed hover effect for professional look */
    }

    .stat-number {
        font-size: 2.75rem;
        font-weight: 700;
        color: var(--primary);
        margin-bottom: 0.5rem;
    }

    .stat-label {
        color: var(--gray);
        font-weight: 500;
        font-size: 1rem;
    }

    /* Feature Cards */
    .feature-card {
        background: white;
        border-radius: 0.5rem;
        padding: 2.5rem;
        height: 100%;
        border: 1px solid var(--border);
        transition: all 0.3s ease;
        position: relative;
    }

    .feature-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 3px;
        background: var(--primary);
        transform: scaleX(0);
        transition: transform 0.3s ease;
    }

    .feature-card:hover::before {
        transform: scaleX(1);
    }

    .feature-card:hover {
        border-color: var(--primary);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
    }

    .feature-icon {
        width: 3.5rem;
        height: 3.5rem;
        background: var(--primary);
        border-radius: 0.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1.5rem;
        color: white;
        font-size: 1.5rem;
        transition: all 0.3s ease;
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
    .fa-dollar:before,
    .fa-usd:before {
        content: "\f155" !important;
    }
    .fa-shield:before {
        content: "\f132" !important;
    }
    .fa-tachometer:before {
        content: "\f0e4" !important;
    }
    .fa-mobile:before {
        content: "\f10b" !important;
    }

    .feature-card:hover .feature-icon {
        transform: scale(1.05);
    }

    /* How It Works */
    .step-number {
        width: 4rem;
        height: 4rem;
        background: var(--primary);
        border-radius: 0.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.75rem;
        font-weight: 700;
        margin: 0 auto 1.5rem;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
    }

    .step-card:hover .step-number {
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.15);
    }

    /* Pricing Cards */
    .pricing-card {
        background: white;
        border-radius: 0.75rem;
        padding: 3rem 2.5rem;
        border: 1px solid #e5e7eb;
        transition: all 0.3s ease;
        height: 100%;
    }

    .pricing-card:hover {
        border-color: var(--primary);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
    }

    .price-tag {
        font-size: 3rem;
        font-weight: 700;
        color: var(--primary);
    }

    /* FAQ */
    .faq-item {
        background: white;
        border-radius: 0.5rem;
        margin-bottom: 1rem;
        border: 1px solid var(--border);
        overflow: hidden;
        transition: all 0.3s ease;
    }

    .faq-item:hover {
        border-color: var(--primary);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    }

    .faq-question {
        padding: 1.5rem;
        background: white;
        border: none;
        width: 100%;
        text-align: left;
        font-weight: 600;
        font-size: 1.125rem;
        color: var(--dark);
        cursor: pointer;
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: all 0.3s ease;
    }

    .faq-question:hover {
        color: var(--primary);
    }

    .faq-answer {
        max-height: 0;
        overflow: hidden;
        transition: max-height 0.4s ease;
        padding: 0 1.5rem;
    }

    .faq-answer.active {
        max-height: 500px;
        padding: 0 1.5rem 1.5rem;
    }

    .faq-icon {
        transition: transform 0.3s ease;
        color: var(--primary);
    }

    .faq-icon.active {
        transform: rotate(180deg);
    }

    /* CTA Section */
    .cta-section {
        background: linear-gradient(180deg, var(--primary-dark) 0%, var(--primary) 100%);
        padding: 6rem 0;
        position: relative;
        overflow: hidden;
    }

    .cta-section::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="rgba(255,255,255,0.05)" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,154.7C960,171,1056,181,1152,165.3C1248,149,1344,107,1392,85.3L1440,64L1440,0L1392,0C1344,0,1248,0,1152,0C1056,0,960,0,864,0C768,0,672,0,576,0C480,0,384,0,288,0C192,0,96,0,48,0L0,0Z"></path></svg>') no-repeat top;
        background-size: cover;
    }

    /* Section Titles */
    .section-title {
        font-size: 2.5rem;
        font-weight: 700;
        color: var(--dark);
        margin-bottom: 1rem;
        line-height: 1.2;
        letter-spacing: -0.01em;
    }

    .section-subtitle {
        font-size: 1.25rem;
        color: var(--gray);
        line-height: 1.8;
    }

    /* Animations */
    @keyframes float {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-20px); }
    }

    .float-animation {
        animation: float 6s ease-in-out infinite;
    }

    @keyframes gradient-shift {
        0% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
        100% { background-position: 0% 50%; }
    }

    .gradient-animate {
        background-size: 200% 200%;
        animation: gradient-shift 15s ease infinite;
    }

    /* Responsive */
    @media (max-width: 991px) {
        .hero-title {
            font-size: 2.5rem;
        }

        .navbar-collapse {
            background: white;
            padding: 1rem;
            border-radius: 0.5rem;
            margin-top: 1rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
    }

    @media (max-width: 768px) {
        .hero-title {
            font-size: 2rem;
        }

        .section-title {
            font-size: 2rem;
        }
    }
</style>
@endsection

@section('header')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const navbar = document.querySelector('.navbar .container');
        if (navbar && !navbar.querySelector('.navbar-brand')) {
            const brand = document.createElement('a');
            brand.className = 'navbar-brand';
            brand.href = '{{route("home")}}';
            brand.textContent = 'Blueroots.io';
            navbar.insertBefore(brand, navbar.firstChild);
        }

        // FAQ toggle
        window.toggleFAQ = function(index) {
            const answer = document.getElementById('faq-answer-' + index);
            const icon = document.getElementById('faq-icon-' + index);

            if (answer.classList.contains('active')) {
                answer.classList.remove('active');
                icon.classList.remove('active');
            } else {
                document.querySelectorAll('.faq-answer').forEach(el => el.classList.remove('active'));
                document.querySelectorAll('.faq-icon').forEach(el => el.classList.remove('active'));
                answer.classList.add('active');
                icon.classList.add('active');
            }
        };
    });
</script>
@endsection

@section('main-section')

<!-- Hero Section -->
<section class="hero-section gradient-animate">
    <div class="container position-relative">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-5 mb-lg-0" data-aos="fade-right">
                <h1 class="hero-title">
                    Reach Every Voter.<br/>Win Every Campaign.
                </h1>
                <p class="hero-subtitle">
                    Professional SMS & MMS platform designed specifically for political campaigns. Connect with voters instantly with enterprise-grade messaging at affordable rates.
                </p>

                <div class="d-flex gap-3 flex-wrap mb-4">
                    @if(auth('customer')->check())
                        <a href="{{route('customer.dashboard')}}" class="btn-modern btn-modern-white">
                            <i class="fa fa-tachometer"></i>
                            Go to Dashboard
                        </a>
                    @else
                        @if(get_settings('registration_status')=='enable')
                            <a href="{{route('pricing')}}" class="btn-modern btn-modern-white">
                                <i class="fa fa-rocket"></i>
                                Start Campaigning
                            </a>
                        @endif
                        <a href="{{route('login')}}" class="btn-modern btn-modern-outline" style="color: white; border-color: white;">
                            <i class="fa fa-sign-in"></i>
                            Login
                        </a>
                    @endif
                </div>

                <div class="d-flex gap-4 flex-wrap" style="color: rgba(255, 255, 255, 0.9); font-size: 0.875rem;">
                    <div><i class="fa fa-shield me-2"></i>Enterprise Security</div>
                    <div><i class="fa fa-check-circle me-2"></i>99.9% Uptime</div>
                    <div><i class="fa fa-usd me-2"></i>From $0.029/msg</div>
                </div>
            </div>

            <div class="col-lg-6" data-aos="fade-left" data-aos-delay="200">
                <div class="hero-preview-card float-animation">
                    <div class="text-center mb-4">
                        <div style="width: 4rem; height: 4rem; background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
                            <i class="fa fa-mobile" style="font-size: 2rem; color: white;"></i>
                        </div>
                        <h3 style="font-weight: 700; color: var(--dark); font-size: 1.25rem;">Campaign Message Preview</h3>
                    </div>

                    <div style="background: var(--light); border-left: 4px solid var(--primary); border-radius: 0.75rem; padding: 1.5rem; margin-bottom: 1.5rem;">
                        <p style="color: var(--dark); margin: 0; line-height: 1.8;">
                            Hi John, this is Sarah from Team Victory. Join us at our rally tomorrow at 7pm. Your vote matters! Reply STOP to opt out.
                        </p>
                    </div>

                    <div class="row g-3">
                        <div class="col-4">
                            <div style="background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); padding: 1.25rem; border-radius: 0.75rem; text-align: center;">
                                <div class="stat-number" style="font-size: 2rem; margin-bottom: 0.25rem;">98%</div>
                                <div style="font-size: 0.75rem; color: var(--gray); font-weight: 600;">Delivered</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div style="background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); padding: 1.25rem; border-radius: 0.75rem; text-align: center;">
                                <div class="stat-number" style="font-size: 2rem; margin-bottom: 0.25rem;">$0.029</div>
                                <div style="font-size: 0.75rem; color: var(--gray); font-weight: 600;">Per Msg</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div style="background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); padding: 1.25rem; border-radius: 0.75rem; text-align: center;">
                                <div class="stat-number" style="font-size: 2rem; margin-bottom: 0.25rem;">2.3s</div>
                                <div style="font-size: 0.75rem; color: var(--gray); font-weight: 600;">Delivery</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Stats Section -->
<section class="stats-section">
    <div class="container">
        <div class="row">
            <div class="col-6 col-lg-3" data-aos="fade-up" data-aos-delay="0">
                <div class="stat-item">
                    <div class="stat-number">99.9%</div>
                    <div class="stat-label">Delivery Rate</div>
                </div>
            </div>
            <div class="col-6 col-lg-3" data-aos="fade-up" data-aos-delay="100">
                <div class="stat-item">
                    <div class="stat-number">2.3s</div>
                    <div class="stat-label">Avg Delivery Time</div>
                </div>
            </div>
            <div class="col-6 col-lg-3" data-aos="fade-up" data-aos-delay="200">
                <div class="stat-item">
                    <div class="stat-number">500K+</div>
                    <div class="stat-label">Messages Sent</div>
                </div>
            </div>
            <div class="col-6 col-lg-3" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-item">
                    <div class="stat-number">24/7</div>
                    <div class="stat-label">Support</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="py-5" style="padding: 6rem 0;" id="services">
    <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
            <h2 class="section-title">Built for Political Success</h2>
            <p class="section-subtitle mx-auto" style="max-width: 48rem;">
                Everything you need for effective voter outreach with professional messaging tools.
            </p>
        </div>

        <div class="row g-4">
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="0">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fa fa-bolt"></i>
                    </div>
                    <h3 style="font-size: 1.5rem; font-weight: 700; color: var(--dark); margin-bottom: 1rem; text-align: center;">Instant Voter Outreach</h3>
                    <p style="color: var(--gray); line-height: 1.8; text-align: center; margin: 0;">
                        Send personalized SMS and MMS messages to thousands of voters instantly. Bulk messaging with individual personalization for maximum impact.
                    </p>
                </div>
            </div>

            <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fa fa-dollar"></i>
                    </div>
                    <h3 style="font-size: 1.5rem; font-weight: 700; color: var(--dark); margin-bottom: 1rem; text-align: center;">Affordable Pricing</h3>
                    <p style="color: var(--gray); line-height: 1.8; text-align: center; margin: 0;">
                        Affordable rates starting at $0.029 per message. No hidden fees, transparent pricing, and volume discounts for high-volume messaging.
                    </p>
                </div>
            </div>

            <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fa fa-shield"></i>
                    </div>
                    <h3 style="font-size: 1.5rem; font-weight: 700; color: var(--dark); margin-bottom: 1rem; text-align: center;">Compliance & Security</h3>
                    <p style="color: var(--gray); line-height: 1.8; text-align: center; margin: 0;">
                        Built-in compliance tools, automatic opt-out handling, and enterprise-grade security to keep your campaign data safe and legal.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- How It Works -->
<section class="py-5" style="background: var(--light); padding: 6rem 0;">
    <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
            <h2 class="section-title">How It Works</h2>
            <p class="section-subtitle">Start reaching voters in minutes with our simple three-step process</p>
        </div>

        <div class="row g-4">
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="0">
                <div class="step-card text-center">
                    <div class="step-number">1</div>
                    <h3 style="font-size: 1.5rem; font-weight: 700; color: var(--dark); margin-bottom: 1rem;">Sign Up & Import Contacts</h3>
                    <p style="color: var(--gray); line-height: 1.8;">
                        Create your account and easily import your voter contact list from CSV, Excel, or integrate with your existing database.
                    </p>
                </div>
            </div>

            <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                <div class="step-card text-center">
                    <div class="step-number">2</div>
                    <h3 style="font-size: 1.5rem; font-weight: 700; color: var(--dark); margin-bottom: 1rem;">Create Your Campaign</h3>
                    <p style="color: var(--gray); line-height: 1.8;">
                        Compose your message, add personalization tags, attach images or videos for MMS, and schedule your campaign.
                    </p>
                </div>
            </div>

            <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                <div class="step-card text-center">
                    <div class="step-number">3</div>
                    <h3 style="font-size: 1.5rem; font-weight: 700; color: var(--dark); margin-bottom: 1rem;">Track & Optimize</h3>
                    <p style="color: var(--gray); line-height: 1.8;">
                        Monitor real-time delivery, track responses, analyze engagement, and optimize your outreach for maximum voter impact.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Detailed Benefits Section -->
<section class="py-5" style="padding: 5rem 0; background: white;">
    <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
            <h2 class="section-title">Why Politicians Choose Us</h2>
            <p class="section-subtitle mx-auto" style="max-width: 48rem;">
                Enterprise features designed for political campaigns
            </p>
        </div>

        <div class="row g-4">
            <div class="col-lg-6" data-aos="fade-up">
                <div style="background: white; padding: 2.5rem; border-radius: 0.5rem; border: 1px solid var(--border); height: 100%;">
                    <div style="display: flex; align-items: center; margin-bottom: 1.5rem;">
                        <div style="width: 48px; height: 48px; background: var(--primary); border-radius: 0.375rem; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.25rem; margin-right: 1rem;">
                            <i class="fa fa-users"></i>
                        </div>
                        <h3 style="font-size: 1.375rem; font-weight: 600; margin: 0; color: var(--dark);">Contact Management</h3>
                    </div>
                    <ul style="list-style: none; padding: 0; margin: 0; color: var(--gray);">
                        <li style="padding: 0.625rem 0; display: flex; align-items: start;">
                            <i class="fa fa-check" style="color: var(--primary); margin-right: 0.75rem; margin-top: 0.25rem; font-size: 0.875rem;"></i>
                            <span>Import contacts from Excel, CSV, or manual entry</span>
                        </li>
                        <li style="padding: 0.625rem 0; display: flex; align-items: start;">
                            <i class="fa fa-check" style="color: var(--primary); margin-right: 0.75rem; margin-top: 0.25rem; font-size: 0.875rem;"></i>
                            <span>Segment voters by district, demographics, or custom fields</span>
                        </li>
                        <li style="padding: 0.625rem 0; display: flex; align-items: start;">
                            <i class="fa fa-check" style="color: var(--primary); margin-right: 0.75rem; margin-top: 0.25rem; font-size: 0.875rem;"></i>
                            <span>Automatic duplicate detection and cleanup</span>
                        </li>
                        <li style="padding: 0.625rem 0; display: flex; align-items: start;">
                            <i class="fa fa-check" style="color: var(--primary); margin-right: 0.75rem; margin-top: 0.25rem; font-size: 0.875rem;"></i>
                            <span>Tag and organize contacts for targeted messaging</span>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="col-lg-6" data-aos="fade-up" data-aos-delay="100">
                <div style="background: white; padding: 2.5rem; border-radius: 0.5rem; border: 1px solid var(--border); height: 100%;">
                    <div style="display: flex; align-items: center; margin-bottom: 1.5rem;">
                        <div style="width: 48px; height: 48px; background: var(--primary); border-radius: 0.375rem; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.25rem; margin-right: 1rem;">
                            <i class="fa fa-paper-plane"></i>
                        </div>
                        <h3 style="font-size: 1.375rem; font-weight: 600; margin: 0; color: var(--dark);">Voter Messaging</h3>
                    </div>
                    <ul style="list-style: none; padding: 0; margin: 0; color: var(--gray);">
                        <li style="padding: 0.625rem 0; display: flex; align-items: start;">
                            <i class="fa fa-check" style="color: var(--primary); margin-right: 0.75rem; margin-top: 0.25rem; font-size: 0.875rem;"></i>
                            <span>Send personalized SMS and MMS with voter names</span>
                        </li>
                        <li style="padding: 0.625rem 0; display: flex; align-items: start;">
                            <i class="fa fa-check" style="color: var(--primary); margin-right: 0.75rem; margin-top: 0.25rem; font-size: 0.875rem;"></i>
                            <span>Schedule messages for optimal engagement times</span>
                        </li>
                        <li style="padding: 0.625rem 0; display: flex; align-items: start;">
                            <i class="fa fa-check" style="color: var(--primary); margin-right: 0.75rem; margin-top: 0.25rem; font-size: 0.875rem;"></i>
                            <span>Include images, videos, and political materials</span>
                        </li>
                        <li style="padding: 0.625rem 0; display: flex; align-items: start;">
                            <i class="fa fa-check" style="color: var(--primary); margin-right: 0.75rem; margin-top: 0.25rem; font-size: 0.875rem;"></i>
                            <span>Real-time delivery tracking and reports</span>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="col-lg-6" data-aos="fade-up" data-aos-delay="200">
                <div style="background: white; padding: 2.5rem; border-radius: 0.5rem; border: 1px solid var(--border); height: 100%;">
                    <div style="display: flex; align-items: center; margin-bottom: 1.5rem;">
                        <div style="width: 48px; height: 48px; background: var(--primary); border-radius: 0.375rem; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.25rem; margin-right: 1rem;">
                            <i class="fa fa-bar-chart"></i>
                        </div>
                        <h3 style="font-size: 1.375rem; font-weight: 600; margin: 0; color: var(--dark);">Analytics & Insights</h3>
                    </div>
                    <ul style="list-style: none; padding: 0; margin: 0; color: var(--gray);">
                        <li style="padding: 0.625rem 0; display: flex; align-items: start;">
                            <i class="fa fa-check" style="color: var(--primary); margin-right: 0.75rem; margin-top: 0.25rem; font-size: 0.875rem;"></i>
                            <span>Track delivery rates, open rates, and responses</span>
                        </li>
                        <li style="padding: 0.625rem 0; display: flex; align-items: start;">
                            <i class="fa fa-check" style="color: var(--primary); margin-right: 0.75rem; margin-top: 0.25rem; font-size: 0.875rem;"></i>
                            <span>Geographic engagement heat maps</span>
                        </li>
                        <li style="padding: 0.625rem 0; display: flex; align-items: start;">
                            <i class="fa fa-check" style="color: var(--primary); margin-right: 0.75rem; margin-top: 0.25rem; font-size: 0.875rem;"></i>
                            <span>Cost per message and ROI analysis</span>
                        </li>
                        <li style="padding: 0.625rem 0; display: flex; align-items: start;">
                            <i class="fa fa-check" style="color: var(--primary); margin-right: 0.75rem; margin-top: 0.25rem; font-size: 0.875rem;"></i>
                            <span>Export detailed reports for your team</span>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="col-lg-6" data-aos="fade-up" data-aos-delay="300">
                <div style="background: white; padding: 2.5rem; border-radius: 0.5rem; border: 1px solid var(--border); height: 100%;">
                    <div style="display: flex; align-items: center; margin-bottom: 1.5rem;">
                        <div style="width: 48px; height: 48px; background: var(--primary); border-radius: 0.375rem; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.25rem; margin-right: 1rem;">
                            <i class="fa fa-shield"></i>
                        </div>
                        <h3 style="font-size: 1.375rem; font-weight: 600; margin: 0; color: var(--dark);">Compliance & Security</h3>
                    </div>
                    <ul style="list-style: none; padding: 0; margin: 0; color: var(--gray);">
                        <li style="padding: 0.625rem 0; display: flex; align-items: start;">
                            <i class="fa fa-check" style="color: var(--primary); margin-right: 0.75rem; margin-top: 0.25rem; font-size: 0.875rem;"></i>
                            <span>Automatic opt-out (STOP) handling</span>
                        </li>
                        <li style="padding: 0.625rem 0; display: flex; align-items: start;">
                            <i class="fa fa-check" style="color: var(--primary); margin-right: 0.75rem; margin-top: 0.25rem; font-size: 0.875rem;"></i>
                            <span>TCPA and political messaging compliance</span>
                        </li>
                        <li style="padding: 0.625rem 0; display: flex; align-items: start;">
                            <i class="fa fa-check" style="color: var(--primary); margin-right: 0.75rem; margin-top: 0.25rem; font-size: 0.875rem;"></i>
                            <span>Secure data encryption and storage</span>
                        </li>
                        <li style="padding: 0.625rem 0; display: flex; align-items: start;">
                            <i class="fa fa-check" style="color: var(--primary); margin-right: 0.75rem; margin-top: 0.25rem; font-size: 0.875rem;"></i>
                            <span>Audit logs for all messaging activities</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Trust & Technology Section -->
<section class="py-5" style="padding: 6rem 0; background: white;">
    <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
            <h2 class="section-title">Enterprise-Grade Technology</h2>
            <p class="section-subtitle mx-auto" style="max-width: 48rem;">
                Powered by industry-leading infrastructure for reliability and performance
            </p>
        </div>

        <div class="row g-4 text-center">
            <div class="col-md-3 col-6" data-aos="zoom-in" data-aos-delay="0">
                <div style="padding: 2rem 1rem;">
                    <div style="font-size: 3rem; color: var(--primary); margin-bottom: 1rem;">
                        <i class="fa fa-cloud"></i>
                    </div>
                    <h4 style="font-weight: 700; color: var(--dark); margin-bottom: 0.5rem;">Cloud-Based</h4>
                    <p style="color: var(--gray); margin: 0; font-size: 0.875rem;">Scalable infrastructure</p>
                </div>
            </div>

            <div class="col-md-3 col-6" data-aos="zoom-in" data-aos-delay="100">
                <div style="padding: 2rem 1rem;">
                    <div style="font-size: 3rem; color: var(--primary); margin-bottom: 1rem;">
                        <i class="fa fa-lock"></i>
                    </div>
                    <h4 style="font-weight: 700; color: var(--dark); margin-bottom: 0.5rem;">SSL Encrypted</h4>
                    <p style="color: var(--gray); margin: 0; font-size: 0.875rem;">Bank-level security</p>
                </div>
            </div>

            <div class="col-md-3 col-6" data-aos="zoom-in" data-aos-delay="200">
                <div style="padding: 2rem 1rem;">
                    <div style="font-size: 3rem; color: var(--primary); margin-bottom: 1rem;">
                        <i class="fa fa-server"></i>
                    </div>
                    <h4 style="font-weight: 700; color: var(--dark); margin-bottom: 0.5rem;">99.9% Uptime</h4>
                    <p style="color: var(--gray); margin: 0; font-size: 0.875rem;">Reliable delivery</p>
                </div>
            </div>

            <div class="col-md-3 col-6" data-aos="zoom-in" data-aos-delay="300">
                <div style="padding: 2rem 1rem;">
                    <div style="font-size: 3rem; color: var(--primary); margin-bottom: 1rem;">
                        <i class="fa fa-support"></i>
                    </div>
                    <h4 style="font-weight: 700; color: var(--dark); margin-bottom: 0.5rem;">24/7 Support</h4>
                    <p style="color: var(--gray); margin: 0; font-size: 0.875rem;">Always here to help</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FAQ Section -->
<section class="py-5" style="background: var(--light); padding: 6rem 0;" id="faq">
    <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
            <h2 class="section-title">Frequently Asked Questions</h2>
            <p class="section-subtitle">Get answers to common questions about our political messaging platform</p>
        </div>

        <div style="max-width: 56rem; margin: 0 auto;">
            <div class="faq-item" data-aos="fade-up" data-aos-delay="0">
                <button class="faq-question" onclick="toggleFAQ(0)">
                    <span>How quickly can I start sending messages to voters?</span>
                    <i class="fa fa-chevron-down faq-icon" id="faq-icon-0"></i>
                </button>
                <div class="faq-answer" id="faq-answer-0">
                    <div style="color: var(--gray); line-height: 1.8;">
                        You can start sending messages within minutes of signing up. Simply create your account, import your contact list (via Excel, CSV, or manual entry), compose your message, and launch your campaign. Our platform is designed for political campaigns that need to move fast.
                    </div>
                </div>
            </div>

            <div class="faq-item" data-aos="fade-up" data-aos-delay="50">
                <button class="faq-question" onclick="toggleFAQ(1)">
                    <span>What's the difference between SMS and MMS messaging?</span>
                    <i class="fa fa-chevron-down faq-icon" id="faq-icon-1"></i>
                </button>
                <div class="faq-answer" id="faq-answer-1">
                    <div style="color: var(--gray); line-height: 1.8;">
                        SMS messages are text-only with a 160 character limit, perfect for quick voter alerts and reminders. MMS messages support up to 1600 characters and can include images, videos, and campaign materials, ideal for sharing visual content like event flyers or candidate photos. Both have excellent delivery rates for political campaigns.
                    </div>
                </div>
            </div>

            <div class="faq-item" data-aos="fade-up" data-aos-delay="100">
                <button class="faq-question" onclick="toggleFAQ(2)">
                    <span>Is this platform compliant with political messaging regulations?</span>
                    <i class="fa fa-chevron-down faq-icon" id="faq-icon-2"></i>
                </button>
                <div class="faq-answer" id="faq-answer-2">
                    <div style="color: var(--gray); line-height: 1.8;">
                        Yes, our platform is built with compliance in mind. We include automatic opt-out (STOP) handling, TCPA compliance features, and audit logs for all campaign activities. Every message includes required disclosure information, and we help you stay compliant with federal and state political messaging regulations.
                    </div>
                </div>
            </div>

            <div class="faq-item" data-aos="fade-up" data-aos-delay="150">
                <button class="faq-question" onclick="toggleFAQ(3)">
                    <span>Can I personalize messages with voter names and other details?</span>
                    <i class="fa fa-chevron-down faq-icon" id="faq-icon-3"></i>
                </button>
                <div class="faq-answer" id="faq-answer-3">
                    <div style="color: var(--gray); line-height: 1.8;">
                        Absolutely! Our platform supports advanced personalization using custom fields from your contact list. You can include voter names, district numbers, polling locations, or any custom data you've collected. Personalized messages typically see 300% higher engagement rates compared to generic messages.
                    </div>
                </div>
            </div>

            <div class="faq-item" data-aos="fade-up" data-aos-delay="200">
                <button class="faq-question" onclick="toggleFAQ(4)">
                    <span>How much does it cost per message?</span>
                    <i class="fa fa-chevron-down faq-icon" id="faq-icon-4"></i>
                </button>
                <div class="faq-answer" id="faq-answer-4">
                    <div style="color: var(--gray); line-height: 1.8;">
                        Our pricing starts as low as $0.029 per message, making it one of the most affordable options for political campaigns. SMS messages are typically $0.029-$0.04 per message, while MMS messages (with images/video) range from $0.05-$0.08 per message. We offer volume discounts for large campaigns, and there are no hidden fees or setup costs.
                    </div>
                </div>
            </div>

            <div class="faq-item" data-aos="fade-up" data-aos-delay="250">
                <button class="faq-question" onclick="toggleFAQ(5)">
                    <span>What kind of delivery rates can I expect?</span>
                    <i class="fa fa-chevron-down faq-icon" id="faq-icon-5"></i>
                </button>
                <div class="faq-answer" id="faq-answer-5">
                    <div style="color: var(--gray); line-height: 1.8;">
                        Our platform consistently achieves 99.9% delivery rates with average delivery times of 2.3 seconds. We use enterprise-grade infrastructure powered by Infobip, one of the world's leading messaging providers. You'll receive real-time delivery reports and can track exactly which voters received your messages.
                    </div>
                </div>
            </div>

            <div class="faq-item" data-aos="fade-up" data-aos-delay="300">
                <button class="faq-question" onclick="toggleFAQ(6)">
                    <span>Can I schedule messages to send at specific times?</span>
                    <i class="fa fa-chevron-down faq-icon" id="faq-icon-6"></i>
                </button>
                <div class="faq-answer" id="faq-answer-6">
                    <div style="color: var(--gray); line-height: 1.8;">
                        Yes! You can schedule campaigns to send at optimal times for voter engagement. Schedule messages days or weeks in advance, set up recurring reminders for Election Day, or send time-zone adjusted messages to reach voters at the right local time. Our scheduling system ensures your messages reach voters when they're most likely to engage.
                    </div>
                </div>
            </div>

            <div class="faq-item" data-aos="fade-up" data-aos-delay="350">
                <button class="faq-question" onclick="toggleFAQ(7)">
                    <span>Do you provide customer support during campaigns?</span>
                    <i class="fa fa-chevron-down faq-icon" id="faq-icon-7"></i>
                </button>
                <div class="faq-answer" id="faq-answer-7">
                    <div style="color: var(--gray); line-height: 1.8;">
                        We offer 24/7 customer support via email and chat, understanding that political campaigns operate on tight deadlines and often need assistance outside business hours. Our support team is experienced with political messaging and can help with everything from contact list formatting to compliance questions and technical issues.
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="cta-section gradient-animate" id="contact">
    <div class="container position-relative text-center">
        <div data-aos="zoom-in">
            <h2 style="font-size: 3rem; font-weight: 800; color: white; margin-bottom: 1.5rem;">
                Ready to Launch Your Campaign?
            </h2>
            <p style="font-size: 1.25rem; color: rgba(255, 255, 255, 0.95); margin-bottom: 3rem; max-width: 48rem; margin-left: auto; margin-right: auto;">
                Get started today with professional SMS messaging for your political campaign. Our team is here to help you succeed.
            </p>

            <div class="d-flex gap-3 justify-content-center flex-wrap mb-5">
                @if(auth('customer')->check())
                    <a href="{{route('customer.campaign.create')}}" class="btn-modern btn-modern-white">
                        <i class="fa fa-plus-circle"></i>
                        Create Campaign
                    </a>
                    <a href="{{route('customer.dashboard')}}" class="btn-modern btn-modern-outline" style="color: white; border-color: white;">
                        <i class="fa fa-tachometer"></i>
                        Go to Dashboard
                    </a>
                @else
                    @if(get_settings('registration_status')=='enable')
                        <a href="{{route('pricing')}}" class="btn-modern btn-modern-white">
                            <i class="fa fa-rocket"></i>
                            Start Free Trial
                        </a>
                    @endif
                    <a href="{{route('login')}}" class="btn-modern btn-modern-outline" style="color: white; border-color: white;">
                        <i class="fa fa-sign-in"></i>
                        Login to Account
                    </a>
                @endif
            </div>

            <div style="border-top: 1px solid rgba(255, 255, 255, 0.2); padding-top: 2rem;">
                <p style="color: white; font-weight: 700; font-size: 1.125rem; margin-bottom: 1rem;">Questions? We're here to help.</p>
                <div class="d-flex gap-4 justify-content-center flex-wrap" style="color: rgba(255, 255, 255, 0.95);">
                    <a href="mailto:support@nexussms.com" style="color: rgba(255, 255, 255, 0.95); text-decoration: none; font-weight: 500; transition: all 0.3s ease;">
                        <i class="fa fa-envelope me-2"></i>support@nexussms.com
                    </a>
                    <a href="tel:8881234567" style="color: rgba(255, 255, 255, 0.95); text-decoration: none; font-weight: 500; transition: all 0.3s ease;">
                        <i class="fa fa-phone me-2"></i>(888) 123-4567
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>
    AOS.init({
        duration: 800,
        easing: 'ease-in-out',
        once: true,
        offset: 100
    });
</script>

@endsection
