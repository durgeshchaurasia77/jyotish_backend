<style>
    .table td,
    .table th {
        white-space: nowrap; /* Fixed the incorrect property */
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
                        <th>Astrologer Id</th>
                        <th>Image</th>
                        <th width="95px">Name</th>
                        <th>Change Price</th>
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
                                @if ($avatar && \File::exists($avatarPath))
                                    <img src="{{ asset('uploads/astrologer/' . $avatar) }}" alt="Image" width="40">
                                @else
                                    --
                                @endif
                            </td>
                            <td>{{ $astrologer->display_name ?? $astrologer->name }}</td>
                            <td>
                                <i class="fas fa-edit price-icon"
                                   data-id="{{ $astrologer->user_id }}"
                                   data-call_discount_price="{{ $astrologer->call_discount_price }}"
                                   data-offer_chat_price="{{ $astrologer->chat_discount_price }}"
                                   data-video_discount_price="{{ $astrologer->video_discount_price }}"
                                   style="cursor: pointer;"></i>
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

@if ($paginate)
    <div class="mt-3 pagination-wrapper">
        {{ $astrologers->links('pagination::bootstrap-5') }}
    </div>
@endif
<script>
    $(document).ready(function() {

        // Open modal and populate fields when edit icon is clicked
        $('.price-icon').on('click', function() {
            let astrologerId = $(this).data('id');
            let call_discount_price = $(this).data('call_discount_price') || 0;
            let chat_discount_price = $(this).data('chat_discount_price') || 0;
            let video_discount_price = $(this).data('video_discount_price') || 0;

            $('#astrologer_id').val(astrologerId);
            $('#call_discount_price').val(call_discount_price);
            $('#chat_discount_price').val(chat_discount_price);
            $('#video_discount_price').val(video_discount_price);

            $('#priceModal').modal('show');
        });

       // Handle form submission with AJAX
        $('#priceUpdateForm').on('submit', function(e) {
            e.preventDefault();
            let call_discount_price = $('#call_discount_price').val();
            let chat_discount_price = $('#chat_discount_price').val();
            let video_discount_price = $('#video_discount_price').val();

            // Basic validation
            if (call_discount_price < 0 || chat_discount_price < 0 || video_discount_price < 0) {
                toastr.error("Prices must be non-negative.");
                return;
            }

            let requestData = {
                astrologer_id: astrologerId,
                call_discount_price: call_discount_price,
                chat_discount_price: chat_discount_price,
                video_discount_price: video_discount_price,
                _token: '{{ csrf_token() }}'
            };

            $.ajax({
                url: '{{ route('admin.update.price') }}',
                method: 'POST',
                data: requestData,
                success: function(response) {
                    if (response.status) {
                        toastr.success("Prices updated successfully!");
                        $('#priceModal').modal('hide');
                        location.reload();
                    } else {
                        toastr.error(response.message || "An error occurred.");
                    }
                },
                error: function(xhr) {
                    let errors = xhr.responseJSON?.errors;
                    if (errors) {
                        $.each(errors, function(key, error) {
                            toastr.error(error);
                        });
                    } else {
                        toastr.error("An error occurred while updating prices.");
                    }
                }
            });
        });
    });
</script>
