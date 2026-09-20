<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Landowners List - {{ ucfirst($viewType) }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; color: #000; }
        .print-container { width: 100%; max-width: 1000px; margin: 0 auto; padding: 20px; }
        .table-custom { border-collapse: collapse; width: 100%; margin-top: 15px; }
        .table-custom th, .table-custom td { border: 1px solid #000; padding: 5px; text-align: left; }
        .table-custom th { background-color: #f0f0f0 !important; font-weight: bold; text-transform: uppercase; }
        
        @media print {
            body { margin: 0; padding: 0; }
            .print-container { width: 100%; padding: 0; }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="text-center mt-3 mb-3 no-print">
        <button onclick="window.print()" class="btn btn-primary px-4 fw-bold"><i class="fas fa-print me-2"></i> Print Document</button>
        <button onclick="window.close()" class="btn btn-secondary px-4 fw-bold ms-2">Close</button>
    </div>

    <div class="print-container">
        
        <x-print-header :company="$userCompany" />

        <h5 class="text-center fw-bold text-decoration-underline my-3" style="text-transform: uppercase;">
            Registered Landowners List ({{ $viewType == 'daily' ? 'Today' : 'All Time' }})
        </h5>

        <table class="table-custom">
            <thead>
                <tr>
                    <th>#</th>
                    <th>LO ID</th>
                    <th>Land ID</th>
                    <th>Name</th>
                    <th>Mobile</th>
                    <th>Agent ID</th>
                    <th>Branch</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($landowners as $index => $lo)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td class="fw-bold">{{ $lo->land_owner_id }}</td>
                    <td class="fw-bold text-danger">{{ $lo->land_id }}</td>
                    <td>{{ $lo->land_owner_name }}</td>
                    <td>{{ $lo->mobile1 }}</td>
                    <td>{{ $lo->agent_id ?? 'N/A' }}</td>
                    <td>{{ $lo->branch ? $lo->branch->branch_name : 'N/A' }}</td>
                    <td>{{ $lo->created_at->format('d-M-Y') }}</td>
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
        window.onload = function() { window.print(); };
    </script>
</body>
</html>