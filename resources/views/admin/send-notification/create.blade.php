@extends('layouts.admin.master')
@section('content')
    <style>
        .select2-container--default .select2-selection--multiple {
            background-color: white;
            border: 1px solid #aaa;
            border-radius: 4px;
            cursor: text;
            padding-bottom: 12px;
            padding-right: 5px;
            position: relative;
        }
    </style>
    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-12 col-6">
                <div class="bg-light rounded h-100 p-4">
                    <h6 class="mb-4">Send Notification Form</h6>
                    <div class="card-body">
                        <form action="{{ route('admin.send-notification.create') }}" method="POST" id="createFrm"
                            enctype="multipart/form-data">
                            @csrf
                            <div class="row">
                                <div class="col-6">
                                    <div class="form-group">
                                        <label class="form-label">Astrologer</label>
                                        <select class="form-control select2 astrologer_id" id="astrologer"
                                            name="astrologer" multiple>
                                            @if (count($astrologer) > 0)
                                                @foreach ($astrologer as $astro)
                                                    <option value="{{ $astro->id }}">
                                                        {{ $astro->display_name ?? $astro->name }}</option>
                                                @endforeach
                                            @endif
                                        </select>
                                        <p class="text-danger error_container" id="error-astrologer"></p>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="form-group">
                                        <label for="title" class="form-label">Title</label>
                                        <input type="text" class="form-control" id="title" name="title" />
                                        <p class="text-danger error_container" id="error-title"></p>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="form-group">
                                        <label for="description" class="form-label">Description</label>
                                        <textarea class="form-control" id="description" name="description"></textarea>
                                        <p class="text-danger error_container" id="error-description"></p>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="form-group">
                                        <label for="image" class="form-label">Image</label>
                                        <input class="form-control" name="image" type="file" id="image"
                                            accept="image/*">
                                        <p class="text-danger error_container" id="error-image"></p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 text-center mt-4">
                                <button type="submit" class="btn btn-success submit mr-2">Submit</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(function () {
            function addSelectAllAndClear(matches) {
                if (matches.length > 0) {
                    return [
                        { id: 'selectAll', text: 'All Astrologers', matchIds: matches.map(m => m.id) },
                        { id: 'clearAll', text: 'Clear all', matchIds: [] },
                        ...matches
                    ];
                }
            }

            function handleSelection(event) {
                if (event.params.data.id === 'selectAll') {
                    const allIds = $(".astrologer_id option").map(function () {
                        return $(this).val();
                    }).get();

                    $('#astrologer').val(allIds).trigger('change');

                    setTimeout(() => {
                        $(".select2-selection__choice").remove();

                        const tag = $(`
                            <li class="select2-selection__choice" title="All Astrologers">
                                <span class="select2-selection__choice__remove" role="presentation">×</span>
                                All Astrologers
                            </li>
                        `);
                        $('.select2-selection__rendered').prepend(tag);

                        $('.select2-selection__choice__remove').on('click', function () {
                            $('#astrologer').val([]).trigger('change');
                        });
                    }, 100);
                } else if (event.params.data.id === 'clearAll') {
                    $('#astrologer').val([]).trigger('change');
                }
            }

            $('.astrologer_id').select2({
                multiple: true,
                placeholder: "Select astrologers",
                sorter: addSelectAllAndClear
            });

            $('.astrologer_id').on("select2:select", handleSelection);
            $('.astrologer_id').on("select2:unselect", handleSelection);

            $(document).on('submit', 'form#createFrm', function (event) {
                event.preventDefault();
                $('p.error_container').html("");

                var form = $(this);
                var data = new FormData(form[0]);

                // Convert astrologer multiselect values to comma-separated string
                var astrologerIds = $('#astrologer').val();
                if (astrologerIds) {
                    data.set('astrologer', astrologerIds.join(','));
                }

                $('.submit').attr('disabled', true).html('<i class="fa fa-circle-o-notch fa-spin"></i> loading...');
                $('.form-control').attr('readonly', true).addClass('disabled-link');

                $.ajax({
                    type: form.attr('method'),
                    url: form.attr("action"),
                    data: data,
                    cache: false,
                    contentType: false,
                    processData: false,
                    success: function (response) {
                        $('.submit').attr('disabled', false).html('Submit');
                        $('.form-control').attr('readonly', false).removeClass('disabled-link');

                        if (response.success) {
                            toastr.success("Send Notifications Created Successfully");
                            setTimeout(() => {
                                window.location.href = "{{ url('admin/send-notification') }}";
                            }, 2000);
                        } else {
                            for (let control in response.errors) {
                                let errorText = control.replace('.', "_");
                                $('#error-' + errorText).html(response.errors[control]);
                            }
                        }
                    },
                    error: function (response) {
                        console.log("Error", response);
                        $('.submit').attr('disabled', false).html('Submit');
                        $('.form-control').attr('readonly', false).removeClass('disabled-link');
                    }
                });

                return false;
            });
        });
    </script>
@endpush
        