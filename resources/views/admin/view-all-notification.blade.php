@extends('layouts.admin.master')
@section('content')
    <style>
        .table-container {
            overflow-y: scroll;
            height: 100vh;
        }

        .table-striped {
            width: inherit !important;
            height: auto;
        }

        table td {
            vertical-align: middle;
        }
    </style>

    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-12 col-6">
                <div class="bg-light rounded p-4 table-container">
                    <h6>All Notifications</h6>
                    <div class="table-responsive">
                        <table class="table table-striped" id="astrologer-datatable">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Notification</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($notification as $key => $item)
                                    <tr>
                                        <td>{{ $key + 1 }}</td>
                                        <td>
                                            <a href="{{ $item->url }}" class="dropdown-item"
                                                onclick="markAsSeen(event, {{ $item->id }}, this)">
                                                {{ $item->message }}
                                                <span class="float-right text-muted text-sm">
                                                    {{ date('d-m-Y h:i A', strtotime($item->created_at)) }}
                                                </span>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script>
        $(document).ready(function() {
            $('#astrologer-datatable').DataTable({
                paging: false,
                searching: true,
                ordering: true,
                lengthChange: false,
                pageLength: 10,
            });
        });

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
