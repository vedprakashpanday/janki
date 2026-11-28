<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post-Booking Calling Report - {{ now()->format('d/m/Y') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; color: #000; background-color: #fff; margin: 10px; padding: 0; }
        
        .watermark { position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: -1; pointer-events: none; text-align: center; -webkit-print-color-adjust: exact; }
        .watermark img { width: 450px; opacity: 0.07; }
        .watermark .text-watermark { font-size: 60px; font-weight: 900; color: #000; transform: rotate(-30deg); opacity: 0.07; }

        table.main-table { width: 100%; border-collapse: collapse; margin-top: 5px; margin-bottom: 10px; }
        table.main-table th, table.main-table td { border: 1px solid #000; padding: 4px; vertical-align: middle; }
        table.main-table th { background-color: #e9ecef !important; -webkit-print-color-adjust: exact; font-weight: bold; text-align: center; font-size: 10px; text-transform: uppercase; }

        @media print {
            .no-print { display: none !important; }
            body { padding: 0; background-color: transparent !important; }
            .watermark img, .watermark .text-watermark { opacity: 0.07 !important; }
        }
    </style>
</head>

<body onload="window.print()">

    <div class="text-center mt-2 no-print mb-2">
        <button onclick="window.print()" class="btn btn-primary btn-sm px-4 shadow-sm">Print Report</button>
    </div>

    <div class="watermark">
        @if (isset($company) && $company->company_logo)
            <img src="{{ asset($company->company_logo) }}" alt="Watermark Logo">
        @else
            <div class="text-watermark">{{ isset($company) ? strtoupper($company->company_name) : 'COMPANY' }}</div>
        @endif
    </div>

    <div class="container-fluid p-1">

        <!-- HEADER SECTION -->
        <table style="width: 100%; border-collapse: collapse; border: none; margin-bottom: 10px; table-layout: fixed;">
            <tr>
                <!-- Left: Company Logo -->
                <td style="width: 20%; vertical-align: middle; text-align: center; border: none; padding: 0;">
                    @if (!empty($company->company_logo))
                        <img src="{{ asset($company->company_logo) }}" alt="Company Logo" style="width: 170px; max-height: 50px; object-fit: contain; display: block; margin: 0 auto;">
                    @endif
                    <div style="font-size: 7.5px; font-weight: bold; color: #dc3545; margin-top: 4px; text-align: center;">
                        {{ '(An ISO ' . ($company->iso_no ?? '9001:2015') . ' Certified)' }}
                    </div>
                </td>

                <!-- Right: Company Details -->
                <td style="width: 80%; vertical-align: middle; text-align: center; border: none; padding: 0 5px;">
                    <div style="font-size: 20px; font-weight: 900; color: #000; margin-bottom: 3px; line-height: 1.1; text-align: center;">
                        {{ $company ? strtoupper($company->company_name) : 'AMITABH BUILDERS & DEVELOPERS PVT. LTD.' }}
                    </div>
                    <div style="margin-bottom: 4px; text-align: center;">
                        <span style="background-color: #dc3545; color: #fff; font-size: 9px; font-weight: bold; padding: 2px 8px; border-radius: 3px; display: inline-block; -webkit-print-color-adjust: exact;">
                            CIN NO. : {{ $company->cin_no ?? 'U43299BR2024PTC072712' }}
                        </span>
                    </div>
                    <div style="font-size: 10px; line-height: 1.3; color: #000; text-align: center;">
                        <strong>H.O. :</strong> {{ $company->address ?? '1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Darbhanga-846007' }}
                        @if ($branch && $branch->branch_location)
                            <br><strong>B.O. :</strong> {{ $branch->branch_location }}
                        @endif
                        <br>
                        <strong>Contact No. - </strong> {{ $branch->phone ?? ($company->phone ?? '9031079721') }} |
                        <strong>Whatsapp - </strong> {{ $branch->whatsapp ?? ($company->whatsapp_no ?? '94724670') }}
                    </div>
                </td>
            </tr>
        </table>

        <hr style="border: none; border-top: 2px solid #000; margin: 5px 0 10px 0;">

        <!-- 🔥 CENTERED BOLD TITLE 🔥 -->
        <div style="text-align: center; margin-bottom: 15px;">
            <h3 style="margin: 0; font-size: 18px; font-weight: 900; color: #1A365D; text-decoration: underline;">
                POST-BOOKING CALLING REPORT
            </h3>
        </div>

        <!-- REPORT SUBTITLE -->
        <table style="width: 100%; border-collapse: collapse; border: none; margin-bottom: 10px;">
            <tr>
                <td style="width: 50%; vertical-align: bottom; border: none; padding: 0;">
                    @if($empForHeader)
                        <div style="font-size: 13px; font-weight: bold; color: #1A365D;">
                            TELECALLER: {{ strtoupper($empForHeader->full_name) }} ({{ $empForHeader->member_id }})
                        </div>
                    @else
                        <div style="font-size: 13px; font-weight: bold; color: #1A365D;">ALL TELECALLERS SUMMARY</div>
                    @endif
                </td>
                <td style="width: 50%; vertical-align: bottom; text-align: right; border: none; padding: 0;">
                    <div style="font-size: 10px; font-weight: bold; color: #000;">
                        Filter Date: {{ $request->called_at ?? ($request->created_at ?? 'All Time') }}
                    </div>
                </td>
            </tr>
        </table>

        <!-- MAIN DATA TABLE -->
        <table class="main-table">
            <thead>
                <tr>
                    <th style="width: 5%;">S.N.</th>
                    <th style="width: 18%; text-align: left;">Customer Name</th>
                    <th style="width: 15%; text-align: left;">Telecaller / Exec.</th>
                    <th style="width: 12%;">Call Status</th>
                    <th style="width: 8%;">Duration</th>
                    <th style="width: 10%;">Called Date</th>
                    <th style="width: 10%;">Proof</th>
                    <th style="width: 22%; text-align: left;">Call Remarks</th>
                </tr>
            </thead>
            <tbody>
                @forelse($calls as $index => $call)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td class="fw-bold">
                            {{ optional($call->customer)->customer_name ?? optional($call->customer)->cust_name ?? optional($call->customer)->name ?? 'Customer Data Missing' }}
                        </td>
                        <td>{{ $call->employee ? ($call->employee->full_name ?? $call->employee->name) : 'Unknown' }}</td>
                        <td class="text-center fw-bold text-success" style="color: #198754 !important;">{{ $call->call_status }}</td>
                        <td class="text-center" style="color: #dbac45;">{{ $call->call_duration ?? '0s' }}</td>
                        <td class="text-center text-danger" style="color: #dc3545 !important;">
                            {{ $call->called_at ? \Carbon\Carbon::parse($call->called_at)->format('d/m/Y') : 'Pending' }}
                        </td>
                       <!-- 🔥 PROOF COLUMN (Multiple Support) 🔥 -->
                        <td class="text-center" style="font-size: 10px;">
                            @php
                                $proofs = [];
                                if(!empty($call->proof_file_path)) {
                                    $decoded = json_decode($call->proof_file_path, true);
                                    if(json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                        $proofs = $decoded;
                                    } else {
                                        $proofs = [$call->proof_file_path]; // For backwards compatibility
                                    }
                                }
                            @endphp

                            @if(count($proofs) > 0)
                                @foreach($proofs as $pIndex => $path)
                                    <div style="margin-bottom: 2px;">
                                        <a href="{{ asset($path) }}" target="_blank" style="color: #0d6efd; font-weight: bold; text-decoration: underline;">
                                            <i class="fas fa-paperclip"></i> File {{ $pIndex + 1 }}
                                        </a>
                                    </div>
                                @endforeach
                            @else
                                <span style="color: #6c757d;">-</span>
                            @endif
                        </td>
                        <td>{{ $call->remarks ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-3 text-muted fw-bold">No calling records found for selected filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

    </div>
</body>
</html>