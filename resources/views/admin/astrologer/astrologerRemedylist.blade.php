@extends('layouts.admin.master')
@section('content')
    <style>
        .btn.btn-sm.btn-outline-light.ms-3 {
            display: none;
        }

        div.dataTables_wrapper div.dataTables_filter label {
            padding: 6px;
        }

        img.mt-2 {
            border-radius: 50%;
        }

        .badge {
            color: #212529 !important;
            font-weight: 500 !important;
            font-size: 13px !important;
        }

        .table-container {
            overflow-y: scroll;
            height: 100vh;
        }

        .table-striped {
            width: inherit !important;
            height: auto;
        }

        table td {
            vertical-align: middle;
        }
    </style>

    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-12 col-6">
                <div class="bg-light rounded p-4 table-container">
                    <div>
                        <h5 style="color:#757575;">Astrologer Remedy List</h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-striped" id="astrologer-datatable">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Token Number</th>
                                    <th>Image</th>
                                    <th>Name</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($astrologers as $key => $astrologer)
                                    <tr>
                                        <td>{{ $key + 1 }}</td>
                                        <td>{{ $astrologer->token_number }}</td>
                                        <td>
                                            <img class="mt-2"
                                                src="{{ $astrologer->avatar ? asset('uploads/astrologer/' . $astrologer->avatar) : asset('uploads/astrologer/avatar.png') }}"
                                                width="45px" height="40px" alt="img">
                                        </td>
                                        <td>{{ $astrologer->display_name ?? $astrologer->name }}</td>
                                        <td>
                                            <form class="suggestedTypeForm" data-id="{{ $astrologer->user_id }}">
                                                <div class="dropdown">
                                                    <button class="btn btn-gradient dropdown-toggle" type="button"
                                                        id="dropdownMenuButton" data-bs-toggle="dropdown"
                                                        aria-expanded="false">Select</button>
                                                    <ul class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                                                        @php
                                                            // Convert the existing suggested types into an array
                                                            $existingSuggestedTypes = explode(
                                                                ',',
                                                                $astrologer->suggested_type,
                                                            );
                                                        @endphp
                                                        <li class="dropdown-item">
                                                            <input type="checkbox"
                                                                id="poojaSelect_{{ $astrologer->user_id }}"
                                                                name="suggested_type[]" value="1"
                                                                class="form-check-input"
                                                                {{ in_array('1', $existingSuggestedTypes) ? 'checked' : '' }}>
                                                            <label class="form-check-label"
                                                                for="poojaSelect_{{ $astrologer->user_id }}">Suggested
                                                                Pooja</label>
                                                        </li>
                                                        <hr class="m-2">
                                                        <li class="dropdown-item">
                                                            <input type="checkbox"
                                                                id="remedySelect_{{ $astrologer->user_id }}"
                                                                name="suggested_type[]" value="2"
                                                                class="form-check-input"
                                                                {{ in_array('2', $existingSuggestedTypes) ? 'checked' : '' }}>
                                                            <label class="form-check-label"
                                                                for="remedySelect_{{ $astrologer->user_id }}">Suggested
                                                                Remedy</label>
                                                        </li>
                                                        <hr class="m-2">
                                                        <li class="dropdown-item">
                                                            <input type="checkbox"
                                                                id="productSelect_{{ $astrologer->user_id }}"
                                                                name="suggested_type[]" value="3"
                                                                class="form-check-input"
                                                                {{ in_array('3', $existingSuggestedTypes) ? 'checked' : '' }}>
                                                            <label class="form-check-label"
                                                                for="productSelect_{{ $astrologer->user_id }}">Suggested
                                                                Product</label>
                                                        </li>
                                                        <input type="hidden" name="astrologer_id"
                                                            value="{{ $astrologer->user_id }}">
                                                        <button type="button"
                                                            class="btn btn-primary mt-2 saveSuggestedType">Save</button>
                                                    </ul>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach

                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script>
        $(document).ready(function() {
            $('#astrologer-datatable').DataTable({
                paging: false,
                searching: true,
                ordering: true,
                lengthChange: false,
                pageLength: 10,
            });
            $('.saveSuggestedType').on('click', function() {
                let form = $(this).closest('form'); // Find the form where the button is clicked
                let astrologerId = form.data('id'); // Get the astrologer ID from the data attribute

                // Collect selected checkbox values
                let selectedTypes = [];
                if ($('#poojaSelect_' + astrologerId).is(':checked')) {
                    selectedTypes.push('1');
                }
                if ($('#remedySelect_' + astrologerId).is(':checked')) {
                    selectedTypes.push('2');
                }
                if ($('#productSelect_' + astrologerId).is(':checked')) {
                    selectedTypes.push('3');
                }

                // Prepare data for the AJAX request as a JSON object
                let requestData = {
                    user_id: astrologerId,
                    suggested_type: selectedTypes // This should be an array
                };

                // Send the AJAX request to update the Suggested_type
                $.ajax({
                    url: '{{ route('admin.update.suggested.type') }}',
                    method: 'POST',
                    data: JSON.stringify(requestData), // Stringify the requestData
                    contentType: 'application/json', // Set content type to JSON
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}' // Include CSRF token
                    },
                    success: function(response) {
                        if (response.status) {
                            toastr.success("Suggested Type updated successfully!");
                            location.reload(); // Optionally, reload the page to reflect changes
                        } //show the form validates error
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
                    error: function(error) {
                        alert('Error occurred while updating Suggested Type');
                    }
                });
            });
        });
    </script>
@endpush
