<style>
    .table td,
    .table th {
        white-space: nowrap;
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
            <table class="table table-striped" id="totalTime-datatable">
                <thead>
                    <tr>
                        <th>Astrologer ID</th>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Total Online Time</th>
                        <th>Days</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($astrologers as $astrologer)
                        <tr>
                            <td>{{ $astrologer['id'] }}</td>
                            <td>
                                @if ($astrologer['avatar'])
                                    <img src="{{ $astrologer['avatar'] }}" alt="Image" width="40">
                                @else
                                    --
                                @endif
                            </td>
                            <td>{{ $astrologer['name'] }}</td>
                            <td>
                                Call: {{ $formatTime($astrologer['callTime']) }}<br>
                                Chat: {{ $formatTime($astrologer['chatTime']) }}<br>
                                Video: {{ $formatTime($astrologer['videoTime']) }}
                            </td>
                            <td>{{ $formatTime($astrologer['totalTime']) }}</td>
                            <td>{{ $astrologer['date'] }}</td>
                        </tr>
                    @endforeach
                    {{-- @php
                        $grouped = $astrologers->groupBy(function ($item) {
                            return $item->astrologer_id .
                                '_' .
                                \Carbon\Carbon::parse($item->started_at)->format('Y-m-d');
                        });

                        if (!function_exists('formatTime')) {
                            function formatTime($seconds)
                            {
                                $hours = floor($seconds / 3600);
                                $minutes = floor(($seconds % 3600) / 60);
                                $seconds = $seconds % 60;

                                if ($hours > 0) {
                                    return "{$hours} hr {$minutes} min {$seconds} sec";
                                } elseif ($minutes > 0) {
                                    return "{$minutes} min {$seconds} sec";
                                } else {
                                    return "{$seconds} sec";
                                }
                            }
                        }
                    @endphp

                    @foreach ($grouped as $key => $group)
                        @php
                            $first = $group->first();
                            $astrologer = $first;
                            $callTime = $group->where('type', 'call')->sum('total_time');
                            $chatTime = $group->where('type', 'chat')->sum('total_time');
                            $videoTime = $group->where('type', 'video')->sum('total_time');
                            $totalTime = $callTime + $chatTime + $videoTime;
                            $startedAt = $group->pluck('started_at')->first();
                        @endphp

                        <tr>
                            <td>{{ $astrologer->user->id }}</td>
                            <td>
                                @if ($astrologer->user->avatar)
                                    <img src="{{ $astrologer->user->avatar }}" alt="Image" width="40">
                                @else
                                    --
                                @endif
                            </td>
                            <td>{{ $astrologer->user->display_name ?? $astrologer->user->name }}</td>
                            <td>
                                Call: {{ formatTime($callTime) }}<br>
                                Chat: {{ formatTime($chatTime) }}<br>
                                Video: {{ formatTime($videoTime) }}
                            </td>
                            <td>{{ formatTime($totalTime) }}</td>
                            <td>{{ \Carbon\Carbon::parse($startedAt)->format('d-m-Y') }}</td>
                        </tr>
                    @endforeach --}}
                    {{-- @foreach ($astrologers as $key => $astrologer)
                        @php
                            $groupedTimes = $astrologer->onlineTimes->groupBy('days');
                           if (!function_exists('formatTime')) {
                            function formatTime($seconds)
                            {
                                $hours = floor($seconds / 3600);
                                $minutes = floor(($seconds % 3600) / 60);
                                $seconds = $seconds % 60;

                                if ($hours > 0) {
                                    return "{$hours} hr {$minutes} min {$seconds} sec";
                                } elseif ($minutes > 0) {
                                    return "{$minutes} min {$seconds} sec";
                                } else {
                                    return "{$seconds} sec";
                                }
                            }
                        }
                        @endphp
                        @foreach ($groupedTimes as $days => $times)
                            <tr>
                                <td>{{ $astrologer->id }}</td>
                                <td>
                               @if ($astrologer->avatar != null)
                                    <img src="{{$astrologer->avatar ?? 'avatar.png' }}"
                                        alt="Image" width="40">
                                @else
                                    - -
                                @endif

                                </td>
                                <td>{{ $astrologer->display_name ?? $astrologer->name }}</td>

                                @php
                                    $callTime = $times->where('type', 'call')->sum('total_time');
                                    $chatTime = $times->where('type', 'chat')->sum('total_time');
                                    $videoTime = $times->where('type', 'video')->sum('total_time');

                                    $totalTime = $callTime + $chatTime + $videoTime;
                                    if ($totalTime == 0) continue;

                                    $types = $times->pluck('type')->unique()->implode(', ');
                                    $startedAt = $times->pluck('started_at')->first();
                                @endphp

                                                               <td>
                                    Call: {{ formatTime($callTime) }}
                                    <br>
                                    Chat: {{ formatTime($chatTime) }}
                                    <br>
                                    Video: {{ formatTime($videoTime) }}
                                </td>
                                <td>{{ formatTime($totalTime) }}</td>

                                 <td>{{ \Carbon\Carbon::parse($startedAt)->format('d-m-Y') }}</td>
                            </tr>
                        @endforeach
                    @endforeach --}}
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
