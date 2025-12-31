@extends('layouts.admin.master')
@section('content')
    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-12 col-6">
                <div class="bg-light rounded h-100 p-4">
                    <h6 class="mb-4">Send Notification Form</h6>
                    <div class="card-body">
                        <div class="example">
                            <form action="{{ route('admin.send-notification-customer.create') }}" method="POST"
                                id="createForm" enctype="multipart/form-data">
                                @csrf
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label class="form-label">Customer</label>
                                            <select class="form-control select2 customer_id" id="customer"
                                                name="customer" multiple>
                                                @foreach ($customer as $cust)
                                                    <option value="{{ $cust->id }}">{{ $cust->name }}</option>
                                                @endforeach
                                            </select>
                                            <p class="text-danger error_container" id="error-customer"></p>
                                        </div>
                                    </div>

                                    <div class="col-6">
                                        <div class="form-group">
                                            <label class="form-label">Title</label>
                                            <input type="text" class="form-control" id="title" name="title" />
                                            <p class="text-danger error_container" id="error-title"></p>
                                        </div>
                                    </div>

                                    <div class="col-6">
                                        <div class="form-group">
                                            <label class="form-label">Description</label>
                                            <textarea class="form-control" id="description" name="description"></textarea>
                                            <p class="text-danger error_container" id="error-description"></p>
                                        </div>
                                    </div>

                                    <div class="col-6">
                                        <div class="form-group mt-1">
                                            <label for="formFile" class="form-label">Image</label>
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
    </div>
@endsection

@push('script')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(function () {
            const addSelectAllAndClear = matches => {
                if (matches.length > 0) {
                    return [
                        { id: 'selectAll', text: 'All Customers', matchIds: matches.map(match => match.id) },
                        { id: 'clearAll', text: 'Clear all', matchIds: [] },
                        ...matches
                    ];
                }
            };

            const handleSelection = event => {
                if (event.params.data.id === 'selectAll') {
                    const allIds = $(".customer_id option").map(function () {
                        return $(this).val();
                    }).get();
                    $('#customer').val(allIds).trigger('change');

                    setTimeout(() => {
                        $(".select2-selection__choice").remove();

                        const tag = $(`
                            <li class="select2-selection__choice" title="All Customers">
                                <span class="select2-selection__choice__remove" role="presentation">×</span>
                                All Customers
                            </li>
                        `);
                        $('.select2-selection__rendered').prepend(tag);

                        $('.select2-selection__choice__remove').on('click', function () {
                            $('#customer').val([]).trigger('change');
                        });
                    }, 100);
                } else if (event.params.data.id === 'clearAll') {
                    $('#customer').val([]).trigger('change');
                }
            };

            $('.customer_id').select2({
                multiple: true,
                placeholder: "Select Customers",
                sorter: addSelectAllAndClear
            });

            $('.customer_id').on("select2:select", handleSelection);
            $('.customer_id').on("select2:unselect", handleSelection);

            $(document).on('submit', 'form#createForm', function (event) {
                event.preventDefault();
                $('p.error_container').html("");
                var form = $(this);
                var url = form.attr("action");

                var data = new FormData();

                // Add all regular inputs
                $('#createForm').serializeArray().forEach(function (item) {
                    data.append(item.name, item.value);
                });

                // Get customers as comma separated string
                let selectedCustomers = $('#customer').val();
                if (selectedCustomers) {
                    data.set('customer', selectedCustomers.join(','));
                }

                // Add image if exists
                let image = $('#image')[0].files[0];
                if (image) {
                    data.append('image', image);
                }

                $('.submit').attr('disabled', true).html('<i class="fa fa-circle-o-notch fa-spin"></i> loading...');
                $('.form-control').addClass('disabled-link');

                $.ajax({
                    type: form.attr('method'),
                    url: url,
                    data: data,
                    cache: false,
                    contentType: false,
                    processData: false,
                    success: function (response) {
                        $('.submit').attr('disabled', false).html('Submit');
                        $('.form-control').removeClass('disabled-link');

                        if (response.success == true) {
                            toastr.success("Send Notification Created Successfully");
                            setTimeout(function () {
                                window.location = "{{ url('/admin/send-notification-customer') }}";
                            }, 2000);
                        } else if (response.success == false) {
                            for (let control in response.errors) {
                                let error_text = control.replace('.', "_");
                                $('#error-' + error_text).html(response.errors[control]);
                            }
                        }
                    },
                    error: function (response) {
                        console.error("Server Error:", response);
                        $('.submit').attr('disabled', false).html('Submit');
                        $('.form-control').removeClass('disabled-link');
                    }
                });

                return false;
            });
        });
    </script>
@endpush
