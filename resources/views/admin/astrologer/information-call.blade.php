@extends('layouts.admin.master')
@section('content')
    <style>
        .container {
            max-width: 1170px;
            margin: auto;
        }

        .image1 img {
            background-position: center;
            /* object-fit: cover; */
            max-height: 200px;
            margin: 0px auto;
            display: table;
            width: 100%;
        }

        img {
            max-width: 100%;
        }

        .inbox_people {
            background: #f8f8f8 none repeat scroll 0 0;
            float: left;
            overflow: hidden;
            width: 40%;
            border-right: 1px solid #c4c4c4;
        }

        .inbox_msg {
            border: 1px solid #c4c4c4;
            clear: both;
            overflow: hidden;
        }

        .top_spac {
            margin: 20px 0 0;
        }


        .recent_heading {
            float: left;
            width: 40%;
        }

        .srch_bar {
            display: inline-block;
            text-align: right;
            width: 60%;
        }

        .headind_srch {
            padding: 10px 29px 10px 20px;
            overflow: hidden;
            border-bottom: 1px solid #c4c4c4;
        }

        .recent_heading h4 {
            color: #05728f;
            font-size: 21px;
            margin: auto;
        }

        .srch_bar input {
            border: 1px solid #cdcdcd;
            border-width: 0 0 1px 0;
            width: 80%;
            padding: 2px 0 4px 6px;
            background: none;
        }

        .srch_bar .input-group-addon button {
            background: rgba(0, 0, 0, 0) none repeat scroll 0 0;
            border: medium none;
            padding: 0;
            color: #707070;
            font-size: 18px;
        }

        .srch_bar .input-group-addon {
            margin: 0 0 0 -27px;
        }

        .chat_ib h5 {
            font-size: 15px;
            color: #464646;
            margin: 0 0 8px 0;
        }

        .chat_ib h5 span {
            font-size: 13px;
            float: right;
        }

        .chat_ib p {
            font-size: 14px;
            color: #989898;
            margin: auto
        }

        .chat_img {
            float: left;
            width: 11%;
        }

        .chat_ib {
            float: left;
            padding: 0 0 0 15px;
            width: 88%;
        }

        .chat_people {
            overflow: hidden;
            clear: both;
        }

        .chat_list {
            border-bottom: 1px solid #c4c4c4;
            margin: 0;
            padding: 18px 16px 10px;
        }

        .inbox_chat {
            height: 550px;
            overflow-y: scroll;
        }

        .active_chat {
            background: #ebebeb;
        }

        .incoming_msg_img {
            display: inline-block;
            width: 6%;
        }

        .received_msg {
            display: inline-block;
            padding: 0 0 0 10px;
            vertical-align: top;
            width: 100%;
        }

        .chat-Name2 {
            font-size: 14px;
            color: #3c92dc;
        }


        .received_withd_msg p {
            background: #cb81d0 none repeat scroll 0 0;
            border-radius: 3px;
            color: rgb(255, 255, 255);
            font-size: 14px;
            margin: 0;
            padding: 5px 10px 5px 12px;
            width: 100%;
        }

        .rep2 {
            font-size: 14px;
            color: #cb81d0;
        }

        .time_date {
            color: #747474;
            display: block;
            font-size: 10px;
            margin: 4px 0 0;
        }

        .received_withd_msg {
            width: 47%;
        }

        .mesgs {
            float: left;
            padding: 30px 15px 0 25px;
            width: 100%;
        }

        .sent_msg p {
            /* background: #05728f none repeat scroll 0 0; */
            border-radius: 3px;
            font-size: 14px;
            margin: 0;
            /* color: #fff; */
            padding: 5px 10px 5px 12px;
            width: 100%;
        }

        .outgoing_msg {
            overflow: hidden;
            margin: 26px 0 26px;
            display: flex;
            justify-content: end;
            overflow: hidden;
            margin: 26px 0 26px;
            padding: 0 0 0 10px;

        }

        .sent_msg {
            float: right;
            width: 46%;
        }

        .input_msg_write input {
            background: rgba(0, 0, 0, 0) none repeat scroll 0 0;
            border: medium none;
            color: #4c4c4c;
            font-size: 15px;
            min-height: 48px;
            width: 100%;
        }

        .type_msg {
            border-top: 1px solid #c4c4c4;
            position: relative;
        }

        .msg_send_btn {
            background: #05728f none repeat scroll 0 0;
            border: medium none;
            border-radius: 50%;
            color: #fff;
            cursor: pointer;
            font-size: 17px;
            height: 33px;
            position: absolute;
            right: 0;
            top: 11px;
            width: 33px;
        }

        .messaging {
            padding: 0 0 50px 0;
        }

        .msg_history {
            height: 516px;
            overflow-y: auto;
            overflow-x: hidden;
        }

        .sent_msg.reply1 {
            float: left !important;
            width: 100% !important;


        }

        .reply {
            display: -webkit-inline-box;
            width: 100%;
        }

        .reply_img12 {
            width: 5%;
            margin-left: 10px;

        }

        .incoming_msg {
            display: flex;
        }

        .received_msg.reply-outgoing {
            display: flex !important;
            justify-content: right !important;
            /* align-items: center; */
            position: relative;
            left: -7%;
            margin-bottom: 9px;
        }

        .reply_img123 {
            width: 6%;
            margin-right: 10px;
        }

        .reply-incoming {
            display: flex;
        }

        .reply_img12 {
            width: 5%;
            /* height: 14px; */
            margin-left: 10px;
        }

        .reply_img12 img {
            border-radius: 50%;
            /* margin-top: -63px; */
            /* position: relative; */
            /* top: -10px; */
        }

        .revert-mdg p {
            background-color: #3c92dc;
            color: #ffff;
        }

        .rep2-img1 {
            background-color: #f8d8d8;
        }

        .text-rep p {
            background-color: #f8d8d8;
            border-radius: 0;
        }

        .rep2-img1 img {
            width: 100px !important;
            height: 80px !important;
        }

        .rep2-img2 img {
            width: 100px !important;
            height: 80px !important;
        }

        .rep2-img2 {
            background-color: #ddd6d6;
        }

        p.rep_sec {
            background-color: #ddd6d6;
        }
    </style>
    <style>
        table td {
            vertical-align: middle;
        }

        body {
            font-family: Arial, sans-serif;
        }

        #chat-datatable {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 14px;
        }

        #chat-datatable th,
        #chat-datatable td {
            border: 1px solid #000;
            padding: 8px 10px;
            text-align: left;
        }

        #chat-datatable img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 50%;
        }

        @media screen and (max-width: 768px) {
            #chat-datatable {
                font-size: 12px;
            }

            #chat-datatable th,
            #chat-datatable td {
                padding: 6px 8px;
            }

            #chat-datatable img {
                width: 40px;
                height: 40px;
            }
        }

        button {
            margin-bottom: 10px;
        }
    </style>
    <style>
        .loader-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(211, 210, 210, 0.5);
            backdrop-filter: blur(5px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            display: none;
        }

        .spinner {
            border: 8px solid #f3f3f3;
            border-top: 8px solid #3498db;
            border-radius: 50%;
            width: 60px;
            height: 60px;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        @media print {
            .print-hide {
                display: none !important;
            }

            select {
                appearance: none;
                border: none;
                background: none;
                font-size: inherit;
                font-family: inherit;
            }
        }
    </style>
    <div class="loader-overlay" id="loader">
        <div class="spinner"></div>
    </div>
    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-12 col-6">
                <div class=" bg-light rounded p-4   table-container">
                    <h6>Chat History</h6>
                    <div id="pagination-controls" class="mb-3">
                        <select id="page-dropdown" class="form">
                        </select>
                    </div>
                    <form id="dateFilterForm" method="GET" action="{{ route('admin.chat-history') }}" class="mb-3">
                        <div class="row">
                            <div class="col-md-4">
                                <label for="start_date" class="form-label">Start Date</label>
                                <input type="date" id="start_date" name="start_date" class="form-control "
                                    value="{{ request('start_date') }}">
                            </div>
                            <div class="col-md-4">
                                <label for="end_date" class="form-label">End Date</label>
                                <input type="date" id="end_date" name="end_date" class="form-control "
                                    value="{{ request('end_date') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label d-block">Quick Filters</label>
                                <button type="button" class="btn btn-info btn-sm" id="yesterdayFilter">Yesterday</button>
                                <button type="button" class="btn btn-primary btn-sm" id="todayFilter">Today</button>
                                <button type="button" class="btn btn-secondary btn-sm" id="clearFilter">Clear</button>
                                <!-- <button type="button" class="btn btn-secondary btn-sm" id="tomorrowFilter">Tomorrow</button> -->
                            </div>
                            {{-- <div class="col-md-3 align-self-end">
                                <button type="submit" class="btn btn-success">ApplyFilter</button>
                            </div> --}}
                        </div>
                    </form>



                    <div class="row mb-3">
                        <div class="col-md-3">
                            <select id="recordsPerPage" class="form-select form-select">
                                <option value="" {{ request()->get('per_page') == 15 ? 'selected' : '' }}>Select
                                    Records</option>
                                <option value="50" {{ request()->get('per_page') == 50 ? 'selected' : '' }}>50</option>
                                <option value="100" {{ request()->get('per_page') == 100 ? 'selected' : '' }}>100
                                </option>
                                <option value="500" {{ request()->get('per_page') == 500 ? 'selected' : '' }}>500
                                </option>
                                {{-- <option value="1000" {{ request()->get('per_page') == 1000 ? 'selected' : '' }}>1000
                                </option> --}}
                                {{-- <option value="all" {{ request()->get('per_page') == 'all' ? 'selected' : '' }}>All
                                </option> --}}
                            </select>
                        </div>
                        <div class="col-md-4">
                            <input type="text" id="search" class="form-control" placeholder="Search by name"
                                value="{{ request('search') }}">
                        </div>
                        <div class="col-md-4 text-end">
                            <button class="btn btn-success" id="exlBTN" onclick="exportToExcel()">📊 Excel</button>
                            <button class="btn btn-danger" id="pdfBTN" onclick="showLoader()">📄 PDF</button>
                            <button class="btn btn-primary" id="prtBTN" onclick="printTable()">🖨️ Print</button>
                        </div>

                    </div>


                    <div id="chat-table-wrapper">
                        <div class="text-center p-4">
                            <div class="spinner-border text-primary" role="status">
                                <span class="sr-only">Loading...</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
    <div class="modal" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
        aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    Chat
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="rep_data">
                </div>
            </div>
        </div>
    </div>
    <div id="pdf-wrapper" style="display: none;"></div>
@endsection

@push('script')
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        function showLoader() {
            const loader = document.getElementById('loader');
            loader.style.display = 'flex';
        }

        function hideLoader() {
            const loader = document.getElementById('loader');
            loader.style.display = 'none';
        }

        let currentPage = 1;
        let searchTimeout;

        function fetchchat(page = 1) {
            currentPage = page;
            const perPage = document.getElementById('recordsPerPage').value || 15;
            const search = $('#search').val();
            const start_date = $('#start_date').val();
            const end_date = $('#end_date').val();

            const data = {
                search: search,
                per_page: perPage,
                start_date: start_date,
                end_date: end_date
            };

            $.ajax({
                url: "{{ route('admin.information-call', ['id' => request('id')]) }}?page=" + page,
                type: 'GET',
                data: data,
                success: function(response) {
                    $('#chat-table-wrapper').html(response.html);

                    const wrapper = $('<div>').html(response.html);
                    const pageLinks = wrapper.find('.pagination a');
                    const totalPages = Math.max(...pageLinks.map(function() {
                        const urlParams = new URLSearchParams($(this).attr('href').split('?')[1]);
                        const page = urlParams.get('page');
                        return parseInt(page) || 1;
                    }).get(), 1); // default to 1 if empty

                    const dropdown = $('#page-dropdown');
                    dropdown.empty();

                    if (totalPages > 1) {
                        dropdown.show();
                        for (let i = 1; i <= totalPages; i++) {
                            dropdown.append(
                                `<option value="${i}" ${i == currentPage ? 'selected' : ''}>${i}</option>`
                            );
                        }
                    } else {
                        dropdown.hide();
                    }

                    hideLoader();
                },
                error: function() {
                    $('#chat-table-wrapper').html('<div class="text-danger">Failed to load data</div>');
                    hideLoader();
                }
            });
        }

        document.getElementById('recordsPerPage').addEventListener('change', function() {
            showLoader();
            fetchchat(1);
        });


        $('#search').on('input', function() {
            clearTimeout(searchTimeout);

            if ($(this).val().trim() == '') {
                showLoader(); // Show loader only when search is empty
            }
            searchTimeout = setTimeout(() => {
                fetchchat(1);
            }, 800);
        });

        $('#page-dropdown').on('change', function() {
            const selectedPage = $(this).val();
            showLoader();
            fetchchat(selectedPage);
        });

        $(document).on('click', '.pagination a', function(e) {
            e.preventDefault();
            const page = new URLSearchParams($(this).attr('href').split('?')[1]).get('page');
            if (page) {
                showLoader();
                fetchchat(page);
            }
        });

        $(document).ready(function() {
            fetchchat();
        });

        document.addEventListener('DOMContentLoaded', function() {
            flatpickr('.datepicker', {
                dateFormat: 'Y-m-d'
            });

            const startDateInput = document.getElementById('start_date');
            const endDateInput = document.getElementById('end_date');

            function triggerDateFilter(start, end) {
                startDateInput.value = start;
                endDateInput.value = end;
                fetchchat(1);
            }

            document.getElementById('todayFilter').addEventListener('click', function() {
                const today = new Date().toISOString().split('T')[0];
                showLoader();
                triggerDateFilter(today, today);
            });

            document.getElementById('yesterdayFilter').addEventListener('click', function() {
                const yesterday = new Date();
                yesterday.setDate(yesterday.getDate() - 1);
                const yStr = yesterday.toISOString().split('T')[0];
                showLoader();
                triggerDateFilter(yStr, yStr);
            });

            document.getElementById('clearFilter').addEventListener('click', function() {
                showLoader();
                triggerDateFilter('', '');
            });

            startDateInput.addEventListener('change', function() {
                if (endDateInput.value && new Date(endDateInput.value) < new Date(startDateInput.value)) {
                    endDateInput.value = startDateInput.value;
                }

                if (startDateInput.value && endDateInput.value) {
                    showLoader();
                    fetchchat(1);
                }
            });

            endDateInput.addEventListener('change', function() {
                if (!startDateInput.value) {
                    toastr.error('Please enter your start date first');
                    endDateInput.value = '';
                    return;
                }

                if (new Date(endDateInput.value) < new Date(startDateInput.value)) {
                    toastr.error('End date cannot be earlier than start date');
                    endDateInput.value = startDateInput.value;
                    return;
                }

                if (startDateInput.value && endDateInput.value) {
                    showLoader();
                    fetchchat(1);
                }
            });
        });

        $(document).on('click', '.editBtn', function() {
            const id = $(this).data('id');
            showLoader();
            $.ajax({
                url: "{{ route('admin.showMessage') }}",
                type: 'GET',
                data: {
                    id
                },
                success: function(data) {
                    $('#id1').val(data.id);
                    $('#rep_data').replaceWith(data);
                    $('#staticBackdrop').modal('show');
                    hideLoader();
                },
                error: hideLoader
            });
        });
    </script>
@endpush
