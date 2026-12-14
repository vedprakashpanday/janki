<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\TdsSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TdsSettingApiController extends Controller
{
    /**
     * Strict Admin-Only Guard
     */
    private function authorizeAdmin()
    {
        $context = $this->getGlobalContext();
        if (!$context || !$context->is_god) {
            abort(403, 'Unauthorized! Only Admin can access TDS & Site Visit Settings.');
        }
        return $context;
    }

    public function index()
    {
        $this->authorizeAdmin();

        $records = TdsSetting::orderByDesc('id')->get();
        return response()->json([
            'status' => true,
            'data'   => $records
        ]);
    }

    /**
     * Recalculate saved commission & advance payouts' TDS (on amount_paid) for given date range(s)
     */
    private function recalculateCommissionPayoutsTds(array $ranges): int
    {
        if (!Schema::hasTable('member_commission_payouts')) {
            return 0;
        }

        // Backfill: Purane member_loans jinki payout_type='advance' row abhi tak nahi bani thi
        if (Schema::hasTable('member_loans')) {
            $missingAdvances = DB::table('member_loans')
                ->leftJoin('debit_vouchers', 'member_loans.debit_voucher_id', '=', 'debit_vouchers.id')
                ->whereNotNull('member_loans.debit_voucher_id')
                ->where('member_loans.status', '!=', 'inactive')
                ->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('member_commission_payouts')
                        ->whereColumn('member_commission_payouts.debit_voucher_id', 'member_loans.debit_voucher_id')
                        ->where('member_commission_payouts.payout_type', 'advance');
                })
                ->select(
                    'member_loans.debit_voucher_id',
                    'member_loans.company_id',
                    'member_loans.branch_id',
                    'member_loans.member_id',
                    'member_loans.total_amount',
                    DB::raw('COALESCE(debit_vouchers.voucher_date, DATE(member_loans.created_at)) as p_date')
                )
                ->get();

            foreach ($missingAdvances as $adv) {
                $paid = round((float) $adv->total_amount, 2);
                if ($paid <= 0) continue;

                DB::table('member_commission_payouts')->insert([
                    'debit_voucher_id'   => $adv->debit_voucher_id,
                    'company_id'         => $adv->company_id,
                    'branch_id'          => $adv->branch_id,
                    'member_id'          => $adv->member_id,
                    'payout_type'        => 'advance',
                    'commission_settled' => 0,
                    'advance_cut'        => 0,
                    'amount_paid'        => $paid,
                    'tds_percent'        => 0,
                    'tds_amount'         => 0,
                    'gross_commission'   => $paid,
                    'payout_date'        => $adv->p_date,
                    'status'             => 'active',
                    'created_at'         => now(),
                    'updated_at'         => now(),
                ]);
            }
        }

        $query = DB::table('member_commission_payouts')
            ->whereIn('payout_type', ['commission', 'advance'])
            ->where('status', 'active')
            ->where('amount_paid', '>', 0);

        $query->where(function ($outer) use ($ranges) {
            foreach ($ranges as $r) {
                $from = !empty($r['from']) ? substr((string) $r['from'], 0, 10) : null;
                $to   = !empty($r['to']) ? substr((string) $r['to'], 0, 10) : null;

                $outer->orWhere(function ($q) use ($from, $to) {
                    if ($from !== null) {
                        $q->whereDate('payout_date', '>=', $from);
                    }
                    if ($to !== null) {
                        $q->whereDate('payout_date', '<=', $to);
                    }
                });
            }
        });

        $rows = $query->get(['id', 'payout_date', 'amount_paid', 'tds_percent', 'tds_amount', 'gross_commission']);
        $updatedCount = 0;

        foreach ($rows as $row) {
            $pDate      = $row->payout_date ?: now()->toDateString();
            $tdsRule    = TdsSetting::getTdsRateForDate($pDate);
            $tdsPercent = is_object($tdsRule) ? (float) ($tdsRule->tds_percent ?? 0) : (float) ($tdsRule ?? 0);

            $paid = round((float) $row->amount_paid, 2);

            if ($tdsPercent > 0 && $tdsPercent < 100 && $paid > 0) {
                $gross  = round(($paid * 100) / (100 - $tdsPercent), 2);
                $tdsAmt = round($gross - $paid, 2);
            } else {
                $gross  = $paid;
                $tdsAmt = 0.00;
            }

            if (
                round((float) $row->tds_percent, 2) !== round($tdsPercent, 2) ||
                round((float) $row->tds_amount, 2) !== $tdsAmt ||
                round((float) $row->gross_commission, 2) !== $gross
            ) {
                DB::table('member_commission_payouts')
                    ->where('id', $row->id)
                    ->update([
                        'tds_percent'      => round($tdsPercent, 2),
                        'tds_amount'       => $tdsAmt,
                        'gross_commission' => $gross,
                        'updated_at'       => now(),
                    ]);
                $updatedCount++;
            }
        }

        return $updatedCount;
    }

    public function store(Request $request)
    {
        $context = $this->authorizeAdmin();

        $validator = Validator::make($request->all(), [
            'tds_percent'       => 'required|numeric|min:0|max:100',
            'date_from'         => 'nullable|date',
            'date_to'           => 'nullable|date|after_or_equal:date_from',
            'site_visit_amount' => 'nullable|numeric|min:0',
            'sv_date_from'      => 'nullable|date',
            'sv_date_to'        => 'nullable|date|after_or_equal:sv_date_from',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first()
            ], 422);
        }

        $result = DB::transaction(function () use ($request, $context) {
            $tds = TdsSetting::create([
                'tds_percent'       => $request->tds_percent,
                'date_from'         => $request->date_from ?: null,
                'date_to'           => $request->date_to ?: null,
                'site_visit_amount' => $request->filled('site_visit_amount') ? $request->site_visit_amount : null,
                'sv_date_from'      => $request->sv_date_from ?: null,
                'sv_date_to'        => $request->sv_date_to ?: null,
                'created_by'        => $context->profile_id,
            ]);

            $synced = $this->recalculateCommissionPayoutsTds([
                ['from' => $tds->date_from, 'to' => $tds->date_to],
            ]);

            return ['tds' => $tds, 'synced' => $synced];
        });

        $msg = 'TDS & Site Visit rule added successfully!';
        if ($result['synced'] > 0) {
            $msg .= " ({$result['synced']} payout record(s) recalculated.)";
        }

        return response()->json([
            'status'  => true,
            'message' => $msg,
            'data'    => $result['tds']
        ]);
    }

    public function update(Request $request, $id)
    {
        $this->authorizeAdmin();

        $tds = TdsSetting::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'tds_percent'       => 'required|numeric|min:0|max:100',
            'date_from'         => 'nullable|date',
            'date_to'           => 'nullable|date|after_or_equal:date_from',
            'site_visit_amount' => 'nullable|numeric|min:0',
            'sv_date_from'      => 'nullable|date',
            'sv_date_to'        => 'nullable|date|after_or_equal:sv_date_from',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first()
            ], 422);
        }

        $oldFrom = $tds->date_from;
        $oldTo   = $tds->date_to;

        $synced = DB::transaction(function () use ($request, $tds, $oldFrom, $oldTo) {
            $tds->update([
                'tds_percent'       => $request->tds_percent,
                'date_from'         => $request->date_from ?: null,
                'date_to'           => $request->date_to ?: null,
                'site_visit_amount' => $request->filled('site_visit_amount') ? $request->site_visit_amount : null,
                'sv_date_from'      => $request->sv_date_from ?: null,
                'sv_date_to'        => $request->sv_date_to ?: null,
            ]);

            return $this->recalculateCommissionPayoutsTds([
                ['from' => $oldFrom, 'to' => $oldTo],
                ['from' => $tds->date_from, 'to' => $tds->date_to],
            ]);
        });

        $msg = 'TDS & Site Visit rule updated successfully!';
        if ($synced > 0) {
            $msg .= " ({$synced} payout record(s) recalculated.)";
        }

        return response()->json([
            'status'  => true,
            'message' => $msg,
            'data'    => $tds
        ]);
    }

    public function destroy($id)
    {
        $this->authorizeAdmin();

        $tds     = TdsSetting::findOrFail($id);
        $oldFrom = $tds->date_from;
        $oldTo   = $tds->date_to;

        $synced = DB::transaction(function () use ($tds, $oldFrom, $oldTo) {
            $tds->delete();

            return $this->recalculateCommissionPayoutsTds([
                ['from' => $oldFrom, 'to' => $oldTo],
            ]);
        });

        $msg = 'Rule deleted successfully!';
        if ($synced > 0) {
            $msg .= " ({$synced} payout record(s) recalculated.)";
        }

        return response()->json([
            'status'  => true,
            'message' => $msg
        ]);
    }
}
