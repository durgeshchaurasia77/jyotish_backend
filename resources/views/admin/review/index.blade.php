@extends('layouts.admin.master')
@section('content')
    <style>
        table td {
            vertical-align: middle;
        }

        body {
            font-family: Arial, sans-serif;
        }

        #review-datatable {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 14px;
        }

        #review-datatable th,
        #review-datatable td {
            border: 1px solid #000;
            padding: 8px 10px;
            text-align: left;
        }

        #review-datatable img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 50%;
        }

        @media screen and (max-width: 768px) {
            #review-datatable {
                font-size: 12px;
            }

            #review-datatable th,
            #review-datatable td {
                padding: 6px 8px;
            }

            #review-datatable img {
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
                    @can('create review')
                        <a href="{{ route('admin.review.create') }}" class="btn btn-primary">Add review</a>
                    @endcan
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

                    <div id="review-table-wrapper">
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

            const chunkSize = ($('#recordsPerPage').val() < 50) ? 15 : $('#recordsPerPage').val();
            const clone = $('#review-datatable')[0].cloneNode(true);

            // Replace <select> with selected text
            const selects = clone.querySelectorAll("select");
            selects.forEach(select => {
                const selectedText = select.options[select.selectedIndex]?.text || '';
                const textNode = document.createTextNode(selectedText);
                select.parentNode.replaceChild(textNode, select);
            });


            // ✅ Ensure full description for export (override truncation)
            const descriptionCells = clone.querySelectorAll("td");
            descriptionCells.forEach(cell => {
                // If the description was truncated (contains '...'), replace with the full description
                if (cell.innerText.includes('...')) {
                    const originalDescription = cell.getAttribute(
                        'data-full-description'); // Store full description in data attribute
                    if (originalDescription) {
                        cell.innerText = originalDescription;
                    }
                }
            });

            // ✅ Remove unnecessary columns (e.g., checkbox column, action column)
            removeColumns(clone, [0, 7]); // Adjust column indexes if needed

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
               <div style="text-align: center; font-size: 16px; font-weight: bold; margin-bottom: 10px;">Review List</div>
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
                    filename: 'review.pdf',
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

                finalPdf.save('review.pdf');
            }

            wrapper2.style.display = 'none';
        }


        function printTable() {
            const $btn = $('#prtBTN');
            const originalHtml = $btn.html();
            const loadingHtml = '<i class="fa fa-circle-o-notch fa-spin"></i> Loading...';

            $btn.prop('disabled', true).html(loadingHtml);

            setTimeout(() => {
                const element = document.getElementById("review-datatable");
                const clone = element.cloneNode(true);

                // Replace <select> with selected text
                const selects = clone.querySelectorAll("select");
                selects.forEach(select => {
                    const selectedText = select.options[select.selectedIndex]?.text || '';
                    const textNode = document.createTextNode(selectedText);
                    select.parentNode.replaceChild(textNode, select);
                });
                // ✅ Ensure full description for export (override truncation)
                const descriptionCells = clone.querySelectorAll("td");
                descriptionCells.forEach(cell => {
                    // If the description was truncated (contains '...'), replace with the full description
                    if (cell.innerText.includes('...')) {
                        const originalDescription = cell.getAttribute(
                            'data-full-description'); // Store full description in data attribute
                        if (originalDescription) {
                            cell.innerText = originalDescription;
                        }
                    }
                });

                // ✅ Remove unnecessary columns (e.g., checkbox column, action column)
                removeColumns(clone, [0, 7]); // Adjust column indexes if needed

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
                title.innerText = "Review List";
                wrapper.appendChild(title);
                wrapper.appendChild(clone);

                const newWindow = window.open('', '_blank');
                if (newWindow) {
                    newWindow.document.write(
                        `<html><head><title>Print - Review List</title>${style}</head><body>${wrapper.innerHTML}</body></html>`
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
                const table = document.getElementById("review-datatable");
                const clone = table.cloneNode(true);

                // ✅ Replace all <select> with selected text
                const selects = clone.querySelectorAll("select");
                selects.forEach(select => {
                    const selectedText = select.options[select.selectedIndex]?.text || '';
                    const textNode = document.createTextNode(selectedText);
                    select.parentNode.replaceChild(textNode, select);
                });

                // ✅ Ensure full description for export (override truncation)
                const descriptionCells = clone.querySelectorAll("td");
                descriptionCells.forEach(cell => {
                    // If the description was truncated (contains '...'), replace with the full description
                    if (cell.innerText.includes('...')) {
                        const originalDescription = cell.getAttribute(
                            'data-full-description'); // Store full description in data attribute
                        if (originalDescription) {
                            cell.innerText = originalDescription;
                        }
                    }
                });

                // ✅ Remove unnecessary columns (e.g., checkbox column, action column)
                removeColumns(clone, [0, 7]); // Adjust column indexes if needed

                // ✅ Export to Excel
                const wb = XLSX.utils.table_to_book(clone, {
                    sheet: "Review"
                });
                XLSX.writeFile(wb, 'review.xlsx');

                $btn.prop('disabled', false).html(originalHtml);
            }, 100);
        }
    </script>
    <script>
        let currentPage = 1;
        let searchTimeout;

        // Function to fetch review data
        function fetchreview(page = 1) {
            currentPage = page;
            let perPage = document.getElementById('recordsPerPage').value || 15;
            const search = $('#search').val();

            $.ajax({
                url: "{{ route('admin.review') }}",
                type: 'GET',
                data: {
                    page: page,
                    per_page: perPage,
                    search: search,
                },
                success: function(response) {
                    // Update the review table with the fetched data
                    $('#review-table-wrapper').html(response.html);

                    // Populate the page dropdown with page numbers directly from the response
                    const wrapper = $('<div>').html(response.html);
                    const pageLinks = wrapper.find('.pagination a');
                    const totalPages = pageLinks.length > 0 ?
                        Math.max(...pageLinks.map(function() {
                            const pageParam = new URLSearchParams($(this).attr('href').split('?')[1])
                                .get('page');
                            return parseInt(pageParam) || 1;
                        }).get()) :
                        1;

                    const dropdown = $('#page-dropdown');
                    dropdown.empty();
                    if (totalPages > 1) {
                        dropdown.show();
                        for (let i = 1; i <= totalPages; i++) {
                            dropdown.append(
                                `<option value="${i}" ${i == currentPage ? 'selected' : ''}>${i}</option>`);
                        }
                    } else {
                        dropdown.hide();
                    }

                    hideLoader();
                },
                error: function() {
                    $('#review-table-wrapper').html('<div class="text-danger">Failed to load data</div>');
                    $('#page-dropdown').hide();
                    hideLoader();
                }
            });
        }

        // Dropdown change for records per page
        document.getElementById('recordsPerPage')?.addEventListener('change', function() {
            showLoader();
            fetchreview(1);
        });

        $('#search').on('input', function() {
            clearTimeout(searchTimeout);

            if ($(this).val().trim() == '') {
                showLoader(); // Show loader only when search is empty
            }
            searchTimeout = setTimeout(() => {
                fetchreview(1);
            }, 800);
        });

        // Page dropdown change
        $('#page-dropdown').on('change', function() {
            const selectedPage = $(this).val();
            showLoader();
            fetchreview(selectedPage);
        });

        // Pagination link click
        $(document).on('click', '.pagination a', function(e) {
            e.preventDefault();
            const page = new URLSearchParams($(this).attr('href').split('?')[1]).get('page');
            if (page) {
                showLoader();
                fetchreview(page);
            }
        });

        // Initial load
        $(document).ready(function() {
            fetchreview();
        });
    </script>

    <script>
        $(document).ready(function() {

            $(document).on('click', '.statusBtn', function(event) {

                var id = $(this).attr('data-id');
                var type = $(this).attr('data-type');
                //  alert(review_id);
                var table = 'celebrities';
                swal({
                        // icon: "warning",
                        type: "warning",
                        title: "Are you Want to Change The Status of This reviews?",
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
                            $.ajax({
                                type: 'POST',
                                url: "{{ route('admin.status-action') }}",
                                data: {
                                    "_token": "{{ csrf_token() }}",
                                    'id': id,
                                    'table_name': table,
                                    'type': type
                                },
                                success: function(response) {

                                    //console.log(response);
                                    if (response.success) {
                                        if (response.type == 'enable') {
                                            $('table.categoryTable tr').find("[data-ac='" +
                                                id + "']").fadeIn("slow");
                                            $('table.categoryTable tr').find("[data-ac='" +
                                                id + "']").removeClass("d-none");

                                            $('table.categoryTable tr').find("[data-dc='" +
                                                id + "']").fadeOut("slow");

                                            $('table.categoryTable tr').find("[data-dc='" +
                                                id + "']").addClass("d-none");

                                        } else if (response.type == 'disable') {
                                            $('table.categoryTable tr').find("[data-dc='" +
                                                id + "']").fadeIn("slow");
                                            $('table.categoryTable tr').find("[data-dc='" +
                                                id + "']").removeClass("d-none");

                                            $('table.categoryTable tr').find("[data-ac='" +
                                                id + "']").fadeOut("slow");

                                            $('table.categoryTable tr').find("[data-ac='" +
                                                id + "']").addClass("d-none");
                                        }

                                        toastr.success(response.message);

                                        window.setTimeout(() => {
                                            window.location.reload();
                                        }, 2000);
                                    } else {

                                    }

                                    swal.close();

                                },
                                error: function(xhr, textStatus, errorThrown) {
                                    // alert("Error: " + errorThrown);
                                }

                            });
                        } else {
                            swal.close();
                        }
                    });

            });

            $(document).on('click', '.deleteBtn', function() {

                var _this = $(this);
                // var result=confirm("Are You Sure You Want to Delete?");
                var id = $(this).data('id');
                var table = 'celebrities';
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
                                url: "{{ route('admin.delete-action') }}",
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
    </script>
@endpush
