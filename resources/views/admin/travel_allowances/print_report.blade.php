@extends('layout.app')

@section('content')
<div class="container-fluid py-3">
    <!-- Component Header -->
    <x-print-header :company="$company" :branch="$branch" />

    <div class="text-center fw-bold my-3" style="font-size: 16px; text-decoration: underline;">
        TRAVELLING ALLOWANCE REPORT (Filter Period: {{ $month }})
    </div>

    <table class="table table-bordered table-sm align-middle" style="font-size: 12px;">
        <thead class="table-light">
            <tr>
                <th>#</th>
                <th>Date</th>
                <th>Employee</th>
                <th>Purpose & Destination</th>
                <th>Amount</th>
                <th>Approved Amount</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->ta_date }}</td>
                    <td>{{ $item->employee->full_name ?? 'N/A' }} ({{ $item->employee->member_id ?? '' }})</td>
                    <td><b>{{ $item->purpose }}</b><br><small class="text-muted">{{ $item->destination }}</small></td>
                    <td>₹{{ $item->amount }}</td>
                    <td>₹{{ $item->approved_amount ?? 0 }}</td>
                    <td>{{ strtoupper($item->status) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center text-muted py-3">No records found for the selected filter criteria.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot class="table-light fw-bold">
            <tr>
                <td colspan="4" class="text-end">Total Grand Amount:</td>
                <td>₹{{ number_format($totalApplied, 2) }}</td>
                <td>₹{{ number_format($totalApproved, 2) }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>
</div>

<script>
    window.onload = function() {
        window.print();
    }
</script>
@endsection