@extends('layouts.admin.master')
@section('content')
    <style>
        .remove-image {
            / display: none;/ position: relative;
            top: -100px;
            right: -80px;
            border-radius: 10em;
            padding: 3px 6px 3px;
            text-decoration: none;
            font: 700 21px/20px sans-serif;
            background: #555;
            border: 3px solid #fff;
            color: #FFF;
            box-shadow: 0 2px 6px rgb(0 0 0 / 50%), inset 0 2px 4px rgb(0 0 0 / 30%);
            text-shadow: 0 1px 2px rgb(0 0 0 / 50%);
            -webkit-transition: background 0.5s;
            transition: background 0.5s;
        }

        .remove-image {
            padding: 0px 3px 0px !important;
        }

        .image-area img {
            height: 100px !important;
            width: 100px !important;
            padding: 8px !important;
        }

        .image-area {
            width: 90px !important;
        }

        .remove-image:hover {
            padding: 0px 3px 0px !important;
        }

        .remove-image:hover {
            background: #E54E4E;
            color: #fff;
        }

        .img-thumbs-hidden {
            display: none;
        }

        .wrapper-thumb {
            position: relative;
            display: inline-block;
            margin: 1rem 0;
            justify-content: space-around;
        }

        .img-preview-thumb {
            background: #fff;
            border: 1px solid none;
            border-radius: 0.25rem;
            box-shadow: 0.125rem 0.125rem 0.0625rem rgba(0, 0, 0, 0.12);
            margin-right: 1rem;
            max-width: 140px;
            padding: 0.25rem;
        }

        .remove-btn {
            position: absolute;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: .7rem;
            top: -5px;
            right: 10px;
            width: 20px;
            height: 20px;
            background: white;
            border-radius: 10px;
            font-weight: bold;
            cursor: pointer;
        }

        .remove-btn:hover {
            box-shadow: 0px 0px 3px grey;
            transition: all .3s ease-in-out;
        }
    </style>
    <!-- Main Content -->
    <div class="body flex-grow-1 px-3">
        <div class="row">
            <div class="col-12">
                <div class="card mb-4">
                    <div class="card-header"><strong>Astrologer Gallery</strong>
                    </div>
                    <div class="card-body">
                        <div class="example">
                            <form
                                action="{{ route('admin.astrologer-gallery.edit', ['id' => base64_encode($astrologer->id)]) }}"
                                method="POST" id="createFrm" enctype="multipart/form-data">
                                @csrf
                                @csrf
                                @if (count($astrologerGallery) > 0)
                                    <div class="row gx-3">
                                        @foreach ($astrologerGallery as $item)
                                            <div class="col-1">
                                                <div class="image-area" style="width:110px;">
                                                    <a class="remove-image" data-id="{{ base64_encode($item->id) }}"
                                                        href="javascript:;" style="display: inline;">×</a>
                                                    <img src="{{ asset('uploads/astrologer_gallery/' . $item->image) }}"
                                                        title="file_name" alt="preview" style="height:100px;" />
                                                    <input type="hidden" name="fileID[]" value="{{ $item->id }}">
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                                <div class="row gx-3">
                                    <div class="col-sm-6">

                                        <div class="form-group">
                                            <label for="formFile" class="form-label">Images *</label>
                                            <span> Note: Image size (500 x 500) px or same ratio </span>
                                            <input type="file" class="form-control" name="image[]" multiple
                                                id="upload-img" />
                                            <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                id="error-image"></p>
                                        </div>
                                        <div class="img-thumbs img-thumbs-hidden" id="img-preview"></div>
                                    </div>
                                </div>
                        </div>
                        <button type="submit" class="btn btn-primary submit mt-2">Save</button>
                        </form>

                    </div>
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

            $(document).on('submit', 'form#createFrm', function(event) {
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
                            $('.submit').html('Save');
                        }, 2000);
                        //console.log(response);
                        if (response.success == true) {

                            //notify
                            toastr.success("astrologer Image Created Successfully");
                            // redirect to google after 5 seconds
                            window.setTimeout(function() {
                                window.location.reload();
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

            //remove file
            $(document).on('click', '.remove-image', function() {

                var current = $(this);
                var id = $(this).attr('data-id');
                swal({
                        // icon: "warning",
                        type: "warning",
                        title: "Are You Want to Remove?",
                        text: "",
                        dangerMode: true,
                        showCancelButton: true,
                        confirmButtonColor: "#DD6B55",
                        confirmButtonText: "YES",
                        cancelButtonText: "CANCEL",
                        closeOnConfirm: false,
                        closeOnCancel: false
                    },
                    function(e) {
                        if (e == true) {
                            var fd = new FormData();

                            fd.append('id', id);
                            fd.append('_token', '{{ csrf_token() }}');

                            $.ajax({
                                type: 'POST',
                                url: "{{ route('admin.astrologer-gallery.remove') }}",
                                data: fd,
                                processData: false,
                                contentType: false,
                                success: function(data) {
                                    // console.log(data);
                                    if (data.fail == false) {
                                        //reset data
                                        $('.fileupload').val("");
                                        //append result
                                        $(current).parent('.image-area').detach();
                                    } else {

                                        console.log("file error!");

                                    }
                                },
                                error: function(error) {
                                    console.log(error);
                                    // $(".preview_image").attr("src","{{ asset('images/file-preview.png') }}");
                                }
                            });
                            swal.close();
                        } else {
                            swal.close();
                        }
                    }
                );

            });
        });
    </script>
    <script>
        var imgUpload = document.getElementById('upload-img'),
            imgPreview = document.getElementById('img-preview'),
            imgUploadForm = document.getElementById('form-upload'),
            totalFiles, previewTitle, previewTitleText, img;

        imgUpload.addEventListener('change', previewImgs, true);

        function previewImgs(event) {
            totalFiles = imgUpload.files.length;

            if (!!totalFiles) {
                imgPreview.classList.remove('img-thumbs-hidden');
            }

            for (var i = 0; i < totalFiles; i++) {
                wrapper = document.createElement('div');
                wrapper.classList.add('wrapper-thumb');
                removeBtn = document.createElement("span");
                nodeRemove = document.createTextNode('x');
                removeBtn.classList.add('remove-btn');
                removeBtn.appendChild(nodeRemove);
                img = document.createElement('img');
                img.src = URL.createObjectURL(event.target.files[i]);
                img.classList.add('img-preview-thumb');
                wrapper.appendChild(img);
                wrapper.appendChild(removeBtn);
                imgPreview.appendChild(wrapper);

                $('.remove-btn').click(function() {
                    $(this).parent('.wrapper-thumb').remove();
                });

            }


        }
    </script>
@endpush
