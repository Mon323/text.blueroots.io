@extends('layouts.customer')

@section('title', 'Browse Infobip Numbers')

@section('extra-css')
    <link rel="stylesheet" href="{{asset('plugins/select2/css/select2.min.css')}}">
    <style>
        .number-card {
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .number-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-color: #007bff;
        }
        
        .number-card.selected {
            border-color: #28a745;
            background-color: #f8fff9;
        }
        
        .filter-panel {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .filter-panel .form-control,
        .filter-panel .select2-container--default .select2-selection--single {
            border-radius: 20px;
        }
        
        .capability-badge {
            font-size: 12px;
            padding: 5px 10px;
            border-radius: 15px;
        }
        
        .cost-calculator {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
        }
        
        .loading-spinner {
            text-align: center;
            padding: 50px;
        }
        
        .number-preview {
            font-size: 1.2em;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .setup-cost {
            color: #e74c3c;
            font-weight: bold;
        }
        
        .monthly-cost {
            color: #27ae60;
            font-weight: bold;
        }
    </style>
@endsection

@section('content')
    <section class="content">
        <div class="container-fluid">
            
            <!-- Filter Panel -->
            <div class="filter-panel">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h4><i class="fas fa-search"></i> Find Your Perfect Number</h4>
                        <p class="mb-0">Search available Infobip numbers by country, type, and capabilities</p>
                    </div>
                    <div class="col-md-4 text-right">
                        <button type="button" class="btn btn-light btn-lg" onclick="searchNumbers()">
                            <i class="fas fa-search"></i> Search Numbers
                        </button>
                    </div>
                </div>
                
                <div class="row mt-4">
                    <div class="col-md-3">
                        <label class="text-white">Country</label>
                        <select class="form-control" id="country" onchange="updateCostCalculator()">
                            @foreach($countries as $code => $name)
                                <option value="{{$code}}">{{$name}}</option>
                            @endforeach
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="text-white">Number Type</label>
                        <select class="form-control" id="type" onchange="updateCostCalculator()">
                            @foreach($types as $value => $label)
                                <option value="{{$value}}">{{$label}}</option>
                            @endforeach
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="text-white">Capabilities</label>
                        <select class="form-control" id="capabilities" multiple>
                            @foreach($capabilities as $capability)
                                <option value="{{$capability}}" {{$capability === 'SMS' ? 'selected' : ''}}>{{$capability}}</option>
                            @endforeach
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="text-white">Results Limit</label>
                        <select class="form-control" id="limit">
                            <option value="10">10 numbers</option>
                            <option value="25" selected>25 numbers</option>
                            <option value="50">50 numbers</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Search Results -->
            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-list"></i>
                                Available Numbers
                            </h3>
                            <div class="card-tools">
                                <span id="results-count" class="badge badge-info">0 results</span>
                            </div>
                        </div>
                        <div class="card-body">
                            <div id="loading" class="loading-spinner" style="display: none;">
                                <i class="fas fa-spinner fa-spin fa-2x text-muted"></i>
                                <p class="mt-3 text-muted">Searching available numbers...</p>
                            </div>
                            
                            <div id="no-results" class="text-center py-5" style="display: none;">
                                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No Numbers Found</h5>
                                <p class="text-muted">Try adjusting your search criteria</p>
                            </div>
                            
                            <div id="search-results">
                                <div class="text-center py-5">
                                    <i class="fas fa-phone fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">Ready to Search</h5>
                                    <p class="text-muted">Click "Search Numbers" to find available numbers</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Cost Calculator & Selection -->
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-calculator"></i>
                                Cost Calculator
                            </h3>
                        </div>
                        <div class="card-body">
                            <div id="cost-calculator">
                                <div class="text-center py-4">
                                    <i class="fas fa-euro-sign fa-2x text-muted mb-3"></i>
                                    <p class="text-muted">Select a number to see costs</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Selected Numbers -->
                    <div class="card mt-3">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-shopping-cart"></i>
                                Selected Numbers
                                <span id="selected-count" class="badge badge-success ml-2">0</span>
                            </h3>
                        </div>
                        <div class="card-body">
                            <div id="selected-numbers">
                                <p class="text-muted text-center">No numbers selected</p>
                            </div>
                            
                            <div id="purchase-section" style="display: none;">
                                <hr>
                                <div class="d-grid">
                                    <button type="button" class="btn btn-success btn-block" onclick="proceedToPurchase()">
                                        <i class="fas fa-credit-card"></i>
                                        Proceed to Purchase
                                    </button>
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
    <script src="{{asset('plugins/select2/js/select2.full.min.js')}}"></script>
    
    <script>
        let selectedNumbers = [];
        let availableNumbers = [];
        
        $(document).ready(function() {
            // Initialize Select2
            $('#capabilities').select2({
                placeholder: "Select capabilities",
                allowClear: true
            });
            
            $('#country, #type').select2();
        });
        
        function searchNumbers() {
            const filters = {
                country: $('#country').val(),
                type: $('#type').val(),
                capabilities: $('#capabilities').val(),
                limit: $('#limit').val()
            };
            
            if (!filters.capabilities || filters.capabilities.length === 0) {
                toastr.warning('Please select at least one capability');
                return;
            }
            
            $('#loading').show();
            $('#search-results').hide();
            $('#no-results').hide();
            
            $.post('{{route("customer.infobip.get-available")}}', filters)
                .done(function(response) {
                    if (response.success && response.data.numbers) {
                        displayNumbers(response.data.numbers);
                        $('#results-count').text(`${response.data.numbers.length} results`);
                    } else {
                        showNoResults();
                    }
                })
                .fail(function(xhr) {
                    const error = xhr.responseJSON?.message || 'Search failed. Please try again.';
                    toastr.error(error);
                    showNoResults();
                })
                .always(function() {
                    $('#loading').hide();
                });
        }
        
        function displayNumbers(numbers) {
            availableNumbers = numbers;
            let html = '';
            
            numbers.forEach(function(number, index) {
                const capabilities = number.capabilities ? number.capabilities.map(cap => 
                    `<span class="badge badge-primary capability-badge">${cap}</span>`
                ).join(' ') : '';
                
                html += `
                    <div class="number-card" onclick="selectNumber(${index})" id="number-${index}">
                        <div class="row align-items-center">
                            <div class="col-md-4">
                                <div class="number-preview">${number.number}</div>
                                <small class="text-muted">${number.country} • ${number.type}</small>
                            </div>
                            <div class="col-md-4">
                                <div class="capabilities mb-2">
                                    ${capabilities}
                                </div>
                            </div>
                            <div class="col-md-4 text-right">
                                <div class="setup-cost">Setup: €${number.setupPrice || '0.00'}</div>
                                <div class="monthly-cost">Monthly: €${number.monthlyPrice || '0.00'}</div>
                                <button class="btn btn-primary btn-sm mt-2" onclick="event.stopPropagation(); addToCart(${index})">
                                    <i class="fas fa-plus"></i> Select
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            $('#search-results').html(html).show();
        }
        
        function showNoResults() {
            $('#search-results').hide();
            $('#no-results').show();
            $('#results-count').text('0 results');
        }
        
        function selectNumber(index) {
            // Toggle selection visual feedback
            const card = $(`#number-${index}`);
            card.toggleClass('selected');
            
            updateCostCalculator(availableNumbers[index]);
        }
        
        function addToCart(index) {
            const number = availableNumbers[index];
            
            // Check if already selected
            if (selectedNumbers.find(n => n.numberId === number.numberId)) {
                toastr.warning('Number already selected');
                return;
            }
            
            selectedNumbers.push(number);
            updateSelectedNumbers();
            updateTotalCost();
            
            // Visual feedback
            $(`#number-${index}`).addClass('selected');
            toastr.success(`${number.number} added to cart`);
        }
        
        function removeFromCart(numberId) {
            selectedNumbers = selectedNumbers.filter(n => n.numberId !== numberId);
            updateSelectedNumbers();
            updateTotalCost();
            
            // Remove visual selection
            $('.number-card').removeClass('selected');
            selectedNumbers.forEach(function(num) {
                const index = availableNumbers.findIndex(n => n.numberId === num.numberId);
                if (index !== -1) {
                    $(`#number-${index}`).addClass('selected');
                }
            });
        }
        
        function updateSelectedNumbers() {
            const count = selectedNumbers.length;
            $('#selected-count').text(count);
            
            if (count === 0) {
                $('#selected-numbers').html('<p class="text-muted text-center">No numbers selected</p>');
                $('#purchase-section').hide();
                return;
            }
            
            let html = '';
            selectedNumbers.forEach(function(number) {
                html += `
                    <div class="selected-item mb-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong>${number.number}</strong><br>
                                <small class="text-muted">€${number.monthlyPrice || '0.00'}/month</small>
                            </div>
                            <button class="btn btn-sm btn-outline-danger" onclick="removeFromCart('${number.numberId}')">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                `;
            });
            
            $('#selected-numbers').html(html);
            $('#purchase-section').show();
        }
        
        function updateTotalCost() {
            const setupTotal = selectedNumbers.reduce((sum, n) => sum + parseFloat(n.setupPrice || 0), 0);
            const monthlyTotal = selectedNumbers.reduce((sum, n) => sum + parseFloat(n.monthlyPrice || 0), 0);
            
            $('#purchase-section').prepend(`
                <div class="cost-summary mb-3">
                    <div class="row">
                        <div class="col-6">Setup Cost:</div>
                        <div class="col-6 text-right"><strong>€${setupTotal.toFixed(2)}</strong></div>
                    </div>
                    <div class="row">
                        <div class="col-6">Monthly Cost:</div>
                        <div class="col-6 text-right"><strong>€${monthlyTotal.toFixed(2)}</strong></div>
                    </div>
                </div>
            `);
        }
        
        function updateCostCalculator(number = null) {
            if (!number) {
                $('#cost-calculator').html(`
                    <div class="text-center py-4">
                        <i class="fas fa-euro-sign fa-2x text-muted mb-3"></i>
                        <p class="text-muted">Select a number to see costs</p>
                    </div>
                `);
                return;
            }
            
            const setupCost = parseFloat(number.setupPrice || 0);
            const monthlyCost = parseFloat(number.monthlyPrice || 0);
            const yearlyTotal = (setupCost + (monthlyCost * 12));
            
            $('#cost-calculator').html(`
                <h5 class="text-center mb-3">${number.number}</h5>
                
                <div class="cost-breakdown">
                    <div class="row mb-2">
                        <div class="col-8">Setup Fee:</div>
                        <div class="col-4 text-right setup-cost">€${setupCost.toFixed(2)}</div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-8">Monthly Fee:</div>
                        <div class="col-4 text-right monthly-cost">€${monthlyCost.toFixed(2)}</div>
                    </div>
                    <hr>
                    <div class="row mb-3">
                        <div class="col-8"><strong>First Year Total:</strong></div>
                        <div class="col-4 text-right"><strong>€${yearlyTotal.toFixed(2)}</strong></div>
                    </div>
                </div>
                
                <div class="capabilities mb-3">
                    <small class="text-muted d-block mb-1">Capabilities:</small>
                    ${(number.capabilities || []).map(cap => 
                        `<span class="badge badge-primary capability-badge">${cap}</span>`
                    ).join(' ')}
                </div>
                
                <div class="d-grid">
                    <button class="btn btn-success btn-block" onclick="addToCart(availableNumbers.findIndex(n => n.numberId === '${number.numberId}'))">
                        <i class="fas fa-plus"></i> Add to Cart
                    </button>
                </div>
            `);
        }
        
        function proceedToPurchase() {
            if (selectedNumbers.length === 0) {
                toastr.warning('Please select at least one number');
                return;
            }
            
            // Store selection in session and redirect to purchase page
            sessionStorage.setItem('selectedNumbers', JSON.stringify(selectedNumbers));
            window.location.href = '{{route("customer.infobip.purchase")}}';
        }
    </script>
@endsection