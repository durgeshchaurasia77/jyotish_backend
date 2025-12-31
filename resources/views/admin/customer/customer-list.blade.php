@if (count($customers) > 0)
    <div class="example">
        <div class="table-responsive">
            <table class="table table-striped" id="customer-datatable">
                <thead>
                    <tr>
                        <th># <input type="checkbox" id="selectAll"></th>
                        <th>Sr No.</th>
                        <th>Customer ID</th>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Mobile</th>
                        <th>Created At</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($customers as $cal)
                        <tr>
                            <td><input type="checkbox" class="check-select" data-id="{{ $cal->user_id }}"></td>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $cal->u_id }}</td>
                            <td>
                                @php
                                    $avatar = $cal->avatar;
                                    $avatarPath = public_path('uploads/customer/' . $avatar);
                                @endphp
                                @if ($avatar != null && \File::exists($avatarPath))
                                    <img src="{{ asset('uploads/customer/' . ($cal->avatar ?? 'avatar.png')) }}"
                                        alt="Image" width="40">
                                @else
                                    - -
                                @endif
                            </td>
                            <td>{{ $cal->name ?? '' }}</td>
                            <td>{{ $cal->mobile ?? '' }}</td>
                            <td>{{ $cal->u_created_at ?? '' }}</td>
                            <td>{{ $cal->status == 1 ? 'Active' : 'Inactive' }}</td>
                            <td>
                                @if ($cal->status == 0)
                                    <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover statusBtn"
                                        data-bs-toggle="tooltip" title="Inactive" href="javascript:void(0)"
                                        data-dc="{{ base64_encode($cal->u_id) }}"
                                        data-id="{{ base64_encode($cal->u_id) }}"
                                        data-type="{{ base64_encode('enable') }}">
                                        <span class="icon">
                                            <i class="fas fa-circle-dot" style="color:red;"></i>
                                        </span>
                                    </a>
                                    <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover statusBtn d-none"
                                        data-bs-toggle="tooltip" title="Active" href="javascript:void(0)"
                                        data-ac="{{ base64_encode($cal->u_id) }}"
                                        data-id="{{ base64_encode($cal->u_id) }}"
                                        data-type="{{ base64_encode('disable') }}">
                                        <span class="icon">
                                            <i class="fas fa-circle-dot" style="color:green;"></i>
                                        </span>
                                    </a>
                                @else
                                    <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover statusBtn d-none"
                                        data-bs-toggle="tooltip" title="Inactive" href="javascript:void(0)"
                                        data-dc="{{ base64_encode($cal->u_id) }}"
                                        data-id="{{ base64_encode($cal->u_id) }}"
                                        data-type="{{ base64_encode('enable') }}">
                                        <span class="icon">
                                            <i class="fas fa-circle-dot" style="color:red;"></i>
                                        </span>
                                    </a>
                                    <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover statusBtn"
                                        data-bs-toggle="tooltip" title="Active" href="javascript:void(0)"
                                        data-ac="{{ base64_encode($cal->u_id) }}"
                                        data-id="{{ base64_encode($cal->u_id) }}"
                                        data-type="{{ base64_encode('disable') }}">
                                        <span class="icon">
                                            <i class="fas fa-circle-dot" style="color:green;"></i>
                                        </span>
                                    </a>
                                @endif
                                @can('edit customer')
                                    <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover"
                                        data-bs-toggle="tooltip" title="Edit"
                                        href="{{ url('/admin/customer/edit', ['id' => base64_encode($cal->user_id)]) }}">
                                        <span class="icon">
                                            <i class="fas fa-edit text-info"></i>
                                        </span>
                                    </a>
                                @endcan

                                @can('delete customer')
                                    <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover deleteBtn"
                                        data-bs-toggle="tooltip" title="Delete" href="javascript:void(0)"
                                        data-id="{{ base64_encode($cal->u_id) }}">
                                        <span class="icon">
                                            <i class="fas fa-trash text-danger"></i>
                                        </span>
                                    </a>
                                @endcan

                                <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover"
                                    data-bs-toggle="tooltip" title="View Details"
                                    href="{{ url('/admin/customer/details', ['id' => base64_encode($cal->user_id)]) }}">
                                    <span class="icon">
                                        <i class="fas fa-eye text-primary"></i>
                                    </span>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@else
    <div class="text-center text-danger">No data found</div>
@endif
<div class="mt-3">
    @if ($paginate)
        <div class="pagination-wrapper">
            {{ $customers->links('pagination::bootstrap-5') }}
        </div>
    @endif

</div>

<script>
    $(document).ready(function() { // Fixed the missing parentheses for $(document).ready()

        let selectedIds = []; // Initialize the selectedIds array

        // Handle "Select All" checkbox click
        $('#selectAll').click(function() {
            let isChecked = this.checked;

            $('.check-select').each(function() {
                $(this).prop('checked', isChecked); // Check or uncheck individual checkboxes
                let id = $(this).data('id');

                if (isChecked && !selectedIds.includes(id)) {
                    selectedIds.push(id); // Add ID to selectedIds if checked
                }
                if (!isChecked) {
                    selectedIds = []; // Reset selectedIds when unchecking "Select All"
                }
            });
        });

        // Handle individual checkbox changes
        $(document).on('change', '.check-select', function() {
            let id = $(this).data('id');

            if ($(this).prop('checked')) {
                if (!selectedIds.includes(id)) {
                    selectedIds.push(id); // Add ID to selectedIds if checked
                }
            } else {
                selectedIds = selectedIds.filter(item => item !== id); // Remove ID if unchecked
            }

            // Update the "Select All" checkbox state based on individual checkboxes
            const allChecked = $('.check-select:checked').length === $('.check-select').length;
            const someChecked = $('.check-select:checked').length > 0;

            $('#selectAll').prop('checked', allChecked); // Check if all checkboxes are selected
            $('#selectAll').prop('indeterminate', !allChecked &&
            someChecked); // Indeterminate state if some but not all are checked
        });

        // Handle delete selected action
        $('.deleteSelected').on('click', function() {
            if (selectedIds.length === 0) {
                alert("Please select at least one customer to delete.");
                return;
            }
            if (!confirm("Are you sure you want to delete selected customers?")) return;

            // Send selected IDs via AJAX for deletion
            $.ajax({
                url: "{{ route('admin.bulkDelete') }}", // Assuming this is your delete route
                type: "POST",
                data: {
                    ids: selectedIds,
                    table_name: 'users',
                    _token: "{{ csrf_token() }}" // CSRF token for security
                },
                success: function(response) {
                    toastr.success(response.message);
                    setTimeout(() => location.reload(),
                    2000); // Reload the page after deletion
                },
                error: function(xhr, status, error) {
                    toastr.error(
                    "An error occurred while deleting the selected customers.");
                }
            });
        });

    }); // Closing the $(document).ready() function
</script>
