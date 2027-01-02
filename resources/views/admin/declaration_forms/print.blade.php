@if (empty($isModalView))
    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <title>Declaration Form - {{ $tokenNo }}</title>
        @if (empty($isPdf))
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        @endif
        <style>
            @page {
                size: A4 portrait;
                margin: 0;
            }

            * {
                box-sizing: border-box;
            }

            html,
            body {
                margin: 0;
                padding: 0;
                background: {{ !empty($isPdf) ? '#ffffff' : '#f4f6f9' }};
                font-family: Arial, Helvetica, sans-serif;
                color: #000;
            }

            .fw-bold {
                font-weight: 700;
            }

            .text-center {
                text-align: center;
            }

            .text-primary {
                color: #0d6efd;
            }

            .text-danger {
                color: #dc3545;
            }

            .bg-danger {
                background-color: #dc3545;
                color: #fff;
            }

            .text-white {
                color: #fff;
            }

            .p-1 {
                padding: 3px 6px;
            }

            .rounded {
                border-radius: 4px;
            }

            .mb-2 {
                margin-bottom: 10px;
            }

            @media print {

                html,
                body {
                    background: #fff !important;
                    margin: 0 !important;
                    padding: 0 !important;
                }

                .no-print {
                    display: none !important;
                }

                .dec-print-sheet {
                    width: 210mm !important;
                    height: 296mm !important;
                    max-height: 296mm !important;
                    margin: 0 !important;
                    padding: 8mm 11mm 10mm 11mm !important;
                    box-shadow: none !important;
                    overflow: hidden !important;
                }
            }
        </style>
    </head>

    <body class="{{ !empty($isPdf) ? 'is-pdf' : '' }}">
@endif

<style>
    .dec-print-sheet {
        box-sizing: border-box;
        position: relative;
        background: #ffffff;
        width: {{ !empty($isPdf) ? '210mm' : '100%' }};
        max-width: 210mm;
        height: {{ !empty($isPdf) ? '296mm' : 'auto' }};
        min-height: {{ !empty($isModalView) ? 'auto' : '296mm' }};
        max-height: {{ !empty($isPdf) ? '296mm' : 'none' }};
        margin: {{ !empty($isPdf) ? '0' : '12px auto' }};
        padding: {{ !empty($isPdf) ? '8mm 11mm 10mm 11mm' : '20px 26px 24px 26px' }};
        box-shadow: {{ !empty($isPdf) ? 'none' : '0 4px 15px rgba(0, 0, 0, 0.1)' }};
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        overflow: hidden;
    }

    .dec-watermark {
        position: absolute;
        top: 52%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 420px;
        opacity: 0.16;
        pointer-events: none;
        z-index: 0;
    }

    .dec-content {
        position: relative;
        z-index: 1;
        flex: 1 0 auto;
    }

    .dec-meta-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 12.5px;
        font-weight: 700;
        margin: 6px 0 8px 0;
        padding: 2px;
    }

    .dec-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 11.5px;
    }

    .dec-table thead th {
        background-color: #dbeafe !important;
        color: #1e3a8a !important;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border: 1px solid #000 !important;
        padding: 6px 8px;
        white-space: nowrap;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .dec-table td {
        border: 1px solid #000;
        padding: 4.5px 6px;
        vertical-align: middle;
    }

    .dec-cust-table th,
    .dec-cust-table td {
        text-align: center !important;
        padding: 6px 8px;
    }

    .dec-banner {
        background-color: #dbeafe !important;
        color: #1e3a8a !important;
        text-align: center;
        font-size: 14px;
        font-weight: 800;
        letter-spacing: 1.2px;
        text-transform: uppercase;
        padding: 5px !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .dec-sign-footer {
        position: relative;
        z-index: 1;
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        margin-top: auto;
        padding-top: 24px;
        padding-bottom: 2mm;
        font-size: 11.5px;
        page-break-inside: avoid;
    }

    .dec-sign-box {
        width: 30%;
        text-align: center;
    }

    .dec-sign-name {
        min-height: 26px;
        font-weight: 700;
        font-size: 11px;
        line-height: 1.25;
        margin-bottom: 4px;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
    }

    .dec-sign-line {
        border-top: 1.5px solid #000;
        padding-top: 4px;
        font-weight: 700;
    }
</style>

@if (empty($isModalView) && empty($isPdf))
    <div class="text-center my-3 no-print">
        <button class="btn btn-primary px-4 fw-bold" onclick="window.print()">
            <i class="fas fa-print me-1"></i> Print Declaration Form
        </button>
        <button class="btn btn-secondary px-4 ms-2" onclick="window.close()">Close</button>
    </div>
@endif

<div class="dec-print-sheet">
    <!-- Company Logo Watermark -->
    @if ($company && !empty($company->company_logo))
        <img src="{{ asset($company->company_logo) }}" class="dec-watermark" alt="Watermark">
    @endif

    <div class="dec-content">
        <!-- Top Shared Print Header -->
        <x-print-header :company="$company" :branch="$branch" />

        <!-- Token (Left), Submission Date (Center) & Created Date-Time (Right) -->
        <div class="dec-meta-row">
            <div>Declaration Token: <span class="text-primary">{{ $tokenNo }}</span></div>
            @if (!empty($submissionDate) || !empty($isBlank))
                <div>Submission Date: <span>{{ $submissionDate ?? '_______________' }}</span></div>
            @endif
            <div>Date &amp; Time: <span>{{ $createdAt }}</span></div>
        </div>

        <!-- Customer Summary Table (4 Evenly Divided Columns: 25% Each) + Banner -->
        <table class="dec-table dec-cust-table mb-2">
            <thead>
                <tr>
                    <th style="width: 25%;">Customer Name</th>
                    <th style="width: 25%;">Customer Code</th>
                    <th style="width: 25%;">Passbook No.</th>
                    <th style="width: 25%;">Site Visit</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="fw-bold">{{ $customer->customer_name ?? '___________________' }}</td>
                    <td class="fw-bold">{{ $customer->customer_code ?? '_______________' }}</td>
                    <td class="fw-bold">{{ $passbookNo ?? '_______________' }}</td>
                    <td class="fw-bold" style="font-size: 11px;">
                        {{ !empty($siteVisitText) ? $siteVisitText : (!empty($isBlank) ? '___________________' : '-') }}
                    </td>
                </tr>
                <tr>
                    <td colspan="4" class="dec-banner">Declaration Form</td>
                </tr>
            </tbody>
        </table>

        <!-- Designations, Commission & Cadre Sacrifice Table -->
        <table class="dec-table">
            <thead>
                <tr class="text-center">
                    <th style="width: 5%;">Sl No.</th>
                    <th style="width: 21%;">Designation</th>
                    <th style="width: 21%;">Plot</th>
                    <th style="width: 21%;">Construction</th>
                    <th style="width: 18%;">Cadre Sacrifice</th>
                    <th style="width: 14%;">Signature</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rowsData as $idx => $row)
                    <tr style="height: 26px;">
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="fw-bold">{{ $row['designation_name'] }}</td>
                        <td class="text-center" style="font-size: 10.5px; font-weight: 700;">{!! $row['plot'] !!}</td>
                        <td class="text-center" style="font-size: 10.5px; font-weight: 700;">{!! $row['construction'] !!}</td>
                        <td class="text-center" style="font-size: 10px; font-weight: 700; {{ !empty($row['cadre_sacrifice']) ? 'background-color:#fffbeb !important;-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;' : '' }}">
                            {!! $row['cadre_sacrifice'] ?? '' !!}
                        </td>
                        <td></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted">No designations found.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background-color: #fef3c7 !important; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important;">
                    <td colspan="4" style="font-size: 10.5px; font-weight: 700; padding: 5px 8px;">
                        @if (!empty($isBlank))
                            Cadre Sacrifice Details (if any): __________________________________________
                        @elseif (!empty($cadreBreakupText))
                            Cadre Discount Breakup: <span style="font-weight: 600;">{!! $cadreBreakupText !!}</span>
                        @else
                            Cadre Discount Amount: <span style="font-weight: 500;">Nil</span>
                        @endif
                    </td>
                    <td colspan="2" class="text-center" style="font-size: 10.5px; font-weight: 800; color: #9a3412; padding: 5px 8px; line-height: 1.3;">
                        @if (!empty($isBlank))
                            Total Cadre Disc.: _____% / &#8377; _________
                        @else
                            @php
                                $tp = (float) ($cadrePlotPctTotal ?? 0);
                                $tc = (float) ($cadreConstPctTotal ?? 0);
                                $tParts = [];
                                if ($tp > 0) $tParts[] = 'Plot ' . rtrim(rtrim(number_format($tp, 2), '0'), '.') . '%';
                                if ($tc > 0) $tParts[] = 'Const ' . rtrim(rtrim(number_format($tc, 2), '0'), '.') . '%';
                            @endphp
                            @php
                                $tAmt = (float) ($cadreDiscountTotal ?? 0);
                                $summaryParts = [];
                                if (!empty($tParts)) $summaryParts[] = implode(' | ', $tParts);
                                if ($tAmt > 0) $summaryParts[] = '&#8377;' . number_format($tAmt, 2);
                            @endphp
                            Total Cadre Disc.:
                            {!! !empty($summaryParts) ? implode(' &bull; ', $summaryParts) : 'Nil' !!}
                        @endif
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Bottom 3 Signatures: Strictly Pinned on Page 1 Bottom -->
    <div class="dec-sign-footer">
        <div class="dec-sign-box">
            <div class="dec-sign-name"></div>
            <div class="dec-sign-line">Project Director</div>
        </div>
        <div class="dec-sign-box">
            <div class="dec-sign-name">{!! $teamHeadText !!}</div>
            <div class="dec-sign-line">Team Head</div>
        </div>
        <div class="dec-sign-box">
            <div class="dec-sign-name">{!! $mdText !!}</div>
            <div class="dec-sign-line">Managing Director</div>
        </div>
    </div>
</div>

@if (empty($isModalView))
    </body>

    </html>
@endif
