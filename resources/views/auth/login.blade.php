@extends('layouts.auth_customer')

@section('title','Login')

@section('extra-style')
    <style>
        /* ============================================
           MODERN LOGIN PAGE - SHADCN/UI INSPIRED
           ============================================ */

        :root {
            --login-primary: #6366f1;
            --login-primary-light: #e0e7ff;
            --login-success: #10b981;
            --login-danger: #ef4444;
            --login-muted: #6b7280;
            --login-border: #e5e7eb;
            --login-background: #f8fafc;
            --login-card-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        /* Override base layout styles - keep minimal */

        /* Login logo styles handled in auth layout */

        .login-logo-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, var(--login-primary) 0%, #4f46e5 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            box-shadow: 0 8px 25px rgba(99, 102, 241, 0.3);
        }

        .login-welcome-text {
            color: var(--login-muted);
            font-size: 1rem;
            margin-top: 0.5rem;
            font-weight: 400;
        }

        /* Enhanced Form Styling */
        .login-form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .login-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.75rem;
            letter-spacing: 0.025em;
        }

        .login-input-wrapper {
            position: relative;
            background: #f9fafb;
            border-radius: 16px;
            border: 2px solid #e5e7eb;
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .login-input-wrapper:hover {
            border-color: #d1d5db;
            background: #f3f4f6;
        }

        .login-input-wrapper:focus-within {
            border-color: var(--login-primary);
            background: white;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
        }

        .login-input {
            width: 100%;
            border: none !important;
            border-radius: 14px !important;
            padding: 0.875rem 1rem 0.875rem 3rem !important;
            font-size: 0.9375rem !important;
            background: transparent !important;
            transition: all 0.3s ease !important;
            font-weight: 500 !important;
            color: #1f2937 !important;
            box-shadow: none !important;
        }

        .login-input:focus {
            outline: none !important;
            background: transparent !important;
        }

        .login-input::placeholder {
            color: #9ca3af !important;
            font-weight: 400 !important;
            font-size: 1rem !important;
        }

        .login-input-icon {
            position: absolute;
            left: 1.25rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 1.125rem;
            z-index: 10;
            transition: all 0.3s ease;
            pointer-events: none;
        }

        .login-input-wrapper:focus-within .login-input-icon {
            color: var(--login-primary);
        }

        /* Enhanced Checkbox Styling */
        .login-remember-wrapper {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1.75rem;
            padding: 0.875rem;
            background: #f9fafb;
            border-radius: 10px;
            border: 1px solid #e5e7eb;
            transition: all 0.3s ease;
        }

        .login-remember-wrapper:hover {
            background: #f3f4f6;
            border-color: #d1d5db;
        }

        .login-checkbox {
            width: 20px !important;
            height: 20px !important;
            border: 2px solid #d1d5db !important;
            border-radius: 6px !important;
            background: white !important;
            cursor: pointer !important;
            position: relative !important;
            appearance: none !important;
            transition: all 0.3s ease !important;
            flex-shrink: 0;
        }

        .login-checkbox:hover {
            border-color: var(--login-primary);
        }

        .login-checkbox:checked {
            background: var(--login-primary) !important;
            border-color: var(--login-primary) !important;
            transform: scale(1.05);
        }

        .login-checkbox:checked::after {
            content: '✓';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-size: 0.8rem;
            font-weight: 700;
        }

        .login-checkbox-label {
            font-size: 0.9375rem;
            color: #374151;
            cursor: pointer;
            user-select: none;
            font-weight: 500;
        }

        /* Enhanced Button Styling */
        .login-btn {
            width: 100%;
            background: linear-gradient(135deg, var(--login-primary) 0%, #4f46e5 100%) !important;
            color: white !important;
            border: none !important;
            border-radius: 14px !important;
            padding: 1rem 1.5rem !important;
            font-size: 0.9375rem !important;
            font-weight: 600 !important;
            transition: all 0.3s ease !important;
            box-shadow: 0 6px 20px 0 rgba(99, 102, 241, 0.25) !important;
            cursor: pointer !important;
            text-transform: none !important;
            letter-spacing: 0.025em !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 0.5rem !important;
            position: relative;
            overflow: hidden;
        }

        .login-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s ease;
        }

        .login-btn:hover::before {
            left: 100%;
        }

        .login-btn:hover {
            transform: translateY(-3px) !important;
            box-shadow: 0 12px 35px 0 rgba(99, 102, 241, 0.4) !important;
            color: white !important;
            text-decoration: none !important;
        }

        .login-btn:active {
            transform: translateY(-1px) !important;
        }

        .login-btn:disabled {
            opacity: 0.6 !important;
            transform: none !important;
            cursor: not-allowed !important;
        }

        /* Enhanced Links Styling */
        .login-links {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1.75rem;
            padding-top: 1.5rem;
            border-top: 1px solid #f3f4f6;
        }

        .login-link {
            color: var(--login-primary) !important;
            text-decoration: none !important;
            font-size: 0.9375rem !important;
            font-weight: 600 !important;
            transition: all 0.3s ease !important;
            padding: 0.75rem 1rem;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(99, 102, 241, 0.05);
            border: 1px solid rgba(99, 102, 241, 0.1);
        }

        .login-link:hover {
            color: white !important;
            text-decoration: none !important;
            background: var(--login-primary);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
        }

        .login-link i {
            font-size: 0.875rem;
            opacity: 0.8;
        }

        .login-link:hover i {
            opacity: 1;
        }

        /* Hide original AdminLTE styling */
        .input-group,
        .input-group-append,
        .input-group-text,
        .icheck-primary {
            display: none !important;
        }

        .login-box-msg {
            display: none !important;
        }

        .card-body {
            background: transparent !important;
            border: none !important;
            box-shadow: none !important;
        }

        /* Demo section styling */
        .demo-access-section {
            background: var(--login-background) !important;
            border-radius: 12px !important;
            margin-bottom: 1.5rem !important;
            padding: 1.5rem !important;
            border: 1px solid var(--login-border) !important;
        }

        .demo-access-section .btn {
            border-radius: 8px !important;
            font-weight: 600 !important;
            font-size: 0.8125rem !important;
            padding: 0.5rem 1rem !important;
        }

        /* Loading state */
        .login-loading {
            opacity: 0.6;
            pointer-events: none;
        }

        .login-spinner {
            width: 18px;
            height: 18px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .login-logo a {
                font-size: 1.5rem !important;
            }

            .login-logo-icon {
                width: 40px;
                height: 40px;
                font-size: 1.25rem;
            }

            .login-links {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
        }
    </style>
@endsection

@section('content')
    <div class="login-card-body">
        <!-- Welcome Header -->
        <div class="login-header">
            <h2 style="font-size: 1.75rem; font-weight: 700; color: #111827; margin-bottom: 0.5rem; text-align: center;">
                Welcome Back
            </h2>
            <p class="login-welcome-text" style="text-align: center;">
                Sign in to your account to continue
            </p>
        </div>

        <!-- Login Form -->
        <form id="login_form" action="{{route('authenticate')}}" method="post" style="margin-top: 2rem;">
            @csrf

            <!-- Email Field -->
            <div class="login-form-group">
                <label class="login-label" for="email">Email Address</label>
                <div class="login-input-wrapper">
                    <input name="email" type="email" class="login-input" placeholder="Enter your email address" id="email" required>
                    <i class="fas fa-envelope login-input-icon"></i>
                </div>
            </div>

            <!-- Password Field -->
            <div class="login-form-group">
                <label class="login-label" for="password">Password</label>
                <div class="login-input-wrapper">
                    <input name="password" type="password" class="login-input" placeholder="Enter your password" id="password" required>
                    <i class="fas fa-lock login-input-icon"></i>
                </div>
            </div>

            <!-- Remember Me -->
            <div class="login-remember-wrapper">
                <input name="remember_me" type="checkbox" id="remember" class="login-checkbox">
                <label for="remember" class="login-checkbox-label">Remember me for 30 days</label>
            </div>

            <!-- Hidden reCAPTCHA token -->
            <div id="g_token_append"></div>

            <!-- Login Button -->
            <button type="{{get_settings('recaptcha_key', isset($domain_seller_id)?$domain_seller_id:'') && isset(json_decode(get_settings('recaptcha_key', isset($domain_seller_id)?$domain_seller_id:''))->recaptcha_site_key)?'button':'submit'}}" class="login-btn signIn" id="loginBtn">
                <span class="login-btn-text">Sign In</span>
                <div class="login-spinner" style="display: none;"></div>
            </button>
        </form>

        <!-- Links -->
        <div class="login-links">
            <a href="{{route('password.request')}}" class="login-link">
                <i class="fas fa-key" style="margin-right: 0.5rem;"></i>
                Forgot Password?
            </a>
            @if ($registration_status=='enable')
                <a href="{{route('pricing')}}" class="login-link">
                    <i class="fas fa-user-plus" style="margin-right: 0.5rem;"></i>
                    Create Account
                </a>
            @endif
        </div>
    </div>
@endsection
@section('extra-script')
    <script src="https://www.google.com/recaptcha/api.js"></script>
    @if(get_settings('recaptcha_key', isset($domain_seller_id)?$domain_seller_id:'') && isset(json_decode(get_settings('recaptcha_key', isset($domain_seller_id)?$domain_seller_id:''))->recaptcha_site_key))
    <script src="https://www.google.com/recaptcha/api.js?render={{json_decode(get_settings('recaptcha_key', isset($domain_seller_id)?$domain_seller_id:''))->recaptcha_site_key}}"></script>
    <script>
        $(document).on('click', '.signIn', function (e) {
            e.preventDefault();
            grecaptcha.ready(function () {
                grecaptcha.execute('{{json_decode(get_settings('recaptcha_key', isset($domain_seller_id)?$domain_seller_id:''))->recaptcha_site_key}}', {action: 'submit'}).then(function (token) {
                    // Add your logic to submit to your backend server here.
                    if (token) {
                        $('#g_token_append').html(`<input type="hidden" name="grecaptcha_response" value="${token}">`);
                        $('#login_form').submit();
                    }
                });
            });
        })
    </script>
    @endif
    <script>

        $("#copy-btn").click(function () {
            // Demo credentials removed for security
            $("#email").val("");
            $("#password").val("");
        });
        localStorage.clear('noticeCounter');

        // Enhanced form validation and loading states
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('login_form');
            const loginBtn = document.getElementById('loginBtn');
            const spinner = document.querySelector('.login-spinner');
            const btnText = document.querySelector('.login-btn-text');

            // Form validation
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');

            function validateEmail(email) {
                const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                return re.test(email);
            }

            function updateInputState(input, isValid) {
                if (isValid) {
                    input.style.borderColor = 'var(--login-success)';
                    input.style.boxShadow = '0 0 0 3px rgba(16, 185, 129, 0.1)';
                } else if (input.value.length > 0) {
                    input.style.borderColor = 'var(--login-danger)';
                    input.style.boxShadow = '0 0 0 3px rgba(239, 68, 68, 0.1)';
                } else {
                    input.style.borderColor = 'var(--login-border)';
                    input.style.boxShadow = 'none';
                }
            }

            emailInput.addEventListener('input', function() {
                updateInputState(this, validateEmail(this.value));
                updateSubmitButton();
            });

            passwordInput.addEventListener('input', function() {
                updateInputState(this, this.value.length >= 6);
                updateSubmitButton();
            });

            function updateSubmitButton() {
                const isFormValid = validateEmail(emailInput.value) && passwordInput.value.length >= 6;
                loginBtn.disabled = !isFormValid;
            }

            // Loading state on form submission
            form.addEventListener('submit', function(e) {
                if (!loginBtn.disabled) {
                    loginBtn.disabled = true;
                    spinner.style.display = 'block';
                    btnText.textContent = 'Signing In...';
                    loginBtn.classList.add('login-loading');
                }
            });

            // Reset form state on page focus (in case of back navigation)
            window.addEventListener('focus', function() {
                loginBtn.disabled = false;
                spinner.style.display = 'none';
                btnText.textContent = 'Sign In';
                loginBtn.classList.remove('login-loading');
            });
        });
    </script>
@endsection
