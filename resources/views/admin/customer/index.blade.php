@extends('layouts.admin.master')

@section('content')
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
    </style>
    <style>
        .btn.btn-sm.btn-outline-light.ms-3 {
            display: none;
        }

        div.dataTables_wrapper div.dataTables_filter label {
            padding: 6px;
        }

        img.mt-2 {
            border-radius: 50%;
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
        }

        body {
            font-family: Arial, sans-serif;
        }

        #customer-datatable {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 14px;
        }

        #customer-datatable th,
        #customer-datatable td {
            border: 1px solid #000;
            padding: 8px 10px;
            text-align: left;
        }

        #customer-datatable img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 50%;
        }

        @media screen and (max-width: 768px) {
            #customer-datatable {
                font-size: 12px;
            }

            #customer-datatable th,
            #customer-datatable td {
                padding: 6px 8px;
            }

            #customer-datatable img {
                width: 40px;
                height: 40px;
            }
        }

        button {
            margin-bottom: 10px;
        }
    </style>

    <div class="loader-overlay" id="loader">
        <div class="spinner"></div>
    </div>
    <div class="container-fluid pt-4 px-4">

        <div class="row g-4">
            <div class="col-12 col-6">
                <div class="bg-light rounded p-4 table-container">
                    @can('create customer')
                        <a href="{{ route('admin.customer.create') }}" class="btn btn-primary">Add customer</a>
                    @endcan
                    <a class="btn btn-danger deleteSelected">Delete Selected</a>


                    <div id="pagination-controls" class="mb-3">
                        <select id="page-dropdown">
                            <option value="" disabled selected>Select Page</option>
                        </select>

                    </div>

                    <div class="row mb-3">
                        <div class="col-md-2">
                            <select id="recordsPerPage" class="form-select form-select">
                                <option value="" {{ request()->get('per_page') == 50 ? 'selected' : '' }}>Select
                                    Records</option>
                                <option value="50" {{ request()->get('per_page') == 50 ? 'selected' : '' }}>50</option>
                                <option value="100" {{ request()->get('per_page') == 100 ? 'selected' : '' }}>100
                                </option>
                                <option value="500" {{ request()->get('per_page') == 500 ? 'selected' : '' }}>500
                                </option>
                                {{-- <option value="750" {{ request()->get('per_page') == 750 ? 'selected' : '' }}>750
                                </option> --}}
                                {{-- <option value="all" {{ request()->get('per_page') == 'all' ? 'selected' : '' }}>All
                                </option> --}}
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select id="statusFilter" class="form-select form-select">
                                <option value="">All Status</option>
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <input type="text" id="search" class="form-control" placeholder="Search by name or mobile"
                                value="{{ request('search') }}">
                        </div>
                        <div class="col-md-4 text-end">
                            <button class="btn btn-success" id="exlBTN" onclick="exportToExcel()">📊 Excel</button>
                            <button class="btn btn-danger" id="pdfBTN" onclick="showLoader()">📄 PDF</button>
                            <button class="btn btn-primary" id="prtBTN" onclick="printTable()">🖨️ Print</button>
                        </div>

                    </div>


                    <div id="customer-table-wrapper">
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
        function showLoader() {
            const loader = document.getElementById('loader');
            loader.style.display = 'flex';
        }

        function hideLoader() {
            const loader = document.getElementById('loader');
            loader.style.display = 'none';
        }

        function removeColumns(element, columnsToRemove) {
            columnsToRemove.sort((a, b) => b - a);
            const headers = element.querySelectorAll('thead th');
            const rows = element.querySelectorAll('tbody tr');
            columnsToRemove.forEach(index => {
                if (headers[index]) headers[index].remove();
                rows.forEach(row => {
                    if (row.children[index]) row.children[index].remove();
                });
            });
        }


        const $btn = $('#pdfBTN');
        const originalHtml = $btn.html();

        $btn.on('click', async function() {
            showLoader();
            $btn.prop('disabled', true).html('Generating...');

            const chunkSize = ($('#recordsPerPage').val() < 100) ? 50 : $('#recordsPerPage').val();
            const clone = $('#customer-datatable')[0].cloneNode(true);

            // Replace <select> with selected text
            const selects = clone.querySelectorAll("select");
            selects.forEach(select => {
                const selectedText = select.options[select.selectedIndex]?.text || '';
                const textNode = document.createTextNode(selectedText);
                select.parentNode.replaceChild(textNode, select);
            });


            // Remove unwanted columns by index
            removeColumns(clone, [0, 8]);

            const $clonedTable = $(clone);
            const chunks = splitTableRows($clonedTable, chunkSize);
            await generatePDFfromChunks(chunks);

            $btn.prop('disabled', false).html(originalHtml);
            hideLoader();
        });

        function splitTableRows($table, chunkSize) {
            const headers = $table.find('thead').html();
            const rows = $table.find('tbody tr');
            const chunks = [];

            const pageBreakStyle = `
                    <style>
                        table {
                            width: 100%;
                            border-collapse: collapse;
                            font-size: 12px;
                            page-break-inside: auto;
                            padding: 10px;
                        }
                        thead {
                            display: table-header-group;
                            background-color: #f9f9f9;
                        }
                        tbody {
                            display: table-row-group;
                        }
                        tr {
                            page-break-inside: avoid;
                            page-break-after: auto;
                        }
                        th, td {
                            border: 1px solid #ccc;
                            padding: 6px 8px;
                            text-align: left;
                            vertical-align: top;
                        }
                    </style>
                `;

            for (let i = 0; i < rows.length; i += chunkSize) {
                const chunkRows = rows.slice(i, i + chunkSize);
                let tableHtml = `
            ${pageBreakStyle}
               <div style="text-align: center; font-size: 16px; font-weight: bold; margin-bottom: 10px;">Customer List</div>
            <table>
                <thead>${headers}</thead>
                <tbody>`;

                chunkRows.each(function() {
                    tableHtml += `<tr>${$(this).html()}</tr>`;
                });

                tableHtml += '</tbody></table>';
                chunks.push(tableHtml);
            }

            return chunks;
        }

        async function generatePDFfromChunks(chunks) {
            let wrapper2 = document.getElementById('pdf-wrapper');
            wrapper2.style.display = 'block';

            // Create a 4-sided border style for the wrapper
            const wrapperStyle = `
        <style>
            #pdf-wrapper {
                padding: 10px; /* Add padding inside the border */
            }
        </style>
    `;
            wrapper2.innerHTML = wrapperStyle + wrapper2.innerHTML;

            if (chunks.length === 1) {
                wrapper2.innerHTML += chunks[0];
                await new Promise(resolve => setTimeout(resolve, 100));
                await html2pdf().set({
                    margin: [10, 10, 10, 10],
                    filename: 'customer.pdf',
                    image: {
                        type: 'jpeg',
                        quality: 0.98
                    },
                    html2canvas: {
                        scale: 2,
                        useCORS: true,
                        logging: false,
                        scrollY: 0
                    },
                    jsPDF: {
                        unit: 'pt',
                        format: 'a4',
                        orientation: 'landscape'
                    }
                }).from(wrapper2).save();
            } else {
                const finalPdf = new jspdf.jsPDF('landscape', 'pt', 'a4');
                for (let i = 0; i < chunks.length; i++) {
                    console.log('Rendering chunk', i + 1);
                    wrapper2.innerHTML = wrapperStyle + chunks[i];
                    await new Promise(resolve => setTimeout(resolve, 300));

                    const canvas = await html2canvas(wrapper2, {
                        scale: 2,
                        useCORS: true,
                        logging: false,
                        scrollY: 0
                    });

                    const imgData = canvas.toDataURL('image/jpeg', 1.0);
                    const imgProps = finalPdf.getImageProperties(imgData);
                    const pdfWidth = finalPdf.internal.pageSize.getWidth();
                    const pdfHeight = (imgProps.height * pdfWidth) / imgProps.width;

                    if (i !== 0) finalPdf.addPage();
                    finalPdf.addImage(imgData, 'JPEG', 0, 0, pdfWidth, pdfHeight);
                }

                finalPdf.save('customer.pdf');
            }

            wrapper2.style.display = 'none';
        }


        function printTable() {
            const $btn = $('#prtBTN');
            const originalHtml = $btn.html();
            const loadingHtml = '<i class="fa fa-circle-o-notch fa-spin"></i> Loading...';

            $btn.prop('disabled', true).html(loadingHtml);

            setTimeout(() => {
                const element = document.getElementById("customer-datatable");
                const clone = element.cloneNode(true);

                // Replace <select> with selected text
                const selects = clone.querySelectorAll("select");
                selects.forEach(select => {
                    const selectedText = select.options[select.selectedIndex]?.text || '';
                    const textNode = document.createTextNode(selectedText);
                    select.parentNode.replaceChild(textNode, select);
                });
                // Remove unwanted columns (adjust as per your table structure)
                removeColumns(clone, [0, 8]);

                const style = `
                                <style>
                                    table, th, td { border: 1px solid #000; padding: 8px; border-collapse: collapse; }
                                    th { background-color: #f2f2f2; }
                                    h2 { text-align: center; margin-bottom: 20px; }
                                    table { width: 100%; }
                                </style>
                            `;

                const wrapper = document.createElement('div');
                const title = document.createElement('h2');
                title.innerText = "Customer List";
                wrapper.appendChild(title);
                wrapper.appendChild(clone);

                const newWindow = window.open('', '_blank');
                if (newWindow) {
                    newWindow.document.write(
                        `<html><head><title>Print - Customer List</title>${style}</head><body>${wrapper.innerHTML}</body></html>`
                    );
                    newWindow.document.close();
                    newWindow.focus();

                    // Wait for images to load before printing
                    const images = newWindow.document.querySelectorAll('img');
                    let imagesLoaded = 0;

                    images.forEach((img) => {
                        img.onload = () => {
                            imagesLoaded++;
                            if (imagesLoaded === images.length) {
                                // All images have loaded, proceed to print
                                setTimeout(() => {
                                    newWindow.print();
                                    newWindow.close();
                                }, 500);
                            }
                        };
                    });

                    // If no images are present, print immediately
                    if (images.length === 0) {
                        setTimeout(() => {
                            newWindow.print();
                            newWindow.close();
                        }, 500);
                    }
                }

                $btn.prop('disabled', false).html(originalHtml);
            }, 100);
        }


        function exportToExcel() {
            const $btn = $('#exlBTN');
            const originalHtml = $btn.html();
            const loadingHtml = '<i class="fa fa-circle-o-notch fa-spin"></i> Loading...';

            $btn.prop('disabled', true).html(loadingHtml);

            setTimeout(() => {
                const table = document.getElementById("customer-datatable");
                const clone = table.cloneNode(true);

                // ✅ Replace all <select> with selected text
                const selects = clone.querySelectorAll("select");
                selects.forEach(select => {
                    const selectedText = select.options[select.selectedIndex]?.text || '';
                    const textNode = document.createTextNode(selectedText);
                    select.parentNode.replaceChild(textNode, select);
                });

                // ✅ Remove unnecessary columns (e.g., checkbox column, action column)
                removeColumns(clone, [0, 3, 8]); // Adjust column indexes if needed

                // ✅ Export to Excel
                const wb = XLSX.utils.table_to_book(clone, {
                    sheet: "Customer"
                });
                XLSX.writeFile(wb, 'customer.xlsx');

                $btn.prop('disabled', false).html(originalHtml);
            }, 100);
        }
    </script>
    <script>
        let currentPage = 1;
        let searchTimeout;

        // Function to fetch customer data
        function fetchCustomers(page = 1) {
            currentPage = page;
            let perPage = document.getElementById('recordsPerPage').value || 50;
            const search = $('#search').val();
            const status = $('#statusFilter').val();

            $.ajax({
                url: "{{ route('admin.customer') }}?page=" + page + "&per_page=" + perPage,
                type: 'GET',
                data: {
                    search: search,
                    status: status
                },
                success: function(response) {
                    $('#customer-table-wrapper').html(response.html);
                    populatePageDropdown(response); // Pass response to populate the dropdown
                    hideLoader();
                },
                error: function() {
                    $('#customer-table-wrapper').html('<div class="text-danger">Failed to load data</div>');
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
            fetchCustomers(1); // Reload customer data with first page when per page value changes
        });


        $('#search').on('input', function() {
            clearTimeout(searchTimeout);

            if ($(this).val().trim() == '') {
                showLoader(); // Show loader only when search is empty
            }
            searchTimeout = setTimeout(() => {
                fetchCustomers(1);
            }, 800);
        });


        // Status filter change
        $('#statusFilter').on('change', function() {
            showLoader();
            fetchCustomers(1); // Fetch from first page when status filter is changed
        });

        // Page dropdown change
        $('#page-dropdown').on('change', function() {
            const selectedPage = $(this).val();
            showLoader();
            fetchCustomers(selectedPage); // Reload data for the selected page from dropdown
        });

        // Pagination links click
        $(document).on('click', '.pagination a', function(e) {
            e.preventDefault();
            const page = new URLSearchParams($(this).attr('href').split('?')[1]).get('page');
            if (page) {
                showLoader();
                fetchCustomers(page); // Reload data for the clicked page
            }
        });

        // Initial load
        $(document).ready(function() {
            fetchCustomers(); // Fetch the initial set of customer data
        });
    </script>


    <script>
        function handleStatusAction(id, type, table, route, title) {
            swal({
                type: "warning",
                title,
                dangerMode: true,
                showCancelButton: true,
                confirmButtonColor: "#007358",
                confirmButtonText: "YES",
                cancelButtonText: "CANCEL"
            }, function(confirm) {
                if (confirm) {
                    $.post(route, {
                        _token: "{{ csrf_token() }}",
                        id,
                        table_name: table,
                        type
                    }, function(response) {
                        if (response.success) {
                            toastr.success(response.message);
                            setTimeout(() => location.reload(), 2000);
                        }
                        swal.close();
                    }).fail(() => swal.close());
                } else {
                    swal.close();
                }
            });
        }

        $(document).on('click', '.statusBtn', function() {
            handleStatusAction($(this).data('id'), $(this).data('type'), 'users',
                "{{ route('admin.status-action') }}", "Change the status of this customer?");
        });

        $(document).on('click', '.approvedBtn', function() {
            handleStatusAction($(this).data('id'), $(this).data('type'), 'customers',
                "{{ route('admin.status-action-approved') }}", "Enable the status of this customer?");
        });

        $(document).on('click', '.deleteBtn', function() {
            const id = $(this).data('id');
            swal({
                type: "warning",
                title: "Are You Sure You Want to Delete?",
                dangerMode: true,
                showCancelButton: true,
                confirmButtonColor: "#007358",
                confirmButtonText: "YES",
                cancelButtonText: "CANCEL"
            }, function(confirm) {
                if (confirm) {
                    $.post("{{ route('admin.delete-action2') }}", {
                        _token: "{{ csrf_token() }}",
                        id,
                        table_name: 'users'
                    }, function(data) {
                        toastr.success(data.message);
                        if (data.code == 200) setTimeout(() => location.reload(), 2000);
                        swal.close();
                    }).fail(() => swal.close());
                } else {
                    swal.close();
                }
            });
        });
    </script>
@endpush
