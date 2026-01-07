@extends('layouts.customer')

@section('title', trans('customer.import_number'))

@section('extra-css')
    <link rel="stylesheet" href="{{asset('plugins/select2/css/select2.min.css')}}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
@endsection
<style>
    /* .tab {
        display: none;
    } */

    .step {
        height: 15px;
        width: 15px;
        margin: 0 2px;
        background-color: #bbbbbb;
        border: none;
        border-radius: 50%;
        display: inline-block;
        opacity: 0.5;
    }

    .step.active {
        opacity: 1;
    }

    .step.finish {
        background-color: #2e5cb8;
    }

    .card {
        overflow: auto;
    }
    .alert-warning {
        background: #ffbf00b3 !important;
        border-color: #e5ba3ac4 !important;
    }
    .custom-switch {
  position: relative;
  display: inline-block;
  width: 110px;
  height: 25px;
}

.custom-switch input {
  display: none;
}

.slider {
  position: absolute;
  cursor: pointer;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: #5b73e8 ;
  -webkit-transition: .4s;
  transition: .4s;
}

.slider:before {
    position: absolute;
    content: "";
    height: 22px;
    width: 23px;
    left: 2px;
    bottom: 2px;
    background-color: white;
    -webkit-transition: .4s;
    transition: .4s;
}

input:checked + .slider {
  background-color: #2ab934;
}

input:focus + .slider {
  box-shadow: 0 0 1px #2196F3;
}

input:checked + .slider:before {
  transform: translateX(82px);
}

/*------ ADDED CSS ---------*/
.on {
  display: none;
}

.on, .off {
  color: white;
  position: absolute;
  transform: translate(-50%, -50%);
  top: 50%;
  left: 50%;
  font-size: 10px;
  font-family: Verdana, sans-serif;
  user-select:none;
}

input:checked + .slider .on {
  display: block;
}

input:checked + .slider .off {
  display: none;
}

/*--------- END --------*/

/* Rounded sliders */
.slider.round {
  border-radius: 34px;
}

.slider.round:before {
  border-radius: 50%;
}
.formbold-mb-5 {
    margin-bottom: 20px;
  }

  .formbold-file-input input {
    opacity: 0;
    position: absolute;
    width: 100%;
  }

  .formbold-file-input label {
    position: relative;
    border: 1px dashed #e0e0e0;
    border-radius: 6px;
    min-height: 200px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 48px;
    text-align: center;
  }
  .formbold-drop-file {
    display: block;
    font-weight: 600;
    color: #07074d;
    font-size: 20px;
    margin-bottom: 8px;
  }
  .import-file-sec {
    margin: 5px 0px;
}

.download-sample-file {
    margin: 10px 0px;
}

  .form-file-icon-sec {
    font-weight: 500;
    font-size: 16px;
    color: #6b7280;
    display: block;
    margin-bottom: 8px;
  }
  .form-file-icon {
    color: #5b73e8;
    font-size: 35px;
}
.paste-text-note-sec{
    font-weight: 500;
    font-size: 10px;
    color: #5b73e8;
    line-height: 17px;
}
  .formbold-browse {
    font-weight: 500;
    font-size: 10px;
    color: #5b73e8;
    padding: 10px 20px;
}
.formbold-span-text {
    color: red;
    background: #c6c4c4;
    padding: 1px 3px;
    border-radius: 2px;
}
button.btn.btn-grp {
    border: 1px solid #5b73e8;
}
.button-group-sec{
    margin: 10px 0px;
}
.modal {
    top: 40px !important;
}
.seperate-btn.active{
    background: blue !important;
    color: white !important;
}

/* Enhanced File Upload Styles */
.formbold-file-input {
    position: relative;
    transition: all 0.3s ease;
}

.formbold-file-input label {
    transition: all 0.3s ease;
    cursor: pointer;
    background: linear-gradient(135deg, #f8f9ff 0%, #f1f3ff 100%);
    border: 2px dashed #5b73e8;
}

.formbold-file-input label:hover {
    background: linear-gradient(135deg, #f1f3ff 0%, #e8ecff 100%);
    border-color: #4760d9;
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(91, 115, 232, 0.15);
}

.form-file-icon {
    font-size: 45px !important;
    color: #5b73e8 !important;
    transition: all 0.3s ease;
}

.formbold-file-input label:hover .form-file-icon {
    transform: scale(1.1);
    color: #4760d9 !important;
}

/* File Upload Success State */
#file-upload-success {
    background: linear-gradient(135deg, #f0fff4 0%, #f7fef9 100%);
    border: 2px solid #10b981;
    border-radius: 10px;
    padding: 20px;
    margin-top: 10px;
}

.file-success-content {
    display: flex;
    align-items: center;
    gap: 15px;
}

.file-success-icon {
    font-size: 28px;
    color: #10b981 !important;
}

.file-success-info {
    flex: 1;
}

.file-name-display {
    font-weight: 600;
    color: #1f2937;
    margin-bottom: 4px;
}

.file-size-display {
    font-size: 12px;
    color: #6b7280;
    margin-bottom: 6px;
}

.file-success-message {
    color: #10b981;
    font-weight: 500;
    font-size: 14px;
}

/* Progress Bar Styles */
#upload-progress {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 20px;
    margin-top: 10px;
}

.progress-container {
    text-align: center;
}

.progress {
    height: 25px;
    border-radius: 15px;
    background-color: #e2e8f0;
    overflow: hidden;
    position: relative;
}

.progress-bar {
    border-radius: 15px;
    transition: width 0.3s ease;
    position: relative;
}

.progress-text {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    color: white;
    font-weight: 600;
    font-size: 12px;
    z-index: 1;
}

.progress-status {
    color: #4f46e5;
    font-weight: 500;
    font-size: 14px;
}

/* Processing States */
.processing-spinner {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Enhanced Next Button */
#nextBtn, #submitFormButton {
    background: linear-gradient(135deg, #5b73e8 0%, #4760d9 100%) !important;
    border: none !important;
    padding: 12px 30px !important;
    border-radius: 8px !important;
    font-weight: 600 !important;
    transition: all 0.3s ease !important;
    box-shadow: 0 4px 15px rgba(91, 115, 232, 0.2) !important;
}

#nextBtn:hover, #submitFormButton:hover {
    transform: translateY(-2px) !important;
    box-shadow: 0 6px 20px rgba(91, 115, 232, 0.3) !important;
}

/* Card Enhancements */
.card {
    border-radius: 15px !important;
    box-shadow: 0 10px 40px rgba(0,0,0,0.1) !important;
    border: none !important;
}

.card-header {
    background: linear-gradient(135deg, #5b73e8 0%, #4760d9 100%) !important;
    color: white !important;
    border-radius: 15px 15px 0 0 !important;
    padding: 20px 25px !important;
}

.card-header h2 {
    margin: 0 !important;
    font-weight: 600 !important;
}

/* Processing, Success, and Error States */
.processing-container, .success-container, .error-container {
    padding: 40px 20px;
    text-align: center;
}

.processing-container {
    color: #4f46e5;
}

.success-container {
    color: #10b981;
}

.error-container {
    color: #ef4444;
}

/* Enhanced Alert Styling */
.alert-warning {
    background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%) !important;
    border: 1px solid #f59e0b !important;
    border-left: 4px solid #f59e0b !important;
    border-radius: 8px !important;
}

/* Enhanced Form Inputs */
.form-control {
    border-radius: 8px !important;
    border: 2px solid #e2e8f0 !important;
    padding: 12px 15px !important;
    transition: all 0.3s ease !important;
}

.form-control:focus {
    border-color: #5b73e8 !important;
    box-shadow: 0 0 0 0.2rem rgba(91, 115, 232, 0.1) !important;
}
</style>
@section('content')
    <section class="content">
        <div class="row">
            <div class="col-12 mx-auto col-sm-10 mt-3">
                <div class="card overflow-hidden">
                    <div class="card-header">
                        <h2 class="card-title">@lang('customer.import_contact')</h2>
                    </div>
                    <form method="post" role="form" id="importForm"
                          action="{{route('customer.contact.import.contacts.store')}}" enctype="multipart/form-data">
                        @csrf

                        <input type="hidden" value="comma" name="seperate_type">
                        <input type="hidden" name="input_headers[]" id="header-hidden-input">
                        <div class="card-body tab">

                            <div class="alert alert-warning" role="alert">
                                <strong>{{trans('customer.upload_file_format')}}</strong> <span class="float-right">
                                        EX: 1.30981E+12
                            </div>
                            <div class="form-group mt-3">
                                <label for="import_name">Name *  <span class="text-danger ml-2" id="err_msg"></span> </label>
                                <input value="" type="text" name="import_name" class="form-control" id="import_name" placeholder="Name">

                            </div>
                            <label class="custom-switch">
                                <input type="checkbox" id="contact-toggle-btn">
                                <div class="slider round"><!--ADDED HTML -->
                                  <span class="on">{{trans('customer.paste')}}</span>
                                  <span class="off">{{trans('customer.import')}}</span><!--END-->
                                </div>
                              </label>
                              <div class="sample-file-sec">
                                {{trans('customer.Sample_File')}}
                              </div>
                              <div class="download-sample-file">
                                <a target="_blank" href="{{route('customer.download.sample',['type'=>'group'])}}" class="btn btn-primary btn-sm">@lang('customer.download_sample')</a>
                              </div>
                             <div id="import-contact-section">
                                <div class="import-file-sec">
                                    <span>{{trans('customer.import_file')}}  <span class="text-danger" id="err_msg_csv"></span></span>

                                  </div>
                                  <div class="formbold-mb-5 formbold-file-input">
                                    <input type="file" name="import_contact_csv" id="file" accept=".csv,.xls,.xlsx">
                                    <label for="file" id="file-upload-label">
                                      <div id="file-upload-content">
                                        <span class="formbold-drop-file">{{trans('customer.click_to_upload')}}</span>
                                        <span class="form-file-icon-sec"><i class="fas fa-cloud-upload-alt form-file-icon" aria-hidden="true"></i></span>
                                        <div class="formbold-browse">{{trans('customer.The_file_must_contains')}} <span class="formbold-span-text">Phone</span> Column, at the beginning for a successful import. Support file: <span class="formbold-span-text">.csv, .xls, .xlsx.</span>
                                            {{trans('customer.date_column_supported')}}: 2/1/90, 2/1/1990, and 1990-01-21.
                                        </div>
                                      </div>
                                    </label>

                                    <!-- File Upload Success State -->
                                    <div id="file-upload-success" class="d-none">
                                      <div class="file-success-content">
                                        <div class="file-success-icon">
                                          <i class="fas fa-check-circle text-success"></i>
                                        </div>
                                        <div class="file-success-info">
                                          <div class="file-name-display"></div>
                                          <div class="file-size-display"></div>
                                          <div class="file-success-message">
                                            <i class="fas fa-check mr-1"></i> File uploaded successfully
                                          </div>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-danger" id="remove-file-btn">
                                          <i class="fas fa-times"></i> Remove
                                        </button>
                                      </div>
                                    </div>

                                    <!-- Upload Progress Bar -->
                                    <div id="upload-progress" class="d-none">
                                      <div class="progress-container">
                                        <div class="progress">
                                          <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
                                               role="progressbar" style="width: 0%" id="progress-bar">
                                            <span class="progress-text">0%</span>
                                          </div>
                                        </div>
                                        <div class="progress-status mt-2">
                                          <i class="fas fa-upload mr-1"></i>
                                          <span id="progress-status-text">Preparing upload...</span>
                                        </div>
                                      </div>
                                    </div>
                                  </div>
                             <div class="row">
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" id="exampleCheck1" value="1">
                                        <label class="form-check-label" for="exampleCheck1">{{trans('customer.file_header_row')}}</label>
                                      </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="exampleCheck2" name="add_default_country_code">
                                    <label class="form-check-label" for="exampleCheck2">{{trans('customer.leading_phone_column')}}</label>
                                  </div>
                                </div>
                             </div>
                             </div>
                         <div id="contact-past-sec" class="d-none">
                            <div class="paste-text-box">
                                {{trans('customer.Paste_Text')}}
                             </div>
                             <div class="form-group">
                                <textarea class="form-control form-contact-paste" name="paste_contacts" id="form_contact_paste" cols="4" rows="5"></textarea>
                             </div>
                             <div class="paste-text-note-sec">
                                Note: You can upload a maximum of <span class="formbold-span-text">1000 rows</span>by copy-pasting. If you have more rows you'd like to import in one go, please save them in a file and upload the file.
                                Every number needs to include a <span class="formbold-span-text">county code</span> for a successful import.
                             </div>
                             <div class="button-group-sec">
                                <div class="btn-group btn-group-sm" role="group" aria-label="...">
                                    <button type="button" data-type="comma" class="btn btn-grp seperate-btn active">,({{trans('customer.Comma')}})</button>
                                    <button type="button" data-type="semiclone" class="btn btn-grp seperate-btn ml-2">;({{trans('customer.Semicolon')}})</button>
                                    <button type="button" data-type="bar" class="btn btn-grp seperate-btn ml-2">|({{trans('customer.Bar')}})</button>
                                    <button type="button" data-type="tab" class="btn btn-grp seperate-btn ml-2">{{trans('customer.Tab')}}</button>
                                    <button type="button" data-type="new_line" class="btn btn-grp seperate-btn ml-2">{{trans('customer.New_Line')}}</button>
                                </div>

                             </div>
                         </div>

                        </div>

                        <div class="card-body tab d-none">
                            <table class="table table-striped table-bordered dt-responsive nowrap">
                                <thead>
                                <tr>
                                    <th>@lang('customer.number')</th>
                                    <th>@lang('customer.name')</th>
                                    <th>@lang('customer.email')</th>
                                    <th>@lang('customer.address')</th>
                                    <th>@lang('customer.city')</th>
                                    <th>@lang('customer.state')</th>
                                    <th>@lang('customer.zip_code')</th>
                                    <th>@lang('customer.company')</th>
                                    <th>@lang('customer.note')</th>
                                </tr>
                                </thead>
                                <tbody id="import_contacts">

                                </tbody>
                            </table>
                        </div>
                        <div class="text-right" style="margin-right: 23px;">
                            <button class="btn btn-default" type="button" id="prevBtn">
                            </button>
                            <button class="btn btn-primary" type="button" id="nextBtn">{{trans('customer.Next')}}
                            </button>
                            <button type="submit" class="btn btn-primary d-none" id="submitFormButton">{{trans('customer.Submit')}}
                            </button>
                        </div>
                        <div style="text-align:center;">
                            <span class="step"></span>
                            <span class="step"></span>
                        </div>


                        <div class="modal fade" id="dynamicModalImport" tabindex="-1" role="dialog" aria-labelledby="dynamicModalImportLabel" aria-hidden="true">
                            <div class="modal-dialog" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="dynamicModalImportLabel">{{trans('customer.Dynamic_Import')}}</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row">
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label class="pt-2" for="">{{trans('customer.Select_Country_Code')}}</label>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <select name="country_code" class="form-control" id="country-code-select-modal">

                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label class="pt-2" for="">{{trans('customer.Select_Number')}}</label>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <select name="number" class="form-control" id="number-select-modal">

                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label class="pt-2" for="">{{trans('customer.Select_First_Name')}}</label>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <select name="first_name" class="form-control" id="first-name-select-modal">

                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label class="pt-2" for="">{{trans('customer.Select_Last_Name')}}</label>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <select name="last_name" class="form-control" id="last-name-select-modal">

                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label class="pt-2" for="">{{trans('customer.Select_Email')}}</label>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <select name="email" class="form-control" id="email-select-modal">

                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label class="pt-2" for="">{{trans('customer.Select_Address')}}</label>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <select name="address" class="form-control" id="address-select-modal">

                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label class="pt-2" for="">{{trans('customer.Select_City')}}</label>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <select name="city" class="form-control" id="city-select-modal">

                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label class="pt-2" for="">{{trans('customer.Select_Zipcode')}}</label>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <select name="zip_code" class="form-control" id="zipcode-select-modal">

                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label class="pt-2" for="">{{trans('customer.Select_Company')}}</label>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <select name="company" class="form-control" id="company-select-modal">

                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label class="pt-2" for="">{{trans('customer.Select_Note')}}</label>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <select name="note" class="form-control" id="note-select-modal">

                                                    </select>
                                                </div>
                                            </div>
                                        </div>


                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">{{trans('admin.close')}}</button>
                                        <button type="button" class="btn btn-primary modal-sv-btn" data-dismiss="modal">{{trans('customer.save_change')}}</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </form>
                </div>
            </div>
            <!-- /.card -->
        </div>
        <!-- /.col -->
        </div>
        <!-- /.row -->
    </section>
    <!-- /.content -->

@endsection

@section('extra-scripts')
    <script src="{{asset('plugins/jquery-validation/jquery.validate.min.js')}}"></script>
    <script src="{{asset('plugins/select2/js/select2.full.min.js')}}"></script>
    <script !src="">
        "use strict";

        $(function () {
            $('.select2').select2();
        });

        // Enhanced File Upload Handler
        $('#file').on('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                // Show upload progress
                showUploadProgress();

                // Simulate upload progress (replace with actual upload logic if needed)
                simulateFileUploadProgress(file);
            }
        });

        function showUploadProgress() {
            $('#file-upload-label').addClass('d-none');
            $('#file-upload-success').addClass('d-none');
            $('#upload-progress').removeClass('d-none');

            // Reset progress
            $('#progress-bar').css('width', '0%').find('.progress-text').text('0%');
            $('#progress-status-text').text('Preparing upload...');
        }

        function simulateFileUploadProgress(file) {
            let progress = 0;
            const interval = setInterval(() => {
                progress += Math.random() * 15;
                if (progress >= 100) {
                    progress = 100;
                    clearInterval(interval);
                    showUploadSuccess(file);
                }

                updateProgressBar(progress);
            }, 200);
        }

        function updateProgressBar(progress) {
            const roundedProgress = Math.round(progress);
            $('#progress-bar').css('width', roundedProgress + '%')
                             .find('.progress-text').text(roundedProgress + '%');

            if (progress < 30) {
                $('#progress-status-text').text('Uploading file...');
            } else if (progress < 70) {
                $('#progress-status-text').text('Processing file...');
            } else if (progress < 100) {
                $('#progress-status-text').text('Validating content...');
            } else {
                $('#progress-status-text').text('Upload complete!');
            }
        }

        function showUploadSuccess(file) {
            setTimeout(() => {
                $('#upload-progress').addClass('d-none');
                $('#file-upload-success').removeClass('d-none');

                // Display file information
                $('.file-name-display').text(file.name);
                $('.file-size-display').text(formatFileSize(file.size));

                // Show success animation
                $('#file-upload-success .file-success-icon').addClass('animate__animated animate__bounceIn');
            }, 500);
        }

        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        // Remove file handler
        $('#remove-file-btn').on('click', function() {
            $('#file').val('');
            $('#file-upload-success').addClass('d-none');
            $('#upload-progress').addClass('d-none');
            $('#file-upload-label').removeClass('d-none');

            // Reset error messages
            $('#err_msg_csv').html('');
        });

        // Enhanced form validation with visual feedback
        function validateFileInput() {
            const file = $('#file').val();
            const contactNumbers = $('.form-contact-paste').val().trim();

            if (!file && !contactNumbers) {
                showFileError('Please select a file or paste contact numbers.');
                return false;
            }

            if (file) {
                const fileExtension = file.split('.').pop().toLowerCase();
                const allowedExtensions = ['csv', 'xls', 'xlsx'];

                if (!allowedExtensions.includes(fileExtension)) {
                    showFileError('Please select a valid file format (.csv, .xls, .xlsx)');
                    return false;
                }
            }

            return true;
        }

        function showFileError(message) {
            $('#err_msg_csv').html('<small class="text-danger"><i class="fas fa-exclamation-triangle mr-1"></i>' + message + '</small>');

            // Shake animation for error
            $('#file-upload-label, #file-upload-success').addClass('animate__animated animate__shakeX');
            setTimeout(() => {
                $('#file-upload-label, #file-upload-success').removeClass('animate__animated animate__shakeX');
            }, 1000);
        }

        // Enhanced processing feedback
        function showProcessingState() {
            $('#import_contacts').html(`
                <tr class='text-center'>
                    <td colspan='9'>
                        <div class="processing-container">
                            <div class="processing-spinner">
                                <i class='fas fa-cog fa-spin fa-2x text-primary'></i>
                            </div>
                            <div class="mt-3">
                                <strong>Processing your file...</strong>
                                <div class="text-muted mt-1">Please wait while we analyze your contacts</div>
                            </div>
                        </div>
                    </td>
                </tr>
            `);
        }

        $(document).on('change', '.form-contact-paste', function(e){
            const paste_numbers=$(this).val();
            const seperate_type=$('input[name=seperate_type]').val();

            let type=',';
            if(seperate_type=='comma'){
                type=',';
            }else if(seperate_type=='semiclone'){
                type=';';
            }else if(seperate_type=='bar'){
                type='|';
            }else if(seperate_type=='tab'){
                type='  ';
            }

            const split_paste_numbers = paste_numbers.split(type);
            if(split_paste_numbers.length > 1000){

                $(this).oldValue = $(this).value!=$(this).oldValue?$(this).value:$(this).oldValue;
                $(this).value = $(this).oldValue?$(this).oldValue:"";
                return false;
            }
            return true;
        })

        $(document).on('click', '.seperate-btn', function(e){
            e.preventDefault();

            const type=$(this).attr('data-type');
            $('input[name=seperate_type]').val(type);

            $('.seperate-btn').removeClass('active');

            $(this).addClass('active');
        });


        $(document).ready(function () {
            $('.form-contact-paste').on('keyup or paste', function () {
                var all_contact_number = $(this).val();
                var contact_number = all_contact_number.replace(/[\n\r\s|]+/g, '');
                $('#form_contact_paste').text(contact_number?contact_number:'0');
            });
            });

        $(function () {
            $('#nextBtn').on('click', function () {
                const input_name = $('#import_name').val();

                // Enhanced name validation
                if (input_name == '') {
                    $('#import_name').css('border', '2px solid #ef4444').addClass('animate__animated animate__shakeX');
                    $('#err_msg').html('<small class="text-danger"><i class="fas fa-exclamation-triangle mr-1"></i>Please enter the import name</small>');

                    // Remove animation after 1 second
                    setTimeout(() => {
                        $('#import_name').removeClass('animate__animated animate__shakeX');
                    }, 1000);

                    return false;
                } else {
                    $('#import_name').css('border', '1px solid #10b981').removeClass('animate__animated animate__shakeX');
                    $('#err_msg').html('<small class="text-success"><i class="fas fa-check mr-1"></i>Name looks good!</small>');
                }

                // Enhanced file validation
                if (!validateFileInput()) {
                    return false;
                }

                const import_contact_csv = $('#file').val();
                const contact_numbers = $('.form-contact-paste').val();
                var contactNumbers = contact_numbers.replace(/[\n\r\s|]+/g, '');
                let form = $('#importForm');
                formValidate(form);
                let formData = new FormData(form[0]);
                formData.append('_token', '{{csrf_token()}}');
                formData.append('form_contact_numbers',contactNumbers);
                if(import_contact_csv){
                    formData.append('file', $('input[type=file]')[0].files[0]);
                }

                // Show enhanced processing state
                showProcessingState();
                $.ajax({
                    method: "POST",
                    url: "{{route('customer.contact.import.contacts.show')}}",
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function (res) {
                        if (res.status == 'success') {
                            // Show success animation
                            $('#import_contacts').html(`
                                <tr class='text-center'>
                                    <td colspan='9'>
                                        <div class="success-container animate__animated animate__fadeIn">
                                            <div class="text-success mb-3">
                                                <i class='fas fa-check-circle fa-3x'></i>
                                            </div>
                                            <div>
                                                <strong class="text-success">File processed successfully!</strong>
                                                <div class="text-muted mt-2">Ready to map your columns</div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            `);
                            if(res.type=='contact_paste'){
                                let html = '';
                            $.each(res.data, function (index, value) {
                                html += `
                            <tr>
                               <td>${value.number}</td>
                            </tr>
                             `
                            });

                            $('#import_contacts').html(html);
                            }else{
                                let country_code = '<option value="">--Select--</option>';
                                let number = '<option value="">--Select--</option>';
                                let first_name = '<option value="">--Select--</option>';
                                let last_name = '<option value="">--Select--</option>';
                                let email = '<option value="">--Select--</option>';
                                let address = '<option value="">--Select--</option>';
                                let city = '<option value="">--Select--</option>';
                                let state = '<option value="">--Select--</option>';
                                let zipcode = '<option value="">--Select--</option>';
                                let company = '<option value="">--Select--</option>';
                                let note = '<option value="">--Select--</option>';
                            $.each(res.headers, function (index, value) {
                                console.log(res.headers);

                                country_code += `
                                <option value="${value}">${value}</option>
                                `;
                                number += `
                                <option value="${value}">${value}</option>
                                `;
                                first_name += `
                                <option value="${value}">${value}</option>
                                `;
                                last_name += `
                                <option value="${value}">${value}</option>
                                `;
                                email += `
                                <option value="${value}">${value}</option>
                                `;
                                address += `
                                <option value="${value}">${value}</option>
                                `;
                                city += `
                                <option value="${value}">${value}</option>
                                `;
                                state += `
                                <option value="${value}">${value}</option>
                                `;
                                zipcode += `
                                <option value="${value}">${value}</option>
                                `;
                                company += `
                                <option value="${value}">${value}</option>
                                `;
                                note += `
                                <option value="${value}">${value}</option>
                                `;
                            });
                            $("#dynamicModalImport").modal('show');

                            $('#country-code-select-modal').html(country_code).trigger('change');
                            $('#number-select-modal').html(number).trigger('change');
                            $('#first-name-select-modal').html(first_name).trigger('change');
                            $('#last-name-select-modal').html(last_name).trigger('change');
                            $('#email-select-modal').html(email).trigger('change');
                            $('#address-select-modal').html(address).trigger('change');
                            $('#city-select-modal').html(city).trigger('change');
                            $('#state-select-modal').html(state).trigger('change');
                            $('#zipcode-select-modal').html(zipcode).trigger('change');
                            $('#company-select-modal').html(company).trigger('change');
                            $('#note-select-modal').html(note).trigger('change');

                            }

                        } else {
                            // Show error state
                            $('#import_contacts').html(`
                                <tr class='text-center'>
                                    <td colspan='9'>
                                        <div class="error-container animate__animated animate__fadeIn">
                                            <div class="text-danger mb-3">
                                                <i class='fas fa-exclamation-circle fa-3x'></i>
                                            </div>
                                            <div>
                                                <strong class="text-danger">Processing failed!</strong>
                                                <div class="text-muted mt-2">${res.message || 'Please check your file and try again'}</div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            `);
                        }
                    },
                    error: function(xhr, status, error) {
                        // Show network error
                        $('#import_contacts').html(`
                            <tr class='text-center'>
                                <td colspan='9'>
                                    <div class="error-container animate__animated animate__shakeX">
                                        <div class="text-danger mb-3">
                                            <i class='fas fa-wifi fa-3x'></i>
                                        </div>
                                        <div>
                                            <strong class="text-danger">Connection Error!</strong>
                                            <div class="text-muted mt-2">Please check your internet connection and try again</div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        `);
                    }
                });
            });
        });

        function formValidate(form_name) {
            $(form_name).validate({
                errorElement: 'span',
                errorPlacement: function (error, element) {
                    error.addClass('invalid-feedback');
                    element.closest('.form-group').append(error);
                },
                highlight: function (element, errorClass, validClass) {
                    $(element).addClass('is-invalid');
                },
                unhighlight: function (element, errorClass, validClass) {
                    $(element).removeClass('is-invalid');
                }
            });

        }
        $(document).on('change', '#contact-toggle-btn', function (e) {
            const checkbox =  $('#contact-toggle-btn').is(':checked');
            if(checkbox){
                $('#contact-past-sec').removeClass("d-none");
                $('#submitFormButton').removeClass("d-none");
                $('#import-contact-section').addClass("d-none");
                $('#nextBtn').addClass("d-none");
            }else{
                $('#contact-past-sec').addClass("d-none")
                $('#submitFormButton').addClass("d-none")
                $('#import-contact-section').removeClass("d-none");
                $('#nextBtn').removeClass("d-none");
            }

        });

        $(document).ready(function() {
            let import_header = [];
            $("#country-code-select-modal").change(function() {
            const countryCode = $("#country-code-select-modal").val();
            import_header.push(countryCode);
            $("#header-hidden-input").val(import_header);
          });
          $("#number-select-modal").change(function() {
            const numberSelect = $("#number-select-modal").val();
            import_header.push(numberSelect);
            $("#header-hidden-input").val(import_header);
          });
          $("#first-name-select-modal").change(function() {
            const firstNameSelect = $("#first-name-select-modal").val();
            import_header.push(firstNameSelect);
            $("#header-hidden-input").val(import_header);
          });
          $("#last-name-select-modal").change(function() {
            const lastNameSelect = $("#last-name-select-modal").val();
            import_header.push(lastNameSelect);
          });
          $("#email-select-modal").change(function() {
            const emailSelect = $("#email-select-modal").val();
            import_header.push(emailSelect);
            $("#header-hidden-input").val(import_header);
          });
          $("#address-select-modal").change(function() {
            const addressSelect = $("#address-select-modal").val();
            import_header.push(addressSelect);
            $("#header-hidden-input").val(import_header);
          });
          $("#city-select-modal").change(function() {
            const citySelect = $("#city-select-modal").val();
            import_header.push(citySelect);
          });
          $("#state-select-modal").change(function() {
            const stateSelect = $("#state-select-modal").val();
            import_header.push(stateSelect);
            $("#header-hidden-input").val(import_header);
          });
          $("#zipcode-select-modal").change(function() {
            const zipcodeSelect = $("#zipcode-select-modal").val();
            import_header.push(zipcodeSelect);
            $("#header-hidden-input").val(import_header);
          });
          $("#company-select-modal").change(function() {
            const companySelect = $("#company-select-modal").val();
            import_header.push(companySelect);
            $("#header-hidden-input").val(import_header);
          });
          $("#note-select-modal").change(function() {
            const noteSelect = $("#note-select-modal").val();
            import_header.push(noteSelect);
            $("#header-hidden-input").val(import_header);
          });


          $('.modal-sv-btn').on('click', function () {
            $('#dynamicModalImport').modal('hide');
            $('#nextBtn').addClass('d-none');
            $('#submitFormButton').removeClass('d-none');

          });

    });

    </script>
@endsection
