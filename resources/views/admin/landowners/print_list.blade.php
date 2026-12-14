<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Landowners List - {{ ucfirst($viewType) }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            color: #000;
            position: relative;
            background-color: #fff;
        }

        .print-container {
            width: 100%;
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
            position: relative;
            z-index: 2;
        }

        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            opacity: 0.08;
            z-index: 1;
            pointer-events: none;
            width: 55%;
            max-width: 480px;
        }

        .table-custom {
            border-collapse: collapse;
            width: 100%;
            margin-top: 15px;
            background-color: transparent;
        }

        .table-custom th,
        .table-custom td {
            border: 1px solid #000;
            padding: 5px;
            text-align: center;
            background-color: transparent;
        }

        .table-custom th {
            background-color: rgba(240, 240, 240, 0.75) !important;
            font-weight: bold;
            text-transform: uppercase;
        }

        @media print {
            body {
                margin: 0;
                padding: 0;
            }

            .print-container {
                width: 100%;
                padding: 0;
            }

            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .no-print {
                display: none !important;
            }

            .watermark {
                display: block !important;
            }
        }
    </style>
</head>

<body>
    <div class="text-center mt-3 mb-3 no-print">
        <button onclick="window.print()" class="btn btn-primary px-4 fw-bold"><i class="fas fa-print me-2"></i> Print
            Document</button>
        <button onclick="window.close()" class="btn btn-secondary px-4 fw-bold ms-2">Close</button>
    </div>

    @if (isset($userCompany) && $userCompany->company_logo)
        <img src="{{ asset($userCompany->company_logo) }}" class="watermark" alt="Watermark">
    @endif

    <div class="print-container">

        <x-print-header :company="$userCompany" />

        <h5 class="text-center fw-bold text-decoration-underline my-3" style="text-transform: uppercase;">
            Registered Landowners List ({{ $viewType == 'daily' ? 'Today' : 'All Time' }})
        </h5>

        <table class="table-custom">
            <thead>
                <tr>
                    <th>Sl No</th>
                    <th>Company &amp; Branch</th>
                    <th>Phase</th>
                    <th>Landowner Name</th>
                    <th>Mobile</th>
                    <th>Agent ID &amp; Name</th>
                    <th>Khesra</th>
                    <th>Mauza</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($landowners as $index => $lo)
                    @php
                        $compName = $lo->company ? $lo->company->company_name : 'N/A';
                        $branchName = optional($lo->getRelationValue('branch'))->branch_name ?? 'Head Office';

                        $agentName = $lo->agent_id && isset($agentMap[$lo->agent_id]) ? $agentMap[$lo->agent_id] : null;
                        $oldK = $lo->khesra_no['old_khesra_no'] ?? '-';
                        $newK = $lo->khesra_no['new_khesra_no'] ?? '-';
                    @endphp
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>
                            <strong>{{ $compName }}</strong><br>
                            <small>{{ $branchName }}</small>
                        </td>
                        <td>{{ $lo->phase ? $lo->phase->phase_name : 'N/A' }}</td>
                        <td class="fw-bold">{{ $lo->land_owner_name }}</td>
                        <td>{{ $lo->mobile1 }}</td>
                        <td>
                            @if ($lo->agent_id)
                                <strong>{{ $lo->agent_id }}</strong>
                                @if ($agentName)
                                    <br><small>{{ $agentName }}</small>
                                @endif
                            @else
                                N/A
                            @endif
                        </td>
                        <td style="text-align: left;">Old: {{ $oldK }}<br>New: {{ $newK }}</td>
                        <td>{{ $lo->mauze_name ?? 'N/A' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-danger fw-bold py-3">No Data Found!</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <script>
        window.onload = function() {
            setTimeout(() => {
                window.print();
            }, 500);
        };
    </script>
</body>

</html>
