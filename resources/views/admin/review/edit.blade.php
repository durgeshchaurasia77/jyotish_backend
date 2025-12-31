@extends('layouts.admin.master')
@section('content')
    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-12 col-6">
                <div class="bg-light rounded h-100 p-4">
                    <h6 class="mb-4">Review</h6>
                    <div class="card-body">
                        <div class="example">
                            <form action="{{ route('admin.review.edit', ['id' => base64_encode($review->id)]) }}"
                                method="POST" id="editFrm" enctype="multipart/form-data">
                                @csrf
                                <div class="row">
                                    <div class="col-md-6">
                                        <label class="form-label"><b>Astrologer Name</b></label>
                                        <select class="form-control category" id="astrologer_name" name="astrologer_name">
                                            <option value="">Select </option>
                                            @if (count($an) > 0)
                                                @foreach ($an as $it)
                                                    @if ($it != null)
                                                        <option value="{{ $it->id }}"
                                                            @if ($it->id == $review->astrologer_id) selected @endif>
                                                            {{ $it->display_name ?? $it->name }}
                                                        </option>
                                                    @endif
                                                @endforeach
                                            @endif
                                        </select>
                                        <p style="margin-bottom: 2px;" class="text-danger error_container"
                                            id="error-astrologer_name"></p>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label"><b>Customer Name</b></label>
                                        <select class="form-control category" id="customer_name" name="customer_name">
                                            <option value="">Select </option>
                                            @if (count($cn) > 0)
                                                @foreach ($cn as $it)
                                                    @if ($it != null)
                                                        <option value="{{ $it->id }}"
                                                            @if ($it->id == $review->customer_id) selected @endif>
                                                            {{ $it->name  ?? '--'}}
                                                        </option>
                                                    @endif
                                                @endforeach
                                            @endif
                                        </select>
                                        <p style="margin-bottom: 2px;" class="text-danger error_container"
                                            id="error-customer_name"></p>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <div class="form-group">
                                                <label class="form-label"><b>Description</b></label>
                                                <textarea type="text" class="form-control" id ="description" name="description" id="basic-icon-default-fullname">{{ $review->description }}</textarea>
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-description"></p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label class="form-label">Rate</label>
                                            <select class="form-control" id="rate" name="rate">
                                                <option value="">Select</option>
                                                @for ($i = 1; $i <= 5; $i++)
                                                    <option value="{{ $i }}"
                                                        @if ($review->rate == $i) selected @endif>
                                                        {{ $i }}</option>
                                                @endfor
                                            </select>
                                            <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                id="error-rate"></p>
                                        </div>
                                    </div>

                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label class="form-label">Like</label>
                                            <select class="form-control" id="is_like" name="is_like">
                                                <option value="">Select</option>
                                                @for ($i = 10; $i >= 1; $i--)
                                                    <option value="{{ $i }}"
                                                        @if ($review->is_like == $i) selected @endif>
                                                        {{ $i }}</option>
                                                @endfor
                                            </select>
                                            <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                id="error-is_like"></p>
                                        </div>

                                    </div>
                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label class="form-label">User Reviews are public if you are not
                                                anonymous</label>
                                            <br>
                                            <input type="checkbox" name="is_hide" id="is_hide"
                                                @if ($review->is_hide) checked @endif />
                                            <label for="is_hide">Hide my name from all public reviews</label>
                                            <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                id="error-is_hide"></p>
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.3/dist/sweetalert2.all.min.js"></script>
    <script
        src="https://maps.googleapis.com/maps/api/js?key=AIzaSyB4Bec1p6cCz6VvI3oRvWAyh0VBI9FOmw4&libraries=places&callback=initAutocomplete"
        async defer></script>


    <script>
        $(document).ready(function() {

            $(document).on('submit', 'form#editFrm', function(event) {
                event.preventDefault();
                $('p.error_container').html("");
                var title = $('div.iti__selected-flag').attr('title');
                var form = $(this);
                var data = new FormData($(this)[0]);
                data.append("c_code", title);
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
                            $('.submit').html('Submit');
                        }, 2000);
                        //console.log(response);
                        if (response.success == true) {
                            //notify
                            toastr.success("Review updated successfully!");

                            // Swal.fire({
                            //     position: 'top-end',
                            //     icon: 'success',
                            //     title: 'user Created Successfully',
                            //     showConfirmButton: false,
                            //     timer: 1500
                            //     })
                            window.setTimeout(function() {
                                window.location = "{{ url('/') }}" +
                                    "/admin/review";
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
    </script>
@endpush
