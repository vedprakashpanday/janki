<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Employee Registration Form - {{ $employee->member_id ?? 'N/A' }}</title>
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
            opacity: 0.12 !important;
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
            width: 20%;
            background-color: #f0f0f0;
            color: #000;
        }

        .info-table td.value {
            width: 30%;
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

        /* SIGNATURE BOX (Screen View) */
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

                /* WATERMARK FIX FOR PRINT */
                background-image: url('{{ $employee->company && !empty($employee->company->company_logo) ? asset($employee->company->company_logo) : asset('uploads/harihomes1-logo.png') }}');
                background-position: center;
                background-repeat: no-repeat;
                background-size: 400px auto;
                background-color: #fff;

                /* Footer Bottom Left */
                @bottom-left {
                    content: "YOUR DEDICATION, OUR SUPPORT - TOGETHER TOWARDS A BRIGHTER FUTURE \A NOTE - THIS DOCUMENT IS MAINTAINED AS PART OF THE COMPANY'S OFFICIAL EMPLOYEE RECORDS AND IS SUBJECT TO VERIFICATION.";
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

                /* Footer Bottom Right ("Page 1 of 5") */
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

            .avoid-break {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }

            /* Har page par signature ke liye space reserve karega */
            .print-sig-spacer {
                display: block !important;
                height: 22mm !important;
            }

            /* Har printed page ke footer se theek upar signatures chipak jayenge */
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

            /* Watermark har printed page ke center me clearly dikhega */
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

            .watermark img {
                width: 380px !important;
                max-width: 70% !important;
                height: auto !important;
            }
        }
    </style>
</head>

<body>

    <div class="no-print print-btn">
        <button onclick="window.print()" class="btn btn-primary btn-lg shadow">
            <i class="fas fa-print me-2"></i> PRINT
        </button>
    </div>

    <div class="watermark">
        @if ($employee->company && !empty($employee->company->company_logo))
            <img src="{{ asset($employee->company->company_logo) }}" alt="Company Watermark">
        @else
            <h1 style="font-size: 50px; color: #ccc; transform: rotate(-45deg);">
                {{ $employee->company ? strtoupper($employee->company->company_name) : 'COMPANY LOGO' }}
            </h1>
        @endif
    </div>

    <div class="voucher-box">

        <table class="print-layout-table">
            <tbody>
                <tr>
                    <td>

                        <div class="kyc-header-wrap">
                            <x-print-header :company="$employee->company" :branch="$employee->branch" />
                        </div>
                        <div class="form-title">Employee Registration Form</div>

                        <!-- OFFICIAL DETAILS -->
                        <div class="top-section avoid-break">
                            <div class="top-left">
                                <table class="info-table">
                                    <tr>
                                        <td class="label">Employee ID</td>
                                        <td class="value text-primary fs-6">{{ $employee->member_id ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Service ID</td>
                                        <td class="value">{{ $employee->service_id ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Designation</td>
                                        <td class="value">
                                            @php
                                                $desigName = 'N/A';
                                                if (!empty($employee->designation_id)) {
                                                    $d = \App\Models\Designation::find($employee->designation_id);
                                                    if ($d) {
                                                        $desigName = $d->designation_name;
                                                    }
                                                } elseif (!empty($employee->designation)) {
                                                    $desigName = $employee->designation;
                                                }
                                            @endphp
                                            {{ $desigName }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="label">Department</td>
                                        <td class="value">
                                            @php
                                                $deptName = 'N/A';
                                                if (!empty($employee->department_id)) {
                                                    $dept = \App\Models\Department::find($employee->department_id);
                                                    if ($dept) {
                                                        $deptName = $dept->department_name;
                                                    }
                                                }
                                            @endphp
                                            {{ $deptName }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="label">Role Level / Grade</td>
                                        <td class="value">
                                            <span class="text-danger">{{ $employee->role ?? 'N/A' }}</span>
                                            <span class="mx-1">|</span> {{ $employee->grade ?? 'N/A' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="label">Date of Joining / Emp Stage</td>
                                        <td class="value">
                                            {{ $employee->doj ? \Carbon\Carbon::parse($employee->doj)->format('d-M-Y') : 'N/A' }}
                                            <span class="text-danger mx-1">|</span>
                                            {{ $employee->employment_stage ?? 'N/A' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="label">Status / Week-Off</td>
                                        <td class="value">
                                            {{ $employee->emp_status ?? 'N/A' }}
                                            <span class="text-danger mx-1">|</span>
                                            {{ $employee->weekly_off_day ?? 'N/A' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="label">Registered By</td>
                                        <td class="value">
                                            @php
                                                $registeredByText = 'N/A';
                                                if (!empty($employee->created_by)) {
                                                    $createdByVal = $employee->created_by;
                                                    if (is_numeric($createdByVal)) {
                                                        $creator = \App\Models\Employee::find((int) $createdByVal);
                                                    } else {
                                                        $creator = \App\Models\Employee::where(
                                                            'member_id',
                                                            (string) $createdByVal,
                                                        )->first();
                                                    }

                                                    if ($creator) {
                                                        $registeredByText =
                                                            ($creator->full_name ?? 'N/A') .
                                                            ' (' .
                                                            ($creator->member_id ?? 'N/A') .
                                                            ')';
                                                    }
                                                }
                                            @endphp
                                            {{ $registeredByText }}
                                        </td>
                                    </tr>
                                </table>
                            </div>
                            <div class="top-right">
                                <div class="photo-box">
                                    @if ($employee->passport_photo)
                                        <img src="{{ asset($employee->passport_photo) }}" alt="Passport">
                                    @else
                                        <span>PHOTO N/A</span>
                                    @endif
                                </div>
                                <div class="sign-box">
                                    @if ($employee->signature_photo)
                                        <img src="{{ asset($employee->signature_photo) }}" alt="Signature">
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
                                $formattedAadhar = !empty($employee->aadhar_no)
                                    ? trim(chunk_split(preg_replace('/\D/', '', $employee->aadhar_no), 4, '-'), '-')
                                    : 'N/A';
                            @endphp
                            <table class="info-table">
                                <tr>
                                    <td class="label">Full Name</td>
                                    <td colspan="3" class="value">{{ $employee->full_name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Father's Name</td>
                                    <td class="value">{{ $employee->father_name ?? 'N/A' }}</td>
                                    <td class="label">Mother's Name</td>
                                    <td class="value">{{ $employee->mother_name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Date of Birth</td>
                                    <td class="value">
                                        {{ $employee->dob ? \Carbon\Carbon::parse($employee->dob)->format('d-M-Y') : 'N/A' }}
                                    </td>
                                    <td class="label">Gender</td>
                                    <td class="value">{{ $employee->gender ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Blood Group</td>
                                    <td class="value">{{ $employee->blood_group ?? 'N/A' }}</td>
                                    <td class="label">Marital Status</td>
                                    <td class="value">{{ $employee->marital_status ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Spouse's Name</td>
                                    <td class="value">{{ $employee->spouse_name ?? 'N/A' }}</td>
                                    <td class="label">Anniversary Date</td>
                                    <td class="value">
                                        {{ $employee->anniversary_date ? \Carbon\Carbon::parse($employee->anniversary_date)->format('d-M-Y') : 'N/A' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="label">Contact No</td>
                                    <td class="value">{{ $employee->contact_no ?? 'N/A' }}</td>
                                    <td class="label">Alternate No</td>
                                    <td class="value">{{ $employee->alternate_no ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Email ID</td>
                                    <td class="value">{{ $employee->email ?? 'N/A' }}</td>
                                    <td class="label">Nationality</td>
                                    <td class="value">{{ $employee->nationality ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Aadhar No</td>
                                    <td class="value">{{ $formattedAadhar }}</td>
                                    <td class="label">PAN No</td>
                                    <td class="value">{{ $employee->pan_no ?? 'N/A' }}</td>
                                </tr>
                            </table>
                        </div>

                        <!-- 2. ADDRESS -->
                        <div>
                            <div class="section-title">2. Address Details</div>
                            <table class="info-table">
                                <tr class="avoid-break">
                                    <td class="label" style="width: 20%;">Communication</td>
                                    <td class="value" style="font-weight: normal;">
                                        {{ $employee->communication_address ?? 'N/A' }}
                                    </td>
                                </tr>
                                <tr class="avoid-break">
                                    <td class="label" style="width: 20%;">Correspondence</td>
                                    <td class="value" style="font-weight: normal;">
                                        {{ $employee->correspondence_address ?? 'N/A' }}
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <!-- 3. BANK -->
                        <div class="avoid-break">
                            <div class="section-title">3. Bank Account Details</div>
                            @php $bank = $employee->bankDetails ? $employee->bankDetails->first() : null; @endphp
                            <table class="info-table">
                                <tr>
                                    <td class="label">Account Type</td>
                                    <td class="value">{{ $bank->account_type ?? 'N/A' }}</td>
                                    <td class="label">Bank Name</td>
                                    <td class="value">{{ $bank->bank_name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Account Name</td>
                                    <td class="value">{{ $bank->account_name ?? 'N/A' }}</td>
                                    <td class="label">Account Number</td>
                                    <td class="value">{{ $bank->account_no ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Branch Name</td>
                                    <td class="value">{{ $bank->branch ?? 'N/A' }}</td>
                                    <td class="label">IFSC Code</td>
                                    <td class="value">{{ $bank->ifsc_code ?? 'N/A' }}</td>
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
                                        <td class="value">{{ $employee->nominee_name ?? 'N/A' }}</td>
                                        <td class="label">Relation</td>
                                        <td class="value">{{ $employee->nominee_relation ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">S/O, D/O, W/O</td>
                                        <td class="value">{{ $employee->nominee_so_do_wo ?? 'N/A' }}</td>
                                        <td class="label">Date of Birth</td>
                                        <td class="value">
                                            {{ $employee->nominee_dob ? \Carbon\Carbon::parse($employee->nominee_dob)->format('d-M-Y') : 'N/A' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="label">Contact No</td>
                                        <td class="value">{{ $employee->nominee_mobile ?? 'N/A' }}</td>
                                        <td class="label">Alternate No</td>
                                        <td class="value">{{ $employee->nominee_alternate_mobile ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Aadhar No</td>
                                        <td class="value">{{ $employee->nominee_aadhar ?? 'N/A' }}</td>
                                        <td class="label">PAN No</td>
                                        <td class="value">{{ $employee->nominee_pan ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="label">Nominee Email</td>
                                        <td class="value">{{ $employee->nominee_email ?? 'N/A' }}</td>
                                        <td class="label">State / District</td>
                                        <td class="value">
                                            {{ $employee->nominee_state ?? 'N/A' }} <span
                                                class="text-danger mx-1">|</span>
                                            {{ $employee->nominee_district ?? 'N/A' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="label">Full Address</td>
                                        <td colspan="3" class="value" style="font-weight: normal;">
                                            {{ $employee->nominee_address ?? 'N/A' }}
                                            <span class="fw-bold"> (PIN:
                                                {{ $employee->nominee_pincode ?? 'N/A' }})</span>
                                        </td>
                                    </tr>
                                </table>
                                <div class="d-flex flex-column align-items-end gap-1" style="margin-left: 10px;">
                                    <div class="photo-box" style="width: 105px; height: 120px;">
                                        @if ($employee->nom_passport_photo)
                                            <img src="{{ asset($employee->nom_passport_photo) }}"
                                                alt="Nominee Photo">
                                        @else
                                            <span>NOMINEE<br>PHOTO<br>N/A</span>
                                        @endif
                                    </div>
                                    <div class="sign-box" style="width: 105px; height: 42px;">
                                        @if ($employee->nom_signature_photo)
                                            <img src="{{ asset($employee->nom_signature_photo) }}"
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
                            <h6 class="mb-1 fw-bold text-primary border-bottom pb-1" style="font-size: 12px;">Employee
                                Documents</h6>
                            <div class="checklist-grid mb-2">
                                @php
                                    $empDocs = [
                                        'Aadhar Card' => $employee->aadhar_pdf,
                                        'PAN Card' => $employee->pan_pdf,
                                        'Bank Passbook' => $employee->bank_passbook_pdf,
                                        '10th Marksheet' => $employee->tenth_pdf,
                                        '12th Marksheet' => $employee->twelfth_pdf,
                                        'Graduation Cert.' => $employee->graduation_pdf,
                                        'PG Certificate' => $employee->pg_pdf,
                                        'Driving License' => $employee->driving_license_pdf,
                                        'Passport' => $employee->passport_pdf,
                                        'Appointment Letter' => $employee->appointment_letter,
                                        'Invitation Letter' => $employee->invitation_letter,
                                        'Signed KYC' => $employee->kyc_pdf,
                                        'Others' => $employee->other_pdf,
                                    ];
                                @endphp
                                @foreach ($empDocs as $label => $val)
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
                                        'Nominee Aadhar' => $employee->nom_aadhar_pdf,
                                        'Nominee PAN' => $employee->nom_pan_pdf,
                                        'Nominee Passbook' => $employee->nom_bank_passbook_pdf,
                                        'Nominee 10th' => $employee->nom_tenth_pdf,
                                        'Nominee 12th' => $employee->nom_twelfth_pdf,
                                        'Nominee Graduation' => $employee->nom_graduation_pdf,
                                        'Nominee PG' => $employee->nom_pg_pdf,
                                        'Nom. Driving Lic.' => $employee->nom_driving_license_pdf,
                                        'Nominee Passport' => $employee->nom_passport_pdf,
                                        'Nominee Others' => $employee->nom_other_pdf,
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

                        <!-- 6. SALARY STRUCTURE -->
                        <div class="avoid-break">
                            <div class="section-title">6. Salary Structure (Monthly)</div>
                            @php
                                $salary = (float) ($employee->current_salary ?? 0);
                                if (
                                    $salary <= 0 &&
                                    $employee->service_history_data &&
                                    $employee->service_history_data->first()
                                ) {
                                    $salary = (float) ($employee->service_history_data->first()->current_salary ?? 0);
                                }

                                $basic = $salary * 0.4;
                                $hra = $salary * 0.08;
                                $da = $salary * 0.08;
                                $medical = $salary * 0.08;
                                $other = $salary * 0.36;
                                $travel = 0.0;
                                $incentive = 0.0;

                                $grossEarning = $basic + $hra + $da + $medical + $travel + $other + $incentive;
                                $grossDeduction = 0.0;
                                $netPayable = $grossEarning - $grossDeduction;
                            @endphp

                            <table class="info-table">
                                <thead>
                                    <tr style="background-color: #1e293b; color: #fff;">
                                        <th style="width: 32%;">EARNINGS</th>
                                        <th style="width: 18%; text-align: right;">AMOUNT (₹)</th>
                                        <th style="width: 32%;">DEDUCTIONS</th>
                                        <th style="width: 18%; text-align: right;">AMOUNT (₹)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>Basic Pay (40%)</td>
                                        <td style="text-align: right;">{{ number_format($basic, 2) }}</td>
                                        <td>PF Contribution</td>
                                        <td style="text-align: right;">0.00</td>
                                    </tr>
                                    <tr>
                                        <td>HRA (8%)</td>
                                        <td style="text-align: right;">{{ number_format($hra, 2) }}</td>
                                        <td>ESI Contribution</td>
                                        <td style="text-align: right;">0.00</td>
                                    </tr>
                                    <tr>
                                        <td>DA (8%)</td>
                                        <td style="text-align: right;">{{ number_format($da, 2) }}</td>
                                        <td>Fines &amp; Penalties</td>
                                        <td style="text-align: right;">0.00</td>
                                    </tr>
                                    <tr>
                                        <td>Medical Allowance (8%)</td>
                                        <td style="text-align: right;">{{ number_format($medical, 2) }}</td>
                                        <td>Advance / Loan EMI</td>
                                        <td style="text-align: right;">0.00</td>
                                    </tr>
                                    <tr>
                                        <td>Travel Allowance</td>
                                        <td style="text-align: right;">{{ number_format($travel, 2) }}</td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td>Other Allowance (36%)</td>
                                        <td style="text-align: right;">{{ number_format($other, 2) }}</td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td>Performance Incentive</td>
                                        <td style="text-align: right;">{{ number_format($incentive, 2) }}</td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                    <tr style="background-color: #f0f0f0; font-weight: bold;">
                                        <td>GROSS EARNING</td>
                                        <td style="text-align: right;">{{ number_format($grossEarning, 2) }}</td>
                                        <td>GROSS DEDUCTION</td>
                                        <td style="text-align: right;">{{ number_format($grossDeduction, 2) }}</td>
                                    </tr>
                                    <tr style="background-color: #e2e8f0; font-weight: bold; font-size: 13.5px;">
                                        <td colspan="3">NET PAYABLE SALARY</td>
                                        <td style="text-align: right;">₹ {{ number_format($netPayable, 2) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- 7. SERVICE HISTORY (Service ID ke sabse purane DOJ se 30 din se zyada hone par dikhega) -->
                        @php
                            $serviceRecords = \App\Models\ServiceRecord::when(
                                !empty($employee->service_id),
                                function ($q) use ($employee) {
                                    $q->where('service_id', $employee->service_id);
                                },
                                function ($q) use ($employee) {
                                    $q->where('user_id', $employee->id);
                                },
                            )
                                ->orderBy('joining_date', 'asc')
                                ->orderBy('id', 'asc')
                                ->get();

                            $oldestDoj =
                                $serviceRecords->whereNotNull('joining_date')->min('joining_date') ?? $employee->doj;

                            $daysSinceOldestDoj = $oldestDoj
                                ? \Carbon\Carbon::parse($oldestDoj)->diffInDays(\Carbon\Carbon::now(), false)
                                : 0;

                            $showServiceHistory = $daysSinceOldestDoj > 30 && $serviceRecords->count() > 0;
                            $rulesSectionNo = $showServiceHistory ? 8 : 7;
                        @endphp

                        @if ($showServiceHistory)
                            <div class="avoid-break">
                                <div class="section-title">7. Service Record History</div>
                                <table class="info-table" style="font-size: 10px;">
                                    <thead>
                                        <tr style="background-color: #1e293b; color: #fff;">
                                            <th>Employee ID</th>
                                            <th>Company Name</th>
                                            <th>Head Office / Branch</th>
                                            <th>Department</th>
                                            <th>Designation</th>
                                            <th>DOJ</th>
                                            <th>DOL</th>
                                            <th>Employment Stage</th>
                                            <th>Emp Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($serviceRecords as $rec)
                                            @php
                                                $recComp = $rec->company_id
                                                    ? \App\Models\Company::find($rec->company_id)
                                                    : null;
                                                $recBranch = $rec->branch_id
                                                    ? \App\Models\Branch::find($rec->branch_id)
                                                    : null;
                                                $recDept = $rec->department_id
                                                    ? \App\Models\Department::find($rec->department_id)
                                                    : null;
                                                $recDesig = $rec->designation_id
                                                    ? \App\Models\Designation::find($rec->designation_id)
                                                    : null;
                                                $recEmp = $rec->user_id
                                                    ? \App\Models\Employee::find($rec->user_id)
                                                    : null;
                                            @endphp
                                            <tr>
                                                <td>{{ $rec->member_id ?? ($recEmp->member_id ?? 'N/A') }}</td>
                                                <td>{{ $recComp->company_name ?? 'N/A' }}</td>
                                                <td>{{ $recBranch ? $recBranch->branch_name ?? ($recBranch->name ?? 'HEAD OFFICE') : 'HEAD OFFICE' }}
                                                </td>
                                                <td>{{ $recDept->department_name ?? 'N/A' }}</td>
                                                <td>{{ $recDesig->designation_name ?? 'N/A' }}</td>
                                                <td>{{ $rec->joining_date ? \Carbon\Carbon::parse($rec->joining_date)->format('d-M-Y') : 'N/A' }}
                                                </td>
                                                <td>{{ $rec->date_of_leaving ? \Carbon\Carbon::parse($rec->date_of_leaving)->format('d-M-Y') : 'PRESENT' }}
                                                </td>
                                                <td>{{ $rec->employment_stage ?? ($recEmp->employment_stage ?? 'N/A') }}
                                                </td>
                                                <td>{{ $rec->status ?? ($recEmp->emp_status ?? 'N/A') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        <!-- TERMS & CONDITIONS -->
                        <div style="margin-top: 10px;">
                            <div class="section-title">{{ $rulesSectionNo }}. Administration &amp; Office Staff –
                                Rules and Regulations</div>
                            <ol
                                style="font-size: 11px; line-height: 1.4; padding-left: 18px; text-align: justify; margin-bottom: 10px;">
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Duty Hours:</strong>
                                    Office hours shall be from 09:45 AM to 06:15 PM, including a 30-minute lunch break.
                                </li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Weekly Off:</strong>
                                    Tuesday shall be the designated weekly holiday. Other holidays shall be governed by
                                    company policy and applicable laws.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Attendance:</strong>
                                    Daily biometric or digital attendance is mandatory for all employees.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Salary
                                        Payment:</strong> Monthly salary for the preceding month shall be paid on the
                                    10th of each month, or earlier where required by applicable labour laws.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Salary
                                        Deductions:</strong> Deductions for unauthorized absence or other permissible
                                    reasons shall be made strictly in accordance with applicable labour laws.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Leave
                                        Policy:</strong> Prior approval is required for all planned leave. In
                                    emergencies, employees must inform their Reporting Officer as soon as reasonably
                                    possible. Statutory leave entitlements shall apply.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Overtime:</strong>
                                    Authorized overtime shall be compensated in accordance with applicable labour laws.
                                </li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Probation
                                        Period:</strong> The initial probation period shall be three months, subject to
                                    the terms of appointment and applicable laws.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Work
                                        Responsibilities:</strong> Employees must perform all assigned administrative
                                    and official duties accurately, efficiently, and within prescribed deadlines.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Daily
                                        Reporting:</strong> Submission of daily work reports, task updates, and
                                    pending-work details is mandatory.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Management
                                        Instructions:</strong> Employees must comply with all lawful and reasonable
                                    instructions issued by their Reporting Officer and authorized Management.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Financial
                                        Authorization:</strong> No employee shall initiate or approve payments,
                                    purchases, refunds, expenses, or financial commitments without proper authorization.
                                </li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;">
                                    <strong>Confidentiality:</strong> All company, customer, employee, project,
                                    operational, and financial information must be treated as strictly confidential.
                                </li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Data
                                        Security:</strong> Unauthorized access, disclosure, transfer, or sharing of
                                    company data, passwords, documents, and official records is prohibited.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Office
                                        Discipline:</strong> Employees must maintain punctuality, professional conduct,
                                    workplace cleanliness, and respectful communication.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Company
                                        Property:</strong> Employees are responsible for the proper use, protection, and
                                    safekeeping of company assets, documents, equipment, and assigned materials.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Outside
                                        Employment:</strong> Employees must obtain prior written approval before
                                    engaging in outside employment or business activities that may create a conflict of
                                    interest.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Harassment &amp;
                                        Misconduct:</strong> Harassment, discrimination, fraud, threats, violence, and
                                    other forms of workplace misconduct are strictly prohibited.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Unauthorized
                                        Absence:</strong> Absence without proper notification or authorization may
                                    result in disciplinary action, subject to applicable laws and due process.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Performance
                                        Evaluation:</strong> Employee performance, attendance, punctuality, discipline,
                                    and professional conduct shall be reviewed periodically.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Statutory
                                        Benefits:</strong> Eligible employees shall receive Provident Fund (PF),
                                    Employees' State Insurance (ESI), Bonus, Gratuity, Maternity Benefits, and other
                                    statutory benefits as required by applicable laws.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Resignation:</strong>
                                    Employees must follow the prescribed resignation procedure and applicable notice
                                    period as specified in their appointment terms and relevant laws.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Termination of
                                        Employment:</strong> Disciplinary action or termination of employment shall be
                                    carried out in accordance with applicable laws, contractual terms, and due process.
                                </li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Handover
                                        Responsibilities:</strong> Upon resignation or separation, employees must hand
                                    over all company assets, official documents, records, passwords, and pending
                                    assignments to the authorized representative.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Full &amp; Final
                                        Settlement:</strong> All outstanding salary, statutory benefits, and legally
                                    permissible recoveries shall be settled within the prescribed legal timelines.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Management
                                        Rights:</strong> The Management reserves the right to introduce, modify, or
                                    amend company policies and service rules in accordance with applicable laws.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Legal
                                        Compliance:</strong> All applicable Central Government and Bihar State
                                    Government labour laws shall prevail over any conflicting provisions of company
                                    policy.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Employee
                                        KYC:</strong> Employees must submit valid Aadhaar details, PAN, bank account
                                    details, address proof, and emergency contact information, subject to applicable
                                    identity-verification and data-protection requirements.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Background
                                        Verification:</strong> The Company reserves the right to verify employees'
                                    educational qualifications, previous employment records, professional experience,
                                    and other relevant credentials in accordance with applicable laws.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Late Arrival &amp;
                                        Early Departure:</strong> Reporting late for duty or leaving the workplace
                                    before scheduled closing hours without prior authorization shall be treated as a
                                    violation of office discipline.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Official
                                        Communication:</strong> All important official instructions, approvals, reports,
                                    and work-related communications must be shared through authorized WhatsApp groups,
                                    official email, or other approved written communication channels.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Work Handover Before
                                        Leave:</strong> Employees must properly hand over important pending assignments,
                                    documents, and responsibilities before proceeding on planned leave or during any
                                    extended absence, wherever reasonably practicable.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Cash &amp; Document
                                        Security:</strong> Employees handling cash, cheques, bank documents, stamp
                                    papers, financial instruments, or confidential records must ensure their proper
                                    security, custody, and accountability.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Customer
                                        Relations:</strong> Employees must maintain professional and respectful
                                    communication with customers and shall not make unauthorized financial commitments,
                                    legal assurances, refunds, or other representations on behalf of the Company.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Anti-Bribery &amp;
                                        Unethical Benefits:</strong> Accepting unauthorized commissions, bribes, gifts,
                                    kickbacks, or personal financial benefits from customers, vendors, contractors, or
                                    other parties is strictly prohibited.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Office Asset
                                        Register:</strong> All company-issued assets, including laptops, mobile phones,
                                    identity cards, office keys, equipment, and other materials, must be properly
                                    recorded and acknowledged in the Office Asset Register.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Workplace
                                        Safety:</strong> Employees must comply with workplace safety regulations, fire
                                    safety procedures, emergency instructions, and other applicable occupational health
                                    and safety requirements.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Employee Complaints
                                        &amp; Grievances:</strong> Employees may submit workplace complaints, concerns,
                                    or grievances in writing to the HR Department or authorized Management for
                                    appropriate review and resolution.</li>
                                <li style="margin-bottom: 3px; page-break-inside: avoid;"><strong>Violation of Company
                                        Policies:</strong> Any violation of company rules may result in disciplinary
                                    measures, including verbal or written warnings, show-cause notices, formal
                                    inquiries, suspension, or other lawful disciplinary action, depending on the nature
                                    and severity of the violation and subject to due process.</li>
                            </ol>
                        </div>

                        <!-- EMPLOYEE DECLARATION -->
                        <div class="avoid-break"
                            style="margin-top: 10px; border: 1px solid #000; padding: 8px 10px; background: rgba(255,255,255,0.85);">
                            <div
                                style="font-weight: bold; font-size: 12.5px; border-bottom: 1px solid #000; padding-bottom: 3px; margin-bottom: 6px; color: #0f172a;">
                                Employee Declaration
                            </div>
                            <p style="font-size: 11px; text-align: justify; margin-bottom: 8px;">
                                I hereby declare that I have carefully read, understood, and accepted the above Terms
                                &amp; Conditions. I agree to comply with the Company's lawful policies, service rules,
                                professional standards, and applicable labour laws throughout my employment.
                            </p>
                            <table class="info-table" style="margin-bottom: 6px;">
                                <tr>
                                    <td class="label">Employee Name</td>
                                    <td class="value">{{ $employee->full_name ?? 'N/A' }}</td>
                                    <td class="label">Employee Code</td>
                                    <td class="value">{{ $employee->member_id ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Designation</td>
                                    <td class="value">{{ $desigName ?? 'N/A' }}</td>
                                    <td class="label">Department</td>
                                    <td class="value">{{ $deptName ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="label">Date</td>
                                    <td class="value" colspan="3" style="font-weight: normal;">
                                        __________________________</td>
                                </tr>
                            </table>
                            <div style="text-align: center; font-size: 10.5px; margin-top: 4px; color: #333;">
                                <strong>For
                                    {{ $employee->company ? $employee->company->company_name : 'Amitabh Builders & Developers Pvt. Ltd.' }}</strong><br>
                                <span>Your Dream, Our Priority &nbsp;|&nbsp; Trust • Transparency • Quality •
                                    Development</span>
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

    <!-- SIGNATURES (Har printed page par footer ke theek upar aayega) -->
    <div class="print-fixed-signatures">
        <div class="footer-sig-box">
            <div class="footer-sig-line">
                {{ $employee->full_name ?? 'N/A' }} ({{ $employee->member_id ?? 'N/A' }})<br>
                <span style="font-weight: normal; font-size: 9px; color: #555;">
                    Employee Sign. &amp; Date
                </span>
            </div>
        </div>
        <div class="footer-sig-box">
            <div class="footer-sig-line">
                Witness / Referral Signature<br>
                <span style="font-weight: normal; font-size: 9px; color: #555;">
                    Witness / Referral Sign. &amp; Date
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
                // Aisa element jisme H.O. aur poora address ho, aur andar koi block tag (div/p/table) na ho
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
