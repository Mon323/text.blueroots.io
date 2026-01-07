@extends('layouts.admin')

@section('title')
    Smart Import Settings
@endsection

@section('content')
    <section class="content">
        <div class="row">
            <div class="col-12 mt-3">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">
                            Smart Import Settings
                        </h2>
                        <div class="float-right">
                            <button type="button" class="btn btn-sm btn-info" id="testServicesBtn">
                                <i class="fa fa-check-circle"></i> Test Services
                            </button>
                        </div>
                    </div>

                    <div class="card-body">
                        @if(session('success'))
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                {{ session('success') }}
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        @endif

                        @if($errors->any())
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                @foreach($errors->all() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        @endif

                        <!-- Service Status -->
                        <div class="row mb-4">
                            <div class="col-md-12">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h5 class="card-title mb-3">Service Status</h5>
                                        <div id="serviceStatus">
                                            <div class="text-muted">
                                                <i class="fa fa-spinner fa-spin"></i> Click "Test Services" to check status...
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Configuration Form -->
                        <form method="POST" action="{{ route('admin.settings.smart.import.update') }}">
                            @csrf

                            <!-- Smart Import Status -->
                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">Smart Import Status</label>
                                <div class="col-sm-9">
                                    <select name="smart_import_status" class="form-control">
                                        <option value="active" {{ $smart_import_status === 'active' ? 'selected' : '' }}>Active</option>
                                        <option value="inactive" {{ $smart_import_status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                    </select>
                                    <small class="form-text text-muted">Enable or disable Smart Import feature for customers</small>
                                </div>
                            </div>

                            <hr class="my-4">

                            <!-- CloudConvert Settings -->
                            <h5 class="mb-3">CloudConvert API Configuration</h5>

                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">API Key</label>
                                <div class="col-sm-9">
                                    <input type="text" name="cloudconvert_api_key" class="form-control"
                                           value="{{ $cloudconvert_api_key }}"
                                           placeholder="Enter CloudConvert API Key">
                                    <small class="form-text text-muted">
                                        Get your API key from <a href="https://cloudconvert.com/dashboard/api/v2/keys" target="_blank">CloudConvert Dashboard</a>
                                    </small>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">Sandbox Mode</label>
                                <div class="col-sm-9">
                                    <select name="cloudconvert_sandbox" class="form-control">
                                        <option value="false" {{ !$cloudconvert_sandbox ? 'selected' : '' }}>Disabled (Production)</option>
                                        <option value="true" {{ $cloudconvert_sandbox ? 'selected' : '' }}>Enabled (Testing)</option>
                                    </select>
                                    <small class="form-text text-muted">Enable sandbox mode for testing without using API credits</small>
                                </div>
                            </div>

                            <hr class="my-4">

                            <!-- Pandas Service Settings -->
                            <h5 class="mb-3">Pandas Microservice Configuration</h5>

                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">Service URL</label>
                                <div class="col-sm-9">
                                    <input type="url" name="pandas_service_url" class="form-control"
                                           value="{{ $pandas_service_url }}"
                                           placeholder="http://pandas-microservice:8001">
                                    <small class="form-text text-muted">
                                        Docker container URL (internal network) or external URL if hosted separately
                                    </small>
                                </div>
                            </div>

                            <hr class="my-4">

                            <!-- Supported Formats Info -->
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="alert alert-info">
                                        <h6 class="alert-heading"><i class="fa fa-info-circle"></i> Supported Formats (200+)</h6>
                                        <ul class="mb-0 pl-3">
                                            <li><strong>Spreadsheets:</strong> XLSX, XLS, ODS, Numbers, CSV, TSV</li>
                                            <li><strong>Documents:</strong> PDF, DOC, DOCX, ODT, RTF (extracts tables)</li>
                                            <li><strong>Databases:</strong> MDB, ACCDB, DBF</li>
                                            <li><strong>Data Formats:</strong> JSON, XML, HTML, vCard (VCF), LDIF</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- Submit Button -->
                            <div class="form-group row">
                                <div class="col-sm-9 offset-sm-3">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa fa-save"></i> Save Settings
                                    </button>
                                    <a href="{{ route('admin.settings.index') }}" class="btn btn-secondary">
                                        <i class="fa fa-times"></i> Cancel
                                    </a>
                                </div>
                            </div>
                        </form>

                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('extra-js')
<script>
    $(document).ready(function() {
        // Test Services Button
        $('#testServicesBtn').click(function() {
            const btn = $(this);
            const originalHtml = btn.html();

            btn.html('<i class="fa fa-spinner fa-spin"></i> Testing...').prop('disabled', true);

            $.ajax({
                url: '{{ route("admin.settings.smart.import.test") }}',
                method: 'GET',
                success: function(response) {
                    let html = '<div class="row">';

                    // Pandas Service Status
                    html += '<div class="col-md-6">';
                    html += '<div class="card ' + (response.pandas_service.healthy ? 'border-success' : 'border-danger') + '">';
                    html += '<div class="card-body">';
                    html += '<h6><i class="fa fa-server"></i> Pandas Microservice</h6>';
                    html += '<p class="mb-1"><strong>Status:</strong> ';
                    html += response.pandas_service.healthy
                        ? '<span class="badge badge-success">Connected</span>'
                        : '<span class="badge badge-danger">Not Reachable</span>';
                    html += '</p>';
                    html += '<p class="mb-0"><strong>URL:</strong> ' + response.pandas_service.url + '</p>';
                    html += '</div></div></div>';

                    // CloudConvert Status
                    html += '<div class="col-md-6">';
                    html += '<div class="card ' + (response.cloudconvert.configured ? 'border-success' : 'border-warning') + '">';
                    html += '<div class="card-body">';
                    html += '<h6><i class="fa fa-cloud"></i> CloudConvert API</h6>';
                    html += '<p class="mb-1"><strong>Status:</strong> ';
                    html += response.cloudconvert.configured
                        ? '<span class="badge badge-success">Configured</span>'
                        : '<span class="badge badge-warning">Not Configured</span>';
                    html += '</p>';
                    html += '<p class="mb-0"><strong>Mode:</strong> ' + response.cloudconvert.sandbox + '</p>';
                    html += '</div></div></div>';

                    html += '</div>';

                    // Supported Formats Count
                    html += '<div class="mt-2 text-center text-muted">';
                    html += '<small><i class="fa fa-check-circle text-success"></i> ' + response.supported_formats.length + ' file formats supported</small>';
                    html += '</div>';

                    $('#serviceStatus').html(html);
                },
                error: function() {
                    $('#serviceStatus').html('<div class="alert alert-danger">Failed to test services</div>');
                },
                complete: function() {
                    btn.html(originalHtml).prop('disabled', false);
                }
            });
        });
    });
</script>
@endsection
