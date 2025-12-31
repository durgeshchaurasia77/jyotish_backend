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


@if ($call && $call->isNotEmpty() && count($call) > 0)
    {{-- @php
        // Fetch user info once and cache it for efficiency
        $userInfos = DB::table('wallets')
            ->join('users', 'wallets.user_id', '=', 'users.id')
            ->whereIn('wallets.user_id', $call->pluck('user_id')->toArray())
            ->select('users.name', 'users.avatar', 'wallets.user_id')
            ->get()
            ->keyBy('user_id');
    @endphp --}}
    <div class="example">
        <div class="table-responsive">
            <table class="table table-striped" id="call-datatable">
                <thead>
                    <tr>
                        <th> Sr. No</th>
                        <th>Communication ID</th>
                        <th>Customer ID (User Info Id)</th>
                        <th>UserName</th>
                        <th>Type</th>
                        <th>Astrologer</th>
                        <th>Call Rate</th>
                        <th>Call Time</th>
                        <th>Total Min</th>
                        <th>Deduction</th>
                        <th>Call Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($call as $cal)
                    @php // Get the user info for the current communication
                    $user_info = DB::table('users') ->where('id', $cal->user_id) ->select( 'id','name', 'mobile', 'avatar') ->first();
                    // Get the astrologer info for the current communication
                     $astrologer_info = DB::table('users') ->where('id', $cal->c_astrologer_id) ->select('name as astrologer_name', 'display_name','mobile', 'avatar') ->first();
                    @endphp
                    <tr class="bg-white">
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $cal->communication_id ?? '' }}</td>
                        <td>{{ $cal->user_id }} ({{ $cal->id }})</td>
                      <td>{{ ($cal->first_name ?? '') . ' ' . ($cal->last_name ?? '') }}</td>
                        <td>{{ $cal->communication_type ?? '' }}</td>
                        <td>({{$cal->c_astrologer_id}}) {{ $astrologer_info ? $astrologer_info->display_name ??"" :  $astrologer_info->astrologer_name ?? "" }}</td>
                        <td>
                            @if($cal->duration_time > 0) {{ number_format($cal->total_price / $cal->duration_time, 2) }} @else 0.00 @endif
                        </td>
                        <td>{{ $cal->start_time ?? '' }}</td>
                        <td>{{ $cal->duration_time ?? '' }}</td>
                        <td>{{ $cal->total_price ?? '' }}</td>

                         <td>
                            @if ($cal->communication_order_count == 0)
                                Pending
                            @elseif ($cal->communication_order_count == 1)
                                Complete
                            @else
                                Ongoing
                            @endif
                        </td>
                        {{-- <td>{{ $cal->communication_order_count ? 'Complete' : 'Pending' }}</td>S --}}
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
            {{ $call->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>


