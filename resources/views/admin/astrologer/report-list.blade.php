<style>
    .table td, .table th {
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

@if ($report->count())
    <div class="example">
        <div class="table-responsive">
            <table class="table table-striped" id="report-datatable">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Total Count</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report as $user)
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; justify-content: space-between; width: 100%;">
                                    <div style="display: flex; align-items: center;">
                                         @if ($user->avatar != null)
                                            <img src="{{ $user->avatar }}" alt="Avatar" width="40" height="40"
                                                style="border-radius: 50%; object-fit: cover; margin-right: 10px;">
                                        @else
                                            --
                                        @endif
                                        {{-- @php
                                            $imagePath = public_path('uploads/astrologer/' . $user->avatar);
                                            $user->avatar_url = File::exists($imagePath) && $user->avatar
                                                ? asset('uploads/astrologer/' . $user->avatar)
                                                : asset('uploads/astrologer/avatar.png');
                                        @endphp

                                        <img src="{{ $user->avatar_url  }}" alt="Avatar" width="40" height="40"
                                             style="border-radius: 50%; object-fit: cover; margin-right: 10px;"> --}}
                                        <span>{{ $user->display_name ?? $user->name }}</span>
                                    </div>
                                    <div style="font-size: 12px; color: #666;">
                                        {{ optional($user->latestCommunication)->created_at
                                            ? \Carbon\Carbon::parse($user->latestCommunication->created_at)->format('d M Y, h:i A')
                                            : 'N/A' }}
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @php $encodedId = base64_encode($user->id); @endphp
                                    <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover" title="Chat"
                                       href="{{ url('/admin/call-chat-video/information', ['id' => $encodedId]) }}">
                                        <i class="fas fa-message text-primary"></i>
                                        <span class="badge bg-secondary">{{ $user->chatCount }}</span>
                                    </a>

                                    <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover" title="Call"
                                       href="{{ url('/admin/call-chat-video/information', ['id' => $encodedId]) }}">
                                        <i class="fas fa-phone text-primary"></i>
                                        <span class="badge bg-secondary">{{ $user->callCount }}</span>
                                    </a>

                                    <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover" title="Video"
                                       href="{{ url('/admin/call-chat-video/information', ['id' => $encodedId]) }}">
                                        <i class="fas fa-video text-primary"></i>
                                        <span class="badge bg-secondary">{{ $user->videoCount }}</span>
                                    </a>
                                </div>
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
    <div class="mt-3">
        <div class="pagination-wrapper">
            {{ $report->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endif
