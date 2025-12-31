<style>
    .table td,
    .table th {
        text-wrap-mode: nowrap;
    }

    .table td .btn {
        padding: .35rem .25rem;
    }

    .table td select {
        width: 200px;
    }

    i.fas.fa-toggle-on {
        font-size: 22px;
    }
</style>

@if (count($categoriesAstrologer) > 0)
    <div class="example">
        <div class="table-responsive">
            <table class="table table-striped" id="categoryAstrologer-datatable">
                <thead>
                    <tr>
                        <th>#<input type="checkbox" id="selectAll"></th>
                        <th>Sr. No</th>
                        <th> Name</th>
                        <th> Created At</th>
                        <th> Action</th>
                    </tr>
                </thead>

                <tbody>

                    @foreach ($categoriesAstrologer as $cal)
                        <tr>
                            <td><input type="checkbox" class="check-select" data-id="{{ $cal->id }}">
                            </td>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $cal->name }}</td>
                            {{-- <td>
                            @php
                                $avatar = $cal->avatar;
                                $avatarPath = public_path('uploads/astrologer/' . $avatar);
                            @endphp
                            @if ($avatar != null && \File::exists($avatarPath))
                                <img src="{{ asset('uploads/astrologer/' . ($cal->avatar ?? 'avatar.png')) }}"
                                    alt="Image" width="40">
                            @else
                                - -
                            @endif
                        </td> --}}
                            <td>{{ $cal->created_at ?? '' }}</td>


                            <td>
                                @if ($cal->status == 0)
                                    <a class="btn statusBtn" data-bs-toggle="tooltip" title="Inactive"
                                        href="javascript:void(0)" data-dc="{{ base64_encode($cal->id) }}"
                                        data-id="{{ base64_encode($cal->id) }}"
                                        data-type="{{ base64_encode('enable') }}">
                                        <i class="fas fa-circle-dot" style="color:red;"></i>
                                    </a>
                                    <a class="btn statusBtn d-none" data-bs-toggle="tooltip" title="Active"
                                        href="javascript:void(0)" data-ac="{{ base64_encode($cal->id) }}"
                                        data-id="{{ base64_encode($cal->id) }}"
                                        data-type="{{ base64_encode('disable') }}">
                                        <i class="fas fa-circle-dot" style="color:green;"></i>
                                    </a>
                                @else
                                    <a class="btn statusBtn d-none" data-bs-toggle="tooltip" title="Inactive"
                                        href="javascript:void(0)" data-dc="{{ base64_encode($cal->id) }}"
                                        data-id="{{ base64_encode($cal->id) }}"
                                        data-type="{{ base64_encode('enable') }}">
                                        <i class="fas fa-circle-dot" style="color:red;"></i>
                                    </a>
                                    <a class="btn statusBtn" data-bs-toggle="tooltip" title="Active"
                                        href="javascript:void(0)" data-ac="{{ base64_encode($cal->id) }}"
                                        data-id="{{ base64_encode($cal->id) }}"
                                        data-type="{{ base64_encode('disable') }}">
                                        <i class="fas fa-circle-dot" style="color:green;"></i>
                                    </a>
                                @endif

                                @can('edit astrologer category')
                                    <a class="btn" data-bs-toggle="tooltip" title="Edit"
                                        href="{{ url('/admin/astrologer-category/edit', ['id' => base64_encode($cal->id)]) }}">
                                        <i class="fas fa-edit text-info"></i>
                                    </a>
                                @endcan

                                @can('delete astrologer category')
                                    <a class="btn deleteBtn" data-bs-toggle="tooltip" title="Delete"
                                        href="javascript:void(0)" data-id="{{ base64_encode($cal->id) }}">
                                        <i class="fas fa-trash text-danger"></i>
                                    </a>
                                @endcan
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
            {{ $categoriesAstrologer->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>

<script>
    $(document).ready(function() { 

        let selectedIds = [];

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
                alert("Please select at least one astrologer categories to delete.");
                return;
            }

            if (!confirm("Are you sure you want to delete selected astrologer categories?")) {
                return;
            }
            // Send selected IDs via AJAX for deletion
            $.ajax({
                url: "{{ route('admin.bulkDelete') }}", // Assuming this is your delete route
                type: "POST",
                data: {
                    ids: selectedIds,
                    table_name: 'astrologer_categories',
                    _token: "{{ csrf_token() }}" // CSRF token for security
                },
                success: function(response) {
                    toastr.success(response.message);
                    setTimeout(() => location.reload(),
                        2000); // Reload the page after deletion
                },
                error: function(xhr, status, error) {
                    toastr.error(
                        "An error occurred while deleting the selected astrologers.");
                }
            });
        });

    });
</script>
