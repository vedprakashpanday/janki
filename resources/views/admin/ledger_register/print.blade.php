@php
    $meta = $report['meta'] ?? [];
    $blocks = $report['blocks'] ?? [];
    $reportType = $meta['report_type'] ?? 'all_expense';
    $reportTitle = $meta['report_title'] ?? 'LEDGER REGISTER';
    $subtitle = $meta['subtitle'] ?? '';
    $isAllTime = !empty($meta['period']['is_all_time']);
    $periodLabel = $meta['period']['period_label'] ?? 'All Time';
    $generatedAt = $meta['generated_at'] ?? now()->format('d M Y, h:i A');

    // Wide registers in Landscape; Portrait for Child Ledger, HOA, Landowner & Agent
    $isLandscape = in_array(
        $reportType,
        ['all_expense', 'customer', 'person', 'commission_register', 'tds_register'],
        true,
    );

    // Selected Ledger / HOA ka exact naam heading mein (generic "LEDGER REGISTER" nahi)
    $displayHeading = $reportTitle;
    $displaySubline = $subtitle;

    if ($reportType === 'child_ledger') {
        if (str_contains($subtitle, '→')) {
            [$hoaPart, $childPart] = explode('→', $subtitle, 2);
            $displayHeading = trim($childPart);
            $displaySubline = 'Head of Account: ' . trim($hoaPart);
        } else {
            $displayHeading = $subtitle !== '' ? $subtitle : $reportTitle;
            $displaySubline = '';
        }
    } elseif ($reportType === 'head_of_account') {
        $displayHeading = $subtitle !== '' ? $subtitle : $reportTitle;
        $displaySubline = '';
    }

    // Dynamic Save-As PDF Title (<title>)
    $docPeriodTag = $isAllTime ? 'All' : $periodLabel;
    if ($reportType === 'all_expense') {
        $docBaseName = 'All Expense Register' . ($subtitle && $subtitle !== 'All Companies' ? ' - ' . $subtitle : '');
    } elseif ($reportType === 'child_ledger') {
        $docBaseName = str_replace('→', ' - ', $subtitle !== '' ? $subtitle : $displayHeading);
    } elseif ($reportType === 'head_of_account') {
        $docBaseName = $subtitle !== '' ? $subtitle : $displayHeading;
    } elseif ($reportType === 'commission_register') {
        $docBaseName = ($subtitle !== '' ? $subtitle . ' - ' : '') . 'Commission Register';
    } elseif ($reportType === 'tds_register') {
        $docBaseName = ($subtitle !== '' ? $subtitle . ' - ' : '') . 'TDS Register';
    } else {
        $docBaseName = $subtitle !== '' ? $subtitle : $reportTitle;
    }
    $pdfDocumentTitle = trim($docBaseName) . ' | ' . trim($docPeriodTag);

    $fmtMoney = function ($val) {
        return '₹' . number_format((float) ($val ?? 0), 2);
    };

    $fmtCell = function ($val) {
        $n = (float) ($val ?? 0);
        return $n > 0 ? '₹' . number_format($n, 2) : '-';
    };
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $pdfDocumentTitle }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #e2e8f0;
            color: #0f172a;
            margin: 0;
            padding: 0;
        }

        .print-toolbar {
            width: {{ $isLandscape ? '289mm' : '202mm' }};
            max-width: 96vw;
            margin: 10px auto;
            background: #ffffff;
            padding: 9px 16px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.08);
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        /* Off-screen exact-width staging container for accurate row height measurement */
        #rawStaging {
            position: absolute;
            left: -99999px;
            top: 0;
            visibility: hidden;
            width: {{ $isLandscape ? '280mm' : '193mm' }};
            pointer-events: none;
        }

        /* Exact A4 Page Container */
        .sheet-page {
            width: {{ $isLandscape ? '289mm' : '202mm' }};
            height: {{ $isLandscape ? '198mm' : '285mm' }};
            margin: 10px auto;
            background: #ffffff;
            padding: 3mm 4.5mm 2.5mm;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.12);
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
        }

        .sheet-watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 300px;
            max-width: 50%;
            opacity: 0.07;
            pointer-events: none;
            z-index: 0;
        }

        .sheet-top {
            position: relative;
            z-index: 1;
            flex-shrink: 0;
        }

        .sheet-content {
            position: relative;
            z-index: 1;
            flex: 1 1 auto;
            overflow: hidden;
        }

        /* Report Title Strip (Shown ONLY on Page 1 of each company block) */
        .reg-title-bar {
            text-align: center;
            border-top: 1.5px solid #0f2a52;
            border-bottom: 1.5px solid #0f2a52;
            background: rgba(238, 244, 255, 0.8);
            padding: 3px 8px;
            margin: 3px 0 5px;
        }

        .reg-title-main {
            font-size: 13px;
            font-weight: 900;
            letter-spacing: 0.7px;
            color: #0f2a52;
            text-transform: uppercase;
            margin: 0;
        }

        .reg-title-meta {
            font-size: 10px;
            font-weight: 600;
            color: #334155;
            margin-top: 1px;
        }

        /* Balanced Full-Page Table Styling */
        .reg-table {
            width: 100%;
            border-collapse: collapse;
            font-size: {{ $isLandscape ? '9.5px' : '9.8px' }};
            line-height: {{ $isLandscape ? '1.26' : '1.28' }};
            background: transparent;
        }

        .reg-table th,
        .reg-table td {
            border: 1px solid #334155;
            padding: {{ $isLandscape ? '3px 4.5px' : '3.2px 4.5px' }};
            vertical-align: middle;
            background: transparent;
            word-break: break-word;
        }

        .reg-table thead th {
            background: rgba(241, 245, 249, 0.92) !important;
            color: #0f2a52;
            font-weight: 800;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.2px;
            padding: 3.5px 4px;
            word-break: normal;
            overflow-wrap: normal;
            line-height: 1.2;
        }

        .reg-table tfoot th,
        .reg-table .subtotal-row td {
            background: rgba(241, 245, 249, 0.92) !important;
            font-weight: 800;
            color: #0f172a;
            padding: 3.5px 4.5px;
        }

        .reg-table .group-header-row td {
            background: rgba(219, 234, 254, 0.82) !important;
            font-weight: 800;
            color: #0f2a52;
            font-size: 10.2px;
            padding: 3.5px 6px;
        }

        /* 2-Side Print Summary Box (Commission | T.D.S.) */
        .dual-sum-cell {
            padding: 5px !important;
            background: #ffffff !important;
        }

        .dual-sum-flex {
            display: flex;
            gap: 8px;
            width: 100%;
            align-items: stretch;
        }

        .dual-sum-box {
            flex: 1 1 50%;
            width: 50%;
            border: 1px solid #0f2a52;
            background: #fdfefe;
            display: flex;
            flex-direction: column;
        }

        .dual-sum-head {
            background: #0f2a52;
            color: #ffffff;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            padding: 3px 7px;
            text-align: left;
        }

        .dual-sum-body {
            padding: 4px 7px;
            font-size: 9px;
            line-height: 1.35;
        }

        .dual-sum-line {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            border-bottom: 1px dotted #cbd5e1;
            padding: 2px 0;
        }

        .dual-sum-line:last-child {
            border-bottom: none;
        }

        .row-excluded {
            opacity: 0.55;
        }

        .row-excluded .amt-strike {
            text-decoration: line-through;
        }

        /* Structured Profile Box (Landowner / Agent / Commission / TDS Register) */
        .land-title-wrap {
            text-align: center;
            margin: 3px 0 5px;
        }

        .land-title-pill {
            display: inline-block;
            border: 1.8px solid #0f2a52;
            background: #ffffff;
            color: #0f2a52;
            font-size: 13px;
            font-weight: 900;
            letter-spacing: 1px;
            padding: 2px 26px;
            border-radius: 18px;
            text-transform: uppercase;
        }

        .land-profile-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5px;
            font-size: 10px;
        }

        .land-profile-grid td {
            padding: 2.2px 4px;
            border-bottom: 1px dotted #475569;
            vertical-align: bottom;
        }

        .land-lbl {
            font-weight: 700;
            color: #334155;
            white-space: nowrap;
            width: 1%;
            padding-right: 5px !important;
        }

        .land-val {
            font-weight: 700;
            color: #0f172a;
            text-transform: uppercase;
        }

        .land-divider-row td {
            border-bottom: 1.8px solid #0f2a52 !important;
            padding-bottom: 3.5px !important;
        }

        .rakwa-boxes {
            display: inline-flex;
            align-items: center;
            vertical-align: middle;
        }

        .rakwa-box {
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-width: 28px;
            height: 22px;
            border: 1px solid #0f2a52;
            margin-left: -1px;
            padding: 0 3px;
            font-size: 9.2px;
            font-weight: 800;
            line-height: 1;
            background: #ffffff;
        }

        .rakwa-box small {
            font-size: 6.5px;
            font-weight: 700;
            color: #64748b;
            line-height: 1;
            margin-bottom: 1px;
        }

        .blank-mini-box {
            display: inline-block;
            min-width: 44px;
            height: 19px;
            border: 1px solid #0f2a52;
            vertical-align: middle;
            text-align: center;
            font-size: 9.2px;
            font-weight: 800;
            line-height: 17px;
            padding: 0 4px;
            background: #ffffff;
        }

        .cust-profile-box {
            border: 1px solid #334155;
            border-radius: 5px;
            padding: 4px 7px;
            margin-bottom: 5px;
            font-size: 10px;
            background: rgba(248, 250, 252, 0.85);
        }

        /* GUARANTEED BOTTOM SIGNATURE FOOTER ON EVERY PAGE */
        .sheet-footer {
            position: relative;
            z-index: 1;
            flex-shrink: 0;
            margin-top: auto;
            padding-top: 3px;
            border-top: 1px dashed #94a3b8;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }

        .sig-box {
            width: 28%;
            text-align: center;
        }

        .sig-space {
            height: 22px;
            width: 100%;
        }

        .sig-line {
            border-top: 1.3px solid #0f2a52;
            padding-top: 2.5px;
            font-size: 9.8px;
            font-weight: 800;
            color: #0f2a52;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .page-counter-box {
            width: 36%;
            text-align: center;
            padding-bottom: 1px;
        }

        .page-counter-main {
            font-size: 10.2px;
            font-weight: 800;
            color: #0f2a52;
        }

        .page-counter-sub {
            font-size: 8.5px;
            font-weight: 600;
            color: #64748b;
            margin-top: 1px;
        }

        @media print {
            @page {
                size: A4 {{ $isLandscape ? 'landscape' : 'portrait' }};
                margin: 4mm;
            }

            html,
            body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
                height: auto !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .no-print,
            #rawStaging {
                display: none !important;
            }

            .sheet-page {
                width: 100% !important;
                height: {{ $isLandscape ? '198mm' : '285mm' }} !important;
                min-height: {{ $isLandscape ? '198mm' : '285mm' }} !important;
                max-height: {{ $isLandscape ? '198mm' : '285mm' }} !important;
                margin: 0 !important;
                padding: 3mm 4mm 2.5mm !important;
                box-shadow: none !important;
                overflow: hidden !important;
                page-break-after: auto !important;
                break-after: auto !important;
                page-break-inside: avoid;
                break-inside: avoid;
            }

            .sheet-page+.sheet-page {
                page-break-before: always !important;
                break-before: page !important;
            }
        }
    </style>
</head>

<body>
    <!-- PRINT TOOLBAR -->
    <div class="print-toolbar no-print">
        <div>
            <strong class="text-primary">{{ $displayHeading }}</strong>
            @if ($displaySubline)
                <span class="text-muted small ms-2">({{ $displaySubline }})</span>
            @endif
            <span class="badge bg-info-subtle text-dark border ms-2" id="totalPagesBadge">Calculating pages...</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button type="button" id="btnTriggerPrint" onclick="window.print()"
                class="btn btn-dark btn-sm fw-bold px-4 shadow-sm" disabled>
                <i class="fas fa-print me-1"></i> Print Register
            </button>
            <button type="button" onclick="window.close()" class="btn btn-outline-danger btn-sm fw-bold px-3">
                Close
            </button>
        </div>
    </div>

    <!-- FINAL PAGINATED PAGES RENDER HERE -->
    <div id="paginatedOutput">
        @if (empty($blocks))
            <div class="sheet-page justify-content-center align-items-center text-center">
                <div>
                    <h5 class="fw-bold text-muted">No Transactions Found</h5>
                    <p class="small text-muted mb-0">{{ $displayHeading }} &bull; {{ $periodLabel }}</p>
                </div>
            </div>
        @else
            <div class="text-center py-5 no-print" id="paginationLoader">
                <div class="spinner-border text-primary mb-2" role="status"></div>
                <div class="small fw-semibold text-muted">Preparing exact A4 pages with signatures...</div>
            </div>
        @endif
    </div>

    <!-- STAGING AREA (Exact DOM Measurement -> Auto-Removed After Pagination) -->
    @if (!empty($blocks))
        <div id="rawStaging">
            @foreach ($blocks as $bIdx => $blk)
                @php
                    $compModel = $blk['company_model'] ?? null;
                    $compMeta = $blk['company'] ?? [];
                    $watermarkUrl = !empty($compMeta['company_logo'])
                        ? $compMeta['company_logo']
                        : asset('image/harihomes1-logo.png');
                @endphp

                <div class="raw-block" data-report-type="{{ $reportType }}" data-watermark="{{ $watermarkUrl }}"
                    data-company-code="{{ $compMeta['company_code'] ?? '' }}" data-generated-at="{{ $generatedAt }}">

                    <!-- 1. COMPANY HEADER & TITLE TEMPLATE (ONLY RENDERED ON PAGE 1 OF EACH COMPANY BLOCK) -->
                    <div class="tpl-header">
                        @if ($compModel)
                            <x-print-header :company="$compModel" :branch="null" />
                        @else
                            <div class="text-center border-bottom border-2 border-dark pb-1 mb-1">
                                <h5 class="fw-bold mb-0">{{ $compMeta['company_name'] ?? 'Company' }}</h5>
                            </div>
                        @endif

                        @if ($reportType === 'all_expense')
                            <div class="reg-title-bar">
                                <h1 class="reg-title-main">ALL EXPENSE REGISTER</h1>
                                <div class="reg-title-meta">
                                    Period: {{ $periodLabel }} &nbsp;|&nbsp; Company:
                                    {{ $compMeta['company_name'] ?? '' }}
                                </div>
                            </div>
                        @elseif ($reportType === 'commission_register')
                            <div class="land-title-wrap">
                                <span class="land-title-pill">COMMISSION REGISTER</span>
                            </div>
                        @elseif ($reportType === 'tds_register')
                            <div class="land-title-wrap">
                                <span class="land-title-pill">T.D.S REGISTER</span>
                            </div>
                        @elseif ($reportType === 'landowner' || $reportType === 'agent')
                            @php $p = $blk['profile'] ?? []; @endphp
                            <div class="land-title-wrap">
                                <span class="land-title-pill">{{ $p['title'] ?? $reportTitle }}</span>
                            </div>
                        @else
                            <div class="reg-title-bar">
                                <h1 class="reg-title-main">{{ $displayHeading }}</h1>
                                <div class="reg-title-meta">
                                    @if ($displaySubline !== '')
                                        {{ $displaySubline }} &nbsp;|&nbsp;
                                    @endif
                                    Period: {{ $periodLabel }}
                                </div>
                            </div>
                        @endif
                    </div>

                    <!-- 2. FIRST-PAGE PROFILE BOX (Commission / TDS / Landowner / Agent / Customer) -->
                    <div class="tpl-profile">
                        @if ($reportType === 'commission_register')
                            @php $p = $blk['profile'] ?? []; @endphp
                            <table class="land-profile-grid">
                                <tr>
                                    <td class="land-lbl">Associate Name/ ID</td>
                                    <td class="land-val" colspan="5">{{ $p['name'] ?? '-' }}
                                        ({{ $p['person_code'] ?? '' }})
                                    </td>
                                    <td class="land-lbl">Designation</td>
                                    <td class="land-val" colspan="3">{{ $p['designation'] ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="land-lbl">Father's / Husband Name</td>
                                    <td class="land-val" colspan="5">{{ $p['father_spouse'] ?? '-' }}</td>
                                    <td class="land-lbl">Moh./Vill.</td>
                                    <td class="land-val" colspan="3">{{ $p['moh_vill'] ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="land-lbl">Ward</td>
                                    <td class="land-val">{{ $p['ward'] ?? '-' }}</td>
                                    <td class="land-lbl">Panchayat</td>
                                    <td class="land-val" colspan="2">{{ $p['panchayat'] ?? '-' }}</td>
                                    <td class="land-lbl">P.O.</td>
                                    <td class="land-val">{{ $p['po'] ?? '-' }}</td>
                                    <td class="land-lbl">P.S.</td>
                                    <td class="land-val" colspan="2">{{ $p['ps'] ?? '-' }}</td>
                                </tr>
                                <tr class="land-divider-row">
                                    <td class="land-lbl">Block/Circle</td>
                                    <td class="land-val">{{ $p['block_circle'] ?? '-' }}</td>
                                    <td class="land-lbl">District</td>
                                    <td class="land-val">{{ $p['district'] ?? '-' }}</td>
                                    <td class="land-lbl">State</td>
                                    <td class="land-val">{{ $p['state'] ?? '-' }}</td>
                                    <td class="land-lbl">Pin</td>
                                    <td class="land-val">{{ $p['pin'] ?? '-' }}</td>
                                    <td class="land-lbl">Cont.No.</td>
                                    <td class="land-val">{{ $p['contact_no'] ?? '-' }}</td>
                                </tr>
                            </table>
                        @elseif ($reportType === 'tds_register')
                            @php $p = $blk['profile'] ?? []; @endphp
                            <table class="land-profile-grid">
                                <tr>
                                    <td class="land-lbl">Associate Name &amp; ID</td>
                                    <td class="land-val" colspan="5">{{ $p['name'] ?? '-' }}
                                        ({{ $p['person_code'] ?? '' }})</td>
                                    <td class="land-lbl">Designation</td>
                                    <td class="land-val" colspan="3">{{ $p['designation'] ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="land-lbl">Father's / Husband Name</td>
                                    <td class="land-val" colspan="6">{{ $p['father_spouse'] ?? '-' }}</td>
                                    <td class="land-lbl">DOB</td>
                                    <td class="land-val" colspan="2">{{ $p['dob'] ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="land-lbl">Moh./Vill.</td>
                                    <td class="land-val" colspan="3">{{ $p['moh_vill'] ?? '-' }}</td>
                                    <td class="land-lbl">Ward</td>
                                    <td class="land-val">{{ $p['ward'] ?? '-' }}</td>
                                    <td class="land-lbl">Halka/Panchayat</td>
                                    <td class="land-val" colspan="3">{{ $p['panchayat'] ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="land-lbl">P.O.</td>
                                    <td class="land-val" colspan="2">{{ $p['po'] ?? '-' }}</td>
                                    <td class="land-lbl">P.S.</td>
                                    <td class="land-val" colspan="2">{{ $p['ps'] ?? '-' }}</td>
                                    <td class="land-lbl">Block/Circle</td>
                                    <td class="land-val">{{ $p['block_circle'] ?? '-' }}</td>
                                    <td class="land-lbl">District</td>
                                    <td class="land-val">{{ $p['district'] ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="land-lbl">State</td>
                                    <td class="land-val">{{ $p['state'] ?? '-' }}</td>
                                    <td class="land-lbl">Pin</td>
                                    <td class="land-val">{{ $p['pin'] ?? '-' }}</td>
                                    <td class="land-lbl">Cont.No.</td>
                                    <td class="land-val" colspan="2">{{ $p['contact_no'] ?? '-' }}</td>
                                    <td class="land-lbl">Email ID</td>
                                    <td class="land-val" colspan="2" style="text-transform:none;">
                                        {{ $p['email'] ?? '-' }}</td>
                                </tr>
                                <tr class="land-divider-row">
                                    <td class="land-lbl">PAN</td>
                                    <td class="land-val" colspan="4">{{ $p['pan_no'] ?? '-' }}</td>
                                    <td class="land-lbl">Aadhaar No.</td>
                                    <td class="land-val" colspan="4">{{ $p['aadhaar_no'] ?? '-' }}</td>
                                </tr>
                            </table>
                        @elseif ($reportType === 'landowner' || $reportType === 'agent')
                            @php $p = $blk['profile'] ?? []; @endphp
                            <table class="land-profile-grid">
                                <tr>
                                    <td class="land-lbl">{{ $p['name_label'] ?? 'Land Owner Name & ID' }}</td>
                                    <td class="land-val" colspan="9">{{ $p['name'] ?? '-' }}
                                        ({{ $p['person_code'] ?? '' }})</td>
                                </tr>
                                <tr>
                                    <td class="land-lbl">Father's / Husband Name</td>
                                    <td class="land-val" colspan="5">{{ $p['father_spouse'] ?? '-' }}</td>
                                    <td class="land-lbl">Moh./Vill.</td>
                                    <td class="land-val" colspan="3">{{ $p['moh_vill'] ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="land-lbl">Ward</td>
                                    <td class="land-val">{{ $p['ward'] ?? '-' }}</td>
                                    <td class="land-lbl">Panchayat</td>
                                    <td class="land-val" colspan="2">{{ $p['panchayat'] ?? '-' }}</td>
                                    <td class="land-lbl">P.O.</td>
                                    <td class="land-val">{{ $p['po'] ?? '-' }}</td>
                                    <td class="land-lbl">P.S.</td>
                                    <td class="land-val" colspan="2">{{ $p['ps'] ?? '-' }}</td>
                                </tr>
                                <tr class="land-divider-row">
                                    <td class="land-lbl">Block/Circle</td>
                                    <td class="land-val">{{ $p['block_circle'] ?? '-' }}</td>
                                    <td class="land-lbl">District</td>
                                    <td class="land-val">{{ $p['district'] ?? '-' }}</td>
                                    <td class="land-lbl">State</td>
                                    <td class="land-val">{{ $p['state'] ?? '-' }}</td>
                                    <td class="land-lbl">Pin</td>
                                    <td class="land-val">{{ $p['pin'] ?? '-' }}</td>
                                    <td class="land-lbl">Cont.No.</td>
                                    <td class="land-val">{{ $p['contact_no'] ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="land-lbl">Dist.</td>
                                    <td class="land-val" colspan="2">{{ $p['land_dist'] ?? '-' }}</td>
                                    <td class="land-lbl">Circle Block</td>
                                    <td class="land-val" colspan="2">{{ $p['land_block'] ?? '-' }}</td>
                                    <td class="land-lbl">Halka/Panchayat</td>
                                    <td class="land-val" colspan="3">{{ $p['halka_panchayat'] ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="land-lbl">Revenue Village</td>
                                    <td class="land-val" colspan="2">{{ $p['revenue_village'] ?? '-' }}</td>
                                    <td class="land-lbl">Thana No.</td>
                                    <td class="land-val">{{ $p['thana_no'] ?? '-' }}</td>
                                    <td class="land-lbl">Khata New</td>
                                    <td class="land-val">{{ $p['khata_new'] ?? '-' }}</td>
                                    <td class="land-lbl">Kheshra New</td>
                                    <td class="land-val" colspan="2">{{ $p['khesra_new'] ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td colspan="10" style="padding: 3.5px 2px;">
                                        <span class="land-lbl">Rakwa</span>
                                        <span class="rakwa-boxes me-2">
                                            <span
                                                class="rakwa-box"><small>Bigha</small>{{ isset($p['rakwa_bigha']) && $p['rakwa_bigha'] !== '' ? $p['rakwa_bigha'] : '0' }}</span>
                                            <span
                                                class="rakwa-box"><small>Kattha</small>{{ isset($p['rakwa_kattha']) && $p['rakwa_kattha'] !== '' ? $p['rakwa_kattha'] : '0' }}</span>
                                            <span
                                                class="rakwa-box"><small>Dhoor</small>{{ isset($p['rakwa_dhoor']) && $p['rakwa_dhoor'] !== '' ? $p['rakwa_dhoor'] : '0' }}</span>
                                            <span
                                                class="rakwa-box"><small>Kanma</small>{{ isset($p['rakwa_kanma']) && $p['rakwa_kanma'] !== '' ? $p['rakwa_kanma'] : '0' }}</span>
                                        </span>
                                        <span class="land-lbl">Decimal</span>
                                        <span
                                            class="blank-mini-box me-2">{{ isset($p['rakwa_decimal']) && $p['rakwa_decimal'] !== '' ? $p['rakwa_decimal'] : '0' }}</span>
                                        <span class="land-lbl">Bhag (V.)</span>
                                        <span class="blank-mini-box me-2">{{ $p['bhag_no'] ?? '' }}</span>
                                        <span class="land-lbl">Page No.</span>
                                        <span class="blank-mini-box">{{ $p['page_no'] ?? '' }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="land-lbl">Jamabandi No. (Old)</td>
                                    <td class="land-val" colspan="4">{{ $p['jamabandi_old'] ?? '-' }}</td>
                                    <td class="land-lbl">Jamabandi (Computerized)</td>
                                    <td class="land-val" colspan="4">{{ $p['jamabandi_computerized'] ?? '-' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="land-lbl">Rate (Per Katha)</td>
                                    <td class="land-val" colspan="4">{{ $fmtMoney($p['rate_per_katha'] ?? 0) }}
                                    </td>
                                    <td class="land-lbl">Total Land Value</td>
                                    <td class="land-val" colspan="4">{{ $fmtMoney($p['total_land_value'] ?? 0) }}
                                    </td>
                                </tr>
                                @if (!empty($p['landowner_ref']))
                                    <tr>
                                        <td class="land-lbl">Linked Landowner</td>
                                        <td class="land-val" colspan="9">
                                            {{ $p['landowner_ref'] }}
                                            @if (!empty($p['land_id']))
                                                [{{ $p['land_id'] }}]
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                            </table>
                        @elseif ($reportType === 'customer')
                            @php $c = $blk['customer'] ?? []; @endphp
                            <div class="cust-profile-box">
                                <div class="d-flex flex-wrap justify-content-between gap-2">
                                    <div><strong>Customer:</strong> {{ $c['name'] ?? '-' }}
                                        ({{ $c['customer_id'] ?? '-' }})</div>
                                    <div><strong>S/o, W/o:</strong> {{ $c['father_spouse'] ?? '-' }}</div>
                                    <div><strong>Mobile:</strong>
                                        {{ $c['mobile1'] ?? '-' }}{{ !empty($c['mobile2']) && $c['mobile2'] !== '-' ? ' / ' . $c['mobile2'] : '' }}
                                    </div>
                                </div>
                                <div class="mt-1"><strong>Address:</strong> {{ $c['address'] ?? '-' }}</div>
                                @if (!empty($blk['bookings']))
                                    <div class="mt-1 pt-1 border-top">
                                        <strong>Bookings:</strong>
                                        @foreach ($blk['bookings'] as $b)
                                            <span class="me-3">
                                                PB #{{ $b['passbook_no'] }} ({{ $b['booking_number'] }},
                                                {{ $b['total_area'] }} Sqft, Value:
                                                {{ $fmtMoney($b['total_price']) }}, {{ $b['status'] }})
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    <!-- 3. TABLE TEMPLATE (THEAD + ALL TBODY ROWS + GRAND TOTAL TFOOT) -->
                    @if ($reportType === 'all_expense')
                        <table class="reg-table tpl-table" data-page-total-mode="all_expense">
                            <thead>
                                <tr>
                                    <th rowspan="2" class="text-center" style="width: 34px;">Sl No</th>
                                    <th rowspan="2" style="width: 52px;">DV No</th>
                                    <th rowspan="2" style="width: 72px;">DV Date</th>
                                    <th rowspan="2">Receiver Name</th>
                                    <th rowspan="2">Head of Account</th>
                                    <th rowspan="2">Ledger</th>
                                    <th colspan="2" class="text-center">Expense</th>
                                    <th rowspan="2" style="width: 96px;">Authorized Sign</th>
                                </tr>
                                <tr>
                                    <th class="text-end" style="width: 76px;">Cash</th>
                                    <th class="text-end" style="width: 76px;">Bank</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($blk['rows'] ?? [] as $r)
                                    <tr class="{{ !empty($r['is_excluded']) ? 'row-excluded' : '' }}"
                                        data-kind="row" data-excluded="{{ !empty($r['is_excluded']) ? '1' : '0' }}"
                                        data-cash="{{ (float) ($r['cash_amount'] ?? 0) }}"
                                        data-bank="{{ (float) ($r['bank_amount'] ?? 0) }}"
                                        data-total="{{ (float) ($r['amount'] ?? 0) }}">
                                        <td class="text-center fw-bold">{{ $r['sl_no'] }}</td>
                                        <td class="fw-bold text-nowrap">{{ $r['dv_no'] }}</td>
                                        <td class="text-nowrap">{{ $r['voucher_date'] }}</td>
                                        <td>{{ $r['receiver_name'] }}</td>
                                        <td>{{ $r['head_of_account'] }}</td>
                                        <td>{{ $r['ledger_name'] }}</td>
                                        <td class="text-end amt-strike text-nowrap">{{ $fmtCell($r['cash_amount']) }}
                                        </td>
                                        <td class="text-end amt-strike text-nowrap">{{ $fmtCell($r['bank_amount']) }}
                                        </td>
                                        <td>{{ $r['approver_name'] }}</td>
                                    </tr>
                                @empty
                                    <tr data-kind="empty">
                                        <td colspan="9" class="text-center text-muted py-3">No entries found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot class="tpl-grand-tfoot">
                                <tr>
                                    <th colspan="6" class="text-end">Company Grand Total (Active):</th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($blk['totals']['cash'] ?? 0) }}
                                    </th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($blk['totals']['bank'] ?? 0) }}
                                    </th>
                                    <th class="text-end text-nowrap">Total:
                                        {{ $fmtMoney($blk['totals']['total'] ?? 0) }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    @elseif ($reportType === 'child_ledger')
                        <table class="reg-table tpl-table" data-page-total-mode="child_ledger">
                            <thead>
                                <tr>
                                    <th rowspan="2" class="text-center" style="width: 32px;">Sl No</th>
                                    <th rowspan="2" style="width: 50px;">DV No</th>
                                    <th rowspan="2" style="width: 70px;">Date</th>
                                    <th rowspan="2">Paid To</th>
                                    <th colspan="2" class="text-center">Amount Paid</th>
                                    <th rowspan="2" style="width: 88px;">Approved By</th>
                                    <th rowspan="2" class="text-center" style="width: 58px;">Status</th>
                                </tr>
                                <tr>
                                    <th class="text-end" style="width: 76px;">Cash</th>
                                    <th class="text-end" style="width: 76px;">Bank</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($blk['rows'] ?? [] as $r)
                                    <tr class="{{ !empty($r['is_excluded']) ? 'row-excluded' : '' }}"
                                        data-kind="row" data-excluded="{{ !empty($r['is_excluded']) ? '1' : '0' }}"
                                        data-cash="{{ (float) ($r['cash_amount'] ?? 0) }}"
                                        data-bank="{{ (float) ($r['bank_amount'] ?? 0) }}"
                                        data-total="{{ (float) ($r['amount'] ?? 0) }}">
                                        <td class="text-center fw-bold">{{ $r['sl_no'] }}</td>
                                        <td class="fw-bold text-nowrap">{{ $r['dv_no'] }}</td>
                                        <td class="text-nowrap">{{ $r['voucher_date'] }}</td>
                                        <td>{{ $r['receiver_name'] }}</td>
                                        <td class="text-end amt-strike text-nowrap">{{ $fmtCell($r['cash_amount']) }}
                                        </td>
                                        <td class="text-end amt-strike text-nowrap">{{ $fmtCell($r['bank_amount']) }}
                                        </td>
                                        <td>{{ $r['approver_name'] }}</td>
                                        <td class="text-center text-uppercase fw-bold" style="font-size: 8.5px;">
                                            {{ $r['status'] }}</td>
                                    </tr>
                                @empty
                                    <tr data-kind="empty">
                                        <td colspan="8" class="text-center text-muted py-3">No entries found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot class="tpl-grand-tfoot">
                                <tr>
                                    <th colspan="4" class="text-end">Company Grand Total (Active):</th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($blk['totals']['cash'] ?? 0) }}
                                    </th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($blk['totals']['bank'] ?? 0) }}
                                    </th>
                                    <th colspan="2" class="text-end text-nowrap">Total:
                                        {{ $fmtMoney($blk['totals']['total'] ?? 0) }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    @elseif ($reportType === 'head_of_account')
                        <table class="reg-table tpl-table" data-page-total-mode="none">
                            <thead>
                                <tr>
                                    <th rowspan="2" class="text-center" style="width: 32px;">Sl No</th>
                                    <th rowspan="2" style="width: 50px;">DV No</th>
                                    <th rowspan="2" style="width: 70px;">Date</th>
                                    <th rowspan="2">Paid To</th>
                                    <th colspan="2" class="text-center">Amount Paid</th>
                                    <th rowspan="2" style="width: 88px;">Approved By</th>
                                    <th rowspan="2" class="text-center" style="width: 58px;">Status</th>
                                </tr>
                                <tr>
                                    <th class="text-end" style="width: 76px;">Cash</th>
                                    <th class="text-end" style="width: 76px;">Bank</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($blk['ledgers'] ?? [] as $led)
                                    <tr class="group-header-row" data-kind="header">
                                        <td colspan="8">
                                            Ledger: {{ $led['ledger_name'] ?? 'Ledger' }}
                                            @if (!empty($led['ledger_code']))
                                                ({{ $led['ledger_code'] }})
                                            @endif
                                            — {{ $led['totals']['count'] ?? 0 }} Voucher(s)
                                        </td>
                                    </tr>
                                    @foreach ($led['rows'] ?? [] as $r)
                                        <tr class="{{ !empty($r['is_excluded']) ? 'row-excluded' : '' }}"
                                            data-kind="row">
                                            <td class="text-center fw-bold">{{ $r['sl_no'] }}</td>
                                            <td class="fw-bold text-nowrap">{{ $r['dv_no'] }}</td>
                                            <td class="text-nowrap">{{ $r['voucher_date'] }}</td>
                                            <td>{{ $r['receiver_name'] }}</td>
                                            <td class="text-end amt-strike text-nowrap">
                                                {{ $fmtCell($r['cash_amount']) }}</td>
                                            <td class="text-end amt-strike text-nowrap">
                                                {{ $fmtCell($r['bank_amount']) }}</td>
                                            <td>{{ $r['approver_name'] }}</td>
                                            <td class="text-center text-uppercase fw-bold" style="font-size: 8.5px;">
                                                {{ $r['status'] }}</td>
                                        </tr>
                                    @endforeach
                                    <tr class="subtotal-row" data-kind="subtotal">
                                        <td colspan="4" class="text-end">Ledger Subtotal (Active):</td>
                                        <td class="text-end text-nowrap">{{ $fmtMoney($led['totals']['cash'] ?? 0) }}
                                        </td>
                                        <td class="text-end text-nowrap">{{ $fmtMoney($led['totals']['bank'] ?? 0) }}
                                        </td>
                                        <td colspan="2" class="text-end text-nowrap">Total:
                                            {{ $fmtMoney($led['totals']['total'] ?? 0) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="tpl-grand-tfoot">
                                <tr>
                                    <th colspan="4" class="text-end">Company Grand Total (Active):</th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($blk['totals']['cash'] ?? 0) }}
                                    </th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($blk['totals']['bank'] ?? 0) }}
                                    </th>
                                    <th colspan="2" class="text-end text-nowrap">Total:
                                        {{ $fmtMoney($blk['totals']['total'] ?? 0) }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    @elseif ($reportType === 'person')
                        <table class="reg-table tpl-table" data-page-total-mode="none">
                            <thead>
                                <tr>
                                    <th rowspan="2" class="text-center" style="width: 32px;">Sl No</th>
                                    <th rowspan="2" style="width: 50px;">DV No</th>
                                    <th rowspan="2" style="width: 70px;">Date</th>
                                    <th rowspan="2">Head of Account</th>
                                    <th rowspan="2">Ledger</th>
                                    <th rowspan="2" class="text-end" style="width: 72px;">Actual</th>
                                    <th rowspan="2" class="text-end" style="width: 64px;">Cut</th>
                                    <th colspan="2" class="text-center">Amount Paid</th>
                                    <th rowspan="2" style="width: 92px;">Approved By</th>
                                    <th rowspan="2" class="text-center" style="width: 56px;">Status</th>
                                </tr>
                                <tr>
                                    <th class="text-end" style="width: 74px;">Cash</th>
                                    <th class="text-end" style="width: 74px;">Bank</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($blk['sections'] ?? [] as $sec)
                                    @php $hasCut = in_array($sec['type'] ?? '', ['salary', 'commission'], true); @endphp
                                    <tr class="group-header-row" data-kind="header">
                                        <td colspan="11">Section: {{ $sec['title'] ?? 'Payments' }}
                                            ({{ $sec['totals']['count'] ?? 0 }} Voucher(s))
                                        </td>
                                    </tr>
                                    @foreach ($sec['rows'] ?? [] as $r)
                                        <tr class="{{ !empty($r['is_excluded']) ? 'row-excluded' : '' }}"
                                            data-kind="row">
                                            <td class="text-center fw-bold">{{ $r['sl_no'] }}</td>
                                            <td class="fw-bold text-nowrap">{{ $r['dv_no'] }}</td>
                                            <td class="text-nowrap">{{ $r['voucher_date'] }}</td>
                                            <td>{{ $r['head_of_account'] }}</td>
                                            <td>{{ $r['ledger_name'] }}</td>
                                            <td class="text-end text-nowrap">
                                                {{ $hasCut ? $fmtMoney($r['actual_amount']) : '-' }}</td>
                                            <td class="text-end text-nowrap">
                                                {{ $hasCut ? $fmtMoney($r['cut_amount']) : '-' }}</td>
                                            <td class="text-end amt-strike text-nowrap">
                                                {{ $fmtCell($r['cash_amount']) }}</td>
                                            <td class="text-end amt-strike text-nowrap">
                                                {{ $fmtCell($r['bank_amount']) }}</td>
                                            <td>{{ $r['approver_name'] }}</td>
                                            <td class="text-center text-uppercase fw-bold" style="font-size: 8.5px;">
                                                {{ $r['status'] }}</td>
                                        </tr>
                                    @endforeach
                                    <tr class="subtotal-row" data-kind="subtotal">
                                        <td colspan="7" class="text-end">Section Subtotal (Active):</td>
                                        <td class="text-end text-nowrap">{{ $fmtMoney($sec['totals']['cash'] ?? 0) }}
                                        </td>
                                        <td class="text-end text-nowrap">{{ $fmtMoney($sec['totals']['bank'] ?? 0) }}
                                        </td>
                                        <td colspan="2" class="text-end text-nowrap">Total:
                                            {{ $fmtMoney($sec['totals']['total'] ?? 0) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="tpl-grand-tfoot">
                                <tr>
                                    <th colspan="7" class="text-end">Company Grand Total (Active):</th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($blk['totals']['cash'] ?? 0) }}
                                    </th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($blk['totals']['bank'] ?? 0) }}
                                    </th>
                                    <th colspan="2" class="text-end text-nowrap">Total:
                                        {{ $fmtMoney($blk['totals']['total'] ?? 0) }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    @elseif ($reportType === 'commission_register')
                        @php
                            $cTot = $blk['totals'] ?? [];
                            $commTdsVouchers = $blk['tds_vouchers'] ?? [];
                            $commTdsDvSummary = !empty($commTdsVouchers)
                                ? implode(
                                    ', ',
                                    array_map(
                                        fn($tv) => 'DV #' .
                                            $tv['dv_no'] .
                                            ' (' .
                                            $tv['voucher_date'] .
                                            (!empty($tv['mode']) ? ', ' . $tv['mode'] : '') .
                                            '): ' .
                                            $fmtMoney($tv['amount']),
                                        $commTdsVouchers,
                                    ),
                                )
                                : 'None';
                        @endphp
                        <table class="reg-table tpl-table" data-page-total-mode="none">
                            <thead>
                                <tr>
                                    <th rowspan="2" class="text-center" style="width: 3.5%;">S.No</th>
                                    <th rowspan="2" style="width: 8.5%;">Date</th>
                                    <th rowspan="2" style="width: 6%;">D.V. No.</th>
                                    <th colspan="2" class="text-center">Net Commission</th>
                                    <th rowspan="2" class="text-end" style="width: 10.5%;">Gross Comm.</th>
                                    <th rowspan="2" class="text-center" style="width: 11.5%;">T.D.S. D.V. No.</th>
                                    <th rowspan="2" class="text-end" style="width: 10%;">T.D.S. Deducted</th>
                                    <th colspan="2" class="text-center">T.D.S. Paid</th>
                                    <th rowspan="2" class="text-end" style="width: 11%;">Total T.D.S.</th>
                                </tr>
                                <tr>
                                    <th class="text-end" style="width: 9.5%;">Cash</th>
                                    <th class="text-end" style="width: 9.5%;">Bank</th>
                                    <th class="text-end" style="width: 10%;">Cash</th>
                                    <th class="text-end" style="width: 10%;">Bank</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($blk['rows'] ?? [] as $r)
                                    <tr class="{{ !empty($r['is_excluded']) ? 'row-excluded' : '' }}"
                                        data-kind="row">
                                        <td class="text-center fw-bold">{{ $r['sl_no'] }}</td>
                                        <td class="text-nowrap">{{ $r['voucher_date'] }}</td>
                                        <td class="fw-bold text-nowrap">{{ $r['dv_no'] ?? '-' }}</td>
                                        <td class="text-end amt-strike text-nowrap">
                                            {{ $fmtCell($r['net_cash'] ?? 0) }}</td>
                                        <td class="text-end amt-strike text-nowrap">
                                            {{ $fmtCell($r['net_bank'] ?? 0) }}</td>
                                        <td class="text-end amt-strike text-nowrap">
                                            {{ $fmtCell($r['gross_commission'] ?? 0) }}</td>
                                        <td class="text-center">{{ $r['tds_dv_no'] ?? '-' }}</td>
                                        <td class="text-end amt-strike text-nowrap">
                                            {{ $fmtCell($r['tds_deducted'] ?? 0) }}</td>
                                        <td class="text-end text-nowrap">{{ $fmtCell($r['tds_paid_cash'] ?? 0) }}
                                        </td>
                                        <td class="text-end text-nowrap">{{ $fmtCell($r['tds_paid_bank'] ?? 0) }}
                                        </td>
                                        <td class="text-end fw-bold text-nowrap">
                                            {{ $fmtMoney($r['total_tds'] ?? 0) }}</td>
                                    </tr>
                                @empty
                                    <tr data-kind="empty">
                                        <td colspan="11" class="text-center text-muted py-3">No commission entries
                                            found in this period.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot class="tpl-grand-tfoot">
                                <tr>
                                    <th colspan="3" class="text-end">Total (Active):</th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($cTot['net_cash'] ?? 0) }}</th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($cTot['net_bank'] ?? 0) }}</th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($cTot['gross_commission'] ?? 0) }}
                                    </th>
                                    <th></th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($cTot['tds_deducted'] ?? 0) }}</th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($cTot['tds_paid_cash'] ?? 0) }}
                                    </th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($cTot['tds_paid_bank'] ?? 0) }}
                                    </th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($cTot['total_tds'] ?? 0) }}</th>
                                </tr>
                                <tr>
                                    <td colspan="11" class="dual-sum-cell">
                                        <div class="dual-sum-flex">
                                            <div class="dual-sum-box">
                                                <div class="dual-sum-head">Commission Summary</div>
                                                <div class="dual-sum-body">
                                                    <div class="dual-sum-line"><span>Paid Commission
                                                            (Cash)</span><strong>{{ $fmtMoney($cTot['net_cash'] ?? 0) }}</strong>
                                                    </div>
                                                    <div class="dual-sum-line"><span>Paid Commission
                                                            (Bank)</span><strong>{{ $fmtMoney($cTot['net_bank'] ?? 0) }}</strong>
                                                    </div>
                                                    <div class="dual-sum-line"><span>Total Net Commission
                                                            Paid</span><strong>{{ $fmtMoney($cTot['net_commission'] ?? 0) }}</strong>
                                                    </div>
                                                    @if (($cTot['advance_cut'] ?? 0) > 0)
                                                        <div class="dual-sum-line"><span>Advance Cut
                                                                Adjusted</span><strong>{{ $fmtMoney($cTot['advance_cut'] ?? 0) }}</strong>
                                                        </div>
                                                    @endif
                                                    <div class="dual-sum-line"><span>Gross Commission (With
                                                            TDS)</span><strong>{{ $fmtMoney($cTot['gross_commission'] ?? 0) }}</strong>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="dual-sum-box">
                                                <div class="dual-sum-head">T.D.S. Summary</div>
                                                <div class="dual-sum-body">
                                                    <div class="dual-sum-line"><span>Total T.D.S.
                                                            Generated</span><strong>{{ $fmtMoney($cTot['total_tds'] ?? 0) }}</strong>
                                                    </div>
                                                    <div class="dual-sum-line"><span>T.D.S. Paid (Cash /
                                                            Bank)</span><strong>{{ $fmtMoney($cTot['tds_paid_cash'] ?? 0) }}
                                                            / {{ $fmtMoney($cTot['tds_paid_bank'] ?? 0) }}</strong>
                                                    </div>
                                                    <div class="dual-sum-line"><span>Total T.D.S.
                                                            Paid</span><strong>{{ $fmtMoney($cTot['tds_paid'] ?? 0) }}</strong>
                                                    </div>
                                                    <div class="dual-sum-line"><span>Unpaid / Balance
                                                            T.D.S.</span><strong>{{ $fmtMoney($cTot['tds_unpaid'] ?? ($cTot['total_tds'] ?? 0)) }}</strong>
                                                    </div>
                                                    <div class="dual-sum-line"><span>Paid TDS DVs:
                                                            {{ $commTdsDvSummary }}</span></div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    @elseif ($reportType === 'tds_register')
                        @php
                            $tTot = $blk['totals'] ?? [];
                            $tdsRegVouchers = $blk['tds_vouchers'] ?? [];
                            $tdsRegDvSummary = !empty($tdsRegVouchers)
                                ? implode(
                                    ', ',
                                    array_map(
                                        fn($tv) => 'DV #' .
                                            $tv['dv_no'] .
                                            ' (' .
                                            $tv['voucher_date'] .
                                            (!empty($tv['mode']) ? ', ' . $tv['mode'] : '') .
                                            '): ' .
                                            $fmtMoney($tv['amount']),
                                        $tdsRegVouchers,
                                    ),
                                )
                                : 'None';
                        @endphp
                        <table class="reg-table tpl-table" data-page-total-mode="none">
                            <thead>
                                <tr>
                                    <th rowspan="2" class="text-center" style="width: 3%;">S.No</th>
                                    <th rowspan="2" style="width: 8%;">Date</th>
                                    <th rowspan="2" style="width: 5.5%;">D.V. No.</th>
                                    <th rowspan="2" style="width: 7%;">Month/Year</th>
                                    <th colspan="2" class="text-center">Paid Commission</th>
                                    <th rowspan="2" class="text-center" style="width: 6%;">T.D.S. (%)</th>
                                    <th rowspan="2" class="text-end" style="width: 11.5%;">T.D.S. Deducted</th>
                                    <th colspan="2" class="text-center">T.D.S. Paid</th>
                                    <th rowspan="2" class="text-end" style="width: 10%;">Gross T.D.S.</th>
                                    <th rowspan="2" style="width: 13%;">Verified By</th>
                                </tr>
                                <tr>
                                    <th class="text-end" style="width: 9%;">Cash</th>
                                    <th class="text-end" style="width: 9%;">Bank</th>
                                    <th class="text-end" style="width: 9%;">Cash</th>
                                    <th class="text-end" style="width: 9%;">Bank</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($blk['rows'] ?? [] as $r)
                                    <tr class="{{ !empty($r['is_excluded']) ? 'row-excluded' : '' }}"
                                        data-kind="row">
                                        <td class="text-center fw-bold">{{ $r['sl_no'] }}</td>
                                        <td class="text-nowrap">{{ $r['voucher_date'] }}</td>
                                        <td class="fw-bold text-nowrap">{{ $r['dv_no'] ?? '-' }}</td>
                                        <td class="text-nowrap">{{ $r['month_year'] ?? '-' }}</td>
                                        <td class="text-end amt-strike text-nowrap">
                                            {{ $fmtCell($r['comm_cash'] ?? 0) }}</td>
                                        <td class="text-end amt-strike text-nowrap">
                                            {{ $fmtCell($r['comm_bank'] ?? 0) }}</td>
                                        <td class="text-center text-nowrap">
                                            {{ (float) ($r['tds_rate'] ?? 0) > 0 ? number_format((float) $r['tds_rate'], 2) . '%' : '-' }}
                                        </td>
                                        <td class="text-end amt-strike text-nowrap">
                                            {{ $fmtCell($r['tds_deducted'] ?? 0) }}
                                            @if (!empty($r['tds_dv_no']) && $r['tds_dv_no'] !== '-')
                                                <div style="font-size:7.8px; color:#475569;">DV:
                                                    {{ $r['tds_dv_no'] }}</div>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">{{ $fmtCell($r['tds_paid_cash'] ?? 0) }}
                                        </td>
                                        <td class="text-end text-nowrap">{{ $fmtCell($r['tds_paid_bank'] ?? 0) }}
                                        </td>
                                        <td class="text-end fw-bold text-nowrap">
                                            {{ $fmtMoney($r['gross_tds'] ?? 0) }}</td>
                                        <td>{{ $r['verified_by'] ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr data-kind="empty">
                                        <td colspan="12" class="text-center text-muted py-3">No TDS entries found in
                                            this period.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot class="tpl-grand-tfoot">
                                <tr>
                                    <th colspan="4" class="text-end">Total (Active):</th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($tTot['comm_cash'] ?? 0) }}</th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($tTot['comm_bank'] ?? 0) }}</th>
                                    <th></th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($tTot['tds_deducted'] ?? 0) }}</th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($tTot['tds_paid_cash'] ?? 0) }}
                                    </th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($tTot['tds_paid_bank'] ?? 0) }}
                                    </th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($tTot['gross_tds'] ?? 0) }}</th>
                                    <th></th>
                                </tr>
                                <tr>
                                    <td colspan="12" class="dual-sum-cell">
                                        <div class="dual-sum-flex">
                                            <div class="dual-sum-box">
                                                <div class="dual-sum-head">Commission Summary</div>
                                                <div class="dual-sum-body">
                                                    <div class="dual-sum-line"><span>Paid Commission
                                                            (Cash)</span><strong>{{ $fmtMoney($tTot['comm_cash'] ?? 0) }}</strong>
                                                    </div>
                                                    <div class="dual-sum-line"><span>Paid Commission
                                                            (Bank)</span><strong>{{ $fmtMoney($tTot['comm_bank'] ?? 0) }}</strong>
                                                    </div>
                                                    <div class="dual-sum-line"><span>Total Net Commission
                                                            Paid</span><strong>{{ $fmtMoney($tTot['gross_commission'] ?? 0) }}</strong>
                                                    </div>
                                                    @if (($tTot['advance_cut'] ?? 0) > 0)
                                                        <div class="dual-sum-line"><span>Advance Cut
                                                                Adjusted</span><strong>{{ $fmtMoney($tTot['advance_cut'] ?? 0) }}</strong>
                                                        </div>
                                                    @endif
                                                    <div class="dual-sum-line"><span>Gross Commission (With
                                                            TDS)</span><strong>{{ $fmtMoney($tTot['actual_gross'] ?? ($tTot['gross_commission'] ?? 0) + ($tTot['tds_deducted'] ?? 0)) }}</strong>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="dual-sum-box">
                                                <div class="dual-sum-head">T.D.S. Summary</div>
                                                <div class="dual-sum-body">
                                                    <div class="dual-sum-line"><span>Total T.D.S.
                                                            Generated</span><strong>{{ $fmtMoney($tTot['gross_tds'] ?? 0) }}</strong>
                                                    </div>
                                                    <div class="dual-sum-line"><span>T.D.S. Paid (Cash /
                                                            Bank)</span><strong>{{ $fmtMoney($tTot['tds_paid_cash'] ?? 0) }}
                                                            / {{ $fmtMoney($tTot['tds_paid_bank'] ?? 0) }}</strong>
                                                    </div>
                                                    <div class="dual-sum-line"><span>Total T.D.S.
                                                            Paid</span><strong>{{ $fmtMoney($tTot['tds_paid'] ?? 0) }}</strong>
                                                    </div>
                                                    <div class="dual-sum-line"><span>Unpaid / Balance
                                                            T.D.S.</span><strong>{{ $fmtMoney($tTot['tds_unpaid'] ?? ($tTot['gross_tds'] ?? 0)) }}</strong>
                                                    </div>
                                                    <div class="dual-sum-line"><span>Paid TDS DVs:
                                                            {{ $tdsRegDvSummary }}</span></div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    @elseif ($reportType === 'landowner' || $reportType === 'agent')
                        @php $p = $blk['profile'] ?? []; @endphp
                        <table class="reg-table tpl-table" data-page-total-mode="none">
                            <thead>
                                <tr>
                                    <th rowspan="2" class="text-center" style="width: 28px;">S.No.</th>
                                    <th rowspan="2" style="width: 62px;">Date</th>
                                    <th rowspan="2" style="width: 60px;">Pay Mode</th>
                                    <th rowspan="2">Transaction / Cheque No.</th>
                                    <th rowspan="2" style="width: 44px;">D.V.No.</th>
                                    <th rowspan="2" class="text-end" style="width: 64px;">Credit Amt</th>
                                    <th colspan="2" class="text-center">Debit Amount</th>
                                    <th rowspan="2" class="text-end" style="width: 72px;">Total Amt</th>
                                    <th rowspan="2" style="width: 72px;">Verified By</th>
                                </tr>
                                <tr>
                                    <th class="text-end" style="width: 64px;">Cash</th>
                                    <th class="text-end" style="width: 64px;">Bank</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($blk['rows'] ?? [] as $r)
                                    @php
                                        $dCash =
                                            $r['debit_cash'] ?? (!empty($r['is_cash']) ? $r['debit_amount'] ?? 0 : 0);
                                        $dBank =
                                            $r['debit_bank'] ?? (empty($r['is_cash']) ? $r['debit_amount'] ?? 0 : 0);
                                    @endphp
                                    <tr class="{{ !empty($r['is_excluded']) ? 'row-excluded' : '' }}"
                                        data-kind="row">
                                        <td class="text-center fw-bold">{{ $r['sl_no'] }}</td>
                                        <td class="text-nowrap">{{ $r['voucher_date'] }}</td>
                                        <td>{{ $r['payment_mode'] ?? '-' }}</td>
                                        <td>{{ $r['transaction_no'] ?? '-' }}</td>
                                        <td class="fw-bold text-nowrap">{{ $r['dv_no'] }}</td>
                                        <td class="text-end amt-strike text-nowrap">
                                            {{ $fmtCell($r['credit_amount']) }}</td>
                                        <td class="text-end amt-strike text-nowrap">{{ $fmtCell($dCash) }}</td>
                                        <td class="text-end amt-strike text-nowrap">{{ $fmtCell($dBank) }}</td>
                                        <td class="text-end fw-bold text-nowrap">{{ $fmtMoney($r['total_amount']) }}
                                        </td>
                                        <td>{{ $r['verified_by'] ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr data-kind="empty">
                                        <td colspan="10" class="text-center text-muted py-3">No transactions
                                            recorded in this period.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot class="tpl-grand-tfoot">
                                <tr>
                                    <th colspan="5" class="text-end">Total Summary (Active):</th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($blk['totals']['credit'] ?? 0) }}
                                    </th>
                                    <th class="text-end text-nowrap">
                                        {{ $fmtMoney($blk['totals']['debit_cash'] ?? 0) }}</th>
                                    <th class="text-end text-nowrap">
                                        {{ $fmtMoney($blk['totals']['debit_bank'] ?? ($blk['totals']['debit'] ?? 0)) }}
                                    </th>
                                    <th class="text-end text-nowrap">
                                        {{ $fmtMoney($blk['totals']['cumulative_total'] ?? 0) }}</th>
                                    <th></th>
                                </tr>
                                @if (($p['total_land_value'] ?? 0) > 0)
                                    <tr>
                                        <th colspan="8" class="text-end">Remaining Payable Balance (Total Land
                                            Value - Paid):</th>
                                        <th class="text-end text-nowrap">
                                            {{ $fmtMoney($blk['totals']['remaining_value'] ?? 0) }}</th>
                                        <th></th>
                                    </tr>
                                @endif
                            </tfoot>
                        </table>
                    @elseif ($reportType === 'customer')
                        <table class="reg-table tpl-table" data-page-total-mode="none">
                            <thead>
                                <tr>
                                    <th rowspan="2" class="text-center" style="width: 32px;">Sl No</th>
                                    <th rowspan="2" style="width: 70px;">Date</th>
                                    <th rowspan="2" style="width: 78px;">Ref No.</th>
                                    <th rowspan="2">Particular</th>
                                    <th colspan="2" class="text-center">Mode Amount</th>
                                    <th rowspan="2" class="text-end" style="width: 78px;">Credit (Recd)</th>
                                    <th rowspan="2" class="text-end" style="width: 78px;">Debit (Refund)</th>
                                    <th rowspan="2" class="text-end" style="width: 84px;">Net Deposited</th>
                                    <th rowspan="2" class="text-center" style="width: 58px;">Status</th>
                                </tr>
                                <tr>
                                    <th class="text-end" style="width: 72px;">Cash</th>
                                    <th class="text-end" style="width: 72px;">Bank</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($blk['rows'] ?? [] as $r)
                                    <tr class="{{ !empty($r['is_excluded']) ? 'row-excluded' : '' }}"
                                        data-kind="row">
                                        <td class="text-center fw-bold">{{ $r['sl_no'] }}</td>
                                        <td class="text-nowrap">{{ $r['date_display'] }}</td>
                                        <td class="fw-bold text-nowrap">{{ $r['voucher_no'] }}</td>
                                        <td>{{ $r['particular'] }}</td>
                                        <td class="text-end amt-strike text-nowrap">{{ $fmtCell($r['cash_amount']) }}
                                        </td>
                                        <td class="text-end amt-strike text-nowrap">{{ $fmtCell($r['bank_amount']) }}
                                        </td>
                                        <td class="text-end amt-strike text-nowrap">
                                            {{ $fmtCell($r['credit_amount']) }}</td>
                                        <td class="text-end amt-strike text-nowrap">
                                            {{ $fmtCell($r['debit_amount']) }}</td>
                                        <td class="text-end fw-bold text-nowrap">{{ $fmtMoney($r['running_total']) }}
                                        </td>
                                        <td class="text-center text-uppercase fw-bold" style="font-size: 8.5px;">
                                            {{ $r['status'] }}</td>
                                    </tr>
                                @empty
                                    <tr data-kind="empty">
                                        <td colspan="10" class="text-center text-muted py-3">No transactions found.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot class="tpl-grand-tfoot">
                                <tr>
                                    <th colspan="4" class="text-end">Total (Active):</th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($blk['totals']['cash'] ?? 0) }}
                                    </th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($blk['totals']['bank'] ?? 0) }}
                                    </th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($blk['totals']['credit'] ?? 0) }}
                                    </th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($blk['totals']['debit'] ?? 0) }}
                                    </th>
                                    <th class="text-end text-nowrap">{{ $fmtMoney($blk['totals']['net'] ?? 0) }}</th>
                                    <th></th>
                                </tr>
                            </tfoot>
                        </table>
                    @endif
                </div>
            @endforeach
        </div>

        <script>
            (function() {
                function fmtInr(num) {
                    return '₹' + Number(num || 0).toLocaleString('en-IN', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                }

                function buildFooterEl(pageNo, totalPages, compCode, generatedAt) {
                    var foot = document.createElement('div');
                    foot.className = 'sheet-footer';

                    var subTxt = (compCode ? compCode + ' • ' : '') + 'Printed: ' + generatedAt;

                    foot.innerHTML =
                        '<div class="sig-box">' +
                        '<div class="sig-space"></div>' +
                        '<div class="sig-line">Approved By</div>' +
                        '</div>' +
                        '<div class="page-counter-box">' +
                        '<div class="page-counter-main">Page ' + pageNo + ' of ' + totalPages + '</div>' +
                        '<div class="page-counter-sub">' + subTxt + '</div>' +
                        '</div>' +
                        '<div class="sig-box">' +
                        '<div class="sig-space"></div>' +
                        '<div class="sig-line">Authorized Signatory</div>' +
                        '</div>';

                    return foot;
                }

                function buildPageTotalRow(mode, pageNo, rows) {
                    var cash = 0;
                    var bank = 0;
                    var total = 0;
                    for (var i = 0; i < rows.length; i++) {
                        if (rows[i].getAttribute('data-excluded') === '1') continue;
                        cash += parseFloat(rows[i].getAttribute('data-cash')) || 0;
                        bank += parseFloat(rows[i].getAttribute('data-bank')) || 0;
                        total += parseFloat(rows[i].getAttribute('data-total')) || 0;
                    }

                    var tr = document.createElement('tr');
                    if (mode === 'all_expense') {
                        tr.innerHTML =
                            '<th colspan="6" class="text-end">Page ' + pageNo + ' Total (Active):</th>' +
                            '<th class="text-end text-nowrap">' + fmtInr(cash) + '</th>' +
                            '<th class="text-end text-nowrap">' + fmtInr(bank) + '</th>' +
                            '<th class="text-end text-nowrap">' + fmtInr(total) + '</th>';
                    } else if (mode === 'child_ledger') {
                        tr.innerHTML =
                            '<th colspan="4" class="text-end">Page ' + pageNo + ' Total (Active):</th>' +
                            '<th class="text-end text-nowrap">' + fmtInr(cash) + '</th>' +
                            '<th class="text-end text-nowrap">' + fmtInr(bank) + '</th>' +
                            '<th colspan="2" class="text-end text-nowrap">' + fmtInr(total) + '</th>';
                    }
                    return tr;
                }

                function paginateAllBlocks() {
                    var staging = document.getElementById('rawStaging');
                    var output = document.getElementById('paginatedOutput');
                    if (!staging || !output) return;

                    var probe = document.createElement('div');
                    probe.className = 'sheet-page';
                    probe.style.position = 'absolute';
                    probe.style.left = '-99999px';
                    probe.style.visibility = 'hidden';
                    var probeFooter = buildFooterEl(1, 1, 'TEST', 'NOW');
                    probe.appendChild(probeFooter);
                    document.body.appendChild(probe);

                    var cs = window.getComputedStyle(probe);
                    var padTop = parseFloat(cs.paddingTop) || 0;
                    var padBottom = parseFloat(cs.paddingBottom) || 0;
                    var pageInnerH = probe.clientHeight - padTop - padBottom;
                    var footerH = probeFooter.offsetHeight + 4;
                    document.body.removeChild(probe);

                    var rawBlocks = staging.querySelectorAll('.raw-block');
                    var frag = document.createDocumentFragment();
                    var grandPageCount = 0;

                    for (var b = 0; b < rawBlocks.length; b++) {
                        var blk = rawBlocks[b];
                        var watermarkUrl = blk.getAttribute('data-watermark') || '';
                        var compCode = blk.getAttribute('data-company-code') || '';
                        var generatedAt = blk.getAttribute('data-generated-at') || '';

                        var tplHeader = blk.querySelector('.tpl-header');
                        var tplProfile = blk.querySelector('.tpl-profile');
                        var tplTable = blk.querySelector('.tpl-table');
                        var pageTotalMode = tplTable ? (tplTable.getAttribute('data-page-total-mode') || 'none') : 'none';

                        var tplThead = tplTable ? tplTable.querySelector('thead') : null;
                        var tplTbody = tplTable ? tplTable.querySelector('tbody') : null;
                        var tplTfoot = tplTable ? tplTable.querySelector('tfoot') : null;

                        var hdrH = tplHeader ? tplHeader.offsetHeight : 0;
                        var profH = tplProfile ? tplProfile.offsetHeight : 0;
                        var theadH = tplThead ? tplThead.offsetHeight : 0;
                        var grandTfootH = tplTfoot ? tplTfoot.offsetHeight : 0;
                        var pageTotalRowH = (pageTotalMode !== 'none') ? 24 : 0;

                        var allTrs = tplTbody ? Array.prototype.slice.call(tplTbody.querySelectorAll(':scope > tr')) : [];
                        var rowHeights = [];
                        for (var r = 0; r < allTrs.length; r++) {
                            rowHeights.push(Math.ceil(allTrs[r].getBoundingClientRect().height) || 20);
                        }

                        // Page 1 has Header + Title + Profile; Page 2+ has NO Header & NO Title
                        var availFirst = Math.max(120, pageInnerH - hdrH - profH - theadH - footerH - pageTotalRowH - 4);
                        var availNext = Math.max(120, pageInnerH - theadH - footerH - pageTotalRowH - 4);

                        var pages = [];
                        var curRows = [];
                        var curH = 0;

                        for (var i = 0; i < allTrs.length; i++) {
                            var tr = allTrs[i];
                            var h = rowHeights[i];
                            var kind = tr.getAttribute('data-kind') || 'row';
                            var avail = (pages.length === 0) ? availFirst : availNext;

                            var neededH = h;
                            if (kind === 'header' && (i + 1) < allTrs.length) {
                                neededH = h + rowHeights[i + 1];
                            }

                            if (curRows.length > 0 && (curH + neededH) > avail) {
                                pages.push({
                                    rows: curRows,
                                    usedH: curH,
                                    avail: avail
                                });
                                curRows = [];
                                curH = 0;
                            }

                            curRows.push(tr);
                            curH += h;
                        }

                        if (curRows.length > 0 || pages.length === 0) {
                            var lastAvail = (pages.length === 0) ? availFirst : availNext;
                            pages.push({
                                rows: curRows,
                                usedH: curH,
                                avail: lastAvail
                            });
                        }

                        var lastPg = pages[pages.length - 1];
                        if (grandTfootH > 0 && lastPg.rows.length > 1 && (lastPg.usedH + grandTfootH) > lastPg.avail) {
                            var overflowRows = [];
                            while (lastPg.rows.length > 1 && (lastPg.usedH + grandTfootH) > lastPg.avail) {
                                var popped = lastPg.rows.pop();
                                var poppedH = Math.ceil(popped.getBoundingClientRect().height) || 20;
                                lastPg.usedH = Math.max(0, lastPg.usedH - poppedH);
                                overflowRows.unshift(popped);
                            }
                            if (overflowRows.length > 0) {
                                pages.push({
                                    rows: overflowRows,
                                    usedH: 0,
                                    avail: availNext
                                });
                            }
                        }

                        var blockTotalPages = pages.length;

                        for (var pIdx = 0; pIdx < blockTotalPages; pIdx++) {
                            var isFirst = (pIdx === 0);
                            var isLast = (pIdx === blockTotalPages - 1);
                            var pgRows = pages[pIdx].rows;

                            var sheet = document.createElement('div');
                            sheet.className = 'sheet-page';

                            if (watermarkUrl) {
                                var wm = document.createElement('img');
                                wm.src = watermarkUrl;
                                wm.alt = 'Watermark';
                                wm.className = 'sheet-watermark';
                                sheet.appendChild(wm);
                            }

                            // ONLY Page 1 of each company block gets Header Component + Title + Profile
                            if (isFirst) {
                                var topDiv = document.createElement('div');
                                topDiv.className = 'sheet-top';

                                if (tplHeader) {
                                    topDiv.appendChild(tplHeader.cloneNode(true));
                                }
                                if (tplProfile && tplProfile.innerHTML.trim() !== '') {
                                    topDiv.appendChild(tplProfile.cloneNode(true));
                                }
                                sheet.appendChild(topDiv);
                            }

                            var contentDiv = document.createElement('div');
                            contentDiv.className = 'sheet-content';

                            var tbl = document.createElement('table');
                            tbl.className = 'reg-table';

                            if (tplThead) {
                                tbl.appendChild(tplThead.cloneNode(true));
                            }

                            var tbody = document.createElement('tbody');
                            for (var rIdx = 0; rIdx < pgRows.length; rIdx++) {
                                tbody.appendChild(pgRows[rIdx]);
                            }
                            tbl.appendChild(tbody);

                            var tfoot = document.createElement('tfoot');
                            var hasTfootRows = false;

                            if (pageTotalMode !== 'none' && blockTotalPages > 1) {
                                tfoot.appendChild(buildPageTotalRow(pageTotalMode, pIdx + 1, pgRows));
                                hasTfootRows = true;
                            }

                            if (isLast && tplTfoot) {
                                var grandRows = tplTfoot.querySelectorAll(':scope > tr');
                                for (var g = 0; g < grandRows.length; g++) {
                                    tfoot.appendChild(grandRows[g].cloneNode(true));
                                    hasTfootRows = true;
                                }
                            }

                            if (hasTfootRows) {
                                tbl.appendChild(tfoot);
                            }

                            contentDiv.appendChild(tbl);
                            sheet.appendChild(contentDiv);

                            sheet.appendChild(buildFooterEl(pIdx + 1, blockTotalPages, compCode, generatedAt));

                            frag.appendChild(sheet);
                            grandPageCount++;
                        }
                    }

                    output.innerHTML = '';
                    output.appendChild(frag);
                    staging.remove();

                    var badge = document.getElementById('totalPagesBadge');
                    if (badge) badge.textContent = grandPageCount + ' Page(s)';
                    var printBtn = document.getElementById('btnTriggerPrint');
                    if (printBtn) printBtn.disabled = false;
                }

                window.addEventListener('load', paginateAllBlocks);
            })();
        </script>
    @endif
</body>

</html>
