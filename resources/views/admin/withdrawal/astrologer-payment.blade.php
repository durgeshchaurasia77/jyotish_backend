@extends('layouts.admin.master')
@section('content')
    <style>
        table td {
            vertical-align: middle;
        }

        body {
            font-family: Arial, sans-serif;
        }

        #withdrawal-datatable {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 14px;
        }

        #withdrawal-datatable th,
        #withdrawal-datatable td {
            border: 1px solid #000;
            padding: 8px 10px;
            text-align: left;
        }

        #withdrawal-datatable img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 50%;
        }

        @media screen and (max-width: 768px) {
            #withdrawal-datatable {
                font-size: 12px;
            }

            #withdrawal-datatable th,
            #withdrawal-datatable td {
                padding: 6px 8px;
            }

            #withdrawal-datatable img {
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
                    <h6>withdrawal History</h6>
                    <div id="pagination-controls" class="mb-3">
                        <select id="page-dropdown" class="form">
                        </select>
                    </div>
                    <form action="{{ route('admin.astrolgoer-payment') }}" method="GET">
                        <div class="row">
                            <div class="col-5">
                                <label for="month">Month:</label>
                                <select name="month" id="month" class="form-control">
                                    <option value="">Select Month</option>
                                    @foreach (range(1, 12) as $month)
                                        <option value="{{ $month }}"
                                            {{ request('month') == $month ? 'selected' : '' }}>
                                            {{ date('F', mktime(0, 0, 0, $month, 1)) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-5">
                                <label for="year">Year:</label>
                                <select name="year" id="year" class="form-control">
                                    <option value="">Select Year</option>
                                    @foreach (range(2023, date('Y')) as $year)
                                        <option value="{{ $year }}"
                                            {{ request('year') == $year ? 'selected' : '' }}>
                                            {{ $year }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-2 mt-3">
                                <button type="submit" class="btn btn-primary mt-2">Apply Filter</button>
                            </div>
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

                    <div id="withdrawal-table-wrapper">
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
            const clone = $('#withdrawal-datatable')[0].cloneNode(true);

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
            <div style="text-align: center; font-size: 16px; font-weight: bold; margin-bottom: 10px;">withdrawal List</div>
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
                    filename: 'withdrawal.pdf',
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

                finalPdf.save('withdrawal.pdf');
            }

            wrapper2.style.display = 'none';
        }

        function printTable() {
            const $btn = $('#prtBTN');
            const originalHtml = $btn.html();
            const loadingHtml = '<i class="fa fa-circle-o-notch fa-spin"></i> Loading...';

            $btn.prop('disabled', true).html(loadingHtml);

            setTimeout(() => {
                const element = document.getElementById("withdrawal-datatable");
                const clone = element.cloneNode(true);

                // Replace <select> with selected text
                const selects = clone.querySelectorAll("select");
                selects.forEach(select => {
                    const selectedText = select.options[select.selectedIndex]?.text || '';
                    const textNode = document.createTextNode(selectedText);
                    select.parentNode.replaceChild(textNode, select);
                });

                // Remove unwanted columns (e.g., View withdrawal)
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
                title.innerText = "withdrawal List";
                wrapper.appendChild(title);
                wrapper.appendChild(clone);

                const newWindow = window.open('', '_blank');
                if (newWindow) {
                    newWindow.document.write(
                        `<html><head><title>Print - withdrawal List</title>${style}</head><body>${wrapper.innerHTML}</body></html>`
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
                const table = document.getElementById("withdrawal-datatable");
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
                removeColumns(clone, [1]); // Adjust column indexes if needed
                // ✅ Remove images, icons, and unwanted HTML
                const imgs = clone.querySelectorAll("img, i");
                imgs.forEach(img => img.remove());

                // ✅ Remove unnecessary columns (example: column index 10)
                // removeColumns(clone, [9]); // 0-based index: adjust if needed

                // ✅ Export using SheetJS
                const wb = XLSX.utils.table_to_book(clone, {
                    sheet: "withdrawal"
                });
                XLSX.writeFile(wb, 'withdrawal.xlsx');

                $btn.prop('disabled', false).html(originalHtml);
            }, 100);
        }
    </script>

    <script>
        let currentPage = 1;
        let searchTimeout;

        function fetchwithdrawal(page = 1) {
            currentPage = page;
            const perPage = document.getElementById('recordsPerPage')?.value || 15;
            const search = $('#search').val();
            const month = $('#month').val();
            const year = $('#year').val();

            const data = {
                page: page,
                per_page: perPage,
                search: search,
                month: month,
                year: year
            };

            $.ajax({
                url: "{{ route('admin.astrolgoer-payment') }}",
                type: 'GET',
                data: data,
                success: function(response) {
                    $('#withdrawal-table-wrapper').html(response.html);

                    // Extract pagination and build dropdown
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
                    $('#withdrawal-table-wrapper').html('<div class="text-danger">Failed to load data</div>');
                    hideLoader();
                }
            });
        }

        document.getElementById('recordsPerPage')?.addEventListener('change', function() {
            showLoader();
            fetchwithdrawal(1);
        });

        $('#search').on('input', function() {
            clearTimeout(searchTimeout);

            if ($(this).val().trim() == '') {
                showLoader(); // Show loader only when search is empty
            }
            searchTimeout = setTimeout(() => {
                fetchwithdrawal(1);
            }, 800);
        });

        $('#page-dropdown').on('change', function() {
            const selectedPage = $(this).val();
            showLoader();
            fetchwithdrawal(selectedPage);
        });

        $(document).on('click', '.pagination a', function(e) {
            e.preventDefault();
            const page = new URLSearchParams($(this).attr('href').split('?')[1]).get('page');
            if (page) {
                showLoader();
                fetchwithdrawal(page);
            }
        });

        $('#filter-form').on('submit', function(e) {
            e.preventDefault();
            showLoader();
            fetchwithdrawal(1);
        });

        $(document).ready(function() {
            fetchwithdrawal();
        });
    </script>
@endpush
