<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Authorisation Letter - {{ $letter->ref_no ?? 'N/A' }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    @php
        $companyName = $company ? $company->company_name : 'Amitabh Builders & Developers Private Limited';
        $authDateFmt = $letter->auth_date ? \Carbon\Carbon::parse($letter->auth_date)->format('d-m-Y') : '__________';
        $resDateFmt = $letter->resolution_date
            ? \Carbon\Carbon::parse($letter->resolution_date)->format('d-m-Y')
            : '__________';

        $ceoDisplay = trim((string) $letter->ceo_name);
        if (!preg_match('/^(mr\.?|mrs\.?|ms\.?|smt\.?|shri)\s+/i', $ceoDisplay)) {
            $ceoDisplayWithSalutation = 'Mr. ' . $ceoDisplay;
        } else {
            $ceoDisplayWithSalutation = $ceoDisplay;
        }

        // Clean Corporate Address (future me uncomment karne ke liye ready)
        $cleanCorpAddr = preg_replace('/\s+/', ' ', trim((string) ($corporateAddress ?? '')));
        $escapedCorpAddr = str_replace(['\\', '"'], ['\\\\', '\\"'], $cleanCorpAddr);
    @endphp

    <style>
        body {
            background: #e9ecef;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            color: #111827;
            font-size: 13px;
            margin: 0;
            padding: 0;
        }

        .print-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }

        /* A4 SCREEN SHEET */
        .letter-sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 20px auto 30px auto;
            padding: 12mm 16mm 18mm 16mm;
            background: #fff;
            border: 1px solid #cbd5e1;
            box-shadow: 0 0 14px rgba(0, 0, 0, 0.14);
            box-sizing: border-box;
            position: relative;
            display: flex;
            flex-direction: column;
        }

        /* WATERMARK */
        .watermark {
            display: flex !important;
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 100vw !important;
            height: 100vh !important;
            align-items: center !important;
            justify-content: center !important;
            opacity: 0.09 !important;
            z-index: 9998 !important;
            pointer-events: none !important;
        }

        .watermark img {
            width: 360px !important;
            max-width: 68% !important;
            height: auto !important;
        }

        .letter-body {
            position: relative;
            z-index: 10;
            flex: 1;
        }

        /* REF & DATE ROW */
        .ref-date-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 10px;
            margin-bottom: 14px;
            padding: 6px 0;
            border-top: 1.5px solid #0f172a;
            border-bottom: 1px solid #cbd5e1;
            font-size: 12.5px;
            font-weight: 700;
        }

        /* TITLE BLOCK */
        .doc-title-wrap {
            text-align: center;
            margin: 12px 0 14px 0;
        }

        .doc-title {
            font-size: 18px;
            font-weight: 800;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            color: #0f172a;
            text-decoration: underline;
            text-underline-offset: 4px;
            margin-bottom: 4px;
        }

        .doc-subtitle {
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 8px;
        }

        .doc-salutation {
            font-size: 12.5px;
            font-weight: 800;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: #0f172a;
        }

        /* PARAGRAPHS */
        .legal-para {
            font-size: 12.8px;
            line-height: 1.65;
            text-align: justify;
            margin-bottom: 10px;
            color: #111827;
        }

        /* SECTION HEADERS */
        .section-heading {
            font-size: 12.5px;
            font-weight: 800;
            text-transform: uppercase;
            background: #f1f5f9;
            border-left: 4px solid #0f172a;
            border-bottom: 1.5px solid #0f172a;
            padding: 4px 8px;
            margin: 14px 0 8px 0;
            color: #0f172a;
            page-break-after: avoid;
        }

        /* TABLES */
        .formal-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 12px;
        }

        .formal-table th,
        .formal-table td {
            border: 1px solid #000;
            padding: 5px 8px;
            vertical-align: top;
        }

        .formal-table th {
            background: #1e293b;
            color: #fff;
            font-weight: 700;
            text-align: center;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .formal-table td.label-col {
            width: 24%;
            font-weight: 700;
            background: #f8fafc;
        }

        /* SIGNATURE BLOCK (3 COLUMNS) */
        .for-company-line {
            font-size: 12.5px;
            font-weight: 700;
            margin-top: 16px;
            margin-bottom: 8px;
            color: #0f172a;
        }

        .signature-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
            margin-top: 8px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .sig-card {
            border: 1px solid #000;
            padding: 8px 8px 10px 8px;
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            min-height: 118px;
            background: rgba(255, 255, 255, 0.85);
        }

        .sig-space {
            height: 44px;
            border-bottom: 1px dashed #64748b;
            margin-bottom: 6px;
        }

        .sig-name {
            font-size: 12px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.25;
        }

        .sig-meta {
            font-size: 10.5px;
            color: #334155;
            line-height: 1.3;
        }

        .sig-role-tag {
            font-size: 10.5px;
            font-weight: 700;
            color: #0f172a;
            margin-top: 3px;
            padding-top: 3px;
            border-top: 1px solid #cbd5e1;
        }

        /* COMPANY SEAL (Bina border ke clean stamp space) */
        .company-seal-row {
            margin-top: 20px;
            font-size: 12px;
            font-weight: 700;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 10px;
            min-height: 48px;
            page-break-inside: avoid;
        }

        .seal-space {
            width: 150px;
            height: 48px;
        }

        /* SCREEN PREVIEW FOOTER */
        .screen-footer {
            margin-top: 22px;
            padding-top: 8px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: flex-end;
            align-items: flex-end;
            gap: 12px;
            font-size: 10.5px;
            color: #334155;
        }

        .avoid-break {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 10mm 12mm 18mm 12mm !important;

                /* CORPORATE OFFICE ADDRESS COMMENTED OUT
                @bottom-left {
                    content: "CORPORATE OFFICE: {{ $escapedCorpAddr }}";
                    font-size: 8.5px;
                    font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
                    font-weight: 600;
                    color: #1e293b;
                    border-top: 1.2px solid #0f172a;
                    padding-top: 4px;
                    line-height: 1.25;
                    vertical-align: top;
                    text-align: left;
                }
                */

                @bottom-right {
                    content: "Page " counter(page) " of " counter(pages);
                    font-size: 9.5px;
                    font-weight: 700;
                    font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
                    color: #0f172a;
                    padding-top: 4px;
                    vertical-align: top;
                    white-space: nowrap;
                }
            }

            body {
                background: #fff !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .no-print,
            .print-btn,
            .screen-footer {
                display: none !important;
            }

            .letter-sheet {
                width: 100% !important;
                min-height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                box-shadow: none !important;
            }

            .watermark {
                opacity: 0.10 !important;
            }
        }
    </style>
</head>

<body>
    <div class="no-print print-btn">
        <button type="button" onclick="window.print()" class="btn btn-primary btn-lg shadow">
            <i class="fas fa-print me-2"></i> Print / Save PDF
        </button>
    </div>

    <!-- COMPANY WATERMARK -->
    <div class="watermark">
        @if ($company && !empty($company->company_logo))
            <img src="{{ asset($company->company_logo) }}" alt="Company Watermark">
        @else
            <h1 style="font-size: 46px; color: #cbd5e1; transform: rotate(-35deg);">
                {{ strtoupper($companyName) }}
            </h1>
        @endif
    </div>

    <div class="letter-sheet">
        <div class="letter-body">
            <!-- SELECTED COMPANY HEADER COMPONENT -->
            <div class="auth-header-wrap">
                <x-print-header :company="$company" :branch="null" />
            </div>

            <!-- REF NO. & AUTHORIZATION DATE -->
            <div class="ref-date-row">
                <div>Ref. No.: <span class="text-dark">{{ $letter->ref_no }}</span></div>
                <div>Date: <span class="text-dark">{{ $authDateFmt }}</span></div>
            </div>

            <!-- HEADING -->
            <div class="doc-title-wrap">
                <div class="doc-title">AUTHORISATION LETTER</div>
                <div class="doc-subtitle">For Execution of Sale Deed and Property Registration</div>
                <div class="doc-salutation">TO WHOMSOEVER IT MAY CONCERN</div>
            </div>

            <!-- LEGAL BODY -->
            <p class="legal-para">
                I, <strong>{{ $letter->director_name }}</strong>, Director of
                <strong>{{ $companyName }}</strong>, pursuant to the Board Resolution No.
                <strong>{{ $letter->resolution_no }}</strong> dated <strong>{{ $resDateFmt }}</strong>,
                hereby authorise <strong>{{ $ceoDisplayWithSalutation }}</strong>, Chairman and Managing Director
                of the Company, to act individually for and on behalf of the Company in connection with the sale,
                transfer and registration of land and plots owned by the Company and specified in the schedule below,
                as duly approved by the Company.
            </p>

            <p class="legal-para">
                The authorised Director shall have the authority to sign and execute sale deeds and documents; appear
                before the concerned Registrar or Sub-Registrar; admit execution of documents; and complete all lawful
                registration formalities on behalf of the Company, subject to applicable statutory requirements.
            </p>

            <p class="legal-para">
                All lawful acts performed by the authorised Director within the scope of this authorisation shall be
                binding upon the Company. This authorisation shall remain valid until revoked by the Board of Directors
                in writing. I hereby attest the authorised Director's specimen signature below.
            </p>

            <!-- CUSTOMER DETAILS -->
            <div class="avoid-break">
                <div class="section-heading">Customer Details</div>
                @if ($customers->count() <= 1)
                    @php
                        $singleCust = $customers->first();
                        $singleCode = $singleCust ? $singleCust->customer_code ?? ($singleCust->customer_id ?? '') : '';
                        $singleAddr = $singleCust
                            ? $singleCust->communication_address ?? ($singleCust->address ?? 'N/A')
                            : 'N/A';
                    @endphp
                    <table class="formal-table">
                        <tr>
                            <td class="label-col">Customer Name</td>
                            <td>
                                <strong>{{ $singleCust->customer_name ?? 'N/A' }}</strong>
                                @if ($singleCode)
                                    ({{ $singleCode }})
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="label-col">Customer Address</td>
                            <td>{{ $singleAddr }}</td>
                        </tr>
                    </table>
                @else
                    <table class="formal-table">
                        <thead>
                            <tr>
                                <th style="width: 7%;">S.N.</th>
                                <th style="width: 35%;">Customer Name</th>
                                <th style="width: 58%;">Customer Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($customers as $idx => $cust)
                                @php
                                    $cCode = $cust->customer_code ?? ($cust->customer_id ?? '');
                                    $cAddr = $cust->communication_address ?? ($cust->address ?? 'N/A');
                                @endphp
                                <tr>
                                    <td class="text-center fw-bold">{{ $idx + 1 }}</td>
                                    <td>
                                        <strong>{{ $cust->customer_name ?? 'N/A' }}</strong>
                                        @if ($cCode)
                                            <br><small class="text-muted">({{ $cCode }})</small>
                                        @endif
                                    </td>
                                    <td>{{ $cAddr }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            <!-- PROPERTY DETAILS -->
            <div class="avoid-break">
                <div class="section-heading">Property Details</div>
                <table class="formal-table">
                    <thead>
                        <tr>
                            <th style="width: 8%;">S.N.</th>
                            <th style="width: 14%;">Record</th>
                            <th style="width: 20%;">Khata No.</th>
                            <th style="width: 20%;">Khesra No.</th>
                            <th style="width: 19%;">Rakwa</th>
                            <th style="width: 19%;">Decimal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($propertyRows as $idx => $pRow)
                            <tr class="text-center">
                                <td class="fw-bold">{{ $idx + 1 }}</td>
                                <td class="fw-bold">{{ $pRow['type'] }}</td>
                                <td>{{ $pRow['khata'] }}</td>
                                <td>{{ $pRow['khesra'] }}</td>
                                <td>{{ $pRow['rakwa'] }}</td>
                                <td>{{ $pRow['decimal'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- SIGNATURES (Col 1: Director | Col 2: CEO | Col 3: Specimen Only) -->
            <div class="avoid-break">
                <div class="for-company-line">For {{ $companyName }}</div>

                <div class="signature-grid">
                    <!-- Column 1: Director -->
                    <div class="sig-card">
                        <div class="sig-space"></div>
                        <div class="sig-name">{{ $letter->director_name }}</div>
                        <div class="sig-meta">Director</div>
                        @if (!empty($letter->director_din))
                            <div class="sig-meta">DIN: {{ $letter->director_din }}</div>
                        @endif
                        <div class="sig-role-tag">Authorising Director</div>
                    </div>

                    <!-- Column 2: CEO / CMD -->
                    <div class="sig-card">
                        <div class="sig-space"></div>
                        <div class="sig-name">{{ $letter->ceo_name }}</div>
                        <div class="sig-meta">Chairman and Managing Director</div>
                        @if (!empty($letter->ceo_din))
                            <div class="sig-meta">DIN: {{ $letter->ceo_din }}</div>
                        @endif
                        <div class="sig-role-tag">Authorised Director</div>
                    </div>

                    <!-- Column 3: Specimen Signature (No Authorised Director, No DIN) -->
                    <div class="sig-card">
                        <div class="sig-space"></div>
                        <div class="sig-name">{{ $letter->specimen_name }}</div>
                        <div class="sig-role-tag">Specimen Signature</div>
                    </div>
                </div>

                <!-- COMPANY SEAL (Bina border ke, seedha seal lagane ke liye) -->
                <div class="company-seal-row">
                    <span>Company Seal:</span>
                    <div class="seal-space"></div>
                </div>
            </div>
        </div>

        <!-- SCREEN PREVIEW FOOTER -->
        <div class="screen-footer no-print">
            {{-- CORPORATE OFFICE ADDRESS COMMENTED OUT
            <div class="me-auto">
                <strong class="text-dark">CORPORATE OFFICE:</strong><br>
                <span>{{ $corporateAddress ?: 'N/A' }}</span>
            </div>
            --}}
            <div class="fw-bold text-dark text-nowrap">Page 1 of 1</div>
        </div>
    </div>

    <script>
        function fitHeaderAddress() {
            const header = document.querySelector('.auth-header-wrap');
            if (!header) return;

            const elements = header.querySelectorAll('p, div, span, td');
            elements.forEach(el => {
                const text = el.textContent.toUpperCase().trim();
                const hasBlockChild = el.querySelector('div, p, table, tr');
                if (!hasBlockChild && text.includes('H.O.') && text.length > 20) {
                    el.style.setProperty('white-space', 'nowrap', 'important');
                    el.style.setProperty('display', 'block', 'important');
                    el.style.setProperty('width', '100%', 'important');

                    let fontSize = parseFloat(window.getComputedStyle(el).fontSize) || 11;
                    while (el.scrollWidth > el.clientWidth && fontSize > 6.5) {
                        fontSize -= 0.3;
                        el.style.setProperty('font-size', fontSize + 'px', 'important');
                    }
                }
            });
        }

        window.addEventListener('DOMContentLoaded', fitHeaderAddress);
        window.addEventListener('load', fitHeaderAddress);
        window.addEventListener('beforeprint', fitHeaderAddress);
    </script>
</body>

</html>
