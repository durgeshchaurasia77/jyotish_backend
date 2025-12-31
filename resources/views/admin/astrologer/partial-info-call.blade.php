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


@if ($information && $information->isNotEmpty() && count($information) > 0)
    <div class="example">
        <div class="table-responsive">
            <table class="table table-striped" id="chat-datatable">
                @foreach ($information as $index => $info)
                    <tr>
                        <td >
                            <a href="javascript:void(0)" data-id="{{ base64_encode($info->info_id) }}" data-bs-toggle="modal" data-bs-target="#staticBackdrop"
                                class="editBtn ml-2">
                                <img class="mt-2" src="{{ url('uploads/astrologer/avatar.png') }}" width="45px"
                                    height="40px" alt="img">
                                @if ($info == null)
                                    {{ 'Deleted' }}
                                @else
                                    {{ $info->display_name ?? $info->name }}
                                    {{-- {{ $as->first_name ?? ""  }} {{$as->last_name ?? ""}} --}}
                                @endif
                                <p style="color:black">
                                    {!! $info->latestMessage->body ?? '<i class="fa fa-image text-primary"> Photo</i>' !!}
                                </p>
                                <p class="" style="color:rgb(49, 186, 240); float: inline-end;">
                                    {{ $info->latestMessage->created_at ?? '' }}
                                </p>
                            </a>
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>

    </div>
@else
    <div class="text-center text-danger">No data found</div>
@endif
<div class="mt-3">
    @if ($paginate)
        <div class="pagination-wrapper">
            {{ $information->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
