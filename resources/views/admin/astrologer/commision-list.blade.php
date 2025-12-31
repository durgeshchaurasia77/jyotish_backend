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
                        <th>Sr.No</th>
                        <th>Token Number</th>
                        <th>Astrolgoer Id</th>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Default Commision %</th>
                        <th>Change Commision %</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($astrologers as $key => $astrologer)
                        <tr>
                            <td>{{ $key + 1 }}</td>
                            <td>{{ $astrologer->token_number }}</td>
                            <td>{{ $astrologer->u_id }}</td>
                            <td>
                                @php
                                    $avatar = $astrologer->avatar;
                                    $avatarPath = public_path('uploads/astrologer/' . $avatar);
                                @endphp
                                @if ($avatar != null && \File::exists($avatarPath))
                                    <img src="{{ asset('uploads/astrologer/' . ($astrologer->avatar ?? 'avatar.png')) }}"
                                        alt="Image" width="40">
                                @else
                                    - -
                                @endif
                            </td>
                            <td>{{ $astrologer->display_name ?? $astrologer->name }}</td>
                            <td> {{ $astrologer->commision_percentage }}</td>
                            <td>
                                <form class="CommisionForm" data-id="{{ $astrologer->user_id }}">
                                    <div class="row">
                                        <div class="col-6">
                                            <input type="number" name="commision_percentage"
                                                id="commision_percentage"
                                                class="form-control commision-percentage-input"
                                                placeholder="Enter value" min="1" max="100">

                                        </div>
                                        <div class="col-6">
                                            <button type="submit" id="submit"
                                                class="btn btn-primary">Update</button>
                                        </div>
                                    </div>
                                </form>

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
    $(document).ready(function() {


        $('.CommisionForm').on('submit', function(e) {
            e.preventDefault(); // Prevent default form submission

            let form = $(this); // Current form
            let astrologerId = form.data('id'); // Get astrologer ID
            let commisionPercentage = form.find('.commision-percentage-input').val(); // Get input value
            commisionPercentage = (commisionPercentage == '' || commisionPercentage == undefined) ? 50 :
                commisionPercentage;
            //    alert(commisionPercentage);
            if (!commisionPercentage || commisionPercentage < 1 || commisionPercentage > 100) {
                toastr.error("Please enter a value between 1 and 100.");
                return;
            }

            // Prepare request data
            let requestData = {
                astrologer_id: astrologerId,
                commision_percentage: commisionPercentage
            };

            // Send AJAX request
            $.ajax({
                url: '{{ route('admin.update.commission') }}',
                method: 'POST',
                data: requestData, // Send request data
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}' // Include CSRF token
                },
                success: function(response) {
                    if (response.status) {
                        toastr.success("Commission updated successfully!");
                        location.reload(); // Reload the page (optional)
                    } else if (response.errors) {
                        // Display errors returned by the server
                        $.each(response.errors, function(key, error) {
                            toastr.error(error);
                        });
                    }
                },
                error: function() {
                    toastr.error("An error occurred while updating the commission.");
                }
            });
        });
    });
</script>
