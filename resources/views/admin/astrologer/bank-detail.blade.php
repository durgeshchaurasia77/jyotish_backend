@extends('layouts.admin.master')
@section('content')
    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-12 col-6">
                <div class="bg-light rounded h-100 p-4">
                    <h6 class="mb-4">Verification Bank Detail Astrologer </h6>
                    <div class="card-body">
                        <div class="example">

                            @foreach ($bankDetail2 as $bank)
                                <a type="button" class="btn btn-primary bankID"
                                    href="{{ route('admin.bank-detail', ['id' => base64_encode($bank->id)]) }}?id_type=bank_id"
                                    @if (base64_encode($bank->id) == Request::segment(4)) style="color:red" @endif>Bank Detail</a>
                            @endforeach

                            <form action="{{ route('admin.bank-detail', ['id' => base64_encode($user_id)]) }}"
                                method="POST" id="bankFrm" enctype="multipart/form-data">
                                @csrf
                                <div class="row">

                                    <div class="col-6">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Account Holder Name :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="account_holder_name"
                                                    name="account_holder_name"
                                                    value="{{ $bankDetail->account_holder_name ?? '' }}" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-account_holder_name"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Account Number :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="account_number"
                                                    name="account_number" value="{{ $bankDetail->account_number ?? '' }}" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-account_number"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Bank Name :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="bank_name" name="bank_name"
                                                    value="{{ $bankDetail->bank_name ?? '' }}" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-bank_name"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">IFSC Code :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="ifsc_code" name="ifsc_code"
                                                    value="{{ $bankDetail->ifsc_code ?? '' }}" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-ifsc_code"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class="col-form-label">Image</label>

                                            @if (isset($bankDetail) && $bankDetail->image != 'null')
                                                <a href="{{ asset('uploads/bank/' . $bankDetail->image) }}" target="_blank">
                                                    <img class="mt-2"
                                                        src="{{ asset('uploads/bank/' . $bankDetail->image) }}"
                                                        width="100px" height="100px" alt="img">
                                                </a>
                                            @endif

                                            <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                id="error-image"></p>
                                        </div>
                                    </div>

                                    <div class="col-6 mt-3">
                                        <div class="row">
                                            <label class="col-form-label">Status :</label>

                                            <div class="col-sm-4 form-check">
                                                <input class="form-check-input" type="radio" name="status" id="status1"
                                                    value="0" disabled
                                                    {{ $bankDetail != null && $bankDetail->status == '0' ? 'checked' : '' }}>
                                                <label class="form-check-label" for="status1">Pending</label>
                                            </div>

                                            <div class="col-sm-4 form-check">
                                                <input class="form-check-input" type="radio" name="status" id="status2"
                                                    value="1"
                                                    {{ $bankDetail != null && $bankDetail->status == '1' ? 'checked' : '' }}>
                                                <label class="form-check-label" for="status2">Approved</label>
                                            </div>

                                            <div class="col-sm-4 form-check">
                                                <input class="form-check-input" type="radio" name="status" id="status3"
                                                    value="2"
                                                    {{ $bankDetail != null && $bankDetail->status == '2' ? 'checked' : '' }}>
                                                <label class="form-check-label" for="status3">Rejected</label>
                                            </div>
                                        </div>

                                        <p style="margin-bottom: 2px;" class="text-danger error_container"
                                            id="error-status"></p>
                                    </div>


                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Reason
                                                :</label>
                                            <div class="col-sm-12">
                                                <textarea type="text" class="form-control" id="reason" name="reason">  {{ $bankDetail != null ? $bankDetail->reason : '' }}</textarea>
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-challenges"></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-12 text-center mt-2 ">
                                    <button type="submit" class="btn btn-success submit mr-2">Approved</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            $(document).on('submit', 'form#bankFrm', function(event) {
                event.preventDefault();
                // Clearing the error message
                $('p.error_container').html("");

                var form = $(this);
                var data = new FormData($(this)[0]);
                var url = form.attr("action");
                var loadingText = '<i class="fa fa-circle-o-notch fa-spin"></i> loading...';

                $('.submit').attr('disabled', true);
                $('.form-control').attr('readonly', true).addClass('disabled-link');
                $('.error-control').addClass('disabled-link');

                if ($('.submit').html() !== loadingText) {
                    $('.submit').html(loadingText);
                }

                $.ajax({
                    type: form.attr('method'),
                    url: url,
                    data: data,
                    cache: false,
                    contentType: false,
                    processData: false,
                    success: function(response) {
                        window.setTimeout(function() {
                            $('.submit').attr('disabled', false);
                            $('.form-control').attr('readonly', false).removeClass(
                                'disabled-link');
                            $('.error-control').removeClass('disabled-link');
                            $('.submit').html('Approved');
                        }, 2000);

                        // Handle success response
                        if (response.success) {
                            if (response.status == 1) {
                                toastr.success("Astrologer Bank Detail Approved Successfully");
                            } else if (response.status == 2) {
                                toastr.success("Astrologer Bank Detail Rejected Successfully");
                            }
                            window.setTimeout(function() {
                                window.location.reload();
                            }, 2000);
                        }

                        // Show form validation errors
                        if (!response.success) {
                            for (var control in response.errors) {
                                var error_text = control.replace('.', "_");
                                $('#error-' + error_text).html(response.errors[control]);
                            }
                        }
                    },
                    error: function(response) {
                        console.log(response);
                    }
                });

                event.stopImmediatePropagation();
                return false;
            });

            // Click on the bank ID if not present in the URL
            var currentUrl = window.location.href;
            if (currentUrl.indexOf("?id_type=bank_id") < 0) {
                $('.bankID')[0].click();
            }
        });
    </script>
@endpush
