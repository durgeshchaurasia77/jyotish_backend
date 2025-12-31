@extends('layouts.admin.master')
@section('content')
    <div class="body flex-grow-1 px-3">
        <div class="container-lg">

            <div class="row">
                <div class="col-12">
                    <div class="card mb-4">
                        <div class="card-header"><strong>Pooja</strong></div>
                        <div class="card-body">
                            <div class="example">
                                <form
                                    action="{{ route('admin.product-e-pooja.edit', ['id' => base64_encode($product->id)]) }}"
                                    method="POST" id="editFrm" enctype="multipart/form-data">
                                    @csrf
                                    <div class="row gx-3">
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label class="form-label">Title Pooja</label>
                                                <input class="form-control" type="text" name="title"
                                                    value="{{ $product->title }}" placeholder="Enter  Title"
                                                    id="title" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-title"></p>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label">Category</b></label>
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

                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="formFile" class="form-label">Product Image</label>
                                                <span> Note: Image size (500 x 500) px or same ratio </span>
                                                <input class="form-control" name="image" type="file" id="formFile"
                                                    accept="image/*">
                                                @if ($product->image != null && file_exists(public_path('uploads/product_pooja/' . $product->image)))
                                                    <img src="{{ asset('uploads/product_pooja/' . $product->image) }}"
                                                        width="100px" height="100px">
                                                @endif
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-image"></p>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <div class="form-group">
                                                    <label class="form-label">Short Description</b></label>
                                                    <textarea type="text" class="form-control" id ="short_description" name="short_description"
                                                        id="basic-icon-default-fullname"> {{ $product->short_description }}</textarea>
                                                    <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                        id="error-short_description"></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row gx-3">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="formFile" class="form-label">Astrologer</label>
                                                <select class="form-control" id="astrologer_id" name="astrologer_id">
                                                    <option value="">Select Name</option>
                                                    @if (count($as) > 0)
                                                        @foreach ($as as $it)
                                                            @if ($it != null)
                                                                <option value="{{ $it->id }}"
                                                                    @if ($it->id == $product->astrologer_id) selected @endif>
                                                                    {{ $it->display_name ?? $it->name }}
                                                                </option>
                                                            @endif
                                                        @endforeach
                                                    @endif
                                                </select>
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-name"></p>
                                            </div>
                                        </div>
                                        @php
                                            $minDate = now()->format('Y-m-d\TH:i');
                                        @endphp
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="formFile" class="form-label">Pooja Time</label>
                                                <input id="time" type="datetime-local" class="form-control"
                                                    name="time" value="{{ $product->time }}" min="{{ $minDate }}">
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-time"></p>
                                            </div>
                                        </div>
                                        <div class="col-sm-12">
                                            <div class="form-group">
                                                <div class="form-group">
                                                    <label class="form-label">Description</b></label>
                                                    <textarea type="text" class="form-control description" id="description" name="description">{!! $product->description ?? '' !!}</textarea>
                                                    <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                        id="error-description"></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    @php
                                        $cq1 = DB::table('product_poojas')->where('id', $product->id)->get();
                                    @endphp
                                    @foreach ($cq1 as $c1)
                                        @php
                                            $p = json_decode($c1->price, true);
                                        @endphp
                                        @foreach ($p as $key => $t)
                                            <div class="row gx-3 ass">
                                                <div class="col-sm-6">
                                                    <div class="form-group">
                                                        <label for="formFile" class="form-label">Title Price </label>
                                                        <input class="form-control" name="title_price[]" type="text"
                                                            id="title_price_0" placeholder="Enter  Title"
                                                            value="{{ $t['price_title'] }}">
                                                        <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                            id="error-title_price_0"></p>
                                                    </div>
                                                </div>
                                                <div class="col-sm-6">
                                                    <div class="form-group">
                                                        <label for="formFile" class="form-label">Price</label>
                                                        <input class="form-control" name="price[]" type="number"
                                                            id="price_0" value="{{ $t['price'] }}"
                                                            placeholder="Enter  Price">
                                                        <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                            id="error-price_0"></p>
                                                    </div>
                                                </div>
                                                <div class="col-sm-6">
                                                    <div class="form-group">
                                                        <label for="formFile" class="form-label">Discount Price
                                                            (optional)</label>
                                                        <input class="form-control" name="discountprice[]" type="number"
                                                            id="discountprice_0" value="{{ $t['price_discount'] }}"
                                                            placeholder="Enter  Discount Price">
                                                        <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                            id="error-discountprice_0"></p>
                                                    </div>
                                                </div>
                                                <div class="col-sm-6">
                                                    <div class="form-group">
                                                        <div class="form-group">
                                                            <label class="form-label">Price Description</b></label>
                                                            <textarea type="text" class="form-control" id ="price_description_0" name="price_description[]"
                                                                id="basic-icon-default-fullname"> {{ $t['price_description'] }}</textarea>
                                                            <p style="margin-bottom: 2px;"
                                                                class="text-danger error_container"
                                                                id="error-price_description_0"></p>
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
                                    </from>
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

        $(document).ready(function() {
            initSummernote('description');
        });
        var i = 0;
        $("#add1").click(function() {
            ++i;
            $("#mt12").append(`<div class="row gx-3" id="row${i}">
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="formFile" class="form-label">Title Price </label>
                                                <input class="form-control" name="title_price[]" type="text" id="title_price_${i}"
                                                    placeholder="Enter  Title">
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-title_price_${i}"></p>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="formFile" class="form-label">Price</label>
                                                <input class="form-control" name="price[]" type="number" id="price_${i}"
                                                    placeholder="Enter  Price">
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-price_${i}"></p>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="formFile" class="form-label">Discount Price</label>
                                                <input class="form-control" name="discountprice[]" type="number" id="discountprice_${i}"
                                                    placeholder="Enter  Discount Price">
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-discountprice_${i}"></p>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <div class="form-group">
                                                    <label class="form-label">Price Description</b></label>
                                                    <textarea type="text" class="form-control" id ="price_description_${i}" name="price_description[]"
                                                        id="basic-icon-default-fullname"></textarea>
                                                    <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                        id="error-price_description_${i}"></p>
                                                </div>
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

        });

        // $(document).on('click', '.btn_remove', function() {
        //     $(this).closest('.row').remove();
        // });
        $(document).on('click', '.btn_remove', function() {
            var $row = $(this).closest('.row');
            $row.remove();

            // Update IDs and names for remaining rows
            for (var j = parseInt(button_id) + 1; j <= i; j++) {
                $('#row' + j).attr('id', 'row' + (j));
                $('#title_price_' + j).attr('id', 'title_price_' + (j - 1));
                $('#title_price_' + j).attr('name', 'title_price_' + (j - 1));
                $('#price_' + j).attr('id', 'price_' + (j - 1));
                $('#price_' + j).attr('name', 'price_' + (j - 1));
                $('#discountprice_' + j).attr('id', 'discountprice_' + (j - 1));
                $('#discountprice_' + j).attr('name', 'discountprice_' + (j - 1));
                $('#price_description_' + j).attr('id', 'price_description_' + (j - 1));
                $('#price_description_' + j).attr('name', 'price_description_' + (j - 1));
                $('#error-title_price_' + j).attr('id', 'error-title_price_' + (j - 1));
                $('#error-price_' + j).attr('id', 'error-price_' + (j - 1));
                $('#error-discountprice_' + j).attr('id', 'error-discountprice_' + (j - 1));
                $('#error-price_description_' + j).attr('id', 'error-price_description_' + (j - 1));
            }


            i--; // Decrement the counter
        });
    </script>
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
                                    "/admin/product-e-pooja";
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
