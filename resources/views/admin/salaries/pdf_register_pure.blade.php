<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Salary Register</title>
    <style>
        body {
            font-family: 'Helvetica', Arial, sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 0;
        }

        /* 🌟 PDF HEADER STYLES (TABLE BASED) 🌟 */
        .header-table {
            width: 100%;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }

        .header-table td {
            border: none !important;
            padding: 0;
            vertical-align: middle;
        }

        .logo-td {
            width: 22%;
            text-align: center;
        }

        .text-td {
            width: 78%;
            text-align: center;
        }

        .logo-image {
            max-height: 100px;
            max-width: 140px;
        }

        .company-title {
            font-size: 24px;
            font-weight: bold;
            margin: 0 0 4px 0;
            color: #000;
            text-transform: uppercase;
        }

        .cin-text {
            font-size: 12px;
            font-weight: bold;
            background-color: #dc3545;
            color: #fff;
            padding: 3px 8px;
            border-radius: 4px;
            display: inline-block;
            margin-bottom: 5px;
        }

        .iso-text {
            font-size: 10px;
            font-weight: bold;
            color: #dc3545;
            margin-top: 5px;
        }

        .small-text {
            font-size: 12px;
            line-height: 1.4;
            margin: 0;
            color: #000;
        }

        /* 🌟 DATA TABLE STYLES 🌟 */
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            text-align: center;
        }

        table.data-table th,
        table.data-table td {
            border: 1px solid #333;
            padding: 5px;
        }

        table.data-table th {
            background-color: #f4f4f4;
            font-weight: bold;
            text-transform: uppercase;
        }

        .text-left {
            text-align: left;
        }
    </style>
</head>

<body>

    <!-- 🌟 DYNAMIC HEADER PHP LOGIC 🌟 -->
    @php
        $firstSal = $finalSalaries->first();
        $company = $firstSal ? $firstSal->company : null;
        $branch = $firstSal ? $firstSal->branch : null;

        $compName = $company ? $company->company_name : 'AMITABH BUILDERS & DEVELOPERS PVT. LTD.';
        $cin = $company->cin_no ?? 'U43299BR2024PTC072712';
        $iso = $company->iso_no ?? '9001:2015';
        $address =
            $company->address ?? '1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Darbhanga-846007';
        $phone = $branch->phone ?? ($company->phone ?? '9031079721');
        $whatsapp = $branch->whatsapp ?? ($company->whatsapp_no ?? '94724670');
        $website = $company->website ?? 'www.jankivilla.com';

        // DOMPDF ke liye images ka absolute local server path chahiye hota hai
        $logoPath = $company && !empty($company->company_logo) ? public_path($company->company_logo) : null;
    @endphp

    <table class="header-table">
        <tr>
            <td class="logo-td">
                @if ($logoPath && file_exists($logoPath))
                    <img src="{{ $logoPath }}" class="logo-image" alt="Logo">
                @endif
                <div class="iso-text">(An ISO {{ $iso }} Certified)</div>
            </td>
            <td class="text-td">
                <h1 class="company-title">{{ $compName }}</h1>
                <div style="margin-bottom: 5px;">
                    <span class="cin-text">CIN NO. : {{ $cin }}</span>
                </div>
                <p class="small-text">
                    <strong>H.O. :</strong> {{ $address }}<br>
                    @if ($branch && $branch->branch_location)
                        <strong>B.O. :</strong> {{ $branch->branch_location }}<br>
                    @endif
                    <strong>Contact No. :</strong> {{ $phone }} | <strong>Whatsapp :</strong> {{ $whatsapp }}
                    | <strong>Website :</strong> {{ $website }}
                </p>
            </td>
        </tr>
    </table>

    <h3 style="text-align: center; margin: 10px 0; text-transform: uppercase;">Salary Register For The Month of
        {{ date('F Y', strtotime($month . '-01')) }} {{ $isPending ? '(Pending)' : '' }}</h3>
    <table class="data-table">
        <thead>
            <tr>
                <th>S.N</th>
                <th>EMP Code</th>
                <th class="text-left">Name</th>
                <th>P</th>
                <th>A</th>
                <th>ED</th>
                <th>Actual(₹)</th>
                <th>S.V(₹)</th>
                <th>Inc(₹)</th>
                <th>L.Cut(₹)</th>
                <th>Net Pay(₹)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($finalSalaries as $key => $sal)
                <tr>
                    <td>{{ $key + 1 }}</td>
                    <td>{{ $sal->employee->member_id ?? '-' }}</td>
                    <td class="text-left">{{ $sal->employee->full_name ?? '-' }}</td>
                    <td>{{ $sal->present_days }}</td>
                    <td>{{ $sal->absent_days }}</td>
                    <td>{{ $sal->extra_days }}</td>
                    <td>{{ $sal->actual_salary }}</td>
                    <td>{{ $sal->site_visit_amount ?? 0 }}</td>
                    <td>{{ $sal->incentive_added }}</td>
                    <td>{{ $sal->loan_deduction }}</td>
                    <td><strong>{{ $sal->net_payable_salary }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div style="margin-top: 40px; text-align: center; font-size: 9px; color: #555;">
        <p><strong>Note:</strong> This is a system-generated salary register finalized by the HR Management.</p>
    </div>
</body>

</html>
