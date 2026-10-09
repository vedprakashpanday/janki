<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Date Format Changed to DD/MM/YYYY -->
    <title>{{ strtoupper($employee->full_name ?? 'Telecaller') }}
        {{ $request->date ? date('d/m/Y', strtotime($request->date)) : now()->format('d/m/Y') }} Performance report
    </title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            color: #000;
            background-color: #fff;
            margin: 10px;
            /* Margins ko thoda kam rakhein taaki content niche na phate */
            padding: 0;
        }

        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: -1;
            pointer-events: none;
            text-align: center;
            -webkit-print-color-adjust: exact;
        }

        .watermark img {
            width: 450px;
            opacity: 0.07;
        }

        .watermark .text-watermark {
            font-size: 60px;
            font-weight: 900;
            color: #000;
            transform: rotate(-30deg);
            opacity: 0.07;
        }

        .col-20 {
            width: 20%;
            padding: 0 5px;
        }

        .metric-box {
            border: 2px solid #333;
            border-radius: 8px;
            padding: 4px 2px;
            /* White space reduced */
            text-align: center;
            background: #f8f9fa !important;
            -webkit-print-color-adjust: exact;
            box-shadow: inset 0 0 5px rgba(0, 0, 0, 0.05);
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .metric-box h3 {
            margin: 0;
            font-size: 22px;
            font-weight: 900;
            color: #1A365D;
        }

        .metric-box p {
            margin: 2px 0 0;
            font-size: 9px;
            font-weight: 800;
            text-transform: uppercase;
            color: #555;
        }

        .duration-text {
            font-size: 16px !important;
            letter-spacing: 0.5px;
            margin-top: 2px;
        }

        .duration-unit {
            font-size: 11px;
            color: #666;
            font-weight: bold;
            margin-right: 2px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
            margin-bottom: 10px;
        }

        /* White space reduced */
        th,
        td {
            border: 1px solid #000;
            padding: 2px 4px;
            vertical-align: middle;
        }

        /* Padding reduced tightly */
        th {
            background-color: #e9ecef !important;
            -webkit-print-color-adjust: exact;
            font-weight: bold;
            text-align: center;
            font-size: 10px;
            text-transform: uppercase;
        }

        td {
            font-size: 10.5px;
        }

        .employee-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 5px;
            padding-bottom: 5px;
            border-bottom: 2px solid #eee;
            margin-bottom: 10px;
        }

        /* White space reduced */

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                padding: 0;
                background-color: transparent !important;
            }

            .watermark img,
            .watermark .text-watermark {
                opacity: 0.07 !important;
            }

            .col-20 {
                width: 20% !important;
                float: left;
            }

            .d-flex.w-100 {
                display: block !important;
            }

            .d-flex.w-100::after {
                content: "";
                clear: both;
                display: table;
            }
        }
    </style>
</head>

<body onload="window.print()">

    @if (!isset($is_pdf) || !$is_pdf)
        <div class="text-center mt-2 no-print mb-2">
            <button onclick="window.print()" class="btn btn-primary btn-sm px-4 shadow-sm">Print Report</button>
        </div>
    @endif

    <div class="watermark">
        @if (isset($company) && $company->company_logo)
            <!-- public_path ka use karein taaki DomPDF image ko direct utha sake -->
            <img src="{{ public_path($company->company_logo) }}" alt="Watermark Logo">
        @else
            <div class="text-watermark">{{ isset($company) ? strtoupper($company->company_name) : 'COMPANY' }}</div>
        @endif
    </div>

    <!-- p-3 reduced to p-1 to save side spaces -->
    <div class="container-fluid p-1">

        <!-- HEADER SECTION (Pure Table Layout for DomPDF compatibility) -->
        <table style="width: 100%; border-collapse: collapse; border: none; margin-bottom: 10px; table-layout: fixed;">
            <tr>
                <!-- Left: Company Logo & ISO Text (20% Width) -->
                <td style="width: 20%; vertical-align: middle; text-align: center; border: none; padding: 0;">
                    @if (!empty($company->company_logo))
                        @php
                            $logoPath = public_path($company->company_logo);
                            $logoSrc = file_exists($logoPath)
                                ? 'data:image/' .
                                    pathinfo($logoPath, PATHINFO_EXTENSION) .
                                    ';base64,' .
                                    base64_encode(file_get_contents($logoPath))
                                : asset($company->company_logo);
                        @endphp
                        <img src="{{ $logoSrc }}" alt="Company Logo"
                            style="width: 170px; max-height: 50px; object-fit: contain; display: block; margin: 0 auto;">
                    @else
                        <img src="https://ui-avatars.com/api/?name={{ urlencode($company->company_name ?? 'AB') }}&color=7F9CF5&background=EBF4FF"
                            alt="Default Logo"
                            style="width: 80px; max-height: 50px; object-fit: contain; display: block; margin: 0 auto;">
                    @endif

                    <div
                        style="font-size: 7.5px; font-weight: bold; color: #dc3545; margin-top: 4px; text-align: center;">
                        {{ '(An ISO ' . ($company->iso_no ?? '9001:2015') . ' Certified)' }}
                    </div>
                </td>

                <!-- Right: Company Title, CIN & Address (80% Width) -->
                <td style="width: 80%; vertical-align: middle; text-align: center; border: none; padding: 0 5px;">
                    <div
                        style="font-size: 20px; font-weight: 900; color: #000; margin-bottom: 3px; line-height: 1.1; text-align: center;">
                        {{ $company ? strtoupper($company->company_name) : 'AMITABH BUILDERS & DEVELOPERS PVT. LTD.' }}
                    </div>

                    <div style="margin-bottom: 4px; text-align: center;">
                        <span
                            style="background-color: #dc3545; color: #fff; font-size: 9px; font-weight: bold; padding: 2px 8px; border-radius: 3px; display: inline-block;">
                            CIN NO. : {{ $company->cin_no ?? 'U43299BR2024PTC072712' }}
                        </span>
                    </div>

                    <div style="font-size: 10px; line-height: 1.3; color: #000; text-align: center;">
                        <strong>H.O. :</strong>
                        {{ $company->address ?? '1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Darbhanga-846007' }}

                        @if ($branch && $branch->branch_location)
                            <br><strong>B.O. :</strong> {{ $branch->branch_location }}
                        @endif

                        <br>
                        <strong>Contact No. - </strong> {{ $branch->phone ?? ($company->phone ?? '9031079721') }} |
                        <strong>Whatsapp - </strong> {{ $branch->whatsapp ?? ($company->whatsapp_no ?? '94724670') }} |
                        <strong>Website - </strong> {{ $company->website ?? 'www.jankivilla.com' }}
                    </div>
                </td>
            </tr>
        </table>

        <!-- Divider Line -->
        <hr style="border: none; border-top: 2px solid #000; margin: 5px 0 10px 0;">

        <!-- EMPLOYEE & REPORT TITLE SECTION -->
        <table style="width: 100%; border-collapse: collapse; border: none; margin-bottom: 10px;">
            <tr>
                <td style="width: 55%; vertical-align: bottom; border: none; padding: 0;">
                    <div style="font-size: 13px; font-weight: bold; color: #1A365D;">
                        {{ strtoupper($employee->full_name ?? 'N/A') }} ( {{ $employee->member_id ?? 'N/A' }} )
                    </div>
                    <div style="font-size: 10px; font-weight: bold; color: #444; margin-top: 2px;">
                        (
                        {{ strtoupper(str_replace('App\Models\\', '', class_basename($employee->department->department_name ?? 'TELECALLER'))) }}
                        )
                    </div>
                </td>
                <td style="width: 45%; vertical-align: bottom; text-align: right; border: none; padding: 0;">
                    <div style="font-size: 13px; font-weight: bold; text-decoration: underline; color: #000;">
                        DAILY PERFORMANCE REPORT
                    </div>
                    <div style="font-size: 9.5px; font-weight: bold; color: #000; margin-top: 2px;">
                        Date:
                        {{ isset($request->date) ? \Carbon\Carbon::parse($request->date)->format('d/m/Y') : now()->format('d/m/Y') }}
                    </div>
                </td>
            </tr>
        </table>
        @php
            $totalCalls = 0;
            foreach ($summary as $s) {
                $totalCalls += $s['called'] + $s['backdate_called'];
            }

            $formatTime = function ($totalSecs) {
                $hours = floor($totalSecs / 3600);
                $minutes = floor(($totalSecs / 60) % 60);
                $seconds = $totalSecs % 60;

                $str = '';
                if ($hours > 0) {
                    $str .= "{$hours}h ";
                }
                if ($minutes > 0) {
                    $str .= "{$minutes}m ";
                }
                $str .= "{$seconds}s";
                return $str ?: '0s';
            };

            $actualDurationSecs = $extraStats['total_duration_sec'] ?? 0;
            $actualDurationStr = $formatTime($actualDurationSecs);

            $totalTimeSecs = $extraStats['total_time_sec'] ?? 0;
            $totalTimeStr = $formatTime($totalTimeSecs);
        @endphp

        <!-- TOP METRICS SUMMARY (DomPDF Fixed Compact Version) -->
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px; border: none;">
            <tr>
                <td style="width: 20%; border: none; padding: 2px;">
                    <div class="metric-box" style="padding: 8px 4px; height: 50px;">
                        <h3 style="font-size: 16px; margin: 0;">{{ $totalCalls }}</h3>
                        <p style="font-size: 8px; margin: 2px 0 0;">Total Calls Done</p>
                    </div>
                </td>
                <td style="width: 20%; border: none; padding: 2px;">
                    <div class="metric-box"
                        style="border-color: #198754; background-color: #f6fcf9 !important; padding: 8px 4px; height: 50px;">
                        <h3 class="text-success" style="font-size: 16px; margin: 0;">
                            {{ $extraStats['total_connected'] ?? 0 }}</h3>
                        <p style="font-size: 8px; margin: 2px 0 0;">Connected Calls</p>
                    </div>
                </td>
                <td style="width: 20%; border: none; padding: 2px;">
                    <div class="metric-box"
                        style="border-color: #dc3545; background-color: #fff5f6 !important; padding: 8px 4px; height: 50px;">
                        <h3 class="text-danger" style="font-size: 16px; margin: 0;">
                            {{ $extraStats['total_late_calls'] ?? 0 }}</h3>
                        <p style="font-size: 8px; margin: 2px 0 0;">Late Calls</p>
                    </div>
                </td>
                <td style="width: 20%; border: none; padding: 2px;">
                    <div class="metric-box"
                        style="border-color: #0dcaf0; background-color: #f4fbfc !important; padding: 8px 4px; height: 50px;">
                        <h3 class="text-info duration-text" style="font-size: 14px; margin: 0;">
                            {{ $actualDurationStr }}</h3>
                        <p style="font-size: 8px; margin: 2px 0 0;">Actual Duration</p>
                    </div>
                </td>
                <td style="width: 20%; border: none; padding: 2px;">
                    <div class="metric-box"
                        style="border-color: #fd7e14; background-color: #fff8f3 !important; padding: 8px 4px; height: 50px;">
                        <h3 class="duration-text" style="color: #fd7e14 !important; font-size: 14px; margin: 0;">
                            {{ $totalTimeStr }}</h3>
                        <p style="font-size: 7px; margin: 2px 0 0;">Total Time (Call+Entry)</p>
                    </div>
                </td>
            </tr>
        </table>
        <!-- 🔥 TABLE 1: TOTAL CALLS DONE REPORT -->
        <h6 class="fw-bold mt-2 mb-1" style="border-left: 4px solid #1A365D; padding-left: 8px;">ALL COMPLETED CALLS REPORT (Total Calls Done: {{ count($completedCalls) }})</h6>
        <table>
            <thead>
                <tr>
                    <th style="width: 5%;">S.N.</th>
                    <th style="width: 20%; text-align: left;">Customer Name</th>
                    <th style="width: 12%;">Refer By</th>
                    <th style="width: 15%;">Call Status</th>
                    <th style="width: 5%;">Prob</th>
                    <th style="width: 9%;">Call Time</th>
                    <th style="width: 9%;">Dur</th>
                    <th style="width: 31%; text-align: left;">Call Remarks</th>
                </tr>
            </thead>
            <tbody>
                @forelse($completedCalls as $index => $call)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td class="fw-bold">{{ $call['name'] }}</td>
                        <td class="text-center">{{ $call['refer_by'] }}</td>
                        <td class="text-center fw-bold text-success" style="color: #28a745 !important;">{{ $call['call_status'] }}</td>
                        <td class="text-center fw-bold" style="color: {{ (($call['probability'] ?? 0) >= 7) ? 'green' : ((($call['probability'] ?? 0) >= 4) ? 'orange' : 'red') }}">{{ $call['probability'] ?? 0 }}/10</td>
                        <td class="text-center" style="color: #dc3545 !important">{{ $call['calling_time'] }}</td>
                        <td class="text-center" style="color: #dbac45 !important">{{ $call['call_duration'] }}</td>
                        <td>{{ $call['remark'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-2 text-muted fw-bold">No calls completed for this date.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @php
            $probCounts = array_fill(0, 11, 0);
            $probLists = [];
            foreach($completedCalls as $c) {
                $p = (int)($c['probability'] ?? 0);
                if($p > 10) $p = 10;
                if($p < 0) $p = 0;
                $probCounts[$p]++;
                
                if($p >= 5) {
                    if(!isset($probLists[$p])) $probLists[$p] = [];
                    $probLists[$p][] = $c;
                }
            }
        @endphp

        <!-- 🔥 PROBABILITY METRICS SUMMARY (0 to 10) -->
        <h6 class="fw-bold mt-2 mb-1" style="border-left: 4px solid #fd7e14; padding-left: 8px;">PROBABILITY SCORE BOARD (0 to 10)</h6>
        <table>
            <thead>
                <tr>
                    @for($i=0; $i<=10; $i++)
                        <th>{{ $i }}/10</th>
                    @endfor
                </tr>
            </thead>
            <tbody>
                <tr>
                    @for($i=0; $i<=10; $i++)
                        <td class="text-center fw-bold text-primary">{{ $probCounts[$i] }}</td>
                    @endfor
                </tr>
            </tbody>
        </table>

        <!-- 🔥 DETAILED PROBABILITY LISTS (10 se 5 tak descending order me) -->
        @for($p=10; $p>=5; $p--)
            @if(isset($probLists[$p]) && count($probLists[$p]) > 0)
                <h6 class="fw-bold mt-2 mb-1" style="border-left: 4px solid #20c997; padding-left: 8px;">PROBABILITY SCORE: {{ $p }}/10 CUSTOMERS (Total: {{ count($probLists[$p]) }})</h6>
                <table>
                    <thead>
                        <tr>
                            <th style="width: 5%;">S.N.</th>
                            <th style="width: 20%; text-align: left;">Customer Name</th>
                            <th style="width: 15%;">Mobile No.</th>
                            <th style="width: 15%;">Call Status</th>
                            <th style="width: 10%;">Call Time</th>
                            <th style="width: 10%;">Duration</th>
                            <th style="width: 25%; text-align: left;">Call Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($probLists[$p] as $index => $call)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td class="fw-bold">{{ $call['name'] }}</td>
                                <td class="text-center">{{ $call['mobile'] }}</td>
                                <td class="text-center fw-bold" style="color: #28a745 !important;">{{ $call['call_status'] }}</td>
                                <td class="text-center" style="color: #dc3545 !important">{{ $call['calling_time'] }}</td>
                                <td class="text-center" style="color: #dbac45 !important">{{ $call['call_duration'] }}</td>
                                <td>{{ $call['remark'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        @endfor

        <!-- 櫨 TABLE 2: STATUS-WISE SUMMARY BREAKDOWN TABLE -->
        <h6 class="fw-bold mt-2 mb-1" style="border-left: 4px solid #0dcaf0; padding-left: 8px;">STATUS-WISE CALL
            SUMMARY BREAKDOWN</h6>
        <table>
            <thead>
                <tr>
                    <th style="width: 5%;">S.N.</th>
                    <th style="width: 35%; text-align: left;">Call Status</th>
                    <th style="width: 15%;">Assigned</th>
                    <th style="width: 15%;">Called</th>
                    <th style="width: 15%;">Backdate Called</th>
                    <th style="width: 15%;">Left / Pending</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $sNo = 1;
                    $totalAssigned = 0;
                    $totalCalled = 0;
                    $totalBackdateCalled = 0;
                    $totalLeft = 0;
                @endphp

                @foreach ($summary as $statusName => $counts)
                    @php
                        $totalAssigned += $counts['assigned'];
                        $totalCalled += $counts['called'];
                        $totalBackdateCalled += $counts['backdate_called'];
                        $totalLeft += $counts['left'];
                    @endphp
                    <tr>
                        <td class="text-center">{{ $sNo++ }}</td>
                        <td class="fw-bold">{{ $statusName }}</td>
                        <td class="text-center">{{ $counts['assigned'] }}</td>
                        <td class="text-center text-success fw-bold">{{ $counts['called'] }}</td>
                        <td class="text-center text-primary">{{ $counts['backdate_called'] }}</td>
                        <td class="text-center text-danger">{{ $counts['left'] }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr
                    style="background-color: #e9ecef !important; font-weight: bold; -webkit-print-color-adjust: exact;">
                    <td colspan="2" class="text-end text-uppercase">Grand Total:</td>
                    <td class="text-center">{{ $totalAssigned }}</td>
                    <td class="text-center text-success fw-bold" style="color: #198754 !important">
                        {{ $totalCalled }}</td>
                    <td class="text-center text-primary" style="color: #0d6efd !important">{{ $totalBackdateCalled }}
                    </td>
                    <td class="text-center text-danger" style="color: #dc3545 !important">{{ $totalLeft }}</td>
                </tr>
            </tfoot>
        </table>

        <!-- 櫨 TABLE 3: HOT / INTERESTED LEADS SUMMARY -->
        <h6 class="fw-bold mt-2 mb-1" style="border-left: 4px solid #198754; padding-left: 8px;">HOT / INTERESTED
            LEADS SUMMARY (Privacy Mode)</h6>
        <table>
            <thead>
                <tr>
                    <th style="width: 5%;">S.N.</th>
                    <th style="width: 22%; text-align: left;">Customer Name</th>
                    <th style="width: 18%;">Refer By</th>
                    <th style="width: 15%;">Assigned Status</th>
                    <th style="width: 15%;">Current Status</th>
                    <th style="width: 25%; text-align: left;">Call Remarks</th>
                </tr>
            </thead>
            <tbody>
                @forelse($interestedCustomers as $index => $cust)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td class="fw-bold">{{ $cust['name'] }}</td>
                        <td class="text-center">{{ $cust['refer_by'] ?? '-' }}</td>
                        <td class="text-center">{{ $cust['old_status'] ?? '-' }}</td>
                        <td class="text-center fw-bold text-success">{{ $cust['status'] }}</td>
                        <td>{{ $cust['remark'] ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-2 text-muted fw-bold">No interested/hot leads found
                            for this date.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- 櫨 TABLE 4: LEADS WITH BLANK PREFERRED LOCATION -->
        <h6 class="fw-bold mt-2 mb-1" style="border-left: 4px solid #dc3545; padding-left: 8px;">
            LEADS WITH BLANK PREFERRED LOCATION (Total Count: {{ count($blankLocationCalls) }})
        </h6>
        <table>
            <thead>
                <tr>
                    <th style="width: 5%;">S.N.</th>
                    <th style="width: 20%; text-align: left;">Customer Name</th>
                    <th style="width: 30%; text-align: left;">Address</th>
                    <th style="width: 15%;">Customer Choice Location</th>
                    <th style="width: 30%; text-align: left;">Call Remarks</th>
                </tr>
            </thead>
            <tbody>
                @forelse($blankLocationCalls as $index => $item)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td class="fw-bold">{{ $item['name'] }}</td>
                        <td>{{ $item['address'] }}</td>
                        <td class="text-center text-danger fw-bold">Blank</td>
                        <td>{{ $item['remark'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-2 text-muted fw-bold">Great! No completed leads found
                            with an address but a blank preferred location.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>



    </div>
</body>

</html>
