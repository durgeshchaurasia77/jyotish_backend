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
@if (count($astrologers) > 0)
    <div class="example">
        <div class="table-responsive">
            <table class="table table-striped" id="astrologer-datatable">
                <thead>
                    <tr>
                        <th>#<input type="checkbox" id="selectAll"></th>
                        <th>Sr. No</th>
                        <th> Token Number</th>
                        <th> Astrologer Id</th>
                        <th> Image</th>
                        <th> Name</th>
                        <th> Mobile</th>
                        <th> Created At</th>
                        <th> Approved/Rejected</th>
                        <th> Interview</th>
                        <th> Label</th>
                        <th> Waitlist</th>
                        <th> Status</th>
                        <th> Action</th>
                    </tr>
                </thead>
                <tbody>

                    @foreach ($astrologers as $cal)
                        <tr>
                            <td><input type="checkbox" class="check-select" data-id="{{ $cal->user_id }}">
                            </td>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $cal->token_number }}</td>
                            <td>{{ $cal->u_id }}</td>
                            <td>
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
                            </td>
                            <td>{{ $cal->display_name ?? $cal->name }}</td>
                            <td>{{ $cal->mobile ?? '' }}</td>
                            <td>{{ $cal->u_created_at ?? '' }}</td>
                            <td>
                                @if ($cal->approved == '0')
                                    <a class="btn approvedBtn" title="Rejected" href="javascript:void(0)"
                                        data-dc="{{ base64_encode($cal->u_id) }}"
                                        data-id="{{ base64_encode($cal->u_id) }}"
                                        data-type="{{ base64_encode('enable') }}">
                                        <i class="fas fa-toggle-off" style="color:red;"></i>
                                        <p style="font-size:8px;">Rejected</p>
                                    </a>
                                    <a class="btn approvedBtn d-none" title="Approved" href="javascript:void(0)"
                                        data-ac="{{ base64_encode($cal->u_id) }}"
                                        data-id="{{ base64_encode($cal->u_id) }}"
                                        data-type="{{ base64_encode('disable') }}">
                                        <i class="fas fa-toggle-on" style="color:green;"></i>
                                        <p style="font-size:8px;">Approved</p>
                                    </a>
                                @elseif ($cal->approved == '1')
                                    <a class="btn approvedBtn d-none" title="Rejected" href="javascript:void(0)"
                                        data-dc="{{ base64_encode($cal->u_id) }}"
                                        data-id="{{ base64_encode($cal->u_id) }}"
                                        data-type="{{ base64_encode('enable') }}">
                                        <i class="fas fa-toggle-off" style="color:red;"></i>
                                        <p style="font-size:8px;">Rejected</p>
                                    </a>
                                    <a class="btn approvedBtn" title="Approved" href="javascript:void(0)"
                                        data-ac="{{ base64_encode($cal->u_id) }}"
                                        data-id="{{ base64_encode($cal->u_id) }}"
                                        data-type="{{ base64_encode('disable') }}">
                                        <i class="fas fa-toggle-on" style="color:green;"></i>
                                        <p style="font-size:8px;">Approved</p>
                                    </a>
                                @else
                                    <a class="btn approvedBtn d-none" title="Pending" href="javascript:void(0)"
                                        data-dc="{{ base64_encode($cal->u_id) }}"
                                        data-id="{{ base64_encode($cal->u_id) }}"
                                        data-type="{{ base64_encode('pending') }}">
                                        <i class="fas fa-toggle-off" style="color:gray;"></i>
                                        <p style="font-size:8px;">Pending</p>
                                    </a>
                                    <a class="btn" title="Pending" href="javascript:void(0)"
                                        data-ac="{{ base64_encode($cal->u_id) }}"
                                        data-id="{{ base64_encode($cal->u_id) }}"
                                        data-type="{{ base64_encode('disable') }}">
                                        <i class="fas fa-toggle-on" style="color:gray;"></i>
                                        <p style="font-size:8px;">Pending</p>
                                    </a>
                                @endif
                            </td>

                            <td>

                                @if ($cal->interview_status == '0' && $cal->approved != '0')
                                    <select id="statusSelect" class="form-select" aria-label="Default select example">
                                        <option value="0" {{ $cal->interview_status == 0 ? 'selected' : '' }}>
                                            Pending
                                        </option>
                                        <option value="1" {{ $cal->interview_status == 1 ? 'selected' : '' }}
                                            data-dc="{{ base64_encode($cal->u_id) }}"
                                            data-id="{{ base64_encode($cal->u_id) }}"
                                            data-type="{{ base64_encode('1') }}">Shortlist</option>
                                        <option value="2" {{ $cal->interview_status == 2 ? 'selected' : '' }}
                                            data-dc="{{ base64_encode($cal->u_id) }}"
                                            data-id="{{ base64_encode($cal->u_id) }}"
                                            data-type="{{ base64_encode('2') }}">Round 1</option>
                                        <option value="3" {{ $cal->interview_status == 3 ? 'selected' : '' }}
                                            data-dc="{{ base64_encode($cal->u_id) }}"
                                            data-id="{{ base64_encode($cal->u_id) }}"
                                            data-type="{{ base64_encode('3') }}">Round 2</option>
                                        <option value="4" {{ $cal->interview_status == 4 ? 'selected' : '' }}
                                            data-dc="{{ base64_encode($cal->u_id) }}"
                                            data-id="{{ base64_encode($cal->u_id) }}"
                                            data-type="{{ base64_encode('4') }}">Complete</option>
                                        <option value="5" {{ $cal->approved == 0 ? 'selected' : '' }}
                                            data-dc="{{ base64_encode($cal->u_id) }}"
                                            data-id="{{ base64_encode($cal->u_id) }}"
                                            data-type="{{ base64_encode('5') }}">Rejected</option>
                                    </select>
                                @elseif ($cal->interview_status == '1' && $cal->approved != '0')
                                    <select id="statusSelect" class="form-select" aria-label="Default select example">
                                        <option value="1" selected data-dc="{{ base64_encode($cal->u_id) }}"
                                            data-id="{{ base64_encode($cal->u_id) }}"
                                            data-type="{{ base64_encode('1') }}">Shortlisted</option>
                                        <option value="2" {{ $cal->interview_status == 2 ? 'selected' : '' }}
                                            data-dc="{{ base64_encode($cal->u_id) }}"
                                            data-id="{{ base64_encode($cal->u_id) }}"
                                            data-type="{{ base64_encode('2') }}">Round 1</option>
                                        <option value="3" {{ $cal->interview_status == 3 ? 'selected' : '' }}
                                            data-dc="{{ base64_encode($cal->u_id) }}"
                                            data-id="{{ base64_encode($cal->u_id) }}"
                                            data-type="{{ base64_encode('3') }}">Round 2</option>
                                        <option value="4" {{ $cal->interview_status == 4 ? 'selected' : '' }}
                                            data-dc="{{ base64_encode($cal->u_id) }}"
                                            data-id="{{ base64_encode($cal->u_id) }}"
                                            data-type="{{ base64_encode('4') }}">Complete</option>
                                        <option value="5" {{ $cal->approved == 0 ? 'selected' : '' }}
                                            data-dc="{{ base64_encode($cal->u_id) }}"
                                            data-id="{{ base64_encode($cal->u_id) }}"
                                            data-type="{{ base64_encode('5') }}">Rejected</option>
                                    </select>
                                @elseif ($cal->interview_status == '2' && $cal->approved != '0')
                                    <select id="statusSelect" class="form-select"
                                        aria-label="Default select example">
                                        <option value="2" selected data-dc="{{ base64_encode($cal->u_id) }}"
                                            data-id="{{ base64_encode($cal->u_id) }}"
                                            data-type="{{ base64_encode('2') }}">Round 1 Completed
                                        </option>
                                        <option value="3" {{ $cal->interview_status == 3 ? 'selected' : '' }}
                                            data-dc="{{ base64_encode($cal->u_id) }}"
                                            data-id="{{ base64_encode($cal->u_id) }}"
                                            data-type="{{ base64_encode('3') }}">Round 2</option>
                                        <option value="4" {{ $cal->interview_status == 4 ? 'selected' : '' }}
                                            data-dc="{{ base64_encode($cal->u_id) }}"
                                            data-id="{{ base64_encode($cal->u_id) }}"
                                            data-type="{{ base64_encode('4') }}">Complete</option>
                                        <option value="5" {{ $cal->approved == 0 ? 'selected' : '' }}
                                            data-dc="{{ base64_encode($cal->u_id) }}"
                                            data-id="{{ base64_encode($cal->u_id) }}"
                                            data-type="{{ base64_encode('5') }}">Rejected</option>
                                    </select>
                                @elseif ($cal->interview_status == '3' && $cal->approved != '0')
                                    <select id="statusSelect" class="form-select"
                                        aria-label="Default select example">
                                        <option value="3" selected data-dc="{{ base64_encode($cal->u_id) }}"
                                            data-id="{{ base64_encode($cal->u_id) }}"
                                            data-type="{{ base64_encode('3') }}">Round 2 Completed
                                        </option>
                                        <option value="4" {{ $cal->interview_status == 4 ? 'selected' : '' }}
                                            data-dc="{{ base64_encode($cal->u_id) }}"
                                            data-id="{{ base64_encode($cal->u_id) }}"
                                            data-type="{{ base64_encode('4') }}">Complete</option>
                                        <option value="5" {{ $cal->approved == 0 ? 'selected' : '' }}
                                            data-dc="{{ base64_encode($cal->u_id) }}"
                                            data-id="{{ base64_encode($cal->u_id) }}"
                                            data-type="{{ base64_encode('5') }}">Rejected</option>
                                    </select>
                                @elseif ($cal->interview_status == '4' && $cal->approved != '0')
                                    <select id="statusSelect" class="form-select"
                                        aria-label="Default select example">
                                        <option value="4" selected data-dc="{{ base64_encode($cal->u_id) }}"
                                            data-id="{{ base64_encode($cal->u_id) }}"
                                            data-type="{{ base64_encode('4') }}">Completed</option>
                                        <option value="5" {{ $cal->approved == 0 ? 'selected' : '' }}
                                            data-dc="{{ base64_encode($cal->u_id) }}"
                                            data-id="{{ base64_encode($cal->u_id) }}"
                                            data-type="{{ base64_encode('5') }}">Rejected</option>
                                    </select>
                                @else
                                    <select id="statusSelect" class="form-select"
                                        aria-label="Default select example">
                                        <option value="5" {{ $cal->approved == 0 ? 'selected' : '' }}
                                            data-dc="{{ base64_encode($cal->u_id) }}"
                                            data-id="{{ base64_encode($cal->u_id) }}"
                                            data-type="{{ base64_encode('5') }}">Rejected</option>
                                    </select>
                                @endif

                                @if (($cal->interview_status == '1' || $cal->interview_status == '2') && $cal->approved != '0')
                                    <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover print-hide"
                                        data-bs-toggle="tooltip" data-placement="top" data-bs-original-title="Edit"
                                        href="{{ url('/admin/astrologer/video', ['id' => base64_encode($cal->u_id)]) }}">
                                        <span class="icon">
                                            <span class="feather-icon">
                                                <i class="fas fa-video text-info"></i>
                                            </span>
                                        </span>
                                    </a>
                                @endif

                                <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover print-hide"
                                    data-bs-toggle="tooltip" data-placement="top" data-bs-original-title="Edit"
                                    href="{{ url('/chatify', ['id' => $cal->u_id]) }}">
                                    <span class="icon">
                                        <span class="feather-icon">
                                            <i class="fas fa-message text-info"></i>
                                        </span>
                                    </span>
                                </a>
                            </td>

                            <td>
                                @php
                                    $labelChoices = DB::table('astrologer_choices')->where('status', 1)->get();
                                    $dataId = base64_encode($cal->u_id);
                                @endphp

                                @if ($cal->label == 0)
                                    <select id="statusSelect2" class="form-select"
                                        aria-label="Default select example">
                                        @foreach ($labelChoices as $labels)
                                            <option value="{{ $labels->value }}" data-id="{{ $dataId }}"
                                                {{ $labels->value == $cal->label ? 'selected' : '' }}>
                                                {{ $labels->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                @else
                                    <select id="statusSelect2" class="form-select"
                                        aria-label="Default select example">
                                        @foreach ($labelChoices as $labels)
                                            <option value="{{ $labels->value }}" data-id="{{ $dataId }}"
                                                {{ $labels->value == $cal->label ? 'selected' : '' }}>
                                                {{ $labels->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                @endif
                            </td>
                            <td>
                                @if ($cal->is_waitlist == '0')
                                    <p title="Inactive" data-id="{{ base64_encode($cal->u_id) }}">
                                        <i class="fa-solid fa-bookmark" style="color:gray;"></i>
                                    </p>
                                @else
                                    <p title="Active" data-id="{{ base64_encode($cal->u_id) }}">
                                        <i class="fa-solid fa-bookmark" style="color:green;"></i>
                                    </p>
                                @endif
                            </td>

                            <td>{{ $cal->u_status == 1 ? 'Active' : 'Inactive' }}</td>

                            <td>
                                @if ($cal->u_status == 0)
                                    <a class="btn statusBtn" data-bs-toggle="tooltip" title="Inactive"
                                        href="javascript:void(0)" data-dc="{{ base64_encode($cal->u_id) }}"
                                        data-id="{{ base64_encode($cal->u_id) }}"
                                        data-type="{{ base64_encode('enable') }}">
                                        <i class="fas fa-circle-dot" style="color:red;"></i>
                                    </a>
                                    <a class="btn statusBtn d-none" data-bs-toggle="tooltip" title="Active"
                                        href="javascript:void(0)" data-ac="{{ base64_encode($cal->u_id) }}"
                                        data-id="{{ base64_encode($cal->u_id) }}"
                                        data-type="{{ base64_encode('disable') }}">
                                        <i class="fas fa-circle-dot" style="color:green;"></i>
                                    </a>
                                @else
                                    <a class="btn statusBtn d-none" data-bs-toggle="tooltip" title="Inactive"
                                        href="javascript:void(0)" data-dc="{{ base64_encode($cal->u_id) }}"
                                        data-id="{{ base64_encode($cal->u_id) }}"
                                        data-type="{{ base64_encode('enable') }}">
                                        <i class="fas fa-circle-dot" style="color:red;"></i>
                                    </a>
                                    <a class="btn statusBtn" data-bs-toggle="tooltip" title="Active"
                                        href="javascript:void(0)" data-ac="{{ base64_encode($cal->u_id) }}"
                                        data-id="{{ base64_encode($cal->u_id) }}"
                                        data-type="{{ base64_encode('disable') }}">
                                        <i class="fas fa-circle-dot" style="color:green;"></i>
                                    </a>
                                @endif

                                @can('edit astrologer')
                                    <a class="btn" data-bs-toggle="tooltip" title="Edit"
                                        href="{{ url('/admin/astrologer/edit', ['id' => base64_encode($cal->user_id)]) }}">
                                        <i class="fas fa-edit text-info"></i>
                                    </a>
                                @endcan

                                @can('delete astrologer')
                                    <a class="btn deleteBtn" data-bs-toggle="tooltip" title="Delete"
                                        href="javascript:void(0)" data-id="{{ base64_encode($cal->u_id) }}">
                                        <i class="fas fa-trash text-danger"></i>
                                    </a>
                                @endcan

                                <a class="btn" data-bs-toggle="tooltip" title="View Details"
                                    href="{{ url('/admin/astrologer/details', ['id' => base64_encode($cal->user_id)]) }}">
                                    <i class="fas fa-eye text-primary"></i>
                                </a>

                                <a type="button" class="btn" id="interview-assign"
                                    data-id="{{ base64_encode($cal->u_id) }}">
                                    <i class="fa fa-user"></i>
                                </a>

                                <a class="btn" data-bs-toggle="tooltip" title="Astrologer Image"
                                    href="{{ url('/admin/astrologer-gallery/edit', ['id' => base64_encode($cal->id)]) }}">
                                    <i class="fas fa-image text-primary"></i>
                                </a>


                                @php
                                    $countData = \App\Models\AstrologerBankDetail::where('astrologer_id', $cal->user_id)
                                        ->where('status', 0)
                                        ->count();

                                    $bankUrl = url('/admin/astrologers/bank-detail', ['id' => base64_encode($cal->user_id)]) .
                                        '?id_type=astro_id';
                                @endphp

                                <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover"
                                    data-bs-toggle="tooltip" data-placement="top" title="Bank Detail"
                                    href="{{ $bankUrl }}">
                                    <span class="icon">
                                        <span class="feather-icon">
                                            <i class="fas fa-bank text-info"></i>
                                        </span>
                                        <span class="badge bg-secondary">{{ $countData }}</span>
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
            {{ $astrologers->links('pagination::bootstrap-5') }}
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
                alert("Please select at least one astrologer to delete.");
                return;
            }

            if (!confirm("Are you sure you want to delete selected astrologers?")) {
                return;
            }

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
                        "An error occurred while deleting the selected astrologers.");
                }
            });
        });

    }); // Closing the $(document).ready() function
</script>
