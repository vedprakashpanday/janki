<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Customer Application Form - {{ $customer->customer_id ?? 'N/A' }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        body {
            background: #e9ecef;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif !important;
            color: #000;
            font-size: 12.5px;
            margin: 0;
            padding: 0;
            text-transform: uppercase !important;
        }

        /* SCREEN VIEW CONTAINER */
        .voucher-box {
            width: 210mm;
            min-height: 297mm;
            margin: 20px auto;
            padding: 10mm 15mm;
            border: 1px solid #ccc;
            background: #fff;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.15);
            box-sizing: border-box;
            position: relative;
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
            opacity: 0.10 !important;
            z-index: 9998 !important;
            pointer-events: none !important;
        }

        .watermark img {
            width: 380px !important;
            max-width: 70% !important;
            height: auto !important;
        }

        /* PRINT LAYOUT TABLE WRAPPER */
        .print-layout-table {
            width: 100%;
            border-collapse: collapse;
        }

        .print-sig-spacer {
            display: none;
        }

        /* CONTENT STYLES */
        .form-title {
            font-size: 17px;
            font-weight: bold;
            text-transform: uppercase;
            background: #1e293b;
            color: white;
            padding: 5px 15px;
            display: block;
            text-align: center;
            margin: 10px 0;
            border-radius: 4px;
        }

        .top-section {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .top-left {
            width: 76%;
        }

        .top-right {
            width: 22%;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 6px;
        }

        .photo-box {
            width: 115px;
            height: 135px;
            border: 2px solid #000;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(248, 249, 250, 0.8);
            font-size: 11px;
            font-weight: bold;
            color: #dc3545;
            text-align: center;
            overflow: hidden;
        }

        .photo-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .sign-box {
            width: 115px;
            height: 45px;
            border: 1px dashed #000;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            font-weight: bold;
            color: #dc3545;
            text-align: center;
            overflow: hidden;
            background: rgba(255, 255, 255, 0.8);
        }

        .sign-box img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .section-title {
            font-weight: bold;
            text-transform: uppercase;
            border-bottom: 2px solid #1e293b;
            margin-top: 10px;
            margin-bottom: 6px;
            background: rgba(241, 245, 249, 0.9);
            padding: 4px 6px;
            font-size: 13px;
            color: #0f172a;
        }

        .terms-subhead {
            font-weight: bold;
            font-size: 11.5px;
            color: #1e293b;
            background: #e2e8f0;
            padding: 3px 6px;
            margin: 8px 0 4px 0;
            border-left: 3px solid #1e293b;
            page-break-after: avoid;
        }

        .info-table {
            width: 100%;
            margin-bottom: 8px;
            border-collapse: collapse;
        }

        .info-table td,
        .info-table th {
            padding: 3px 6px;
            border: 1px solid #000;
            vertical-align: middle;
        }

        .info-table td.label {
            font-weight: bold;
            width: 24%;
            background-color: #f0f0f0;
            color: #000;
        }

        .info-table td.value {
            width: 26%;
            font-weight: 600;
            color: #333;
            text-transform: uppercase;
        }

        .checklist-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 5px;
            font-size: 10.5px;
            padding: 0 5px;
        }

        .check-item {
            display: flex;
            align-items: center;
            gap: 5px;
            font-weight: bold;
            text-transform: uppercase;
        }

        /* HAR PAGE KE BOTTOM SIGNATURES (Screen View) */
        .print-fixed-signatures {
            width: 210mm;
            margin: 0 auto 30px auto;
            padding: 16px 15mm 12px 15mm;
            background: #fff;
            border: 1px solid #ccc;
            display: flex;
            justify-content: space-between;
            gap: 12px;
            box-sizing: border-box;
        }

        .footer-sig-box {
            text-align: center;
            width: 31%;
            padding-top: 28px;
        }

        .footer-sig-line {
            border-top: 1px solid #000;
            padding-top: 3px;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
        }

        .print-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 10mm 10mm 22mm 10mm !important;

                @bottom-left {
                    content: "YOUR DEDICATION, OUR SUPPORT - TOGETHER TOWARDS A BRIGHTER FUTURE \A NOTE - THIS DOCUMENT IS MAINTAINED AS PART OF THE COMPANY'S OFFICIAL CUSTOMER RECORDS AND IS SUBJECT TO VERIFICATION.";
                    white-space: pre-wrap;
                    font-size: 8.5px;
                    font-family: 'Inter', 'Segoe UI', Arial, sans-serif !important;
                    color: #333;
                    border-top: 1px dashed #000;
                    padding-top: 2px !important;
                    margin-top: 0px !important;
                    line-height: 1.15;
                    text-align: center;
                }

                @bottom-right {
                    content: "PAGE " counter(page) " OF " counter(pages);
                    font-size: 10px;
                    font-weight: bold;
                    font-family: 'Inter', 'Segoe UI', Arial, sans-serif !important;
                    color: #000;
                    border-top: 1px dashed #000;
                    padding-top: 2px !important;
                    margin-top: 0px !important;
                    white-space: nowrap;
                }
            }

            body {
                background: #fff !important;
            }

            .no-print,
            .print-btn {
                display: none !important;
            }

            .voucher-box {
                width: 100% !important;
                min-height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                box-shadow: none !important;
                position: static !important;
            }

            .watermark {
                display: flex !important;
                position: fixed !important;
                top: 0 !important;
                left: 0 !important;
                width: 100vw !important;
                height: 100vh !important;
                align-items: center !important;
                justify-content: center !important;
                opacity: 0.12 !important;
                z-index: 9998 !important;
                pointer-events: none !important;
            }

            .avoid-break {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }

            .print-sig-spacer {
                display: block !important;
                height: 22mm !important;
            }

            .print-fixed-signatures {
                position: fixed !important;
                bottom: 0mm !important;
                left: 0 !important;
                right: 0 !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 2mm 1mm 2mm !important;
                border: none !important;
                background: transparent !important;
                display: flex !important;
                justify-content: space-between !important;
                z-index: 9999 !important;
            }

            .footer-sig-box {
                padding-top: 10mm !important;
            }
        }
    </style>
</head>

<body>

    <div class="no-print print-btn">
        <button onclick="window.print()" class="btn btn-primary btn-lg shadow">
            <i class="fas fa-print me-2"></i> Print / Download KYC
        </button>
    </div>

    <div class="watermark">
        @if ($customer->company && !empty($customer->company->company_logo))
            <img src="{{ asset($customer->company->company_logo) }}" alt="Company Watermark">
        @else
            <h1 style="font-size: 50px; color: #ccc; transform: rotate(-45deg);">
                {{ $customer->company ? strtoupper($customer->company->company_name) : 'COMPANY LOGO' }}
            </h1>
        @endif
    </div>

    <div class="voucher-box">
        <table class="print-layout-table">
            <tbody>
                <tr>
                    <td>

                        @php
                            $branchObj = !empty($customer->branch_id)
                                ? \App\Models\Branch::find($customer->branch_id)
                                : null;

                            // Team Head Name (ID)
                            $teamHeadText = 'N/A';
                            if (!empty($customer->team_head)) {
                                $thName = $customer->teamHeadMember->member_name ?? null;
                                $teamHeadText = $thName ? "{$thName} ({$customer->team_head})" : $customer->team_head;
                            }

                            // Associate Member Name (ID)
                            $associateText = 'N/A';
                            if (!empty($customer->member_id)) {
                                $amName = $customer->associateMember->member_name ?? null;
                                $associateText = $amName ? "{$amName} ({$customer->member_id})" : $customer->member_id;
                            }

                            // Registered By: Employee (adm_regist) ya Member (members) safe check
                            $registeredByText = 'N/A';
                            if (!empty($customer->created_by)) {
                                $createdByVal = trim((string) $customer->created_by);
                                if (is_numeric($createdByVal)) {
                                    $creatorEmp = \App\Models\Employee::find((int) $createdByVal);
                                    $creatorMem = !$creatorEmp ? \App\Models\Member::find((int) $createdByVal) : null;
                                } else {
                                    $creatorEmp = \App\Models\Employee::where('member_id', $createdByVal)->first();
                                    $creatorMem = !$creatorEmp
                                        ? \App\Models\Member::where('member_id', $createdByVal)->first()
                                        : null;
                                }

                                if ($creatorEmp) {
                                    $registeredByText =
                                        ($creatorEmp->full_name ?? 'N/A') .
                                        ' (' .
                                        ($creatorEmp->member_id ?? 'N/A') .
                                        ')';
                                } elseif ($creatorMem) {
                                    $registeredByText =
                                        ($creatorMem->member_name ?? 'N/A') .
                                        ' (' .
                                        ($creatorMem->member_id ?? 'N/A') .
                                        ')';
                                } else {
                                    $registeredByText = $createdByVal;
                                }
                            }
                        @endphp

                        <div class="kyc-header-wrap">
                            <x-print-header :company="$customer->company" :branch="$branchObj" />
                        </div>
                        <div class="form-title">Customer Application &amp; KYC Form</div>

                        <!-- OFFICIAL DETAILS -->
                        <div class="top-section avoid-break">
                            <div class="top-left">
                                <table class="info-table">
                                    <tr>
                                        <td class="label">Customer ID</td>
                                        <td class="value text-primary fs-6">{{ $customer->customer_id ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Customer Code</td>
                                        <td class="value">{{ $customer->customer_code ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Team Head</td>
                                        <td class="value">{{ $teamHeadText }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Associate Member</td>
                                        <td class="value">{{ $associateText }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Registration Date</td>
                                        <td class="value">
                                            {{ $customer->registration_date ? \Carbon\Carbon::parse($customer->registration_date)->format('d-M-Y') : 'N/A' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="label">Status</td>
                                        <td class="value">{{ $customer->status ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Registered By</td>
                                        <td class="value">{{ $registeredByText }}</td>
                                    </tr>
                                </table>
                            </div>
                            <div class="top-right">
                                <div class="photo-box">
                                    @if ($customer->passport_photo)
                                        <img src="{{ asset($customer->passport_photo) }}" alt="Customer Photo">
                                    @else
                                        <span>PHOTO N/A</span>
                                    @endif
                                </div>
                                <div class="sign-box">
                                    @if (!empty($customer->signature_photo))
                                        <img src="{{ asset($customer->signature_photo) }}" alt="Customer Signature">
                                    @else
                                        <span>SIGN N/A</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- 1. PERSONAL INFO -->
                        <div class="avoid-break">
                            <div class="section-title">1. Personal Information</div>
                            @php
                                $formattedAadhar = !empty($customer->aadhar_number)
                                    ? trim(chunk_split(preg_replace('/\D/', '', $customer->aadhar_number), 4, '-'), '-')
                                    : 'N/A';
                            @endphp
                            <table class="info-table">
                                <tr>
                                    <td class="label">Full Name</td>
                                    <td colspan="3" class="value">{{ $customer->customer_name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Father's Name</td>
                                    <td class="value">{{ $customer->father_name ?? 'N/A' }}</td>
                                    <td class="label">Mother's Name</td>
                                    <td class="value">{{ $customer->mothers_name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Date of Birth</td>
                                    <td class="value">
                                        {{ $customer->dob ? \Carbon\Carbon::parse($customer->dob)->format('d-M-Y') : 'N/A' }}
                                    </td>
                                    <td class="label">Occupation</td>
                                    <td class="value">{{ $customer->occupation ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Gender</td>
                                    <td class="value">{{ $customer->gender ?? 'N/A' }}</td>
                                    <td class="label">Marital Status</td>
                                    <td class="value">{{ $customer->marital_status ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Spouse's Name</td>
                                    <td class="value">{{ $customer->spouse_name ?? 'N/A' }}</td>
                                    <td class="label">Anniversary Date</td>
                                    <td class="value">
                                        {{ $customer->date_of_anniversary ? \Carbon\Carbon::parse($customer->date_of_anniversary)->format('d-M-Y') : 'N/A' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="label">Contact No</td>
                                    <td class="value">{{ $customer->customer_mobile ?? 'N/A' }}</td>
                                    <td class="label">Alternate No</td>
                                    <td class="value">{{ $customer->alternate_mobile ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Email ID</td>
                                    <td class="value">{{ $customer->customer_email ?? 'N/A' }}</td>
                                    <td class="label">Nationality</td>
                                    <td class="value">{{ $customer->nationality ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Aadhar No</td>
                                    <td class="value">{{ $formattedAadhar }}</td>
                                    <td class="label">PAN No</td>
                                    <td class="value">{{ $customer->pan_number ?? 'N/A' }}</td>
                                </tr>
                            </table>
                        </div>

                        <!-- 2. ADDRESS -->
                        <div>
                            <div class="section-title">2. Address Details</div>
                            @php
                                $commAddress = !empty($customer->communication_address)
                                    ? $customer->communication_address
                                    : $customer->address ?? 'N/A';
                                $corrAddress = !empty($customer->correspondence_address)
                                    ? $customer->correspondence_address
                                    : 'N/A';
                            @endphp
                            <table class="info-table">
                                <tr class="avoid-break">
                                    <td class="label" style="width: 20%;">Communication</td>
                                    <td class="value" style="font-weight: normal;">{{ $commAddress }}</td>
                                </tr>
                                <tr class="avoid-break">
                                    <td class="label" style="width: 20%;">Correspondence</td>
                                    <td class="value" style="font-weight: normal;">{{ $corrAddress }}</td>
                                </tr>
                            </table>
                        </div>

                        <!-- 3. BANK -->
                        <div class="avoid-break">
                            <div class="section-title">3. Bank Account Details</div>
                            @php
                                $bank =
                                    $customer->banks && $customer->banks->count() > 0
                                        ? $customer->banks->first()
                                        : null;
                                $accType = $bank->account_type ?? ($customer->account_type ?? 'N/A');
                                $bankName = $bank->bank_name ?? ($customer->bank_name ?? 'N/A');
                                $accName = $bank->account_name ?? ($customer->account_name ?? 'N/A');
                                $accNo = $bank->account_no ?? ($customer->account_no ?? 'N/A');
                                $bankBranch = $bank->branch ?? ($customer->getRawOriginal('branch') ?? 'N/A');
                                $ifsc = $bank->ifsc_code ?? ($customer->ifsc_code ?? 'N/A');
                            @endphp
                            <table class="info-table">
                                <tr>
                                    <td class="label">Account Type</td>
                                    <td class="value">{{ $accType }}</td>
                                    <td class="label">Bank Name</td>
                                    <td class="value">{{ $bankName }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Account Name</td>
                                    <td class="value">{{ $accName }}</td>
                                    <td class="label">Account Number</td>
                                    <td class="value">{{ $accNo }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Branch Name</td>
                                    <td class="value">{{ $bankBranch }}</td>
                                    <td class="label">IFSC Code</td>
                                    <td class="value">{{ $ifsc }}</td>
                                </tr>
                            </table>
                        </div>

                        <!-- 4. NOMINEE -->
                        <div class="avoid-break">
                            <div class="section-title">4. Nominee Information</div>
                            @php
                                $formattedNomAadhar = !empty($customer->nominee_aadhar)
                                    ? trim(
                                        chunk_split(preg_replace('/\D/', '', $customer->nominee_aadhar), 4, '-'),
                                        '-',
                                    )
                                    : 'N/A';
                            @endphp
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <table class="info-table" style="width: 80%;">
                                    <tr>
                                        <td class="label">Nominee Name</td>
                                        <td class="value">{{ $customer->nominee_name ?? 'N/A' }}</td>
                                        <td class="label">Relation</td>
                                        <td class="value">{{ $customer->nominee_relation ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Father's Name</td>
                                        <td class="value">{{ $customer->nominee_father_name ?? 'N/A' }}</td>
                                        <td class="label">Date of Birth</td>
                                        <td class="value">
                                            {{ $customer->nominee_dob ? \Carbon\Carbon::parse($customer->nominee_dob)->format('d-M-Y') : 'N/A' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="label">Contact No</td>
                                        <td class="value">{{ $customer->nominee_mobile ?? 'N/A' }}</td>
                                        <td class="label">Alternate No</td>
                                        <td class="value">{{ $customer->nominee_alternate_mobile ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Aadhar No</td>
                                        <td class="value">{{ $formattedNomAadhar }}</td>
                                        <td class="label">PAN No</td>
                                        <td class="value">{{ $customer->nominee_pan ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Nominee Email</td>
                                        <td class="value">{{ $customer->nominee_email ?? 'N/A' }}</td>
                                        <td class="label">State / District</td>
                                        <td class="value">
                                            {{ $customer->nominee_state ?? 'N/A' }} <span
                                                class="text-danger mx-1">|</span>
                                            {{ $customer->nominee_district ?? 'N/A' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="label">Full Address</td>
                                        <td colspan="3" class="value" style="font-weight: normal;">
                                            {{ $customer->nominee_address ?? 'N/A' }}
                                            @if (!empty($customer->nominee_pincode))
                                                <span class="fw-bold"> (PIN: {{ $customer->nominee_pincode }})</span>
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                                <div class="d-flex flex-column align-items-end gap-1" style="margin-left: 10px;">
                                    <div class="photo-box" style="width: 105px; height: 120px;">
                                        @if ($customer->nom_passport_photo)
                                            <img src="{{ asset($customer->nom_passport_photo) }}"
                                                alt="Nominee Photo">
                                        @else
                                            <span>NOMINEE<br>PHOTO<br>N/A</span>
                                        @endif
                                    </div>
                                    <div class="sign-box" style="width: 105px; height: 42px;">
                                        @if (!empty($customer->nom_signature_photo))
                                            <img src="{{ asset($customer->nom_signature_photo) }}"
                                                alt="Nominee Signature">
                                        @else
                                            <span>NOMINEE SIGN N/A</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 5. CHECKLIST (4 COLUMNS) -->
                        <div class="avoid-break">
                            <div class="section-title">5. Document Verification Checklist</div>
                            <h6 class="mb-1 fw-bold text-primary border-bottom pb-1" style="font-size: 12px;">Customer
                                Documents</h6>
                            <div class="checklist-grid mb-2">
                                @php
                                    $custDocs = [
                                        'Aadhar Card' => $customer->aadharcard,
                                        'PAN Card' => $customer->pancard,
                                        'Bank Passbook' => $customer->bank_passbook_pdf,
                                        '10th Marksheet' => $customer->tenthmarksheet,
                                        '12th Marksheet' => $customer->twelvethmarksheet,
                                        'Graduation Cert.' => $customer->graduationcertificate,
                                        'PG Certificate' => $customer->pgcertificate,
                                        'Driving License' => $customer->drivinglicense,
                                        'Passport' => $customer->passport,
                                        'Signed KYC' => $customer->kyc_pdf ?? null,
                                        'Others' => $customer->otherdoc,
                                    ];
                                @endphp
                                @foreach ($custDocs as $label => $val)
                                    <div class="check-item">
                                        <i class="far {{ $val ? 'fa-check-square' : 'fa-square' }}"></i>
                                        <span
                                            class="{{ $val ? 'text-dark' : 'text-muted' }}">{{ $label }}</span>
                                    </div>
                                @endforeach
                            </div>
                            <h6 class="mb-1 fw-bold text-primary border-bottom pb-1" style="font-size: 12px;">Nominee
                                Documents</h6>
                            <div class="checklist-grid mb-2">
                                @php
                                    $nomDocs = [
                                        'Nominee Aadhar' => $customer->nom_aadharcard,
                                        'Nominee PAN' => $customer->nom_pancard,
                                        'Nominee Passbook' => $customer->nom_bankpassbook,
                                        'Nominee 10th' => $customer->nom_tenthmarksheet,
                                        'Nominee 12th' => $customer->nom_twelvethmarksheet,
                                        'Nominee Graduation' => $customer->nom_graduationcertificate,
                                        'Nominee PG' => $customer->nom_pgcertificate,
                                        'Nom. Driving Lic.' => $customer->nom_drivinglicense,
                                        'Nominee Passport' => $customer->nom_passport,
                                        'Nominee Others' => $customer->nom_otherdoc,
                                    ];
                                @endphp
                                @foreach ($nomDocs as $label => $val)
                                    <div class="check-item">
                                        <i class="far {{ $val ? 'fa-check-square' : 'fa-square' }}"></i>
                                        <span
                                            class="{{ $val ? 'text-dark' : 'text-muted' }}">{{ $label }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- 6. CUSTOMER APPLICATION FORM – TERMS & CONDITIONS -->
                        <div style="margin-top: 10px;">
                            <div class="section-title">6. Customer Application Form – Terms &amp; Conditions</div>

                            <div class="terms-subhead">Section–A: Booking, Allotment &amp; Pricing</div>
                            <ol start="1"
                                style="font-size: 10.5px; line-height: 1.4; padding-left: 18px; text-align: justify; margin-bottom: 6px;">
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Initial
                                        Booking:</strong> An Admission Fee of ₹1,100 and an Enrolment Amount of ₹15,000,
                                    totalling ₹16,100, shall be payable for each unit. The Admission Fee shall not be
                                    adjusted against any payment. Only the Enrolment Amount shall be adjusted against
                                    the total unit cost.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Plot
                                        Allotment:</strong> The customer shall complete payment of 10% of the total unit
                                    cost within 7 days from the booking date, including the previously deposited
                                    Enrolment Amount of ₹15,000.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Agreement
                                        Amount:</strong> The customer shall complete payment of 25% of the total unit
                                    cost within a maximum period of 3 months from the booking date. The applicable
                                    statutory advance payment limit shall be observed before execution of the registered
                                    Agreement for Sale.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Payment
                                        Plan:</strong> Customers may select either the Instant Registry Plan or the EMI
                                    Payment Plan. The payment duration, instalments, due dates and other conditions
                                    shall be governed by the Company's approved Payment Schedule. Any modification shall
                                    require written consent.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Premium
                                        Charges:</strong> The following additional premium charges shall apply to the
                                    base plot price:<br>
                                    &bull; Commercial Plot – 10%, North-East Corner Plot – 7%, Main Road Corner Plot –
                                    5%<br>
                                    &bull; East Facing Plot – 3%, West Facing Plot – 0%<br>
                                    Where multiple premiums apply, the final price shall be determined in writing at the
                                    time of booking.
                                </li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Price
                                        Revision:</strong> The Company reserves the right to revise prices for new
                                    bookings. Prices previously agreed upon under executed agreements shall not be
                                    increased unilaterally.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Plot
                                        Availability:</strong> Plot allotment shall be subject to availability, payment
                                    compliance and the First Come, First Served principle. Booking alone shall not
                                    confer ownership rights.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Plot Change:</strong>
                                    Where necessary, an alternative plot shall be allotted only after written intimation
                                    and obtaining the customer's consent.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Layout
                                        Modification:</strong> Any modification to the layout, plot number, area or
                                    location shall be subject to necessary approvals, customer consent and applicable
                                    laws.</li>
                            </ol>

                            <div class="terms-subhead">Section–B: Payment &amp; Financial Terms</div>
                            <ol start="10"
                                style="font-size: 10.5px; line-height: 1.4; padding-left: 18px; text-align: justify; margin-bottom: 6px;">
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Authorized Bank
                                        Account:</strong> All payments shall be made exclusively to the Company's
                                    official and authorized bank account through UPI, NEFT, RTGS, IMPS, Account Payee
                                    Cheque or other authorized non-cash banking channels.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Strictly No Cash
                                        Payment:</strong> Cash payments shall not be accepted under any circumstances.
                                    Cash payments at the Head Office, Branch Office, Project Site or direct cash
                                    deposits into the Company's bank account are strictly prohibited.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Unauthorized
                                        Payments:</strong> Payments to the bank account, personal UPI ID or unauthorized
                                    QR Code of any employee, officer, marketing associate, agent or other individual are
                                    strictly prohibited. Liability arising from unauthorized payments shall be
                                    determined according to the facts and applicable laws.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Payment
                                        Receipt:</strong> Customers must obtain and safely retain the Company's official
                                    digital or printed receipt for every payment.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Payment
                                        Verification:</strong> Payments shall be considered valid only after actual
                                    receipt in the Company's authorized bank account and verification by the Accounts
                                    Department. Payment screenshots alone shall not constitute final payment
                                    confirmation.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Cheque
                                        Dishonour:</strong> In the event of cheque dishonour, actual bank charges and
                                    prescribed reasonable administrative charges shall be payable in accordance with
                                    applicable laws.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Customer
                                        Passbook:</strong> Customers must safely retain their passbook, payment
                                    receipts, bank records, allotment letter and agreement. Any discrepancy must be
                                    reported to the Company.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Timely
                                        Payment:</strong> Customers must pay all instalments and outstanding amounts
                                    according to the approved Payment Schedule. Delayed payments may attract prescribed
                                    lawful interest or charges.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Payment
                                        Default:</strong> Failure to make scheduled payments for three consecutive
                                    months shall result in written notice. Upon expiry of the notice period, the
                                    allotment may be cancelled or the plot changed with the customer's consent, subject
                                    to applicable laws.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Discounts &amp;
                                        Offers:</strong> All discounts, gifts and promotional benefits shall be subject
                                    to prescribed payment conditions. Failure to comply may result in withdrawal of such
                                    benefits in accordance with the previously declared terms.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Additional
                                        Charges:</strong> Applicable premium charges, government taxes, registration
                                    expenses, maintenance charges and other approved charges shall be borne by the
                                    customer, as disclosed in writing.</li>
                            </ol>

                            <div class="terms-subhead">Section–C: Cancellation &amp; Refund Policy</div>
                            <ol start="21"
                                style="font-size: 10.5px; line-height: 1.4; padding-left: 18px; text-align: justify; margin-bottom: 6px;">
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Non-Refundable
                                        Enrolment Amount:</strong> The Enrolment Amount of ₹15,000 shall be
                                    non-refundable in the event of voluntary cancellation or cancellation due to the
                                    customer's default, subject to applicable laws.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Minimum Refund
                                        Period:</strong> Applications for voluntary refunds shall ordinarily be accepted
                                    only after completion of one year from the initial booking date. This restriction
                                    shall not apply in cases of Company default or statutory refund entitlement.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Refund Due to
                                        Company's Default:</strong> If cancellation arises due to the Company's default,
                                    land disputes, legal restrictions or inability to provide the allotted unit, the
                                    entire deposited amount shall be refunded without deduction, together with 5% simple
                                    interest per annum. Any higher statutory interest or compensation shall also be
                                    payable where applicable.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Refund Due to
                                        Customer's Default:</strong> In the event of voluntary cancellation or
                                    cancellation due to the customer's default, either the Enrolment Amount of ₹15,000
                                    or 10% of the total contracted unit cost, whichever is higher, shall be deducted to
                                    the extent permitted by applicable laws. The Enrolment Amount shall not be deducted
                                    twice, and the total deduction shall not exceed the amount deposited towards the
                                    unit. The remaining amount shall be refunded without interest, unless otherwise
                                    required by law.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Refund Procedure
                                        &amp; Timeline:</strong> Refund applications must be supported by a written
                                    request, customer passbook, payment receipts, allotment letter, agreement (if
                                    executed) and necessary banking documents. Refunds shall be processed within a
                                    maximum period of three months, subject to any shorter statutory deadline.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Refund Mode:</strong>
                                    All refunds shall be made exclusively to the verified bank account of the customer
                                    or legally authorized recipient. Cash refunds are strictly prohibited. All refund
                                    provisions shall be subject to applicable laws.</li>
                            </ol>

                            <div class="terms-subhead">Section–D: Customer Responsibilities &amp; Documentation</div>
                            <ol start="27"
                                style="font-size: 10.5px; line-height: 1.4; padding-left: 18px; text-align: justify; margin-bottom: 6px;">
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>KYC
                                        Documents:</strong> Customers must submit valid identity proof, PAN Card,
                                    photographs, address proof and other necessary documents.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>False
                                        Information:</strong> The Company reserves the right to take appropriate legal
                                    action against customers submitting false information or fraudulent documents.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Change in Personal
                                        Details:</strong> Customers must inform the Company in writing of any changes to
                                    their registered mobile number, email address, correspondence address or other
                                    personal information.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Official
                                        Communication:</strong> The Company may communicate through registered mobile
                                    numbers, WhatsApp, email, SMS or postal correspondence. Statutory notices shall be
                                    issued in accordance with the prescribed legal procedure.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Plot
                                        Transfer:</strong> Transfer of a booked plot or allotment rights before
                                    registration shall be subject to the Company's written approval, necessary
                                    documentation, clearance of outstanding dues and applicable laws.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Nominee &amp; Legal
                                        Heir:</strong> In the event of the customer's death, claims by nominees or legal
                                    heirs shall be settled upon submission of necessary documents and in accordance with
                                    applicable succession laws.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Unauthorized
                                        Commitments:</strong> Unauthorized verbal commitments made by employees, agents
                                    or marketing associates shall not be considered binding upon the Company. However,
                                    the customer's statutory rights shall remain protected.</li>
                            </ol>

                            <div class="terms-subhead">Section–E: Project Development, Registration &amp; Ownership
                            </div>
                            <ol start="34"
                                style="font-size: 10.5px; line-height: 1.4; padding-left: 18px; text-align: justify; margin-bottom: 6px;">
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Project Amenities
                                        &amp; Development:</strong> The following amenities shall be provided in
                                    accordance with the approved project layout and agreement:<br>
                                    &bull; Grand Entrance Gate, Well-Planned &amp; Approved Layout, Electricity &amp;
                                    Street Lighting.<br>
                                    &bull; Vastu-Compliant Plot Planning, wherever proposed, Concrete Roads, Drainage
                                    System.<br>
                                    &bull; 24&times;7 Security System, wherever approved, Green Areas &amp; Other
                                    Approved Common Amenities.<br>
                                    All development works shall be completed within the approved project development
                                    timeline.
                                </li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Registration &amp;
                                        Charges:</strong> Registration shall be completed upon receipt of the entire
                                    unit cost and other lawful outstanding dues, in accordance with the agreement and
                                    applicable laws. Stamp duty, registration charges, mutation charges and other
                                    applicable government charges payable by the customer shall be borne by the
                                    customer.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Possession &amp;
                                        Ownership:</strong> Legal ownership of the unit shall be transferred through a
                                    duly registered Sale Deed. The Company's statutory obligations shall remain
                                    effective even after registration.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Construction, Usage
                                        &amp; Maintenance:</strong> Plots shall be used only for their approved
                                    purposes. Customers shall obtain necessary government approvals before commencing
                                    construction and shall be responsible for previously agreed maintenance charges.
                                </li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Force
                                        Majeure:</strong> In the event of natural disasters, floods, earthquakes, war or
                                    other legally recognized force majeure circumstances, the project timeline may be
                                    extended in accordance with applicable laws. The customer's statutory rights shall
                                    remain protected.</li>
                            </ol>

                            <div class="terms-subhead">Section–F: Company Rights &amp; Legal Provisions</div>
                            <ol start="39"
                                style="font-size: 10.5px; line-height: 1.4; padding-left: 18px; text-align: justify; margin-bottom: 8px;">
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Company Rights &amp;
                                        Statutory Compliance:</strong> The Company reserves the right to revise prices,
                                    payment plans, policies and terms for future bookings. Existing contractual terms
                                    shall not be altered unilaterally to the customer's disadvantage. Where mandatory,
                                    booking, advertising and sales shall commence only after obtaining RERA registration
                                    and necessary statutory approvals. All terms and conditions shall remain subject to
                                    applicable laws.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Grievance Redressal
                                        &amp; Jurisdiction:</strong> Customers may approach the Company Management for
                                    resolution of any complaints or disputes. Subject to applicable laws, disputes shall
                                    fall within the jurisdiction of the competent courts at Darbhanga. Customers shall
                                    retain their right to approach Bihar RERA, Consumer Commissions and other competent
                                    statutory authorities.</li>
                            </ol>

                            <div class="avoid-break"
                                style="border: 1.5px solid #dc3545; background: #fff5f5; padding: 6px 8px; font-size: 10.5px; font-weight: bold; color: #b91c1c; text-align: center; margin-bottom: 10px;">
                                CUSTOMERS ARE STRICTLY PROHIBITED FROM MAKING CASH PAYMENTS OR TRANSFERRING FUNDS TO ANY
                                UNAUTHORIZED BANK ACCOUNT, PERSONAL UPI ID OR UNAUTHORIZED QR CODE.<br>
                                ALWAYS OBTAIN AN OFFICIAL COMPANY RECEIPT FOR EVERY PAYMENT.
                            </div>
                        </div>

                        <!-- CUSTOMER DECLARATION & LAST PAGE SIGNATURES -->
                        <div class="avoid-break"
                            style="margin-top: 8px; border: 1px solid #000; padding: 8px 10px; background: rgba(255,255,255,0.85);">
                            <div
                                style="font-weight: bold; font-size: 12.5px; border-bottom: 1px solid #000; padding-bottom: 3px; margin-bottom: 6px; color: #0f172a;">
                                Customer Declaration
                            </div>
                            <div
                                style="font-size: 10.5px; line-height: 1.4; text-align: justify; margin-bottom: 10px;">
                                <p style="margin-bottom: 4px;">I/We hereby declare that all information furnished in
                                    this Application Form is true and correct.</p>
                                <p style="margin-bottom: 4px;">I/We have carefully read and understood all the above 40
                                    Terms &amp; Conditions, including the Payment Plan, Project Amenities, Cancellation
                                    &amp; Refund Policy, and agree to comply with them, subject to applicable laws.</p>
                                <p style="margin-bottom: 0;">I/We further undertake to make all payments exclusively to
                                    the Company's official and authorized bank account and shall not make any cash
                                    payment or transfer funds to any personal or unauthorized bank account under any
                                    circumstances.</p>
                            </div>

                            <!-- LAST PAGE 4 SIGNATURES -->
                            <table class="info-table"
                                style="margin-bottom: 6px; font-size: 10px; text-align: center;">
                                <tr>
                                    <td
                                        style="width: 25%; vertical-align: bottom; padding-top: 46px; font-weight: bold;">
                                        {{ $customer->customer_name ?? 'N/A' }}<br>
                                        <span style="font-weight: normal; font-size: 9px; color: #444;">Customer Sign.
                                            &amp; Sign. Date</span>
                                    </td>
                                    <td
                                        style="width: 25%; vertical-align: bottom; padding-top: 46px; font-weight: bold;">
                                        {{ $teamHeadText }}<br>
                                        <span style="font-weight: normal; font-size: 9px; color: #444;">Team Head
                                            Signature</span>
                                    </td>
                                    <td
                                        style="width: 25%; vertical-align: bottom; padding-top: 46px; font-weight: bold;">
                                        {{ $associateText }}<br>
                                        <span style="font-weight: normal; font-size: 9px; color: #444;">Associate
                                            Member</span>
                                    </td>
                                    <td
                                        style="width: 25%; vertical-align: bottom; padding-top: 14px; font-weight: bold;">
                                        <div
                                            style="font-size: 8.5px; font-weight: 600; color: #555; margin-bottom: 28px;">
                                            (Sign with Company Seal)</div>
                                        Authorized Signature
                                    </td>
                                </tr>
                            </table>

                            <div style="text-align: center; font-size: 10.5px; margin-top: 4px; color: #333;">
                                <strong>For
                                    {{ $customer->company ? $customer->company->company_name : 'Amitabh Builders & Developers Pvt. Ltd.' }}</strong><br>
                                <span>Your Dream, Our Priority &nbsp;|&nbsp; Trust &bull; Transparency &bull; Quality
                                    &bull; Development</span>
                            </div>
                        </div>

                    </td>
                </tr>
            </tbody>
            <tfoot>
                <tr>
                    <td>
                        <div class="print-sig-spacer"></div>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- HAR PAGE KE BOTTOM SIGNATURES (Customer, Witness, Associate Member) -->
    <div class="print-fixed-signatures">
        <div class="footer-sig-box">
            <div class="footer-sig-line">
                {{ $customer->customer_name ?? 'N/A' }} ({{ $customer->customer_id ?? 'N/A' }})<br>
                <span style="font-weight: normal; font-size: 9px; color: #555;">Customer Sign. &amp; Date</span>
            </div>
        </div>
        <div class="footer-sig-box">
            <div class="footer-sig-line">
                Witness Signature<br>
                <span style="font-weight: normal; font-size: 9px; color: #555;">Witness Sign. &amp; Date</span>
            </div>
        </div>
        <div class="footer-sig-box">
            <div class="footer-sig-line">
                {{ $associateText }}<br>
                <span style="font-weight: normal; font-size: 9px; color: #555;">Associate Member</span>
            </div>
        </div>
    </div>

    <script>
        function fitHeaderAddress() {
            const header = document.querySelector('.kyc-header-wrap');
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
