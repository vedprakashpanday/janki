<?php

namespace App\Http\Controllers\Api\V1\Employee;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\WelcomeLetterTemplate;

class WelcomeLetterApiController extends Controller
{
    public function getLetter(Request $request)
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $table = $user->getTable();
        $letterType = 'employee';
        $entityId = $user->member_id ?? $user->id;

        // Exact table-based check (Privileged Employee hamesha 'employee' hi rahega)
        if ($table === 'super_admins') {
            $letterType = 'ceo';
            $entityId = $user->ceo_id ?? (string) $user->id;
        } elseif ($table === 'directors') {
            $letterType = 'director';
            $entityId = $user->director_id ?? (string) $user->id;
        } elseif ($table === 'users') {
            $letterType = 'admin';
            $entityId = (string) $user->id;
        } elseif ($table === 'members') {
            $letterType = 'member';
            $entityId = $user->member_id ?? (string) $user->id;
        } elseif ($table === 'customers') {
            $letterType = 'customer';
            $entityId = $user->customer_id ?? (string) $user->id;
        } else {
            // 'adm_regist' or 'employees'
            $letterType = 'employee';
            $entityId = $user->member_id ?? (string) $user->id;
        }

        // 1. Specific person template check
        $template = WelcomeLetterTemplate::where('letter_type', 'other')
            ->where('entity_type', $letterType)
            ->where('entity_id', $entityId)
            ->first();

        // 2. Fallback to common template of that category
        if (!$template) {
            $template = WelcomeLetterTemplate::where('letter_type', $letterType)
                ->whereNull('entity_id')
                ->first();
        }

        if (!$template || empty(trim($template->content))) {
            return response()->json([
                'success' => false,
                'message' => 'Welcome letter template is not configured yet for ' . ucfirst($letterType) . '.'
            ]);
        }

        // Safe direct DB lookups (relations na hone par bhi 100% kaam karega)
        $companyName = $this->resolveName(
            $user->company ?? null,
            ['company_name', 'name'],
            'companies',
            $user->company_id ?? null
        ) ?: 'Amitabh Builders and Developers Pvt. Ltd.';

        $branchName = $this->resolveName(
            $user->branch ?? null,
            ['branch_name', 'name'],
            'branches',
            $user->branch_id ?? null
        );

        $departmentName = $this->resolveName(
            $user->department ?? null,
            ['department_name', 'name'],
            'departments',
            $user->department_id ?? null
        );

        $designationTable = ($letterType === 'member') ? 'member_designations' : 'designations';
        $designationName = $this->resolveName(
            $user->designation_rel ?? (is_object($user->designation ?? null) ? $user->designation : null),
            ['designation_name', 'name', 'title'],
            $designationTable,
            $user->designation_id ?? null
        );

        // Agar designation_id se nahi mila to table ka direct `designation` string column uthao
        if (empty($designationName) && is_string($user->designation ?? null)) {
            $designationName = $user->designation;
        }

        // Exact address resolution per table schema
        $address = '';
        $pincode = '';

        if ($letterType === 'ceo' || $letterType === 'director') {
            $address = $this->formatStructuredAddress($user, 'comm_');
            if (empty($address)) {
                $address = $this->formatStructuredAddress($user, 'corr_');
            }
            $pincode = !empty($user->comm_pincode) ? ' - ' . $user->comm_pincode : '';
        } elseif ($letterType === 'employee') {
            $address = $user->communication_address ?? $user->correspondence_address ?? '';
            $pincode = !empty($user->pin_code) ? ' - ' . $user->pin_code : '';
        } elseif ($letterType === 'member') {
            $address = $user->communication_address ?? $user->correspondence_address ?? $user->address ?? '';
            $pincode = !empty($user->pincode) ? ' - ' . $user->pincode : '';
        } elseif ($letterType === 'customer') {
            $address = $user->communication_address ?? $user->correspondence_address ?? $user->address ?? '';
            $pincode = !empty($user->pincode) ? ' - ' . $user->pincode : '';
        }

        // Full Name exact mapping
        $fullName = match ($letterType) {
            'member'   => $user->member_name ?? $user->full_name ?? 'Member',
            'customer' => $user->customer_name ?? $user->full_name ?? 'Customer',
            'admin'    => $user->name ?? $user->full_name ?? 'Admin',
            default    => $user->full_name ?? $user->name ?? 'User',
        };

        $replacements = [
            '[DATE]'          => now()->format('d-m-Y'),
            '[COMPANY_NAME]'  => $companyName,
            '[BRANCH_NAME]'   => $branchName ?: 'Head Office',
            '[DEPARTMENT]'    => $departmentName ?: 'N/A',
            '[DESIGNATION]'   => $designationName ?: ucfirst($letterType),
            '[NAME]'          => $fullName,
            '[ID]'            => $entityId,
            '[EMAIL]'         => $user->email ?? ($user->customer_email ?? 'N/A'),
            '[ADDRESS]'       => $address,
            '[PINCODE]'       => $pincode,
            // Specific tags
            '[EMPLOYEE_NAME]' => $fullName,
            '[EMP_ID]'        => $entityId,
            '[MEMBER_NAME]'   => $fullName,
            '[MEMBER_ID]'     => $entityId,
            '[SPONSOR_ID]'    => $user->sponsor_id ?? 'N/A',
            '[CUSTOMER_NAME]' => $fullName,
            '[CUSTOMER_ID]'   => $entityId,
            '[FATHER_NAME]'   => $user->father_name ?? 'N/A',
        ];

        $finalHtml = str_replace(array_keys($replacements), array_values($replacements), $template->content);

        return response()->json([
            'success' => true,
            'data'    => $finalHtml
        ]);
    }

    private function formatStructuredAddress($user, string $prefix = 'comm_'): string
    {
        $parts = [
            'Ward No/House No' => $user->{$prefix . 'ward_house_no'} ?? null,
            'Mohalla/Village'  => $user->{$prefix . 'mohalla_village'} ?? null,
            'Panchayat'        => $user->{$prefix . 'panchayat'} ?? null,
            'Post Office'      => $user->{$prefix . 'post_office'} ?? null,
            'Police Station'   => $user->{$prefix . 'police_station'} ?? null,
            'Block/Circle'     => $user->{$prefix . 'block_circle'} ?? null,
            'District'         => $user->{$prefix . 'district'} ?? null,
            'State'            => $user->{$prefix . 'state'} ?? null,
            'Landmark'         => $user->{$prefix . 'landmark'} ?? null,
        ];

        $formatted = [];
        foreach ($parts as $label => $value) {
            if (!empty(trim((string) $value))) {
                $formatted[] = $label . ' :- ' . trim((string) $value);
            }
        }

        return implode(', ', $formatted);
    }

    private function resolveName($relation, array $columns, string $table, $id): string
    {
        if ($relation && is_object($relation)) {
            foreach ($columns as $col) {
                if (!empty($relation->{$col})) {
                    return (string) $relation->{$col};
                }
            }
        }

        if (!empty($id)) {
            try {
                $row = DB::table($table)->where('id', $id)->first();
                if ($row) {
                    foreach ($columns as $col) {
                        if (!empty($row->{$col})) {
                            return (string) $row->{$col};
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Silent fallback
            }
        }

        return '';
    }
}