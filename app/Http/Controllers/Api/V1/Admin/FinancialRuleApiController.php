<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\OfferRule;
use App\Models\PenaltyRule;

class FinancialRuleApiController extends Controller
{
    // --- OFFER RULES ---
    public function getOffers() {
        return response()->json(['data' => OfferRule::latest()->get()]);
    }

    public function storeOffer(Request $request) {
        $request->validate([
            'offer_code' => 'required|unique:offer_rules,offer_code',
            'discount_type' => 'required|in:flat,percent',
            'discount_value' => 'required|numeric|min:0',
            'valid_from' => 'required|date',
            'valid_to' => 'required|date|after_or_equal:valid_from'
        ]);

        OfferRule::create($request->all());
        return response()->json(['success' => true, 'message' => 'Offer Rule saved!']);
    }

    public function deleteOffer($id) {
        OfferRule::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Offer Rule deleted!']);
    }

    // --- PENALTY RULES ---
    public function getPenalties() {
        return response()->json(['data' => PenaltyRule::latest()->get()]);
    }

    public function storePenalty(Request $request) {
        $request->validate([
            'penalty_type' => 'required|in:downpayment_bounce,emi_bounce',
            'grace_period_days' => 'required|integer|min:0',
            'penalty_per_day_amount' => 'required|numeric|min:0'
        ]);

        // Ek type ka ek hi active rule hona chahiye (ideal for system logic)
        PenaltyRule::where('penalty_type', $request->penalty_type)->update(['status' => 'inactive']);

        PenaltyRule::create($request->all());
        return response()->json(['success' => true, 'message' => 'Penalty Rule saved & activated!']);
    }

    public function deletePenalty($id) {
        PenaltyRule::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Penalty Rule deleted!']);
    }
}