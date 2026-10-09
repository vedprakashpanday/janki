<?php

namespace App\Http\Controllers\Api\V1\Employee;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Notice;
use App\Models\NoticeReply;
use App\Models\Company;
use Carbon\Carbon;

class NoticeApiController extends Controller
{
   // 1. Fetch Notice List for Logged-In User
    public function index(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context) return response()->json(['success' => false], 401);
        
        $user = auth()->user();

        $audienceType = '';
        if ($context->is_employee) $audienceType = 'employee';
        elseif ($context->is_member) $audienceType = 'member';
        elseif ($context->is_customer) $audienceType = 'customer';

        $profileId = $context->profile_id;
        // 🔥 FIX 1: Numeric ID ke sath Smart ID (EMP001, etc.) bhi map kar li
        $memberIdString = $user->member_id ?? $user->customer_id ?? $user->director_id ?? $user->ceo_id ?? $profileId;

        $userCompanyId = $context->company_id;
        $userBranchId = $context->branch_id;
        $userDeptId = $context->department_id;

        $notices = Notice::where('status', 'active')
            ->where(function ($query) use ($userCompanyId) {
                // Lock to User's Company or Global Notices
                $query->where('target_company_id', $userCompanyId)
                    ->orWhere('company_id', $userCompanyId) // Fail-safe
                    ->orWhereNull('target_company_id')
                    ->orWhere('target_company_id', 0)
                    ->orWhere('target_company_id', '');
            })
            ->where(function ($query) use ($userBranchId, $userDeptId, $audienceType, $profileId, $memberIdString) {

                // 1. HIERARCHY MATCHING (Branch & Dept)
                $query->where(function ($hq) use ($userBranchId, $userDeptId) {
                    $hq->where(function ($bq) use ($userBranchId) {
                        $bq->whereNull('target_branch_id')
                            ->orWhere('target_branch_id', $userBranchId)
                            ->orWhere('target_branch_id', 0)
                            ->orWhere('target_branch_id', '');
                    });
                    $hq->where(function ($dq) use ($userDeptId) {
                        $dq->whereNull('target_department_id')
                            ->orWhere('target_department_id', $userDeptId)
                            ->orWhere('target_department_id', 0)
                            ->orWhere('target_department_id', '');
                    });
                });

                // 2. AUDIENCE MATCHING (STRICT SEPARATION)
                $query->where(function ($aq) use ($audienceType, $profileId, $memberIdString) {

                    // CASE A: Strictly for this Specific Individual (Covers 'other' and 'individual')
                    $aq->where(function ($sq) use ($audienceType, $profileId, $memberIdString) {
                        // 🔥 FIX 2: 'other' aur 'individual' dono ko recognize karega
                        $sq->whereIn('target_audience', ['other', 'individual'])
                            ->where('entity_type', $audienceType)
                            ->where(function($idQuery) use ($profileId, $memberIdString) {
                                // Numeric PK ya Smart ID dono ko match karega
                                $idQuery->where('entity_id', $profileId)
                                        ->orWhere('entity_id', $memberIdString);
                            });
                    });

                    // CASE B: For General Groups
                    $aq->orWhere(function ($gq) use ($audienceType) {

                        // IRON-CLAD RULE: specific target wale leak nahi hone chahiye
                        $gq->whereNotIn('target_audience', ['other', 'individual']);

                        $gq->where(function ($subGq) use ($audienceType) {
                            // Explicit Audience Match (e.g., Only Employees)
                            $subGq->where('target_audience', $audienceType);

                            // Broad Target Categories Logic
                            if (in_array($audienceType, ['employee', 'member'])) {
                                $subGq->orWhereIn('target_audience', ['all', 'all_except_customers', 'all_except_management']);
                            } elseif ($audienceType === 'customer') {
                                $subGq->orWhere('target_audience', 'all');
                            }
                        });
                    });
                });
            })
            ->orderBy('id', 'desc')
            ->get();

        return response()->json(['success' => true, 'data' => $notices]);
    }
   // 2. Fetch Notice Details (with Header & Watermark like Welcome Letter)
    public function show($id)
    {
        $context = $this->getGlobalContext();
        $user = auth()->user();

        $notice = Notice::findOrFail($id);

        $company = $user->company()->first() ?? Company::find($context->company_id ?? 1);
        $branch = $user->branch()->first() ?? null;
        $companyName = $company ? strtoupper($company->company_name) : 'AMITABH BUILDERS & DEVELOPERS PVT. LTD.';

        $headerHtml = view('components.print-header', [
            'company' => $company,
            'branch'  => $branch
        ])->render();

        $logoUrl = ($company && !empty($company->company_logo)) ? asset($company->company_logo) : "https://ui-avatars.com/api/?name=" . urlencode($companyName) . "&color=7F9CF5&background=EBF4FF";

        $watermarkHtml = '
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); opacity: 0.08; z-index: 0; pointer-events: none; text-align: center; width: 100%;">
            <img src="' . $logoUrl . '" style="width: 100%; max-width: 480px; height: auto; margin: 0 auto; filter: grayscale(100%);">
        </div>';

        // ==========================================
        // 🔥 SMART NOTICE BODY FORMATTING
        // ==========================================
        $noticeDate = Carbon::parse($notice->notice_date)->format('d-m-Y');
        $noticeBody = '';

        // Check if content already has 'Ref No' (Meaning it came from Letterhead)
        if (strpos($notice->content, 'Ref No') !== false || strpos($notice->content, 'letterhead-wrapper') !== false) {
            // Sirf Letterhead ka exact format render hoga (No Duplicate Dates)
            $noticeBody .= '<div style="font-size:15px; line-height:1.6; color:#000;">' . $notice->content . '</div>';
        } else {
            // Normal/Manual Notices ke liye default style
            $noticeBody .= '<div style="margin-bottom:20px; text-align:right; font-size:15px;"><strong>Date:</strong> ' . $noticeDate . '</div>';
            $noticeBody .= '<div style="margin-bottom:20px; text-align:center;"><h3 style="color:#1A365D; border-bottom:2px solid #D69E2E; display:inline-block; padding-bottom:5px; font-weight:bold;">' . strtoupper($notice->title) . '</h3></div>';
            $noticeBody .= '<div style="font-size:15px; line-height:1.6;">' . $notice->content . '</div>';
        }

        $finalHtml = $watermarkHtml . $headerHtml . '<div style="position: relative; z-index: 1;" class="mt-4 pt-2 border-top">' . $noticeBody . '</div>';

       // 🔥 Yahan se neeche ka hissa replace karein 🔥
        $hasReplied = false;
        $userReply = null; // Naya variable banaya reply text store karne ke liye

        if ($notice->requires_reply == 1) {
            $userReply = NoticeReply::where('notice_id', $id)
                ->where('sender_id', $context->profile_id)
                ->first();
            
            if ($userReply) {
                $hasReplied = true;
            }
        }

        return response()->json([
            'success'     => true,
            'html'        => $finalHtml,
            'notice'      => $notice,
            'has_replied' => $hasReplied,
            'user_reply'  => $userReply // Ye naya data pass kiya frontend ke liye
        ]);
    }

    // 3. Submit Reply from User
    public function submitReply(Request $request, $id)
    {
        $request->validate(['reply_text' => 'required']);
        $context = $this->getGlobalContext();
        $user = auth()->user();

        $senderName = $user->full_name ?? $user->employee_name ?? $user->member_name ?? $user->customer_name ?? $user->name ?? 'User';

        $senderType = '';
        if ($context->is_employee) $senderType = 'employee';
        elseif ($context->is_member) $senderType = 'member';
        elseif ($context->is_customer) $senderType = 'customer';
        else $senderType = 'admin';

        NoticeReply::create([
            'notice_id'   => $id,
            'sender_type' => $senderType,
            'sender_id'   => $context->profile_id,
            'sender_name' => $senderName,
            'reply_text'  => $request->reply_text,
        ]);

        return response()->json(['success' => true, 'message' => 'Your reply has been submitted to the Admin successfully!']);
    }

    public function getMyAlerts(Request $request)
{
    $user = auth()->user();
    
    // Agar query string mein month aaye toh wo le lo, warna current month le lo (YYYY-MM)
    $yearMonth = $request->query('month', date('Y-m')); 
    
    $notifications = $user->notifications()
        ->where('created_at', 'like', $yearMonth . '%')
        ->orderBy('created_at', 'desc')
        ->get();

    return response()->json([
        'success' => true,
        'data' => $notifications
    ]);
}

// NAYA METHOD: Bulk Delete Notifications
    public function bulkDeleteAlerts(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
        ]);

        $user = auth()->user();

        if ($user) {
            // $user->notifications() use karne se ye automatically sirf
            // usi user ke notifications ko access karega. Dusre ka delete nahi hoga.
            $user->notifications()->whereIn('id', $request->ids)->delete();
            
            return response()->json([
                'success' => true, 
                'message' => 'Selected notifications deleted successfully.'
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
    }

}
