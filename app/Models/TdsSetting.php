<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class TdsSetting extends Model
{
    use HasFactory;

    protected $table = 'tds_settings';

    protected $fillable = [
        'tds_percent',
        'date_from',
        'date_to',
        'site_visit_amount',
        'sv_date_from',
        'sv_date_to',
        'created_by',
    ];

    protected $casts = [
        'tds_percent'       => 'float',
        'date_from'         => 'date:Y-m-d',
        'date_to'           => 'date:Y-m-d',
        'site_visit_amount' => 'float',
        'sv_date_from'      => 'date:Y-m-d',
        'sv_date_to'        => 'date:Y-m-d',
    ];

    /**
     * Kisi bhi specific date par lagu hone wala TDS % nikalne ke liye
     */
    public static function getTdsRateForDate($targetDate = null)
    {
        $date = $targetDate ? Carbon::parse($targetDate)->toDateString() : now()->toDateString();

        return self::whereNotNull('tds_percent')
            ->where(function ($q) use ($date) {
                $q->whereNull('date_from')->orWhere('date_from', '<=', $date);
            })
            ->where(function ($q) use ($date) {
                $q->whereNull('date_to')->orWhere('date_to', '>=', $date);
            })
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Kisi bhi specific date par lagu hone wala Site Visit Amount nikalne ke liye
     */
    public static function getSiteVisitAmountForDate($targetDate = null)
    {
        $date = $targetDate ? Carbon::parse($targetDate)->toDateString() : now()->toDateString();

        return self::whereNotNull('site_visit_amount')
            ->where(function ($q) use ($date) {
                $q->whereNull('sv_date_from')->orWhere('sv_date_from', '<=', $date);
            })
            ->where(function ($q) use ($date) {
                $q->whereNull('sv_date_to')->orWhere('sv_date_to', '>=', $date);
            })
            ->orderByDesc('id')
            ->first();
    }
}
