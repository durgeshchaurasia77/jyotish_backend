@extends('layouts.admin.master')
@section('content')
    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-12 col-6">
                <div class="bg-light rounded h-100 p-4">
                    <h6 class="mb-4">Coupon Form</h6>
                    <div class="card-body">
                        <div class="example">
                            <form action="{{ route('admin.coupon.edit', ['id' => base64_encode($coupon->id)]) }}"
                                method="POST" id="editFrm" enctype="multipart/form-data">
                                @csrf
                                <div class="row">



                                    <div class="col-6">
                                        <div class="form-group">
                                            <label class="col-sm-4 col-form-label">Title</label>
                                            <div class="col-sm-8">
                                                <input type="text" class="form-control" id="title" name="title"
                                                    value="{{ $coupon->title ?? '' }}" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-title"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label class="col-sm-4 col-form-label">Discount Type</label>
                                            <div class="col-sm-8">
                                                <select class="form-control" id="discount_type" name="discount_type">
                                                    <option value="">Select </option>
                                                    <option value="precentage"
                                                        {{ $coupon->discount_type === 'precentage' ? 'selected' : '' }}>
                                                        Precentage</option>
                                                    <option value="flats"
                                                        {{ $coupon->discount_type === 'flats' ? 'selected' : '' }}>
                                                        Flats</option>


                                                </select>
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-discount_type"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label class="col-sm-4 col-form-label">Discount</label>
                                            <div class="col-sm-8">
                                                <input type="text" class="form-control" id="discount" name="discount"
                                                    value="{{ $coupon->discount ?? '' }}" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-discount"></p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-6">
                                        <div class="form-group">
                                            <label class="col-sm-4 col-form-label">User limit</label>
                                            <div class="col-sm-8">
                                                <input type="text" class="form-control" id="user_limit"
                                                    value="{{ $coupon->user_limit ?? '' }}" name="user_limit" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-user_limit"></p>
                                            </div>
                                        </div>
                                    </div>
                                    {{-- <div class="col-6">
                                        <div class="form-group">
                                            <label class="col-sm-4 col-form-label">Used limit</label>
                                            <div class="col-sm-8">
                                                <input type="text" class="form-control" id="used_limit"  value="{{ $coupon->used_limit ?? '' }}"
                                                    name="used_limit" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-used_limit"></p>
                                            </div>
                                        </div>
                                    </div> --}}
                                    @php
                                        $minDate = now()->format('Y-m-d\TH:i');
                                    @endphp
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label class="col-sm-4 col-form-label">Start Date</label>
                                            <div class="col-sm-8">
                                                <input type="datetime-local" class="form-control" id="start_date"
                                                    value="{{ $coupon->start_date ?? '' }}" name="start_date"
                                                    min="{{ $minDate }}" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-start_date"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label class="col-sm-4 col-form-label">End Date</label>
                                            <div class="col-sm-8">
                                                <input type="datetime-local" class="form-control" id="end_date"
                                                    value="{{ $coupon->end_date ?? '' }}" name="end_date"
                                                    min="{{ $minDate }}" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-end_date"></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                        </div>

                        <div class="col-lg-12 text-center mt-2">
                            <button type="submit" class="btn btn-success submit mr-2">Update</button>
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
    <script>
        $(document).ready(function() {
            $(document).on('submit', 'form#editFrm', function(event) {
                event.preventDefault();
                //clearing the error msg
                $('p.error_container').html("");

                var form = $(this);
                var data = new FormData($(this)[0]);
                var url = form.attr("action");
                var loadingText = '<i class="fa fa-circle-o-notch fa-spin"></i> loading...';
                $('.submit').attr('disabled', true);
                $('.form-control').attr('readonly', true);
                $('.form-control').addClass('disabled-link');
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
                            $('.form-control').attr('readonly', false);
                            $('.form-control').removeClass('disabled-link');
                            $('.error-control').removeClass('disabled-link');
                            $('.submit').html('Update');
                        }, 2000);
                        //console.log(response);
                        if (response.success == true) {

                            //notify
                            toastr.success("coupons Updated Successfully");
                            // Swal.fire({
                            // position: 'top-end',
                            // icon: 'success',
                            // title: 'User Updated Successfully',
                            // showConfirmButton: false,
                            // timer: 1500
                            // })
                            // redirect to google after 5 seconds
                            window.setTimeout(function() {
                                window.location = "{{ url('/') }}" +
                                    "/admin/coupon";
                            }, 2000);

                        }
                        //show the form validates error
                        if (response.success == false) {
                            for (control in response.errors) {
                                var error_text = control.replace('.', "_");
                                $('#error-' + error_text).html(response.errors[control]);
                                // $('#error-'+error_text).html(response.errors[error_text][0]);
                                // console.log('#error-'+error_text);
                            }
                            // console.log(response.errors);
                        }
                    },
                    error: function(response) {
                        // alert("Error: " + errorThrown);
                        console.log(response);
                    }
                });
                event.stopImmediatePropagation();
                return false;
            });
        });
        $(document).ready(function() {
            $('.summernote').summernote();
        });
    </script>
@endpush
