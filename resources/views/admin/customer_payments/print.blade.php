<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Customer Payment Ledger</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        @page {
            size: A4 portrait;
            margin: 0;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            background: #ffffff;
            color: #0f172a;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        /* Bootstrap utilities used inside print-header component */
        .bg-danger {
            background-color: #dc3545 !important;
            color: #ffffff !important;
        }

        .text-white {
            color: #ffffff !important;
        }

        .text-danger {
            color: #dc3545 !important;
        }

        .p-1 {
            padding: 2px 6px !important;
        }

        .rounded {
            border-radius: 4px !important;
        }

        .cp-doc-bundle {
            width: 210mm;
            margin: 0;
            padding: 0;
            page-break-after: always;
            break-after: page;
        }

        .cp-doc-bundle:last-child {
            page-break-after: auto;
            break-after: auto;
        }

        .cp-a4-sheet {
            position: relative;
            width: 210mm;
            min-height: 296.5mm;
            background: linear-gradient(180deg, #dff3ff 0%, #eef9ff 14%, #f8fdff 55%, #e6f6ff 100%);
            color: #0f172a;
            padding: 6mm 7mm 7mm 7mm;
        }

        .cp-watermark {
            position: absolute;
            top: 0;
            right: 0;
            left: 0;
            height: 296.5mm;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            z-index: 50;
        }

        .cp-watermark img {
            width: 78%;
            max-height: 46%;
            opacity: 0.13;
            object-fit: contain;
            mix-blend-mode: multiply;
        }

        .cp-sheet-inner {
            position: relative;
            z-index: 2;
        }

        /* PrintHeader Component Overrides */
        .cp-header-slot {
            margin-bottom: 4px;
        }

        .cp-a4-sheet .header-wrap {
            display: flex !important;
            flex-direction: row !important;
            align-items: center !important;
            justify-content: flex-start !important;
            padding-bottom: 5px !important;
            margin-bottom: 5px !important;
            border-bottom: 2px solid #1e3a8a !important;
            width: 100% !important;
        }

        .cp-a4-sheet .header-logo {
            width: 18% !important;
            flex: 0 0 18% !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
        }

        .cp-a4-sheet .logo-image {
            display: block !important;
            width: 100% !important;
            max-height: 52px !important;
            object-fit: contain !important;
        }

        .cp-a4-sheet .iso {
            display: block !important;
            font-size: 7.5px !important;
            font-weight: 700 !important;
            margin-top: 3px !important;
            text-align: center !important;
        }

        .cp-a4-sheet .header-text {
            width: 82% !important;
            flex: 0 0 82% !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
        }

        .cp-a4-sheet .company-title {
            font-size: 19px !important;
            font-weight: 900 !important;
            color: #000000 !important;
            margin-bottom: 2px !important;
            line-height: 1.1 !important;
            text-align: center !important;
        }

        .cp-a4-sheet .cin-text {
            font-size: 9.5px !important;
            font-weight: 700 !important;
            margin-bottom: 3px !important;
        }

        .cp-a4-sheet .small-text {
            font-size: 9.5px !important;
            line-height: 1.25 !important;
            color: #000000 !important;
            text-align: center !important;
        }

        /* Sub-Header: Customer ID (Left) + Project Details (Right) */
        .cp-top-id-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 6px;
        }

        .cp-top-id-group {
            display: flex;
            align-items: center;
            gap: 6px;
            flex: 0 0 42%;
        }

        .cp-top-proj-group {
            flex: 1 1 56%;
            justify-content: flex-end;
        }

        .cp-top-id-lbl {
            font-size: 9.2px;
            font-weight: 800;
            color: #1e3a8a;
            white-space: nowrap;
        }

        .cp-top-id-box {
            flex: 1 1 auto;
            background: #ffffff;
            border: 1.2px solid #64748b;
            border-radius: 4px;
            padding: 3px 8px;
            min-height: 22px;
            font-size: 9.5px;
            font-weight: 800;
            color: #0f172a;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* 5-Column Property Matrix (Rows 1 & 2) */
        .cp-matrix-5 {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 5px;
            margin-bottom: 6px;
        }

        .cp-cell {
            border: 1px solid #64748b;
            border-radius: 4px;
            background: rgba(255, 255, 255, 0.94);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .cp-cell-lbl {
            background: #dcebf7;
            color: #1e3a8a;
            font-size: 7.8px;
            font-weight: 800;
            text-align: center;
            padding: 2.5px 3px;
            border-bottom: 1px solid #94a3b8;
            line-height: 1.15;
        }

        .cp-cell-val {
            font-size: 8.8px;
            font-weight: 600;
            color: #0f172a;
            text-align: center;
            padding: 3.5px 3px;
            min-height: 21px;
            display: flex;
            align-items: center;
            justify-content: center;
            line-height: 1.2;
            word-break: break-word;
        }

        .cp-val-bold {
            font-weight: 700;
        }

        .cp-val-accent {
            font-weight: 800;
            color: #1e3a8a;
            font-size: 9.2px;
        }

        /* Middle Split */
        .cp-middle-split {
            display: flex;
            gap: 6px;
            margin-bottom: 6px;
            align-items: stretch;
        }

        .cp-left-col {
            flex: 1 1 80%;
            display: flex;
            flex-direction: column;
            gap: 5px;
            min-width: 0;
        }

        .cp-area-row-4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 5px;
        }

        .cp-customer-card {
            flex: 1 1 auto;
            border: 1.2px solid #64748b;
            border-radius: 5px;
            background: rgba(255, 255, 255, 0.94);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .cp-cust-card-hdr {
            background: #dcebf7;
            color: #1e3a8a;
            font-size: 9.2px;
            font-weight: 800;
            text-align: center;
            letter-spacing: 0.6px;
            padding: 3.5px 6px;
            border-bottom: 1px solid #94a3b8;
        }

        .cp-cust-card-body {
            padding: 5px 9px 6px 9px;
            flex: 1 1 auto;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .cp-info-line {
            display: flex;
            flex-wrap: wrap;
            align-items: baseline;
            gap: 6px;
            padding: 3.5px 0;
            border-bottom: 1px solid #cbd5e1;
            font-size: 9px;
            line-height: 1.3;
        }

        .cp-info-line.cp-no-border {
            border-bottom: none;
            padding-bottom: 1px;
        }

        .cp-line-3 .cp-field-pair {
            flex: 1 1 30%;
            display: flex;
            gap: 4px;
            min-width: 0;
        }

        .cp-lbl {
            color: #1e3a8a;
            font-weight: 700;
            white-space: nowrap;
            font-size: 8.6px;
        }

        .cp-val {
            color: #0f172a;
            font-weight: 600;
            word-break: break-word;
        }

        .cp-val-lg {
            font-size: 10px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: 0.15px;
        }

        .cp-address-box {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 3px 8px;
            padding: 4px 0;
            border-bottom: 1px solid #cbd5e1;
        }

        .cp-addr-item {
            font-size: 8.4px;
            line-height: 1.25;
            display: flex;
            gap: 3px;
            align-items: baseline;
        }

        .cp-addr-lbl {
            color: #1e3a8a;
            font-weight: 700;
            white-space: nowrap;
        }

        .cp-addr-val {
            color: #0f172a;
            font-weight: 600;
            word-break: break-word;
        }

        /* Right Rail */
        .cp-right-rail {
            flex: 0 0 20%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 4px;
        }

        .cp-rail-banner {
            background: #1e1b4b;
            color: #ffffff;
            font-size: 9px;
            font-weight: 800;
            text-align: center;
            letter-spacing: 0.5px;
            padding: 4.5px 4px;
            border-radius: 4px;
        }

        .cp-rail-box {
            border: 1px solid #64748b;
            border-radius: 4px;
            background: rgba(255, 255, 255, 0.94);
            overflow: hidden;
        }

        .cp-rail-box.cp-rail-highlight {
            border-color: #1e3a8a;
        }

        .cp-rail-lbl {
            background: #dcebf7;
            color: #1e3a8a;
            font-size: 7.7px;
            font-weight: 800;
            text-align: center;
            padding: 2.2px 3px;
            border-bottom: 1px solid #94a3b8;
        }

        .cp-rail-highlight .cp-rail-lbl {
            background: #1e3a8a;
            color: #ffffff;
            border-bottom-color: #1e3a8a;
        }

        .cp-rail-val {
            font-size: 9px;
            font-weight: 600;
            color: #0f172a;
            text-align: center;
            padding: 3.5px 4px;
            min-height: 21px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .cp-val-cost {
            font-size: 9.8px;
            font-weight: 800;
            color: #1e3a8a;
        }

        /* 11-Column Hierarchy Table */
        .cp-hierarchy-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 6px;
            background: rgba(255, 255, 255, 0.94);
        }

        .cp-hierarchy-table th {
            background: #0284c7;
            color: #ffffff;
            font-size: 8px;
            font-weight: 800;
            text-align: center;
            padding: 4px 2px;
            border: 1px solid #0369a1;
        }

        .cp-hierarchy-table td {
            border: 1px solid #64748b;
            text-align: center;
            vertical-align: top;
            padding: 3.5px 2px;
            height: 32px;
            word-break: break-word;
        }

        .cp-hier-name {
            font-size: 7.3px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.15;
        }

        .cp-hier-id {
            font-size: 6.5px;
            font-weight: 600;
            color: #1d4ed8;
            line-height: 1.15;
            margin-top: 1px;
        }

        .cp-hier-sep {
            border-top: 1px dashed #cbd5e1;
            margin: 2px 0;
        }

        .cp-hier-empty {
            font-size: 8px;
            color: #94a3b8;
        }

        /* Banner */
        .cp-ledger-banner-wrap {
            text-align: center;
            margin: 3px 0 5px 0;
        }

        .cp-ledger-banner {
            display: inline-block;
            background: #dc2626;
            color: #ffffff;
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: 1px;
            padding: 3px 22px;
            border-radius: 999px;
        }

        /* 8-Column Payment Ledger Table */
        .cp-ledger-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            background: rgba(255, 255, 255, 0.95);
            margin-bottom: 6px;
        }

        .cp-ledger-table thead {
            display: table-header-group;
        }

        .cp-ledger-table tfoot {
            display: table-row-group;
        }

        .cp-ledger-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .cp-ledger-table thead th {
            background: #0284c7;
            color: #ffffff;
            font-size: 8.4px;
            font-weight: 800;
            text-align: center;
            vertical-align: middle;
            padding: 5px 3px;
            border: 1px solid #0369a1;
            line-height: 1.18;
        }

        .cp-ledger-table tbody td {
            border: 1px solid #64748b;
            padding: 4px 4px;
            font-size: 8.6px;
            color: #0f172a;
            vertical-align: middle;
            height: 22px;
            line-height: 1.2;
            word-break: break-word;
        }

        .cp-ledger-table tbody tr:nth-child(even) {
            background: rgba(240, 249, 255, 0.6);
        }

        .cp-ledger-table tbody tr.cp-row-debit {
            background: rgba(254, 242, 242, 0.88);
        }

        .cp-ledger-table tbody tr.cp-row-penalty {
            background: #fee2e2 !important;
        }

        .cp-ledger-table tbody tr.cp-row-penalty td.cp-penalty-val {
            color: #dc2626 !important;
            font-weight: 800 !important;
            border-color: #ef4444 !important;
        }

        .cp-tc {
            text-align: center;
        }

        .cp-tr {
            text-align: right;
        }

        .cp-fw-600 {
            font-weight: 700;
        }

        .cp-tx-cell {
            font-size: 8px !important;
            color: #334155 !important;
        }

        .cp-credit-val {
            font-weight: 700;
            color: #065f46 !important;
        }

        .cp-debit-val {
            font-weight: 700;
            color: #b91c1c !important;
        }

        .cp-bal-val {
            font-weight: 800;
            color: #1e3a8a !important;
        }

        .cp-verified-cell {
            padding: 2px 3px !important;
        }

        .cp-approver-sig-img {
            max-height: 18px;
            max-width: 100%;
            object-fit: contain;
            display: block;
            margin: 0 auto 1px auto;
        }

        .cp-approver-name {
            font-size: 7.4px;
            font-weight: 700;
            color: #1e293b;
            line-height: 1.1;
        }

        .cp-ledger-table tfoot tr.cp-total-row td {
            background: #dcebf7;
            border: 1.2px solid #0369a1;
            font-weight: 800;
            font-size: 8.8px;
            padding: 5px 4px;
            color: #0f172a;
        }

        .cp-total-lbl {
            color: #1e3a8a !important;
            letter-spacing: 0.3px;
            padding-right: 6px !important;
        }

        .cp-tx-count {
            font-size: 7.8px !important;
            color: #334155 !important;
            font-weight: 700 !important;
        }

        .cp-net-bal {
            color: #1e3a8a !important;
            font-size: 9.2px !important;
        }

        .cp-summary-strip {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
            background: rgba(255, 255, 255, 0.94);
            border: 1px solid #64748b;
            border-radius: 5px;
            padding: 5px 10px;
            font-size: 8.6px;
            break-inside: avoid;
        }

        .cp-sum-item {
            display: inline-flex;
            align-items: baseline;
            gap: 4px;
        }

        .cp-sum-lbl {
            color: #475569;
            font-weight: 600;
        }

        .cp-sum-val {
            font-weight: 800;
            color: #0f172a;
        }

        .cp-text-green {
            color: #047857;
        }

        .cp-text-red {
            color: #b91c1c;
        }

        .cp-text-navy {
            color: #1e3a8a;
        }
    </style>
</head>

<body>
    @foreach ($documents as $doc)
        @include('admin.customer_payments._ledger_sheet', ['doc' => $doc])
    @endforeach
</body>

</html>
