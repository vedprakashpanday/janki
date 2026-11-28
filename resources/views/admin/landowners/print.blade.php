  <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Landowner Details - {{ $landowner->land_owner_id }}</title>
    <!-- Bootstrap for fast grid system -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 13px;
            color: #000;
            background-color: #fff;
            position: relative;
        }
        .print-container {
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            position: relative;
            z-index: 2; /* Content upar rahega */
        }

        /* 🔥 WATERMARK FIX 🔥 */
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            opacity: 0.08; /* Bahut halka dikhega */
            z-index: 1; /* Content ke piche */
            pointer-events: none; /* Select ya click na ho */
            width: 60%; /* Page ke center me fit */
            max-width: 500px;
        }

        .section-title {
            background-color: #f0f0f0 !important;
            font-weight: bold;
            padding: 5px 10px;
            border: 1px solid #000;
            margin-top: 15px;
            margin-bottom: 0;
            text-transform: uppercase;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            background-color: transparent; /* Taki watermark peeche se dikhe */
        }
        .info-table th, .info-table td {
            border: 1px solid #000;
            padding: 6px 10px;
            vertical-align: top;
            background-color: transparent; /* Taki watermark peeche se dikhe */
        }
        .info-table th {
            width: 25%;
            background-color: rgba(249, 249, 249, 0.7) !important; /* Halka transparent gray */
            font-weight: bold;
        }
        .info-table td {
            width: 25%;
        }
        .text-center { text-align: center; }
        
        @media print {
            body { margin: 0; padding: 0; }
            .print-container { width: 100%; padding: 0; border: none; }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            .no-print { display: none !important; }
            
            /* Print me bhi watermark zaroor dikhe */
            .watermark {
                display: block !important;
            }
        }
    </style>
</head>
<body>

    <!-- Print Button for Desktop View (Hides during actual print) -->
    <div class="text-center mt-3 mb-3 no-print">
        <button onclick="window.print()" class="btn btn-primary px-4 fw-bold"><i class="fas fa-print me-2"></i> Print Document</button>
        <button onclick="window.close()" class="btn btn-secondary px-4 fw-bold ms-2">Close</button>
    </div>

    <!-- 🔥 DYNAMIC WATERMARK 🔥 -->
    @if(isset($landowner->company) && $landowner->company->company_logo)
        <img src="{{ asset($landowner->company->company_logo) }}" class="watermark" alt="Watermark">
    @endif

    <div class="print-container">
        
        <!-- 🔥 COMPONENT CALL FIX 🔥 -->
        <!-- Ab direct $landowner->company bhej rahe hain -->
        <x-print-header :company="$landowner->company ?? null" :branch="$landowner->branch ?? null" />

        <h4 class="text-center fw-bold text-decoration-underline my-3" style="text-transform: uppercase;">Landowner Registration Form</h4>

        <!-- System Details -->
        <table class="info-table">
            <tr>
                <th>Landowner ID</th>
                <td class="fw-bold">{{ $landowner->land_owner_id }}</td>
                <th>Land ID</th>
                <td class="fw-bold text-danger">{{ $landowner->land_id }}</td>
            </tr>
            <tr>
                <th>Agent Name / ID</th>
                <td>{{ $landowner->agent_id ?? 'N/A' }}</td>
                <th>Phase Name</th>
                <td>{{ $landowner->phase ? $landowner->phase->phase_name : 'N/A' }}</td>
            </tr>
        </table>

        <!-- 1. Personal Information -->
        <div class="section-title">1. Personal Information</div>
        <table class="info-table">
            <tr>
                <th>Owner Name</th>
                <td colspan="3" class="fw-bold">{{ strtoupper($landowner->land_owner_name) }}</td>
            </tr>
            <tr>
                <th>S/o, D/o, W/o</th>
                <td>{{ $landowner->relation_name ?? 'N/A' }}</td>
                <th>Date of Birth</th>
                <td>{{ $landowner->lo_dob ? \Carbon\Carbon::parse($landowner->lo_dob)->format('d-M-Y') : 'N/A' }}</td>
            </tr>
            <tr>
                <th>Aadhar Number</th>
                <td>{{ $landowner->lo_aadhar ?? 'N/A' }}</td>
                <th>PAN Number</th>
                <td>{{ strtoupper($landowner->lo_pan ?? 'N/A') }}</td>
            </tr>
            <tr>
                <th>Mobile No. 1</th>
                <td class="fw-bold">{{ $landowner->mobile1 }}</td>
                <th>Mobile No. 2</th>
                <td>{{ $landowner->mobile2 ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Full Address</th>
                <td colspan="3">{{ $landowner->communication_address ?? 'N/A' }}</td>
            </tr>
        </table>

        <!-- 2. Land Details (Rakwa & Chauhaddi) -->
        <div class="section-title">2. Land & Property Details</div>
        <table class="info-table">
            <tr>
                <th>Mauza / Thana No.</th>
                <td>{{ $landowner->mauze_name ?? 'N/A' }} / {{ $landowner->thana_no ?? 'N/A' }}</td>
                <th>Jamabandi</th>
                <td>{{ $landowner->jamabandi ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Khata No. (Old / New)</th>
                <td>{{ $landowner->khata['old_khata'] ?? '-' }} / {{ $landowner->khata['new_khata'] ?? '-' }}</td>
                <th>Khesra No. (Old / New)</th>
                <td>{{ $landowner->khesra_no['old_khesra_no'] ?? '-' }} / {{ $landowner->khesra_no['new_khesra_no'] ?? '-' }}</td>
            </tr>
            <tr>
                <th>Rakwa (Measurement)</th>
                <td colspan="3">
                    {{ $landowner->rakuwa['bigha'] ?? '0' }} Bigha, 
                    {{ $landowner->rakuwa['kattha'] ?? '0' }} Kattha, 
                    {{ $landowner->rakuwa['dhoor'] ?? '0' }} Dhoor, 
                    {{ $landowner->rakuwa['kanma'] ?? '0' }} Kanma, 
                    {{ $landowner->rakuwa['dismil'] ?? '0' }} Dismil, 
                    {{ $landowner->rakuwa['squarefeet'] ?? '0' }} SqFt
                </td>
            </tr>
            <tr>
                <th>Chauhaddi (Boundaries)</th>
                <td colspan="3">
                    <strong>N:</strong> {{ $landowner->chauhaddi['north'] ?? 'N/A' }}, 
                    <strong>S:</strong> {{ $landowner->chauhaddi['south'] ?? 'N/A' }}, 
                    <strong>E:</strong> {{ $landowner->chauhaddi['east'] ?? 'N/A' }}, 
                    <strong>W:</strong> {{ $landowner->chauhaddi['west'] ?? 'N/A' }}
                </td>
            </tr>
        </table>

        <!-- 3. Financials & Bank -->
        <div class="section-title">3. Financial & Bank Details</div>
        <table class="info-table">
            <tr>
                <th>Total Land Value</th>
                <td class="fw-bold">₹ {{ number_format((float)$landowner->total_land_value, 2) }}</td>
                <th>Rate Per Katha</th>
                <td>₹ {{ number_format((float)$landowner->rate_per_katha, 2) }}</td>
            </tr>
            <tr>
                <th>Agent Total Comm.</th>
                <td>₹ {{ number_format((float)$landowner->agent_total_land_value, 2) }}</td>
                <th>Agent Rate/Katha</th>
                <td>₹ {{ number_format((float)$landowner->agent_rate_per_katha, 2) }}</td>
            </tr>
            <tr>
                <th>Bank / Branch</th>
                <td>{{ $landowner->bank_name ?? 'N/A' }} - {{ $landowner->bank_branch_text ?? 'N/A' }}</td>
                <th>A/C No. / IFSC</th>
                <td>{{ $landowner->account_no ?? 'N/A' }} <br> {{ $landowner->ifsc_code ?? 'N/A' }}</td>
            </tr>
        </table>

        <!-- 4. Nominee Information -->
        <div class="section-title">4. Nominee Information</div>
        <table class="info-table">
            <tr>
                <th>Nominee Name</th>
                <td colspan="3" class="fw-bold">{{ strtoupper($landowner->nominee_name ?? 'N/A') }}</td>
            </tr>
            <tr>
                <th>Relation / S/O, W/O</th>
                <td>{{ $landowner->nominee_relation ?? 'N/A' }} ({{ $landowner->nominee_so_do_wo ?? '-' }})</td>
                <th>Mobile / Aadhar</th>
                <td>{{ $landowner->nominee_mobile ?? 'N/A' }} / {{ $landowner->nominee_aadhar ?? 'N/A' }}</td>
            </tr>
        </table>

        <!-- Signature Section -->
        <div style="margin-top: 60px; display: flex; justify-content: space-between; padding: 0 20px;">
            <div style="text-align: center;">
                <hr style="width: 150px; border-color: #000;">
                <strong>Landowner Signature</strong>
            </div>
            <div style="text-align: center;">
                <hr style="width: 150px; border-color: #000;">
                <strong>Authorized Signatory</strong>
            </div>
        </div>

    </div>

    <script>
        // Page load hone par automatically print dialog khol dega
        window.onload = function() {
            setTimeout(() => {
                window.print();
            }, 500); // 500ms delay diya hai taki watermark pehle proper render ho jaye
        };
    </script>
</body>
</html>