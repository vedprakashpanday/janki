<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Customer Allotment Letter</title>
    <link href="https://fonts.googleapis.com/css2?family=Caladea:ital,wght@0,400;0,700;1,400;1,700&display=swap"
        rel="stylesheet">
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
            color: #000000;
            font-family: 'Cambria', 'Caladea', 'Liberation Serif', Georgia, serif;
            -webkit-font-smoothing: antialiased;
        }

        /* Bootstrap utility helpers used inside print-header component */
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

        .mb-2 {
            margin-bottom: 2.5mm !important;
        }

        .allotment-doc-bundle {
            width: 210mm;
            margin: 0;
            padding: 0;
        }

        .a4-sheet {
            position: relative;
            width: 210mm;
            height: 296.8mm;
            background: #ffffff;
            color: #000000;
            font-family: 'Cambria', 'Caladea', 'Liberation Serif', Georgia, serif;
            font-size: 11pt;
            line-height: 1.42;
            padding: 6mm 14mm 30mm 14mm;
            overflow: hidden;
            page-break-after: always;
            break-after: page;
        }

        .a4-sheet strong,
        .a4-sheet b {
            font-weight: 700;
            color: #000000;
        }

        .allotment-doc-bundle:last-child .a4-sheet:last-child {
            page-break-after: auto;
            break-after: auto;
        }

        /* PrintHeader Component Styling */
        .allotment-header-slot {
            position: relative;
            z-index: 2;
            font-family: 'Inter', Arial, sans-serif;
        }

        .a4-sheet .header-wrap {
            display: flex !important;
            flex-direction: row !important;
            align-items: center !important;
            justify-content: flex-start !important;
            padding-bottom: 6px !important;
            margin-bottom: 8px !important;
            border-bottom: 2px solid #000 !important;
            width: 100% !important;
        }

        .a4-sheet .header-logo {
            width: 20% !important;
            flex: 0 0 20% !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
        }

        .a4-sheet .logo-image {
            display: block !important;
            width: 100% !important;
            max-height: 60px !important;
            object-fit: contain !important;
        }

        .a4-sheet .iso {
            display: block !important;
            font-size: 8px !important;
            font-weight: 700 !important;
            margin-top: 3px !important;
            text-align: center !important;
        }

        .a4-sheet .header-text {
            width: 80% !important;
            flex: 0 0 80% !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
        }

        .a4-sheet .company-title {
            font-size: 20px !important;
            font-weight: 900 !important;
            color: #000 !important;
            margin-bottom: 3px !important;
            line-height: 1.1 !important;
            text-align: center !important;
        }

        .a4-sheet .cin-text {
            font-size: 10px !important;
            font-weight: 700 !important;
            margin-bottom: 3px !important;
        }

        .a4-sheet .small-text {
            font-size: 10px !important;
            line-height: 1.3 !important;
            color: #000 !important;
            text-align: center !important;
        }

        .a4-watermark {
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            z-index: 0;
        }

        .a4-watermark img {
            width: 88%;
            max-height: 48%;
            opacity: 0.11;
            object-fit: contain;
        }

        .a4-top-pageno {
            position: relative;
            z-index: 2;
            text-align: right;
            font-size: 9.5pt;
            font-weight: 700;
            margin: 0 -9mm 1.5mm -9mm;
            color: #000000;
        }

        .a4-header {
            position: relative;
            z-index: 2;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 10.5pt;
            font-weight: 700;
            color: #000000;
            padding: 0;
            margin: 0 -9mm 3mm -9mm;
            /* 14mm - 9mm = left/right 5mm */
        }

        .a4-content {
            position: relative;
            z-index: 2;
            color: #000000;
        }

        .a4-footer {
            position: absolute;
            bottom: 6mm;
            left: 5mm;
            right: 5mm;
            padding-top: 2mm;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 6mm;
            font-size: 10pt;
            font-weight: 700;
            color: #000000;
            z-index: 2;
        }

        .a4-footer:not(:has(.footer-sig-item)) {
            justify-content: flex-end;
        }

        .footer-sig-item {
            min-width: 38mm;
            border-top: 1px solid #000000;
            padding-top: 1mm;
            text-align: center;
            font-size: 9pt;
            font-weight: 700;
            line-height: 1.1;
            color: #000000;
        }

        .footer-page-no {
            white-space: nowrap;
            font-size: 10pt;
            font-weight: 700;
            line-height: 1.1;
            color: #000000;
        }

        .al-letterhead-gap {
            height: 110px;
            width: 100%;
        }

        /* Page 1 */
        .al-page-1-content {
            font-size: 10.6pt;
            line-height: 1.38;
        }

        .al-ref-date-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 10.5pt;
            margin-bottom: 3mm;
            color: #000000;
        }

        .al-main-title {
            text-align: center;
            font-size: 15pt;
            font-weight: 700;
            text-decoration: underline;
            text-underline-offset: 3px;
            margin-bottom: 3.5mm;
            color: #000000;
        }

        .al-para-center {
            text-align: center;
            margin: 0 0 3.2mm 0;
            color: #000000;
        }

        .al-para-left {
            text-align: left;
            margin: 0 0 3.2mm 0;
            color: #000000;
        }

        .al-first-indent {
            text-indent: 14mm;
        }

        .al-party-center {
            text-align: center;
            font-weight: 700;
            font-size: 10.8pt;
            margin: 2.5mm 0 3mm 0;
            color: #000000;
        }

        .al-in-favour-title {
            text-align: center;
            font-weight: 900;
            font-size: 14pt;
            text-decoration: underline;
            text-underline-offset: 3px;
            -webkit-text-stroke: 0.3px #000000;
            margin: 2mm 0 2.5mm 0;
            color: #000000;
        }

        .al-vendee-left {
            text-align: left;
            text-indent: 14mm;
            font-weight: 700;
            margin: 0 0 2mm 0;
            color: #000000;
        }

        .al-vendee-party-left {
            text-align: left;
            text-indent: 14mm;
            font-weight: 700;
            margin: 0 0 3.5mm 0;
            color: #000000;
        }

        .al-para {
            text-align: justify;
            margin: 0 0 3.5mm 0;
            color: #000000;
        }

        .al-indent {
            text-indent: 10mm;
        }

        .al-full-bold {
            font-weight: 700;
            color: #000000;
        }

        /* Page 2 */
        .al-page-2-content {
            font-size: 10.2pt;
            line-height: 1.32;
        }

        .al-section-heading {
            font-weight: 700;
            font-size: 11pt;
            margin-top: 3mm;
            margin-bottom: 1.5mm;
            text-decoration: underline;
            color: #000000;
        }

        .al-sub-heading {
            font-weight: 700;
            font-size: 10.2pt;
            margin-top: 1.8mm;
            margin-bottom: 0.3mm;
            color: #000000;
        }

        .al-spec-line {
            padding-left: 5mm;
            margin-bottom: 0.3mm;
        }

        .al-compact-list {
            margin: 0 0 2.2mm 0;
            padding-left: 7mm;
        }

        .al-compact-list li {
            margin-bottom: 0.5mm;
        }

        /* Page 3 */
        .al-page-3-content {
            font-size: 10.4pt;
            line-height: 1.34;
        }

        .al-clauses-list {
            margin: 0 0 2.5mm 0;
            padding-left: 6.5mm;
            text-align: justify;
        }

        .al-clauses-list li {
            margin-bottom: 1.8mm;
        }

        /* Page 4 */
        .al-page-4-content {
            font-size: 10.8pt;
            line-height: 1.38;
        }

        .al-sig-row-four {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            padding: 0 2mm;
            margin-top: 22mm;
            margin-bottom: 14mm;
            font-weight: 700;
            font-size: 11.2pt;
            color: #000000;
        }

        .al-sig-row-four .al-sig-cell {
            text-align: center;
        }

        .al-customer-note-box {
            margin-top: 8mm;
        }

        .al-note-text {
            margin: 0 0 10mm 0;
            text-align: justify;
            font-size: 10.8pt;
            color: #000000;
        }

        .al-customer-sig-line {
            text-align: right;
            font-weight: 700;
            font-size: 11pt;
            color: #000000;
        }

        .ag-split-first {
            margin-bottom: 0 !important;
        }

        .ag-split-justify {
            text-align-last: justify !important;
        }

        .ag-split-cont {
            text-indent: 0 !important;
            margin-top: 0 !important;
        }

        .ag-split-li-cont {
            list-style: none !important;
            counter-increment: none !important;
        }
    </style>
</head>

<body>
    @foreach ($documents as $doc)
        @if (!empty($doc['custom_html']))
            {!! $doc['custom_html'] !!}
        @else
            @include('admin.customer_agreements._allotment_pages', ['doc' => $doc])
        @endif
    @endforeach
</body>

</html>
