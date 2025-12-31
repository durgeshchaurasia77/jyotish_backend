@extends('layouts.admin.master')
@section('content')
    <style>
        table td {
            vertical-align: middle;
        }

        body {
            font-family: Arial, sans-serif;
        }

        #totalTime-datatable {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 14px;
        }

        #totalTime-datatable th,
        #totalTime-datatable td {
            border: 1px solid #000;
            padding: 8px 10px;
            text-align: left;
        }

        #totalTime-datatable img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 50%;
        }

        @media screen and (max-width: 768px) {
            #totalTime-datatable {
                font-size: 12px;
            }

            #totalTime-datatable th,
            #totalTime-datatable td {
                padding: 6px 8px;
            }

            #totalTime-datatable img {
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
                    <div id="pagination-controls" class="mb-3">
                        <select id="page-dropdown" class="form">
                        </select>
                    </div>
                    <form id="dateFilterForm" method="GET" action="{{ route('admin.astrologer-total-time') }}"
                        class="mb-3">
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

                    <div id="totalTime-table-wrapper">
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
            const clone = $('#totalTime-datatable')[0].cloneNode(true);

            // Replace <select> with selected text
            const selects = clone.querySelectorAll("select");
            selects.forEach(select => {
                const selectedText = select.options[select.selectedIndex]?.text || '';
                const textNode = document.createTextNode(selectedText);
                select.parentNode.replaceChild(textNode, select);
            });

            // ✅ Remove unnecessary columns (e.g., checkbox column, action column)
            // removeColumns(clone, [9]); // Adjust column indexes if needed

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
            font-size: 11px;
            page-break-inside: auto;
            table-layout: fixed;
            word-wrap: break-word;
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
            overflow-wrap: break-word;
            word-break: break-word;
        }
        img {
            max-width: 60px;
            height: auto;
            display: block;
        }
    </style>
 `;

            for (let i = 0; i < rows.length; i += chunkSize) {
                const chunkRows = rows.slice(i, i + chunkSize);
                let tableHtml = `
        ${pageBreakStyle}
        <div style="text-align: center; font-size: 16px; font-weight: bold; margin-bottom: 10px;">TotalTime List</div>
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
            width: 100%;
            overflow-x: hidden;
        }
    </style>
    `;
            wrapper2.innerHTML = wrapperStyle + wrapper2.innerHTML;

            if (chunks.length === 1) {
                wrapper2.innerHTML += chunks[0];
                await new Promise(resolve => setTimeout(resolve, 100));
                await html2pdf().set({
                    margin: [10, 10, 10, 10],
                    filename: 'totalTime.pdf',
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

                finalPdf.save('totalTime.pdf');
            }

            wrapper2.style.display = 'none';
        }

        function printTable() {
            const $btn = $('#prtBTN');
            const originalHtml = $btn.html();
            const loadingHtml = '<i class="fa fa-circle-o-notch fa-spin"></i> Loading...';

            $btn.prop('disabled', true).html(loadingHtml);

            setTimeout(() => {
                const element = document.getElementById("totalTime-datatable");
                const clone = element.cloneNode(true);

                // Replace <select> with selected text
                const selects = clone.querySelectorAll("select");
                selects.forEach(select => {
                    const selectedText = select.options[select.selectedIndex]?.text || '';
                    const textNode = document.createTextNode(selectedText);
                    select.parentNode.replaceChild(textNode, select);
                });

                // Remove unwanted columns (e.g., View Chat)
                // removeColumns(clone, [9]); // Update index if needed

                const style = `
        <style>
            * {
                box-sizing: border-box;
                font-family: Arial, sans-serif;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                word-wrap: break-word;
                table-layout: fixed;
            }
            th, td {
                border: 1px solid #000;
                padding: 8px;
                text-align: left;
                vertical-align: top;
            }
            th {
                background-color: #f2f2f2;
            }
            img {
                max-width: 60px;
                height: auto;
                display: block;
            }
            h2 {
                text-align: center;
                margin: 20px 0;
            }
            @media print {
                body {
                    margin: 1cm;
                }
                table, th, td {
                    font-size: 12px;
                }
            }
        </style>
    `;

                const wrapper = document.createElement('div');
                const title = document.createElement('h2');
                title.innerText = "TotalTime List";
                wrapper.appendChild(title);
                wrapper.appendChild(clone);

                const newWindow = window.open('', '_blank');
                if (newWindow) {
                    newWindow.document.write(
                        `<html><head><title>Print - TotalTime List</title>${style}</head><body>${wrapper.innerHTML}</body></html>`
                    );
                    newWindow.document.close();
                    newWindow.focus();

                    // Wait for all images to load before printing
                    const images = newWindow.document.querySelectorAll('img');
                    let loadedCount = 0;

                    const tryPrint = () => {
                        if (loadedCount === images.length) {
                            setTimeout(() => {
                                newWindow.print();
                                newWindow.close();
                            }, 300);
                        }
                    };

                    if (images.length > 0) {
                        images.forEach((img) => {
                            if (img.complete) {
                                loadedCount++;
                                tryPrint();
                            } else {
                                img.onload = () => {
                                    loadedCount++;
                                    tryPrint();
                                };
                                img.onerror = () => {
                                    loadedCount++;
                                    tryPrint();
                                };
                            }
                        });
                    } else {
                        tryPrint();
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
                const table = document.getElementById("totalTime-datatable");
                const clone = table.cloneNode(true);

                // ✅ Replace all <select> with selected text
                const selects = clone.querySelectorAll("select");
                selects.forEach(select => {
                    const selectedOption = select.options[select.selectedIndex];
                    const text = selectedOption ? selectedOption.text : '';
                    const span = document.createElement('span');
                    span.textContent = text;
                    select.parentNode.replaceChild(span, select);
                });

                // ✅ Remove images, icons, and unwanted HTML
                const imgs = clone.querySelectorAll("img, i");
                imgs.forEach(img => img.remove());

                // ✅ Remove unnecessary columns (example: column index 10)
                // removeColumns(clone, [9]); // 0-based index: adjust if needed

                // ✅ Export using SheetJS
                const wb = XLSX.utils.table_to_book(clone, {
                    sheet: "TotalTime"
                });
                XLSX.writeFile(wb, 'TotalTime.xlsx');

                $btn.prop('disabled', false).html(originalHtml);
            }, 100);
        }
    </script>
    {{-- <script>
        let currentPage = 1;
        let searchTimeout;

        function fetchtotalTime(page = 1) {
            currentPage = page;

            const perPage = document.getElementById('recordsPerPage').value || 15;
            const search = $('#search').val().trim();
            const start_date = $('#start_date').val();
            const end_date = $('#end_date').val();

            const data = {
                search: search,
                per_page: perPage,
                start_date: start_date,
                end_date: end_date
            };

            $.ajax({
                url: "{{ route('admin.astrologer-total-time') }}?page=" + page,
                type: 'GET',
                data: data,
                success: function(response) {
                    $('#totalTime-table-wrapper').html(response.html);

                    const wrapper = $('<div>').html(response.html);
                    const pageLinks = wrapper.find('.pagination a');
                    const totalPages = Math.max(...pageLinks.map(function() {
                        const urlParams = new URLSearchParams($(this).attr('href').split('?')[1]);
                        const page = urlParams.get('page');
                        return parseInt(page) || 1;
                    }).get(), 1);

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
                    $('#totalTime-table-wrapper').html('<div class="text-danger">Failed to load data</div>');
                    $('#page-dropdown').hide();
                    hideLoader();
                }
            });
        }

        $(document).ready(function() {
            fetchtotalTime();

            $('#recordsPerPage').on('change', function() {
                showLoader();
                fetchtotalTime(1);
            });

            $('#search').on('input', function() {
                clearTimeout(searchTimeout);

                if ($(this).val().trim() == '') {
                    showLoader(); // Show loader only when search is empty
                }
                searchTimeout = setTimeout(() => {
                    fetchtotalTime(1);
                }, 800);
            });
            $('#page-dropdown').on('change', function() {
                const selectedPage = $(this).val();
                showLoader();
                fetchtotalTime(selectedPage);
            });

            $(document).on('click', '.pagination a', function(e) {
                e.preventDefault();
                const page = new URLSearchParams($(this).attr('href').split('?')[1]).get('page');
                if (page) {
                    showLoader();
                    fetchtotalTime(page);
                }
            });
        });
    </script> --}}

    <script>
    let currentPage = 1;
    let searchTimeout;

    function fetchtotalTime(page = 1) {
        currentPage = page;

        const perPage = document.getElementById('recordsPerPage').value || 15;
        const search = $('#search').val().trim();
        const start_date = $('#start_date').val();
        const end_date = $('#end_date').val();

        const data = {
            search: search,
            per_page: perPage,
            start_date: start_date,
            end_date: end_date
        };

        $.ajax({
            url: "{{ route('admin.astrologer-total-time') }}?page=" + page,
            type: 'GET',
            data: data,
            success: function(response) {
                $('#totalTime-table-wrapper').html(response.html);

                // Extract pagination links safely
                const wrapper = $('<div>').html(response.html);
                const pageLinks = wrapper.find('.pagination a');
                const pageNumbers = [];

                pageLinks.each(function () {
                    const href = $(this).attr('href');
                    if (!href) return;
                    const parts = href.split('?')[1];
                    const params = new URLSearchParams(parts);
                    const pg = parseInt(params.get('page'));
                    if (!isNaN(pg)) {
                        pageNumbers.push(pg);
                    }
                });

                const totalPages = pageNumbers.length > 0 ? Math.max(...pageNumbers) : 1;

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
                $('#totalTime-table-wrapper').html('<div class="text-danger">Failed to load data</div>');
                $('#page-dropdown').hide();
                hideLoader();
            }
        });
    }

    $(document).ready(function() {
        fetchtotalTime();

        $('#recordsPerPage').on('change', function() {
            showLoader();
            fetchtotalTime(1);
        });

        $('#search').on('input', function() {
            clearTimeout(searchTimeout);
            if ($(this).val().trim() === '') {
                showLoader();
            }
            searchTimeout = setTimeout(() => {
                fetchtotalTime(1);
            }, 800);
        });

        $('#page-dropdown').on('change', function() {
            const selectedPage = $(this).val();
            showLoader();
            fetchtotalTime(selectedPage);
        });

        // Attach pagination click inside the response wrapper to make sure it works after reload
        $(document).on('click', '.pagination a', function(e) {
            e.preventDefault();
            const href = $(this).attr('href');
            if (!href) return;
            const parts = href.split('?')[1];
            if (!parts) return;
            const params = new URLSearchParams(parts);
            const page = params.get('page');
            if (page) {
                showLoader();
                fetchtotalTime(page);
            }
        });
    });
</script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            flatpickr('.datepicker', {
                dateFormat: 'Y-m-d'
            });

            const startDateInput = document.getElementById('start_date');
            const endDateInput = document.getElementById('end_date');

            function triggerDateFilter(start, end) {
                startDateInput.value = start;
                endDateInput.value = end;
                fetchtotalTime(1);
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

                // Only fetch data if both start and end dates are filled
                if (startDateInput.value && endDateInput.value) {
                    showLoader();
                    fetchtotalTime(1);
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

                // Only fetch data if both start and end dates are filled
                if (startDateInput.value && endDateInput.value) {
                    showLoader();
                    fetchtotalTime(1);
                }
            });
        });
    </script>
@endpush
