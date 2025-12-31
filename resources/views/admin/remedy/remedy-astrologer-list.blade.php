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

@if (count($astroproduct) > 0)
<div class="example">
    <div class="table-responsive">
        <table class="table table-striped" id="remedyAsrtrologer-datatable">
            <thead>
                <tr>
                    <th>#<input type="checkbox" id="selectAll"></th>
                    <th>Sr.No</th>
                    <th> Astrologer Name</th>
                    <th> Price </th>
                    <th> Discount Price </th>
                    <th> Created At</th>
                    <th> Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($astroproduct as $index => $product)
                    @php
                        $as = DB::table('users')->where('id', $product->astrologer_id)->first();
                    @endphp
                    <tr>
                        <td><input type="checkbox" class="check-select" data-id="{{ $product->id }}">
                        </td>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $as->dsiplay_name ?? $as->name }}</td>
                        <td>{{ $product->price }}</td>
                        <td>{{ $product->discount_price }}</td>
                        <td>{{ $product->created_at }}</td>
                        <td>
                            <a href="javascript:void(0)" data-id="{{ base64_encode($product->id) }}"
                                class="editBtn ml-2"><i class="fa fa-edit text-primary"></i></a>
                            <a href="#" data-id="{{ base64_encode($product->id) }}"
                                class="deleteBtn ml-2"><i class="fa fa-trash text-danger"></i></a>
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
            {{ $astroproduct->links('pagination::bootstrap-5') }}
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
                alert("Please select at least one Astrologer Remedy to delete.");
                return;
            }

            if (!confirm("Are you sure you want to delete selected Astrologer Remedy?")) {
                return;
            }
            // Send selected IDs via AJAX for deletion
            $.ajax({
                url: "{{ route('admin.bulkDelete') }}", // Assuming this is your delete route
                type: "POST",
                data: {
                    ids: selectedIds,
                    table_name: 'astro_products',
                    _token: "{{ csrf_token() }}" // CSRF token for security
                },
                success: function(response) {
                    toastr.success(response.message);
                    setTimeout(() => location.reload(),
                        2000); // Reload the page after deletion
                },
                error: function(xhr, status, error) {
                    toastr.error(
                        "An error occurred while deleting the selected Astrologer Remedy.");
                }
            });
        });

    });
</script>

