<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Customer Sale Agreement</title>
    <link href="https://fonts.googleapis.com/css2?family=Caladea:ital,wght@0,400;0,700;1,400;1,700&display=swap"
        rel="stylesheet">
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

        .agreement-doc-bundle {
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
            font-size: 12pt;
            line-height: 1.48;
            padding: 5mm 14mm 30mm 14mm;
            overflow: hidden;
            page-break-after: always;
            break-after: page;
        }

        .a4-sheet strong,
        .a4-sheet b {
            font-weight: 700;
            color: #000000;
        }

        .agreement-doc-bundle:last-child .a4-sheet:last-child {
            page-break-after: auto;
            break-after: auto;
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
            opacity: 0.12;
            object-fit: contain;
        }

        .a4-header {
            position: relative;
            z-index: 2;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 11pt;
            font-weight: 700;
            color: #000000;
            padding: 0;
            margin: 0 -9mm 2mm -9mm;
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

        /* Page 1: Rs. 100 Notary Stamp Paper Exact Proportions */
        .notary-stamp-gap {
            height: 122mm;
        }

        .page-1-content {
            font-size: 12.5pt;
            line-height: 1.54;
        }

        .agreement-main-title {
            text-align: center;
            font-size: 18pt;
            font-weight: 700;
            text-decoration: underline;
            text-underline-offset: 3px;
            letter-spacing: 0.2px;
            margin-bottom: 2.5mm;
            color: #000000;
        }

        .ag-para-center {
            text-align: center;
            margin: 0 0 6mm 0;
            color: #000000;
        }

        .ag-para-left {
            text-align: justify;
            margin: 0 0 6mm 0;
            color: #000000;
        }

        .ag-first-indent {
            text-indent: 14mm;
        }

        .ag-p1-intro {
            font-weight: 400;
            margin-bottom: 6mm;
        }

        .ag-para {
            text-align: justify;
            margin: 0 0 4.5mm 0;
            color: #000000;
        }

        .ag-indent {
            text-indent: 10mm;
        }

        .ag-full-bold {
            font-weight: 700;
            color: #000000;
        }

        .vendors-gap {
            height: 12mm;
        }

        .party-label-center {
            text-align: center;
            font-weight: 700;
            font-size: 12.5pt;
            color: #000000;
        }

        .mb-3 {
            margin-bottom: 4.5mm;
        }

        .mt-2 {
            margin-top: 3mm;
        }

        .mt-3 {
            margin-top: 5mm;
        }

        /* Page 2 */
        .page-2-content {
            font-size: 12pt;
            line-height: 1.46;
        }

        .in-favour-title {
            text-align: center;
            font-weight: 900;
            font-size: 16pt;
            text-decoration: underline;
            text-underline-offset: 3px;
            letter-spacing: 0.3px;
            -webkit-text-stroke: 0.35px #000000;
            margin-bottom: 4.5mm;
            color: #000000;
        }

        .vendee-details-left {
            text-align: left;
            text-indent: 14mm;
            font-weight: 700;
            font-size: 12pt;
            line-height: 1.46;
            margin: 0 0 3.5mm 0;
            color: #000000;
        }

        .vendee-party-left {
            text-align: left;
            text-indent: 14mm;
            font-weight: 700;
            font-size: 12pt;
            color: #000000;
        }

        /* Page 3 Static Villa Schedules */
        .page-3-content {
            font-size: 9.5pt;
            line-height: 1.24;
        }

        .section-heading {
            font-weight: 700;
            font-size: 10.2pt;
            margin-top: 2mm;
            margin-bottom: 1mm;
            color: #000000;
        }

        .sub-heading {
            font-weight: 700;
            font-size: 9.5pt;
            margin-top: 1.2mm;
            margin-bottom: 0.2mm;
            color: #000000;
        }

        .spec-line {
            padding-left: 5mm;
            margin-bottom: 0.25mm;
        }

        .compact-list {
            margin: 0 0 1.8mm 0;
            padding-left: 7mm;
        }

        .compact-list li {
            margin-bottom: 0.35mm;
        }

        /* Page 4 Clauses 1 to 12 */
        .page-4-content {
            font-size: 10.4pt;
            line-height: 1.32;
        }

        .page-4-content .ag-para {
            margin-bottom: 3mm;
        }

        .clauses-list {
            margin: 0;
            padding-left: 6.5mm;
            text-align: justify;
        }

        .clauses-list li {
            margin-bottom: 2.4mm;
        }

        .page-4-content .clauses-list li {
            margin-bottom: 1.7mm;
        }

        /* Page 5 */
        .page-5-content {
            font-size: 11.8pt;
            line-height: 1.46;
        }

        .schedule-title {
            text-align: center;
            font-weight: 700;
            font-size: 13pt;
            text-decoration: underline;
            text-underline-offset: 2px;
            margin: 6.5mm 0 4mm;
            color: #000000;
        }

        .boundary-table {
            width: 100%;
            border-collapse: collapse;
            margin: 4mm 0 6mm;
        }

        .boundary-table td.b-pair {
            width: 50%;
            padding: 2mm 4mm 2mm 0;
            font-weight: 700;
            font-size: 11.8pt;
            vertical-align: top;
            color: #000000;
        }

        .sig-row-three {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            padding: 0 4mm;
            margin-top: 18mm;
            margin-bottom: 20mm;
            font-weight: 700;
            font-size: 12pt;
            color: #000000;
        }

        .sig-row-three .sig-cell {
            text-align: center;
        }

        .witness-row-two {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 38mm;
            margin-top: 0;
            margin-bottom: 16mm;
            color: #000000;
        }

        .witness-row-two .witness-cell {
            font-weight: 400;
            font-size: 11.8pt;
        }

        .party-row-two {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 18mm;
            margin-top: 0;
            margin-bottom: 12mm;
            color: #000000;
        }

        .party-row-two .party-cell {
            font-weight: 700;
            font-size: 12pt;
        }

        .customer-note-box {
            margin-top: 10mm;
            padding-top: 2mm;
        }

        .note-text {
            margin: 0 0 10mm 0;
            text-align: justify;
            font-size: 11.5pt;
            color: #000000;
        }

        .customer-sig-line {
            text-align: right;
            font-weight: 700;
            font-size: 11.5pt;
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
            @include('admin.customer_agreements._document_pages', ['doc' => $doc])
        @endif
    @endforeach
</body>

</html>
