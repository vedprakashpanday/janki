<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Associate Member Registration Form - {{ $member->member_id ?? 'N/A' }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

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
            width: 250mm;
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
            align-items: flex-start;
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
            width: 150px;
            height: 150px;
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
            width: 150px;
            height: 50px;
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
            grid-template-columns: repeat(3, 1fr);
            gap: 6px;
            font-size: 11.5px;
            padding: 0 5px;
        }

        .check-item {
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: bold;
            text-transform: uppercase;
        }

        /* SIGNATURE BOX (Screen View) */
        .print-fixed-signatures {
            width: 210mm;
            margin: 0 auto 30px auto;
            padding: 12px 15mm;
            background: #fff;
            border: 1px solid #ccc;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 12px;
            box-sizing: border-box;
        }

        .footer-sig-box {
            text-align: center;
            flex: 1 1 0;
            min-width: 0;
        }

        .sig-img-inline {
            max-height: 24px;
            max-width: 100px;
            object-fit: contain;
            display: block;
            margin: 0 auto 2px auto;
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
                margin: 10mm 10mm 14mm 10mm !important;
                /* Footer Bottom Left */
                @bottom-left {
                    content: "YOUR DEDICATION, OUR SUPPORT - TOGETHER TOWARDS A BRIGHTER FUTURE \A NOTE - THIS DOCUMENT IS MAINTAINED AS PART OF THE COMPANY'S OFFICIAL ASSOCIATE RECORDS AND IS SUBJECT TO VERIFICATION.";
                    white-space: pre-wrap;
                    font-size: 8.5px;
                    font-family: Arial, sans-serif;
                    color: #333;
                    border-top: 1px dashed #000;
                    padding-top: 2px !important;
                    margin-top: 0px !important;
                    line-height: 1.15;
                    text-align: center;
                }

                /* Footer Bottom Right */
                @bottom-right {
                    content: "PAGE " counter(page) " OF " counter(pages);
                    font-size: 10px;
                    font-weight: bold;
                    font-family: Arial, sans-serif;
                    color: #000;
                    border-top: 1px dashed #000;
                    padding-top: 2px !important;
                    margin-top: 0px !important;
                    white-space: nowrap;
                }
            }

            body {
                background: #fff !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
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

            .section-title {
                page-break-after: avoid !important;
                break-after: avoid !important;
            }

            .avoid-break .info-table,
            .avoid-break .info-table tr {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }

           tfoot.kyc-sig-tfoot {
                display: table-footer-group !important;
            }

            .print-sig-spacer {
                display: block !important;
                height: 22mm !important;
            }

            .print-fixed-signatures {
                position: fixed !important;
                bottom: 0 !important;
                left: 0 !important;
                right: 0 !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 4px 0 2px 0 !important;
                border: none !important;
                background: #fff !important;
                display: flex !important;
                justify-content: space-between !important;
                align-items: flex-end !important;
                gap: 10px !important;
                z-index: 9999 !important;
            }

            .print-fixed-signatures .footer-sig-box {
                width: auto !important;
                flex: 1 1 0 !important;
            }
        }
    </style>
</head>

<body>

    <div class="no-print" style="width: 210mm; margin: 15px auto 0 auto; display: flex; justify-content: flex-end;">
        <button type="button" onclick="triggerCleanPrint()" class="btn btn-primary shadow-sm">
            <i class="fas fa-print me-2"></i> Print / Download Form
        </button>
    </div>

    <div class="watermark">
        @if ($member->company && !empty($member->company->company_logo))
            <img src="{{ asset($member->company->company_logo) }}" alt="Company Watermark">
        @else
            <h1 style="font-size: 50px; color: #ccc; transform: rotate(-45deg);">
                {{ $member->company ? strtoupper($member->company->company_name) : 'COMPANY LOGO' }}
            </h1>
        @endif
    </div>

    <div class="voucher-box">
        <table class="print-layout-table">
            <tbody>
                <tr>
                    <td>

                        @php
                            $branchObj = !empty($member->branch_id) ? \App\Models\Branch::find($member->branch_id) : null;
                        @endphp

                        <div class="kyc-header-wrap">
                            <x-print-header :company="$member->company" :branch="$branchObj" />
                        </div>
                        <div class="form-title">Associate Member Registration Form</div>

                        @php
                            $desigName = 'N/A';
                            if (!empty($member->designation_id)) {
                                $d = \App\Models\Designation::find($member->designation_id);
                                if ($d) {
                                    $desigName = $d->designation_name;
                                }
                            } elseif (!empty($member->designation) && is_string($member->designation)) {
                                $desigName = $member->designation;
                            }

                            $deptName = 'N/A';
                            if (!empty($member->department_id)) {
                                $dept = \App\Models\Department::find($member->department_id);
                                if ($dept) {
                                    $deptName = $dept->department_name;
                                }
                            }

                            // Registered By: Dono adm_regist (Employee) aur members table me safe check
                            $registeredByText = 'N/A';
                            if (!empty($member->created_by)) {
                                $createdByVal = $member->created_by;
                                if (is_numeric($createdByVal)) {
                                    $creatorEmp = \App\Models\Employee::find((int) $createdByVal);
                                    $creatorMem = !$creatorEmp ? \App\Models\Member::find((int) $createdByVal) : null;
                                } else {
                                    $creatorEmp = \App\Models\Employee::where('member_id', (string) $createdByVal)->first();
                                    $creatorMem = !$creatorEmp ? \App\Models\Member::where('member_id', (string) $createdByVal)->first() : null;
                                }

                                if ($creatorEmp) {
                                    $registeredByText = ($creatorEmp->full_name ?? 'N/A') . ' (' . ($creatorEmp->member_id ?? 'N/A') . ')';
                                } elseif ($creatorMem) {
                                    $registeredByText = ($creatorMem->member_name ?? 'N/A') . ' (' . ($creatorMem->member_id ?? 'N/A') . ')';
                                }
                            }

                            // Approved By: Employee (adm_regist) -> SuperAdmin (ceo_id) -> Director (director_id)
                            $approvedByText = 'N/A';
                            if (!empty($member->approved_by)) {
                                $appCode = trim((string) $member->approved_by);
                                $empApp = \App\Models\Employee::where('member_id', $appCode)->first();
                                if ($empApp) {
                                    $approvedByText = ($empApp->full_name ?? 'N/A') . ' (' . ($empApp->member_id ?? 'N/A') . ')';
                                } else {
                                    $ceoApp = \App\Models\SuperAdmin::where('ceo_id', $appCode)->first();
                                    if ($ceoApp) {
                                        $approvedByText = ($ceoApp->full_name ?? 'N/A') . ' (' . ($ceoApp->ceo_id ?? 'N/A') . ')';
                                    } else {
                                        $dirApp = \App\Models\Director::where('director_id', $appCode)->first();
                                        if ($dirApp) {
                                            $approvedByText = ($dirApp->full_name ?? 'N/A') . ' (' . ($dirApp->director_id ?? 'N/A') . ')';
                                        } else {
                                            $approvedByText = $appCode;
                                        }
                                    }
                                }
                            }

                            // Sponsor / Team Head lookup
                            $teamHeadMember = !empty($member->sponsor_id)
                                ? \App\Models\Member::where('member_id', $member->sponsor_id)->first()
                                : null;

                            $sponsorName = $member->sponsor_name;
                            if (empty($sponsorName) && !empty($member->sponsor_id)) {
                                if ($teamHeadMember) {
                                    $sponsorName = $teamHeadMember->member_name;
                                } else {
                                    $spEmp = \App\Models\Employee::where('member_id', $member->sponsor_id)->first();
                                    if ($spEmp) {
                                        $sponsorName = $spEmp->full_name;
                                    }
                                }
                            }

                            $fatherNameDisplay = $member->father_name ?? ($member->so_do_name ?? 'N/A');
                            $nomFatherNameDisplay = $member->nominee_father_name ?? ($member->nominee_so_do_wo ?? 'N/A');
                        @endphp

                        <!-- OFFICIAL DETAILS -->
                        <div class="top-section avoid-break">
                            <div class="top-left">
                                <table class="info-table">
                                    <tr>
                                        <td class="label">Member ID</td>
                                        <td class="value text-primary fs-6">{{ $member->member_id ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Service ID</td>
                                        <td class="value">{{ $member->service_id ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Sponsor ID</td>
                                        <td class="value">{{ $member->sponsor_id ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Sponsor Name</td>
                                        <td class="value">{{ $sponsorName ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Designation</td>
                                        <td class="value">{{ $desigName }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Department</td>
                                        <td class="value">{{ $deptName }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Grade</td>
                                        <td class="value">{{ $member->grade ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Date of Joining / Stage</td>
                                        <td class="value">
                                            {{ $member->doj ? \Carbon\Carbon::parse($member->doj)->format('d-M-Y') : 'N/A' }}
                                            <span class="text-danger mx-1">|</span> {{ $member->mem_status ?? 'N/A' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="label">Status</td>
                                        <td class="value">{{ $member->status ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Registered By</td>
                                        <td class="value">{{ $registeredByText }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Approved By</td>
                                        <td class="value">{{ $approvedByText }}</td>
                                    </tr>
                                </table>
                            </div>
                            <div class="top-right">
                                <div class="photo-box">
                                    @if ($member->passport_photo)
                                        <img src="{{ asset($member->passport_photo) }}" alt="Passport">
                                    @else
                                        <span>PHOTO N/A</span>
                                    @endif
                                </div>
                                <div class="sign-box">
                                    @if ($member->sign)
                                        <img src="{{ asset($member->sign) }}" alt="Signature">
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
                                $formattedAadhar = !empty($member->aadhar_number)
                                    ? trim(chunk_split(preg_replace('/\D/', '', $member->aadhar_number), 4, '-'), '-')
                                    : 'N/A';
                            @endphp
                            <table class="info-table">
                                <tr>
                                    <td class="label">Full Name</td>
                                    <td colspan="3" class="value">{{ $member->member_name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Father's Name</td>
                                    <td class="value">{{ $fatherNameDisplay }}</td>
                                    <td class="label">Mother's Name</td>
                                    <td class="value">{{ $member->parents_name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Date of Birth</td>
                                    <td class="value">
                                        {{ $member->dob ? \Carbon\Carbon::parse($member->dob)->format('d-M-Y') : 'N/A' }}
                                    </td>
                                    <td class="label">Gender</td>
                                    <td class="value">{{ $member->gender ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Blood Group</td>
                                    <td class="value">{{ $member->blood_group ?? 'N/A' }}</td>
                                    <td class="label">Marital Status</td>
                                    <td class="value">{{ $member->marital_status ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Spouse's Name</td>
                                    <td class="value">{{ $member->spouse_name ?? 'N/A' }}</td>
                                    <td class="label">Anniversary Date</td>
                                    <td class="value">
                                        {{ $member->date_of_anniversary ? \Carbon\Carbon::parse($member->date_of_anniversary)->format('d-M-Y') : 'N/A' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="label">Contact No</td>
                                    <td class="value">{{ $member->mobile ?? 'N/A' }}</td>
                                    <td class="label">Alternate No</td>
                                    <td class="value">{{ $member->alternate_mobile ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Email ID</td>
                                    <td class="value">{{ $member->email ?? 'N/A' }}</td>
                                    <td class="label">Nationality</td>
                                    <td class="value">{{ $member->nationality ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Aadhar No</td>
                                    <td class="value">{{ $formattedAadhar }}</td>
                                    <td class="label">PAN No</td>
                                    <td class="value">{{ $member->pan_number ?? 'N/A' }}</td>
                                </tr>
                            </table>
                        </div>

                       <!-- 2. ADDRESS -->
                        <div class="avoid-break">
                            <div class="section-title">2. Address Details</div>
                            @php
                                $commAddress = !empty($member->communication_address)
                                    ? $member->communication_address
                                    : ($member->address ?? 'N/A');
                                $corrAddress = !empty($member->correspondence_address)
                                    ? $member->correspondence_address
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
                                $bank       = ($member->banks && $member->banks->count() > 0) ? $member->banks->first() : null;
                                $accType    = $bank->account_type ?? $member->account_type ?? 'N/A';
                                $bankName   = $bank->bank_name ?? $member->bank_name ?? 'N/A';
                                $accName    = $bank->account_name ?? $member->account_name ?? 'N/A';
                                $accNo      = $bank->account_no ?? $member->account_no ?? 'N/A';
                                $bankBranch = $bank->branch ?? ($member->getRawOriginal('branch') ?? 'N/A');
                                $ifsc       = $bank->ifsc_code ?? $member->ifsc_code ?? 'N/A';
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
                        @php
                            $formattedNomAadhar = !empty($member->nominee_aadhar)
                                ? trim(chunk_split(preg_replace('/\D/', '', $member->nominee_aadhar), 4, '-'), '-')
                                : 'N/A';

                            $nomAddrRaw = $member->nominee_address_json ?? null;
                            $nomAddrArr = is_array($nomAddrRaw)
                                ? $nomAddrRaw
                                : (is_string($nomAddrRaw) ? (json_decode($nomAddrRaw, true) ?: []) : []);

                            $formatNomAddr = function ($section, $fallback = 'N/A') {
                                if (!is_array($section) || empty(array_filter($section))) {
                                    return !empty($fallback) ? $fallback : 'N/A';
                                }
                                $parts = [];
                                foreach ($section as $k => $v) {
                                    $clean = trim((string) $v);
                                    $parts[] = $k . ' :- ' . ($clean !== '' ? $clean : 'N/A');
                                }
                                return implode(', ', $parts);
                            };

                            $nomCommAddress = $formatNomAddr(
                                $nomAddrArr['communication_address'] ?? [],
                                $member->nominee_address ?? 'N/A'
                            );
                            $nomCorrAddress = $formatNomAddr(
                                $nomAddrArr['correspondence_address'] ?? [],
                                $member->nominee_address ?? 'N/A'
                            );
                        @endphp
                        <div class="avoid-break">
                            <div class="section-title">4. Nominee Information</div>
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <table class="info-table" style="width: 80%;">
                                    <tr>
                                        <td class="label">Nominee Name</td>
                                        <td class="value">{{ $member->nominee_name ?? 'N/A' }}</td>
                                        <td class="label">Relation</td>
                                        <td class="value">{{ $member->nominee_relation ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Father's Name</td>
                                        <td class="value">{{ $nomFatherNameDisplay }}</td>
                                        <td class="label">Date of Birth</td>
                                        <td class="value">
                                            {{ $member->nominee_dob ? \Carbon\Carbon::parse($member->nominee_dob)->format('d-M-Y') : 'N/A' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="label">Contact No</td>
                                        <td class="value">{{ $member->nominee_mobile ?? 'N/A' }}</td>
                                        <td class="label">Alternate No</td>
                                        <td class="value">{{ $member->nominee_alternate_mobile ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Aadhar No</td>
                                        <td class="value">{{ $formattedNomAadhar }}</td>
                                        <td class="label">PAN No</td>
                                        <td class="value">{{ $member->nominee_pan ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Nominee Email</td>
                                        <td class="value">{{ $member->nominee_email ?? 'N/A' }}</td>
                                        <td class="label">State / District</td>
                                        <td class="value">
                                            {{ $member->nominee_state ?? 'N/A' }} <span class="text-danger mx-1">|</span>
                                            {{ $member->nominee_district ?? 'N/A' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="label">Communication Address</td>
                                        <td colspan="3" class="value" style="font-weight: normal;">
                                            {{ $nomCommAddress }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="label">Correspondence Address</td>
                                        <td colspan="3" class="value" style="font-weight: normal;">
                                            {{ $nomCorrAddress }}
                                        </td>
                                    </tr>
                                </table>
                                <div class="d-flex flex-column align-items-end gap-1" style="margin-left: 10px;">
                                    <div class="photo-box" style="width: 105px; height: 120px;">
                                        @if ($member->nom_passport_photo)
                                            <img src="{{ asset($member->nom_passport_photo) }}" alt="Nominee Photo">
                                        @else
                                            <span>NOMINEE<br>PHOTO<br>N/A</span>
                                        @endif
                                    </div>
                                    <div class="sign-box" style="width: 105px; height: 42px;">
                                        @if (!empty($member->nom_signature_photo))
                                            <img src="{{ asset($member->nom_signature_photo) }}" alt="Nominee Signature">
                                        @else
                                            <span>NOMINEE SIGN N/A</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 5. CHECKLIST -->
                        <div class="avoid-break">
                            <div class="section-title">5. Document Verification Checklist</div>
                            <h6 class="mb-1 fw-bold text-primary border-bottom pb-1" style="font-size: 12px;">Member Documents</h6>
                            <div class="checklist-grid mb-2">
                                @php
                                    $memDocs = [
                                        'Aadhar Card' => $member->aadharcard,
                                        'PAN Card' => $member->pancard,
                                        'Bank Passbook' => $member->bankpassbook,
                                        '10th Marksheet' => $member->tenthmarksheet,
                                        '12th Marksheet' => $member->twelvethmarksheet,
                                        'Graduation Cert.' => $member->graduationcertificate,
                                        'PG Certificate' => $member->pgcertificate,
                                        'Driving License' => $member->drivinglicense,
                                        'Passport' => $member->passport,
                                        'Others' => $member->otherdoc,
                                    ];
                                @endphp
                                @foreach ($memDocs as $label => $val)
                                    <div class="check-item">
                                        <i class="far {{ $val ? 'fa-check-square' : 'fa-square' }}"></i>
                                        <span class="{{ $val ? 'text-dark' : 'text-muted' }}">{{ $label }}</span>
                                    </div>
                                @endforeach
                            </div>
                            <h6 class="mb-1 fw-bold text-primary border-bottom pb-1" style="font-size: 12px;">Nominee Documents</h6>
                            <div class="checklist-grid mb-2">
                                @php
                                    $nomDocs = [
                                        'Nominee Aadhar' => $member->nom_aadharcard,
                                        'Nominee PAN' => $member->nom_pancard,
                                        'Nominee Passbook' => $member->nom_bankpassbook,
                                        'Nominee 10th' => $member->nom_tenthmarksheet,
                                        'Nominee 12th' => $member->nom_twelvethmarksheet,
                                        'Nominee Graduation' => $member->nom_graduationcertificate,
                                        'Nominee PG' => $member->nom_pgcertificate,
                                        'Nom. Driving Lic.' => $member->nom_drivinglicense,
                                        'Nominee Passport' => $member->nom_passport,
                                        'Nominee Others' => $member->nom_otherdoc,
                                    ];
                                @endphp
                                @foreach ($nomDocs as $label => $val)
                                    <div class="check-item">
                                        <i class="far {{ $val ? 'fa-check-square' : 'fa-square' }}"></i>
                                        <span class="{{ $val ? 'text-dark' : 'text-muted' }}">{{ $label }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- 6. SERVICE RECORD HISTORY (Sirf current company_code wale records dikhenge) -->
                        @php
                            $currentCompanyCode = $member->company->company_code
                                ?? (str_contains((string) $member->member_id, '-') ? explode('-', (string) $member->member_id)[0] : null);

                            $relatedMemberIds = !empty($member->service_id)
                                ? \App\Models\Member::where('service_id', (string) $member->service_id)
                                    ->where('status', '!=', 'inactive')
                                    ->pluck('id')
                                    ->toArray()
                                : [$member->id];

                            if (!in_array($member->id, $relatedMemberIds)) {
                                $relatedMemberIds[] = $member->id;
                            }

                            $allServiceRecords = \App\Models\MemberServiceRecord::with(['member.company', 'member.branch', 'member.department'])
                                ->where(function ($q) use ($member, $relatedMemberIds) {
                                    $q->whereIn('member_id_ref', $relatedMemberIds);
                                    if (!empty($member->service_id)) {
                                        $q->orWhere('service_code', (string) $member->service_id);
                                    }
                                })
                                ->orderBy('action_date', 'asc')
                                ->orderBy('id', 'asc')
                                ->get();

                            $oldestDoj = $allServiceRecords->whereNotNull('action_date')->min('action_date')
                                ?? $member->doj;

                            $daysSinceOldestDoj = $oldestDoj
                                ? \Carbon\Carbon::parse($oldestDoj)->diffInDays(\Carbon\Carbon::now(), false)
                                : 0;

                            $serviceRecords = $allServiceRecords->filter(function ($rec) use ($currentCompanyCode) {
                                if (empty($currentCompanyCode)) return true;
                                $code = strtoupper((string) $currentCompanyCode);
                                $recCompCode = strtoupper((string) ($rec->company_code ?? ''));
                                $recMemId = strtoupper((string) ($rec->member->member_id ?? ''));

                                return $recCompCode === $code || str_starts_with($recMemId, $code . '-');
                            })->values();

                            $showServiceHistory = $daysSinceOldestDoj > 30 && $serviceRecords->count() > 0;
                            $rulesSectionNo = $showServiceHistory ? 7 : 6;
                        @endphp

                        @if ($showServiceHistory)
                            <div class="avoid-break">
                                <div class="section-title">6. Service Record History</div>
                                <table class="info-table" style="font-size: 11px;">
                                    <thead>
                                        <tr style="background-color: #1e293b; color: #fff;">
                                            <th>Member ID</th>
                                            <th>Company Name</th>
                                            <th>Head Office / Branch</th>
                                            <th>Department</th>
                                            <th>Designation</th>
                                            <th>Date of Joining</th>
                                            <th>Stage / Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($serviceRecords as $rec)
                                            @php
                                                $details = is_array($rec->action_details) ? $rec->action_details : [];
                                                $recMember = $rec->member;
                                                $recComp = $rec->company_code
                                                    ? \App\Models\Company::where('company_code', (string) $rec->company_code)->first()
                                                    : ($recMember ? $recMember->company : null);
                                                $branchId = $details['branch_id'] ?? ($recMember ? $recMember->branch_id : null);
                                                $recBranch = $branchId ? \App\Models\Branch::find($branchId) : null;
                                                $recDept = ($recMember && $recMember->department)
                                                    ? $recMember->department->department_name
                                                    : $deptName;
                                                $recDesigRaw = $details['new_designation']
                                                    ?? $details['designation']
                                                    ?? ($recMember ? $recMember->getRawOriginal('designation') : null);
                                                $recDesig = (is_string($recDesigRaw) && !empty($recDesigRaw)) ? $recDesigRaw : 'N/A';
                                                $recStage = $details['new_status']
                                                    ?? $rec->action_type
                                                    ?? ($recMember ? $recMember->mem_status : 'N/A');
                                            @endphp
                                            <tr>
                                                <td>{{ $recMember->member_id ?? ($member->member_id ?? 'N/A') }}</td>
                                                <td>{{ $recComp->company_name ?? ($rec->company_code ?? 'N/A') }}</td>
                                                <td>{{ $recBranch ? ($recBranch->branch_name ?? 'HEAD OFFICE') : 'HEAD OFFICE' }}</td>
                                                <td>{{ $recDept }}</td>
                                                <td>{{ $recDesig }}</td>
                                                <td>{{ $rec->action_date ? \Carbon\Carbon::parse($rec->action_date)->format('d-M-Y') : 'N/A' }}</td>
                                                <td>{{ $recStage }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        <!-- TERMS & CONDITIONS (MARKETING ASSOCIATE) -->
                        <div style="margin-top: 10px;">
                            <div class="section-title">{{ $rulesSectionNo }}. Marketing Associate – Terms &amp; Conditions</div>
                            <ol style="font-size: 11px; line-height: 1.4; padding-left: 18px; text-align: justify; margin-bottom: 10px;">
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Nature of Association:</strong> The Marketing Associate shall work independently on a commission-based basis and shall not be considered a salaried employee of the Company. However, applicable statutory provisions governing the actual working relationship shall prevail.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Commission Structure:</strong> Commission shall be payable in accordance with the Company's prevailing commission policy, approved business plan and prescribed booking criteria.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Commission Eligibility:</strong> Commission shall be calculated on eligible business and actual payments received and duly verified by the Company.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Commission Payment:</strong> Commission shall be released after verification of customer payments, required documentation and Management approval. The Company shall release eligible commissions twice every month:<br>
                                    &bull; <strong>First Payment Cycle:</strong> Between the 1st and 5th of every month.<br>
                                    &bull; <strong>Second Payment Cycle:</strong> Between the 15th and 20th of every month.
                                </li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Booking Cancellation:</strong> If a customer's booking is cancelled for any reason, no commission, incentive or bonus shall be payable to the concerned Marketing Associate against such booking. If any commission, incentive or bonus has already been paid, the Company reserves the right to recover or adjust such amount against future commission payments. This provision shall also apply in cases of customer refunds or payment reversals.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Authorized Payment &amp; Cash Collection Prohibition:</strong> Under no circumstances shall any Marketing Associate collect cash or receive payments from customers through personal bank accounts, UPI, QR Codes or any third-party account towards booking, allotment, agreement, monthly instalments or any other purpose. All customer payments must be made directly to the Company's authorized bank account or authorized payment counter.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Commission Hold:</strong> If any prima facie credible complaint or evidence is received regarding the collection of cash or unauthorized payments from customers by a Marketing Associate, the Company reserves the right to immediately place the Associate's entire pending and upcoming commission payments on temporary hold. Written notice shall be provided to the concerned Associate. Commission payments shall remain suspended until completion of a time-bound investigation, submission of the Associate's explanation, verification of the amount and final resolution of the dispute. If misconduct is established, the Company may recover the amount, terminate the association and initiate necessary legal proceedings. Final financial settlement shall be subject to applicable laws and contractual provisions.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>False Commitments &amp; Assurances:</strong> No Associate shall make unauthorized promises, commitments, assurances, discounts or misleading representations to any customer without the Company's approval.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Price &amp; Payment Plan:</strong> All Associates shall strictly comply with the Company's officially approved property prices, payment plans, offers and booking terms.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Customer Documentation:</strong> Associates shall be responsible for submitting accurate customer details, KYC documents, booking forms and other required documents to the Company.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Business Performance:</strong> Associates shall make reasonable efforts to generate genuine customer leads, arrange site visits, maintain regular customer follow-ups and achieve mutually agreed business targets.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Discipline &amp; Professional Conduct:</strong> All Associates shall maintain professional discipline, honesty, transparency, integrity and respectful behaviour towards customers, employees and fellow Associates.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Meetings &amp; Training:</strong> Associates shall participate in business meetings, training programmes and project-related briefings organized by the Company, as mutually agreed.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Marketing &amp; Advertisement:</strong> No advertisement, banner, brochure, social media promotion or promotional material using the Company's name, logo or project details shall be published without prior approval from the Company.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Confidentiality:</strong> Associates shall not disclose, share or misuse the Company's internal information, customer details, business records, pricing policies or commission structures. This obligation shall continue even after termination of the association, except where disclosure is required by law.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Conflict of Interest:</strong> Associates shall not divert Company-generated customers or leads to competing projects or misuse Company resources for personal business interests.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>KYC &amp; Bank Details:</strong> Every Associate must submit a valid PAN Card, identity proof, address proof, bank account details and other required documents. Any changes in personal or banking information must be communicated to the Company.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>TDS &amp; Statutory Deductions:</strong> Applicable Tax Deducted at Source (TDS) and other statutory deductions shall be made from commission payments in accordance with prevailing laws.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Business Expenses:</strong> All personal, travelling, communication and marketing-related expenses shall be borne by the Associate unless specifically approved by the Company.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Customer Lead Registration:</strong> Every prospective customer's details must be registered in the Company's official records. In case of multiple claims over the same customer, commission eligibility shall be determined on the basis of verified records and the Company's prescribed policy.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Limitation of Authority:</strong> No Associate shall execute agreements, issue receipts or allotment letters, or sign any document on behalf of the Company without prior written authorization.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Misconduct &amp; Financial Loss:</strong> Associates shall be liable for proven financial losses suffered by the Company due to fraud, misrepresentation, unauthorized transactions or wilful misconduct committed by them, subject to applicable laws.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Statutory Compliance:</strong> All Associates shall comply with applicable RERA regulations, taxation laws and other statutory requirements. Real Estate Agent Registration shall be mandatory wherever required by law. No Associate shall market or facilitate bookings for any project that has not obtained the mandatory statutory registration.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Suspension &amp; Termination:</strong> The Company reserves the right to suspend or terminate the association in cases of fraud, indiscipline, violation of Company policies or material breach of contractual terms, after providing written notice and an opportunity to submit an explanation, wherever appropriate.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Full &amp; Final Settlement:</strong> Upon termination or voluntary separation, eligible outstanding commissions, advances and other recoverable amounts shall be settled after proper verification and reconciliation of accounts.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Return of Company Property:</strong> Upon termination of the association, the Associate shall return all identity cards, documents, promotional materials and other Company property provided to them.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Policy Amendment:</strong> The Company reserves the right to revise its commission structure, business policies and operational guidelines from time to time. Such amendments shall be communicated to Associates and applied prospectively. Previously earned eligible commission rights shall remain protected.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Jurisdiction:</strong> All disputes shall be subject to the jurisdiction of competent courts at Darbhanga, Bihar, without prejudice to applicable statutory rights and legal remedies.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Customer Payment Follow-up:</strong> Associates shall maintain regular contact with customers introduced through them and encourage timely payment of allotment amounts, agreement amounts and monthly instalments. Under no circumstances shall Associates personally collect payments from customers.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Commission on Genuine Business:</strong> No commission shall be payable merely for introducing or enrolling new Marketing Associates. Commission shall be payable only on genuine property-related business in accordance with the Company's approved commission policy.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Commission Discrepancy:</strong> Any discrepancy, error or objection relating to the commission statement must be reported to the Company in writing within 15 days of receiving the statement. This period shall not restrict the Associate's statutory rights.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Associate Code Misuse:</strong> No Associate shall transfer their Associate Code to another person or make unauthorized use of another Associate's Code.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Sponsor &amp; Team Change:</strong> No change in an Associate's Sponsor, Team or Business Structure shall be permitted without prior written approval from the Company Management.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Fake Booking Prohibition:</strong> Fake bookings, false customer details or artificial business transactions intended to obtain commissions, incentives, promotions or other benefits are strictly prohibited. If such misconduct is established, the Company reserves the right to take appropriate action.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Incentives, Rewards &amp; Gifts:</strong> Incentives, rewards, tours and gifts announced by the Company shall be provided only after fulfilment of prescribed business targets, eligibility criteria and verification of genuine business.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Unauthorized Additional Charges:</strong> Associates shall not demand or collect any additional service charges, consultancy fees, commission, convenience charges or personal benefits from customers beyond the amounts officially prescribed by the Company.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Company Reputation &amp; Goodwill:</strong> Associates shall not knowingly publish, circulate or communicate false or misleading information concerning the Company, Management, employees or fellow Associates. However, legitimate complaints and statutory legal rights shall remain protected.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Identity Card Usage:</strong> Identity cards and authorization letters issued by the Company shall be used exclusively for authorized business activities and shall not be transferred to any other person.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Inactive Associate:</strong> If an Associate remains commercially inactive for a continuous period of 180 days, the Company reserves the right to deactivate the Associate's membership or code after prior notice. Previously earned eligible commissions shall remain protected. Reactivation shall be subject to the Company's prescribed policy.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Use of Company Resources:</strong> Company offices, vehicles, internet facilities, employees, promotional materials and other resources shall be used exclusively for authorized business purposes.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Advance Commission Prohibition:</strong> No claim for advance commission shall be entertained unless the relevant customer payment has actually been received by the Company.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Official Payment Receipt:</strong> Associates shall ensure that customers receive official receipts issued by the Company against their payments. Any payment discrepancy or financial irregularity must be immediately reported to the Company.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Rank &amp; Promotion:</strong> The designation, rank, promotion and business benefits of Marketing Associates shall be determined in accordance with the Company's prescribed policies, genuine business performance and eligibility criteria. Marketing ranks shall not be considered salaried employment positions or directorships of the Company.</li>
                            </ol>
                        </div>

                        </td>
                </tr>
                <tr style="page-break-before: always; break-before: page; page-break-inside: avoid; break-inside: avoid;">
                    <td>
                        <!-- DECLARATION & UNDERTAKING -->
                        <div class="avoid-break" style="margin-top: 5px; margin-bottom: 35px; border: 1px solid #000; padding: 8px 10px; background: rgba(255,255,255,0.85);">
                                Declaration &amp; Undertaking
                            </div>
                            <div style="font-size: 10.5px; line-height: 1.4; text-align: justify; margin-bottom: 8px;">
                                <p style="margin-bottom: 4px;">I hereby declare that I have carefully read and fully understood all the above-mentioned 43 Terms &amp; Conditions and applicable annexures, and I voluntarily accept them without any pressure, coercion or undue influence.</p>
                                <p style="margin-bottom: 4px;">I agree to work independently as a commission-based Marketing Associate and shall receive commission strictly in accordance with the Company's prescribed commission policy.</p>
                                <p style="margin-bottom: 4px;">I undertake to comply with the Company's rules, business policies, professional discipline and confidentiality obligations and shall protect the Company's reputation, goodwill and legitimate business interests.</p>
                                <p style="margin-bottom: 4px;">I further declare that under no circumstances shall I collect cash or receive any payment from customers through my personal bank account, UPI, QR Code or any other unauthorized payment channel.</p>
                                <p style="margin-bottom: 4px;">In the event of a violation of this provision, I agree that the Company may temporarily withhold my entire pending and upcoming commission payments until resolution of the dispute, recover the applicable amount, terminate my association and initiate necessary legal proceedings in accordance with the agreed terms and applicable laws.</p>
                                <p style="margin-bottom: 4px;">I further agree that if a customer's booking is cancelled, I shall not be entitled to receive any commission, incentive or bonus against such booking. Any amount previously received against the cancelled booking may be recovered or adjusted by the Company against my future commission payments.</p>
                                <p style="margin-bottom: 4px;">I hereby confirm that all personal information, documents and bank account details submitted by me are true and correct to the best of my knowledge and belief.</p>
                                <p style="margin-bottom: 0;">I acknowledge that I have received a copy of this Agreement along with the applicable annexures.</p>
                            </div>

                            <div style="font-weight: bold; font-size: 11.5px; margin-bottom: 4px; color: #0f172a;">
                                Associate Details
                            </div>
                            <table class="info-table" style="margin-bottom: 8px; font-size: 11px;">
                                <tr>
                                    <td class="label">Contracting Company</td>
                                    <td class="value" colspan="3">{{ $member->company ? $member->company->company_name : 'AMITABH BUILDERS & DEVELOPERS PVT. LTD.' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Associate Name</td>
                                    <td class="value">{{ $member->member_name ?? 'N/A' }}</td>
                                    <td class="label">Father's Name</td>
                                    <td class="value">{{ $fatherNameDisplay }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Associate Code</td>
                                    <td class="value">{{ $member->member_id ?? 'N/A' }}</td>
                                    <td class="label">Mobile Number</td>
                                    <td class="value">{{ $member->mobile ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">PAN Number</td>
                                    <td class="value">{{ $member->pan_number ?? 'N/A' }}</td>
                                    <td class="label">Branch Name</td>
                                    <td class="value">{{ $branchObj ? $branchObj->branch_name : 'HEAD OFFICE' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Sponsor Name</td>
                                    <td class="value">{{ $sponsorName ?? 'N/A' }}</td>
                                    <td class="label">Sponsor Code</td>
                                    <td class="value">{{ $member->sponsor_id ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Date of Registration</td>
                                    <td class="value">{{ $member->doj ? \Carbon\Carbon::parse($member->doj)->format('d-M-Y') : 'N/A' }}</td>
                                    <td class="label">Place / Date</td>
                                    <td class="value" style="font-weight: normal;">_______________ / __________</td>
                                </tr>
                            </table>

                            <div style="text-align: center; font-size: 10.5px; margin-top: 4px; color: #333;">
                                <strong>TRUST • TRANSPARENCY • QUALITY • DEVELOPMENT</strong><br>
                                <span>Your Land. Your Home. Your Future.</span>
                            </div>
                        </div>

                    </td>
                </tr>
            </tbody>
          <tfoot class="kyc-sig-tfoot">
                <tr>
                    <td>
                        <div class="print-sig-spacer"></div>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- SIGNATURES (Har printed page par footer ke theek upar bottom mein fixed rahega) -->
    <div class="print-fixed-signatures" style="width: 210mm; margin: 0 auto 20px auto; padding: 10px 15mm; border: 1px solid #ccc;">
        <div class="footer-sig-box">
            @if (!empty($member->sign))
                <img src="{{ asset($member->sign) }}" alt="Member Sign" class="sig-img-inline">
            @endif
            <div class="footer-sig-line">
                {{ $member->member_name ?? 'N/A' }} ({{ $member->member_id ?? 'N/A' }})<br>
                <span style="font-weight: normal; font-size: 9px; color: #555;">
                    Associate Member Signature
                </span>
            </div>
        </div>

        <div class="footer-sig-box">
            @if ($teamHeadMember && !empty($teamHeadMember->sign))
                <img src="{{ asset($teamHeadMember->sign) }}" alt="Team Head Sign" class="sig-img-inline">
            @endif
            <div class="footer-sig-line">
                {{ $sponsorName ?? 'Team Head' }} ({{ $member->sponsor_id ?? 'N/A' }})<br>
                <span style="font-weight: normal; font-size: 9px; color: #555;">
                    Team Head Signature
                </span>
            </div>
        </div>

        <div class="footer-sig-box">
            <div class="footer-sig-line">
                Authorized Signatory<br>
                <span style="font-weight: normal; font-size: 9px; color: #555;">
                    (Official Seal &amp; Signature)
                </span>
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

        function triggerCleanPrint() {
            fitHeaderAddress();
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    window.print();
                });
            });
        }

        window.addEventListener('DOMContentLoaded', fitHeaderAddress);
        window.addEventListener('load', fitHeaderAddress);
        window.addEventListener('beforeprint', fitHeaderAddress);
    </script>

</body>

</html>