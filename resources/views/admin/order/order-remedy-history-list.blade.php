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


@if ($orderRemedy && $orderRemedy->isNotEmpty() && count($orderRemedy) > 0)
    {{-- @php
        // Fetch user info once and cache it for efficiency
        $userInfos = DB::table('wallets')
            ->join('users', 'wallets.user_id', '=', 'users.id')
            ->whereIn('wallets.user_id', $orderRemedy->pluck('user_id')->toArray())
            ->select('users.name', 'users.avatar', 'wallets.user_id')
            ->get()
            ->keyBy('user_id');
    @endphp --}}
    <div class="example">
        <div class="table-responsive">
            <table class="table table-striped" id="orderRemedy-datatable">
                <thead>
                    <tr>
                        <th> Sr. No</th>
                        <th> Remedy Order Id</th>
                        <th> Name</th>
                        <th> Astrologer Name</th>
                        <th> Suggested Astrologer Name</th>
                        <th> Remedy</th>
                        <th> Amount</th>
                        <th> Order Date</th>
                        <th> Payment Status</th>
                        <th> View Chat</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $userInfos = DB::table('wallets')
                            ->join('users', 'wallets.user_id', '=', 'users.id')
                            ->whereIn('wallets.user_id', $orderRemedy->pluck('user_id')->toArray())
                            ->select(
                                'users.name',
                                'users.mobile',
                                'users.avatar',
                                'users.id',
                                'wallets.payment_type as pt',
                                'wallets.user_id',
                            )
                            ->get()
                            ->keyBy('user_id');

                    @endphp

                    @foreach ($orderRemedy as $order)
                        @php
                            $user_info2 = $userInfos->get($order->user_id);
                            $astrolgoer_info2 = DB::table('users')->where('id', $order->astrologer_s_id)->first();
                            $suggested_astro_info2 = DB::table('users')
                                ->where('id', $order->suggested_astro_id)
                                ->first();
                            $astrologerName = $astrolgoer_info2->display_name ?? ($astrolgoer_info2->name ?? '');
                            $suggestedAstrName =
                                $suggested_astro_info2->display_name ?? ($suggested_astro_info2->name ?? '');
                            // dd(  $astrolgoer_info2 , $suggested_astro_info2);
                            $name = $order->first_name ?? ('' . ' ' . $order->last_name ?? '');
                        @endphp


                <tbody>
                    <tr>
                        <td>
                            <p>{{ $loop->iteration }}</p>
                        </td>
                        <td>
                            <p>{{ $order->p_id ?? '' }}</p>

                        </td>

                        <td>
                            <div class="table-img d-flex align-items-center">
                                @php
                                    $avatar = $user_info2->avatar;
                                    $avatarPath = public_path('uploads/customer/' . $avatar);
                                @endphp
                                @if ($avatar != null && \File::exists($avatarPath))
                                    <img src="{{ asset('uploads/customer/' . ($user_info2->avatar ?? 'avatar.png')) }}"
                                        alt="Image" width="40">
                                @else
                                @endif
                                <p class="ps-2 mb-0" style="width: 5rem;">
                                    {{ $name }}
                                </p>
                            </div>
                        </td>

                        <td>
                            @if ($astrolgoer_info2)
                                @php
                                    $avatar = $astrolgoer_info2->avatar;
                                    $avatarPath = public_path('uploads/astrologer/' . $avatar);
                                @endphp

                                <div class="table-img d-flex align-items-center">
                                    @if ($avatar != null && \File::exists($avatarPath))
                                        <img src="{{ asset('uploads/astrologer/' . ($astrolgoer_info2->avatar ?? 'avatar.png')) }}"
                                            alt="astrologer" width="40">
                                    @else
                                    @endif
                                    <p class="ps-2 mb-0" style="width: 5rem;">
                                        {{ $astrologerName ?? '' }}
                                    </p>
                                </div>
                            @else
                                @php
                                    $avatar = $suggested_astro_info2->avatar;
                                    $avatarPath = public_path('uploads/astrologer/' . $avatar);
                                @endphp
                                <div class="table-img d-flex align-items-center">
                                    @if ($avatar != null && \File::exists($avatarPath))
                                        <img src="{{ asset('uploads/astrologer/' . ($astrolgoer_info2->avatar ?? 'avatar.png')) }}"
                                            alt="astrologer" width="40">
                                    @else
                                    @endif
                                    <p class="ps-2 mb-0" style="width: 5rem;">
                                        {{ $suggestedAstrName ?? '' }}
                                    </p>
                                </div>
                            @endif

                        </td>

                        <td>
                            @php
                                $avatar = $suggested_astro_info2->avatar;
                                $avatarPath = public_path('uploads/astrologer/' . $avatar);
                            @endphp
                            <div class="table-img d-flex align-items-center">
                                @if ($avatar != null && \File::exists($avatarPath))
                                    <img src="{{ asset('uploads/astrologer/' . ($astrolgoer_info2->avatar ?? 'avatar.png')) }}"
                                        alt="astrologer" width="40">
                                @else
                                @endif
                                <p class="ps-2 mb-0" style="width: 5rem;">
                                    {{ $suggestedAstrName ?? '' }}
                                </p>
                            </div>
                        </td>
                        <td>
                            <div class="tab-content d-flex">
                                <div class="table-img">
                                    @php
                                        $images = json_decode($order->image, true);
                                    @endphp

                                    @if (!empty($images) && is_array($images))
                                        @foreach ($images as $img)
                                            @php
                                                $imgPath = public_path('uploads/product/' . $img);
                                            @endphp
                                            @if (\File::exists($imgPath))
                                                <img style="max-width: 60px; margin-right: 5px;" class="mx-auto d-block"
                                                    src="{{ asset('uploads/product/' . $img) }}" alt="Product Image">
                                            @else
                                                {{-- -- --}}
                                            @endif
                                        @endforeach
                                    @else
                                        {{-- -- --}}
                                    @endif
                                </div>
                                <p class="ps-2 mb-0">
                                    {{ $order->title }}<br>
                                    INR{{ number_format($order->pooja_price, 2) }}
                                </p>
                            </div>
                        </td>

                        {{-- <td>
                            <div class="table-img d-flex align-items-center">
                                @if ($order->image)
                                    @php
                                        $images = json_decode($order->image, true);
                                    @endphp
                                    @if (is_array($images))
                                        @foreach ($images as $image)
                                            <img style="" class="mx-auto d-flex"
                                                src="{{ asset('uploads/product/' . $image) }}" alt="Product Image">
                                        @endforeach
                                    @endif
                                @endif
                                <p class="ps-2 mb-0" style="width: 7rem;">
                                    {{ $order->title }}
                                </p>
                                <p>INR {{ $order->remedy_price }}</p>
                            </div>
                        </td> --}}
                        <td>
                            @php
                                $w = $order->w ?? 0;
                                $g = $order->g ?? 0;

                                if ($order->is_wallet == 1) {
                                    $r = 0;
                                } else {
                                    $r = $order->value; // Default value
                                }

                                $final = $w + $r + $g;
                            @endphp

                            W: {{ $w }} <br>

                            R: {{ $r }} <br>
                            <!-- If is_wallets is 1, R is 0 -->

                            G: {{ $g }} <br>

                            <p>INR {{ $final }}</p>
                        </td>


                        <td>
                            <p>{{ \Carbon\Carbon::parse($order->order_date)->format('d-M-Y') }}
                            </p>
                        </td>
                        @if ($order->status == 3)
                            <td>
                                @php
                                    $paymentStatus = old('status', $order->payment_status);
                                @endphp

                                <select name="status" id="status-{{ base64_encode($order->order_id) }}"
                                    class="form-control status-paymentStatus"
                                    data-id="{{ base64_encode($order->order_id) }}"
                                    data-current-status="{{ $paymentStatus }}">
                                    <option value="0" {{ $paymentStatus == '0' ? 'selected' : '' }}
                                        {{ $paymentStatus == '1' || $paymentStatus == '2' ? 'style=display:none;' : '' }}>
                                        Pending
                                    </option>
                                    <option value="1" {{ $paymentStatus == '1' ? 'selected' : '' }}
                                        {{ $paymentStatus == '2' ? 'style=display:none;' : '' }}>
                                        Approved
                                    </option>
                                    <option value="2" {{ $paymentStatus == '2' ? 'selected' : '' }}
                                        {{ $paymentStatus == '1' ? 'style=display:none;' : '' }}>
                                        Reject
                                    </option>
                                </select>
                            </td>
                        @else
                            <td>Booked</td>
                        @endif
                        <td>
                            <a
                                href="{{ route('admin.chat-show-remedy', ['id' => base64_encode($order->astro_remedy_id)]) }}"><i
                                    class="fa-solid fa-message"></i></a>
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
            {{ $orderRemedy->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>

<script>
    $(document).ready(function() {
        $('.status-paymentStatus').each(function() {
            var paymentStatus = $(this).data('current-status');

            // Disable invalid options based on current payment status
            if (paymentStatus == '1') {
                $(this).find('option[value="0"], option[value="2"]').attr('disabled', true);
            } else if (paymentStatus == '2') {
                $(this).find('option[value="0"], option[value="1"]').attr('disabled', true);
            }
        });

        $('.status-paymentStatus').change(function() {
            var status = $(this).val();
            var orderId = $(this).data('id');
            var initialStatus = $(this).data('current-status');

            // If the status is allowed to change to 'Approved' (1), proceed with the update
            // if (status == '1' && initialStatus == '0') {
            $.ajax({
                url: '{{ route('admin.payment.order.status') }}',
                method: 'POST',
                data: {
                    order_id: atob(orderId),
                    status: status,
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.success == true) {
                        toastr.success(response.message);

                        window.location.reload();

                    } else {
                        toastr.error(response.message);
                    }
                },
                error: function(error) {
                    alert('An error occurred while updating the status.');
                }
            });
            // } else {
            //     // Reset to the allowed status and display a warning
            //     $(this).val(initialStatus);
            //     toastr.warning('Cannot change status once approved or rejected.');
            // }
        });



        $(document).on('change', '.status-dropdown', function() {
            var id = $(this).data('id');
            var type = $(this).val();
            var table = 'wallets'; // Assuming the table name is 'orders'
            $.ajax({
                type: 'POST',
                url: "{{ route('admin.order-status-change') }}",
                data: {
                    'id': id,
                    'table_name': table,
                    'type': type,
                    '_token': '{{ csrf_token() }}' // Including CSRF token for security
                },
                success: function(response) {
                    if (response.success) {
                        toastr.success(response.message);
                        window.setTimeout(() => {
                            window.location.reload();
                        }, 2000);
                    } else {
                        toastr.error(response.message);
                    }
                },
                error: function(xhr, textStatus, errorThrown) {
                    toastr.error('Failed to update status.');
                }
            });
        });

    });
</script>
