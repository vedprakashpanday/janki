<!DOCTYPE html>
<html lang="en">
<head>
    <title>Projects Report</title>
    <style>
        body { font-family: Arial, sans-serif; }
        .table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .table th, .table td { border: 1px solid #000; padding: 8px; text-align: left; }
    </style>
</head>
<body onload="window.print()">
    <x-print-header :company="$company" :branch="$branch" />

    <h3 style="text-align: center;">Project Master List</h3>
    
    <table class="table">
        <thead>
            <tr>
                <th>Project Name</th>
                <th>Company</th>
                <th>Branch</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($projects as $p)
            <tr>
                <td>{{ $p->project_name }}</td>
                <td>{{ $p->company->company_name ?? 'N/A' }}</td>
                <td>{{ $p->branch ? $p->branch->branch_name : 'Head Office' }}</td>
                <td>{{ ucfirst($p->status) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>