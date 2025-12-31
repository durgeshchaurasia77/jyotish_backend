@extends('layouts.admin.master')
@section('content')
    <style>
        table td {
            vertical-align: middle;
        }

        body {
            font-family: Arial, sans-serif;
        }

        #city-datatable {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 14px;
        }

        #city-datatable th,
        #city-datatable td {
            border: 1px solid #000;
            padding: 8px 10px;
            text-align: left;
        }

        #city-datatable img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 50%;
        }

        @media screen and (max-width: 768px) {
            #city-datatable {
                font-size: 12px;
            }

            #city-datatable th,
            #city-datatable td {
                padding: 6px 8px;
            }

            #city-datatable img {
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
    <div class="loader-overlay" id="loader">
        <div class="spinner"></div>
    </div>
    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-12 col-6">
                <div class=" bg-light rounded p-4   table-container">
                    <a class="btn btn-danger deleteSelected">Delete Selected</a>
                    <div id="pagination-controls" class="mb-3">
                        <select id="page-dropdown" class="form">
                        </select>
                    </div>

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
                            </select>
                        </div>
                        <div class="col-md-4">
                            <input type="text" id="search" class="form-control" placeholder="Search by name"
                                value="{{ request('search') }}">
                        </div>


                    </div>


                    <div id="city-table-wrapper">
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
    <div id="pdf-wrapper" style="display: none;"></div>
@endsection

@push('script')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.0/xlsx.full.min.js"></script>

    <script>
        $(document).ready(function() {

          


            $(document).on('click', '.deleteBtn', function() {

                var _this = $(this);
                // var result=confirm("Are You Sure You Want to Delete?");
                var id = $(this).data('id');
                var table = 'communications';
                swal({
                        // icon: "warning",
                        type: "warning",
                        title: "Are You Sure You Want to Delete?",
                        text: "",
                        dangerMode: true,
                        showCancelButton: true,
                        confirmButtonColor: "#007358",
                        confirmButtonText: "YES",
                        cancelButtonText: "CANCEL",
                        closeOnConfirm: false,
                        closeOnCancel: false
                    },
                    function(e) {
                        if (e == true) {
                            _this.addClass('disabled-link');
                            $.ajax({
                                type: "POST",
                                dataType: "json",
                                url: "{{ route('admin.wait-delete-action') }}",
                                data: {
                                    "_token": "{{ csrf_token() }}",
                                    'id': id,
                                    'table_name': table
                                },
                                success: function(data) {
                                    console.log(data);
                                    window.setTimeout(function() {
                                        _this.removeClass('disabled-link');
                                    }, 2000);

                                    toastr.success(data.message);

                                    if (data.code == 200) {
                                        window.setTimeout(function() {
                                            window.location.reload();
                                        }, 2000);
                                    }
                                },
                                error: function(response) {
                                    console.log(response);
                                }
                            });
                            swal.close();
                        } else {
                            swal.close();
                        }
                    }
                );
            });

        });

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

        // Function to fetch city data
        function fetchcity(page = 1) {
            currentPage = page;
            let perPage = document.getElementById('recordsPerPage').value || 15;
            const search = $('#search').val();

            $.ajax({
                url: "{{ route('admin.wait-list-delete') }}?page=" + page + "&per_page=" + perPage,
                type: 'GET',
                data: {
                    search: search,
                },
                success: function(response) {
                    $('#city-table-wrapper').html(response.html);
                    populatePageDropdown(response); // Pass response to populate the dropdown
                    hideLoader();
                },
                error: function() {
                    $('#city-table-wrapper').html('<div class="text-danger">Failed to load data</div>');
                    hideLoader();
                }
            });
        }

        // Populate the page dropdown with page numbers
        function populatePageDropdown(response) {
            const wrapper = $('<div>').html(response.html);
            const pageLinks = wrapper.find('.pagination a');
            const totalPages = pageLinks.length > 0 ?
                Math.max(...pageLinks.map(function() {
                    const page = new URLSearchParams($(this).attr('href').split('?')[1]).get('page');
                    return parseInt(page) || 1;
                }).get()) :
                1;

            const dropdown = $('#page-dropdown');
            dropdown.empty(); // Clear the existing dropdown options

            if (totalPages > 1) {
                dropdown.show(); // Show dropdown if there are multiple pages
                for (let i = 1; i <= totalPages; i++) {
                    dropdown.append(
                        `<option value="${i}" ${i == currentPage ? 'selected' : ''}>${i}</option>`
                    );
                }
            } else {
                dropdown.hide(); // Hide dropdown if there is only one page
            }
        }

        // Dropdown change for records per page
        document.getElementById('recordsPerPage').addEventListener('change', function() {
            showLoader();
            fetchcity(1); // Reload city data with first page when per page value changes
        });

        $('#search').on('input', function() {
            clearTimeout(searchTimeout);

            if ($(this).val().trim() == '') {
                showLoader(); // Show loader only when search is empty
            }
            searchTimeout = setTimeout(() => {
                fetchcity(1);
            }, 800);
        });

        // Page dropdown change
        $('#page-dropdown').on('change', function() {
            const selectedPage = $(this).val();
            showLoader();
            fetchcity(selectedPage); // Reload data for the selected page from dropdown
        });

        // Pagination links click
        $(document).on('click', '.pagination a', function(e) {
            e.preventDefault();
            const page = new URLSearchParams($(this).attr('href').split('?')[1]).get('page');
            if (page) {
                showLoader();
                fetchcity(page); // Reload data for the clicked page
            }
        });

        // Initial load
        $(document).ready(function() {
            fetchcity(); // Fetch the initial set of city data
        });
    </script>
@endpush
