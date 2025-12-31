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


@if ($penalty && $penalty->isNotEmpty() && count($penalty) > 0)

    <div class="example">
        <div class="table-responsive">
            <table class="table table-striped" id="penalty-datatable">
                <thead>
                    <tr>
                        <th> Sr. No</th>
                        <th>Image</th>
                        <th>Astrologer Name</th>
                        <th>Amount</th>
                        <th>Remark</th>
                        <th>Created At</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($penalty as $list)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>
                            @php
                                $avatar = $list->avatar;
                                $avatarPath = public_path('uploads/astrologer/' . $avatar);
                            @endphp
                            @if ($avatar != null && \File::exists($avatarPath))
                                <img src="{{ asset('uploads/astrologer/' . ($list->avatar ?? 'avatar.png')) }}"
                                    alt="Image" width="40">
                            @else
                                - -
                            @endif
                        </td>
                        <td>{{$list->display_name  ?? $list->name}}</td>
                        <td>{{$list->value ?? ""}}</td>
                        <td>{{ $list->remark?? ""}}</td>
                        <td>{{ $list->created_at?? ""}}</td>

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
            {{ $penalty->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>


