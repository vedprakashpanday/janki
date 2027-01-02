<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Associate Registration Form - {{ $member->member_id ?? 'N/A' }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @php
        $escCss = function ($val) {
            $clean = preg_replace('/\s+/', ' ', trim((string) $val));
            return str_replace(['\\', '"'], ['\\\\', '\\"'], $clean);
        };

        $sponsorSigTitle = ($teamHead && !empty($teamHead->member_name))
            ? ($teamHead->member_name . ' (' . $teamHead->member_id . ')')
            : (!empty($member->sponsor_name) ? ($member->sponsor_name . ' (' . ($member->sponsor_id ?? '') . ')') : 'Sponsor / Referral Signature');

        $memSigCssLabel  = $escCss(strtoupper(($member->member_name ?? 'N/A') . ' (' . ($member->member_id ?? 'N/A') . ')'));
        $sponSigCssLabel = $escCss(strtoupper($sponsorSigTitle));
    @endphp

    <style>
        html,
        body {
            background: #e9ecef;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif !important;
            color: #000;
            font-size: 12px;
            margin: 0;
            padding: 0;
            text-transform: uppercase !important;
        }

        /* SCREEN VIEW CONTAINER */
        .voucher-box {
            width: 210mm;
            min-height: 297mm;
            margin: 20px auto;
            padding: 10mm 14mm;
            border: 1px solid #ccc;
            background: #fff;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.15);
            box-sizing: border-box;
            position: relative;
            z-index: 5;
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
            opacity: 0.11 !important;
            z-index: 9998 !important;
            pointer-events: none !important;
        }

        .watermark img {
            width: 380px !important;
            max-width: 70% !important;
            height: auto !important;
        }

        /* CONTENT STYLES */
        .form-title {
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
            background: #1e293b;
            color: white;
            padding: 4px 15px;
            display: block;
            text-align: center;
            margin: 8px 0;
            border-radius: 4px;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .top-section {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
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
            width: 112px;
            height: 130px;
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
            width: 112px;
            height: 42px;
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
            margin-top: 8px;
            margin-bottom: 5px;
            background: rgba(241, 245, 249, 0.9);
            padding: 3px 6px;
            font-size: 12.5px;
            color: #0f172a;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .info-table {
            width: 100%;
            margin-bottom: 6px;
            border-collapse: collapse;
        }

        .info-table td,
        .info-table th {
            padding: 2.5px 6px;
            border: 1px solid #000;
            vertical-align: middle;
        }

        .info-table td.label {
            font-weight: bold;
            width: 21%;
            background-color: #f0f0f0;
            color: #000;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .info-table td.value {
            width: 29%;
            font-weight: 600;
            color: #222;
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

        /* COMMON RULES & REGULATIONS STYLES */
        .rules-subtitle {
            font-size: 10.5px;
            font-weight: 700;
            color: #1e293b;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            padding: 4px 8px;
            margin-bottom: 6px;
            text-align: center;
            page-break-after: avoid;
        }

        .rule-block {
            margin-bottom: 5px;
            font-size: 10.5px;
            line-height: 1.38;
            text-align: justify;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .rule-heading {
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 1.5px;
        }

        .rule-list {
            margin: 0;
            padding-left: 16px;
            list-style-type: disc;
        }

        .rule-list li {
            margin-bottom: 1.5px;
        }

        .rule-para {
            margin: 0 0 1.5px 12px;
        }

        /* SCREEN PREVIEW SIGNATURE BOX */
        .screen-only-signatures {
            width: 210mm;
            margin: 0 auto 30px auto;
            padding: 16px 14mm 12px 14mm;
            background: #fff;
            border: 1px solid #ccc;
            display: flex;
            justify-content: space-between;
            gap: 12px;
            box-sizing: border-box;
            position: relative;
            z-index: 5;
        }

        .footer-sig-box {
            text-align: center;
            width: 31%;
            padding-top: 26px;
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
                margin: 9mm 10mm 32mm 10mm !important;

                /* Bottom Left: Associate Signature + Dotted Border + Tagline */
                @bottom-left {
                    content: "____________________________________________________\A {{ $memSigCssLabel }}\A ASSOCIATE SIGNATURE\A - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - -\A YOUR DEDICATION, OUR SUPPORT";
                    white-space: pre;
                    font-size: 9.5px;
                    font-weight: 700;
                    font-family: 'Inter', 'Segoe UI', Arial, sans-serif !important;
                    color: #000;
                    padding: 10mm 0 0 0 !important;
                    vertical-align: top;
                    line-height: 1.38;
                    text-align: center;
                }

                /* Bottom Center: Sponsor Signature + Dotted Border + Record Note */
                @bottom-center {
                    content: "____________________________________________________\A {{ $sponSigCssLabel }}\A TEAM HEAD SIGNATURE & DATE\A - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - -\A OFFICIAL ASSOCIATE RECORD - SUBJECT TO VERIFICATION";
                    white-space: pre;
                    font-size: 9.5px;
                    font-weight: 700;
                    font-family: 'Inter', 'Segoe UI', Arial, sans-serif !important;
                    color: #000;
                    padding: 10mm 0 0 0 !important;
                    vertical-align: top;
                    line-height: 1.38;
                    text-align: center;
                }

                /* Bottom Right: Authorized Signatory + Dotted Border + Page X of Y */
                @bottom-right {
                    content: "____________________________________________________\A AUTHORIZED SIGNATORY\A (OFFICIAL SEAL & SIGNATURE)\A - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - -\A PAGE " counter(page) " OF " counter(pages);
                    white-space: pre;
                    font-size: 9.5px;
                    font-weight: 700;
                    font-family: 'Inter', 'Segoe UI', Arial, sans-serif !important;
                    color: #000;
                    padding: 10mm 0 0 0 !important;
                    vertical-align: top;
                    line-height: 1.38;
                    text-align: center;
                }
            }


            html,
            body {
                background: #fff !important;
                height: auto !important;
                overflow: visible !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .no-print,
            .print-btn,
            .screen-only-signatures {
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

            .avoid-break {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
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
                opacity: 0.11 !important;
                z-index: 9998 !important;
                pointer-events: none !important;
            }

            .watermark img {
                width: 380px !important;
                max-width: 70% !important;
                height: auto !important;
            }
        }
    </style>
</head>

<body>
    @php
        $normalizeAddr = function (?string $str): string {
            $clean = strtolower(trim(preg_replace('/\s+/', ' ', (string) $str)));
            return in_array($clean, ['', 'n/a', 'na', '-']) ? '' : $clean;
        };

        $formatJsonAddr = function ($addrArr): string {
            if (!is_array($addrArr) || empty($addrArr)) {
                return '';
            }
            $parts = [];
            $hasRealVal = false;
            foreach ($addrArr as $label => $val) {
                $v = trim((string) $val);
                if ($v !== '' && strtolower($v) !== 'n/a') {
                    $hasRealVal = true;
                }
                $parts[] = $label . ' :- ' . ($v !== '' ? $v : 'N/A');
            }
            return $hasRealVal ? implode(', ', $parts) : '';
        };

        // 1. Member Address Compare
        $memCommRaw = trim((string) ($member->communication_address ?? ($member->address ?? '')));
        $memCorrRaw = trim((string) ($member->correspondence_address ?? ''));
        $memCommNorm = $normalizeAddr($memCommRaw);
        $memCorrNorm = $normalizeAddr($memCorrRaw);
        $memAddrSame = ($memCommNorm !== '' && ($memCorrNorm === '' || $memCommNorm === $memCorrNorm));

        // 2. Nominee Address Compare (JSON with fallback to legacy nominee_address)
        $nomJson = is_array($member->nominee_address_json)
            ? $member->nominee_address_json
            : (is_string($member->nominee_address_json) ? json_decode($member->nominee_address_json, true) : []);

        $nomCommStr = $formatJsonAddr($nomJson['communication_address'] ?? []);
        $nomCorrStr = $formatJsonAddr($nomJson['correspondence_address'] ?? []);

        if ($nomCommStr === '' && $normalizeAddr($member->nominee_address ?? '') !== '') {
            $nomCommStr = trim((string) $member->nominee_address);
            if (!empty($member->nominee_pincode)) {
                $nomCommStr .= ' (PIN: ' . $member->nominee_pincode . ')';
            }
        }

        $nomCommNorm = $normalizeAddr($nomCommStr);
        $nomCorrNorm = $normalizeAddr($nomCorrStr);
        $nomAddrSame = ($nomCommNorm !== '' && ($nomCorrNorm === '' || $nomCommNorm === $nomCorrNorm));

        $nomState = $member->nominee_state ?: ($nomJson['communication_address']['State'] ?? '');
        $nomDistrict = $member->nominee_district ?: ($nomJson['communication_address']['District'] ?? '');
        $nomFatherName = $member->nominee_father_name ?: 'N/A';

        // 3. Designation & Department
        $desigName = is_object($member->designation)
            ? ($member->designation->designation_name ?? 'N/A')
            : ($member->designation ?? 'N/A');
        $deptName = is_object($member->department)
            ? ($member->department->department_name ?? 'N/A')
            : 'N/A';

        // 4. Health Insurance Policy
        $hi = $member->healthInsurance ?? null;
    @endphp

    <div class="no-print print-btn">
        <button type="button" id="kycPrintTriggerBtn" onclick="safePrintKyc()" class="btn btn-primary btn-lg shadow">
            <i class="fas fa-print me-2"></i> PRINT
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

        <div class="kyc-header-wrap">
            <x-print-header :company="$member->company" :branch="$member->branch" />
        </div>
        <div class="form-title">Associate Member Registration Form</div>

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
                        <td class="label">Sponsor ID &amp; Name</td>
                        <td class="value">
                            {{ $member->sponsor_id ?? 'N/A' }}
                            @if (!empty($member->sponsor_name))
                                ({{ $member->sponsor_name }})
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="label">Designation</td>
                        <td class="value">{{ $desigName }}</td>
                    </tr>
                    <tr>
                        <td class="label">Department / Grade</td>
                        <td class="value">
                            {{ $deptName }}
                            <span class="text-danger mx-1">|</span>
                            {{ $member->grade ?? 'N/A' }}
                        </td>
                    </tr>
                    <tr>
                        <td class="label">Date of Joining / Stage</td>
                        <td class="value">
                            {{ $member->doj ? \Carbon\Carbon::parse($member->doj)->format('d-M-Y') : 'N/A' }}
                            <span class="text-danger mx-1">|</span>
                            {{ $member->mem_status ?? 'N/A' }}
                        </td>
                    </tr>
                    <tr>
                        <td class="label">Status / Week-Off</td>
                        <td class="value">
                            {{ $member->status ?? 'N/A' }}
                            <span class="text-danger mx-1">|</span>
                            {{ $member->weekly_off_day ?? 'N/A' }}
                        </td>
                    </tr>
                    <tr>
                        <td class="label">Approved By</td>
                        <td class="value">{{ $approvedByDisplay ?? 'N/A' }}</td>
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
                    <td class="value">{{ $member->father_name ?? 'N/A' }}</td>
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

        <!-- 2. ADDRESS (Same hone par single merged row -> Bank Details Page 1 par fit hoga) -->
        <div class="avoid-break">
            <div class="section-title">2. Address Details</div>
            <table class="info-table">
                @if ($memAddrSame)
                    <tr>
                        <td class="label" style="width: 24%;">Communication &amp; Correspondence Address</td>
                        <td class="value" style="font-weight: normal; width: 76%;">
                            {{ $memCommRaw }}
                        </td>
                    </tr>
                @else
                    <tr>
                        <td class="label" style="width: 24%;">Communication Address</td>
                        <td class="value" style="font-weight: normal; width: 76%;">
                            {{ $memCommRaw ?: 'N/A' }}
                        </td>
                    </tr>
                    <tr>
                        <td class="label" style="width: 24%;">Correspondence Address</td>
                        <td class="value" style="font-weight: normal; width: 76%;">
                            {{ $memCorrRaw ?: 'N/A' }}
                        </td>
                    </tr>
                @endif
            </table>
        </div>

        <!-- 3. BANK (Merged address ke baad bache space me Page 1 par hi aa jayega) -->
        <div class="avoid-break">
            <div class="section-title">3. Bank Account Details</div>
            @php
                $bank = ($member->banks && $member->banks->count() > 0) ? $member->banks->first() : null;
                $accType = $bank->account_type ?? ($member->account_type ?? 'N/A');
                $bankName = $bank->bank_name ?? ($member->bank_name ?? 'N/A');
                $accName = $bank->account_name ?? ($member->account_name ?? 'N/A');
                $accNo = $bank->account_no ?? ($member->account_no ?? 'N/A');
                $bankBranch = $bank->branch ?? ($member->bank_branch_text ?: 'N/A');
                $ifscCode = $bank->ifsc_code ?? ($member->ifsc_code ?? 'N/A');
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
                    <td class="value">{{ $ifscCode }}</td>
                </tr>
            </table>
        </div>

        <!-- 4. NOMINEE -->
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
                        <td class="label">Nominee Father's Name</td>
                        <td class="value">{{ $nomFatherName }}</td>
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
                        <td class="value">{{ $member->nominee_aadhar ?? 'N/A' }}</td>
                        <td class="label">PAN No</td>
                        <td class="value">{{ $member->nominee_pan ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Nominee Email</td>
                        <td class="value">{{ $member->nominee_email ?? 'N/A' }}</td>
                        <td class="label">State / District</td>
                        <td class="value">
                            {{ $nomState ?: 'N/A' }} <span class="text-danger mx-1">|</span>
                            {{ $nomDistrict ?: 'N/A' }}
                        </td>
                    </tr>
                    @if ($nomAddrSame)
                        <tr>
                            <td class="label">Communication &amp; Correspondence Address</td>
                            <td colspan="3" class="value" style="font-weight: normal;">
                                {{ $nomCommStr }}
                            </td>
                        </tr>
                    @else
                        <tr>
                            <td class="label">Communication Address</td>
                            <td colspan="3" class="value" style="font-weight: normal;">
                                {{ $nomCommStr ?: 'N/A' }}
                            </td>
                        </tr>
                        <tr>
                            <td class="label">Correspondence Address</td>
                            <td colspan="3" class="value" style="font-weight: normal;">
                                {{ $nomCorrStr ?: 'N/A' }}
                            </td>
                        </tr>
                    @endif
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
                        @if ($member->nom_signature_photo)
                            <img src="{{ asset($member->nom_signature_photo) }}" alt="Nominee Signature">
                        @else
                            <span>NOMINEE SIGN N/A</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. ESIC / HEALTH INSURANCE POLICY -->
        <div class="avoid-break">
            <div class="section-title">5. ESIC / Health Insurance Policy Details</div>
            @if ($hi)
                <table class="info-table">
                    <tr>
                        <td class="label">Insurance Company</td>
                        <td class="value">{{ $hi->insurance_company ?? 'N/A' }}</td>
                        <td class="label">Insurance Date</td>
                        <td class="value">
                            {{ $hi->insurance_date ? \Carbon\Carbon::parse($hi->insurance_date)->format('d-M-Y') : 'N/A' }}
                        </td>
                    </tr>
                    <tr>
                        <td class="label">Policy No</td>
                        <td class="value">{{ $hi->policy_no ?? 'N/A' }}</td>
                        <td class="label">Policy Type</td>
                        <td class="value">{{ $hi->policy_type ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Sum Insured</td>
                        <td class="value">
                            {{ $hi->sum_insured !== null ? '₹ ' . number_format((float) $hi->sum_insured, 2) : 'N/A' }}
                        </td>
                        <td class="label">Premium Amount</td>
                        <td class="value">
                            {{ $hi->premium_amount !== null ? '₹ ' . number_format((float) $hi->premium_amount, 2) : 'N/A' }}
                        </td>
                    </tr>
                    <tr>
                        <td class="label">Premium Term</td>
                        <td class="value">{{ $hi->premium_term ?? 'N/A' }}</td>
                        <td class="label">Premium Due Date</td>
                        <td class="value">
                            {{ $hi->premium_due_date ? \Carbon\Carbon::parse($hi->premium_due_date)->format('d-M-Y') : 'N/A' }}
                        </td>
                    </tr>
                    <tr>
                        <td class="label">Renewal Date</td>
                        <td class="value">
                            {{ $hi->renewal_date ? \Carbon\Carbon::parse($hi->renewal_date)->format('d-M-Y') : 'N/A' }}
                        </td>
                        <td class="label">Health Card No</td>
                        <td class="value">{{ $hi->health_card_no ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                        <td class="label">TPA Name</td>
                        <td class="value">{{ $hi->tpa_name ?? 'N/A' }}</td>
                        <td class="label">Policy Status</td>
                        <td class="value">{{ $hi->policy_status ?? 'N/A' }}</td>
                    </tr>
                </table>

                @php
                    $tpaClaims = is_array($hi->tpa_claims ?? null) ? $hi->tpa_claims : [];
                    if (
                        empty($tpaClaims) &&
                        $hi->has_tpa_claim &&
                        (!empty($hi->claim_no) || !empty($hi->hospital_name) || $hi->claim_amount !== null)
                    ) {
                        $tpaClaims = [[
                            'claim_no'          => $hi->claim_no,
                            'hospital_name'     => $hi->hospital_name,
                            'admission_date'    => $hi->admission_date,
                            'discharge_date'    => $hi->discharge_date,
                            'claim_amount'      => $hi->claim_amount,
                            'approved_amount'   => $hi->approved_amount,
                            'settlement_amount' => $hi->settlement_amount,
                        ]];
                    }
                @endphp

                @if (count($tpaClaims) > 0)
                    @php
                        $totClaim = 0;
                        $totApproved = 0;
                        $totSettled = 0;
                    @endphp
                    <table class="info-table" style="margin-top: 4px; font-size: 10px;">
                        <thead>
                            <tr style="background: #1e293b; color: #fff;">
                                <th colspan="8" style="text-align: left; font-size: 11px;">
                                    TPA Claim Details ({{ count($tpaClaims) }})
                                </th>
                            </tr>
                            <tr style="background: #f0f0f0; color: #000;">
                                <th style="width: 5%; text-align: center;">S.N.</th>
                                <th style="width: 13%;">Claim No</th>
                                <th style="width: 22%;">Hospital Name</th>
                                <th style="width: 11%;">Admission</th>
                                <th style="width: 11%;">Discharge</th>
                                <th style="width: 12%; text-align: right;">Claim Amt (₹)</th>
                                <th style="width: 13%; text-align: right;">Approve Amt (₹)</th>
                                <th style="width: 13%; text-align: right;">Settlement (₹)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tpaClaims as $cIdx => $cl)
                                @php
                                    $cAmt = isset($cl['claim_amount']) && $cl['claim_amount'] !== null && $cl['claim_amount'] !== '' ? (float) $cl['claim_amount'] : null;
                                    $aAmt = isset($cl['approved_amount']) && $cl['approved_amount'] !== null && $cl['approved_amount'] !== '' ? (float) $cl['approved_amount'] : null;
                                    $sAmt = isset($cl['settlement_amount']) && $cl['settlement_amount'] !== null && $cl['settlement_amount'] !== '' ? (float) $cl['settlement_amount'] : null;
                                    if ($cAmt !== null) $totClaim += $cAmt;
                                    if ($aAmt !== null) $totApproved += $aAmt;
                                    if ($sAmt !== null) $totSettled += $sAmt;
                                @endphp
                                <tr>
                                    <td style="text-align: center; font-weight: bold;">{{ $cIdx + 1 }}</td>
                                    <td>{{ $cl['claim_no'] ?? 'N/A' }}</td>
                                    <td>{{ $cl['hospital_name'] ?? 'N/A' }}</td>
                                    <td>{{ !empty($cl['admission_date']) ? \Carbon\Carbon::parse($cl['admission_date'])->format('d-M-Y') : 'N/A' }}</td>
                                    <td>{{ !empty($cl['discharge_date']) ? \Carbon\Carbon::parse($cl['discharge_date'])->format('d-M-Y') : 'N/A' }}</td>
                                    <td style="text-align: right;">{{ $cAmt !== null ? number_format($cAmt, 2) : 'N/A' }}</td>
                                    <td style="text-align: right;">{{ $aAmt !== null ? number_format($aAmt, 2) : 'N/A' }}</td>
                                    <td style="text-align: right;">{{ $sAmt !== null ? number_format($sAmt, 2) : 'N/A' }}</td>
                                </tr>
                            @endforeach
                            @if (count($tpaClaims) > 1)
                                <tr style="background: #f0f0f0; font-weight: bold;">
                                    <td colspan="5" style="text-align: right;">TOTAL</td>
                                    <td style="text-align: right;">{{ number_format($totClaim, 2) }}</td>
                                    <td style="text-align: right;">{{ number_format($totApproved, 2) }}</td>
                                    <td style="text-align: right;">{{ number_format($totSettled, 2) }}</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                @endif
            @else
                <table class="info-table">
                    <tr>
                        <td class="value text-center text-muted" style="font-weight: normal;">
                            NO ESIC / HEALTH INSURANCE POLICY RECORDED
                        </td>
                    </tr>
                </table>
            @endif
        </div>

        <!-- 6. DOCUMENT VERIFICATION CHECKLIST -->
        <div class="avoid-break">
            <div class="section-title">6. Document Verification Checklist</div>
            <h6 class="mb-1 fw-bold text-primary border-bottom pb-1" style="font-size: 11.5px;">Associate
                Documents</h6>
            <div class="checklist-grid mb-2">
                @php
                    $memDocs = [
                        'Aadhar Card'      => $member->aadharcard,
                        'PAN Card'         => $member->pancard,
                        'Bank Passbook'    => $member->bankpassbook,
                        'Driving License'  => $member->drivinglicense,
                        'Passport'         => $member->passport,
                        '10th Marksheet'   => $member->tenthmarksheet,
                        '12th Marksheet'   => $member->twelvethmarksheet,
                        'Graduation Cert.' => $member->graduationcertificate,
                        'PG Certificate'   => $member->pgcertificate,
                        'Others'           => $member->otherdoc,
                    ];
                @endphp
                @foreach ($memDocs as $label => $val)
                    <div class="check-item">
                        <i class="far {{ $val ? 'fa-check-square' : 'fa-square' }}"></i>
                        <span class="{{ $val ? 'text-dark' : 'text-muted' }}">{{ $label }}</span>
                    </div>
                @endforeach
            </div>
            <h6 class="mb-1 fw-bold text-primary border-bottom pb-1" style="font-size: 11.5px;">Nominee
                Documents</h6>
            <div class="checklist-grid mb-2">
                @php
                    $nomDocs = [
                        'Nominee Aadhar'     => $member->nom_aadharcard,
                        'Nominee PAN'        => $member->nom_pancard,
                        'Nominee Passbook'   => $member->nom_bankpassbook,
                        'Nom. Driving Lic.'  => $member->nom_drivinglicense,
                        'Nominee Passport'   => $member->nom_passport,
                        'Nominee 10th'       => $member->nom_tenthmarksheet,
                        'Nominee 12th'       => $member->nom_twelvethmarksheet,
                        'Nominee Graduation' => $member->nom_graduationcertificate,
                        'Nominee PG'         => $member->nom_pgcertificate,
                        'Nominee Others'     => $member->nom_otherdoc,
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

        <!-- 7. COMMON RULES, REGULATIONS, TERMS & CONDITIONS -->
        <div style="margin-top: 10px;">
            <div class="section-title">7. Common Rules, Regulations, Terms &amp; Conditions</div>
            <div class="rules-subtitle">
                Applicable to All Registered Marketing Members, Associates, Officers, Team Leaders,
                Managers, Directors &amp; Senior Marketing Officials
            </div>

            <div class="rule-block">
                <div class="rule-heading">1. UNIVERSAL APPLICABILITY</div>
                <ul class="rule-list">
                    <li>These Common Rules, Regulations, Terms and Conditions shall be uniformly applicable to all registered Marketing Members, Marketing Associates, Executives, Officers, Team Leaders, Managers, Senior Officials, and all other individuals associated with the Company's marketing and business development activities, irrespective of their designation, cadre, rank, branch, or reporting hierarchy.</li>
                    <li>No individual shall claim exemption from these rules on the basis of designation, seniority, position, or personal arrangement, unless specifically authorized in writing by the Company.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">2. REGISTRATION AND ELIGIBILITY</div>
                <ul class="rule-list">
                    <li>Every marketing personnel must complete the Company's prescribed Marketing Registration Form and submit all required KYC documents.</li>
                    <li>Every registered marketing personnel shall be provided with a unique Registration Code or Marketing ID.</li>
                    <li>Registration shall become effective only after verification and approval by the Company.</li>
                    <li>All registered marketing personnel shall comply with the Company's approved policies, procedures, and cadre structure.</li>
                    <li>Company registration shall not constitute salaried employment or statutory directorship unless separately appointed in writing.</li>
                    <li>Applicable statutory registration and real estate regulatory requirements must be fulfilled wherever required.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">3. OFFICE ATTENDANCE AND DISCIPLINE</div>
                <ul class="rule-list">
                    <li>Official office timing shall be 09:45 AM to 06:15 PM for personnel assigned regular office duties.</li>
                    <li>Tuesday shall ordinarily be the weekly holiday, subject to management instructions.</li>
                    <li>AGMs and other designated Senior Marketing Officials must attend the office for a minimum of four days per week.</li>
                    <li>Attendance must be recorded through the Company's prescribed attendance system wherever applicable.</li>
                    <li>Attendance at official meetings, training programmes, review meetings, and promotional activities shall be mandatory when directed by the Company.</li>
                    <li>All marketing personnel must carry their Company-issued Identity Card during official activities.</li>
                    <li>Professional behaviour, proper discipline, punctuality, and respectful communication must be maintained at all times.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">4. MARKETING RESPONSIBILITIES</div>
                <ul class="rule-list">
                    <li>Generate customer inquiries and develop qualified leads.</li>
                    <li>Conduct regular customer follow-ups and project presentations.</li>
                    <li>Arrange customer office visits and project site visits.</li>
                    <li>Promote the Company's authorized projects through approved marketing channels.</li>
                    <li>Maintain proper coordination with team members and reporting authorities.</li>
                    <li>Provide accurate and updated project information to customers.</li>
                    <li>Maintain complete transparency in all business activities.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">5. MANAGEMENT AUTHORITY</div>
                <ul class="rule-list">
                    <li>All marketing members and associates shall work under the administrative supervision, operational guidelines, and approved policies of the Company.</li>
                    <li>No individual shall exercise any authority beyond the responsibilities officially assigned to them by the Company.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">6. DAILY REPORTING AND COMMUNICATION</div>
                <ul class="rule-list">
                    <li>All marketing personnel must maintain proper records of customer inquiries, follow-ups, site visits, bookings, and payment status.</li>
                    <li>Daily marketing activity reports must be submitted to the concerned reporting authority within the prescribed time.</li>
                    <li>All official customer, marketing, and landowner communication must be conducted through Company-authorized communication channels.</li>
                    <li>Marketing personnel must regularly promote Company-approved content through WhatsApp Status and other authorized social media platforms as directed by management.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">7. BOOKING AND CUSTOMER PAYMENT POLICY</div>
                <ul class="rule-list">
                    <li>The prescribed customer booking amount shall be ₹16,100/-.</li>
                    <li>Allotment shall be subject to payment of 10% of the applicable unit cost within the prescribed period.</li>
                    <li>Agreement-level payment shall be 25% of the applicable unit cost, subject to the approved payment schedule and applicable law.</li>
                    <li>All bookings, payments, and customer documents must be verified and approved by the Company.</li>
                    <li>Marketing personnel shall not independently modify the booking amount, price, payment schedule, or project terms.</li>
                    <li>All customer payments must be deposited directly into the Company's designated bank account.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">8. STRICT PROHIBITION ON CASH COLLECTION</div>
                <ul class="rule-list">
                    <li>Collection of customer payments in cash is strictly prohibited.</li>
                    <li>Marketing personnel shall not receive customer payments in their personal bank accounts, UPI IDs, or digital wallets.</li>
                    <li>All payments must be made through Company-authorized banking channels.</li>
                    <li>Any unauthorized collection or misappropriation of funds may result in termination of registration, recovery of financial losses, and appropriate legal action.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">9. COMMISSION STRUCTURE</div>
                <ul class="rule-list">
                    <li>All registered marketing personnel shall be entitled to commission strictly as per the commission structure determined by the Company or communicated by their respective authorized Team Leader, subject to the Company's approval.</li>
                    <li>Commission shall be calculated and distributed in accordance with the approved designation, cadre structure, and applicable Company policies.</li>
                    <li>Plot sale commission shall not apply to construction-related amounts. Construction-related commission shall be payable separately as per the Company's approved commission policy.</li>
                    <li>No marketing personnel shall independently modify commission percentages or make unauthorized commission commitments to any individual.</li>
                    <li>Any special commission, incentive, or additional financial benefit shall be applicable only upon approval by the Company.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">10. COMMISSION ELIGIBILITY AND DISBURSEMENT</div>
                <ul class="rule-list">
                    <li>Commission shall be payable only against valid and Company-verified bookings.</li>
                    <li>The minimum customer down payment for cadre-wise commission eligibility shall be ₹1,16,100/-.</li>
                    <li>Commission disbursement shall be subject to receipt of 25% of the applicable plot or unit cost as per the approved policy and applicable law.</li>
                    <li>Eligible commissions shall be processed twice every month according to the Company's commission disbursement schedule.</li>
                    <li>Applicable TDS and statutory deductions shall be deducted before commission payment.</li>
                    <li>No commission shall be payable against false, duplicate, fraudulent, or unauthorized bookings.</li>
                    <li>Valid and verified earned commissions shall not be arbitrarily withheld.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">11. SITE VISIT ALLOWANCE AND BOOKING ELIGIBILITY</div>
                <ul class="rule-list">
                    <li>The individual or team conducting the first verified site visit and successfully securing the confirmed booking shall be eligible for the prescribed Site Visit Allowance.</li>
                    <li>The standard Site Visit Allowance against an eligible booking shall be ₹3,000/-, subject to the applicable Company policy.</li>
                    <li>Every site visit must be supported by valid customer details, date-based records, or other prescribed verification.</li>
                    <li>Duplicate claims against the same customer or booking shall not be accepted.</li>
                    <li>Additional site visit incentives may be provided under separately announced promotional schemes.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">12. TEAM MANAGEMENT AND CADRE STRUCTURE</div>
                <ul class="rule-list">
                    <li>All marketing personnel must work strictly under the approved reporting hierarchy and cadre structure.</li>
                    <li>Unauthorized team transfer, restructuring, or changes in reporting authority are prohibited.</li>
                    <li>Recruitment and registration of new marketing associates shall be subject to Company approval.</li>
                    <li>No marketing personnel shall create internal disputes, encourage unauthorized team transfers, or interfere with another team's legitimate business activities.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">13. CUSTOMER AND LEAD PROTECTION</div>
                <ul class="rule-list">
                    <li>All customer leads, inquiries, booking records, and business information generated during the association shall be maintained within the Company's authorized system.</li>
                    <li>No marketing member or associate shall divert, transfer, misuse, or disclose such information for unauthorized personal or commercial purposes.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">14. UNAUTHORIZED CUSTOMER COMMITMENTS</div>
                <ul class="rule-list">
                    <li>No marketing personnel shall make any unauthorized commitment regarding price, discounts, cashback, plot availability, construction, possession, registration, or refund.</li>
                    <li>Only Company-approved brochures, price lists, offers, and project information shall be communicated to customers.</li>
                    <li>Any financial loss arising from a proven unauthorized commitment or misrepresentation may be recovered from the concerned marketing personnel in accordance with applicable law.</li>
                    <li>Such violations may also result in disciplinary action or cancellation of registration.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">15. BOOKING CANCELLATION AND REFUND</div>
                <ul class="rule-list">
                    <li>All cancellation and refund requests shall be handled exclusively by the Company's authorized department.</li>
                    <li>Marketing personnel shall not independently promise or approve any customer cancellation or refund.</li>
                    <li>Refund eligibility, deductions, and processing timelines shall be governed by the applicable customer agreement, approved Company policy, and statutory requirements.</li>
                    <li>All approved refunds shall be processed exclusively through authorized banking channels.</li>
                    <li>Cash refunds are strictly prohibited.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">16. PERFORMANCE-BASED REWARDS AND INCENTIVES</div>
                <div class="rule-para">The Company may introduce additional performance-based rewards, including:</div>
                <ul class="rule-list">
                    <li>Cash incentives, Gifts and special awards, Domestic and international tours, Promotional benefits.</li>
                    <li>Monthly, quarterly, and annual achievement incentives.</li>
                    <li>Eligibility shall depend upon verified performance and the terms of the respective incentive scheme.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">17. RESTRICTION ON EXTERNAL BUSINESS ACTIVITIES</div>
                <ul class="rule-list">
                    <li>During active association with the Company, no registered marketing personnel shall undertake competing real estate marketing activities without prior written approval.</li>
                    <li>Unauthorized use of the Company's customers, leads, marketing network, confidential information, or business resources is strictly prohibited.</li>
                    <li>Any violation may result in cancellation of special incentives, suspension, or termination of marketing registration, subject to applicable law.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">18. CONFLICT OF INTEREST</div>
                <ul class="rule-list">
                    <li>All marketing members and associates shall act in the legitimate business interests of the Company and shall disclose any actual or potential conflict of interest.</li>
                    <li>No individual shall misuse their designation, authority, or business relationship for unauthorized personal financial benefit.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">19. CONFIDENTIALITY AND DATA PROTECTION</div>
                <div class="rule-para">All marketing personnel shall maintain strict confidentiality regarding:</div>
                <ul class="rule-list">
                    <li>Customer records and contact information, Company policies and business strategies.</li>
                    <li>Marketing team and cadre structure, Commission and incentive details.</li>
                    <li>Project documents and financial information, Internal communications and official records.</li>
                </ul>
                <div class="rule-para">Unauthorized disclosure, copying, transfer, or misuse of confidential information is strictly prohibited.</div>
            </div>

            <div class="rule-block">
                <div class="rule-heading">20. PROFESSIONAL CONDUCT AND BRAND PROTECTION</div>
                <ul class="rule-list">
                    <li>All marketing personnel shall maintain integrity, honesty, discipline, and professional behaviour.</li>
                    <li>Misleading advertisements, false statements, abusive behaviour, and unauthorized use of the Company's name or logo are prohibited.</li>
                    <li>No marketing personnel shall publish or circulate unauthorized project information on social media.</li>
                    <li>Any deliberate activity damaging the Company's reputation, goodwill, or customer interests may result in disciplinary action.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">21. EQUAL APPLICABILITY AND ACCOUNTABILITY</div>
                <ul class="rule-list">
                    <li>All marketing members and associates, irrespective of their position, designation, seniority, or cadre, shall remain accountable for their individual actions, commitments, conduct, and compliance with Company policies.</li>
                    <li>Professional integrity, discipline, transparency, and accountability shall be mandatory at every level of the marketing hierarchy.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">22. INTERNAL DISPUTE RESOLUTION</div>
                <ul class="rule-list">
                    <li>Any dispute relating to commission, team structure, customer ownership, site visits, designation, or marketing activities shall be reported in writing to the Company's authorized Management.</li>
                    <li>All concerned personnel shall cooperate with the verification and internal dispute resolution process.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">23. SUSPENSION AND CANCELLATION OF MARKETING REGISTRATION</div>
                <div class="rule-para">The Company may suspend or cancel marketing registration in cases of proven:</div>
                <ul class="rule-list">
                    <li>Fraud or financial misconduct, Unauthorized cash collection, False bookings or document manipulation.</li>
                    <li>Mis-selling or customer misrepresentation, serious misconduct or breach of discipline.</li>
                    <li>Unauthorized business commitments, Continuous non-performance, Breach of confidentiality or Company policies.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">24. RESIGNATION AND FINAL SETTLEMENT</div>
                <ul class="rule-list">
                    <li>Marketing personnel intending to discontinue their association shall provide 30 days' written notice, where applicable.</li>
                    <li>All pending customer files, booking records, leads, Company documents, and official materials must be properly handed over.</li>
                    <li>Company-issued Identity Cards and other assets must be returned.</li>
                    <li>Final settlement of verified and eligible commission shall be completed after reconciliation of records and adjustment of any legally recoverable liabilities.</li>
                    <li>The Company shall remain responsible for fulfilling its contractual and statutory obligations towards customers.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">25. AMENDMENT OF RULES AND REGULATIONS</div>
                <div class="rule-para">The Company reserves the right to revise its operational policies, targets, incentive schemes, and procedures from time to time.</div>
                <div class="rule-para">Any material changes shall be communicated through authorized written channels and shall be subject to applicable law.</div>
            </div>

            <div class="rule-block">
                <div class="rule-heading">26. GOVERNING LAW AND JURISDICTION</div>
                <div class="rule-para">These Rules and Regulations shall be governed by the applicable laws of India.</div>
                <div class="rule-para">Subject to applicable statutory jurisdiction, disputes shall fall under the jurisdiction of the competent Courts of Darbhanga, Bihar.</div>
            </div>

            <div class="rule-block">
                <div class="rule-heading">27. UNIVERSAL APPLICABILITY</div>
                <ul class="rule-list">
                    <li>These Common Rules, Regulations, Terms and Conditions shall be uniformly applicable to all registered Marketing Members, Associates, Officers, Executives, Team Leaders, Managers, Marketing Directors, and Senior Officials, irrespective of their designation, cadre, rank, branch, or reporting hierarchy.</li>
                    <li>No individual shall claim exemption from these rules unless specifically authorized in writing by the Company.</li>
                </ul>
            </div>

            <div class="rule-block">
                <div class="rule-heading">28. INDIVIDUAL RESPONSIBILITY AND ACCOUNTABILITY</div>
                <ul class="rule-list">
                    <li>Every marketing member and associate shall be individually responsible and accountable for their actions, commitments, professional conduct, and compliance with Company policies.</li>
                    <li>Discipline, transparency, honesty, loyalty, professionalism, and accountability shall be mandatory at every level of the marketing hierarchy.</li>
                    <li>No individual shall misuse their designation, authority, or association with the Company for unauthorized personal or financial benefit.</li>
                </ul>
            </div>
        </div>

        <!-- 8. ASSOCIATE DECLARATION -->
        <div class="avoid-break"
            style="margin-top: 10px; border: 1px solid #000; padding: 8px 10px; background: rgba(255,255,255,0.85);">
            <div
                style="font-weight: bold; font-size: 12.5px; border-bottom: 1px solid #000; padding-bottom: 3px; margin-bottom: 6px; color: #0f172a;">
                8. Associate Declaration
            </div>
            <p style="font-size: 11px; text-align: justify; margin-bottom: 8px;">
                I hereby declare that all the particulars and documents furnished above are true,
                complete, and correct to the best of my knowledge and belief. I agree to abide by the
                Company's code of conduct, associate guidelines, and applicable statutory rules.
            </p>
            <table class="info-table" style="margin-bottom: 6px;">
                <tr>
                    <td class="label">Associate Name</td>
                    <td class="value">{{ $member->member_name ?? 'N/A' }}</td>
                    <td class="label">Member ID</td>
                    <td class="value">{{ $member->member_id ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td class="label">Designation</td>
                    <td class="value">{{ $desigName }}</td>
                    <td class="label">Sponsor ID</td>
                    <td class="value">{{ $member->sponsor_id ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td class="label">Date</td>
                    <td class="value" colspan="3" style="font-weight: normal;">
                        __________________________</td>
                </tr>
            </table>
            <div style="text-align: center; font-size: 10.5px; margin-top: 4px; color: #333;">
                <strong>For
                    {{ $member->company ? $member->company->company_name : 'Amitabh Builders & Developers Pvt. Ltd.' }}</strong><br>
                <span>Your Dream, Our Priority &nbsp;|&nbsp; Trust • Transparency • Quality •
                    Development</span>
            </div>
        </div>

    </div>

    <!-- SCREEN PREVIEW SIGNATURES (Print me @page @bottom-* margin boxes render honge) -->
    <div class="screen-only-signatures no-print">
        <div class="footer-sig-box">
            <div class="footer-sig-line">
                {{ $member->member_name ?? 'N/A' }} ({{ $member->member_id ?? 'N/A' }})<br>
                <span style="font-weight: normal; font-size: 9px; color: #555;">Associate Sign. &amp; Date</span>
            </div>
        </div>
        <div class="footer-sig-box">
            <div class="footer-sig-line">
                {{ $sponsorSigTitle }}<br>
                <span style="font-weight: normal; font-size: 9px; color: #555;">Sponsor / Team Head Sign. &amp; Date</span>
            </div>
        </div>
        <div class="footer-sig-box">
            <div class="footer-sig-line">
                Authorized Signatory<br>
                <span style="font-weight: normal; font-size: 9px; color: #555;">(Official Seal &amp; Signature)</span>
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

        function waitForAssetsReady() {
            const imgPromises = Array.from(document.images).map(img => {
                if (img.complete) {
                    return img.decode ? img.decode().catch(() => {}) : Promise.resolve();
                }
                return new Promise(resolve => {
                    img.addEventListener('load', () => {
                        if (img.decode) img.decode().catch(() => {}).finally(resolve);
                        else resolve();
                    }, { once: true });
                    img.addEventListener('error', resolve, { once: true });
                });
            });

            const fontPromise = (document.fonts && document.fonts.ready)
                ? document.fonts.ready.catch(() => {})
                : Promise.resolve();

            return Promise.all([fontPromise, ...imgPromises]);
        }

        async function safePrintKyc() {
            const btn = document.getElementById('kycPrintTriggerBtn');
            const origHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> PREPARING...';
            }

            try {
                await waitForAssetsReady();
                fitHeaderAddress();
                await new Promise(r => requestAnimationFrame(() => requestAnimationFrame(r)));
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                }
            }

            window.print();
        }

        window.addEventListener('DOMContentLoaded', fitHeaderAddress);
        window.addEventListener('load', () => {
            waitForAssetsReady().then(fitHeaderAddress);
        });
        window.addEventListener('beforeprint', fitHeaderAddress);
    </script>
</body>

</html>
