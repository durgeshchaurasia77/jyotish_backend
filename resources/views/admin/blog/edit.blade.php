@extends('layouts.admin.master')
@section('content')
    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-12 col-6">
                <div class="bg-light rounded h-100 p-4">
                    <h6 class="mb-4">Blog Form</h6>
                    <div class="card-body">
                        <div class="example">

                            <form action="{{ route('admin.blog.edit', ['id' => base64_encode($blog->id)]) }}" method="POST"
                                id="editFrm" enctype="multipart/form-data">
                                @csrf
                                <div class="row gx-3">
                                    <div class="col-12">
                                        <div class="form-group">
                                            <label class="col-sm-4 col-form-label"><b>Language Type</b></label>
                                            <select class="form-control" id="l_type" name="l_type">
                                                <option value="">Select</option>
                                                <option value="English" @if ($blog->l_type == 'English') selected @endif>
                                                    English</option>
                                                <option value="Hindi" @if ($blog->l_type == 'Hindi') selected @endif>
                                                    Hindi</option>
                                                {{-- <option value="2"  @if ($blog->l_type == '2')  selected @endif>Koop</option> --}}
                                                {{-- <option value="3" @if ($blog->l_type == '3')  selected @endif>blog How We Work</option> --}}
                                            </select>
                                        </div>
                                        <p style="margin-bottom: 2px;" class="text-danger error_container"
                                            id="error-question"></p>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-group">
                                            <label class="col-sm-4 col-form-label"><b>Title</b></label>
                                            <input type="text" class="form-control" name="title"
                                                value="{{ $blog->title }}" id="basic-icon-default-fullname" />
                                            <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                id="error-title"></p>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-group">
                                            <label class="col-sm-4 col-form-label"><b>Blog Image</b></label>
                                            <input type="file" class="form-control" name="image"
                                                id="basic-icon-default-fullname" />
                                            <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                id="error-image"></p>
                                        </div>
                                    </div>
                                    @if ($blog->image != null && file_exists(public_path('uploads/blogs/' . $blog->image)))
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <a href="{{ asset('uploads/blogs/' . $blog->image) }}" target="_blank">
                                                    <img src="{{ asset('uploads/blogs/' . $blog->image) }}" width="100px"
                                                        height="100px">
                                                </a>
                                            </div>
                                        </div>
                                    @endif


                                    <div class="col-12">
                                        <div class="form-group">
                                            <label class="col-sm-4 col-form-label"><b>Description</b></label>
                                            <textarea class="summernote" id ="summernote" name="long_description">{{ $blog->long_description }}</textarea>
                                            <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                id="error-long_description"></p>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <div class="form-group">
                                        <label class="col-sm-4 col-form-label"><b>Blogger Name</b></label>
                                        <input type="text" class="form-control" name="blogger_name"
                                            value="{{ $blog->blogger_name }}" id="basic-icon-default-fullname" />
                                        <p style="margin-bottom: 2px;" class="text-danger error_container"
                                            id="error-blogger_name"></p>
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
    <script>
        $(document).ready(function() {
            //on change country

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
                            toastr.success("Blog Updated Successfully");
                            // Swal.fire({
                            // position: 'top-end',
                            // icon: 'success',
                            // title: 'Blog Updated Successfully',
                            // showConfirmButton: false,
                            // timer: 1500
                            // })
                            // redirect to google after 5 seconds
                            window.setTimeout(function() {
                                window.location = "{{ url('/') }}" + "/admin/blog";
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
            $('.summernote').summernote();
        });
    </script>
@endpush
