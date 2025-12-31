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

@if (count($skill) > 0)
    <div class="example">
        <div class="table-responsive">
            <table class="table table-striped" id="skill-datatable">
                <thead>
                    <tr>
                        <th>#<input type="checkbox" id="selectAll"></th>
                        <th> Sr. No</th>
                        <th> Skills Name</th>
                        <th> Created At</th>
                        <th> Primary Skills</th>
                        <th> Action</th>
                    </tr>
                </thead>

                <tbody>

                    @foreach ($skill as $list)
                        <tr>
                            <td><input type="checkbox" class="check-select" data-id="{{ $list->id }}">
                            </td>
                            <td>{{ $loop->iteration }}</td>
                           <td>{{ $list->skill ?? '' }}</td>
                            <td>{{ $list->created_at ?? '' }}</td>

                            <td>
                                @if ($list->p_skill == 'all')
                                <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover skillBtn"
                                    data-bs-toggle="tooltip" data-placement="top"
                                    data-bs-original-title="Inactive" href="javascript:void(0)"
                                    data-dc="{{ base64_encode($list->id) }}"
                                    data-id="{{ base64_encode($list->id) }}"
                                    data-type="{{ base64_encode('enable') }}">
                                    <span class="icon">
                                        <i class="fas fa-toggle-off" style="color:red;"></i>
                                    </span>
                                </a>
                                <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover skillBtn d-none"
                                    data-bs-toggle="tooltip" data-placement="top"
                                    data-bs-original-title="Active" href="javascript:void(0)"
                                    data-ac="{{ base64_encode($list->id) }}"
                                    data-id="{{ base64_encode($list->id) }}"
                                    data-type="{{ base64_encode('disable') }}">
                                    <span class="icon">
                                        <i class="fas fa-toggle-on" style="color:green;"></i>
                                    </span>
                                </a>
                            @else
                                <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover skillBtn d-none"
                                    data-bs-toggle="tooltip" data-placement="top"
                                    data-bs-original-title="Inactive" href="javascript:void(0)"
                                    data-dc="{{ base64_encode($list->id) }}"
                                    data-id="{{ base64_encode($list->id) }}"
                                    data-type="{{ base64_encode('enable') }}">
                                    <span class="icon">
                                        <i class="fas fa-toggle-off" style="color:red;"></i>
                                    </span>
                                </a>
                                <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover skillBtn"
                                    data-bs-toggle="tooltip" data-placement="top"
                                    data-bs-original-title="Active" href="javascript:void(0)"
                                    data-ac="{{ base64_encode($list->id) }}"
                                    data-id="{{ base64_encode($list->id) }}"
                                    data-type="{{ base64_encode('disable') }}">
                                    <span class="icon">
                                        <i class="fas fa-toggle-on" style="color:green;"></i>
                                    </span>
                                </a>
                            @endif


                            </td>
                            <td>
                                @if ($list->status == 0)
                                    <a class="btn statusBtn" data-bs-toggle="tooltip" title="Inactive"
                                        href="javascript:void(0)" data-dc="{{ base64_encode($list->id) }}"
                                        data-id="{{ base64_encode($list->id) }}"
                                        data-type="{{ base64_encode('enable') }}">
                                        <i class="fas fa-circle-dot" style="color:red;"></i>
                                    </a>
                                    <a class="btn statusBtn d-none" data-bs-toggle="tooltip" title="Active"
                                        href="javascript:void(0)" data-ac="{{ base64_encode($list->id) }}"
                                        data-id="{{ base64_encode($list->id) }}"
                                        data-type="{{ base64_encode('disable') }}">
                                        <i class="fas fa-circle-dot" style="color:green;"></i>
                                    </a>
                                @else
                                    <a class="btn statusBtn d-none" data-bs-toggle="tooltip" title="Inactive"
                                        href="javascript:void(0)" data-dc="{{ base64_encode($list->id) }}"
                                        data-id="{{ base64_encode($list->id) }}"
                                        data-type="{{ base64_encode('enable') }}">
                                        <i class="fas fa-circle-dot" style="color:red;"></i>
                                    </a>
                                    <a class="btn statusBtn" data-bs-toggle="tooltip" title="Active"
                                        href="javascript:void(0)" data-ac="{{ base64_encode($list->id) }}"
                                        data-id="{{ base64_encode($list->id) }}"
                                        data-type="{{ base64_encode('disable') }}">
                                        <i class="fas fa-circle-dot" style="color:green;"></i>
                                    </a>
                                @endif

                                @can('edit skill')
                                    <a class="btn" data-bs-toggle="tooltip" title="Edit"
                                        href="{{ url('/admin/skill/edit', ['id' => base64_encode($list->id)]) }}">
                                        <i class="fas fa-edit text-info"></i>
                                    </a>
                                @endcan

                                @can('delete skill')
                                    <a class="btn deleteBtn" data-bs-toggle="tooltip" title="Delete"
                                        href="javascript:void(0)" data-id="{{ base64_encode($list->id) }}">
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
            {{ $skill->links('pagination::bootstrap-5') }}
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
                alert("Please select at least one blog to delete.");
                return;
            }

            if (!confirm("Are you sure you want to delete selected skills?")) {
                return;
            }
            // Send selected IDs via AJAX for deletion
            $.ajax({
                url: "{{ route('admin.bulkDelete') }}", // Assuming this is your delete route
                type: "POST",
                data: {
                    ids: selectedIds,
                    table_name: 'skills',
                    _token: "{{ csrf_token() }}" // CSRF token for security
                },
                success: function(response) {
                    toastr.success(response.message);
                    setTimeout(() => location.reload(),
                        2000); // Reload the page after deletion
                },
                error: function(xhr, status, error) {
                    toastr.error(
                        "An error occurred while deleting the selected skills.");
                }
            });
        });

    });
</script>
