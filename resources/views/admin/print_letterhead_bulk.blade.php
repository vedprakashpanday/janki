<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Print Letterheads ({{ count($bulkItems) }})</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            background: #e2e8f0;
            font-family: Arial, sans-serif;
        }

        .no-print-toolbar {
            position: sticky;
            top: 0;
            z-index: 9999;
            background: #0f172a;
            color: #fff;
            padding: 10px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        .bulk-sheet-wrapper {
            background: #fff;
            margin: 18px auto;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
            page-break-after: always;
            break-after: page;
        }

        .bulk-sheet-wrapper:last-child {
            page-break-after: auto;
            break-after: auto;
        }

        @media print {
            body {
                background: #fff !important;
            }

            .no-print-toolbar {
                display: none !important;
            }

            .bulk-sheet-wrapper {
                margin: 0 !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>

<body>
    <div class="no-print-toolbar">
        <div>
            <strong>Bulk Print Preview:</strong> {{ count($bulkItems) }} Letterhead(s) Selected
        </div>
        <div style="display:flex; gap:10px;">
            <button onclick="window.print()"
                style="background:#16a34a; color:#fff; border:none; padding:8px 18px; border-radius:6px; font-weight:bold; cursor:pointer;">
                Print All ({{ count($bulkItems) }})
            </button>
            <button onclick="window.close()"
                style="background:#475569; color:#fff; border:none; padding:8px 14px; border-radius:6px; cursor:pointer;">
                Close
            </button>
        </div>
    </div>

    @foreach ($bulkItems as $item)
        <div class="bulk-sheet-wrapper">
            @include('admin.print_letterhead', [
                'records' => $item['records'],
                'companyForHeader' => $item['companyForHeader'],
                'branchForHeader' => $item['branchForHeader'],
            ])
        </div>
    @endforeach
</body>

</html>
