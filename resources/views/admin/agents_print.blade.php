<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Agents List Print</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; background: #fff; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #000; padding: 5px 8px; }
        th { background: #1e293b; color: #fff; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body class="p-3">
    <div class="no-print text-end mb-2">
        <button onclick="window.print()" class="btn btn-primary btn-sm">Print</button>
    </div>

    <x-print-header :company="$company" :branch="$branch" />

    <h5 class="text-center fw-bold text-uppercase mt-2 mb-3">Agents Directory Report</h5>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Agent ID</th>
                <th>Full Name</th>
                <th>Mobile</th>
                <th>Company</th>
                <th>Branch</th>
                <th>Phase</th>
                <th>Joining Date</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($agents as $i => $a)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $a->agent_id ?? 'N/A' }}</td>
                    <td>{{ $a->full_name ?? 'N/A' }}</td>
                    <td>{{ $a->contact_no ?? 'N/A' }}</td>
                    <td>{{ $a->company->company_name ?? 'N/A' }}</td>
                    <td>{{ $a->branch->branch_name ?? 'Head Office' }}</td>
                    <td>{{ $a->phase->phase_name ?? 'N/A' }}</td>
                    <td>{{ $a->joining_date ?? 'N/A' }}</td>
                    <td>{{ strtoupper($a->agent_status ?? 'N/A') }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center">No records found.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>