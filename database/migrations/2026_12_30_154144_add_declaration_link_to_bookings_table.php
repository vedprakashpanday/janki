<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'declaration_form_id')) {
                $table->unsignedBigInteger('declaration_form_id')
                    ->nullable()
                    ->after('customer_id')
                    ->index();
            }

            if (!Schema::hasColumn('bookings', 'declaration_token')) {
                $table->string('declaration_token', 64)
                    ->nullable()
                    ->after('declaration_form_id')
                    ->index();
            }
        });

        // One-time safe backfill: purani bookings ko unke exact declaration_form se 1-to-1 link karein
        $this->backfillExistingBookings();
    }

    private function backfillExistingBookings(): void
    {
        $bookings = DB::table('bookings')
            ->whereNull('declaration_form_id')
            ->orderByRaw("CASE WHEN status != 'cancelled' THEN 0 ELSE 1 END ASC")
            ->orderByDesc('id')
            ->get(['id', 'customer_id', 'passbook_no', 'status']);

        $usedFormIds = [];

        foreach ($bookings as $b) {
            $matchedForm = null;
            $pbNo        = trim((string) ($b->passbook_no ?? ''));
            $isActive    = strtolower((string) ($b->status ?? '')) !== 'cancelled';

            // Priority 1: booking_cadre_discounts me directly saved declaration_form_id
            if (Schema::hasTable('booking_cadre_discounts') && Schema::hasColumn('booking_cadre_discounts', 'declaration_form_id')) {
                $cadreDeclId = DB::table('booking_cadre_discounts')
                    ->where('booking_id', $b->id)
                    ->whereNotNull('declaration_form_id')
                    ->orderByDesc('id')
                    ->value('declaration_form_id');

                if ($cadreDeclId && !isset($usedFormIds[(int) $cadreDeclId])) {
                    $matchedForm = DB::table('declaration_forms')
                        ->where('id', $cadreDeclId)
                        ->whereNull('deleted_at')
                        ->first(['id', 'token_no', 'pb_no']);
                }
            }

            // Priority 2: Same customer_id + exact passbook_no match
            if (!$matchedForm && !empty($b->customer_id) && $pbNo !== '') {
                $matchedForm = DB::table('declaration_forms')
                    ->where('customer_id', $b->customer_id)
                    ->where('pb_no', $pbNo)
                    ->whereNull('deleted_at')
                    ->where(function ($q) {
                        $q->whereNull('status')->orWhere('status', '!=', 'inactive');
                    })
                    ->when(!empty($usedFormIds), fn($q) => $q->whereNotIn('id', array_keys($usedFormIds)))
                    ->orderByDesc('id')
                    ->first(['id', 'token_no', 'pb_no']);
            }

            // Priority 3: Active booking ke liye customer.declaration_token fallback (sirf unused & non-conflicting pb_no)
            if (!$matchedForm && $isActive && !empty($b->customer_id)) {
                $custToken = trim((string) (DB::table('customers')->where('id', $b->customer_id)->value('declaration_token') ?? ''));

                if ($custToken !== '') {
                    $candidate = DB::table('declaration_forms')
                        ->where('token_no', $custToken)
                        ->whereNull('deleted_at')
                        ->where(function ($q) {
                            $q->whereNull('status')->orWhere('status', '!=', 'inactive');
                        })
                        ->orderByDesc('id')
                        ->first(['id', 'token_no', 'pb_no']);

                    if ($candidate && !isset($usedFormIds[(int) $candidate->id])) {
                        $candPb = trim((string) ($candidate->pb_no ?? ''));
                        // Conflict guard: kisi aur passbook ka form link nahi hoga
                        if ($candPb === '' || $pbNo === '' || $candPb === $pbNo) {
                            $matchedForm = $candidate;
                        }
                    }
                }
            }

            if ($matchedForm) {
                $usedFormIds[(int) $matchedForm->id] = true;
                DB::table('bookings')
                    ->where('id', $b->id)
                    ->update([
                        'declaration_form_id' => $matchedForm->id,
                        'declaration_token'   => $matchedForm->token_no,
                    ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (Schema::hasColumn('bookings', 'declaration_token')) {
                $table->dropColumn('declaration_token');
            }
            if (Schema::hasColumn('bookings', 'declaration_form_id')) {
                $table->dropColumn('declaration_form_id');
            }
        });
    }
};