<?php

namespace App\Http\Controllers;

use App\Models\SocialPost;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class FrontendProjectController extends Controller
{
    /**
     * Dynamic Public Landing Page (welcome.blade.php)
     * Short-cached (5 min) for fast TTFB while keeping live inventory & daily blogs fresh.
     */
    public function welcome()
    {
        $data = Cache::remember('frontend_welcome_data_v1', 300, function () {
            $companyBundle = $this->getCompanyBundle();
            $company       = $companyBundle['primary'];
            $branchOffices = $companyBundle['branches'];
            $today         = now()->toDateString();

            // 1. Active Projects & Phases
            $projects = collect();
            if (Schema::hasTable('projects')) {
                $pq = DB::table('projects');
                if (Schema::hasColumn('projects', 'deleted_at')) {
                    $pq->whereNull('deleted_at');
                }
                if (Schema::hasColumn('projects', 'status')) {
                    $pq->whereRaw("LOWER(TRIM(status)) = 'active'");
                }
                $projects = $pq->orderBy('id', 'asc')->get();
            }

            $phases = collect();
            if (Schema::hasTable('phases') && $projects->isNotEmpty()) {
                $phq = DB::table('phases')->whereIn('project_id', $projects->pluck('id')->all());
                if (Schema::hasColumn('phases', 'deleted_at')) {
                    $phq->whereNull('deleted_at');
                }
                if (Schema::hasColumn('phases', 'status')) {
                    $phq->whereRaw("LOWER(TRIM(status)) = 'active'");
                }
                $phases = $phq->orderBy('project_id', 'asc')->orderBy('id', 'asc')->get();
            }

            $projectsById = $projects->keyBy('id');
            $phasesById   = $phases->keyBy('id');
            $phaseIds     = $phases->pluck('id')->all();

            // 2. Active Property Types, Categories & Sub-Types
            $propTypes = collect();
            if (Schema::hasTable('property_types') && !empty($phaseIds)) {
                $ptq = DB::table('property_types')->whereIn('phase_id', $phaseIds);
                if (Schema::hasColumn('property_types', 'deleted_at')) {
                    $ptq->whereNull('deleted_at');
                }
                if (Schema::hasColumn('property_types', 'status')) {
                    $ptq->whereRaw("LOWER(TRIM(COALESCE(status, 'active'))) = 'active'");
                }
                $propTypes = $ptq->orderBy('id', 'asc')->get();
            }
            $propTypesById = $propTypes->keyBy('id');

            $propCategories = collect();
            if (Schema::hasTable('property_categories') && $propTypes->isNotEmpty()) {
                $pcq = DB::table('property_categories')->whereIn('property_type_id', $propTypes->pluck('id')->all());
                if (Schema::hasColumn('property_categories', 'deleted_at')) {
                    $pcq->whereNull('deleted_at');
                }
                if (Schema::hasColumn('property_categories', 'status')) {
                    $pcq->whereRaw("LOWER(TRIM(COALESCE(status, 'active'))) = 'active'");
                }
                $propCategories = $pcq->orderBy('id', 'asc')->get();
            }
            $propCategoriesById = $propCategories->keyBy('id');

            $propSubTypes = collect();
            if (Schema::hasTable('property_sub_types') && $propCategories->isNotEmpty()) {
                $pstq = DB::table('property_sub_types')->whereIn('property_category_id', $propCategories->pluck('id')->all());
                if (Schema::hasColumn('property_sub_types', 'deleted_at')) {
                    $pstq->whereNull('deleted_at');
                }
                if (Schema::hasColumn('property_sub_types', 'status')) {
                    $pstq->whereRaw("LOWER(TRIM(COALESCE(status, 'active'))) = 'active'");
                }
                $propSubTypes = $pstq->orderBy('id', 'asc')->get();
            }
            $propSubTypesById = $propSubTypes->keyBy('id');

            $uniqueTypeNames = $propTypes->pluck('type_name')
                ->filter()
                ->map(fn($t) => trim((string) $t))
                ->unique(fn($t) => strtolower($t))
                ->values()
                ->all();

            // 3. Master Property Areas
            $areasById      = [];
            $areasByProject = [];
            $allMasterAreas = [];

            if (Schema::hasTable('property_areas')) {
                $aq = DB::table('property_areas');
                if (Schema::hasColumn('property_areas', 'deleted_at')) {
                    $aq->whereNull('deleted_at');
                }
                if (Schema::hasColumn('property_areas', 'status')) {
                    $aq->whereRaw("LOWER(TRIM(COALESCE(status, 'active'))) = 'active'");
                }

                foreach ($aq->orderBy('id', 'asc')->get() as $ar) {
                    $sqft = (float) preg_replace('/[^0-9.]/', '', (string) ($ar->area_name ?? '0'));
                    if ($sqft <= 0 && !empty($ar->front) && !empty($ar->length)) {
                        $sqft = (float) $ar->front * (float) $ar->length;
                    }
                    if ($sqft <= 0) {
                        continue;
                    }

                    $areasById[(int) $ar->id] = $sqft;
                    $unitLabel = trim((string) ($ar->measurement_unit ?? 'Sq Ft')) ?: 'Sq Ft';
                    $dimStr = (!empty($ar->front) && !empty($ar->length))
                        ? ($this->formatCleanNum((float) $ar->front) . '×' . $this->formatCleanNum((float) $ar->length) . ' ft')
                        : '';

                    $entry = [
                        'id'    => (int) $ar->id,
                        'sqft'  => round($sqft, 2),
                        'label' => $this->formatCleanNum($sqft) . " {$unitLabel}" . ($dimStr ? " ({$dimStr})" : ''),
                    ];
                    $allMasterAreas[] = $entry;
                    if (!empty($ar->project_id)) {
                        $areasByProject[(int) $ar->project_id][] = $entry;
                    }
                }
            }

            // 4. Active Property Rates
            $activeRates = collect();
            if (Schema::hasTable('property_rates') && $propTypes->isNotEmpty()) {
                $rq = DB::table('property_rates')
                    ->whereIn('property_type_id', $propTypes->pluck('id')->all())
                    ->where('rate_amount', '>', 0);

                if (Schema::hasColumn('property_rates', 'deleted_at')) {
                    $rq->whereNull('deleted_at');
                }
                if (Schema::hasColumn('property_rates', 'status')) {
                    $rq->whereRaw("LOWER(TRIM(COALESCE(status, 'active'))) = 'active'");
                }
                if (Schema::hasColumn('property_rates', 'start_date')) {
                    $rq->where(function ($q) use ($today) {
                        $q->whereNull('start_date')->orWhere('start_date', '<=', $today);
                    });
                }
                if (Schema::hasColumn('property_rates', 'end_date')) {
                    $rq->where(function ($q) use ($today) {
                        $q->whereNull('end_date')->orWhere('end_date', '>=', $today);
                    });
                }

                $activeRates = $rq->orderBy('start_date', 'desc')->orderBy('id', 'desc')->get();
            }

            $latestRatesByCombo = [];
            $ratesByTypeId      = [];
            $calcRateOptions    = [];

            foreach ($activeRates as $r) {
                $ptId  = (int) ($r->property_type_id ?? 0);
                $catId = (int) ($r->property_category_id ?? 0);
                $subId = (int) ($r->property_sub_type_id ?? 0);
                $combo = "{$ptId}|{$catId}|{$subId}";
                if (isset($latestRatesByCombo[$combo])) {
                    continue;
                }

                $ptObj = $propTypesById->get($ptId);
                if (!$ptObj) {
                    continue;
                }
                $catObj = $catId ? $propCategoriesById->get($catId) : null;
                $subObj = $subId ? $propSubTypesById->get($subId) : null;

                $rateAmt = (float) $r->rate_amount;
                $isFlat  = ($rateAmt >= 100000);

                $labelParts = [trim((string) $ptObj->type_name)];
                if ($catObj && !empty($catObj->category_name)) {
                    $labelParts[] = trim((string) $catObj->category_name);
                }
                if ($subObj && !empty($subObj->sub_type_name)) {
                    $labelParts[] = trim((string) $subObj->sub_type_name);
                }

                $rateItem = [
                    'id'                   => (int) $r->id,
                    'phase_id'             => (int) $ptObj->phase_id,
                    'project_id'           => (int) ($ptObj->project_id ?? 0),
                    'property_type_id'     => $ptId,
                    'property_category_id' => $catId ?: null,
                    'property_sub_type_id' => $subId ?: null,
                    'type_name'            => trim((string) $ptObj->type_name),
                    'category_name'        => $catObj ? trim((string) $catObj->category_name) : null,
                    'sub_type_name'        => $subObj ? trim((string) $subObj->sub_type_name) : null,
                    'label'                => implode(' — ', array_unique($labelParts)),
                    'rate_amount'          => $rateAmt,
                    'is_flat'              => $isFlat,
                ];

                $latestRatesByCombo[$combo] = $rateItem;
                $ratesByTypeId[$ptId][]     = $rateItem;
                $calcRateOptions[]          = $rateItem;
            }

            // 5. Active Property EMI Plans
            $emiPlansList    = [];
            $emiPlansByPhase = [];
            $allTenures      = [];

            if (Schema::hasTable('property_emi_plans') && !empty($phaseIds)) {
                $eq = DB::table('property_emi_plans')->whereIn('phase_id', $phaseIds);
                if (Schema::hasColumn('property_emi_plans', 'deleted_at')) {
                    $eq->whereNull('deleted_at');
                }
                if (Schema::hasColumn('property_emi_plans', 'status')) {
                    $eq->whereRaw("LOWER(TRIM(COALESCE(status, 'active'))) = 'active'");
                }
                if (Schema::hasColumn('property_emi_plans', 'end_date')) {
                    $eq->where(function ($q) use ($today) {
                        $q->whereNull('end_date')->orWhere('end_date', '>=', $today);
                    });
                }

                $rawPlans = $eq->orderBy('tenure_from', 'asc')->orderBy('tenure_to', 'asc')->orderBy('id', 'asc')->get();

                foreach ($rawPlans as $ep) {
                    $tFrom = isset($ep->tenure_from) ? (int) $ep->tenure_from : 0;
                    $tTo   = isset($ep->tenure_to) && (int) $ep->tenure_to > 0
                        ? (int) $ep->tenure_to
                        : (int) ($ep->emi_tenure ?? 0);

                    if ($tTo <= 0 && $tFrom <= 0) {
                        continue;
                    }
                    if ($tTo < $tFrom) {
                        $tTo = $tFrom;
                    }

                    if ($tFrom > 0) {
                        $allTenures[] = $tFrom;
                    }
                    if ($tTo > 0) {
                        $allTenures[] = $tTo;
                    }

                    $dpType   = strtolower(trim((string) ($ep->dp_type ?? 'percent')));
                    $dpValue  = isset($ep->dp_value) ? (float) $ep->dp_value : (float) ($ep->downpayment_percentage ?? 0);
                    $discSqft = (float) ($ep->rate_discount_per_sqft ?? 0);

                    $phObj  = $phasesById->get($ep->phase_id);
                    $prObj  = $phObj ? $projectsById->get($phObj->project_id) : null;
                    $catObj = !empty($ep->property_category_id) ? $propCategoriesById->get($ep->property_category_id) : null;

                    $tenureLabel = ($tFrom > 0 && $tFrom !== $tTo)
                        ? "{$tFrom}–{$tTo} Months"
                        : "{$tTo} Months";

                    $dpLabel = ($dpType === 'flat')
                        ? ('₹' . $this->formatIndian($dpValue) . ' Flat')
                        : ($this->formatCleanNum($dpValue) . '% Downpayment');

                    $item = [
                        'id'                     => (int) $ep->id,
                        'phase_id'               => (int) $ep->phase_id,
                        'phase_name'             => $phObj ? trim((string) $phObj->phase_name) : '',
                        'project_name'           => $prObj ? trim((string) $prObj->project_name) : '',
                        'property_category_id'   => !empty($ep->property_category_id) ? (int) $ep->property_category_id : null,
                        'category_name'          => $catObj ? trim((string) $catObj->category_name) : 'All Categories',
                        'plan_name'              => trim((string) ($ep->plan_name ?? $tenureLabel)),
                        'tenure_from'            => $tFrom,
                        'tenure_to'              => $tTo,
                        'tenure_label'           => $tenureLabel,
                        'dp_type'                => $dpType === 'flat' ? 'flat' : 'percent',
                        'dp_value'               => $dpValue,
                        'dp_label'               => $dpLabel,
                        'rate_discount_per_sqft' => $discSqft,
                    ];

                    $emiPlansList[] = $item;
                    $emiPlansByPhase[(int) $ep->phase_id][] = $item;
                }
            }

            $emiShowcaseCards = [];
            $seenPlanSig = [];
            foreach ($emiPlansList as $p) {
                $sig = strtolower($p['plan_name']) . '|' . $p['tenure_from'] . '|' . $p['tenure_to'] . '|' . $p['dp_type'] . '|' . $p['dp_value'];
                if (isset($seenPlanSig[$sig])) {
                    continue;
                }
                $seenPlanSig[$sig] = true;
                $emiShowcaseCards[] = $p;
            }

            $minEmiMonths  = !empty($allTenures) ? min($allTenures) : 12;
            $maxEmiMonths  = !empty($allTenures) ? max($allTenures) : 60;
            $emiRangeBadge = ($minEmiMonths !== $maxEmiMonths)
                ? "{$minEmiMonths}–{$maxEmiMonths} mo"
                : "{$maxEmiMonths} mo";

            // 6. Active Property Charges (PLC / Location charges)
            $chargesByPhase = [];
            if (Schema::hasTable('property_charges') && !empty($phaseIds)) {
                $chq = DB::table('property_charges')->whereIn('phase_id', $phaseIds);
                if (Schema::hasColumn('property_charges', 'deleted_at')) {
                    $chq->whereNull('deleted_at');
                }
                if (Schema::hasColumn('property_charges', 'status')) {
                    $chq->whereRaw("LOWER(TRIM(COALESCE(status, 'active'))) = 'active'");
                }

                foreach ($chq->orderBy('id', 'asc')->get() as $ch) {
                    $chargesByPhase[(int) $ch->phase_id][] = [
                        'id'                => (int) $ch->id,
                        'charge_name'       => trim((string) $ch->charge_name),
                        'charge_percentage' => (float) ($ch->charge_percentage ?? 0),
                    ];
                }
            }

            // 7. Property Units Live Inventory per Phase
            $phaseUnitStats   = [];
            $totalUnitsCount  = 0;
            $nonBookableTypes = ['road', 'park', 'garden', 'temple', 'compass', 'gate', 'drain', 'boundary', 'water', 'club', 'text', 'label'];

            if (Schema::hasTable('property_units') && !empty($phaseIds)) {
                $hasSplitCol = Schema::hasColumn('property_units', 'is_split_container');
                $uq = DB::table('property_units')->whereIn('phase_id', $phaseIds);
                if (Schema::hasColumn('property_units', 'deleted_at')) {
                    $uq->whereNull('deleted_at');
                }
                if (Schema::hasColumn('property_units', 'status')) {
                    $uq->whereRaw("LOWER(TRIM(COALESCE(status, 'active'))) != 'inactive'");
                }
                if ($hasSplitCol) {
                    $uq->where(function ($q) {
                        $q->whereNull('is_split_container')->orWhere('is_split_container', 0);
                    });
                }

                $fiveMinsAgo = now()->subMinutes(5);

                foreach ($uq->get() as $u) {
                    $pid = (int) ($u->phase_id ?? 0);
                    if (!$pid) {
                        continue;
                    }

                    if (!isset($phaseUnitStats[$pid])) {
                        $phaseUnitStats[$pid] = ['available' => 0, 'booked' => 0, 'hold' => 0, 'total' => 0, 'has_map' => false, 'areas' => []];
                    }
                    if (!empty($u->map_coordinates) || !empty($u->virtual_map_coordinates)) {
                        $phaseUnitStats[$pid]['has_map'] = true;
                    }

                    $eType = strtolower(trim((string) ($u->entity_type ?? 'plot')));
                    $isNonBookable = false;
                    foreach ($nonBookableTypes as $nb) {
                        if (str_contains($eType, $nb)) {
                            $isNonBookable = true;
                            break;
                        }
                    }
                    $areaVal = (float) ($u->virtual_area ?? ($areasById[(int) ($u->property_area_id ?? 0)] ?? 0));
                    if ($isNonBookable || ($areaVal <= 0 && empty($u->property_area_id))) {
                        continue;
                    }

                    $st = strtolower(trim((string) ($u->availability_status ?? 'available')));
                    if ($st === 'hold' && !empty($u->updated_at) && Carbon::parse($u->updated_at)->lt($fiveMinsAgo)) {
                        $st = 'available';
                    }

                    $phaseUnitStats[$pid]['total']++;
                    $totalUnitsCount++;
                    if ($st === 'available') {
                        $phaseUnitStats[$pid]['available']++;
                    } elseif ($st === 'booked') {
                        $phaseUnitStats[$pid]['booked']++;
                    } else {
                        $phaseUnitStats[$pid]['hold']++;
                    }

                    if ($areaVal > 0) {
                        $phaseUnitStats[$pid]['areas'][] = $areaVal;
                    }
                }
            }

            // 8. Bookings Fallback Prices & Confirmed Count
            $bookingMinByPhaseType  = [];
            $confirmedBookingsCount = 0;
            if (Schema::hasTable('bookings')) {
                $bq = DB::table('bookings')->where('status', '!=', 'cancelled');
                if (Schema::hasColumn('bookings', 'deleted_at')) {
                    $bq->whereNull('deleted_at');
                }
                $confirmedBookingsCount = (clone $bq)->where('status', 'confirmed')->count();

                foreach (
                    (clone $bq)
                        ->where('net_payable', '>=', 50000)
                        ->select(['phase_id', 'property_type_id', DB::raw('MIN(net_payable) as min_price')])
                        ->groupBy('phase_id', 'property_type_id')
                        ->get() as $row
                ) {
                    if (!empty($row->phase_id) && !empty($row->property_type_id)) {
                        $bookingMinByPhaseType[((int) $row->phase_id) . '|' . ((int) $row->property_type_id)] = (float) $row->min_price;
                    }
                }
            }

            // 9. Exact Existing Images (Unchanged)
            $imgPlot1 = 'https://images.unsplash.com/photo-1500382017468-9049fed747ef?w=800&q=80';
            $imgPlot2 = 'https://images.unsplash.com/photo-1574958269340-fa927503f3dd?w=600&q=80';
            $imgVilla = 'https://images.unsplash.com/photo-1580587771525-78b9dba3b914?w=600&q=80';

            // 10. Build Featured Property Cards
            $featuredCards      = [];
            $filterCategories   = [];
            $liveInventoryParts = [];
            $overallMinPrice    = null;
            $plotCardCounter    = 0;

            foreach ($phases as $ph) {
                $proj      = $projectsById->get($ph->project_id);
                $projName  = $proj ? trim((string) $proj->project_name) : 'Project';
                $phaseName = trim((string) $ph->phase_name);
                $phaseLoc  = trim((string) ($ph->phase_location ?? $ph->location ?? ($proj->location ?? 'Darbhanga, Bihar')));

                $pStats = $phaseUnitStats[(int) $ph->id] ?? ['available' => 0, 'booked' => 0, 'hold' => 0, 'total' => 0, 'has_map' => false, 'areas' => []];

                $phaseAreaNums = !empty($pStats['areas'])
                    ? $pStats['areas']
                    : array_column($areasByProject[(int) $ph->project_id] ?? $allMasterAreas, 'sqft');
                $minPhaseArea = !empty($phaseAreaNums) ? min($phaseAreaNums) : 950;
                $areaLabel    = $this->formatAreaRange($phaseAreaNums);

                if ($pStats['available'] > 0) {
                    $liveInventoryParts[] = "{$phaseName} — {$pStats['available']} plots available";
                } else {
                    $liveInventoryParts[] = "{$phaseName} — Open for Enquiry";
                }

                $phPlans = $emiPlansByPhase[(int) $ph->id] ?? [];
                $phTenureNums = [];
                foreach ($phPlans as $pl) {
                    if ($pl['tenure_from'] > 0) {
                        $phTenureNums[] = $pl['tenure_from'];
                    }
                    if ($pl['tenure_to'] > 0) {
                        $phTenureNums[] = $pl['tenure_to'];
                    }
                }
                $phEmiTag = !empty($phTenureNums)
                    ? ('EMI: ' . (min($phTenureNums) !== max($phTenureNums) ? (min($phTenureNums) . '–' . max($phTenureNums)) : max($phTenureNums)) . ' Months')
                    : "EMI: Up to {$maxEmiMonths} Months";

                $phasePtRows = $propTypes->where('phase_id', $ph->id)->values();

                if ($phasePtRows->isEmpty()) {
                    $catKey = 'plot';
                    $filterCategories[$catKey] = 'Plots';
                    $img = ($plotCardCounter % 2 === 0) ? $imgPlot1 : $imgPlot2;
                    $plotCardCounter++;

                    $featuredCards[] = [
                        'title'          => "{$projName} — {$phaseName}",
                        'project_id'     => (int) $ph->project_id,
                        'phase_id'       => (int) $ph->id,
                        'phase_label'    => "{$projName} — {$phaseName}",
                        'location'       => $phaseLoc !== '' ? $phaseLoc : 'Darbhanga, Bihar',
                        'type_name'      => 'Residential Plot',
                        'categories_str' => '',
                        'cat_key'        => $catKey,
                        'image'          => $img,
                        'badge'          => $pStats['has_map'] ? 'Live Layout Map' : 'New Launch',
                        'status_text'    => $pStats['available'] > 0 ? ($pStats['available'] . ' Available') : 'Open Now',
                        'status_class'   => $pStats['available'] > 0 ? 'hot' : 'new',
                        'price_raw'      => 0,
                        'price_display'  => 'Price on Request',
                        'price_sub'      => $phEmiTag,
                        'area_display'   => $areaLabel,
                        'avail_display'  => $pStats['available'] > 0 ? (string) $pStats['available'] : 'Open',
                        'has_map'        => $pStats['has_map'],
                        'map_url'        => url('/projects/phase/' . $ph->id . '/map'),
                        'emi_tag'        => $phEmiTag,
                    ];
                } else {
                    foreach ($phasePtRows as $pt) {
                        $tName  = trim((string) $pt->type_name);
                        $tLower = strtolower($tName);

                        $isVillaLike  = str_contains($tLower, 'villa') || str_contains($tLower, 'duplex') || str_contains($tLower, 'simplex') || str_contains($tLower, 'house') || str_contains($tLower, 'flat');
                        $isCommercial = str_contains($tLower, 'commercial') || str_contains($tLower, 'shop');

                        $catKey = $isVillaLike ? 'villa' : ($isCommercial ? 'commercial' : 'plot');
                        $filterCategories[$catKey] = $isVillaLike ? 'Villas' : ($isCommercial ? 'Commercial' : 'Plots');

                        $typeCats = $propCategories->where('property_type_id', $pt->id)->pluck('category_name')->filter()->unique()->values()->all();
                        $categoriesStr = !empty($typeCats) ? implode(' · ', array_slice($typeCats, 0, 3)) : '';

                        $tRates = $ratesByTypeId[(int) $pt->id] ?? [];
                        $estStartPrice = null;
                        $rateSubLabel  = $phEmiTag;

                        if (!empty($tRates)) {
                            $minRateObj = null;
                            $minEstVal  = null;
                            foreach ($tRates as $ro) {
                                $est = $ro['is_flat'] ? $ro['rate_amount'] : ($ro['rate_amount'] * $minPhaseArea);
                                if ($minEstVal === null || $est < $minEstVal) {
                                    $minEstVal  = $est;
                                    $minRateObj = $ro;
                                }
                            }
                            if ($minRateObj !== null) {
                                $estStartPrice = $minEstVal;
                                $rateSubLabel = $minRateObj['is_flat']
                                    ? $phEmiTag
                                    : ('₹' . $this->formatIndian($minRateObj['rate_amount']) . '/Sq.Ft · ' . $phEmiTag);
                            }
                        }

                        if ($estStartPrice === null) {
                            $bKey = ((int) $ph->id) . '|' . ((int) $pt->id);
                            if (!empty($bookingMinByPhaseType[$bKey])) {
                                $estStartPrice = $bookingMinByPhaseType[$bKey];
                            }
                        }

                        if ($estStartPrice !== null && ($overallMinPrice === null || $estStartPrice < $overallMinPrice)) {
                            $overallMinPrice = $estStartPrice;
                        }

                        if ($isVillaLike) {
                            $img = $imgVilla;
                        } else {
                            $img = ($plotCardCounter % 2 === 0) ? $imgPlot1 : $imgPlot2;
                            $plotCardCounter++;
                        }

                        $featuredCards[] = [
                            'title'          => "{$projName} — {$phaseName}",
                            'project_id'     => (int) $ph->project_id,
                            'phase_id'       => (int) $ph->id,
                            'phase_label'    => "{$projName} — {$phaseName} ({$tName})",
                            'location'       => $phaseLoc !== '' ? $phaseLoc : 'Darbhanga, Bihar',
                            'type_name'      => $tName,
                            'categories_str' => $categoriesStr,
                            'cat_key'        => $catKey,
                            'image'          => $img,
                            'badge'          => $tName,
                            'status_text'    => $pStats['available'] > 0 ? ($pStats['available'] . ' Available') : ($pStats['has_map'] ? 'Check Map' : 'Open Now'),
                            'status_class'   => $pStats['available'] > 0 ? ($pStats['available'] <= 15 ? 'hot' : 'new') : 'limited',
                            'price_raw'      => $estStartPrice ? round($estStartPrice, 2) : 0,
                            'price_display'  => $estStartPrice ? ($this->formatPriceShort($estStartPrice) . ' onwards') : 'Price on Request',
                            'price_sub'      => $rateSubLabel,
                            'area_display'   => $areaLabel,
                            'avail_display'  => $pStats['available'] > 0 ? (string) $pStats['available'] : 'Open',
                            'has_map'        => $pStats['has_map'],
                            'map_url'        => url('/projects/phase/' . $ph->id . '/map'),
                            'emi_tag'        => $phEmiTag,
                        ];
                    }
                }
            }

            // 11. Live Counters
            $customersCount = 0;
            if (Schema::hasTable('customers')) {
                $cq = DB::table('customers');
                if (Schema::hasColumn('customers', 'deleted_at')) {
                    $cq->whereNull('deleted_at');
                }
                if (Schema::hasColumn('customers', 'status')) {
                    $cq->whereRaw("LOWER(TRIM(COALESCE(status, 'active'))) = 'active'");
                }
                $customersCount = $cq->count();
            }

            $stats = [
                'happy_families' => max($customersCount, 150),
                'total_projects' => max($projects->count(), 1),
                'total_phases'   => max($phases->count(), 1),
                'total_plots'    => max($totalUnitsCount, $confirmedBookingsCount, 100),
                'legacy_years'   => max(5, (int) date('Y') - 2020),
                'starting_price' => $overallMinPrice ? $this->formatPriceShort($overallMinPrice, true) : '₹12L',
                'min_emi_months' => $minEmiMonths,
                'max_emi_months' => $maxEmiMonths,
                'emi_range_text' => $emiRangeBadge,
            ];

            $liveInventoryText = !empty($liveInventoryParts)
                ? implode(' · ', array_slice($liveInventoryParts, 0, 3))
                : 'Plots & Villas Open for Booking';

            // 12. Calculator Payload
            $calcPhases = [];
            foreach ($phases as $ph) {
                $pr = $projectsById->get($ph->project_id);
                $unitAreas = array_values(array_unique(array_map('floatval', $phaseUnitStats[(int) $ph->id]['areas'] ?? [])));
                sort($unitAreas);

                $areaChoices = $areasByProject[(int) $ph->project_id] ?? $allMasterAreas;
                if (empty($areaChoices) && !empty($unitAreas)) {
                    foreach ($unitAreas as $ua) {
                        $areaChoices[] = ['id' => 0, 'sqft' => $ua, 'label' => $this->formatCleanNum($ua) . ' Sq Ft'];
                    }
                }
                if (empty($areaChoices)) {
                    $areaChoices = [
                        ['id' => 0, 'sqft' => 950, 'label' => '950 Sq Ft'],
                        ['id' => 0, 'sqft' => 1200, 'label' => '1200 Sq Ft'],
                        ['id' => 0, 'sqft' => 1900, 'label' => '1900 Sq Ft'],
                    ];
                }

                $calcPhases[] = [
                    'id'           => (int) $ph->id,
                    'project_id'   => (int) $ph->project_id,
                    'label'        => ($pr ? trim((string) $pr->project_name) . ' — ' : '') . trim((string) $ph->phase_name),
                    'areas'        => array_values($areaChoices),
                    'charges'      => $chargesByPhase[(int) $ph->id] ?? [],
                    'emi_plans'    => $emiPlansByPhase[(int) $ph->id] ?? [],
                    'rate_options' => array_values(array_filter($calcRateOptions, fn($ro) => $ro['phase_id'] === (int) $ph->id)),
                ];
            }

            $searchPhases = $phases->map(function ($ph) use ($projectsById) {
                $p = $projectsById->get($ph->project_id);
                return [
                    'id'    => (int) $ph->id,
                    'label' => ($p ? trim((string) $p->project_name) . ' — ' : '') . trim((string) $ph->phase_name),
                ];
            })->values()->all();

            // 13. Latest 3 Approved Site Updates / Blogs
            $latestBlogs = [];
            if (Schema::hasTable('social_posts')) {
                $vidExts = ['mp4', 'mov', 'webm'];
                $posts = SocialPost::where('status', 'approved')
                    ->orderByDesc('approved_at')
                    ->orderByDesc('id')
                    ->limit(3)
                    ->get(['title', 'slug', 'description', 'images', 'author_name', 'branch_name', 'approved_at', 'created_at']);

                foreach ($posts as $post) {
                    $imgs = is_array($post->images)
                        ? $post->images
                        : (json_decode((string) ($post->images ?? '[]'), true) ?: []);
                    $firstMedia = count($imgs) > 0 ? (string) $imgs[0] : null;
                    $isVideo = $firstMedia
                        ? in_array(strtolower(pathinfo($firstMedia, PATHINFO_EXTENSION)), $vidExts, true)
                        : false;

                    $plainDesc = trim(preg_replace('/\s+/', ' ', strip_tags((string) $post->description)));
                    $dateObj   = $post->approved_at ?? $post->created_at ?? now();

                    $latestBlogs[] = [
                        'title'        => trim((string) ($post->title ?: Str::limit($plainDesc, 62, '...'))),
                        'slug'         => (string) $post->slug,
                        'url'          => route('blogs.show', $post->slug),
                        'excerpt'      => Str::limit($plainDesc, 115, '...'),
                        'media_url'    => $firstMedia ? asset($firstMedia) : null,
                        'is_video'     => $isVideo,
                        'branch_name'  => trim((string) ($post->branch_name ?? 'Head Office')) ?: 'Head Office',
                        'author_name'  => trim((string) ($post->author_name ?? 'Amitabh Builders Team')) ?: 'Amitabh Builders Team',
                        'date_display' => $dateObj->format('d M Y'),
                        'date_iso'     => $dateObj->toAtomString(),
                    ];
                }
            }

            return [
                'company'           => $company,
                'branchOffices'     => $branchOffices,
                'stats'             => $stats,
                'liveInventoryText' => $liveInventoryText,
                'featuredCards'     => $featuredCards,
                'filterCategories'  => $filterCategories,
                'uniqueTypeNames'   => $uniqueTypeNames,
                'searchPhases'      => $searchPhases,
                'emiShowcaseCards'  => $emiShowcaseCards,
                'calcPhases'        => $calcPhases,
                'latestBlogs'       => $latestBlogs,
            ];
        });

        return view('welcome', $data);
    }

    /**
     * Public Interactive Phase Layout Map (Direct Page, No Print)
     */
    public function phaseMap($phaseId)
    {
        $phaseQuery = DB::table('phases')->where('id', (int) $phaseId);
        if (Schema::hasColumn('phases', 'deleted_at')) {
            $phaseQuery->whereNull('deleted_at');
        }
        $phase = $phaseQuery->first();

        if (!$phase) {
            abort(404, 'Phase not found.');
        }

        $projQuery = DB::table('projects')->where('id', $phase->project_id);
        if (Schema::hasColumn('projects', 'deleted_at')) {
            $projQuery->whereNull('deleted_at');
        }
        $project = $projQuery->first();

        // Dynamic override from Admin SEO Manager (default: [2])
        $comingSoonPhaseIds = app(\App\Services\SeoConfigService::class)->getComingSoonPhaseIds();
        if (in_array((int) $phase->id, $comingSoonPhaseIds, true)) {
            return view('frontend.project_coming_soon', [
                'project'       => $project,
                'phase'         => $phase,
                'siblingPhases' => $siblingPhases ?? collect(),
            ]);
        }

        $sibQuery = DB::table('phases')
            ->where('project_id', $phase->project_id)
            ->orderBy('phase_name', 'asc');
        if (Schema::hasColumn('phases', 'deleted_at')) {
            $sibQuery->whereNull('deleted_at');
        }
        if (Schema::hasColumn('phases', 'status')) {
            $sibQuery->whereRaw("LOWER(TRIM(status)) = 'active'");
        }
        $siblingPhases = $sibQuery->get(['id', 'phase_name']);

        $units = $this->loadPublicPhaseUnits((int) $phase->id);

        if (empty($units)) {
            return view('frontend.project_coming_soon', [
                'project'       => $project,
                'phase'         => $phase,
                'siblingPhases' => $siblingPhases,
            ]);
        }

        $stats = ['available' => 0, 'booked' => 0, 'hold' => 0];
        $countedKeys = [];

        foreach ($units as $u) {
            $isBookable = ($u['virtual_area'] !== null || $u['property_area_id'] !== null);
            if (!$isBookable) {
                continue;
            }

            $st = strtolower((string) ($u['availability_status'] ?? ''));
            $groupKey = ($u['display_unit_number'] ?: $u['unit_number']) . '|' . $st;
            if (isset($countedKeys[$groupKey])) {
                continue;
            }
            $countedKeys[$groupKey] = true;

            if ($st === 'available') {
                $stats['available']++;
            } elseif ($st === 'booked') {
                $stats['booked']++;
            } else {
                $stats['hold']++;
            }
        }

        return view('frontend.phase_map', [
            'project'       => $project,
            'phase'         => $phase,
            'siblingPhases' => $siblingPhases,
            'units'         => $units,
            'stats'         => $stats,
        ]);
    }

    /**
     * Coming Soon page jab kisi project me abhi koi phase/map ready na ho
     */
    public function projectComingSoon($projectId)
    {
        $projQuery = DB::table('projects')->where('id', (int) $projectId);
        if (Schema::hasColumn('projects', 'deleted_at')) {
            $projQuery->whereNull('deleted_at');
        }
        $project = $projQuery->first();

        if (!$project) {
            abort(404, 'Project not found.');
        }

        $sibQuery = DB::table('phases')
            ->where('project_id', $project->id)
            ->orderBy('phase_name', 'asc');
        if (Schema::hasColumn('phases', 'deleted_at')) {
            $sibQuery->whereNull('deleted_at');
        }
        if (Schema::hasColumn('phases', 'status')) {
            $sibQuery->whereRaw("LOWER(TRIM(status)) = 'active'");
        }
        $siblingPhases = $sibQuery->get(['id', 'phase_name']);

        return view('frontend.project_coming_soon', [
            'project'       => $project,
            'phase'         => null,
            'siblingPhases' => $siblingPhases,
        ]);
    }

    private function loadPublicPhaseUnits(int $phaseId): array
    {
        if (!Schema::hasTable('property_units')) {
            return [];
        }

        $hasSplitCol = Schema::hasColumn('property_units', 'is_split_container');

        $q = DB::table('property_units')->where('phase_id', $phaseId);
        if (Schema::hasColumn('property_units', 'deleted_at')) {
            $q->whereNull('deleted_at');
        }
        if (Schema::hasColumn('property_units', 'status')) {
            $q->whereRaw("LOWER(TRIM(COALESCE(status, 'active'))) != 'inactive'");
        }
        if ($hasSplitCol) {
            $q->where(function ($sq) {
                $sq->whereNull('is_split_container')->orWhere('is_split_container', 0);
            });
        }

        $rawUnits = $q->orderBy('id', 'asc')->get();
        if ($rawUnits->isEmpty()) {
            return [];
        }

        $areaIds = $rawUnits->pluck('property_area_id')->filter()->unique()->values()->all();
        $areasMap = (!empty($areaIds) && Schema::hasTable('property_areas'))
            ? DB::table('property_areas')->whereIn('id', $areaIds)->pluck('area_name', 'id')->toArray()
            : [];

        $allChargeIds = [];
        foreach ($rawUnits as $u) {
            foreach ($this->parseJsonList($u->charge_ids ?? null) as $cid) {
                if (is_numeric($cid)) {
                    $allChargeIds[] = (int) $cid;
                }
            }
        }
        $allChargeIds = array_values(array_unique($allChargeIds));
        $chargesMap = (!empty($allChargeIds) && Schema::hasTable('property_charges'))
            ? DB::table('property_charges')->whereIn('id', $allChargeIds)->pluck('charge_name', 'id')->toArray()
            : [];

        $mergedDisplayMap = [];
        $unitIds = $rawUnits->pluck('id')->all();
        if (!empty($unitIds) && Schema::hasTable('booking_units') && Schema::hasTable('bookings')) {
            $buRows = DB::table('booking_units as bu')
                ->join('bookings as b', 'b.id', '=', 'bu.booking_id')
                ->whereIn('bu.property_unit_id', $unitIds)
                ->where('b.status', '!=', 'cancelled')
                ->when(Schema::hasColumn('bookings', 'deleted_at'), fn($sq) => $sq->whereNull('b.deleted_at'))
                ->select(['bu.booking_id', 'bu.property_unit_id'])
                ->get();

            $unitNumById = $rawUnits->pluck('unit_number', 'id')->toArray();
            foreach ($buRows->groupBy('booking_id') as $group) {
                if ($group->count() > 1) {
                    $nums = [];
                    foreach ($group as $row) {
                        if (!empty($unitNumById[$row->property_unit_id])) {
                            $nums[] = trim((string) $unitNumById[$row->property_unit_id]);
                        }
                    }
                    $nums = array_values(array_unique($nums));
                    if (count($nums) > 1) {
                        $combined = implode(' + ', $nums);
                        foreach ($group as $row) {
                            $mergedDisplayMap[(int) $row->property_unit_id] = $combined;
                        }
                    }
                }
            }
        }

        $fiveMinsAgo = now()->subMinutes(5);
        $result = [];
        $hasValidCoords = false;

        foreach ($rawUnits as $u) {
            $isSliced = !empty($u->is_sliced);
            $rawCoords = ($isSliced && !empty($u->virtual_map_coordinates))
                ? $u->virtual_map_coordinates
                : ($u->map_coordinates ?? null);

            $parsedCoords = is_string($rawCoords) ? json_decode($rawCoords, true) : $rawCoords;
            if (!is_array($parsedCoords) || count($parsedCoords) < 2) {
                continue;
            }

            $validPts = 0;
            foreach ($parsedCoords as $pt) {
                if (is_array($pt) && isset($pt['x'], $pt['y']) && is_numeric($pt['x']) && is_numeric($pt['y'])) {
                    $validPts++;
                }
            }
            if ($validPts < 2) {
                continue;
            }
            $hasValidCoords = true;

            $cNames = [];
            foreach ($this->parseJsonList($u->charge_ids ?? null) as $cid) {
                if (isset($chargesMap[(int) $cid])) {
                    $cNames[] = $chargesMap[(int) $cid];
                }
            }

            $areaId = $u->property_area_id ?? null;
            $areaObj = ($areaId && isset($areasMap[$areaId])) ? ['area_name' => $areasMap[$areaId]] : null;
            $unitNum = (string) ($u->unit_number ?? '');

            $availSt = (string) ($u->availability_status ?? 'available');
            if (strtolower($availSt) === 'hold' && !empty($u->updated_at) && Carbon::parse($u->updated_at)->lt($fiveMinsAgo)) {
                $availSt = 'available';
            }

            $result[] = [
                'id'                      => (int) $u->id,
                'unit_number'             => $unitNum,
                'display_unit_number'     => $mergedDisplayMap[(int) $u->id] ?? $unitNum,
                'entity_type'             => (string) ($u->entity_type ?? 'plot'),
                'availability_status'     => $availSt,
                'is_sliced'               => $isSliced,
                'parent_id'               => $u->parent_id ?? null,
                'property_area_id'        => $areaId,
                'virtual_area'            => $u->virtual_area ?? null,
                'area'                    => $areaObj,
                'charge_names'            => array_values(array_unique($cNames)),
                'map_coordinates'         => $u->map_coordinates ?? null,
                'virtual_map_coordinates' => $u->virtual_map_coordinates ?? null,
                'boundaries'              => $u->boundaries ?? null,
                'virtual_boundaries'      => $u->virtual_boundaries ?? null,
            ];
        }

        return $hasValidCoords ? $result : [];
    }

    /**
     * Exact companies table mapping:
     * - phone column -> calling number(s) (e.g. 9060218-222/333/666)
     * - whatsapp_no column -> WhatsApp number (e.g. 9472467007)
     * - map_url -> safely extracted Google Maps embed src
     * - unique secondary active company offices (e.g. Saharsa branch)
     */
    private function getCompanyBundle(): array
    {
        $allRows = collect();
        if (Schema::hasTable('companies')) {
            $q = DB::table('companies');
            if (Schema::hasColumn('companies', 'deleted_at')) {
                $q->whereNull('deleted_at');
            }
            if (Schema::hasColumn('companies', 'status')) {
                $q->whereRaw("LOWER(TRIM(COALESCE(status, 'active'))) = 'active'");
            }
            $allRows = $q->orderBy('id', 'asc')->get();
        }

        $headRow = $allRows->firstWhere('is_head', 1) ?? $allRows->first();

        $phoneRaw = trim((string) ($headRow->phone ?? '9060218-222/333/666'));
        $waRaw    = trim((string) ($headRow->whatsapp_no ?? '9472467007'));

        $waDigits = preg_replace('/\D+/', '', $waRaw);
        if (strlen($waDigits) === 10) {
            $waLink    = '91' . $waDigits;
            $waDisplay = '+91 ' . substr($waDigits, 0, 5) . ' ' . substr($waDigits, 5);
        } elseif ($waDigits !== '') {
            $waLink    = $waDigits;
            $waDisplay = '+' . $waDigits;
        } else {
            $waLink    = '919472467007';
            $waDisplay = '+91 94724 67007';
        }

        $primaryTel = $this->extractPrimaryTelLink($phoneRaw, $waLink);

        $fallbackMapSrc = 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d223.76556473199042!2d85.9533363947707!3d26.188575977642955!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x39edc90044979dfb%3A0x23a1428f9f175783!2sJanki%20villa!5e0!3m2!1sen!2sin!4v1795237860073!5m2!1sen!2sin';
        $mapEmbedSrc = $this->extractSafeMapEmbedSrc((string) ($headRow->map_url ?? '')) ?: $fallbackMapSrc;

        $primary = (object) [
            'name'             => $this->formatCompanyDisplayName((string) ($headRow->company_name ?? 'Amitabh Builders & Developers Pvt. Ltd.')),
            'cin_no'           => trim((string) ($headRow->cin_no ?? 'U43299BR2024PTC072712')),
            'iso_no'           => trim((string) ($headRow->iso_no ?? '')),
            'phone'            => $phoneRaw !== '' ? $phoneRaw : $waDisplay,
            'phone_tel'        => $primaryTel,
            'whatsapp_raw'     => $waRaw !== '' ? $waRaw : '9472467007',
            'whatsapp_display' => $waDisplay,
            'whatsapp_link'    => $waLink,
            'email'            => trim((string) ($headRow->email ?? 'abdeveloperspl@gmail.com')) ?: 'abdeveloperspl@gmail.com',
            'address'          => trim((string) ($headRow->address ?? '1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga — 846007')),
            'district'         => ucfirst(strtolower(trim((string) ($headRow->district ?? 'Darbhanga')))),
            'state'            => ucfirst(strtolower(trim((string) ($headRow->state ?? 'Bihar')))),
            'map_embed_src'    => $mapEmbedSrc,
            'latitude'         => !empty($headRow->latitude) ? (float) $headRow->latitude : 26.18857598,
            'longitude'        => !empty($headRow->longitude) ? (float) $headRow->longitude : 85.95333639,
        ];

        // Deduplicated secondary offices (e.g., Saharsa branch)
        $seenAddrKeys = [strtolower(preg_replace('/[^a-z0-9]+/i', '', $primary->address))];
        $branches = [];

        foreach ($allRows as $row) {
            if ($headRow && (int) $row->id === (int) $headRow->id) {
                continue;
            }
            $addr = trim((string) ($row->address ?? ''));
            if ($addr === '') {
                continue;
            }
            $normKey = strtolower(preg_replace('/[^a-z0-9]+/i', '', $addr));
            if ($normKey === '' || in_array($normKey, $seenAddrKeys, true)) {
                continue;
            }
            $seenAddrKeys[] = $normKey;

            $branches[] = (object) [
                'name'     => $this->formatCompanyDisplayName((string) ($row->company_name ?? '')),
                'district' => ucfirst(strtolower(trim((string) ($row->district ?? '')))),
                'address'  => $addr,
                'phone'    => trim((string) ($row->phone ?? '')),
            ];
        }

        return [
            'primary'  => $primary,
            'branches' => $branches,
        ];
    }

    private function formatCompanyDisplayName(string $raw): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', $raw));
        if ($clean === '') {
            return 'Amitabh Builders & Developers Pvt. Ltd.';
        }
        // Only normalize when stored as ALL CAPS
        if ($clean === mb_strtoupper($clean, 'UTF-8')) {
            $clean = mb_convert_case($clean, MB_CASE_TITLE, 'UTF-8');
            $clean = preg_replace('/\bPvt\s*\.?\s*Ltd\.?/i', 'Pvt. Ltd.', $clean);
            $clean = preg_replace('/\bLlp\b/i', 'LLP', $clean);
        }
        return trim($clean);
    }

    private function extractPrimaryTelLink(string $phoneRaw, string $fallbackWaLink): string
    {
        $firstChunk = preg_split('/[\/,|]+/', $phoneRaw)[0] ?? '';
        $digits = preg_replace('/\D+/', '', $firstChunk);
        if (strlen($digits) === 10) {
            return '+91' . $digits;
        }
        if (strlen($digits) >= 11 && strlen($digits) <= 13) {
            return '+' . $digits;
        }
        return '+' . $fallbackWaLink;
    }

    private function extractSafeMapEmbedSrc(string $rawMap): ?string
    {
        $rawMap = trim($rawMap);
        if ($rawMap === '') {
            return null;
        }
        $src = $rawMap;
        if (preg_match('/src\s*=\s*["\']([^"\']+)["\']/i', $rawMap, $m)) {
            $src = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        if (
            filter_var($src, FILTER_VALIDATE_URL)
            && str_starts_with($src, 'https://')
            && (str_contains($src, 'google.com/maps') || str_contains($src, 'maps.google.com'))
        ) {
            return $src;
        }
        return null;
    }

    private function formatPriceShort(float $amount, bool $compact = false): string
    {
        if ($amount >= 10000000) {
            $cr = round($amount / 10000000, 2);
            return '₹' . rtrim(rtrim(number_format($cr, 2, '.', ''), '0'), '.') . ($compact ? 'Cr' : ' Cr');
        }
        $lakhs = round($amount / 100000, 1);
        $numStr = rtrim(rtrim(number_format($lakhs, 1, '.', ''), '0'), '.');
        return '₹' . $numStr . ($compact ? 'L' : ' Lakhs');
    }

    private function formatAreaRange(array $areas): string
    {
        $clean = array_values(array_unique(array_filter(array_map('floatval', $areas), fn($v) => $v > 0)));
        if (empty($clean)) {
            return '950+';
        }
        sort($clean);
        $min = (int) round($clean[0]);
        $max = (int) round($clean[count($clean) - 1]);
        return ($min === $max) ? (string) $min : "{$min}–{$max}";
    }

    private function formatCleanNum(float $val): string
    {
        if (fmod($val, 1.0) == 0.0) {
            return (string) ((int) $val);
        }
        return rtrim(rtrim(number_format($val, 2, '.', ''), '0'), '.');
    }

    private function formatIndian(float $number): string
    {
        $fixed = (string) round(abs($number));
        if (strlen($fixed) > 3) {
            $last3 = substr($fixed, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($fixed, 0, -3));
            $fixed = $rest . ',' . $last3;
        }
        return ($number < 0 ? '-' : '') . $fixed;
    }

    private function parseJsonList($raw): array
    {
        if (empty($raw)) {
            return [];
        }
        if (is_array($raw)) {
            return $raw;
        }
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
            return array_values(array_filter(array_map('trim', explode(',', $raw))));
        }
        return [$raw];
    }
}
