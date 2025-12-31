@extends('layouts.admin.master')
@section('content')
    <div class="body flex-grow-1 px-3">
        <div class="container-lg">

            <div class="row">
                <div class="col-12">
                    <div class="card mb-4">
                        <div class="card-header"><strong>Remedy</strong></div>
                        <div class="card-body">
                            <div class="example">
                                <form action="{{ route('admin.remedy.edit', ['id' => base64_encode($product->id)]) }}"
                                    method="POST" id="editFrm" enctype="multipart/form-data">
                                    @csrf
                                    <div class="row gx-3">
                                        {{-- <div class="col-sm-6">
                                    <div class="form-group">
                                        <label for="formFile" class="form-label">Name</label>
                                        <input class="form-control" name="name" type="text" id="name"  placeholder="Enter User Name">
                                        <p style="margin-bottom: 2px;" class="text-danger error_container" id="error-name"></p>
                                    </div>
                                </div> --}}
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label class="form-label">Title</label>
                                                <input class="form-control" type="text" name="title"
                                                    value="{{ $product->title }}" placeholder="Enter Remedy name"
                                                    id="title" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-title"></p>
                                            </div>
                                        </div>

                                        <!-- <div class="col-md-6">
                                                <label class="form-label"><b>Astrologer</b></label>
                                                <select class="form-control astrologer" id="astrologer" name="astrologer">
                                                    <option value="">Select astrologer</option>
                                                    @if (count($astrologer) > 0)
    @foreach ($astrologer as $astro)
    <option value="{{ $astro->id }}" @if (!is_null($user) && $astro->id == $user->id) selected @endif>
                                                                {{ $astro->name }}</option>
    @endforeach
    @endif
                                                </select>
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-astrologer"></p>
                                            </div> -->

                                        <!-- @php
                                            $values = explode(',', $product->astrologer_id);
                                        @endphp

                                            <div class="col-md-6">
                                                <label class="form-label"><b>Astrologer</b></label>
                                                <select class="form-control  select2 astrologer" id="astrologer" name="astrologer[]" multiple>
                                                    <option value="">Select astrologer</option>
                                                    @if (count($astrologer) > 0)
    @foreach ($astrologer as $astro)
    <option value="{{ $astro->id }}" @  {{ in_array($astro->id, $values) ? 'selected' : '' }}>
                                                                {{ $astro->name }}</option>
    @endforeach
    @endif
                                                </select>
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-astrologer"></p>
                                            </div> -->

                                        <div class="col-md-6">
                                            <label class="form-label"><b>Category</b></label>
                                            <select class="form-control category" id="category" name="category">
                                                <option value="">Select Category</option>
                                                @if (count($parent_categories) > 0)
                                                    @foreach ($parent_categories as $category)
                                                        <option value="{{ $category->id }}"
                                                            @if ($category->id == $product->category) selected @endif>
                                                            {{ $category->name }}</option>
                                                    @endforeach
                                                @endif
                                            </select>
                                            <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                id="error-category"></p>
                                        </div>

                                    </div>
                                    <div class="row gx-3">
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="formFile" class="form-label">Product Images</label>
                                                <span> Note: Image size (500 x 500) px or same ratio </span>
                                                <input class="form-control" name="image[]" type="file" id="formFile"
                                                    accept="image/*" multiple>
                                                @if ($product->image != null)
                                                    @foreach (json_decode($product->image, true) as $image)
                                                        @if (file_exists(public_path('uploads/product/' . $image)))
                                                            <img src="{{ asset('uploads/product/' . $image) }}"
                                                                width="100px" height="100px">
                                                        @endif
                                                    @endforeach
                                                @endif
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-image"></p>
                                            </div>
                                        </div>
                                        <!-- <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="formFile" class="form-label">Product Images</label>
                                                <span> Note: Image size (500 x 500) px or same ratio </span>
                                                <input class="form-control" name="image[]" type="file" id="formFile" accept="image/*" multiple>
                                                @if ($product->image != null)
    @php
        $images = json_decode($product->image, true);
    @endphp
                                                    @if (isset($images[0]) && file_exists(public_path('uploads/product/' . $images[0])))
    <img src="{{ asset('uploads/product/' . $images[0]) }}" width="100px" height="100px">
    @endif
    @endif
                                                <p style="margin-bottom: 2px;" class="text-danger error_container" id="error-image"></p>
                                            </div>
                                        </div> -->

                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <div class="form-group">
                                                    <label class="form-label"><b>Short Description</b></label>
                                                    <textarea type="text" class="form-control" id ="short_description" name="short_description"
                                                        id="basic-icon-default-fullname">{{ $product->short_description }}</textarea>
                                                    <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                        id="error-short_description"></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="formFile" class="form-label">Price</label>
                                                <input class="form-control" name="price" type="number" id="price"
                                                    value="{{ $product->price }}" placeholder="Enter Remedy Price">
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-price"></p>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <div class="form-group">
                                                    <label class="form-label"><b>Youtube</b></label>
                                                    <input class="form-control" name="youtube_url" type="text"
                                                        id="youtube_url" value="{{ $product->youtube_url }}"
                                                        placeholder="Enter Remedy youtube_url">
                                                    <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                        id="error-youtube_url"></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    @php
                                        $cq1 = DB::table('products')->where('id', $product->id)->get();
                                    @endphp

                                    @foreach ($cq1 as $c1)
                                        {{-- dd --}}
                                        @php
                                            $p = json_decode($c1->heading, true);
                                            // dd($p);
                                        @endphp

                                        @if (!is_null($p) && is_array($p))
                                            @foreach ($p as $key => $t)
                                                <div class="row gx-3 ass">
                                                    <div class="col-sm-9">
                                                        <div class="form-group">
                                                            <label for="formFile" class="form-label">Heading</label>
                                                            <input class="form-control heading" name="heading[]"
                                                                type="text" id="heading"
                                                                value="{{ $t['heading'] }}"
                                                                placeholder="Enter Remedy heading">
                                                            <p style="margin-bottom: 2px;"
                                                                class="text-danger error_container" id="error-heading_0">
                                                            </p>
                                                        </div>
                                                    </div>

                                                    <div class="col-sm-9">
                                                        <div class="form-group">
                                                            <div class="form-group">
                                                                <label class="form-label"><b>Description</b></label>
                                                                <textarea type="text" class="form-control summernote description" id="description" name="description[]">{{ $t['description'] }}</textarea>
                                                                <p style="margin-bottom: 2px;"
                                                                    class="text-danger error_container"
                                                                    id="error-description_0"></p>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    @if ($key == 0)
                                                        <div class="col-sm-3">
                                                            <button type="button" class="btn btn-success add-area-btn1"
                                                                data-id="Aaddress" id="add1"
                                                                style="width: auto; margin: 18px;"><i
                                                                    class="fa fa-plus"></i></button>
                                                        </div>
                                                    @else
                                                        <div class="col-sm-3">
                                                            <button type="button" name="remove" id="${i}"
                                                                class="btn btn-danger btn_remove"
                                                                style="width: auto; margin: 18px;">
                                                                <i class="fa fa-minus"></i>
                                                            </button>
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        @endif
                                    @endforeach
                                    <div class="col-md-12" id="mt12"></div>
                                    <div class="mt-2 mb-2" style="background:white;">
                                        <div class="row">
                                            <div class="col-lg-12 text-center">
                                                <button type="submit" id="update"
                                                    class="btn btn-success submit mr-2">Update</button>
                                            </div>
                                        </div>
                                    </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection
@push('script')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.3/dist/sweetalert2.all.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.8/js/select2.min.js" defer></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.3/css/select2.min.css" rel="stylesheet" />
    <script
        src="https://maps.googleapis.com/maps/api/js?key=AIzaSyB4Bec1p6cCz6VvI3oRvWAyh0VBI9FOmw4&libraries=places&callback=initAutocomplete"
        async defer></script>

    <script>
        // Function to initialize Summernote
        function initSummernote(elementId) {
            $('#' + elementId).summernote({
                height: 150, // Adjust the height as needed
                // Add other Summernote options if required
            });
        }

        function initSummernote1(elementId) {
            $('.' + elementId).summernote({
                height: 150, // Adjust the height as needed
                // Add other Summernote options if required
            });
        }
        var i = 0;
        $("#add1").click(function() {
            ++i;
            $("#mt12").append(`<div class="row gx-3" id="row${i}">
                    <div class="col-sm-9">
                        <div class="form-group">
                            <label for="formFile" class="form-label">Heading</label>
                            <input class="form-control" name="heading[]" type="text" id="heading${i}" placeholder="Enter Remedy heading">
                            <p style="margin-bottom: 2px;" class="text-danger error_container" id="error-heading_${i}"></p>
                        </div>
                    </div>
                    <div class="col-sm-9">
                        <div class="form-group">
                            <label class="form-label"><b>Description</b></label>
                            <textarea type="text" class="form-control summernote" id="description${i}" name="description[]"></textarea>
                            <p style="margin-bottom: 2px;" class="text-danger error_container"  id="error-description_${i}"></p>
                            </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="form-group">
                            <button type="button" name="remove" id="${i}" class="btn btn-danger btn_remove" style="width: auto; margin: 18px;">
                                <i class="fa fa-minus"></i>
                            </button>
                        </div>
                    </div>
                </div>`);

            initSummernote('description' + i);
        });

        // $(document).on('click', '.btn_remove', function() {
        //     $(this).closest('.row').remove();
        // });
        $(document).on('click', '.btn_remove', function() {
            var $row = $(this).closest('.row');
            $row.remove();

            // Update IDs and names for remaining rows
            for (var j = parseInt(button_id) + 1; j <= i; j++) {
                $('#row' + j).attr('id', 'row' + (j - 1));
                $('#heading_' + j).attr('id', 'heading_' + (j - 1));
                $('#heading_' + j).attr('name', 'heading_' + (j - 1));
                $('#description_' + j).attr('id', 'description_' + (j - 1));
                $('#description_' + j).attr('name', 'description_' + (j - 1));
                $('#error-heading_' + j).attr('id', 'error-heading_' + (j - 1));
                $('#error-description_' + j).attr('id', 'error-description_' + (j - 1));
            }

            i--; // Decrement the counter
        });

        $(document).ready(function() {
            initSummernote1('description');
        });
    </script>
    <script>
        $(document).ready(function() {
            $('.select2').select2({
                multiple: true,
                placeholder: "Select Astrologer"
            });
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
                            toastr.success("Product updated successfully!");

                            // Swal.fire({
                            //     position: 'top-end',
                            //     icon: 'success',
                            //     title: 'user Created Successfully',
                            //     showConfirmButton: false,
                            //     timer: 1500
                            //     })
                            window.setTimeout(function() {
                                window.location = "{{ url('/') }}" +
                                    "/admin/remedy";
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
