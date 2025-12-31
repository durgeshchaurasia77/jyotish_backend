@extends('layouts.admin.master')
@section('content')
    <style>
        .btn.btn-sm.btn-outline-light.ms-3 {
            display: none;
        }

        div.dataTables_wrapper div.dataTables_filter label {
            padding: 6px;
        }

        .badge {
            color: #212529 !important;
            font-weight: 500 !important;
            font-size: 13px !important;
        }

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
            /* Vertical alignment */
        }
    </style>
    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-12 col-6">
                <div class="bg-light rounded  p-4 table-container">
                    @can('view slider astrologer category')
                        <a href="{{ route('admin.slider-category') }}" class="btn btn-primary">Sliders Astrologer Category</a>
                    @endcan
                    @can('view slider astrologer product')
                        <a href="{{ route('admin.slider-remedy') }}" class="btn btn-primary">Sliders Astrologer Remedy</a>
                    @endcan
                </div>

            </div>
        </div>
    </div>
@endsection
