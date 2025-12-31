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


@if ($withdrawals && $withdrawals->isNotEmpty() && count($withdrawals) > 0)

    <div class="example">
        <div class="table-responsive">
            <table class="table table-striped" id="withdrawal-datatable">
                <thead>
                    <tr>
                        <th> Sr. No</th>
                        <th style="width: 10rem">Profile</th>
                        <th>Name</th>
                        <th>Amount</th>
                        <th style="width: 10rem">Bank Detail</th>
                        <th>Created At</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($withdrawals as $order)
                        @php
                            $order1 = DB::table('astrologer_bank_details')
                                ->where('astrologer_id', $order->astrologer_id)
                                ->where('status', 1)
                                ->first();
                            $detail = $order1
                                ? $order1->account_holder_name . ', ' . $order1->bank_name . ', ' . $order1->ifsc_code
                                : 'N/A';
                            $orderId = isset($order1->id) ? $order1->id : '';
                            $paymentId = isset($order->payment_id) ? $order->payment_id : ''; // data-payment-id="{{ $paymentId }}"
                        @endphp
                        <tr class="bg-white">
                            <td>{{ $loop->iteration }}</td>
                            <td>
                                @php
                                    $avatar = $order->avatar;
                                    $avatarPath = public_path('uploads/astrologer/' . $avatar);
                                @endphp
                                @if ($avatar != null && \File::exists($avatarPath))
                                    <img src="{{ asset('uploads/astrologer/' . ($order->avatar ?? 'avatar.png')) }}"
                                        alt="Image" width="40">
                                @else
                                    - -
                                @endif
                            </td>
                            {{-- @if ($order->avatar)
                                <td style="text-align: center;">
                                    <img src="{{ asset('uploads/astrologer/' . $order->avatar) }}" alt="image"
                                        style="width: 70px; height: 70px; border-radius: 50%; object-fit: cover;">
                                </td>
                            @endif --}}
                            <td>{{ $order->display_name ?? $order->name }}</td>
                            <td style="font-weight: 700;">
                                {{-- @if (request('filter') == 'year')
                                    <h6> Total Amount : {{ $order->total_value }}</h6>
                                    <h6> PG Amount : {{ $order->pg_charge }}</h6>
                                    <h6> TDS Amount : {{ $order->tds_charge }}</h6>
                                    <h5>Pay Amount:{{ $order->value }}</h5>
                                @else
                                    <h6> Total Amount : {{ $order->total_value }}</h6>
                                    <h6> PG Amount : {{ $order->pg_charge }}</h6>
                                    <h6> TDS Amount : {{ $order->tds_charge }}</h6>
                                    <h5>Pay Amount:{{ $order->value ?? 0 }}</h5>
                                @endif --}}
                                @php
                                    $total = $order->total_value;
                                @endphp

                            @if (request('filter') == 'year')
                                <h6> Total Amount : {{ $order->total_value}}</h6>
                                <h6> PG Amount : {{ $total > 0 ? $order->pg_charge : 0 }}</h6>
                                <h6> TDS Amount : {{ $total > 0 ? $order->tds_charge : 0 }}</h6>
                                <h5>Pay Amount: {{ $total > 0 ? $order->value : 0 }}</h5>
                            @else
                                <h6> Total Amount : {{ $order->total_value }}</h6>
                                <h6> PG Amount : {{ $total > 0 ? $order->pg_charge : 0 }}</h6>
                                <h6> TDS Amount : {{ $total > 0 ? $order->tds_charge : 0 }}</h6>
                                <h5>Pay Amount: {{ $total > 0 ? $order->value : 0 }}</h5>
                            @endif

                            </td>
                            <td>{{ $detail }}</td>
                            <td>{{ substr($order->created_at, 0, 10) }}</td>

                            <td>
                                <select name="is_confrim" id="status-{{ $order->astrologer_id ?? 'N/A' }}"
                                    class="form-control status-dropdown {{ $order->is_confrim == '1' ? 'btn-success' : 'btn-default' }}"
                                    data-id="{{ base64_encode($order->astrologer_id) ?? '' }}"
                                    data-pid-value=" {{ $order->payment_id }}"
                                    data-tds-value="{{ $order->tds_charge ?? 0 }}"
                                    data-total-value="{{ $order->total_value ?? 0 }}"
                                    data-pay-value="{{ $order->value ?? 0 }}"
                                    data-pg-value="{{ $order->pg_charge ?? 0 }}"
                                    {{ $order->is_confrim == '1' ? 'disabled' : '' }} style="text-align-last: center;">
                                    <option value="0" {{ $order->is_confrim == '0' ? 'selected' : '' }}>
                                        Unpaid</option>
                                    <option value="1" {{ $order->is_confrim == '1' ? 'selected' : '' }}>
                                        Paid</option>
                                </select>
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
            {{ $withdrawals->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
<script>
    $(document).ready(function() {
        $('.status-dropdown').on('change', function() {
            var astrologerId = atob($(this).data('id'));
            var status = $(this).val();
            var payAmount = $(this).data('pay-value');
            var totalValue = $(this).data('total-value');
            var pId = $(this).data('pid-value');
            var tds = $(this).data('tds-value');
            var pg = $(this).data('pg-value');

            if (status === '1') {
                $.ajax({
                    type: 'POST',
                    url: "{{ route('admin.astrologer-payment-by-admin') }}",
                    data: {
                        astrologerId: astrologerId,
                        type: status,
                        pId: pId,
                        pg: pg,
                        tds: tds,
                        pay_amount: payAmount,
                        total_value: totalValue,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            toastr.success(response.message);
                            setTimeout(() => {
                                location.reload();
                            }, 2000);
                        } else {
                            toastr.error(response.message);
                        }
                    },
                    error: function() {
                        toastr.error('Failed to update status.');
                    }
                });
            } else {
                toastr.error('Invalid status selected.');
            }
        });
    });
</script>

