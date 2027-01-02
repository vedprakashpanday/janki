<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeclarationForm;
use App\Models\Customer;
use App\Models\Member;
use App\Models\Designation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeclarationFormApiController extends Controller
{
    

    private function isCompanyScopedAdmin($context): bool
    {
        return $context && !$context->is_god && ($context->is_director || !empty($context->is_company_admin));
    }

    private function isRestrictedStaffOrMember($context): bool
    {
        return $context && !$context->is_god && !$this->isCompanyScopedAdmin($context)
            && ($context->is_employee || $context->is_member);
    }

    private function memberCanEditForm($context, DeclarationForm $form): bool
    {
        if (!$context || !$context->is_member || empty($context->profile_id)) {
            return false;
        }
        // Member sirf pending forms ko edit/complete kar sakta hai (jab tak approve na ho)
        if (strtolower((string) $form->status) !== 'pending') {
            return false;
        }

        $myId = (string) $context->profile_id;
        if ((string) $form->team_head === $myId || (string) $form->created_by === $myId) {
            return true;
        }
        if ($form->customer && (string) $form->customer->team_head === $myId) {
            return true;
        }

        // Agar logged-in member is form ke creator ya assigned members ka upline hai (e.g. Team Head / Senior)
        $downlineIds = [];
        $this->getAllDownlineIds($myId, $downlineIds);
        if (in_array((string) $form->created_by, $downlineIds, true)) {
            return true;
        }

        foreach ($form->declaration_rows as $r) {
            $rowMem = (string) ($r['member_id'] ?? '');
            if ($rowMem !== '' && in_array($rowMem, $downlineIds, true)) {
                return true;
            }
        }

        return false;
    }

    private function checkPermission(string $action, ?DeclarationForm $form = null): bool
    {
        $user = auth()->user();
        if (!$user) return false;

        $context = $this->getGlobalContext();
        if ($context && ($context->is_god || $this->hasModuleAdminPower($context, 'declaration_form') || $this->hasModuleAdminPower($context, 'declaration_dir'))) {
            return true;
        }

        $livePerms = self::getLiveActivePermissions($user);

        if ($action === 'add') {
            return in_array('declaration_form_add_direct', $livePerms)
                || in_array('declaration_form_add_request', $livePerms)
                || in_array('declaration_dir_add_direct', $livePerms)
                || in_array('declaration_dir_add_request', $livePerms)
                || ($context && $context->is_member);
        }

        if ($action === 'edit' && $form && $context && $context->is_member && $this->memberCanEditForm($context, $form)) {
            return true;
        }

        return in_array("declaration_form_{$action}", $livePerms)
            || in_array("declaration_dir_{$action}", $livePerms);
    }

    /**
     * Module-Aware Init Context (Route me 'declaration-forms' hone se Privileged Employee accurately detect hota hai)
     */
    public function getInitContext()
    {
        $context = $this->getGlobalContext();
        if (!$context) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        $isCompanyAdmin   = $this->isCompanyScopedAdmin($context);
        $isRestricted     = $this->isRestrictedStaffOrMember($context);
        $allowedCompIds   = $this->getAllowedCompanyIds($context);

        $compQuery = \App\Models\Company::where('status', 'active')->orderBy('company_name', 'asc');
        if (!$context->is_god && !$context->can_select_all_companies) {
            if (!empty($allowedCompIds)) {
                $compQuery->whereIn('id', $allowedCompIds);
            } elseif (!empty($context->company_id)) {
                $compQuery->where('id', $context->company_id);
            } else {
                $compQuery->whereRaw('1 = 0');
            }
        }
        $companies = $compQuery->get(['id', 'company_name', 'company_code']);

        $lockCompany  = !$context->is_god && !$context->can_select_all_companies && ($isRestricted || $companies->count() <= 1);
        $lockBranch   = $isRestricted; // Normal Employee & Member: apni branch locked; Admin/CEO/Director/Privileged: selectable
        $lockTeamHead = $isRestricted; // Normal Employee & Member: Customer select par Team Head auto-fill & readonly

        $loggedInPosition = $context->is_member
            ? min(12, $this->getLoggedInMemberPosition($context))
            : 12;

        // Member ke liye default immediate upline Team Head (Pos >= 12)
        $defaultTeamHead = null;
        if ($context->is_member && !empty($context->profile_id)) {
            $uplineIds = $this->getUplineChainIds((string) $context->profile_id);
            if (!empty($uplineIds)) {
                $uplineTHs = Member::query()
                    ->leftJoin('designations', 'members.designation_id', '=', 'designations.id')
                    ->where('members.status', 'active')
                    ->whereIn('members.member_id', $uplineIds)
                    ->where('designations.position', '>=', 12)
                    ->get(['members.member_id', 'members.member_name', DB::raw('COALESCE(designations.position, 0) as position')])
                    ->keyBy('member_id');

                foreach ($uplineIds as $uid) {
                    if ($uplineTHs->has($uid)) {
                        $defaultTeamHead = $uplineTHs->get($uid);
                        break;
                    }
                }
            }
        }

        $branchName = !empty($context->branch_id)
            ? (\App\Models\Branch::where('id', $context->branch_id)->value('branch_name') ?: 'Head Office')
            : 'Head Office';

        return response()->json([
            'status'                   => 'success',
            'is_god'                   => (bool) $context->is_god,
            'is_ceo'                   => (bool) ($context->is_ceo ?? false),
            'is_director'              => (bool) $context->is_director,
            'is_company_admin'         => (bool) $isCompanyAdmin,
            'is_privileged'            => (bool) ($context->is_privileged ?? false),
            'is_employee'              => (bool) $context->is_employee,
            'is_member'                => (bool) $context->is_member,
            'can_select_all_companies' => (bool) ($context->can_select_all_companies ?? false),
            'company_scope'            => $context->company_scope ?? 'self',
            'allowed_company_ids'      => $allowedCompIds,
            'company_id'               => $context->company_id,
            'branch_id'                => $context->branch_id,
            'branch_name'              => $branchName,
            'profile_id'               => $context->profile_id,
            'name'                     => $context->name,
            'role_level'               => $context->role_level,
            'permissions'              => $context->permissions ?? [],
            'companies'                => $companies,
            'lock_company'             => $lockCompany,
            'lock_branch'              => $lockBranch,
            'lock_team_head'           => $lockTeamHead,
            'logged_in_position'       => $loggedInPosition,
            'default_team_head'        => $defaultTeamHead,
        ]);
    }

    /**
     * Shared Query Builder for Today (index) & All-Time (directory)
     */
    private function buildScopedQuery(Request $request, bool $todayOnly = false)
    {
        $context = $this->getGlobalContext();

        $query = DeclarationForm::with([
            'company:id,company_name,company_code',
            'branch:id,branch_name',
            'customer:id,customer_name,customer_id,customer_code,company_id,branch_id,team_head',
            'managingDirector:id,full_name,ceo_id',
            'teamHeadMember:id,member_id,member_name',
        ]);

        if ($todayOnly) {
            $query->whereDate('created_at', now()->toDateString());
        }

        if (!$context->is_god) {
            if ($context->is_member) {
                $profileId = (string) $context->profile_id;
                $wildcardId = str_replace('/', '%', $profileId);
                $downlineIds = [];
                $this->getAllDownlineIds($profileId, $downlineIds);
                $allAllowedMembers = array_unique(array_merge([$profileId], $downlineIds));

                $query->where(function ($q) use ($profileId, $wildcardId, $allAllowedMembers) {
                    $q->whereIn('created_by', $allAllowedMembers)
                        ->orWhere('team_head', $profileId)
                        ->orWhere('declaration_form', 'LIKE', '%' . $wildcardId . '%')
                        ->orWhereHas('customer', function ($cq) use ($profileId, $allAllowedMembers) {
                            $cq->where('team_head', $profileId)
                                ->orWhereIn('created_by', $allAllowedMembers)
                                ->orWhereIn('member_id', $allAllowedMembers);
                        });
                });
            } elseif ($this->isCompanyScopedAdmin($context)) {
                $allowedIds = $this->getAllowedCompanyIds($context);
                $query->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
            } elseif ($context->is_employee) {
                $query->where('created_by', (string) $context->profile_id);
                if (!empty($context->company_id)) {
                    $query->where('company_id', $context->company_id);
                }
            }
        }

        return $query;
    }

    private function getAllDownlineIds($sponsorId, &$allIds = [])
    {
        $children = Member::where('sponsor_id', $sponsorId)->pluck('member_id')->toArray();
        foreach ($children as $childId) {
            if (!in_array($childId, $allIds)) {
                $allIds[] = $childId;
                $this->getAllDownlineIds($childId, $allIds);
            }
        }
        return $allIds;
    }

    private function getLoggedInMemberPosition($context): int
    {
        if (!$context || !$context->is_member || empty($context->profile_id)) {
            return 12;
        }
        $member = Member::where('member_id', $context->profile_id)->first();
        if ($member && !empty($member->designation_id)) {
            $desig = Designation::find($member->designation_id);
            if ($desig && !empty($desig->position)) {
                return (int) $desig->position;
            }
        }
        return 12;
    }


   private function calculateRangeCommission($allDesigs, $fromId, $toId, string $type): array
    {
        $fromObj = $fromId ? $allDesigs->get($fromId) : null;
        $toObj   = $toId ? $allDesigs->get($toId) : null;

        $plotSum = 0;
        $constSum = 0;

        if ($fromObj && $toObj) {
            if ((int) $fromObj->id === (int) $toObj->id) {
                if (in_array($type, ['plot', 'both'])) {
                    $plotSum = round((float) ($fromObj->plot_commission ?? 0), 2);
                }
                if (in_array($type, ['construction', 'both'])) {
                    $constSum = round((float) ($fromObj->construction_commission ?? 0), 2);
                }
            } else {
                $minPos = min((int) $fromObj->position, (int) $toObj->position);
                $maxPos = max((int) $fromObj->position, (int) $toObj->position);

                $rangeDesigs = $allDesigs->filter(function ($d) use ($fromObj, $minPos, $maxPos) {
                    $p = (int) $d->position;
                    return $d->department_id == $fromObj->department_id
                        && $p >= $minPos
                        && $p <= $maxPos;
                })->unique('position');

                if (in_array($type, ['plot', 'both'])) {
                    $plotSum = round((float) $rangeDesigs->sum('plot_commission'), 2);
                }
                if (in_array($type, ['construction', 'both'])) {
                    $constSum = round((float) $rangeDesigs->sum('construction_commission'), 2);
                }
            }
        }

        return [
            'plot'         => $plotSum,
            'construction' => $constSum,
        ];
    }

    private function formatCommissionRows(array $rawRows): array
    {
        $allDesigs = Designation::where('status', 'active')->get()->keyBy('id');

        $formatted = [];
        foreach ($rawRows as $row) {
            $rawMemberId       = trim((string) ($row['member_id'] ?? ''));
            $isDirectSacrifice = ($rawMemberId === '' || strtoupper($rawMemberId) === 'DIRECT');
            $memberId          = $isDirectSacrifice ? '' : $rawMemberId;

            $fromId = $row['designation_from'] ?? null;
            $toId   = $row['designation_to'] ?? null;
            $type   = strtolower($row['discount_type'] ?? 'both');

            $hasSacrifice = $isDirectSacrifice || filter_var($row['cadre_sacrifice'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $sacFromId    = $hasSacrifice
                ? (($row['sacrifice_from'] ?? null) ?: ($isDirectSacrifice ? $fromId : null))
                : null;
            $sacToId      = $hasSacrifice
                ? (($row['sacrifice_to'] ?? null) ?: ($isDirectSacrifice ? ($toId ?: $sacFromId) : $sacFromId))
                : null;
            $sacAmount    = ($hasSacrifice && isset($row['cadre_discount_amount']) && $row['cadre_discount_amount'] !== '')
                ? round((float) $row['cadre_discount_amount'], 2)
                : 0;

            if ($hasSacrifice && (empty($sacFromId) || empty($sacToId))) {
                $hasSacrifice = false;
                $sacFromId    = null;
                $sacToId      = null;
                $sacAmount    = 0;
            }

            // Bina member wali row par kisi ko commission nahi milega — poora slot direct sacrifice hai
            $commission = $isDirectSacrifice
                ? ['plot' => 0, 'construction' => 0]
                : $this->calculateRangeCommission($allDesigs, $fromId, $toId, $type);

            $formatted[] = [
                'member_id'             => $memberId,
                'is_direct_sacrifice'   => $isDirectSacrifice,
                'designation_from'      => $fromId,
                'designation_to'        => $toId,
                'discount_type'         => $type,
                'commission'            => $commission,
                'cadre_sacrifice'       => $hasSacrifice,
                'sacrifice_from'        => $sacFromId,
                'sacrifice_to'          => $sacToId,
                'cadre_discount_amount' => $sacAmount,
            ];
        }

        return $formatted;
    }

    private function extractCadreDiscountsAndTotal(array $formattedRows): array
    {
        $allDesigs   = Designation::where('status', 'active')->get()->keyBy('id');
        $entries     = [];
        $totalAmount = 0;

        foreach ($formattedRows as $r) {
            if (empty($r['cadre_sacrifice']) || empty($r['sacrifice_from']) || empty($r['sacrifice_to'])) {
                continue;
            }

            $type = strtolower($r['discount_type'] ?? 'both');
            $disc = $this->calculateRangeCommission($allDesigs, $r['sacrifice_from'], $r['sacrifice_to'], $type);
            $amt  = round((float) ($r['cadre_discount_amount'] ?? 0), 2);
            $totalAmount += $amt;

            $entries[] = [
                'member_id'           => $r['member_id'] ?? '',
                'from_designation_id' => $r['sacrifice_from'],
                'to_designation_id'   => $r['sacrifice_to'],
                'discount_type'       => $type,
                'discount_amount'     => $amt,
                'discount'            => $disc,
            ];
        }

        return [
            'entries'      => $entries,
            'total_amount' => round($totalAmount, 2),
        ];
    }

    private function syncCadreDiscountToBookings(DeclarationForm $form, array $cadreEntries, float $totalAmount): void
    {
        if (empty($form->customer_id)) {
            return;
        }

        $bookingQuery = \App\Models\Booking::where('customer_id', $form->customer_id)
            ->where('status', '!=', 'cancelled');

       $booking = (clone $bookingQuery)->where('declaration_form_id', $form->id)->latest('id')->first();

        if (!$booking && !empty($form->pb_no)) {
            $booking = (clone $bookingQuery)->where('passbook_no', $form->pb_no)->latest('id')->first();
        }
        if (!$booking && empty($form->pb_no)) {
            $booking = (clone $bookingQuery)
                ->whereNull('declaration_form_id')
                ->where(function ($q) {
                    $q->whereNull('passbook_no')->orWhere('passbook_no', '');
                })
                ->latest('id')
                ->first();
        }

        if (!$booking) {
            return;
        }

        if ((int) $booking->declaration_form_id !== (int) $form->id || $booking->declaration_token !== $form->token_no) {
            $booking->update([
                'declaration_form_id' => $form->id,
                'declaration_token'   => $form->token_no,
            ]);
        }

        // Atomic sync: bookings (net_payable, cadre_discount_amount), booking_cadre_discounts, booking_units, booking_emis + paid receipts
        app(\App\Services\BookingCadreSyncService::class)
            ->syncBookingFromDeclaration($booking, $form, $cadreEntries);
    }
    private function handleListing(Request $request, bool $todayOnly)
    {
        $context = $this->getGlobalContext();
        $baseQuery = $this->buildScopedQuery($request, $todayOnly);
        $totalData = (clone $baseQuery)->count();

        // Search Filter
        if ($request->has('search') && $request->input('search.value')) {
            $search = $request->input('search.value');
            $baseQuery->where(function ($q) use ($search) {
                $q->where('token_no', 'LIKE', "%{$search}%")
                    ->orWhere('pb_no', 'LIKE', "%{$search}%")
                    ->orWhere('created_by', 'LIKE', "%{$search}%")
                    ->orWhere('status', 'LIKE', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('customer_name', 'LIKE', "%{$search}%")
                            ->orWhere('customer_code', 'LIKE', "%{$search}%")
                            ->orWhere('customer_id', 'LIKE', "%{$search}%");
                    });
            });
        }

        $totalFiltered = (clone $baseQuery)->count();

        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 10);
        if ($length != -1) {
            $baseQuery->offset($start)->limit($length);
        }

        $records = $baseQuery->orderBy('id', 'desc')->get();
        $records->transform(function ($rec) {
            $rec->can_edit_row = $this->checkPermission('edit', $rec);
            return $rec;
        });

        return response()->json([
            'draw'               => intval($request->input('draw', 0)),
            'recordsTotal'       => $totalData,
            'recordsFiltered'    => $totalFiltered,
            'data'               => $records,
            'permissions'        => $context->permissions ?? [],
            'is_god'             => $context->is_god ?? false,
            'is_member'          => $context->is_member ?? false,
            'profile_id'         => $context->profile_id ?? null,
            'logged_in_position' => $this->getLoggedInMemberPosition($context),
        ]);
    }

    // 1. Today's Declaration Forms
    public function index(Request $request)
    {
        return $this->handleListing($request, true);
    }

    // 2. All-Time Directory
    public function directory(Request $request)
    {
        return $this->handleListing($request, false);
    }

    // 3. Cascading Customers Dropdown (Company + Branch + Role Scoped)
    public function getCustomers(Request $request)
    {
        $context = $this->getGlobalContext();
        $query = Customer::with('teamHeadMember:id,member_id,member_name')
            ->where('status', 'active');

        // Strict Role-Based Company & Branch Scoping
        if (!$context->is_god) {
            if ($this->isCompanyScopedAdmin($context)) {
                $allowedIds = $this->getAllowedCompanyIds($context);
                $query->whereIn('company_id', !empty($allowedIds) ? $allowedIds : [0]);
            } elseif ($context->is_employee) {
                if (!empty($context->company_id)) {
                    $query->where('company_id', $context->company_id);
                }
                if (!empty($context->branch_id)) {
                    $query->where('branch_id', $context->branch_id);
                } else {
                    $query->whereNull('branch_id');
                }
            } elseif ($context->is_member) {
                if (!empty($context->company_id)) {
                    $query->where('company_id', $context->company_id);
                }
                $memId = (string) $context->profile_id;
                $downlineIds = [];
                $this->getAllDownlineIds($memId, $downlineIds);
                $allAllowedMembers = array_unique(array_merge([$memId], $downlineIds));

                $query->where(function ($q) use ($memId, $allAllowedMembers) {
                    $q->whereIn('member_id', $allAllowedMembers)
                        ->orWhere('team_head', $memId)
                        ->orWhereIn('created_by', $allAllowedMembers);
                });
            }
        }

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }

        if ($request->has('branch_id') && ($context->is_god || $this->isCompanyScopedAdmin($context))) {
            $bId = $request->branch_id;
            if (empty($bId) || $bId === 'null' || $bId === 'HO') {
                $query->whereNull('branch_id');
            } else {
                $query->where('branch_id', $bId);
            }
        }

        $customers = $query->orderBy('customer_name', 'asc')
            ->get(['id', 'customer_name', 'customer_id', 'customer_code', 'team_head', 'member_id'])
            ->map(function ($c) {
                $c->team_head_name = $c->teamHeadMember ? $c->teamHeadMember->member_name : '';
                return $c;
            });

        return response()->json(['status' => 'success', 'data' => $customers]);
    }

    private function getActiveBookingSummaryForCustomer($customerId, ?string $preferredPbNo = null, bool $strictMatch = false, ?int $declarationFormId = null): ?array
    {
        if (empty($customerId)) {
            return null;
        }

        $query = \App\Models\Booking::with(['bookingUnits.propertyUnit', 'emiPlan'])
            ->where('customer_id', $customerId)
            ->where('status', '!=', 'cancelled');

        $booking = null;
        if (!empty($declarationFormId)) {
            $booking = (clone $query)->where('declaration_form_id', $declarationFormId)->latest('id')->first();
        }
        if (!$booking && !empty($preferredPbNo)) {
            $booking = (clone $query)->where('passbook_no', $preferredPbNo)->latest('id')->first();
        } elseif (!$booking && $strictMatch) {
            $booking = (clone $query)
                ->where(function ($q) use ($declarationFormId) {
                    $q->whereNull('declaration_form_id');
                    if (!empty($declarationFormId)) {
                        $q->orWhere('declaration_form_id', $declarationFormId);
                    }
                })
                ->where(function ($q) {
                    $q->whereNull('passbook_no')->orWhere('passbook_no', '');
                })
                ->latest('id')
                ->first();
        }

        if (!$booking && !$strictMatch) {
            $booking = $query->latest('id')->first();
        }
        if (!$booking) {
            return null;
        }

        $syncService = app(\App\Services\BookingCadreSyncService::class);
        $pre         = $syncService->computeBookingPreCadreSummary($booking);
        $hasEmi      = \App\Models\BookingEmi::where('booking_id', $booking->id)->exists()
            || !empty($booking->emi_plan_id)
            || (int) ($booking->custom_emi_months ?? 0) > 0;

        return [
            'booking_id'           => (int) $booking->id,
            'booking_number'       => $booking->booking_number,
            'passbook_no'          => $booking->passbook_no ?: null,
            'base_amount'          => $pre['base_amount'],
            'booking_own_discount' => $pre['booking_own_discount'],
            'pre_cadre_net'        => $pre['pre_cadre_net'],
            'current_net_payable'  => round((float) ($booking->net_payable ?? 0), 2),
            'total_paid_principal' => $pre['total_paid_principal'],
            'has_emi'              => $hasEmi,
            'status'               => $booking->status,
        ];
    }

    // 4. Customer ke Active Passbooks (Cancelled Bookings & Already-Declared Passbooks Exclude)
    public function getCustomerPassbook(Request $request, $customerId)
    {
        $excludeFormId = (int) $request->query('exclude_form_id', 0);

        // 1. Cancelled bookings & unke passbook numbers collect karke exclude karein
        $cancelledBookings = DB::table('bookings')
            ->where('customer_id', $customerId)
            ->where('status', 'cancelled')
            ->get(['id', 'passbook_no']);

        $cancelledBookingIds = $cancelledBookings->pluck('id')->map(fn($id) => (int) $id)->all();
        $cancelledPbs        = $cancelledBookings->pluck('passbook_no')
            ->map(fn($v) => trim((string) $v))
            ->filter()
            ->unique()
            ->all();

        // 2. Active Bookings se valid passbooks
        $activeBookings = DB::table('bookings')
            ->where('customer_id', $customerId)
            ->whereNull('deleted_at')
            ->where('status', '!=', 'cancelled')
            ->whereNotNull('passbook_no')
            ->where('passbook_no', '!=', '')
            ->orderByDesc('id')
            ->get(['id', 'passbook_no', 'booking_number', 'status']);

        $validPbMeta = [];
        foreach ($activeBookings as $b) {
            $pb = trim((string) $b->passbook_no);
            if ($pb === '' || in_array($pb, $cancelledPbs, true)) {
                continue;
            }
            if (!isset($validPbMeta[$pb])) {
                $validPbMeta[$pb] = [
                    'passbook_no'    => $pb,
                    'booking_number' => $b->booking_number,
                    'source'         => 'booking',
                ];
            }
        }

        // 3. Direct / Active Receipt Vouchers se valid passbooks (cancelled booking ke receipts exclude)
        $receiptPbs = DB::table('receipt_vouchers')
            ->where('customer_id', $customerId)
            ->whereNull('deleted_at')
            ->where('status', '!=', 'cancelled')
            ->whereNotNull('passbook_no')
            ->where('passbook_no', '!=', '')
            ->when(!empty($cancelledBookingIds), function ($q) use ($cancelledBookingIds) {
                $q->where(function ($sq) use ($cancelledBookingIds) {
                    $sq->whereNull('booking_id')
                        ->orWhereNotIn('booking_id', $cancelledBookingIds);
                });
            })
            ->orderByDesc('id')
            ->pluck('passbook_no');

        foreach ($receiptPbs as $rawPb) {
            $pb = trim((string) $rawPb);
            if ($pb === '' || in_array($pb, $cancelledPbs, true) || isset($validPbMeta[$pb])) {
                continue;
            }
            $validPbMeta[$pb] = [
                'passbook_no'    => $pb,
                'booking_number' => null,
                'source'         => 'receipt',
            ];
        }

        // 4. Jin passbooks ka Declaration Form pehle se bana hai unhe filter out karein
        $usedPbs = DeclarationForm::where('customer_id', $customerId)
            ->whereNull('deleted_at')
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'inactive');
            })
            ->when($excludeFormId > 0, fn($q) => $q->where('id', '!=', $excludeFormId))
            ->whereNotNull('pb_no')
            ->where('pb_no', '!=', '')
            ->pluck('pb_no')
            ->map(fn($v) => trim((string) $v))
            ->unique()
            ->all();

        $availablePassbooks = [];
        foreach ($validPbMeta as $pb => $meta) {
            if (in_array($pb, $usedPbs, true)) {
                continue;
            }
            $bkgSummary = $this->getActiveBookingSummaryForCustomer($customerId, $pb, true);
            $label      = $pb . ($meta['booking_number'] ? " ({$meta['booking_number']})" : ' (Direct Receipt)');

            $availablePassbooks[] = [
                'passbook_no'    => $pb,
                'label'          => $label,
                'booking_number' => $meta['booking_number'],
                'active_booking' => $bkgSummary,
            ];
        }

        $unallottedBooking = $this->getActiveBookingSummaryForCustomer($customerId, null, true, $excludeFormId ?: null);

        // Sirf 1 available passbook ho to auto-suggest; multiple hone par user select karega
        $defaultPb      = count($availablePassbooks) === 1 ? $availablePassbooks[0]['passbook_no'] : null;
        $defaultBooking = count($availablePassbooks) === 1
            ? $availablePassbooks[0]['active_booking']
            : $unallottedBooking;

        return response()->json([
            'status'               => 'success',
            'found'                => count($availablePassbooks) > 0,
            'passbook_no'          => $defaultPb,
            'available_passbooks'  => $availablePassbooks,
            'used_passbooks_count' => count($usedPbs),
            'active_booking'       => $defaultBooking,
            'unallotted_booking'   => $unallottedBooking,
        ]);
    }

    // 5. Managing Directors (Super Admins) Dropdown
    public function getManagingDirectors()
    {
        $mds = DB::table('super_admins')
            ->select('id', 'full_name', 'ceo_id')
            ->orderBy('full_name', 'asc')
            ->get();

        return response()->json(['status' => 'success', 'data' => $mds]);
    }

    /**
     * Helper: Kisi member se upar tak (self + upline) poori sponsor chain ke member_ids nikalna
     */
    private function getUplineChainIds(string $memberId): array
    {
        $chain = [];
        $currentId = $memberId;
        $safety = 0;

        while (!empty($currentId) && !in_array($currentId, $chain, true) && $safety < 100) {
            $chain[] = $currentId;
            $sponsorId = Member::where('member_id', $currentId)->value('sponsor_id');
            if (empty($sponsorId) || $sponsorId === $currentId) {
                break;
            }
            $currentId = (string) $sponsorId;
            $safety++;
        }

        return $chain;
    }

    // 5A. Team Heads Dropdown (Always position >= 12; Member login par sirf apni upline chain ke)
    public function getTeamHeads(Request $request)
    {
        $context = $this->getGlobalContext();

        $query = Member::query()
            ->leftJoin('designations', 'members.designation_id', '=', 'designations.id')
            ->where('members.status', 'active')
            ->where('designations.position', '>=', 12);

        if ($request->filled('company_id')) {
            $query->where('members.company_id', $request->company_id);
        }

        if ($context && !$context->is_god && $context->is_director) {
            if (method_exists($this, 'getAllowedCompanyIds')) {
                $allowedIds = $this->getAllowedCompanyIds($context);
                $query->whereIn('members.company_id', !empty($allowedIds) ? $allowedIds : [0]);
            } elseif (!empty($context->company_id)) {
                $query->where('members.company_id', $context->company_id);
            }
        }

        if ($context && !$context->is_god && $context->is_member && !empty($context->profile_id)) {
            $uplineIds = $this->getUplineChainIds((string) $context->profile_id);
            if (empty($uplineIds)) {
                return response()->json(['status' => 'success', 'data' => []]);
            }
            $query->whereIn('members.member_id', $uplineIds);
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('members.member_name', 'LIKE', "%{$q}%")
                    ->orWhere('members.member_id', 'LIKE', "%{$q}%");
            });
        }

        $teamHeads = $query
            ->orderByDesc('designations.position')
            ->orderBy('members.member_name', 'asc')
            ->get([
                'members.id',
                'members.member_id',
                'members.member_name',
                'members.sponsor_id',
                'members.designation_id',
                'designations.designation_name',
                DB::raw('COALESCE(designations.position, 0) as position'),
            ]);

        return response()->json([
            'status' => 'success',
            'data'   => $teamHeads,
        ]);
    }

    // 5B. Selected Team Head ki poori chain ke active members (position + sponsor_id ke saath)
    public function getChainMembers(Request $request)
    {
        $teamHeadId = trim((string) $request->input('team_head_id', ''));
        if ($teamHeadId === '') {
            return response()->json(['status' => 'success', 'data' => []]);
        }

        $context = $this->getGlobalContext();
       $allowedMemberIds = [];
        $selfAndDownlineMap = [];
        $isMemberView = ($context && !$context->is_god && $context->is_member && !empty($context->profile_id));

        if ($isMemberView) {
            $myId = (string) $context->profile_id;
            $uplineIds = $this->getUplineChainIds($myId);

            // Member sirf apni hi upline chain ka Team Head access kar sakta hai
            $thIndex = array_search($teamHeadId, $uplineIds, true);
            if ($thIndex === false) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized team chain!'], 403);
            }

            // Self se Team Head tak ka path (Site Visit ke liye) + Self + Downline (Commission ke liye)
            $pathUpToTeamHead = array_slice($uplineIds, 0, $thIndex + 1);
            $myDownline = [];
            $this->getAllDownlineIds($myId, $myDownline);

            $selfAndDownline = array_values(array_unique(array_merge([$myId], $myDownline)));
            $selfAndDownlineMap = array_flip($selfAndDownline);
            $allowedMemberIds = array_values(array_unique(array_merge($pathUpToTeamHead, $selfAndDownline)));
        } else {
            $downlineIds = [$teamHeadId];
            $this->getAllDownlineIds($teamHeadId, $downlineIds);
            $allowedMemberIds = array_values(array_unique($downlineIds));
        }

        $members = Member::query()
            ->leftJoin('designations', 'members.designation_id', '=', 'designations.id')
            ->where('members.status', 'active')
            ->whereIn('members.member_id', $allowedMemberIds)
            ->orderByDesc('designations.position')
            ->orderBy('members.member_name', 'asc')
            ->get([
                'members.id',
                'members.member_id',
                'members.member_name',
                'members.sponsor_id',
                'members.designation_id',
                'designations.designation_name',
                DB::raw('COALESCE(designations.position, 0) as position'),
            ])
            ->map(function ($m) use ($isMemberView, $selfAndDownlineMap) {
                $m->is_self_or_downline = !$isMemberView || isset($selfAndDownlineMap[(string) $m->member_id]);
                return $m;
            });

        return response()->json([
            'status'       => 'success',
            'team_head_id' => $teamHeadId,
            'data'         => $members,
        ]);
    }

    /**
     * Strict Server-Side Enforcement: Company, Branch, Team Head, Chain & Member Position Ceiling
     */
    private function enforceRoleAndHierarchySecurity(Request $request, $context, array $rows): array
    {
        $companyId = (int) $request->company_id;
        $branchId  = ($request->branch_id === '' || $request->branch_id === 'null' || $request->branch_id === 'HO')
            ? null
            : $request->branch_id;
        $teamHead  = $request->filled('team_head') ? trim((string) $request->team_head) : null;

        // 1. Company & Branch Enforcement
        if (!$context->is_god) {
            if ($this->isCompanyScopedAdmin($context)) {
                if (!$this->isCompanyAllowed($context, $companyId)) {
                    abort(response()->json(['status' => 'error', 'message' => 'Unauthorized Company Scope!'], 403));
                }
            } elseif ($context->is_employee || $context->is_member) {
                $companyId = (int) ($context->company_id ?: $companyId);
                $branchId  = !empty($context->branch_id) ? $context->branch_id : null;
            }
        }

        $customer = Customer::findOrFail($request->customer_id);
        if (!$context->is_god && !empty($customer->company_id) && (int) $customer->company_id !== $companyId) {
            if (!$this->isCompanyAllowed($context, $customer->company_id)) {
                abort(response()->json(['status' => 'error', 'message' => 'Selected customer belongs to another company!'], 403));
            }
        }

        // 2. Team Head Lock for Normal Employee & Member (Customer ka Team Head auto-enforced)
        if ($this->isRestrictedStaffOrMember($context)) {
            if (!empty($customer->team_head)) {
                $teamHead = (string) $customer->team_head;
            } elseif ($context->is_member && !empty($context->profile_id)) {
                $uplineIds = $this->getUplineChainIds((string) $context->profile_id);
                $uplineTHs = Member::query()
                    ->leftJoin('designations', 'members.designation_id', '=', 'designations.id')
                    ->where('members.status', 'active')
                    ->whereIn('members.member_id', $uplineIds)
                    ->where('designations.position', '>=', 12)
                    ->pluck('members.member_id')
                    ->flip();
                foreach ($uplineIds as $uid) {
                    if ($uplineTHs->has($uid)) {
                        $teamHead = (string) $uid;
                        break;
                    }
                }
            }
        }

        // 3. Member Strict Rules: No Cross-Chain, No Upline Assignment, No Designation Above Own Position

       // 2B. Cadre Sacrifice Validation (Amount Optional: blank/0 = Cadre % Mode, >0 = Flat Rupee Mode)
        foreach ($rows as $idx => $r) {
            $rowNum = $idx + 1;
            $sacAmt = (isset($r['cadre_discount_amount']) && $r['cadre_discount_amount'] !== '')
                ? (float) $r['cadre_discount_amount']
                : 0.0;

            if ($sacAmt < 0) {
                abort(response()->json([
                    'status'  => 'error',
                    'message' => "Row #{$rowNum}: Cadre Discount Amount negative nahi ho sakta.",
                ], 422));
            }
        }

        if (!$context->is_god && $context->is_member && !empty($context->profile_id)) {
            $myId  = (string) $context->profile_id;
            $myPos = min(12, $this->getLoggedInMemberPosition($context));

            $downlineIds = [];
            $this->getAllDownlineIds($myId, $downlineIds);
            $allowedCommissionMembers = array_unique(array_merge([$myId], $downlineIds));

            $uplineIds = $this->getUplineChainIds($myId);
            $allowedChainMembers = array_unique(array_merge($uplineIds, $allowedCommissionMembers));

            // Team Head must be in member's own upline chain
            if (!empty($teamHead) && !in_array($teamHead, $uplineIds, true)) {
                abort(response()->json(['status' => 'error', 'message' => 'Cross-chain Team Head allowed nahi hai!'], 422));
            }

            // Site Visit member must be in member's own chain
            if ($request->filled('site_visit_member_id')) {
                $svId = trim((string) $request->site_visit_member_id);
                if (!in_array($svId, $allowedChainMembers, true)) {
                    abort(response()->json(['status' => 'error', 'message' => 'Site Visit ke liye sirf apni hi chain ka member select kar sakte hain!'], 422));
                }
            }

            // Commission rows: sirf apna + downline aur position <= own position
            $desigPosMap = Designation::pluck('position', 'id')->toArray();
            foreach ($rows as $idx => $r) {
                $rowNum = $idx + 1;
                $mId    = trim((string) ($r['member_id'] ?? ''));
                $fPos   = (int) ($desigPosMap[$r['designation_from'] ?? 0] ?? 0);
                $tPos   = (int) ($desigPosMap[$r['designation_to'] ?? 0] ?? 0);

                $isDirectRow = ($mId === '' || strtoupper($mId) === 'DIRECT');
                if (!$isDirectRow && !in_array($mId, $allowedCommissionMembers, true)) {
                    abort(response()->json([
                        'status'  => 'error',
                        'message' => "Row #{$rowNum}: Aap cross-chain ya apne upline member ({$mId}) ko add nahi kar sakte!",
                    ], 422));
                }

                if ($fPos > $myPos || $tPos > $myPos) {
                    abort(response()->json([
                        'status'  => 'error',
                        'message' => "Row #{$rowNum}: Aap apne designation (Pos {$myPos}) se upar ka designation nahi bhar sakte!",
                    ], 422));
                }
            }
        }

        return [
            'company_id' => $companyId,
            'branch_id'  => $branchId,
            'team_head'  => $teamHead,
        ];
    }

    // 6. Store New Declaration Form
    public function store(Request $request)
    {
        if (!$this->checkPermission('add')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $request->validate([
            'company_id'      => 'required|integer',
            'customer_id'     => 'required|integer',
            'team_head'       => 'nullable|string|max:100',
            'submission_date' => 'nullable|date',
            'rows'            => 'required',
        ]);

        $context = $this->getGlobalContext();
        $livePerms = self::getLiveActivePermissions(auth()->user());

        $hasDirect = $context->is_god
            || in_array('declaration_form_add_direct', $livePerms)
            || in_array('declaration_dir_add_direct', $livePerms);

        // Member hamesha pending submit karega; employee ko add_direct ho tabhi active
        $finalStatus = (!$context->is_member && $hasDirect) ? 'active' : 'pending';

        $rows = is_string($request->rows) ? json_decode($request->rows, true) : $request->rows;
        if (!is_array($rows) || empty($rows)) {
            return response()->json(['status' => 'error', 'message' => 'At least one declaration row is required.'], 422);
        }

        $secured   = $this->enforceRoleAndHierarchySecurity($request, $context, $rows);
        $companyId = $secured['company_id'];
        $branchId  = $secured['branch_id'];
        $teamHead  = $secured['team_head'];

        $formattedRows = $this->formatCommissionRows($rows);
        $cadreData     = $this->extractCadreDiscountsAndTotal($formattedRows);

        DB::beginTransaction();
        try {
            $token = 'DELF-' . rand(1000, 9999);

            $cleanPbNo = trim((string) $request->input('pb_no', ''));
        if ($cleanPbNo !== '') {
            $dupPbExists = DeclarationForm::where('customer_id', $request->customer_id)
                ->where('pb_no', $cleanPbNo)
                ->whereNull('deleted_at')
                ->where(function ($q) {
                    $q->whereNull('status')->orWhere('status', '!=', 'inactive');
                })
                ->exists();
            if ($dupPbExists) {
                return response()->json([
                    'status'  => 'error',
                    'message' => "Passbook No. ({$cleanPbNo}) ka Declaration Form pehle se bana hua hai.",
                ], 422);
            }
        }

            $form = DeclarationForm::create([
               'company_id' => $companyId,
                'branch_id'             => $branchId,
                'customer_id'           => $request->customer_id,
                'team_head' => $teamHead,
                'pb_no'                 => $request->pb_no ?: null,
                'managing_director_id'  => $request->managing_director_id ?: null,
                'submission_date'       => $request->filled('submission_date') ? $request->submission_date : null,
                'cadre_discount_amount' => $cadreData['total_amount'],
                'declaration_form'      => [
                    'commissions'    => $formattedRows,
                    'cadre_discount' => $cadreData['entries'],
                    'site_visit'     => $request->filled('site_visit_member_id')
                        ? ['member_id' => $request->site_visit_member_id]
                        : null,
                ],
                'token_no'              => $token,
                'status'                => $finalStatus,
                'created_by'            => (string) ($context->profile_id ?? auth()->id()),
            ]);

            // Customer record me latest declaration_token (aur team_head) link kar dein
            $custUpdate = ['declaration_token' => $token];
            if (!empty($teamHead)) { $custUpdate['team_head'] = $teamHead; }
            Customer::where('id', $request->customer_id)->update($custUpdate);

            // Agar booking already exist karti hai to cadre_discount_amount sync karein
            $this->syncCadreDiscountToBookings($form, $cadreData['entries'], $cadreData['total_amount']);

            DB::commit();

            $msg = $finalStatus === 'pending'
                ? "Declaration Form submitted for approval! Token: {$token}"
                : "Declaration Form saved successfully! Token: {$token}";

            return response()->json([
                'status'   => 'success',
                'message'  => $msg,
                'token_no' => $token,
                'data'     => $form,
            ]);
       } catch (\InvalidArgumentException $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // 7. Show Single Declaration Form (For Edit & View)
   // 7. Show Single Declaration Form (For Edit & View)
    public function show($id)
    {
        $form = DeclarationForm::with([
            'company',
            'branch',
            'customer.teamHeadMember',
            'managingDirector',
            'teamHeadMember',
        ])->findOrFail($id);

        $rows = $form->declaration_rows;
        $memberIds = collect($rows)->pluck('member_id')->filter()->unique()->toArray();
        $membersMap = Member::whereIn('member_id', $memberIds)->pluck('member_name', 'member_id')->toArray();

        $enrichedRows = array_map(function ($r) use ($membersMap) {
            $mId = trim((string) ($r['member_id'] ?? ''));
            $isDirect = ($mId === '' || strtoupper($mId) === 'DIRECT');
            $r['member_id']             = $isDirect ? '' : $mId;
            $r['is_direct_sacrifice']   = $isDirect;
            $r['member_name']           = $isDirect ? '' : ($membersMap[$mId] ?? '');
            $r['cadre_sacrifice']       = $isDirect || !empty($r['cadre_sacrifice']);
            $r['sacrifice_from']        = $r['sacrifice_from'] ?? '';
            $r['sacrifice_to']          = $r['sacrifice_to'] ?? '';
            $r['cadre_discount_amount'] = $r['cadre_discount_amount'] ?? 0;
            return $r;
        }, $rows);

        $siteVisitId = $form->structured_payload['site_visit']['member_id'] ?? '';
        $siteVisitName = $siteVisitId ? (Member::where('member_id', $siteVisitId)->value('member_name') ?? '') : '';

        $teamHeadId = $form->team_head ?: ($form->customer->team_head ?? '');
        $teamHeadName = '';
        if ($form->teamHeadMember) {
            $teamHeadName = $form->teamHeadMember->member_name;
        } elseif ($form->customer && $form->customer->teamHeadMember && $form->customer->teamHeadMember->member_id === $teamHeadId) {
            $teamHeadName = $form->customer->teamHeadMember->member_name;
        } elseif (!empty($teamHeadId)) {
            $teamHeadName = Member::where('member_id', $teamHeadId)->value('member_name') ?? '';
        }

        $context = $this->getGlobalContext();

        return response()->json([
            'status'                 => 'success',
            'data'                   => $form,
            'rows'                   => $enrichedRows,
            'team_head'              => $teamHeadId,
            'team_head_name'         => $teamHeadName,
            'cadre_discount_amount'  => (float) ($form->cadre_discount_amount ?? 0),
            'active_booking'         => $this->getActiveBookingSummaryForCustomer($form->customer_id, $form->pb_no ?: null, true, (int) $form->id),
            'site_visit_member_id'   => $siteVisitId,
            'site_visit_member_name' => $siteVisitName,
            'logged_in_position'     => $this->getLoggedInMemberPosition($context),
        ]);
    }

    // 8. Update Declaration Form
   // 8. Update Declaration Form
    public function update(Request $request, $id)
    {
        $form = DeclarationForm::with('customer')->findOrFail($id);

        if (!$this->checkPermission('edit', $form)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized to edit!'], 403);
        }

        $request->validate([
            'company_id'      => 'required|integer',
            'customer_id'     => 'required|integer',
            'team_head'       => 'nullable|string|max:100',
            'submission_date' => 'nullable|date',
            'rows'            => 'required',
        ]);

        $rows = is_string($request->rows) ? json_decode($request->rows, true) : $request->rows;

        if (!is_array($rows) || empty($rows)) {
            return response()->json(['status' => 'error', 'message' => 'At least one declaration row is required.'], 422);
        }

        $context   = $this->getGlobalContext();
        $secured   = $this->enforceRoleAndHierarchySecurity($request, $context, $rows);
        $companyId = $secured['company_id'];
        $branchId  = $secured['branch_id'];
        $teamHead  = $secured['team_head'];

        $formattedRows = $this->formatCommissionRows($rows);
        $cadreData     = $this->extractCadreDiscountsAndTotal($formattedRows);

        $existingPayload = $form->structured_payload;
        $existingPayload['commissions']    = $formattedRows;
        $existingPayload['cadre_discount'] = $cadreData['entries'];
        $existingPayload['site_visit']     = $request->filled('site_visit_member_id')
            ? ['member_id' => $request->site_visit_member_id]
            : null;

        DB::beginTransaction();
        try {
            $cleanPbNo = trim((string) $request->input('pb_no', ''));
        if ($cleanPbNo !== '') {
            $dupPbExists = DeclarationForm::where('customer_id', $request->customer_id ?: $form->customer_id)
                ->where('pb_no', $cleanPbNo)
                ->where('id', '!=', $form->id)
                ->whereNull('deleted_at')
                ->where(function ($q) {
                    $q->whereNull('status')->orWhere('status', '!=', 'inactive');
                })
                ->exists();
            if ($dupPbExists) {
                return response()->json([
                    'status'  => 'error',
                    'message' => "Passbook No. ({$cleanPbNo}) ka Declaration Form pehle se bana hua hai.",
                ], 422);
            }
        }
            $form->update([
               'company_id' => $companyId,
                'branch_id'             => $branchId,
                'customer_id'           => $request->customer_id,
               'team_head' => $teamHead,
                'pb_no'                 => $request->pb_no ?: null,
                'managing_director_id'  => $request->managing_director_id ?: null,
                'submission_date'       => $request->filled('submission_date') ? $request->submission_date : null,
                'cadre_discount_amount' => $cadreData['total_amount'],
                'declaration_form'      => $existingPayload,
            ]);

            if (!empty($teamHead)) { Customer::where('id', $request->customer_id)->update(['team_head' => $teamHead]); }

            $this->syncCadreDiscountToBookings($form, $cadreData['entries'], $cadreData['total_amount']);

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Declaration Form updated successfully!',
                'data'    => $form,
            ]);
       } catch (\InvalidArgumentException $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // 9. Approve (Pending -> Active)
    public function approve($id)
    {
        if (!$this->checkPermission('appr')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized to approve!'], 403);
        }

        $form = DeclarationForm::findOrFail($id);
        $form->update(['status' => 'active']);

        return response()->json(['status' => 'success', 'message' => 'Declaration Form Approved!']);
    }

    // 10. Reject (Pending -> Inactive)
    public function reject($id)
    {
        if (!$this->checkPermission('rej')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized to reject!'], 403);
        }

        $form = DeclarationForm::findOrFail($id);
        $form->update(['status' => 'inactive']);

        return response()->json(['status' => 'success', 'message' => 'Declaration Form Rejected!']);
    }

    // 11. Soft Delete Single
    public function destroy($id)
    {
        if (!$this->checkPermission('delete')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized to delete!'], 403);
        }

        DeclarationForm::findOrFail($id)->delete();
        return response()->json(['status' => 'success', 'message' => 'Declaration Form deleted!']);
    }

    // 12. Bulk Soft Delete
    public function bulkDelete(Request $request)
    {
        if (!$this->checkPermission('delete')) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized to delete!'], 403);
        }

        $request->validate(['ids' => 'required|array']);
        DeclarationForm::whereIn('id', $request->ids)->delete();

        return response()->json(['status' => 'success', 'message' => count($request->ids) . ' Declaration Forms deleted!']);
    }

    // 13. Admin-Only Permanent Bulk Delete
    public function forceBulkDelete(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context || !$context->is_god) {
            return response()->json(['status' => 'error', 'message' => 'Only Admin can permanently delete!'], 403);
        }

        $request->validate(['ids' => 'required|array']);
        DeclarationForm::withTrashed()->whereIn('id', $request->ids)->forceDelete();

        return response()->json(['status' => 'success', 'message' => count($request->ids) . ' Declaration Forms permanently deleted!']);
    }

    /**
     * Helper: Print & Blank PDF dono ke liye data prepare karna
     */
    private function preparePrintData($companyId, $branchId, $customerId, $form = null, $isBlank = false)
    {
        $company = \App\Models\Company::find($companyId ?: 1);
        $branch = $branchId ? \App\Models\Branch::find($branchId) : null;
        $customer = $customerId ? Customer::with('teamHeadMember')->find($customerId) : null;

        // Associate / Marketing / Sales department ke saare active designations (Pos <= 12)
        $designations = Designation::where('status', 'active')
            ->whereNotNull('position')
            ->where('position', '<=', 12)
            ->whereHas('department', function ($q) use ($companyId) {
                $q->where(function ($sub) {
                    $sub->where('department_name', 'LIKE', '%associate%')
                        ->orWhere('department_name', 'LIKE', '%marketing%')
                        ->orWhere('department_name', 'LIKE', '%sales%');
                });
                if ($companyId) {
                    $q->where(function ($subQ) use ($companyId) {
                        $subQ->whereNull('company_ids')
                            ->orWhereJsonContains('company_ids', 'all')
                            ->orWhereJsonContains('company_ids', (string) $companyId)
                            ->orWhereJsonContains('company_ids', (int) $companyId);
                    });
                }
            })
            ->orderBy('position', 'desc')
            ->get(['id', 'designation_name', 'position', 'plot_commission', 'construction_commission'])
            ->unique('designation_name')
            ->values();

       $rowsData = [];
        $cadreDiscountTotal = 0.0;
        $cadrePlotPctTotal = 0.0;
        $cadreConstPctTotal = 0.0;
        $cadreBreakupList = [];

        if (!$isBlank && $form) {
            $rawRows = $form->declaration_rows;
            $payloadCadre = $form->structured_payload['cadre_discount'] ?? [];
            $payloadCadre = is_array($payloadCadre) ? $payloadCadre : [];

            // Row-wise sacrifice entries collect karein (fallback: structured payload cadre_discount)
            $sacrificeEntries = [];
            foreach ($rawRows as $r) {
                if (!empty($r['cadre_sacrifice']) && !empty($r['sacrifice_from']) && !empty($r['sacrifice_to'])) {
                    $sacrificeEntries[] = [
                        'member_id'       => $r['member_id'] ?? '',
                        'from_id'         => $r['sacrifice_from'],
                        'to_id'           => $r['sacrifice_to'],
                        'discount_type'   => strtolower($r['discount_type'] ?? 'both'),
                        'discount_amount' => round((float) ($r['cadre_discount_amount'] ?? 0), 2),
                    ];
                }
            }
            if (empty($sacrificeEntries) && !empty($payloadCadre)) {
                foreach ($payloadCadre as $pc) {
                    if (!empty($pc['from_designation_id']) && !empty($pc['to_designation_id'])) {
                        $sacrificeEntries[] = [
                            'member_id'       => $pc['member_id'],
                            'from_id'         => $pc['from_designation_id'],
                            'to_id'           => $pc['to_designation_id'],
                            'discount_type'   => strtolower($pc['discount_type'] ?? 'both'),
                            'discount_amount' => round((float) ($pc['discount_amount'] ?? 0), 2),
                        ];
                    }
                }
            }

            $memberIds = collect($rawRows)->pluck('member_id')
                ->merge(collect($sacrificeEntries)->pluck('member_id'))
                ->filter()
                ->unique()
                ->toArray();
            $membersMap = Member::whereIn('member_id', $memberIds)->pluck('member_name', 'member_id')->toArray();

            $allActiveDesigs = Designation::where('status', 'active')->get()->keyBy('id');
            $desigPosMap = $allActiveDesigs->pluck('position', 'id')->toArray();

           // Total Cadre Discount (% Mode vs Flat ₹ Mode — No Double Counting)
            $activeBkgSummary = $this->getActiveBookingSummaryForCustomer($form->customer_id, $form->pb_no ?: null);
            $bkgNetPayable    = $activeBkgSummary ? (float) ($activeBkgSummary['current_net_payable'] ?? 0) : 0.0;

            $cadreDiscountTotal = 0.0;
            foreach ($sacrificeEntries as $se) {
                $amt  = round((float) ($se['discount_amount'] ?? 0), 2);
                $pct  = $this->calculateRangeCommission($allActiveDesigs, $se['from_id'], $se['to_id'], $se['discount_type']);
                $pPct = (float) ($pct['plot'] ?? 0);
                $cPct = (float) ($pct['construction'] ?? 0);

                if ($amt > 0) {
                    // Flat Rupee Mode: sirf exact ₹ off
                    $cadreDiscountTotal += $amt;
                    $valTxt = '&#8377;' . number_format($amt, 2);
                    if ($bkgNetPayable > 0) {
                        $effPct = round(($amt / $bkgNetPayable) * 100, 2);
                        $valTxt .= ' (' . rtrim(rtrim(number_format($effPct, 2), '0'), '.') . '%)';
                    }
                } else {
                    // Percentage Mode: selected cadre range ka %
                    $cadrePlotPctTotal  += $pPct;
                    $cadreConstPctTotal += $cPct;

                    $pctParts = [];
                    if ($pPct > 0) $pctParts[] = 'Plot ' . rtrim(rtrim(number_format($pPct, 2), '0'), '.') . '%';
                    if ($cPct > 0) $pctParts[] = 'Const ' . rtrim(rtrim(number_format($cPct, 2), '0'), '.') . '%';
                    $valTxt = implode('/', $pctParts);
                }

                if ($valTxt !== '') {
                    $smId = trim((string) ($se['member_id'] ?? ''));
                    if ($smId === '' || strtoupper($smId) === 'DIRECT') {
                        $cadreBreakupList[] = 'Direct Cadre Sacrifice: ' . $valTxt;
                    } else {
                        $smName = $membersMap[$smId] ?? $smId;
                        $cadreBreakupList[] = e($smName) . ' (' . e($smId) . '): ' . $valTxt;
                    }
                }
            }
            $cadrePlotPctTotal  = round($cadrePlotPctTotal, 2);
            $cadreConstPctTotal = round($cadreConstPctTotal, 2);
            $cadreDiscountTotal = round($cadreDiscountTotal, 2);

            foreach ($designations as $desig) {
                $pos = (int) $desig->position;
                $plotMembers  = [];
                $constMembers = [];
                $sacMembers   = [];

                foreach ($rawRows as $r) {
                    $fromPos = isset($r['designation_from']) ? (int) ($desigPosMap[$r['designation_from']] ?? 0) : 0;
                    $toPos   = isset($r['designation_to']) ? (int) ($desigPosMap[$r['designation_to']] ?? 0) : 0;
                    if ($fromPos === 0 && $toPos === 0) continue;

                    $minP = min($fromPos, $toPos);
                    $maxP = max($fromPos, $toPos);

                    if ($pos >= $minP && $pos <= $maxP) {
                        $mId      = trim((string) ($r['member_id'] ?? ''));
                        if ($mId === '' || strtoupper($mId) === 'DIRECT') {
                            continue;
                        }
                        $mName    = $membersMap[$mId] ?? '';
                        $safeName = e($mName);
                        $safeId   = e($mId);
                        $label    = $mName
                            ? "<div style='line-height:1.2;'>{$safeName}<br><span style='font-size:9.5px;font-weight:500;'>({$safeId})</span></div>"
                            : "<div>{$safeId}</div>";
                        $cType = $r['discount_type'] ?? 'both';

                        if ($cType === 'plot' || $cType === 'both') {
                            $plotMembers[$mId] = $label;
                        }
                        if ($cType === 'construction' || $cType === 'both') {
                            $constMembers[$mId] = $label;
                        }
                    }
                }

                // Is designation par kis member ne Cadre Sacrifice kiya hai
                foreach ($sacrificeEntries as $se) {
                    $sFromPos = (int) ($desigPosMap[$se['from_id']] ?? 0);
                    $sToPos   = (int) ($desigPosMap[$se['to_id']] ?? 0);
                    if ($sFromPos === 0 && $sToPos === 0) continue;

                    $sMin = min($sFromPos, $sToPos);
                    $sMax = max($sFromPos, $sToPos);

                    if ($pos >= $sMin && $pos <= $sMax) {
                        $mId      = trim((string) ($se['member_id'] ?? ''));
                        $isDirect = ($mId === '' || strtoupper($mId) === 'DIRECT');
                        $typeTag  = $se['discount_type'] === 'plot' ? 'Plot' : ($se['discount_type'] === 'construction' ? 'Const.' : 'Both');

                        if ($isDirect) {
                            $sacLabel = "<div style='line-height:1.2;color:#9a3412;'>Direct Sacrifice<br><span style='font-size:9.5px;font-weight:600;'>(No Member) [{$typeTag}]</span></div>";
                            $sacMembers['DIRECT_' . $typeTag] = $sacLabel;
                        } else {
                            $mName    = $membersMap[$mId] ?? '';
                            $safeName = e($mName);
                            $safeId   = e($mId);
                            $sacLabel = $mName
                                ? "<div style='line-height:1.2;color:#9a3412;'>{$safeName}<br><span style='font-size:9.5px;font-weight:600;'>({$safeId}) [{$typeTag}]</span></div>"
                                : "<div style='color:#9a3412;'>{$safeId} [{$typeTag}]</div>";

                            $sacMembers[$mId . '_' . $typeTag] = $sacLabel;
                        }
                    }
                }

                $rowsData[] = [
                    'designation_name' => $desig->designation_name,
                    'plot'             => !empty($plotMembers) ? implode('<br>', array_values($plotMembers)) : '',
                    'construction'     => !empty($constMembers) ? implode('<br>', array_values($constMembers)) : '',
                    'cadre_sacrifice'  => !empty($sacMembers) ? implode('<br>', array_values($sacMembers)) : '',
                    'signature'        => '', // Hamesha blank (manual signature ke liye)
                ];
            }
        } else {
            // Blank Download Mode: Sirf Designations aayenge, baaki sab blank
            foreach ($designations as $desig) {
                $rowsData[] = [
                    'designation_name' => $desig->designation_name,
                    'plot'             => '',
                    'construction'     => '',
                    'cadre_sacrifice'  => '',
                    'signature'        => '',
                ];
            }
        }
        // Passbook No.
        $passbookNo = $form->pb_no ?? null;
        if (empty($passbookNo) && $customer) {
            $passbookNo = DB::table('receipt_vouchers')
                ->where('customer_id', $customer->id)
                ->whereNull('deleted_at')
                ->where('status', '!=', 'cancelled')
                ->whereNotNull('passbook_no')
                ->where('passbook_no', '!=', '')
                ->orderBy('id', 'desc')
                ->value('passbook_no');
        }

        // Team Head Name (Priority: Declaration Form ka team_head -> Customer ka team_head)
        $teamHeadText = '';
        if ($form && $form->teamHeadMember) {
            $teamHeadText = e($form->teamHeadMember->member_name . ' (' . $form->teamHeadMember->member_id . ')');
        } elseif ($form && !empty($form->team_head)) {
            $thMem = Member::where('member_id', $form->team_head)->first(['member_name', 'member_id']);
            $teamHeadText = $thMem
                ? e($thMem->member_name . ' (' . $thMem->member_id . ')')
                : e($form->team_head);
        } elseif ($customer && $customer->teamHeadMember) {
            $teamHeadText = e($customer->teamHeadMember->member_name . ' (' . $customer->teamHeadMember->member_id . ')');
        } elseif ($customer && $customer->team_head) {
            $teamHeadText = e($customer->team_head);
        }

        // Managing Director Name (2 lines)
        $mdText = '';
        if ($form && $form->managingDirector) {
            $mdText = e($form->managingDirector->full_name)
                . ' (' . e($form->managingDirector->ceo_id) . ')';
        }

        // Site Visit Member: member_name (member_id)
        $siteVisitText = '';
        if (!$isBlank && $form) {
            $svId = $form->structured_payload['site_visit']['member_id'] ?? null;
            if (!empty($svId)) {
                $svMember = Member::where('member_id', $svId)->first();
                $siteVisitText = $svMember
                    ? $svMember->member_name . ' (' . $svMember->member_id . ')'
                    : $svId;
            }
        }

        return [
            'company'        => $company,
            'branch'         => $branch,
            'customer'       => $customer,
            'passbookNo'     => $passbookNo,
            'tokenNo'        => $form ? $form->token_no : ' ',
            'createdAt'      => $form && $form->created_at ? $form->created_at->format('d-m-Y h:i A') : now()->format('d-m-Y h:i A'),
            'submissionDate' => (!$isBlank && $form && !empty($form->submission_date))
                ? \Carbon\Carbon::parse($form->submission_date)->format('d-m-Y')
                : null,
            'rowsData'       => $rowsData,
            'teamHeadText'   => $isBlank ? '' : $teamHeadText,
            'mdText'         => $isBlank ? '' : $mdText,
          'isBlank'             => $isBlank,
            'siteVisitText'       => $isBlank ? '' : $siteVisitText,
            'cadreDiscountTotal'  => $isBlank ? 0 : $cadreDiscountTotal,
            'cadrePlotPctTotal'   => $isBlank ? 0 : $cadrePlotPctTotal,
            'cadreConstPctTotal'  => $isBlank ? 0 : $cadreConstPctTotal,
            'cadreBreakupText'    => $isBlank ? '' : implode(' | ', $cadreBreakupList),
        ];
    }

    // 14. Print Preview (Online Filled Form)
    public function printPreview(Request $request, $id)
    {
        $form = DeclarationForm::with(['company', 'branch', 'customer.teamHeadMember', 'teamHeadMember', 'managingDirector'])->findOrFail($id);
        $companyId = $form->company_id ?: ($form->customer->company_id ?? 1);
        $branchId  = $form->branch_id ?: ($form->customer->branch_id ?? null);

        $data = $this->preparePrintData($companyId, $branchId, $form->customer_id, $form, false);
        $data['isModalView'] = $request->boolean('modal');

        return view('admin.declaration_forms.print', $data);
    }

    // 15. Blank Declaration Form PDF Download (Fast Single-Page Browsershot)
    public function downloadBlankPdf(Request $request)
    {
        $companyId  = $request->company_id ?: 1;
        $branchId   = ($request->branch_id === '' || $request->branch_id === 'null' || $request->branch_id === 'HO') ? null : $request->branch_id;
        $customerId = $request->customer_id ?: null;

        $data = $this->preparePrintData($companyId, $branchId, $customerId, null, true);
        $data['isModalView'] = false;
        $data['isPdf']       = true;

        $cust       = $data['customer'];
        $safeName   = ($cust && !empty(trim((string) $cust->customer_name)))
            ? preg_replace('/[\/\\\\:*?"<>|]+/', '-', trim((string) $cust->customer_name))
            : '';
        $safeCustId = ($cust && !empty(trim((string) $cust->customer_id)))
            ? preg_replace('/[\/\\\\:*?"<>|]+/', '-', trim((string) $cust->customer_id))
            : '';
        $safePb     = !empty(trim((string) ($data['passbookNo'] ?? '')))
            ? preg_replace('/[\/\\\\:*?"<>|]+/', '-', trim((string) $data['passbookNo']))
            : '';

        $baseTitle = 'Declaration Form';
        if ($safeName !== '') {
            if ($safeCustId !== '') {
                $baseTitle .= " - {$safeName}({$safeCustId})";
                if ($safePb !== '') {
                    $baseTitle .= "-{$safePb}";
                }
            } else {
                $baseTitle .= " - {$safeName}";
            }
        }
        $fileName = $baseTitle . '.pdf';

        // 5-Minute Smart Cache
        $cacheDir = storage_path('app/temp_pdfs');
        if (!is_dir($cacheDir)) @mkdir($cacheDir, 0777, true);
        $cacheKey  = 'decl_blank_v2_' . md5("{$companyId}_{$branchId}_{$customerId}_" . count($data['rowsData']));
        $cachedPdf = $cacheDir . '/' . $cacheKey . '.pdf';

        if (file_exists($cachedPdf) && (time() - filemtime($cachedPdf)) < 300) {
            return response(file_get_contents($cachedPdf), 200, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            ]);
        }

        $html = view('admin.declaration_forms.print', $data)->render();

        // Scripts hatao taaki external CDN wait na ho
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html);

        // Local company logo ko Base64 me embed karo
        if ($data['company'] && !empty($data['company']->company_logo)) {
            $logoFile = public_path($data['company']->company_logo);
            if (file_exists($logoFile)) {
                $mime    = mime_content_type($logoFile) ?: 'image/png';
                $b64Logo = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($logoFile));
                $escapedPath = preg_quote(ltrim($data['company']->company_logo, '/'), '/');
                $html = preg_replace('/src=["\'][^"\']*' . $escapedPath . '["\']/i', 'src="' . $b64Logo . '"', $html);
            }
        }

        // Bachi hui external http/https image URLs hatao
        $html = preg_replace('/src=["\']https?:\/\/[^"\']*["\']/i', 'src=""', $html);

        $tmpDir = '/tmp/chrome_pdf_' . uniqid();
        @mkdir($tmpDir, 0777, true);

        try {
            $pdf = \Spatie\Browsershot\Browsershot::html($html)
                ->setChromePath('/usr/bin/google-chrome')
                ->setEnvironmentOptions([
                    'HOME'            => $tmpDir,
                    'XDG_CONFIG_HOME' => $tmpDir,
                    'XDG_CACHE_HOME'  => $tmpDir,
                ])
                ->newHeadless()
                ->noSandbox()
                ->ignoreHttpsErrors()
                ->setOption('waitUntil', 'domcontentloaded')
                ->addChromiumArguments([
                    'disable-setuid-sandbox',
                    'disable-dev-shm-usage',
                    'disable-gpu',
                    'disable-crash-reporter',
                    'disable-extensions',
                    'disable-background-networking',
                    'disable-default-apps',
                    'disable-sync',
                    'disable-translate',
                    'disable-component-update',
                    'metrics-recording-only',
                    'mute-audio',
                    'no-default-browser-check',
                    'no-first-run',
                ])
                ->userDataDir($tmpDir)
                ->timeout(45)
                ->format('A4')
                ->margins(0, 0, 0, 0)
                ->showBackground()
                ->pdf();

            @file_put_contents($cachedPdf, $pdf);

            return response($pdf, 200, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 500);
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($tmpDir);
        }
    }
}
