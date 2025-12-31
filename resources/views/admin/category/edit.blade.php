@extends('layouts.admin.master')
@section('content')
    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-12 col-6">
                <div class="bg-light rounded h-100 p-4">
                    <h6 class="mb-4">Category</h6>
                    <div class="card-body">
                        <div class="example">
                            <form action="{{ route('admin.category.edit', ['id' => base64_encode($category->id)]) }}"
                                method="POST" id="editFrm" enctype="multipart/form-data">
                                @csrf
                                <div class="row gx-3">
                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label class="form-label">Suggested Type</label>
                                            <select class="form-control state" id="suggested_type" name="suggested_type">
                                                <option value="">Select suggested type</option>
                                                <option value="1"
                                                    {{ ($category->suggested_type ?? null) == 1 ? 'selected' : '' }}>Pooja
                                                </option>
                                                <option value="2"
                                                    {{ ($category->suggested_type ?? null) == 2 ? 'selected' : '' }}>Remedy
                                                </option>
                                                <option value="3"
                                                    {{ ($category->suggested_type ?? null) == 3 ? 'selected' : '' }}>Product
                                                </option>
                                            </select>
                                            <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                id="error-suggested_type"></p>
                                        </div>
                                    </div>


                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label class="form-label">Category name</label>
                                            <input class="form-control" type="text" name="category_name"
                                                value="{{ $category->name }}" placeholder="Enter Category name" />
                                            <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                id="error-category_name"></p>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label for="formFile" class="form-label">Choose category icon</label>
                                            <input class="form-control mb-2" name="icon" type="file" id="formFile"
                                                accept="image/*">

                                            @if ($category->image != null && file_exists(public_path('uploads/categories/' . $category->image)))
                                                <img src="{{ asset('uploads/categories/' . $category->image) }}"
                                                    width="100px" height="100px">
                                            @endif
                                            <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                id="error-icon"></p>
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
                            toastr.success("Category Updated Successfully");
                            // Swal.fire({
                            // position: 'top-end',
                            // icon: 'success',
                            // title: 'Blog Updated Successfully',
                            // showConfirmButton: false,
                            // timer: 1500
                            // })
                            // redirect to google after 5 seconds
                            window.setTimeout(function() {
                                window.location = "{{ url('/') }}" +
                                    "/admin/category";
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
