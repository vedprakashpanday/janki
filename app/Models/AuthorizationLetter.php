<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AuthorizationLetter extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'authorization_letters';

    protected $fillable = [
        'company_id',
        'ref_no',
        'ref_series',
        'auth_date',
        'resolution_no',
        'resolution_series',
        'resolution_date',
        'customer_ids',
        'old_khata',
        'old_khesra',
        'old_rakwa',
        'old_decimal',
        'new_khata',
        'new_khesra',
        'new_rakwa',
        'new_decimal',
        'director_id',
        'director_name',
        'director_din',
        'ceo_id',
        'ceo_name',
        'ceo_din',
        'specimen_name',
        'created_by',
        'status',
    ];

    protected $casts = [
        'customer_ids'    => 'array',
        'auth_date'       => 'date:Y-m-d',
        'resolution_date' => 'date:Y-m-d',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function getCustomersListAttribute()
    {
        $ids = is_array($this->customer_ids) ? $this->customer_ids : [];
        if (empty($ids)) {
            return collect();
        }
        return Customer::whereIn('id', $ids)->get();
    }

    public function hasOldRegistryRecord(): bool
    {
        return trim((string) $this->old_khata) !== ''
            || trim((string) $this->old_khesra) !== ''
            || trim((string) $this->old_rakwa) !== ''
            || trim((string) $this->old_decimal) !== '';
    }
}
