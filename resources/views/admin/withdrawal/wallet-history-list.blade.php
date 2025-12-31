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


@if ($wallets && $wallets->isNotEmpty() && count($wallets) > 0)

    <div class="example">
        <div class="table-responsive">
            <table class="table table-striped" id="wallet-datatable">
                <thead>
                    <tr>
                        <th> Sr. No</th>
                        <th>Profile</th>
                        <th>Name</th>
                        <th>Contact No</th>
                        <th>Total Amount</th>
                        <th>Payment Method</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($wallets as $wallet)
                        @php
                            $user_info2 = DB::table('wallets')
                                ->join('users', 'wallets.user_id', '=', 'users.id')
                                ->where('wallets.user_id', $wallet->user_id)
                                ->select('users.name', 'users.mobile', 'users.avatar')
                                ->first();

                            $value = (float) ($wallet->value ?? 0);
                            $gst_amount = (float) ($wallet->gst_amount ?? 0);
                            $wallet_deducted = (float) ($wallet->wallet_deducted ?? 0);
                            $total = $value + $gst_amount;
                        @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>
                                @php
                                    $avatar = $user_info2->avatar;
                                    $avatarPath = public_path('uploads/customer/' . $avatar);
                                @endphp
                                @if ($avatar != null && \File::exists($avatarPath))
                                    <img src="{{ asset('uploads/customer/' . ($user_info2->avatar ?? 'avatar.png')) }}"
                                        alt="Image" width="40">
                                @else
                                    - -
                                @endif
                            </td>
                            {{-- <td>
                            @if ($user_info2 && $user_info2->avatar)
                                <img src="{{ asset('uploads/customer/' . $user_info2->avatar) }}"
                                    alt="Avatar">
                            @endif
                        </td> --}}
                            <td>{{ $user_info2 ? ucfirst($user_info2->name) : 'N/A' }}</td>
                            <td>{{ $user_info2 ? $user_info2->mobile : '' }}</td>
                            <td class="{{ $wallet->payment_type == 'credit' ? 'status-success' : 'status-pending' }}">
                                ₹ {{ $total }}
                            </td>
                            <td>Razorpay</td>
                            <td>{{ $wallet->is_success ? 'Complete' : 'Pending' }}</td>
                            <td>{{ $wallet->created_at ? $wallet->created_at->format('d-m-Y h:i A') : '' }}</td>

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
            {{ $wallets->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
