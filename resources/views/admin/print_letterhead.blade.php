<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>{{ $records['letter_title'] ?? 'Letterhead Print' }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;600;700&display=swap"
        rel="stylesheet">
    <style>
        body {
            background: #e9ecef;
            font-family: 'Noto Sans Devanagari', 'Segoe UI', 'DejaVu Sans', Tahoma, Geneva, Verdana, sans-serif !important;
            color: #000;
        }

        /* =======================================================
           A4 PERFECT SIZE (SCREEN VIEW)
           ======================================================= */
        .voucher-box {
            width: 210mm;
            min-height: 297mm;
            margin: 20px auto;
            padding: 5mm 5mm 3mm 5mm;
            border: 1px solid #ccc;
            background: #fff;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.15);
            box-sizing: border-box;
            position: relative;
        }

        img {
            max-width: 100%;
            height: auto;
        }

        /* REF & DATE */
        .ref-date-row {
            display: flex;
            justify-content: space-between;
            font-weight: 700;
            font-size: 13px;
            margin: 8px 0 14px;
            position: relative;
            z-index: 2;
        }

        /* TITLE */
        .voucher-heading {
            text-align: center;
            font-size: 18px;
            font-weight: 800;
            margin-bottom: 14px;
            letter-spacing: 1px;
            text-decoration: underline;
            position: relative;
            z-index: 2;
        }

        /* =======================================================
           PROFESSIONAL "TO" TABLE FIX
           ======================================================= */
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 12px;
            position: relative;
            z-index: 2;
        }

        .info-table th,
        .info-table td {
            border: 1px solid #000;
            padding: 5px 8px;
            vertical-align: middle;
        }

        .info-table th {
            background-color: #f0f0f0 !important;
            font-weight: 700;
            color: #000;
            width: 15%;
        }

        .info-table td {
            font-weight: 600;
            color: #333;
        }

        /* =======================================================
           SUMMERNOTE / TINYMCE TEXT FIX (Line Height & Alignment)
           ======================================================= */
        .summernote-content {
            font-size: 14px;
            word-wrap: break-word;
            overflow-wrap: break-word;
            line-height: 1.4 !important;
            text-align: justify;
            position: relative;
            z-index: 2;
            margin-bottom: 0 !important;
            padding-bottom: 0 !important;
        }

        .summernote-content p,
        .summernote-content div,
        .summernote-content p.MsoNormal {
            margin-bottom: 6px !important;
            line-height: 1.4 !important;
        }

        .summernote-content>*:last-child,
        .summernote-content p:last-child,
        .summernote-content div:last-child {
            margin-bottom: 0 !important;
            padding-bottom: 0 !important;
        }

        .summernote-content table {
            width: 100% !important;
            border-collapse: collapse !important;
            margin: 8px 0 !important;
            table-layout: auto !important;
        }

        .summernote-content th,
        .summernote-content td {
            border: 1px solid #000 !important;
            padding: 5px 8px !important;
            text-align: left;
            vertical-align: top;
        }

        /* WATERMARK (Light & Clean — Screen View) */
        .watermark {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            z-index: 1;
        }

        .watermark img {
            width: 100%;
            max-width: 600px;
            opacity: 0.08 !important;
        }

        /* =======================================================
           MASTER PRINT TABLE FIX
           ======================================================= */
        .main-print-table {
            width: 100%;
            border-collapse: collapse;
            border: none;
            margin: 0;
            position: relative;
            z-index: 2;
        }

        .main-print-table>thead>tr>td,
        .main-print-table>tbody>tr>td,
        .main-print-table>tfoot>tr>td {
            border: none;
            padding: 0;
            background: transparent;
        }

        /* MINIMUM FOOTER SPACER */
        .footer-spacer {
            height: 34px !important;
            line-height: 1 !important;
        }

        /* FOOTER NOTE (Screen View) */
        .print-footer {
            font-size: 10.5px;
            line-height: 1.3;
            border-top: 1px solid #000;
            padding-top: 4px !important;
            padding-bottom: 2px !important;
            margin-top: 6px !important;
            margin-bottom: 0 !important;
            text-align: justify;
            color: #333;
            position: relative;
            z-index: 2;
            background: transparent;
        }

        /* =======================================================
           PRINT MEDIA FIXES (Multi-Page + Bulk Print Safe)
           ======================================================= */
        @media print {
            @page {
                size: A4 portrait;
                margin: 10mm 14mm 8mm 14mm !important;
            }

            body {
                background: #fff !important;
                margin: 0;
                padding: 0;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .no-print {
                display: none !important;
            }

            .voucher-box {
                width: 100% !important;
                min-height: auto !important;
                height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                box-shadow: none !important;
                background: transparent !important;
            }

            /* Light watermark (opacity applied directly on img for Chrome Print reliability) */
            .watermark {
                position: fixed !important;
                inset: 0 !important;
                width: 100vw !important;
                height: 100vh !important;
                transform: none !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                opacity: 1 !important;
                z-index: 0 !important;
            }

            .watermark img {
                width: 100% !important;
                max-width: 600px !important;
                opacity: 0.08 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .info-table th {
                background-color: #e9ecef !important;
                -webkit-print-color-adjust: exact;
            }

            .summernote-content p,
            .summernote-content li,
            .summernote-content tr,
            .summernote-content h1,
            .summernote-content h2,
            .summernote-content h3,
            .summernote-content h4,
            .summernote-content h5,
            .summernote-content h6,
            .info-table tr {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }

            .summernote-content td {
                display: table-cell !important;
                width: auto !important;
            }

            .footer-spacer {
                height: 32px !important;
            }

            .print-footer {
                position: fixed !important;
                bottom: 0 !important;
                left: 0 !important;
                right: 0 !important;
                height: auto !important;
                max-height: 32px !important;
                background: #fff !important;
                margin-top: 0 !important;
                padding-top: 3px !important;
                padding-bottom: 0 !important;
                border-top: 1px solid #000 !important;
                font-size: 10px !important;
                line-height: 1.25 !important;
                z-index: 9999 !important;
            }
        }
    </style>
</head>

<body>

    <div class="voucher-box">

        @if (empty($isBulkPrint))
            <div class="watermark">
                <img id="Img" src="{{ $absoluteWatermark ?? asset('uploads/harihomes1-logo.png') }}"
                    class="mr-2" />
            </div>
        @endif

        <x-print-header :company="$companyForHeader" :branch="$branchForHeader" />

        <div class="ref-date-row mt-2">
            <div>Ref No : {{ $records['ref_no'] }}</div>
            <div>Date : {{ date('d/m/Y', strtotime($records['letter_date'])) }}</div>
        </div>

        <div class="voucher-heading text-uppercase">
            {{ $records['letter_title'] ?? 'LETTERHEAD' }}
        </div>

        @if (strtolower($records['emp_code'] ?? '') !== 'manual')
            @if (strtolower($records['emp_code'] ?? '') === 'all' || empty($records['paid_to_id']))
                <div class="mb-2">
                    <b>To,</b><br>
                    <b class="fs-6">{{ $records['emp_code'] ?? 'All' }}</b>
                </div>
            @else
                <b>To,</b>
                <table class="info-table mt-1">
                    <tr>
                        <th>Name</th>
                        <td>{{ $records['paid_to_name'] }}</td>

                        <th>Code</th>
                        <td>{{ $records['paid_to_id'] }}</td>

                        <th>Designation</th>
                        <td>{{ $records['paid_to_designation'] }}</td>
                    </tr>
                    <tr>
                        <th>{{ $records['paid_to_doj_label'] ?? 'Date of Joining' }}</th>
                        <td>{{ !empty($records['paid_to_doj']) && $records['paid_to_doj'] !== '-' ? \Carbon\Carbon::createFromFormat(str_contains($records['paid_to_doj'], '/') ? 'd/m/Y' : 'Y-m-d', substr($records['paid_to_doj'], 0, 10))->format('d/m/Y') : '-' }}
                        </td>

                        <th>Mobile</th>
                        <td>{{ $records['paid_to_mobile'] }}</td>

                        <th>{{ $records['paid_to_relation_label'] ?? "Father's Name" }}</th>
                        <td>{{ $records['paid_to_relation'] }}</td>
                    </tr>
                    <tr>
                        <th>Address</th>
                        <td colspan="5">{{ $records['paid_to_address'] }}</td>
                    </tr>
                </table>
            @endif
        @endif

        <table class="main-print-table">
            <thead>
                <tr>
                    <td>
                        <div style="height: 4px;"></div>
                    </td>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div class="summernote-content">
                            {!! $records['message'] !!}
                        </div>
                    </td>
                </tr>
            </tbody>
            <tfoot>
                <tr>
                    <td>
                        <div class="footer-spacer"></div>
                    </td>
                </tr>
            </tfoot>
        </table>

        @if (empty($isBulkPrint))
            <div class="print-footer">
                <b>Note <sup class="text-danger">*</sup></b> This document is issued strictly for the use of authorized
                company employees/members only. It shall not be deemed legally valid or enforceable without the physical
                signature of an authorized signatory and the official company seal
            </div>
        @endif
    </div>
</body>

</html>
