<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\WelcomeLetterTemplate;
use App\Models\Employee;
use App\Models\Member;
use App\Models\Customer;
use App\Models\SuperAdmin;
use App\Models\Director;
use App\Models\User;

class WelcomeLetterAdminController extends Controller
{
    // 1. Fetch List for Datalist/Dropdown (For Specific Templates)
    public function getEntities(Request $request)
    {
        $type = $request->query('type'); // employee, member, customer, ceo, director, admin
        $data = [];

        if ($type === 'employee') {
            $data = Employee::select('member_id', 'full_name')->get()->map(function ($item) {
                return ['id' => $item->member_id, 'name' => $item->full_name];
            });
        } elseif ($type === 'member') {
            $data = Member::select('member_id', 'full_name')->get()->map(function ($item) {
                return ['id' => $item->member_id, 'name' => $item->full_name];
            });
        } elseif ($type === 'customer') {
            $data = Customer::select('customer_id', 'customer_name')->get()->map(function ($item) {
                return ['id' => $item->customer_id, 'name' => $item->customer_name];
            });
        } elseif ($type === 'ceo') {
            $data = SuperAdmin::select('id', 'ceo_id', 'name')->get()->map(function ($item) {
                return ['id' => $item->ceo_id ?? $item->id, 'name' => $item->name];
            });
        } elseif ($type === 'director') {
            $data = Director::select('id', 'director_id', 'name')->get()->map(function ($item) {
                return ['id' => $item->director_id ?? $item->id, 'name' => $item->name];
            });
        } elseif ($type === 'admin') {
            $data = User::whereIn('role', ['admin', 'superadmin', 'super_admin'])
                ->select('id', 'name')
                ->get()
                ->map(function ($item) {
                    return ['id' => (string) $item->id, 'name' => $item->name];
                });
        }

        return response()->json(['success' => true, 'data' => $data]);
    }

    // 2. Fetch Template for Admin Edit Form
    public function getTemplate(Request $request)
    {
        $letterType = $request->query('type', 'employee');
        $entityType = $request->query('entity_type');
        $entityId   = $request->query('entity_id');

        $query = WelcomeLetterTemplate::where('letter_type', $letterType);
        if ($letterType === 'other') {
            $query->where('entity_type', $entityType)->where('entity_id', $entityId);
        } else {
            $query->whereNull('entity_id');
        }
        $template = $query->first();

        // Fallback to Common Template if Specific not found
        if (!$template && $letterType === 'other' && $entityType) {
            $template = WelcomeLetterTemplate::where('letter_type', $entityType)
                ->whereNull('entity_id')
                ->first();
        }

        if ($template && !empty(trim($template->content))) {
            $content = $template->content;
        } else {
            $targetType = ($letterType === 'other') ? $entityType : $letterType;
            $content = match ($targetType) {
                'member'   => $this->getDefaultMemberTemplate(),
                'customer' => $this->getDefaultCustomerTemplate(),
                'ceo'      => $this->getDefaultCeoTemplate(),
                'director' => $this->getDefaultDirectorTemplate(),
                'admin'    => $this->getDefaultAdminTemplate(),
                default    => $this->getDefaultEmployeeTemplate(),
            };
        }

        return response()->json(['success' => true, 'data' => $content]);
    }

    // 3. Save/Update Template
    public function updateTemplate(Request $request)
    {
        $request->validate([
            'content' => 'required',
            'type'    => 'required|in:employee,member,customer,ceo,director,admin,other',
        ]);

        WelcomeLetterTemplate::updateOrCreate(
            [
                'letter_type' => $request->type,
                'entity_type' => $request->type === 'other' ? ($request->entity_type ?? null) : null,
                'entity_id'   => $request->type === 'other' ? ($request->entity_id ?? null) : null,
            ],
            [
                'title'   => ucfirst($request->type) . ' Welcome Letter',
                'content' => $request->content,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Welcome Letter Template updated successfully!'
        ]);
    }

    // --- Purane 3 Default Templates (Employee, Member, Customer) waise hi rakhein ---

    private function getDefaultCeoTemplate()
    {
        return '
        <div style="text-align: right; margin-bottom: 20px;"><strong>Date:</strong> [DATE]</div>
        <div style="text-align: center; margin-bottom: 20px;">
            <h2 style="color: #1A365D; border-bottom: 2px solid #D69E2E; display: inline-block; padding-bottom: 5px;">Executive Welcome Letter (CEO)</h2>
        </div>
        <table style="width: 100%; margin-bottom: 25px; border-collapse: collapse; background-color: #F8FAFC; border-left: 4px solid #1A365D;">
            <tbody>
                <tr><td colspan="2" style="padding: 10px; border-bottom: 1px solid #ddd;"><strong>Executive Identification Details</strong></td></tr>
                <tr>
                    <td style="padding: 10px;"><strong>Name:</strong> [NAME]</td>
                    <td style="padding: 10px;"><strong>CEO ID:</strong> [ID]</td>
                </tr>
                <tr>
                    <td style="padding: 10px;"><strong>Email:</strong> [EMAIL]</td>
                    <td style="padding: 10px;"><strong>Company:</strong> [COMPANY_NAME]</td>
                </tr>
            </tbody>
        </table>
        <p><strong>Dear [NAME],</strong></p>
        <p>Welcome to the executive leadership portal of Amitabh Builders and Developers Pvt. Ltd. Your strategic vision and guidance continue to steer our organization toward excellence.</p>
        <p>With Best Regards,<br><strong>Amitabh Builders and Developers Pvt. Ltd.</strong></p>';
    }

    private function getDefaultDirectorTemplate()
    {
        return '
        <div style="text-align: right; margin-bottom: 20px;"><strong>Date:</strong> [DATE]</div>
        <div style="text-align: center; margin-bottom: 20px;">
            <h2 style="color: #1A365D; border-bottom: 2px solid #D69E2E; display: inline-block; padding-bottom: 5px;">Board Director Welcome Letter</h2>
        </div>
        <table style="width: 100%; margin-bottom: 25px; border-collapse: collapse; background-color: #F8FAFC; border-left: 4px solid #1A365D;">
            <tbody>
                <tr><td colspan="2" style="padding: 10px; border-bottom: 1px solid #ddd;"><strong>Director Details</strong></td></tr>
                <tr>
                    <td style="padding: 10px;"><strong>Name:</strong> [NAME]</td>
                    <td style="padding: 10px;"><strong>Director ID:</strong> [ID]</td>
                </tr>
                <tr>
                    <td style="padding: 10px;"><strong>Email:</strong> [EMAIL]</td>
                    <td style="padding: 10px;"><strong>Company:</strong> [COMPANY_NAME]</td>
                </tr>
            </tbody>
        </table>
        <p><strong>Dear [NAME],</strong></p>
        <p>It is our privilege to welcome you to the Board Portal of Amitabh Builders and Developers Pvt. Ltd. We look forward to your continued leadership and governance.</p>
        <p>With Best Regards,<br><strong>Amitabh Builders and Developers Pvt. Ltd.</strong></p>';
    }

    private function getDefaultAdminTemplate()
    {
        return '
        <div style="text-align: right; margin-bottom: 20px;"><strong>Date:</strong> [DATE]</div>
        <div style="text-align: center; margin-bottom: 20px;">
            <h2 style="color: #1A365D; border-bottom: 2px solid #D69E2E; display: inline-block; padding-bottom: 5px;">Administrator Welcome Letter</h2>
        </div>
        <table style="width: 100%; margin-bottom: 25px; border-collapse: collapse; background-color: #F8FAFC; border-left: 4px solid #1A365D;">
            <tbody>
                <tr><td colspan="2" style="padding: 10px; border-bottom: 1px solid #ddd;"><strong>Admin Details</strong></td></tr>
                <tr>
                    <td style="padding: 10px;"><strong>Name:</strong> [NAME]</td>
                    <td style="padding: 10px;"><strong>Admin ID:</strong> [ID]</td>
                </tr>
                <tr>
                    <td style="padding: 10px;" colspan="2"><strong>Email:</strong> [EMAIL]</td>
                </tr>
            </tbody>
        </table>
        <p><strong>Dear [NAME],</strong></p>
        <p>Welcome to the Administrative Portal of Amitabh Builders and Developers Pvt. Ltd. Your role is vital in maintaining seamless operations and data integrity across all branches.</p>
        <p>With Best Regards,<br><strong>Amitabh Builders and Developers Pvt. Ltd.</strong></p>';
    }
}