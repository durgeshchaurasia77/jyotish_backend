<!-- Navbar Start -->
<nav class="navbar navbar-expand bg-light navbar-light sticky-top px-4 py-0">
    <a href="index.html" class="navbar-brand d-flex d-lg-none me-4">
        <h2 class="text-primary mb-0"><i class="fa fa-hashtag"></i></h2>
    </a>
    <a href="#" class="sidebar-toggler flex-shrink-0">
        <i class="fa fa-bars"></i>
    </a>
    @php
        $notification = App\Models\Notification::where('is_seen', 0)->OrderBy('id', 'desc')->get()->take(3);
        $notification2 = App\Models\Notification::where('is_seen', 0)->OrderBy('id', 'desc')->count();
    @endphp
    <div class="navbar-nav align-items-center ms-auto">

        <div class="nav-item dropdown">
            <i class="fa-solid fa-bell" style="cursor: pointer;" id="notificationBell" data-bs-toggle="dropdown"
                aria-expanded="false"> <span class="badge bg-secondary">{{ $notification2 }}</span></i>
            <div class="dropdown-menu dropdown-menu-end bg-light border-0 rounded-0 rounded-bottom m-0">
                @if ($notification->isEmpty())
                    <span class="dropdown-item text-muted">No new notifications</span>
                @else
                    @foreach ($notification as $item)
                        <a href="{{ $item->url }}" class="dropdown-item"
                            onclick="markAsSeen(event, {{ $item->id }}, this)">
                            {{ $item->message }}
                            <span class="float-right text-muted text-sm">
                                {{ date('d-m-Y h:i A', strtotime($item->created_at)) }}
                            </span>
                        </a>
                    @endforeach
                    <a href="{{ route('admin.view-notification') }}" class="dropdown-item text-primary">
                        View all Notifications
                    </a>
                @endif
            </div>


        </div>

        <div class="nav-item dropdown">
            <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                <img class="rounded-circle me-lg-2" src="{{ asset('assets/img/user.jpg') }}" alt=""
                    style="width: 40px; height: 40px;">
                <span class="d-none d-lg-inline-flex">{{ Auth::user()->display_name ?? Auth::user()->name }}</span>
            </a>
            <div class="dropdown-menu dropdown-menu-end bg-light border-0 rounded-0 rounded-bottom m-0">
                <a href="#" class="dropdown-item">My Profile</a>
                <a href="{{ route('admin.logout') }}" class="dropdown-item">Log Out</a>
            </div>
        </div>
    </div>
</nav>
<!-- Navbar End -->
<style>
    span.badge.bg-secondary {
        background-color: #ff0000 !important;
        color: #fff !important;
        width: 20px;
        height: 20px;
        display: flex;
        justify-content: center;
        align-items: center;
        font-size: 12px !important;
        border-radius: 50%;
        position: relative;
        margin-top: -34px;
        left: 10px;
        /* top: -27%; */
    }

    select#page-dropdown {
        background: #e9ecef;
        padding: 6px;
        border-radius: 4px;
        border-color: #dedede;
        color: #787878;
        font-size: 14px;
    }

    div#pagination-controls {
        display: flex;
        justify-content: end;
    }
</style>

@push('script')
    <script>
        function markAsSeen(event, notificationId, link) {
            event.preventDefault(); // Prevent default link behavior
            $.ajax({
                type: 'POST',
                url: "{{ route('admin.update-seen-notification') }}",
                data: {
                    _token: "{{ csrf_token() }}",
                    id: notificationId,
                },
                success: function(response) {
                    if (response.success == true) {
                        toastr.success(response.message);
                        window.location.href = response
                            .redirect_url; // Adjust to your redirect path
                    } else {
                        // Display validation errors
                        toastr.error(response.message);
                    }
                },
                error: function(response) {
                    console.error("Error:", response);
                    toastr.error("An error occurred while marking the notification as seen.");
                }
            });
        }
    </script>
@endpush
