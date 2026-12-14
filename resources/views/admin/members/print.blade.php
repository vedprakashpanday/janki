<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Members List</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 15px;
            background: #e5e7eb;
        }

        .no-print {
            max-width: 210mm;
            margin: 0 auto 12px auto;
            text-align: right;
        }

        .print-btn {
            padding: 8px 18px;
            background: #1A365D;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            font-size: 13px;
        }

        /* A4 Page Container */
        .print-page {
            width: 210mm;
            min-height: 297mm;
            height: 297mm;
            margin: 0 auto 16px auto;
            padding: 10mm 10mm 16mm 10mm;
            background: #fff;
            position: relative;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.12);
            page-break-after: always;
            break-after: page;
        }

        .print-page:last-child {
            page-break-after: auto;
            break-after: auto;
        }

        /* Watermark per page */
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            opacity: 0.08;
            z-index: 0;
            pointer-events: none;
            width: 420px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .page-content {
            position: relative;
            z-index: 1;
        }

        .list-title {
            text-align: center;
            text-decoration: underline;
            margin: 12px 0 10px 0;
            font-size: 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        table,
        th,
        td {
            border: 1px solid #000;
        }

        thead {
            display: table-header-group;
        }

        tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        th {
            background-color: #f2f2f2;
            padding: 7px 6px;
            text-align: left;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        td {
            padding: 5px 6px;
            vertical-align: middle;
        }

        .text-center {
            text-align: center;
        }

        /* Footer at bottom of every page */
        .page-footer {
            position: absolute;
            bottom: 8mm;
            left: 10mm;
            right: 10mm;
            border-top: 1px solid #cbd5e1;
            padding-top: 4px;
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            color: #334155;
            z-index: 2;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 0;
            }

            body {
                padding: 0;
                background: #fff;
            }

            .no-print {
                display: none !important;
            }

            .print-page {
                margin: 0;
                box-shadow: none;
                width: 210mm;
                height: 297mm;
            }
        }
    </style>
</head>

<body>
    <div class="no-print">
        <button class="print-btn" onclick="window.print()">Print Document</button>
    </div>

    <!-- Hidden Source Data for JS Paginator -->
    <div id="printSource" style="position: absolute; left: -9999px; width: 190mm; visibility: hidden;">
        <div id="srcHeader">
            <x-print-header :company="$company" :branch="$branch" />
            <h3 class="list-title">MEMBERS LIST</h3>
        </div>

        <table id="srcTable">
            <thead>
                <tr>
                    <th class="text-center" style="width: 38px;">S.No</th>
                    <th style="width: 95px;">Member ID</th>
                    <th>Name</th>
                    <th style="width: 85px;">Mobile</th>
                    <th>Designation</th>
                    <th>Company</th>
                    <th class="text-center" style="width: 60px;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($members as $index => $member)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td>{{ $member->member_id }}</td>
                        <td>{{ strtoupper($member->member_name ?? $member->full_name) }}</td>
                        <td>{{ $member->mobile }}</td>
                        <td class="text-center">
                            {{ is_object($member->designation) ? strtoupper($member->designation->designation_name) : strtoupper($member->designation ?? 'N/A') }}
                        </td>
                        <td>{{ $member->company ? strtoupper($member->company->company_name) : 'N/A' }}</td>
                        <td class="text-center">{{ ucfirst($member->status) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center">No Members Found</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Paginated A4 Pages Container -->
    <div id="pagesContainer"></div>

    <script>
        (function() {
            const watermarkSrc = @json($company && $company->company_logo ? asset($company->company_logo) : asset('uploads/harihomes1-logo.png'));
            const printDate = new Date().toLocaleDateString('en-IN', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric'
            });

            function buildPaginatedPages() {
                const container = document.getElementById('pagesContainer');
                const srcHeader = document.getElementById('srcHeader');
                const srcTable = document.getElementById('srcTable');
                const theadHtml = srcTable.querySelector('thead').outerHTML;
                const rows = Array.from(srcTable.querySelectorAll('tbody tr'));

                container.innerHTML = '';

                // Measure usable A4 height in px (297mm - 10mm top - 16mm bottom - 8mm safety buffer)
                const probe = document.createElement('div');
                probe.style.height = '263mm';
                probe.style.position = 'absolute';
                probe.style.visibility = 'hidden';
                document.body.appendChild(probe);
                const maxPageContentHeight = probe.offsetHeight;
                document.body.removeChild(probe);

                const headerHeight = srcHeader.offsetHeight;
                const theadHeight = srcTable.querySelector('thead').offsetHeight;
                const rowHeights = rows.map(r => r.offsetHeight);

                const pages = [];
                let currentRows = [];
                let usedHeight = headerHeight + theadHeight + 10;

                rows.forEach((row, idx) => {
                    const rH = rowHeights[idx] || 28;
                    const limit = maxPageContentHeight;

                    if (currentRows.length > 0 && (usedHeight + rH) > limit) {
                        pages.push(currentRows);
                        currentRows = [row.outerHTML];
                        // Agle pages par header nahi, sirf thead + rows aayenge
                        usedHeight = theadHeight + rH + 10;
                    } else {
                        currentRows.push(row.outerHTML);
                        usedHeight += rH;
                    }
                });

                if (currentRows.length > 0 || pages.length === 0) {
                    pages.push(currentRows);
                }

                const totalPages = pages.length;

                pages.forEach((pageRows, pageIndex) => {
                    const pageDiv = document.createElement('div');
                    pageDiv.className = 'print-page';

                    pageDiv.innerHTML = `
                        <img src="${watermarkSrc}" class="watermark" alt="Watermark">
                        <div class="page-content">
                            ${pageIndex === 0 ? srcHeader.innerHTML : ''}
                            <table>
                                ${theadHtml}
                                <tbody>${pageRows.join('')}</tbody>
                            </table>
                        </div>
                        <div class="page-footer">
                            <span>Printed on: ${printDate}</span>
                            <strong>Page ${pageIndex + 1} of ${totalPages}</strong>
                        </div>
                    `;
                    container.appendChild(pageDiv);
                });
            }

            window.addEventListener('load', buildPaginatedPages);
        })();
    </script>
</body>

</html>
