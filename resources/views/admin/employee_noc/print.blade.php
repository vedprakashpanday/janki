<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee NOC - {{ $noc->reference_no }}</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* A4 Page Setup & Native Print Footers */
        @page {
            size: A4;
            margin: 12mm 15mm 15mm 15mm;
            @bottom-left {
                content: "Confidential & Official Record  •  Ref: " attr(data-ref);
                font-size: 10px;
                font-family: Arial, sans-serif;
                color: #333;
               
            }
            @bottom-right {
                content: "Page " counter(page) " of " counter(pages);
                font-size: 10.5px;
                font-family: Arial, sans-serif;
                font-weight: bold;
                color: #000;
            }
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 10px; /* Bada aur readable font */
            color: #000;
            background-color: #fff;
            margin: 0;
            padding: 0;
            line-height: 1.45;
        }

        /* 🌟 WATERMARK STYLING 🌟 */
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 420px;
            opacity: 0.05;
            z-index: -1;
            pointer-events: none;
        }

        .print-container {
            width: 100%;
            max-width: 100%;
            margin: 0 auto;
        }

        /* Table Customizations */
        .emp-table {
            width: 100%;
            margin-bottom: 12px;
            border-collapse: collapse;
        }
        .emp-table th, .emp-table td {
            padding: 6px 9px;
            border: 1px solid #000;
            font-size: 11.5px;
        }
        .emp-table th {
            background-color: #f8f9fa !important;
            width: 18%;
        }

        .reasons-list {
            margin-top: 6px;
            margin-bottom: 12px;
            padding-left: 20px;
        }
        .reasons-list li {
            margin-bottom: 4px;
            text-align: justify;
            font-size: 11.5px;
        }
        
        .footer-text {
            text-align: justify;
            margin-top: 8px;
            margin-bottom: 10px;
            line-height: 1.45;
            font-size: 11.5px;
        }
        
        .declaration-box {
            border: 1px solid #000;
            padding: 8px 10px;
            background-color: #fafafa;
            margin-top: 10px;
            margin-bottom: 10px;
            font-size: 11px;
            line-height: 1.35;
            text-align: justify;
            page-break-inside: avoid;
        }
        .declaration-box h6 {
            font-size: 11.5px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 4px;
            text-align: center;
            border-bottom: 1px solid #ccc;
            padding-bottom: 2px;
        }

        .signature-section {
            margin-top: 5px;
            display: flex;
            justify-content: space-between;
            text-align: center;
            page-break-inside: avoid;
        }
        .signature-box {
            width: 30%;
        }
        .signature-line {
            border-top: 1px solid #000;
            margin-top: 35px;
            padding-top: 3px;
            font-weight: bold;
            font-size: 11px;
        }
        .emp-sign-img {
            max-height: 38px;
            max-width: 110px;
            margin-bottom: -5px;
        }

        @media print {
            .btn-print { display: none !important; }
            .watermark { position: fixed !important; }
            .emp-table th { background-color: #f8f9fa !important; -webkit-print-color-adjust: exact; }
        }
    </style>
</head>
<body data-ref="{{ $noc->reference_no }}">

    <!-- Print Button (Hides during print) -->
    <div class="text-center mt-3 mb-3 btn-print">
        <button onclick="window.print()" class="btn btn-primary px-4 shadow">
            <i class="fas fa-print"></i> Print NOC
        </button>
    </div>

    <!-- Company Logo Watermark Background -->
    @if($noc->company && !empty($noc->company->company_logo))
        <img src="{{ asset($noc->company->company_logo) }}" class="watermark" alt="Watermark Logo">
    @endif

    <div class="print-container">
        
        <!-- Header Component -->
        <x-print-header :company="$noc->company" :branch="$noc->branch" />

        <!-- Ref No & Date -->
        <div class="d-flex justify-content-between fw-bold mb-2 mt-3" style="font-size: 12px;">
            <div>Ref. No.: {{ $noc->reference_no }}</div>
            <div>Date: {{ \Carbon\Carbon::parse($noc->creation_date)->format('d/m/Y') }}</div>
        </div>

        <!-- Subject -->
        <div class="mb-2" style="font-size: 12px;">
            <strong>Subject:</strong> Separation from Services of the Company (Status: <span class="text-uppercase text-danger">{{ $noc->employee->emp_status ?? 'N/A' }}</span>)
        </div>

        <!-- Salutation -->
        <div class="mb-1" style="font-size: 12px;">
            Dear <strong>{{ $noc->employee->full_name ?? 'Employee' }}</strong>,
        </div>
        
        <div class="mb-2" style="font-size: 12px;">
            You have completed <strong>{{ $total_working_days ?? 0 }} days</strong> of association/services with our Company. 
            Below are your employment details:
        </div>

        <!-- Employee Details Table -->
        <table class="emp-table">
            <tbody>
                <tr>
                    <th>Employee Name</th>
                    <td>{{ $noc->employee->full_name ?? 'N/A' }}</td>
                    <th>Employee Code</th>
                    <td>{{ $noc->employee->member_id ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <th>Father's Name</th>
                    <td colspan="3">{{ $noc->employee->father_name ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <th>Department</th>
                    <td>{{ $noc->department->department_name ?? ($noc->employee->department->department_name ?? 'N/A') }}</td>
                    <th>Designation</th>
                    <td>{{ $noc->designation->designation_name ?? ($noc->employee->designation->designation_name ?? 'N/A') }}</td>
                </tr>
                <tr>
                    <th>Date Of Joining</th>
                    <td>{{ $noc->employee->doj ? \Carbon\Carbon::parse($noc->employee->doj)->format('d/m/Y') : 'N/A' }}</td>
                    <th>Date Of Leaving</th>
                    <td>{{ $noc->job_separation_date ? \Carbon\Carbon::parse($noc->job_separation_date)->format('d/m/Y') : 'N/A' }}</td>
                </tr>
                <tr>
                    <th>Communication Address</th>
                    <td colspan="3">{{ $noc->employee->communication_address ?? 'N/A' }}</td>
                </tr>
            </tbody>
        </table>

        <!-- Reasons Heading -->
        <div class="mb-1 fw-bold" style="font-size: 12px;">
            As per Management's observations:
        </div>

        <!-- Dynamic Reasons List -->
        <ol class="reasons-list">
            @if(is_array($noc->reasons) && count($noc->reasons) > 0)
                @foreach($noc->reasons as $reason)
                    <li>{{ $reason }}</li>
                @endforeach
            @else
                <li>No specific reasons recorded.</li>
            @endif
        </ol>

        <!-- Concluding Text -->
        <div class="footer-text">
            In light of the above points, your services stand Terminated w.e.f. <strong>{{ \Carbon\Carbon::parse($noc->job_separation_date)->format('d/M/Y') }}</strong> itself. You are advised to report to the office and process NOC and sign payment Vouchers etc. <br>
            Your Full and Final payment will be remitted to the given Bank Account forthwith. You are advised not to share any information of our company to anybody else. <br>
            All financial transactions and payments related to company assets, materials, and any other dues have been fully settled, and nothing remains outstanding from your side towards the company.
        </div>

        <!-- CONFIDENTIALITY & RESPONSIBILITY DECLARATION BOX -->
        <div class="declaration-box">
            <h6>Confidentiality & Responsibility Declaration</h6>
            <p class="mb-1">
                I hereby acknowledge and declare that I shall not disclose, share, or communicate any internal, confidential, financial, business-related, customer-related, or other sensitive information of the Company to any unauthorized person, organization, or third party. This obligation of confidentiality shall remain in effect even after the termination or separation of my employment with the Company.
            </p>
            <p class="mb-0">
                If, at any time in the future, any unauthorized disclosure of confidential information by me causes financial, business, or reputational loss or damage to the Company, I shall be held responsible for such loss or damage, and the Company shall have the right to take appropriate action against me in accordance with applicable laws.
            </p>
        </div>

        <!-- Wishes text -->
        <div class="footer-text">
            <strong>Best Wishes for Your Future:</strong> We sincerely wish you a happy, prosperous, and fulfilling life ahead. May your future be bright, filled with new opportunities, remarkable achievements, and continued success in every aspect of life.
        </div>

        <!-- Signatures Section -->
        <div class="signature-section">
            <!-- 1. Employee Signature -->
            <div class="signature-box">
                @if(!empty($noc->employee->signature_photo))
                    <img src="{{ asset($noc->employee->signature_photo) }}" class="emp-sign-img" alt="Employee Sign">
                @else
                    <div style="height: 38px;"></div>
                @endif
                <div class="signature-line">Employee Signature</div>
                <small class="fw-bold">{{ $noc->employee->full_name ?? 'N/A' }} ({{ $noc->employee->member_id ?? 'N/A' }})</small>
            </div>

            <!-- 2. Created By -->
            <div class="signature-box">
                <div style="height: 38px;"></div> 
                <div class="signature-line">Created By</div>
                <small class="fw-bold">{{ $noc->creator->full_name ?? 'Admin' }} ({{ $noc->creator->member_id ?? '' }})</small>
            </div>

            <!-- 3. Authorized Signature & Seal -->
            <div class="signature-box">
                <div style="height: 38px;"></div> 
                <div class="signature-line">Authorized Signatory</div>
                <small class="fw-bold">Sign and Official Seal</small>
            </div>
        </div>

    </div>

</body>
</html>