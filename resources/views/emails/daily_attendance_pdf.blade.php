<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Daily Attendance Report</title>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 11px; color: #333; margin: 0; padding: 0; }
        .header-wrap { display: table; width: 100%; border-bottom: 2px solid #000; padding-bottom: 8px; margin-bottom: 12px; }
        .header-logo { display: table-cell; width: 20%; vertical-align: middle; text-align: center; }
        .logo-image { max-width: 90px; max-height: 60px; object-fit: contain; }
        .iso { font-size: 7px; font-weight: bold; margin-top: 3px; color: #dc3545; }
        .header-text { display: table-cell; width: 80%; vertical-align: middle; text-align: center; }
        .company-title { font-size: 20px; font-weight: 900; color: #000; margin-bottom: 3px; line-height: 1.1; }
        .cin-text { font-size: 9px; font-weight: bold; margin-bottom: 4px; }
        .cin-badge { background-color: #dc3545; color: #fff; padding: 2px 6px; border-radius: 3px; }
        .small-text { font-size: 9.5px; line-height: 1.3; color: #000; }
        
        h3 { text-align: center; margin: 5px 0 10px 0; font-size: 14px; text-transform: uppercase; color: #1e293b; }
        .branch-title { background: #1e293b; color: #fff; padding: 6px; margin: 15px 0 5px 0; font-size: 11px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background-color: #f1f5f9; color: #0f172a; font-weight: bold; font-size: 10px; }
        .text-danger { color: #dc3545; }
        .text-success { color: #166534; }
        .badge-status { font-weight: bold; font-size: 9px; text-transform: uppercase; }
    </style>
</head>
<body>

    <div class="header-wrap">
        <div class="header-logo">
            @if (isset($company) && !empty($company->company_logo))
                <img src="{{ public_path($company->company_logo) }}" class="logo-image" alt="Logo">
            @else
                <img src="https://ui-avatars.com/api/?name=AB&color=7F9CF5&background=EBF4FF" class="logo-image" alt="Default Logo">
            @endif
            <div class="iso">{{ '(An ISO ' . ($company->iso_no ?? '9001:2015') . ' Certified)' }}</div>
        </div>
        <div class="header-text">
            <div class="company-title">{{ isset($company) ? strtoupper($company->company_name) : 'AMITABH BUILDERS & DEVELOPERS PVT. LTD.' }}</div>
            <div class="cin-text"><span class="cin-badge">CIN NO. : {{ $company->cin_no ?? 'U43299BR2024PTC072712' }}</span></div>
            <div class="small-text">
                <strong>H.O. :</strong> {{ $company->address ?? '1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Darbhanga' }}<br>
                <strong>Contact No. - </strong> {{ $company->phone ?? '9031079721' }} | <strong>Website - </strong> {{ $company->website ?? 'www.jankivilla.com' }}
            </div>
        </div>
    </div>

    @php
        $dateObj = \Carbon\Carbon::parse($date);
        $formattedDate = $dateObj->format('d-m-Y') . ' ---> ' . $dateObj->format('l');
    @endphp
    <h3>Daily Attendance Report ({{ $formattedDate }})</h3>

    <!-- 🔥 NAYA: Branch Wise Loop -->
    @foreach($groupedData as $branchName => $employees)
        <div class="branch-title">🏢 {{ strtoupper($branchName) }}</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 30%;">Employee Name & ID</th>
                    <th style="width: 15%;">Punch In</th>
                    <th style="width: 15%;">Punch Out</th>
                    <th style="width: 15%;">Status</th>
                    <th style="width: 20%;">Location (In)</th>
                </tr>
            </thead>
            <tbody>
                @php $i = 1; @endphp
                @foreach($employees as $row)
                <tr>
                    <td>{{ $i++ }}</td>
                    <td><strong>{{ $row['name'] }}</strong><br><span style="color: #64748b; font-size: 9px;">{{ $row['member_id'] }}</span></td>
                    <td class="{{ $row['in_time'] == 'Missed' ? 'text-danger' : 'text-success' }}">{{ $row['in_time'] }}</td>
                    <td class="{{ $row['out_time'] == 'Missed' ? 'text-danger' : 'text-success' }}">{{ $row['out_time'] }}</td>
                    <td><span class="badge-status">{{ $row['status'] }}</span></td>
                    <td>
                        @if($row['in_lat'] && $row['in_lng'] && $row['in_lat'] != 'Location Denied')
                            <a href="https://maps.google.com/?q={{ $row['in_lat'] }},{{ $row['in_lng'] }}" target="_blank">View Map</a>
                        @else
                            <span style="color: #94a3b8;">No GPS</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach

</body>
</html>