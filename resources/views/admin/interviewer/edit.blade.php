@extends('layouts.admin.master')
@section('content')
    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-12 col-6">
                <div class="bg-light rounded h-100 p-4">
                    <h6 class="mb-4">Astrologer Form</h6>
                    <div class="card-body">
                        <div class="example">
                            <form action="{{ route('admin.interviewer.edit', ['id' => base64_encode($interviewer->id)]) }}"
                                method="POST" id="editFrm" enctype="multipart/form-data">
                                @csrf
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Name :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="interview_name"
                                                    name="interview_name" value="{{ $interviewer->interview_name }}" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-interview_name"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Email :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="interview_email"
                                                    name="interview_email" value="{{ $interviewer->interview_email }}" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-interview_email"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Mobile :</label>
                                            <div class="col-sm-12">
                                                <input type="number" class="form-control" id="interview_mobile"
                                                    name="interview_mobile" value="{{ $interviewer->interview_mobile }}" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-interview_mobile"></p>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- <div class="col-6 mt-3">
                                            <div class="row">
                                                <label class="col-form-label">Gender :</label>
                                                <div class="col-sm-4 form-check">
                                                    <input class="form-check-input" type="radio" name="gender" id="gender1" value="Male" {{ ($user->astrologer != null && $user->astrologer->gender == 'Male') ?  'checked="true"' : '' ; }}>
                                                    <label class="form-check-label" for="gender1">Male</label>
                                                </div>
                                                <div class="col-sm-4 form-check">
                                                    <input class="form-check-input" type="radio" name="gender" id="gender2" value="Female" {{ ($user->astrologer != null && $user->astrologer->gender == 'Female') ?  'checked="true"'  : ''; }}>
                                                    <label class="form-check-label" for="gender2">Female</label>
                                                </div>
                                                <div class="col-sm-4 form-check">
                                                    <input class="form-check-input" type="radio" name="gender" id="gender3" value="Other" {{ ($user->astrologer != null && $user->astrologer->gender == 'Other') ?  'checked="true"'  : '';}}>
                                                    <label class="form-check-label" for="gender3">Other</label>
                                                </div>
                                            </div>
                                            <p style="margin-bottom: 2px;" class="text-danger error_container"
                                            id="error-gender"></p>
                                        </div> --}}

                                    <div class="col-6 mt-3">
                                        <div class="form-group">
                                            <label for="formFile" class="form-label"> Image</label>
                                            <input class="form-control" name="image" type="file" id="image"
                                                accept="image/*">
                                            {{-- @if ($$interviewer->image != null) --}}
                                            <img class="mt-2"
                                                src="{{ asset('uploads/interviewer/' . $interviewer->image) }}"
                                                width="100px" height="70px" alt="img">
                                            {{-- @endif --}}
                                            <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                id="error-image"></p>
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
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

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
                            toastr.success("Interviewer Updated Successfully");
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
                                    "/admin/interviewer";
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
