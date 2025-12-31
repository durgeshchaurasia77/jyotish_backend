@extends('layouts.admin.master')
@section('content')
    <style>
        table td {
            vertical-align: middle;
        }

        body {
            font-family: Arial, sans-serif;
        }

        #astrologer-datatable {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 14px;
        }

        #astrologer-datatable th,
        #astrologer-datatable td {
            border: 1px solid #000;
            padding: 8px 10px;
            text-align: left;
        }

        #astrologer-datatable img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 50%;
        }

        @media screen and (max-width: 768px) {
            #astrologer-datatable {
                font-size: 12px;
            }

            #astrologer-datatable th,
            #astrologer-datatable td {
                padding: 6px 8px;
            }

            #astrologer-datatable img {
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
                    <div>
                        <h5 style="color:#757575;">Astrologer Price Offer List</h5>
                    </div>
                    <div class="modal fade" id="offerPriceModal" tabindex="-1" aria-labelledby="offerPriceModalLabel"
                        aria-hidden="true" data-astrologer-id="{{ $astrologer->id ?? '' }}">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="offerPriceModalLabel">Set Offer Prices</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                                        aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <form id="offerPriceForm">
                                        <div class="mb-3">
                                            <label for="offerChatPrice" class="form-label">Offer Chat Price</label>
                                            <input type="number" class="form-control" id="offerChatPrice"
                                                name="offer_chat_price" min="0">
                                            <p class="text-danger error_container" id="error-offer_chat_price"></p>
                                        </div>
                                        <div class="mb-3">
                                            <label for="offerCallPrice" class="form-label">Offer Call Price</label>
                                            <input type="number" class="form-control" id="offerCallPrice"
                                                name="offer_call_price" min="0">
                                            <p class="text-danger error_container" id="error-offer_call_price"></p>
                                        </div>
                                        <div class="mb-3">
                                            <label for="offerVideoPrice" class="form-label">Offer Video Price</label>
                                            <input type="number" class="form-control" id="offerVideoPrice"
                                                name="offer_video_price" min="0">
                                            <p class="text-danger error_container" id="error-offer_video_price"></p>
                                        </div>

                                        <input type="hidden" name="status_offer_price" id="status_offer_price"
                                            value="1">

                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary"
                                                data-bs-dismiss="modal">Close</button>
                                            <button type="submit" class="btn btn-primary">Update</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Offer Button -->
                    <div>
                        <p>Set the offer price for all Astrologers</p>
                        @if ($astrologers->every(fn($astrologer) => $astrologer->status_offer == 1))
                            <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover" id="deactivateOffer">
                                <span class="icon">
                                    <i class="fas fa-toggle-on" style="color:green;">
                                        <br>
                                        <p style="font-size:8px;">Offer Ongoing</p>
                                    </i>
                                </span>
                            </a>
                        @else
                            <a class="btn btn-icon btn-flush-dark btn-rounded flush-soft-hover" data-bs-toggle="modal"
                                data-bs-target="#offerPriceModal">
                                <span class="icon">
                                    <i class="fas fa-toggle-off" style="color:gray;">
                                        <br>
                                        <p style="font-size:8px;">Offer Not Available</p>
                                    </i>
                                </span>
                            </a>
                        @endif


                    </div>

                    <div id="pagination-controls" class="mb-3">
                        <select id="page-dropdown">
                            <option value="" disabled selected>Select Page</option>
                        </select>

                    </div>

                    <div class="row mb-3">
                        <div class="col-md-3">
                            <select id="recordsPerPage" class="form-select form-select">
                                <option value="" {{ request()->get('per_page') == 50 ? 'selected' : '' }}>Select 50
                                    Records </option>
                                <option value="100" {{ request()->get('per_page') == 100 ? 'selected' : '' }}>100
                                <option value="200" {{ request()->get('per_page') == 200 ? 'selected' : '' }}>200
                                </option>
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
                            <input type="text" id="search" class="form-control"
                                placeholder="Search by name or astrolgoer id" value="{{ request('search') }}">
                        </div>
                        <div class="col-md-4 text-end">
                            <button class="btn btn-success" id="exlBTN" onclick="exportToExcel()">📊 Excel</button>
                            <button class="btn btn-danger" id="pdfBTN" onclick="showLoader()">📄 PDF</button>
                            <button class="btn btn-primary" id="prtBTN" onclick="printTable()">🖨️ Print</button>
                        </div>

                    </div>
                    <div id="astrolgoer-table-wrapper">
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
    <!-- Price Update Modal -->
    <div class="modal fade" id="priceModal" tabindex="-1" aria-labelledby="priceModalLabel" aria-hidden="true"
        data-bs-backdrop="static">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="priceModalLabel">Update Prices</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="priceUpdateForm">
                        <input type="hidden" id="astrologer_id">
                        <div class="mb-3">
                            <label for="call_discount_price" class="form-label">Call Discount Price</label>
                            <input type="number" class="form-control" id="call_discount_price"
                                name="call_discount_price" min="0">
                        </div>
                        <div class="mb-3">
                            <label for="chat_discount_price" class="form-label">Chat Discount Price</label>
                            <input type="number" class="form-control" id="chat_discount_price"
                                name="chat_discount_price" min="0">
                        </div>
                        <div class="mb-3">
                            <label for="video_discount_price" class="form-label">Video Discount Price</label>
                            <input type="number" class="form-control" id="video_discount_price"
                                name="video_discount_price" min="0">
                        </div>
                        <button type="submit" class="btn btn-primary">Update</button>
                    </form>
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

            // Open modal and populate fields when edit icon is clicked
            $('.price-icon').on('click', function() {
                let astrologerId = $(this).data('id');
                let call_discount_price = $(this).data('call_discount_price') || 0;
                let chat_discount_price = $(this).data('chat_discount_price') || 0;
                let video_discount_price = $(this).data('video_discount_price') || 0;

                $('#astrologer_id').val(astrologerId);
                $('#call_discount_price').val(call_discount_price);
                $('#chat_discount_price').val(chat_discount_price);
                $('#video_discount_price').val(video_discount_price);

                $('#priceModal').modal('show');
            });

            // Handle form submission with AJAX
            $('#priceUpdateForm').on('submit', function(e) {
                e.preventDefault();

                let astrologerId = $('#astrologer_id').val();
                let call_discount_price = $('#call_discount_price').val();
                let chat_discount_price = $('#chat_discount_price').val();
                let video_discount_price = $('#video_discount_price').val();

                // Basic validation
                if (call_discount_price < 0 || chat_discount_price < 0 || video_discount_price < 0) {
                    toastr.error("Prices must be non-negative.");
                    return;
                }

                let requestData = {
                    astrologer_id: astrologerId,
                    call_discount_price: call_discount_price,
                    chat_discount_price: chat_discount_price,
                    video_discount_price: video_discount_price,
                    _token: '{{ csrf_token() }}'
                };

                $.ajax({
                    url: '{{ route('admin.update.price') }}',
                    method: 'POST',
                    data: requestData,
                    success: function(response) {
                        if (response.status) {
                            toastr.success("Prices updated successfully!");
                            $('#priceModal').modal('hide');
                            location.reload();
                        } else {
                            toastr.error(response.message || "An error occurred.");
                        }
                    },
                    error: function(xhr) {
                        let errors = xhr.responseJSON?.errors;
                        if (errors) {
                            $.each(errors, function(key, error) {
                                toastr.error(error);
                            });
                        } else {
                            toastr.error("An error occurred while updating prices.");
                        }
                    }
                });
            });

        });
    </script>

    <script>
        $(document).ready(function() {
            $('#offerPriceForm').on('submit', function(e) {
                e.preventDefault();
                updateOfferPrice(1); // Activate Offer (status = 1)
            });

            $('#deactivateOffer').click(function() {
                let status = $(this).data('status');
                let newStatus = status == 0 ? 1 : 0;

                let confirmAction = confirm(
                    newStatus == 1 ? "Do you want to activate the offer price?" :
                    "Do you want to deactivate the offer price?"
                );

                if (confirmAction) {
                    updateOfferPrice(0); // Call function with new status
                }
            });

            function updateOfferPrice(status) {
                let requestData = {
                    status_offer_price: status,
                    _token: '{{ csrf_token() }}'
                };

                // Price fields ko sirf tabhi bhejna jab status = 1 ho
                if (status === 1) {
                    requestData.offer_call_price = $('#offerCallPrice').val();
                    requestData.offer_chat_price = $('#offerChatPrice').val();
                    requestData.offer_video_price = $('#offerVideoPrice').val();
                }

                $.ajax({
                    url: '{{ route('admin.update.all-astrologer-price') }}',
                    method: 'POST',
                    data: requestData,
                    success: function(response) {
                        if (response.status) {
                            let message = status == 1 ? "Offer activated successfully!" :
                                "Offer deactivated successfully!";
                            toastr.success(message);
                            $('#offerPriceModal').modal('hide');
                            location.reload();
                        } else {
                            let message = "Offer deactivated successfully!";
                            toastr.error(response.message);
                            location.reload();
                        }
                    },
                    error: function(xhr) {
                        let errors = xhr.responseJSON?.errors;
                        if (errors) {
                            $.each(errors, function(key, error) {
                                toastr.error(error);
                            });
                        } else {
                            toastr.error("An error occurred while updating prices.");
                        }
                    }
                });
            }
        });
    </script>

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
            const clone = $('#astrologer-datatable')[0].cloneNode(true);

            // Replace <select> with selected text
            const selects = clone.querySelectorAll("select");
            selects.forEach(select => {
                const selectedText = select.options[select.selectedIndex]?.text || '';
                const textNode = document.createTextNode(selectedText);
                select.parentNode.replaceChild(textNode, select);
            });



            // Remove unwanted columns by index
            removeColumns(clone, [5]);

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
               <div style="text-align: center; font-size: 16px; font-weight: bold; margin-bottom: 10px;">Astrologers Price Change List</div>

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
                    filename: 'astrologers_price_change.pdf',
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

                finalPdf.save('astrologers_price_change.pdf');
            }

            wrapper2.style.display = 'none';
        }


        function printTable() {
            const $btn = $('#prtBTN');
            const originalHtml = $btn.html();
            const loadingHtml = '<i class="fa fa-circle-o-notch fa-spin"></i> Loading...';

            $btn.prop('disabled', true).html(loadingHtml);

            setTimeout(() => {
                const element = document.getElementById("astrologer-datatable");
                const clone = element.cloneNode(true);

                // Replace <select> with selected text
                const selects = clone.querySelectorAll("select");
                selects.forEach(select => {
                    const selectedText = select.options[select.selectedIndex]?.text || '';
                    const textNode = document.createTextNode(selectedText);
                    select.parentNode.replaceChild(textNode, select);
                });

                // Remove unwanted columns (adjust as per your table structure)
                removeColumns(clone, [5]);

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
                title.innerText = "Astrologer Price Change List";
                wrapper.appendChild(title);
                wrapper.appendChild(clone);

                const newWindow = window.open('', '_blank');
                if (newWindow) {
                    newWindow.document.write(
                        `<html><head><title>Print - Astrologer Price Change List</title>${style}</head><body>${wrapper.innerHTML}</body></html>`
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
                const table = document.getElementById("astrologer-datatable");
                const clone = table.cloneNode(true);

                // ✅ Replace all <select> with selected text
                const selects = clone.querySelectorAll("select");
                selects.forEach(select => {
                    const selectedText = select.options[select.selectedIndex]?.text || '';
                    const textNode = document.createTextNode(selectedText);
                    select.parentNode.replaceChild(textNode, select);
                });


                // ✅ Remove unnecessary columns (e.g., checkbox column, action column)
                removeColumns(clone, [5]); // Adjust column indexes if needed

                // ✅ Export to Excel
                const wb = XLSX.utils.table_to_book(clone, {
                    sheet: "Astrologers Price Change List"
                });
                XLSX.writeFile(wb, 'astrologers_price_change.xlsx');

                $btn.prop('disabled', false).html(originalHtml);
            }, 100);
        }


        let currentPage = 1;
        let searchTimeout;

        // Function to fetch Astrologers data
        function fetchAstrologers(page = 1) {
            currentPage = page;
            let perPage = document.getElementById('recordsPerPage').value || 50;
            const search = $('#search').val();
            $.ajax({
                url: "{{ route('admin.astrologer-price-offer-list') }}?page=" + page + "&per_page=" + perPage,
                type: 'GET',
                data: {
                    search: search,
                },
                success: function(response) {
                    $('#astrolgoer-table-wrapper').html(response.html);
                    populatePageDropdown();
                    hideLoader();
                },
                error: function() {
                    $('#astrolgoer-table-wrapper').html('<div class="text-danger">Failed to load data</div>');
                    hideLoader();
                }
            });
        }

        // Populate the page dropdown with page numbers
        function populatePageDropdown() {
            let perPage = document.getElementById('recordsPerPage').value || 50;
            $.ajax({
                url: "{{ route('admin.astrologer-price-offer-list') }}?per_page=" + perPage,
                type: 'GET',
                data: {
                    search: $('#search').val(),

                },
                success: function(response) {
                    const wrapper = $('<div>').html(response.html);
                    const pageLinks = wrapper.find('.pagination a');
                    const totalPages = Math.max(...pageLinks.map(function() {
                        const page = new URLSearchParams($(this).attr('href').split('?')[1]).get(
                            'page');
                        return parseInt(page) || 1;
                    }).get());

                    const dropdown = $('#page-dropdown');
                    dropdown.empty();
                    for (let i = 1; i <= totalPages; i++) {
                        dropdown.append(
                            `<option value="${i}" ${i == currentPage ? 'selected' : ''}>${i}</option>`);
                    }
                }
            });
        }

        // Dropdown change for records per page
        document.getElementById('recordsPerPage').addEventListener('change', function() {
            showLoader();
            fetchAstrologers(1);
        });


        $('#search').on('input', function() {
            clearTimeout(searchTimeout);

            if ($(this).val().trim() == '') {
                showLoader(); // Show loader only when search is empty
            }
            searchTimeout = setTimeout(() => {
                fetchAstrologers(1);
            }, 800);
        });


        // Page dropdown change
        $('#page-dropdown').on('change', function() {
            const selectedPage = $(this).val();
            showLoader();
            fetchAstrologers(selectedPage);
        });

        // Pagination links click
        $(document).on('click', '.pagination a', function(e) {
            e.preventDefault();
            const page = new URLSearchParams($(this).attr('href').split('?')[1]).get('page');
            if (page) {
                showLoader();
                fetchAstrologers(page);
            }
        });

        // Initial load
        $(document).ready(function() {
            fetchAstrologers();
        });
    </script>
@endpush
