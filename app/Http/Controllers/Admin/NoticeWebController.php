<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notice;
use App\Models\Company;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NoticeWebController extends Controller
{
    public function printNotice(Request $request, $id)
    {
      // 🔥 FIX: Added 'replies' relation here
        $notice = Notice::with('replies')->findOrFail($id);

        $company = null;
        if ($request->company_id === 'all' || empty($request->company_id)) {
            $company = Company::find(1);
        } else {
            $company = Company::find($request->company_id);
        }

        $branch = null;
        if ($request->branch_id && $request->branch_id !== 'all') {
            $branch = Branch::find($request->branch_id);
        }

        $entityData = null;
        if ($notice->target_audience === 'other' && $notice->entity_type && $notice->entity_id) {
            $eType = $notice->entity_type;
            $eId = $notice->entity_id;

            if ($eType === 'employee') {
                $entityData = \App\Models\Employee::with(['department', 'branch', 'company'])
                    ->where('member_id', $eId)->orWhere('id', $eId)->first();
            } elseif ($eType === 'member') {
                $entityData = \App\Models\Member::with(['department', 'branch', 'company'])
                    ->where('member_id', $eId)->orWhere('id', $eId)->first();
            } elseif ($eType === 'customer') {
                $entityData = \App\Models\Customer::with(['branch', 'company'])
                    ->where('customer_id', $eId)->orWhere('id', $eId)->first();
            }

            // 🔥 BULLETPROOF FIX: Use Custom Attributes instead of overriding relations
            if ($entityData) {

                // 1. Branch Logic
                if (empty($entityData->branch_id) || !$entityData->branch) {
                    $entityData->custom_branch_name = 'Head Office';
                }

                // 2. Designation Logic
                if (in_array($eType, ['employee', 'member'])) {
                    if (!empty($entityData->designation_id)) {
                        $designationRecord = DB::table('designations')
                            ->where('id', $entityData->designation_id)
                            ->first();

                        if ($designationRecord) {
                            $entityData->custom_designation_name = $designationRecord->designation_name ?? 'N/A';
                        }
                    }
                }
            }
        }

        return view('admin.notices.print', compact('notice', 'company', 'branch', 'entityData'));
    }

   // 🔥 100% PERFECT PDF DOWNLOAD FUNCTION (WITH mPDF HINDI SUPPORT) 🔥
    public function downloadPdf(Request $request, $id)
    {
        $notice = \App\Models\Notice::with('replies')->findOrFail($id);

        $company = null;
        if ($request->company_id === 'all' || empty($request->company_id)) {
            $company = \App\Models\Company::find(1);
        } else {
            $company = \App\Models\Company::find($request->company_id);
        }

        $branch = null;
        if ($request->branch_id && $request->branch_id !== 'all') {
            $branch = \App\Models\Branch::find($request->branch_id);
        }

        $entityData = null;
        if ($notice->target_audience === 'other' && $notice->entity_type && $notice->entity_id) {
            $eType = $notice->entity_type;
            $eId = $notice->entity_id;

            if ($eType === 'employee') {
                $entityData = \App\Models\Employee::with(['department', 'branch', 'company'])
                    ->where('member_id', $eId)->orWhere('id', $eId)->first();
            } elseif ($eType === 'member') {
                $entityData = \App\Models\Member::with(['department', 'branch', 'company'])
                    ->where('member_id', $eId)->orWhere('id', $eId)->first();
            } elseif ($eType === 'customer') {
                $entityData = \App\Models\Customer::with(['branch', 'company'])
                    ->where('customer_id', $eId)->orWhere('id', $eId)->first();
            }

            if ($entityData) {
                if (empty($entityData->branch_id) || !$entityData->branch) {
                    $entityData->custom_branch_name = 'Head Office';
                }
                if (in_array($eType, ['employee', 'member'])) {
                    if (!empty($entityData->designation_id)) {
                        $designationRecord = \Illuminate\Support\Facades\DB::table('designations')->where('id', $entityData->designation_id)->first();
                        if ($designationRecord) {
                            $entityData->custom_designation_name = $designationRecord->designation_name ?? 'N/A';
                        }
                    }
                }
            }
        }

    $is_pdf = true;
        // HTML render karwa liya
        $html = view('admin.notices.print', compact('notice', 'company', 'branch', 'entityData', 'is_pdf'))->render();

        // 1. Setup Temp Directory
        $mpdfTempDir = storage_path('app/mpdf');
        if (!file_exists($mpdfTempDir)) {
            mkdir($mpdfTempDir, 0777, true);
        }

        // 🔥 2. mPDF Setup with Inbuilt 'freeserif' Font 🔥
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_top' => 10,
            'margin_bottom' => 10,
            'margin_left' => 10,
            'margin_right' => 10,
            'tempDir' => $mpdfTempDir,
            'autoScriptToLang' => true, // Hindi support on
            'autoLangToFont' => true,   // Auto font select on
            'default_font' => 'freeserif' // mPDF ka apna default hindi supported font
        ]);

        // 🔥 mPDF Native Watermark 🔥
        if ($company && !empty($company->company_logo)) {
            $logoPath = public_path($company->company_logo);
            if (file_exists($logoPath)) {
                $mpdf->SetWatermarkImage($logoPath, 0.08, '80', 'F'); 
                $mpdf->showWatermarkImage = true;
            }
        }

        $mpdf->WriteHTML($html);
        $fileName = 'Notice_' . ($notice->notice_ref_no ?? $notice->id) . '.pdf';
        
        return response($mpdf->Output($fileName, 'D'))
                ->header('Content-Type', 'application/pdf');
    }
}
