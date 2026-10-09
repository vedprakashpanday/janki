<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ optional($entityData)->full_name ?? optional($entityData)->member_name ?? optional($entityData)->customer_name ?? 'Notice' }} - {{ $notice->title }}</title>
    
    <style>
      body {
            /* 🔥 FIX: Inbuilt freeserif font use karein 🔥 */
            font-family: 'freeserif', Arial, sans-serif;
            font-size: 13px;
            color: #000;
            background-color: #fff;
           margin: 0 auto;
            padding: 0;
        }
        /* HEADER AND GENERIC TABLES */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            table-layout: fixed;
        }

        .info-table th, .info-table td {
            border: 1px solid #000;
            padding: 4px 6px;
            vertical-align: middle;
        }

        .info-table th {
            background-color: #e9ecef !important;
            font-weight: bold;
            text-align: left;
            font-size: 12px;
            width: 18%;
        }

        .info-table td {
            font-size: 13px;
            width: 32%;
        }

        /* NOTICE TITLE & BODY */
        .notice-header {
            text-align: right;
            font-weight: bold;
            margin-top: 5px;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .notice-title {
            text-align: center;
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 25px;
            text-decoration: underline;
            color: #1A365D;
        }

        .notice-content {
            font-size: 15px;
            line-height: 1.6;
            text-align: justify;
        }

        /* REPLIES TABLE */
        .reply-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .reply-table th, .reply-table td {
            border: 1px solid #718096;
            padding: 6px;
            vertical-align: top;
        }

        .reply-table th {
            background-color: #f8f9fa;
            font-size: 12px;
            text-align: left;
            color: #1A365D;
        }

        .reply-table td {
            font-size: 13px;
        }

        /* 🔥 BROWSER VIEW/PRINT WATERMARK CSS 🔥 */
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: -100;
            pointer-events: none;
            text-align: center;
            opacity: 0.1; /* Thoda dark kiya hai taaki print me saaf dikhe */
        }
        .watermark img {
            width: 100%;
            max-width: 580px;
        }

      @media print {
            /* 🔥 FIX: Browser ko force karega ki wo background colors print kare 🔥 */
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
            body { padding: 0; max-width: 100%; }
            .no-print { display: none !important; }
            .watermark img {
            width: 100%;
            max-width: 580px;
        }
            @page { margin: 1cm; }
        }
    </style>
</head>

<body @if(!isset($is_pdf) && !request()->has('view_only')) onload="window.print()" @endif>

    <!-- 🔥 TOP ACTION BUTTONS (Hidden in PDF) 🔥 -->
    @if(!isset($is_pdf) && !request()->has('view_only'))
    <div class="no-print" style="text-align: right; padding: 10px; background: #f8f9fa; border-bottom: 1px solid #e2e8f0; margin-bottom: 15px;">
        <button onclick="window.print()" style="background-color: #0d6efd; color: white; border: none; padding: 6px 12px; font-weight: bold; border-radius: 4px; cursor: pointer;">
            Print Dialog
        </button>
    </div>
    @endif

    <!-- 🔥 BROWSER PRINT / VIEW WATERMARK (mPDF me hide rahega) 🔥 -->
    @if(!isset($is_pdf))
    <div class="watermark">
        @if ($company && !empty($company->company_logo))
            <img src="{{ asset($company->company_logo) }}" alt="Watermark">
        @else
            <h1 style="font-size: 60px; color: #000; transform: rotate(-30deg);">{{ strtoupper($company->company_name ?? 'COMPANY') }}</h1>
        @endif
    </div>
    @endif

    <!-- NOTE: CSS Watermark hata diya gaya hai kyunki mPDF usko natively handle kar raha hai -->

    <!-- 🔥 HEADER SECTION (Using Pure Base64 for 100% Logo guarantee) 🔥 -->
    <table style="width: 100%; border-collapse: collapse; border: none; margin-bottom: 10px; table-layout: fixed;">
        <tr>
            <td style="width: 20%; vertical-align: middle; text-align: center; border: none; padding: 0;">
                @if ($company && !empty($company->company_logo))
                    @php
                        $logoPath = public_path($company->company_logo);
                        $logoSrc = file_exists($logoPath)
                            ? 'data:image/' . pathinfo($logoPath, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($logoPath))
                            : asset($company->company_logo);
                    @endphp
                    <img src="{{ $logoSrc }}" alt="Company Logo" style="width: 170px; max-height: 50px; object-fit: contain; display: block; margin: 0 auto;">
                @endif
                <div style="font-size: 7.5px; font-weight: bold; color: #dc3545; margin-top: 4px; text-align: center;">
                    {{ '(An ISO ' . ($company->iso_no ?? '9001:2015') . ' Certified)' }}
                </div>
            </td>

            <td style="width: 80%; vertical-align: middle; text-align: center; border: none; padding: 0 5px;">
                <div style="font-size: 20px; font-weight: 900; color: #000; margin-bottom: 3px; line-height: 1.1; text-align: center;">
                   <strong> {{ $company ? strtoupper($company->company_name) : 'AMITABH BUILDERS & DEVELOPERS PVT. LTD.' }}  </strong>
                </div>

                <div style="margin-bottom: 4px; text-align: center;">
                    <span style="background-color: #dc3545; color: #fff; font-size: 9px; font-weight: bold; padding: 2px 8px; border-radius: 3px; display: inline-block;">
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
                    <strong>Whatsapp - </strong> {{ $branch->whatsapp ?? ($company->whatsapp_no ?? '94724670') }} |
                    <strong>Website - </strong> {{ $company->website ?? 'www.jankivilla.com' }}
                </div>
            </td>
        </tr>
    </table>

    <hr style="border: none; border-top: 2px solid #000; margin: 5px 0 10px 0;">

   <!-- 🔥 FIX: Label updated to Notice Ref No 🔥 -->
    <table style="width: 100%; border-collapse: collapse; border: none; margin-top: 15px; margin-bottom: 25px;">
        <tr>
            <td style="text-align: left; border: none; padding: 0; width: 50%; font-size: 14px; font-weight: bold;">
                Notice Ref No: <span style="color: #555;">{{ $notice->notice_ref_no ?? 'N/A' }}</span>
            </td>
            <td style="text-align: right; border: none; padding: 0; width: 50%; font-size: 14px; font-weight: bold;">
                Date: {{ \Carbon\Carbon::parse($notice->notice_date)->format('d-M-Y') }}
            </td>
        </tr>
    </table>

    <div class="notice-title">
        {{ strtoupper($notice->title) }}
    </div>

    @if ($notice->target_audience === 'other' && isset($entityData))
        @php
            $name = $entityData->full_name ?? ($entityData->customer_name ?? 'N/A');
            $regId = $entityData->member_id ?? ($entityData->customer_id ?? 'N/A');
            $relName = $entityData->father_spouse_name ?? ($entityData->so_do_name ?? 'N/A');
            $address = $entityData->communication_address ?? ($entityData->address ?? 'N/A');

            $desig = $entityData->custom_designation_name ?? ($entityData->designation->designation_name ?? 'N/A');
            $dept = $entityData->department->department_name ?? 'N/A';
            $branchName = $entityData->custom_branch_name ?? ($entityData->branch->branch_name ?? 'N/A');
            $compName = $entityData->company->company_name ?? 'N/A';

            $idLabel = 'ID Number';
            if ($notice->entity_type == 'employee') {
                $idLabel = 'Employee ID';
            } elseif ($notice->entity_type == 'member') {
                $idLabel = 'Associate ID';
            } elseif ($notice->entity_type == 'customer') {
                $idLabel = 'Customer ID';
            }
        @endphp
        
        <table class="info-table">
            <tr>
                <th>Name</th>
                <td><b>{{ $name }}</b></td>
                <th>{{ $idLabel }}</th>
                <td><b>{{ $regId }}</b></td>
            </tr>

            @if ($notice->entity_type != 'customer')
                <tr>
                    <th>Designation</th>
                    <td>{{ $desig }}</td>
                    <th>Department</th>
                    <td>{{ $dept }}</td>
                </tr>
            @endif

            <tr>
                <th>Branch</th>
                <td>{{ $branchName }}</td>
                <th>Company</th>
                <td>{{ $compName }}</td>
            </tr>
            <tr>
                <th>S/O, W/O, D/O</th>
                <td>{{ $relName }}</td>
                <th>Address</th>
                <td>{{ $address }}</td>
            </tr>
        </table>
    @endif

    <div class="notice-content">
        {!! $notice->content !!}
    </div>

  <!-- 🔥 NEW PROFESSIONAL REPLIES UI FOR PDF / VIEW 🔥 -->
    @if ($notice->requires_reply == 1 && $notice->replies->count() > 0)
        <div style="margin-top: 35px; border-top: 2px solid #e2e8f0; padding-top: 20px;">
            <h4 style="color: #1A365D; margin-bottom: 15px; font-size: 15px; font-weight: bold;">
                ACKNOWLEDGMENTS / REPLIES ({{ $notice->replies->count() }})
            </h4>
            
            @foreach($notice->replies as $reply)
                <!-- Individual Reply Card -->
                <div style="margin-bottom: 12px; padding: 12px; border: 1px solid #cbd5e1; border-left: 4px solid #0d6efd; background-color: #f8fafc; border-radius: 4px;">
                    
                    <!-- Header of Reply Card (Using borderless table for perfect mPDF alignment) -->
                    <table style="width: 100%; border-collapse: collapse; border: none; margin-bottom: 5px;">
                        <tr>
                            <td style="border: none; padding: 0; text-align: left; width: 70%; background: transparent;">
                                <strong style="font-size: 13.5px; color: #1e293b;">{{ $reply->sender_name }}</strong> 
                                <span style="font-size: 10px; color: #64748b; text-transform: uppercase; margin-left: 5px;">({{ $reply->sender_type }})</span>
                            </td>
                            <td style="border: none; padding: 0; text-align: right; width: 30%; font-size: 11px; color: #64748b; background: transparent;">
                                {{ \Carbon\Carbon::parse($reply->created_at)->format('d M Y, h:i A') }}
                            </td>
                        </tr>
                    </table>

                    <!-- Body of Reply Card -->
                    <div style="font-size: 13.5px; color: #334155; line-height: 1.5; text-align: justify; margin-top: 4px;">
                        {{ $reply->reply_text }}
                    </div>
                </div>
            @endforeach
        </div>
    @endif

</body>
</html>

