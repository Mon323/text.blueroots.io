@extends('layouts.customer')

@section('title', 'Purchase Infobip Numbers')

@section('extra-css')
    <link rel="stylesheet" href="{{asset('plugins/select2/css/select2.min.css')}}">
    <style>
        .purchase-wizard {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        
        .wizard-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .wizard-steps {
            display: flex;
            background: #f8f9fa;
            padding: 0;
            margin: 0;
            list-style: none;
        }
        
        .wizard-step {
            flex: 1;
            text-align: center;
            padding: 20px 10px;
            position: relative;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .wizard-step.active {
            background: #007bff;
            color: white;
        }
        
        .wizard-step.completed {
            background: #28a745;
            color: white;
        }
        
        .wizard-step.disabled {
            color: #6c757d;
            cursor: not-allowed;
        }
        
        .step-content {
            padding: 30px;
            min-height: 400px;
        }
        
        .number-summary {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            background: #f8f9fa;
        }
        
        .cost-breakdown {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 20px;
        }
        
        .payment-method {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .payment-method:hover,
        .payment-method.selected {
            border-color: #007bff;
            background: #f8f9ff;
        }
        
        .confirmation-summary {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 25px;
            border-left: 5px solid #28a745;
        }
        
        .success-animation {
            text-align: center;
            padding: 50px;
        }
        
        .success-icon {
            font-size: 4rem;
            color: #28a745;
            animation: bounce 1s infinite;
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {transform: translateY(0);}
            40% {transform: translateY(-10px);}
            60% {transform: translateY(-5px);}
        }
        
        .capability-badge {
            font-size: 11px;
            padding: 4px 8px;
            border-radius: 12px;
            margin-right: 5px;
        }
    </style>
@endsection

@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    
                    <div class="purchase-wizard">
                        <div class="wizard-header">
                            <h2><i class="fas fa-shopping-cart"></i> Complete Your Purchase</h2>
                            <p class="mb-0">Secure checkout for your Infobip numbers</p>
                        </div>
                        
                        <!-- Wizard Steps -->
                        <ul class="wizard-steps">
                            <li class="wizard-step active" data-step="1">
                                <i class="fas fa-list-check"></i>
                                <div>Review Order</div>
                            </li>
                            <li class="wizard-step disabled" data-step="2">
                                <i class="fas fa-credit-card"></i>
                                <div>Payment</div>
                            </li>
                            <li class="wizard-step disabled" data-step="3">
                                <i class="fas fa-check-circle"></i>
                                <div>Confirmation</div>
                            </li>
                            <li class="wizard-step disabled" data-step="4">
                                <i class="fas fa-flag-checkered"></i>
                                <div>Complete</div>
                            </li>
                        </ul>
                        
                        <!-- Step Content -->
                        <div class="step-content">
                            
                            <!-- Step 1: Review Order -->
                            <div id="step-1" class="step-panel">
                                <h4 class="mb-4">Review Your Selected Numbers</h4>
                                
                                <div id="selected-numbers-review">
                                    <!-- Numbers will be loaded here -->
                                    <div class="text-center py-5" id="no-numbers">
                                        <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                                        <h5>No Numbers Selected</h5>
                                        <p class="text-muted">You haven't selected any numbers for purchase.</p>
                                        <a href="{{route('customer.infobip.browse')}}" class="btn btn-primary">
                                            <i class="fas fa-search"></i> Browse Numbers
                                        </a>
                                    </div>
                                </div>
                                
                                <div id="order-summary" style="display: none;">
                                    <div class="row mt-4">
                                        <div class="col-md-8">
                                            <div class="d-flex justify-content-between">
                                                <button type="button" class="btn btn-outline-secondary" onclick="goBack()">
                                                    <i class="fas fa-arrow-left"></i> Back to Browse
                                                </button>
                                                <button type="button" class="btn btn-primary" onclick="nextStep(2)">
                                                    Proceed to Payment <i class="fas fa-arrow-right"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="cost-breakdown">
                                                <h6>Order Total</h6>
                                                <div id="cost-details">
                                                    <!-- Cost details will be populated here -->
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Step 2: Payment -->
                            <div id="step-2" class="step-panel" style="display: none;">
                                <h4 class="mb-4">Choose Payment Method</h4>
                                
                                <div class="row">
                                    <div class="col-md-8">
                                        <!-- Payment Methods -->
                                        <div class="payment-method" data-method="stripe" onclick="selectPaymentMethod('stripe')">
                                            <div class="d-flex align-items-center">
                                                <i class="fab fa-stripe fa-2x text-primary mr-3"></i>
                                                <div>
                                                    <h6 class="mb-1">Credit/Debit Card</h6>
                                                    <small class="text-muted">Pay securely with Stripe</small>
                                                </div>
                                                <div class="ml-auto">
                                                    <i class="fas fa-check-circle text-success" style="display: none;"></i>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="payment-method" data-method="paypal" onclick="selectPaymentMethod('paypal')">
                                            <div class="d-flex align-items-center">
                                                <i class="fab fa-paypal fa-2x text-info mr-3"></i>
                                                <div>
                                                    <h6 class="mb-1">PayPal</h6>
                                                    <small class="text-muted">Pay with your PayPal account</small>
                                                </div>
                                                <div class="ml-auto">
                                                    <i class="fas fa-check-circle text-success" style="display: none;"></i>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Stripe Card Form (shown when Stripe is selected) -->
                                        <div id="stripe-form" style="display: none;">
                                            <div class="card mt-3">
                                                <div class="card-header">
                                                    <h6><i class="fas fa-credit-card"></i> Card Details</h6>
                                                </div>
                                                <div class="card-body">
                                                    <div id="stripe-elements">
                                                        <!-- Stripe Elements will be mounted here -->
                                                    </div>
                                                    <div id="stripe-errors" class="text-danger mt-2"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-4">
                                        <div class="cost-breakdown">
                                            <h6>Payment Summary</h6>
                                            <div id="payment-summary">
                                                <!-- Payment summary will be shown here -->
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="d-flex justify-content-between mt-4">
                                    <button type="button" class="btn btn-outline-secondary" onclick="prevStep(1)">
                                        <i class="fas fa-arrow-left"></i> Back
                                    </button>
                                    <button type="button" class="btn btn-success" id="process-payment" onclick="processPayment()" disabled>
                                        <i class="fas fa-lock"></i> Process Payment
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Step 3: Confirmation -->
                            <div id="step-3" class="step-panel" style="display: none;">
                                <div class="text-center">
                                    <div class="success-animation">
                                        <i class="fas fa-check-circle success-icon"></i>
                                        <h4 class="mt-3">Payment Processing...</h4>
                                        <p class="text-muted">Please wait while we process your payment and activate your numbers</p>
                                        
                                        <div class="progress mt-4" style="height: 10px;">
                                            <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                                 role="progressbar" style="width: 0%" id="processing-progress"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Step 4: Complete -->
                            <div id="step-4" class="step-panel" style="display: none;">
                                <div class="success-animation">
                                    <i class="fas fa-check-circle success-icon"></i>
                                    <h4 class="text-success mt-3">Purchase Successful!</h4>
                                    <p class="text-muted">Your Infobip numbers have been activated and are ready to use</p>
                                </div>
                                
                                <div class="confirmation-summary mt-4">
                                    <h6><i class="fas fa-receipt"></i> Purchase Summary</h6>
                                    <div id="final-summary">
                                        <!-- Final purchase summary -->
                                    </div>
                                </div>
                                
                                <div class="text-center mt-4">
                                    <a href="{{route('customer.infobip.index')}}" class="btn btn-primary btn-lg mr-3">
                                        <i class="fas fa-list"></i> View My Numbers
                                    </a>
                                    <a href="{{route('customer.infobip.browse')}}" class="btn btn-outline-primary btn-lg">
                                        <i class="fas fa-plus"></i> Purchase More
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('extra-scripts')
    <!-- Stripe.js -->
    <script src="https://js.stripe.com/v3/"></script>
    
    <script>
        let selectedNumbers = [];
        let currentStep = 1;
        let stripe = null;
        let cardElement = null;
        let selectedPaymentMethod = null;
        
        $(document).ready(function() {
            // Load selected numbers from session storage
            const storedNumbers = sessionStorage.getItem('selectedNumbers');
            if (storedNumbers) {
                selectedNumbers = JSON.parse(storedNumbers);
                displaySelectedNumbers();
            }
            
            // Initialize Stripe (you'll need to add your publishable key)
            // stripe = Stripe('pk_test_your_stripe_key');
        });
        
        function displaySelectedNumbers() {
            if (selectedNumbers.length === 0) {
                $('#no-numbers').show();
                $('#order-summary').hide();
                return;
            }
            
            $('#no-numbers').hide();
            $('#order-summary').show();
            
            let numbersHtml = '';
            let setupTotal = 0;
            let monthlyTotal = 0;
            
            selectedNumbers.forEach(function(number, index) {
                const setupCost = parseFloat(number.setupPrice || 0);
                const monthlyCost = parseFloat(number.monthlyPrice || 0);
                
                setupTotal += setupCost;
                monthlyTotal += monthlyCost;
                
                const capabilities = (number.capabilities || []).map(cap => 
                    `<span class="badge badge-primary capability-badge">${cap}</span>`
                ).join('');
                
                numbersHtml += `
                    <div class="number-summary">
                        <div class="row align-items-center">
                            <div class="col-md-4">
                                <h6 class="mb-1">${number.number}</h6>
                                <small class="text-muted">${number.country} • ${number.type}</small>
                            </div>
                            <div class="col-md-4">
                                <div class="capabilities">
                                    ${capabilities}
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div>Setup: €${setupCost.toFixed(2)}</div>
                                <div>Monthly: €${monthlyCost.toFixed(2)}</div>
                            </div>
                            <div class="col-md-1">
                                <button class="btn btn-sm btn-outline-danger" onclick="removeNumber(${index})">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            $('#selected-numbers-review').html(numbersHtml);
            
            // Update cost details
            const total = setupTotal + monthlyTotal;
            const tax = total * 0.2; // 20% VAT
            const grandTotal = total + tax;
            
            $('#cost-details').html(`
                <div class="d-flex justify-content-between">
                    <span>Setup Fees:</span>
                    <span>€${setupTotal.toFixed(2)}</span>
                </div>
                <div class="d-flex justify-content-between">
                    <span>Monthly Fees:</span>
                    <span>€${monthlyTotal.toFixed(2)}</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <span>Subtotal:</span>
                    <span>€${total.toFixed(2)}</span>
                </div>
                <div class="d-flex justify-content-between">
                    <span>VAT (20%):</span>
                    <span>€${tax.toFixed(2)}</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <strong>Total:</strong>
                    <strong>€${grandTotal.toFixed(2)}</strong>
                </div>
            `);
            
            // Update payment summary
            $('#payment-summary').html($('#cost-details').html());
        }
        
        function removeNumber(index) {
            selectedNumbers.splice(index, 1);
            sessionStorage.setItem('selectedNumbers', JSON.stringify(selectedNumbers));
            displaySelectedNumbers();
        }
        
        function nextStep(step) {
            if (selectedNumbers.length === 0) {
                toastr.error('Please select at least one number');
                return;
            }
            
            // Hide current step
            $(`#step-${currentStep}`).hide();
            $(`.wizard-step[data-step="${currentStep}"]`).removeClass('active').addClass('completed');
            
            // Show next step
            currentStep = step;
            $(`#step-${currentStep}`).show();
            $(`.wizard-step[data-step="${currentStep}"]`).removeClass('disabled').addClass('active');
        }
        
        function prevStep(step) {
            // Hide current step
            $(`#step-${currentStep}`).hide();
            $(`.wizard-step[data-step="${currentStep}"]`).removeClass('active').addClass('disabled');
            
            // Show previous step
            currentStep = step;
            $(`#step-${currentStep}`).show();
            $(`.wizard-step[data-step="${currentStep}"]`).removeClass('completed').addClass('active');
        }
        
        function goBack() {
            window.location.href = '{{route("customer.infobip.browse")}}';
        }
        
        function selectPaymentMethod(method) {
            selectedPaymentMethod = method;
            
            // Update UI
            $('.payment-method').removeClass('selected');
            $('.payment-method .fa-check-circle').hide();
            
            $(`.payment-method[data-method="${method}"]`).addClass('selected');
            $(`.payment-method[data-method="${method}"] .fa-check-circle`).show();
            
            // Show/hide method-specific forms
            if (method === 'stripe') {
                $('#stripe-form').show();
                initializeStripe();
            } else {
                $('#stripe-form').hide();
            }
            
            $('#process-payment').prop('disabled', false);
        }
        
        function initializeStripe() {
            if (!stripe) {
                // Initialize Stripe with your publishable key
                console.log('Stripe not initialized - add your publishable key');
                return;
            }
            
            const elements = stripe.elements();
            cardElement = elements.create('card', {
                style: {
                    base: {
                        fontSize: '16px',
                        color: '#424770',
                        '::placeholder': {
                            color: '#aab7c4',
                        },
                    },
                },
            });
            
            cardElement.mount('#stripe-elements');
            
            cardElement.on('change', function(event) {
                const displayError = document.getElementById('stripe-errors');
                if (event.error) {
                    displayError.textContent = event.error.message;
                } else {
                    displayError.textContent = '';
                }
            });
        }
        
        function processPayment() {
            if (selectedNumbers.length === 0) {
                toastr.error('No numbers selected');
                return;
            }
            
            nextStep(3);
            simulateProcessing();
        }
        
        function simulateProcessing() {
            let progress = 0;
            const interval = setInterval(function() {
                progress += Math.random() * 15;
                if (progress > 100) progress = 100;
                
                $('#processing-progress').css('width', progress + '%');
                
                if (progress >= 100) {
                    clearInterval(interval);
                    setTimeout(function() {
                        completePurchase();
                    }, 1000);
                }
            }, 200);
        }
        
        function completePurchase() {
            // In real implementation, this would call the backend API
            // For demo purposes, we'll simulate success
            
            const setupTotal = selectedNumbers.reduce((sum, n) => sum + parseFloat(n.setupPrice || 0), 0);
            const monthlyTotal = selectedNumbers.reduce((sum, n) => sum + parseFloat(n.monthlyPrice || 0), 0);
            const subtotal = setupTotal + monthlyTotal;
            const tax = subtotal * 0.2;
            const total = subtotal + tax;
            
            $('#final-summary').html(`
                <div class="row mb-2">
                    <div class="col-6">Numbers Purchased:</div>
                    <div class="col-6 text-right">${selectedNumbers.length}</div>
                </div>
                <div class="row mb-2">
                    <div class="col-6">Total Cost:</div>
                    <div class="col-6 text-right">€${total.toFixed(2)}</div>
                </div>
                <div class="row mb-2">
                    <div class="col-6">Payment Method:</div>
                    <div class="col-6 text-right">${selectedPaymentMethod === 'stripe' ? 'Credit Card' : 'PayPal'}</div>
                </div>
                <div class="row mb-2">
                    <div class="col-6">Status:</div>
                    <div class="col-6 text-right"><span class="badge badge-success">Active</span></div>
                </div>
            `);
            
            nextStep(4);
            
            // Clear session storage
            sessionStorage.removeItem('selectedNumbers');
            
            // Show success message
            toastr.success('Purchase completed successfully!');
        }
    </script>
@endsection